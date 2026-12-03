<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Dataset;
use App\Models\DatasetVersion;
use App\Models\District;
use App\Models\No2Observation;
use App\Models\User;
use App\Services\DatasetWorkflowService;
use App\Services\No2QueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AtmosferaWebGisTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $districts = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@atmosfera.test',
            'password' => 'SuperSecret123!',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Seed minimal distinct districts including Rajabasa vs Raja Basa
        $defs = [
            ['code' => 'KBL-RAJABASA', 'name' => 'Rajabasa', 'regency' => 'Kota Bandar Lampung'],
            ['code' => 'LSL-RAJA-BASA', 'name' => 'Raja Basa', 'regency' => 'Lampung Selatan'],
            ['code' => 'LSL-BAKAUHENI', 'name' => 'Bakauheni', 'regency' => 'Lampung Selatan'],
        ];

        foreach ($defs as $idx => $d) {
            $this->districts[] = District::create([
                'code' => $d['code'],
                'source_fid' => $idx + 1,
                'name' => $d['name'],
                'regency' => $d['regency'],
                'area_km2' => 50.0,
                'geom_geojson' => ['type' => 'MultiPolygon', 'coordinates' => [[[[105.2, -5.4], [105.3, -5.4], [105.3, -5.5], [105.2, -5.5], [105.2, -5.4]]]]],
            ]);
        }
    }

    public function test_public_cannot_access_admin_crud_endpoints(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/data-no2')->assertRedirect('/admin/login');
        $this->post('/admin/data-no2', [])->assertRedirect('/admin/login');
        $this->postJson('/admin/data-no2', [])->assertStatus(401);
    }

    public function test_rajabasa_bandar_lampung_and_raja_basa_lampung_selatan_are_distinct(): void
    {
        $this->assertDatabaseHas('districts', ['code' => 'KBL-RAJABASA', 'regency' => 'Kota Bandar Lampung']);
        $this->assertDatabaseHas('districts', ['code' => 'LSL-RAJA-BASA', 'regency' => 'Lampung Selatan']);
        $this->assertCount(3, District::all());
    }

    public function test_draft_and_unpublished_data_never_leak_to_public_api(): void
    {
        $svc = app(DatasetWorkflowService::class);
        $rows = array_map(fn ($d) => ['district_id' => $d->id, 'value' => 25.0], $this->districts);

        $draft = $svc->createDraftDataset([
            'year' => 2026,
            'month' => 2,
            'data_type' => 'SIMULASI',
            'input_unit' => 'umol/m2',
            'source_name' => 'Uji Draft',
        ], $rows, $this->admin);

        // Public APIs must not see draft
        $this->getJson('/api/v1/periods?data_type=SIMULASI')
            ->assertOk()
            ->assertJsonCount(0, 'periods');

        $this->getJson('/api/v1/choropleth?mode=monthly&period=2026-02&data_type=SIMULASI')
            ->assertOk()
            ->assertJsonPath('meta.period_unavailable', true);

        // Validate & publish
        $validated = $svc->validateDraftVersion($draft, $this->admin);
        $svc->publishVersion($validated, $validated->lock_version, $this->admin);

        $this->getJson('/api/v1/periods?data_type=SIMULASI')
            ->assertOk()
            ->assertJsonCount(1, 'periods');

        // Unpublish -> hidden again
        $svc->unpublishDataset($draft->dataset, $this->admin);
        $this->getJson('/api/v1/periods?data_type=SIMULASI')
            ->assertOk()
            ->assertJsonCount(0, 'periods');
    }

    public function test_unit_conversion_null_vs_zero_and_negative_values_preserved(): void
    {
        $svc = app(DatasetWorkflowService::class);
        $rows = [
            ['district_id' => $this->districts[0]->id, 'value' => 25.5], // 25.5 umol/m2 -> 2.55e-5 mol/m2
            ['district_id' => $this->districts[1]->id, 'value' => -1.98], // negative preserved
            ['district_id' => $this->districts[2]->id, 'value' => null, 'unavailable_reason' => 'Tutupan awan'], // null != 0
        ];

        $v = $svc->createDraftDataset([
            'year' => 2026,
            'month' => 3,
            'data_type' => 'OBSERVASI',
            'input_unit' => 'umol/m2',
            'source_name' => 'S5P',
        ], $rows, $this->admin);

        $v = $svc->validateDraftVersion($v, $this->admin);
        $this->assertEquals(DatasetVersion::VALIDATION_PASSED_WITH_WARNINGS, $v->validation_status);
        $svc->publishVersion($v, $v->lock_version, $this->admin);

        $obs0 = No2Observation::where('dataset_version_id', $v->id)->where('district_id', $this->districts[0]->id)->first();
        $obs1 = No2Observation::where('dataset_version_id', $v->id)->where('district_id', $this->districts[1]->id)->first();
        $obs2 = No2Observation::where('dataset_version_id', $v->id)->where('district_id', $this->districts[2]->id)->first();

        $this->assertEqualsWithDelta(2.55e-5, $obs0->value_mol_m2, 1e-12);
        $this->assertEqualsWithDelta(-1.98e-6, $obs1->value_mol_m2, 1e-12);
        $this->assertTrue($obs1->is_negative);
        $this->assertNull($obs2->value_mol_m2);
        $this->assertSame('Tutupan awan', $obs2->unavailable_reason);
    }

    public function test_observasi_and_simulasi_do_not_overwrite_or_mix(): void
    {
        $svc = app(DatasetWorkflowService::class);

        $obsV = $svc->createDraftDataset([
            'year' => 2026, 'month' => 4, 'data_type' => 'OBSERVASI', 'input_unit' => 'umol/m2', 'source_name' => 'S5P',
        ], array_map(fn ($d) => ['district_id' => $d->id, 'value' => 20.0], $this->districts), $this->admin);
        $obsV = $svc->validateDraftVersion($obsV, $this->admin);
        $svc->publishVersion($obsV, $obsV->lock_version, $this->admin);

        $simV = $svc->createDraftDataset([
            'year' => 2026, 'month' => 4, 'data_type' => 'SIMULASI', 'input_unit' => 'umol/m2', 'source_name' => 'Simulasi',
        ], array_map(fn ($d) => ['district_id' => $d->id, 'value' => 99.0], $this->districts), $this->admin);
        $simV = $svc->validateDraftVersion($simV, $this->admin);
        $svc->publishVersion($simV, $simV->lock_version, $this->admin);

        $obsResp = $this->getJson('/api/v1/choropleth?mode=monthly&period=2026-04&data_type=OBSERVASI')->assertOk()->json();
        $simResp = $this->getJson('/api/v1/choropleth?mode=monthly&period=2026-04&data_type=SIMULASI')->assertOk()->json();

        $this->assertEquals(20.0, $obsResp['items'][$this->districts[0]->id]['value_umol']);
        $this->assertEquals(99.0, $simResp['items'][$this->districts[0]->id]['value_umol']);
    }

    public function test_validation_failure_blocks_publish_and_edit_invalidates_validation(): void
    {
        $svc = app(DatasetWorkflowService::class);
        $rows = [
            ['district_id' => $this->districts[0]->id, 'value' => 22.0],
            ['district_id' => $this->districts[1]->id, 'value' => null], // missing without reason
            ['district_id' => $this->districts[2]->id, 'value' => 18.0],
        ];

        $v = $svc->createDraftDataset([
            'year' => 2026, 'month' => 5, 'data_type' => 'SIMULASI', 'input_unit' => 'umol/m2', 'source_name' => 'Simulasi',
        ], $rows, $this->admin);

        $v = $svc->validateDraftVersion($v, $this->admin);
        $this->assertEquals(DatasetVersion::VALIDATION_FAILED, $v->validation_status);

        // Cannot bypass publish
        $this->expectException(ValidationException::class);
        $svc->publishVersion($v, $v->lock_version, $this->admin);
    }

    public function test_edit_invalidates_validation_and_optimistic_lock_prevents_overwrite(): void
    {
        $svc = app(DatasetWorkflowService::class);
        $rows = array_map(fn ($d) => ['district_id' => $d->id, 'value' => 21.0], $this->districts);

        $v = $svc->createDraftDataset([
            'year' => 2026, 'month' => 6, 'data_type' => 'SIMULASI', 'input_unit' => 'umol/m2', 'source_name' => 'Sim',
        ], $rows, $this->admin);
        $v = $svc->validateDraftVersion($v, $this->admin);
        $this->assertEquals(DatasetVersion::STATUS_VALIDATED, $v->status);

        $oldLockVersion = $v->lock_version;

        // Edit resets validation
        $updated = $svc->updateDraftVersion($v, ['input_unit' => 'umol/m2', 'source_name' => 'Sim'], [
            ['district_id' => $this->districts[0]->id, 'value' => 30.0],
            ['district_id' => $this->districts[1]->id, 'value' => 21.0],
            ['district_id' => $this->districts[2]->id, 'value' => 21.0],
        ], $oldLockVersion, $this->admin);

        $this->assertEquals(DatasetVersion::STATUS_DRAFT, $updated->status);
        $this->assertEquals(DatasetVersion::VALIDATION_PENDING, $updated->validation_status);

        // Stale lock_version throws conflict
        $this->expectException(ValidationException::class);
        $svc->updateDraftVersion($updated, ['input_unit' => 'umol/m2', 'source_name' => 'Sim'], $rows, $oldLockVersion, $this->admin);
    }

    public function test_end_to_end_simulasi_february_2026_lifecycle(): void
    {
        $this->actingAs($this->admin);

        // 1. Create Feb 2026 SIMULASI
        $payload = [
            'year' => 2026,
            'month' => 2,
            'data_type' => 'SIMULASI',
            'input_unit' => 'umol/m2',
            'source_name' => 'Simulasi E2E Feb 2026',
            'rows' => [
                $this->districts[0]->id => ['value' => '24.5'],
                $this->districts[1]->id => ['value' => '31.0'],
                $this->districts[2]->id => ['value' => '42.0'],
            ],
        ];
        $this->post('/admin/data-no2', $payload)->assertRedirect();

        $ds = Dataset::where('period_key', '2026-02')->where('data_type', 'SIMULASI')->firstOrFail();

        // 2. Validate & Publish
        $this->post("/admin/data-no2/{$ds->id}/validasi")->assertRedirect();
        $ds->refresh();
        $draft = $ds->latestDraftVersion();
        $this->assertEquals(DatasetVersion::STATUS_VALIDATED, $draft->status);

        $this->post("/admin/data-no2/{$ds->id}/publikasi", [
            'version_id' => $draft->id,
            'lock_version' => $draft->lock_version,
        ])->assertRedirect();

        // Double submit blocked
        $this->post("/admin/data-no2/{$ds->id}/publikasi", [
            'version_id' => $draft->id,
            'lock_version' => $draft->lock_version,
        ])->assertSessionHasErrors();

        // 3. Visible on public API
        $this->getJson('/api/v1/choropleth?mode=monthly&period=2026-02&data_type=SIMULASI')
            ->assertOk()
            ->assertJsonPath("items.{$this->districts[0]->id}.value_umol", 24.5);

        // 4. Edit as draft revision -> public still sees 24.5 until revision published
        $this->get("/admin/data-no2/{$ds->id}/edit")->assertOk();
        $ds->refresh();
        $rev = $ds->latestDraftVersion();

        $this->put("/admin/data-no2/{$ds->id}", [
            'version_id' => $rev->id,
            'lock_version' => $rev->lock_version,
            'input_unit' => 'umol/m2',
            'source_name' => 'Simulasi E2E Revisi',
            'rows' => [
                $this->districts[0]->id => ['value' => '33.3'],
                $this->districts[1]->id => ['value' => '31.0'],
                $this->districts[2]->id => ['value' => '42.0'],
            ],
        ])->assertRedirect();

        // Public still sees 24.5
        $this->getJson('/api/v1/choropleth?mode=monthly&period=2026-02&data_type=SIMULASI')
            ->assertOk()
            ->assertJsonPath("items.{$this->districts[0]->id}.value_umol", 24.5);

        // Validate & publish revision -> public now sees 33.3
        $this->post("/admin/data-no2/{$ds->id}/validasi")->assertRedirect();
        $rev->refresh();
        $this->post("/admin/data-no2/{$ds->id}/publikasi", [
            'version_id' => $rev->id,
            'lock_version' => $rev->lock_version,
        ])->assertRedirect();

        $this->getJson('/api/v1/choropleth?mode=monthly&period=2026-02&data_type=SIMULASI')
            ->assertOk()
            ->assertJsonPath("items.{$this->districts[0]->id}.value_umol", 33.3);

        // 5. Soft delete -> gone from public, districts geometry preserved
        $this->delete("/admin/data-no2/{$ds->id}")->assertRedirect();
        $this->assertCount(3, District::all());
        $this->getJson('/api/v1/periods?data_type=SIMULASI')->assertOk()->assertJsonCount(0, 'periods');

        // 6. Restore -> returns as DRAFT (still not in public!)
        $this->post("/admin/sampah/{$ds->id}/pulihkan")->assertRedirect();
        $this->getJson('/api/v1/periods?data_type=SIMULASI')->assertOk()->assertJsonCount(0, 'periods');
        $this->assertNull($ds->fresh()->active_version_id);

        // Audit log recorded operations
        $this->assertGreaterThan(0, AuditLog::count());
    }

    public function test_csv_formula_injection_is_escaped(): void
    {
        $this->assertSame("'=cmd|' /C calc'!A0", No2QueryService::escapeCsvCell("=cmd|' /C calc'!A0"));
        $this->assertSame("'+1+1", No2QueryService::escapeCsvCell('+1+1'));
        $this->assertSame('Rajabasa', No2QueryService::escapeCsvCell('Rajabasa'));
    }
}
