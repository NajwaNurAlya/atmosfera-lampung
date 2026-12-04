<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Dataset;
use App\Models\DatasetVersion;
use App\Models\District;
use App\Models\SpatialLayer;
use App\Services\DatasetWorkflowService;
use App\Services\No2QueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatasetController extends Controller
{
    public function __construct(private readonly DatasetWorkflowService $workflow)
    {
    }

    public function dashboard(): View
    {
        $publishedCount = Dataset::published()->count();
        $draftCount = DatasetVersion::whereIn('status', [DatasetVersion::STATUS_DRAFT, DatasetVersion::STATUS_VALIDATED])
            ->whereHas('dataset')
            ->count();
        $trashedCount = Dataset::onlyTrashed()->count();
        $layerCount = SpatialLayer::count();
        $recentLogs = AuditLog::orderByDesc('created_at')->limit(8)->get();

        return view('admin.dashboard', [
            'publishedCount' => $publishedCount,
            'draftCount' => $draftCount,
            'trashedCount' => $trashedCount,
            'layerCount' => $layerCount,
            'districtCount' => District::count(),
            'recentLogs' => $recentLogs,
        ]);
    }

    public function index(Request $request): View
    {
        $query = Dataset::query()
            ->with(['activeVersion', 'versions' => fn ($q) => $q->orderByDesc('version_number')])
            ->orderByDesc('year')
            ->orderByDesc('month');

        if ($request->filled('data_type') && in_array($request->query('data_type'), ['OBSERVASI', 'SIMULASI'], true)) {
            $query->where('data_type', $request->query('data_type'));
        }
        if ($request->filled('year')) {
            $query->where('year', (int) $request->query('year'));
        }
        if ($request->query('status') === 'published') {
            $query->whereNotNull('active_version_id');
        } elseif ($request->query('status') === 'draft') {
            $query->whereNull('active_version_id');
        }

        $datasets = $query->paginate(20)->withQueryString();

        return view('admin.datasets.index', [
            'datasets' => $datasets,
            'filters' => $request->only(['data_type', 'year', 'status']),
        ]);
    }

    public function create(): View
    {
        $districts = District::orderBy('regency')->orderBy('name')->get(['id', 'code', 'name', 'regency']);
        return view('admin.datasets.create', [
            'districts' => $districts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'data_type' => ['required', 'in:OBSERVASI,SIMULASI'],
            'input_unit' => ['required', 'in:umol/m2,mol/m2'],
            'source_name' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'rows' => ['nullable', 'array'],
        ]);

        $rows = $request->hasFile('csv_file')
            ? $this->parseCsvFile($request->file('csv_file')->getRealPath())
            : $this->extractFormRows($request->input('rows', []));

        $version = $this->workflow->createDraftDataset(
            $validated,
            $rows,
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('admin.datasets.validate.view', $version->dataset_id)
            ->with('status', 'Draft periode berhasil disimpan. Lanjutkan ke langkah Validasi.');
    }

    public function show(Dataset $dataset): View
    {
        $dataset->load([
            'activeVersion.observations.district',
            'versions' => fn ($q) => $q->orderByDesc('version_number')->with(['observations.district', 'publisher', 'validator']),
        ]);

        $displayVersion = $dataset->latestDraftVersion() ?? $dataset->activeVersion ?? $dataset->versions->first();

        return view('admin.datasets.show', [
            'dataset' => $dataset,
            'displayVersion' => $displayVersion,
            'draftVersion' => $dataset->latestDraftVersion(),
        ]);
    }

    public function edit(Dataset $dataset): View
    {
        $draft = $this->workflow->getOrCreateEditableDraft($dataset, request()->user());
        $draft->load('observations');
        $districts = District::orderBy('regency')->orderBy('name')->get(['id', 'code', 'name', 'regency']);
        $obsMap = $draft->observations->keyBy('district_id');

        return view('admin.datasets.edit', [
            'dataset' => $dataset,
            'draft' => $draft,
            'districts' => $districts,
            'obsMap' => $obsMap,
        ]);
    }

    public function update(Request $request, Dataset $dataset): RedirectResponse
    {
        $validated = $request->validate([
            'version_id' => ['required', 'integer'],
            'lock_version' => ['required', 'integer'],
            'input_unit' => ['required', 'in:umol/m2,mol/m2'],
            'source_name' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'rows' => ['nullable', 'array'],
        ]);

        $version = DatasetVersion::where('dataset_id', $dataset->id)
            ->whereKey((int) $validated['version_id'])
            ->firstOrFail();

        $rows = $request->hasFile('csv_file')
            ? $this->parseCsvFile($request->file('csv_file')->getRealPath())
            : $this->extractFormRows($request->input('rows', []));

        $this->workflow->updateDraftVersion(
            $version,
            $validated,
            $rows,
            (int) $validated['lock_version'],
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('admin.datasets.validate.view', $dataset->id)
            ->with('status', 'Perubahan draft disimpan. Validasi sebelumnya telah direset — silakan validasi ulang.');
    }

    public function validateView(Dataset $dataset): View
    {
        $draft = $dataset->latestDraftVersion() ?? $dataset->activeVersion ?? $dataset->versions()->firstOrFail();
        $draft->load('observations.district');

        return view('admin.datasets.validation', [
            'dataset' => $dataset,
            'version' => $draft,
        ]);
    }

    public function runValidation(Request $request, Dataset $dataset): RedirectResponse
    {
        $draft = $dataset->latestDraftVersion();
        if (! $draft) {
            return redirect()->route('admin.datasets.show', $dataset)->withErrors(['validation' => 'Tidak ada draft yang perlu divalidasi.']);
        }

        $this->workflow->validateDraftVersion($draft, $request->user(), $request->ip());

        return redirect()
            ->route('admin.datasets.validate.view', $dataset->id)
            ->with('status', 'Validasi server selesai dijalankan.');
    }

    public function preview(Dataset $dataset): View|RedirectResponse
    {
        $draft = $dataset->latestDraftVersion();
        if (! $draft || $draft->status !== DatasetVersion::STATUS_VALIDATED) {
            return redirect()
                ->route('admin.datasets.validate.view', $dataset->id)
                ->withErrors(['validation' => 'Draft harus lolos validasi server sebelum membuka Pratinjau Publikasi.']);
        }

        $draft->load('observations.district');
        $active = $dataset->activeVersion?->load('observations');
        $activeMap = $active ? $active->observations->keyBy('district_id') : collect();

        return view('admin.datasets.preview', [
            'dataset' => $dataset,
            'draft' => $draft,
            'activeVersion' => $active,
            'activeMap' => $activeMap,
        ]);
    }

    public function publish(Request $request, Dataset $dataset): RedirectResponse
    {
        $validated = $request->validate([
            'version_id' => ['required', 'integer'],
            'lock_version' => ['required', 'integer'],
        ]);

        $version = DatasetVersion::where('dataset_id', $dataset->id)
            ->whereKey((int) $validated['version_id'])
            ->firstOrFail();

        $published = $this->workflow->publishVersion(
            $version,
            (int) $validated['lock_version'],
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('admin.datasets.show', $dataset->id)
            ->with('status', "Versi v{$published->version_number} berhasil dipublikasikan secara atomik.")
            ->with('published_period', $dataset->period_key)
            ->with('published_type', $dataset->data_type);
    }

    public function unpublish(Request $request, Dataset $dataset): RedirectResponse
    {
        $this->workflow->unpublishDataset($dataset, $request->user(), $request->ip());

        return redirect()
            ->route('admin.datasets.show', $dataset->id)
            ->with('status', "Dataset {$dataset->period_key} ({$dataset->data_type}) telah ditarik dari tampilan publik.");
    }

    public function destroy(Request $request, Dataset $dataset): RedirectResponse
    {
        $label = "{$dataset->period_key} ({$dataset->data_type})";
        $this->workflow->softDeleteDataset($dataset, $request->user(), $request->ip());

        return redirect()
            ->route('admin.datasets.index')
            ->with('status', "Dataset {$label} dipindahkan ke Sampah. Geometri kecamatan tidak dihapus.");
    }

    public function trash(): View
    {
        $trashed = Dataset::onlyTrashed()
            ->with(['versions' => fn ($q) => $q->orderByDesc('version_number')])
            ->orderByDesc('deleted_at')
            ->paginate(20);

        return view('admin.datasets.trash', [
            'trashed' => $trashed,
        ]);
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $dataset = Dataset::onlyTrashed()->findOrFail($id);
        $this->workflow->restoreDataset($dataset, $request->user(), $request->ip());

        return redirect()
            ->route('admin.datasets.show', $dataset->id)
            ->with('status', "Dataset {$dataset->period_key} ({$dataset->data_type}) dipulihkan sebagai Draft (belum dipublikasikan).");
    }

    public function spatialLayers(): View
    {
        $layers = SpatialLayer::orderBy('id')->get();
        return view('admin.spatial-layers', [
            'layers' => $layers,
            'districtCount' => District::count(),
        ]);
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::orderByDesc('created_at')->paginate(30);
        return view('admin.audit-logs', [
            'logs' => $logs,
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $districts = District::orderBy('regency')->orderBy('name')->get(['code', 'name', 'regency']);
        return response()->streamDownload(function () use ($districts) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['code', 'name', 'regency', 'value', 'unavailable_reason']);
            foreach ($districts as $d) {
                fputcsv($out, array_map([No2QueryService::class, 'escapeCsvCell'], [
                    $d->code, $d->name, $d->regency, '', '',
                ]));
            }
            fclose($out);
        }, 'template-input-no2-37-kecamatan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function extractFormRows(array $inputRows): array
    {
        $rows = [];
        foreach ($inputRows as $districtId => $item) {
            $rows[] = [
                'district_id' => (int) $districtId,
                'value' => $item['value'] ?? null,
                'unavailable_reason' => $item['unavailable_reason'] ?? null,
            ];
        }
        return $rows;
    }

    private function parseCsvFile(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw ValidationException::withMessages(['csv_file' => ['File CSV tidak dapat dibaca.']]);
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            throw ValidationException::withMessages(['csv_file' => ['Header CSV kosong.']]);
        }

        // Strip UTF-8 BOM if present
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        if (! in_array('code', $header, true) || ! in_array('value', $header, true)) {
            fclose($handle);
            throw ValidationException::withMessages([
                'csv_file' => ['Struktur CSV tidak valid. Kolom wajib: code, value (opsional: unavailable_reason).'],
            ]);
        }

        $districtsByCode = District::pluck('id', 'code')->all();
        $rows = [];
        $seenCodes = [];
        $line = 1;

        while (($raw = fgetcsv($handle)) !== false) {
            $line++;
            if (count($raw) === 1 && trim((string) $raw[0]) === '') {
                continue;
            }
            if (count($raw) < count($header)) {
                $raw = array_pad($raw, count($header), null);
            }
            $assoc = array_combine($header, array_slice($raw, 0, count($header)));
            $code = trim((string) ($assoc['code'] ?? ''));

            if (! isset($districtsByCode[$code])) {
                fclose($handle);
                throw ValidationException::withMessages([
                    'csv_file' => ["Baris {$line}: kode wilayah tidak dikenal '{$code}'. Gunakan template CSV resmi aplikasi."],
                ]);
            }
            if (isset($seenCodes[$code])) {
                fclose($handle);
                throw ValidationException::withMessages([
                    'csv_file' => ["Baris {$line}: duplikasi kode wilayah '{$code}'."],
                ]);
            }
            $seenCodes[$code] = true;

            $val = isset($assoc['value']) ? trim((string) $assoc['value']) : '';
            $val = str_replace(',', '.', $val);

            $rows[] = [
                'district_id' => $districtsByCode[$code],
                'value' => $val === '' ? null : $val,
                'unavailable_reason' => $assoc['unavailable_reason'] ?? null,
            ];
        }

        fclose($handle);
        return $rows;
    }
}
