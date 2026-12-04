<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Dataset;
use App\Models\DatasetVersion;
use App\Models\District;
use App\Models\No2Observation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DatasetWorkflowService
{
    public const SUPPORTED_UNITS = ['mol/m2', 'umol/m2'];

    /**
     * Convert an input value to canonical mol/m2 exactly once.
     */
    public function toCanonicalMolM2(?float $value, string $inputUnit): ?float
    {
        if ($value === null) {
            return null;
        }
        if (! is_finite($value)) {
            throw ValidationException::withMessages([
                'values' => ['Nilai NO₂ harus berupa angka finite yang valid.'],
            ]);
        }
        return match ($inputUnit) {
            'mol/m2' => $value,
            'umol/m2' => $value / 1e6,
            default => throw ValidationException::withMessages([
                'input_unit' => ["Satuan tidak didukung: {$inputUnit}. Gunakan mol/m2 atau umol/m2."],
            ]),
        };
    }

    /**
     * Create a new dataset + draft version v1.
     *
     * @param array<int, array{district_id:int, value:mixed, unavailable_reason?:?string}> $rows
     */
    public function createDraftDataset(array $meta, array $rows, User $actor, ?string $ip = null): DatasetVersion
    {
        $year = (int) $meta['year'];
        $month = (int) $meta['month'];
        $dataType = strtoupper((string) $meta['data_type']);
        $inputUnit = (string) $meta['input_unit'];
        $sourceName = trim((string) $meta['source_name']);
        $notes = $meta['notes'] ?? null;

        if (! in_array($dataType, [Dataset::TYPE_OBSERVASI, Dataset::TYPE_SIMULASI], true)) {
            throw ValidationException::withMessages(['data_type' => ['Jenis data harus OBSERVASI atau SIMULASI.']]);
        }
        if (! in_array($inputUnit, self::SUPPORTED_UNITS, true)) {
            throw ValidationException::withMessages(['input_unit' => ['Satuan harus mol/m2 atau umol/m2.']]);
        }

        // Check active dataset conflict (OBSERVASI and SIMULASI are separate)
        $conflict = Dataset::where('year', $year)
            ->where('month', $month)
            ->where('data_type', $dataType)
            ->first();
        if ($conflict) {
            throw ValidationException::withMessages([
                'period' => ["Dataset {$dataType} untuk periode {$year}-" . sprintf('%02d', $month) . ' sudah ada. Gunakan menu Edit/Revisi pada dataset tersebut.'],
            ]);
        }

        return DB::transaction(function () use ($year, $month, $dataType, $inputUnit, $sourceName, $notes, $rows, $actor, $ip) {
            $dataset = Dataset::create([
                'year' => $year,
                'month' => $month,
                'period_key' => sprintf('%04d-%02d', $year, $month),
                'data_type' => $dataType,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $version = DatasetVersion::create([
                'dataset_id' => $dataset->id,
                'version_number' => 1,
                'status' => DatasetVersion::STATUS_DRAFT,
                'source_name' => $sourceName,
                'input_unit' => $inputUnit,
                'canonical_unit' => 'mol/m2',
                'notes' => $notes,
                'validation_status' => DatasetVersion::VALIDATION_PENDING,
                'lock_version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncObservations($version, $rows, $inputUnit);
            $version->update(['content_hash' => $version->computeContentHash()]);

            $this->logAudit($actor, 'create_draft', 'Dataset', $dataset->id, "{$dataset->period_key} ({$dataset->data_type})", [
                'version_number' => 1,
                'input_unit' => $inputUnit,
            ], $ip);

            return $version->fresh(['dataset', 'observations.district']);
        });
    }

    /**
     * Ensure a mutable draft revision exists for a dataset (if published, clones active version into a new DRAFT version without touching public version).
     */
    public function getOrCreateEditableDraft(Dataset $dataset, User $actor): DatasetVersion
    {
        $existingDraft = $dataset->versions()
            ->whereIn('status', [DatasetVersion::STATUS_DRAFT, DatasetVersion::STATUS_VALIDATED])
            ->first();

        if ($existingDraft) {
            return $existingDraft;
        }

        return DB::transaction(function () use ($dataset, $actor) {
            $base = $dataset->activeVersion ?: $dataset->versions()->first();
            $nextNumber = ((int) $dataset->versions()->max('version_number')) + 1;

            $draft = DatasetVersion::create([
                'dataset_id' => $dataset->id,
                'version_number' => $nextNumber,
                'status' => DatasetVersion::STATUS_DRAFT,
                'source_name' => $base?->source_name ?? 'COPERNICUS/S5P/OFFL/L3_NO2',
                'input_unit' => $base?->input_unit ?? 'umol/m2',
                'canonical_unit' => 'mol/m2',
                'notes' => $base?->notes,
                'validation_status' => DatasetVersion::VALIDATION_PENDING,
                'lock_version' => 1,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if ($base) {
                $now = now()->toDateTimeString();
                $copy = $base->observations()->get()->map(fn ($o) => [
                    'dataset_version_id' => $draft->id,
                    'district_id' => $o->district_id,
                    'value_mol_m2' => $o->value_mol_m2,
                    'is_negative' => $o->is_negative,
                    'unavailable_reason' => $o->unavailable_reason,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                if ($copy !== []) {
                    DB::table('no2_observations')->insert($copy);
                }
            }

            $draft->update(['content_hash' => $draft->computeContentHash()]);
            return $draft;
        });
    }

    /**
     * Update a draft version (with optimistic locking & automatic validation invalidation on any change).
     */
    public function updateDraftVersion(DatasetVersion $version, array $meta, array $rows, int $expectedLockVersion, User $actor, ?string $ip = null): DatasetVersion
    {
        if (! in_array($version->status, [DatasetVersion::STATUS_DRAFT, DatasetVersion::STATUS_VALIDATED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Hanya versi draft yang dapat diubah. Buat revisi draft baru untuk data terpublikasi.'],
            ]);
        }

        if ($version->lock_version !== $expectedLockVersion) {
            throw ValidationException::withMessages([
                'lock_version' => ['Konflik edit terdeteksi: data telah diubah oleh admin lain. Muat ulang halaman sebelum menyimpan.'],
            ]);
        }

        $inputUnit = (string) ($meta['input_unit'] ?? $version->input_unit);
        if (! in_array($inputUnit, self::SUPPORTED_UNITS, true)) {
            throw ValidationException::withMessages(['input_unit' => ["Satuan tidak didukung: {$inputUnit}."]]);
        }

        return DB::transaction(function () use ($version, $meta, $rows, $inputUnit, $actor, $ip) {
            $oldHash = $version->content_hash;

            $version->update([
                'source_name' => trim((string) ($meta['source_name'] ?? $version->source_name)),
                'input_unit' => $inputUnit,
                'notes' => $meta['notes'] ?? $version->notes,
                'updated_by' => $actor->id,
                'lock_version' => $version->lock_version + 1,
                // Invalidate any previous validation whenever data/unit/metadata changes
                'status' => DatasetVersion::STATUS_DRAFT,
                'validation_status' => DatasetVersion::VALIDATION_PENDING,
                'validated_at' => null,
                'validated_by' => null,
                'validation_summary' => null,
            ]);

            $this->syncObservations($version, $rows, $inputUnit);
            $newHash = $version->computeContentHash();
            $version->update(['content_hash' => $newHash]);

            $ds = $version->dataset;
            $this->logAudit($actor, 'update_draft', 'DatasetVersion', $version->id, "{$ds->period_key} ({$ds->data_type}) v{$version->version_number}", [
                'old_hash' => $oldHash,
                'new_hash' => $newHash,
                'input_unit' => $inputUnit,
            ], $ip);

            return $version->fresh(['dataset', 'observations.district']);
        });
    }

    /**
     * Server-side validation of a draft version.
     */
    public function validateDraftVersion(DatasetVersion $version, User $actor, ?string $ip = null): DatasetVersion
    {
        $version->load(['dataset', 'observations.district']);
        $districts = District::orderBy('id')->get();
        $obsByDistrict = $version->observations->keyBy('district_id');

        $errors = [];
        $warnings = [];
        $validCount = 0;
        $nullWithReasonCount = 0;
        $nullWithoutReasonCount = 0;
        $negativeCount = 0;

        foreach ($districts as $d) {
            $obs = $obsByDistrict->get($d->id);
            if (! $obs) {
                $nullWithoutReasonCount++;
                continue;
            }
            if ($obs->value_mol_m2 === null) {
                if (trim((string) $obs->unavailable_reason) !== '') {
                    $nullWithReasonCount++;
                } else {
                    $nullWithoutReasonCount++;
                }
                continue;
            }
            if (! is_finite($obs->value_mol_m2)) {
                $errors[] = "Nilai non-finite pada {$d->name} ({$d->regency}).";
                continue;
            }
            $validCount++;
            if ($obs->value_mol_m2 < 0) {
                $negativeCount++;
            }
        }

        if ($nullWithoutReasonCount > 0) {
            $errors[] = "{$nullWithoutReasonCount} kecamatan belum memiliki nilai NO₂ atau alasan ketidaktersediaan.";
        }
        if ($negativeCount > 0) {
            $warnings[] = "Terdapat {$negativeCount} kecamatan dengan nilai negatif (dipertahankan; tinjau sebelum publikasi).";
        }
        if ($nullWithReasonCount > 0) {
            $warnings[] = "{$nullWithReasonCount} kecamatan ditandai tidak tersedia dengan alasan eksplisit.";
        }

        $validationStatus = $errors !== []
            ? DatasetVersion::VALIDATION_FAILED
            : ($warnings !== [] ? DatasetVersion::VALIDATION_PASSED_WITH_WARNINGS : DatasetVersion::VALIDATION_PASSED);

        $newStatus = $errors === [] ? DatasetVersion::STATUS_VALIDATED : DatasetVersion::STATUS_DRAFT;
        $hash = $version->computeContentHash();

        $summary = [
            'total_districts' => $districts->count(),
            'valid_count' => $validCount,
            'null_with_reason_count' => $nullWithReasonCount,
            'null_without_reason_count' => $nullWithoutReasonCount,
            'negative_count' => $negativeCount,
            'errors' => $errors,
            'warnings' => $warnings,
            'content_hash' => $hash,
        ];

        $version->update([
            'status' => $newStatus,
            'validation_status' => $validationStatus,
            'validation_summary' => $summary,
            'validated_at' => now(),
            'validated_by' => $actor->id,
            'content_hash' => $hash,
        ]);

        $ds = $version->dataset;
        $this->logAudit($actor, 'validate_draft', 'DatasetVersion', $version->id, "{$ds->period_key} ({$ds->data_type}) v{$version->version_number}", [
            'validation_status' => $validationStatus,
            'errors_count' => count($errors),
            'warnings_count' => count($warnings),
        ], $ip);

        return $version->fresh(['dataset', 'observations.district']);
    }

    /**
     * Atomic publication of a validated draft version. Prevents double-submit and bypass.
     */
    public function publishVersion(DatasetVersion $version, int $expectedLockVersion, User $actor, ?string $ip = null): DatasetVersion
    {
        return DB::transaction(function () use ($version, $expectedLockVersion, $actor, $ip) {
            /** @var DatasetVersion $locked */
            $locked = DatasetVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === DatasetVersion::STATUS_PUBLISHED) {
                throw ValidationException::withMessages(['publish' => ['Versi ini sudah dipublikasikan sebelumnya.']]);
            }
            if ($locked->lock_version !== $expectedLockVersion) {
                throw ValidationException::withMessages(['lock_version' => ['Konflik versi: draft berubah sebelum publikasi. Validasi ulang terlebih dahulu.']]);
            }
            if (! in_array($locked->validation_status, [DatasetVersion::VALIDATION_PASSED, DatasetVersion::VALIDATION_PASSED_WITH_WARNINGS], true)
                || $locked->status !== DatasetVersion::STATUS_VALIDATED) {
                throw ValidationException::withMessages(['validation' => ['Draft belum lolos validasi server dan tidak dapat dipublikasikan.']]);
            }

            // Re-verify content hash to ensure no tampering or stale validation
            if ($locked->content_hash !== $locked->computeContentHash()) {
                throw ValidationException::withMessages(['validation' => ['Isi data berubah setelah validasi terakhir. Lakukan validasi ulang.']]);
            }

            $dataset = Dataset::whereKey($locked->dataset_id)->lockForUpdate()->firstOrFail();
            $prevActiveId = $dataset->active_version_id;

            if ($prevActiveId && $prevActiveId !== $locked->id) {
                DatasetVersion::whereKey($prevActiveId)->update(['status' => DatasetVersion::STATUS_ARCHIVED]);
            }

            $locked->update([
                'status' => DatasetVersion::STATUS_PUBLISHED,
                'published_at' => now(),
                'published_by' => $actor->id,
                'lock_version' => $locked->lock_version + 1,
            ]);

            $dataset->update([
                'active_version_id' => $locked->id,
                'updated_by' => $actor->id,
            ]);

            $this->logAudit($actor, 'publish', 'DatasetVersion', $locked->id, "{$dataset->period_key} ({$dataset->data_type}) v{$locked->version_number}", [
                'previous_active_version_id' => $prevActiveId,
                'new_active_version_id' => $locked->id,
            ], $ip);

            DB::afterCommit(fn () => No2QueryService::bumpCache());

            return $locked->fresh(['dataset']);
        });
    }

    public function unpublishDataset(Dataset $dataset, User $actor, ?string $ip = null): Dataset
    {
        return DB::transaction(function () use ($dataset, $actor, $ip) {
            $locked = Dataset::whereKey($dataset->id)->lockForUpdate()->firstOrFail();
            if ($locked->active_version_id) {
                DatasetVersion::whereKey($locked->active_version_id)->update([
                    'status' => DatasetVersion::STATUS_UNPUBLISHED,
                    'unpublished_at' => now(),
                ]);
            }
            $prevVersionId = $locked->active_version_id;
            $locked->update([
                'active_version_id' => null,
                'updated_by' => $actor->id,
            ]);

            $this->logAudit($actor, 'unpublish', 'Dataset', $locked->id, "{$locked->period_key} ({$locked->data_type})", [
                'unpublished_version_id' => $prevVersionId,
            ], $ip);

            DB::afterCommit(fn () => No2QueryService::bumpCache());
            return $locked->fresh();
        });
    }

    public function softDeleteDataset(Dataset $dataset, User $actor, ?string $ip = null): void
    {
        DB::transaction(function () use ($dataset, $actor, $ip) {
            $locked = Dataset::whereKey($dataset->id)->lockForUpdate()->firstOrFail();
            if ($locked->active_version_id) {
                DatasetVersion::whereKey($locked->active_version_id)->update([
                    'status' => DatasetVersion::STATUS_UNPUBLISHED,
                    'unpublished_at' => now(),
                ]);
                $locked->active_version_id = null;
            }
            $locked->updated_by = $actor->id;
            $locked->save();
            $locked->delete();

            $this->logAudit($actor, 'soft_delete', 'Dataset', $locked->id, "{$locked->period_key} ({$locked->data_type})", [
                'deleted_at' => now()->toIso8601String(),
            ], $ip);

            DB::afterCommit(fn () => No2QueryService::bumpCache());
        });
    }

    public function restoreDataset(Dataset $dataset, User $actor, ?string $ip = null): Dataset
    {
        $conflict = Dataset::where('year', $dataset->year)
            ->where('month', $dataset->month)
            ->where('data_type', $dataset->data_type)
            ->first();
        if ($conflict) {
            throw ValidationException::withMessages([
                'restore' => ["Tidak dapat memulihkan: dataset aktif {$dataset->period_key} ({$dataset->data_type}) sudah ada."],
            ]);
        }

        return DB::transaction(function () use ($dataset, $actor, $ip) {
            $dataset->restore();
            $dataset->update([
                'active_version_id' => null,
                'updated_by' => $actor->id,
            ]);

            // Restored datasets always return as DRAFT (never auto-published)
            $latest = $dataset->versions()->first();
            if ($latest) {
                $latest->update([
                    'status' => DatasetVersion::STATUS_DRAFT,
                    'validation_status' => DatasetVersion::VALIDATION_PENDING,
                    'validated_at' => null,
                    'validated_by' => null,
                ]);
            }

            $this->logAudit($actor, 'restore_as_draft', 'Dataset', $dataset->id, "{$dataset->period_key} ({$dataset->data_type})", [
                'restored_version_id' => $latest?->id,
            ], $ip);

            return $dataset->fresh();
        });
    }

    public function logAudit(User $actor, string $action, string $objectType, ?int $objectId, string $objectLabel, array $changes = [], ?string $ip = null): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_email' => $actor->email,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'object_label' => $objectLabel,
            'changes' => $changes,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }

    /**
     * @param array<int, array{district_id:int, value:mixed, unavailable_reason?:?string}> $rows
     */
    private function syncObservations(DatasetVersion $version, array $rows, string $inputUnit): void
    {
        $validDistrictIds = District::pluck('id')->all();
        $validSet = array_flip($validDistrictIds);
        $seen = [];

        foreach ($rows as $row) {
            $did = (int) ($row['district_id'] ?? 0);
            if (! isset($validSet[$did])) {
                throw ValidationException::withMessages([
                    'district_id' => ["ID wilayah tidak dikenal: {$did}."],
                ]);
            }
            if (isset($seen[$did])) {
                throw ValidationException::withMessages([
                    'district_id' => ["Duplikasi baris untuk wilayah ID {$did}."],
                ]);
            }
            $seen[$did] = true;

            $raw = $row['value'] ?? null;
            $floatVal = null;
            if ($raw !== null && $raw !== '') {
                if (! is_numeric($raw)) {
                    throw ValidationException::withMessages([
                        'values' => ["Nilai non-numerik pada wilayah ID {$did}."],
                    ]);
                }
                $floatVal = (float) $raw;
            }

            $canonical = $this->toCanonicalMolM2($floatVal, $inputUnit);
            $reason = $canonical === null ? ($row['unavailable_reason'] ?? null) : null;

            No2Observation::updateOrCreate(
                [
                    'dataset_version_id' => $version->id,
                    'district_id' => $did,
                ],
                [
                    'value_mol_m2' => $canonical,
                    'is_negative' => $canonical !== null && $canonical < 0,
                    'unavailable_reason' => $reason !== null ? mb_substr(trim((string) $reason), 0, 255) : null,
                ]
            );
        }
    }
}
