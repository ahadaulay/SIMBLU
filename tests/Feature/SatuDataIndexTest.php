<?php

namespace Tests\Feature;

use App\Livewire\IndicatorTable;
use App\Livewire\ReportEditor;
use App\Models\DataCollection;
use App\Models\Indicator;
use App\Models\IndicatorAssignment;
use App\Models\IndicatorCategory;
use App\Models\IndicatorGroup;
use App\Models\ReportingCycle;
use App\Models\ReportingPeriod;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportWorkflow;
use Database\Seeders\AdminSeeder;
use Database\Seeders\Iapt2026Seeder;
use Database\Seeders\Reporting2026Seeder;
use Database\Seeders\UnitAccountSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SatuDataIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_dynamic_table_hides_duplicate_uraian_column_and_auto_fills_row_label(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $unit = Unit::create(['code' => 'UMUM', 'name' => 'Bagian Umum']);
        $operator = User::factory()->create(['role' => 'UNIT', 'unit_id' => $unit->id]);
        $collection = DataCollection::create(['name' => 'Instrumen IAPT', 'created_by' => $admin->id]);
        $cycle = ReportingCycle::create(['collection_id' => $collection->id, 'year' => 2026, 'frequency' => 'YEARLY', 'created_by' => $admin->id]);
        $period = ReportingPeriod::create(['cycle_id' => $cycle->id, 'year' => 2026, 'quarter' => 1, 'deadline' => '2026-12-31', 'status' => 'OPEN']);
        $group = IndicatorGroup::create(['name' => 'Indikator Instrumen IAPT', 'created_by' => $admin->id]);
        $category = IndicatorCategory::create(['group_id' => $group->id, 'code' => 'IAPT-01', 'name' => 'Kerja Sama']);

        $indicator = Indicator::create([
            'category_id' => $category->id,
            'code' => 'KJS-01',
            'name' => 'Daftar Mitra Kerja Sama',
            'form_type' => 'DYNAMIC',
            'aggregation' => 'SUM',
            'result_field' => 'jumlah',
            'fields' => [
                ['code' => 'nama', 'label' => 'Nama Mitra', 'type' => 'TEXT', 'unit' => '', 'required' => true, 'decimals' => 0, 'min' => null, 'max' => null, 'options' => '', 'operation' => 'SUM', 'operands' => ''],
                ['code' => 'jumlah', 'label' => 'Jumlah', 'type' => 'NUMBER', 'unit' => 'dokumen', 'required' => true, 'decimals' => 0, 'min' => 0, 'max' => null, 'options' => '', 'operation' => 'SUM', 'operands' => ''],
            ],
            'items' => [],
            'created_by' => $admin->id,
        ]);

        IndicatorAssignment::create([
            'period_id' => $period->id,
            'unit_id' => $unit->id,
            'indicator_id' => $indicator->id,
            'responsible_user_id' => $operator->id,
            'required' => true,
            'assigned_by' => $admin->id,
        ]);

        $this->actingAs($operator);
        $report = app(ReportWorkflow::class)->start($period->id, $operator);
        $entry = $report->entries()->sole();

        Livewire::test(ReportEditor::class, ['reportId' => $report->id])
            ->assertDontSee('Butir / uraian')
            ->assertSee('Nama Mitra')
            ->assertSee('Jumlah')
            ->call('addRow', $entry->id)
            ->set('sections.'.$entry->id.'.rows.0.values.nama', 'Pemko Padangsidimpuan')
            ->set('sections.'.$entry->id.'.rows.0.values.jumlah', 3)
            ->call('submit')
            ->assertHasNoErrors();

        $report->refresh();
        $entry->refresh();
        $this->assertSame('SUBMITTED', $report->status);
        $this->assertSame('Pemko Padangsidimpuan', $entry->rows[0]['label']);
        $this->assertEquals(3, $entry->rows[0]['values']['jumlah']);
    }

    public function test_indicator_satudata_index_can_be_searched_filtered_and_edited_without_bumping_version(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $group = IndicatorGroup::create(['name' => 'Indikator Instrumen IAPT', 'created_by' => $admin->id]);
        $category = IndicatorCategory::create(['group_id' => $group->id, 'code' => 'MUTU', 'name' => 'Mutu']);

        $this->actingAs($admin);

        Livewire::test(IndicatorTable::class)
            ->call('openCreateModal')
            ->set('form.category_id', (string) $category->id)
            ->set('form.code', 'IAPT-AKR')
            ->set('form.name', 'Status Akreditasi Prodi')
            ->set('form.satudata_topic', 'MUTU')
            ->set('form.satudata_keywords', 'BAN-PT, LAMDIK, akreditasi')
            ->set('form.satudata_public', true)
            ->call('save')
            ->assertHasNoErrors();

        $indicator = Indicator::where('code', 'IAPT-AKR')->firstOrFail();
        $this->assertSame(1, $indicator->version);
        $this->assertSame('MUTU', $indicator->satudata_topic);
        $this->assertTrue($indicator->satudata_public);

        Livewire::test(IndicatorTable::class)
            ->set('search', 'LAMDIK')
            ->set('topicFilter', 'MUTU')
            ->assertSee('Status Akreditasi Prodi')
            ->set('topicFilter', 'SDM')
            ->assertDontSee('Status Akreditasi Prodi');

        // Editing only SatuData index fields does not bump version.
        Livewire::test(IndicatorTable::class)
            ->call('openEditModal', $indicator->id)
            ->set('form.satudata_keywords', 'BAN-PT, LAMDIK, akreditasi, unggul')
            ->set('form.satudata_public', false)
            ->call('save')
            ->assertHasNoErrors();

        $indicator->refresh();
        $this->assertSame(1, $indicator->version);
        $this->assertFalse($indicator->satudata_public);

        // Editing structural name still bumps version.
        Livewire::test(IndicatorTable::class)
            ->call('openEditModal', $indicator->id)
            ->set('form.name', 'Status Akreditasi Program Studi')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, $indicator->fresh()->version);
    }

    public function test_separated_2026_seeders_seed_indexed_kinerja_unit_and_39_iapt_indicators_for_lpm(): void
    {
        config()->set('reporting.seed_admin.email', 'superadmin@example.test');
        config()->set('reporting.seed_admin.password', 'AdminPassword123');
        config()->set('reporting.seed_unit.password', 'UnitPassword123');

        $this->seed([
            AdminSeeder::class,
            UnitSeeder::class,
            UnitAccountSeeder::class,
            Reporting2026Seeder::class,
            Iapt2026Seeder::class,
        ]);

        // Seeder 1: Data Kinerja Layanan Unit 2026 (66 indikator ter-index SatuData).
        $this->assertSame(66, Indicator::where('code', 'like', 'KL26-%')->whereNotNull('satudata_topic')->count());
        $this->assertSame(66, Indicator::where('code', 'like', 'KL26-%')->whereNotNull('satudata_keywords')->count());
        $this->assertSame(0, Indicator::where('code', 'like', 'KL26-%')->where('version', '>', 1)->count());

        // Seeder 2: Instrumen IAPT 2026 (6 kriteria, 39 indikator dinamis Nama Dokumen + File, semua ke unit LPM).
        $this->assertDatabaseHas('data_collections', ['name' => DataCollection::DEFAULT_NAME]);
        $this->assertDatabaseHas('data_collections', ['name' => Iapt2026Seeder::COLLECTION_NAME]);
        $iaptGroup = IndicatorGroup::where('name', Iapt2026Seeder::GROUP_NAME)->firstOrFail();
        $this->assertSame([
            'Budaya Mutu',
            'Relevansi Pendidikan',
            'Relevansi Penelitian',
            'Relevansi PkM',
            'Akuntabilitas',
            'Diferensiasi Misi',
        ], IndicatorCategory::where('group_id', $iaptGroup->id)->orderBy('code')->pluck('name')->all());

        $iaptIndicators = Indicator::where('code', 'like', 'IAPT26-%')->orderBy('code')->get();
        $this->assertCount(39, $iaptIndicators);
        $this->assertSame('Sistem Penjaminan Mutu Internal (SPMI)', $iaptIndicators->first()->name);
        $this->assertSame('Pengakuan & Rekognisi Eksternal Keunggulan Misi', $iaptIndicators->last()->name);

        $iaptIndicators->each(function (Indicator $indicator): void {
            $this->assertSame('DYNAMIC', $indicator->form_type);
            $this->assertSame('DETAIL', $indicator->aggregation);
            $this->assertSame('nama_dokumen', $indicator->result_field);
            $this->assertSame(['nama_dokumen', 'file'], array_column($indicator->fields, 'code'));
            $this->assertSame(['TEXT', 'FILE'], array_column($indicator->fields, 'type'));
            $this->assertNotNull($indicator->satudata_topic);
            $this->assertNotNull($indicator->satudata_keywords);
        });

        // Seluruh 39 indikator IAPT ditugaskan khusus ke unit LPM.
        $lpm = Unit::where('code', 'LPM')->firstOrFail();
        $iaptPeriod = ReportingPeriod::whereHas('cycle.collection', fn ($q) => $q->where('name', Iapt2026Seeder::COLLECTION_NAME))->firstOrFail();
        $this->assertSame(39, IndicatorAssignment::where('period_id', $iaptPeriod->id)->count());
        $this->assertSame(39, IndicatorAssignment::where('period_id', $iaptPeriod->id)->where('unit_id', $lpm->id)->count());

        // Pencarian lintas event berdasarkan topik MUTU menemukan indikator Kinerja Layanan dan IAPT.
        $mutuCodes = Indicator::where('satudata_topic', 'MUTU')->pluck('code')->all();
        $this->assertContains('KL26-LPM-01', $mutuCodes);
        $this->assertContains('IAPT26-01', $mutuCodes);

        // Idempotent saat dijalankan ulang.
        $indicatorCount = Indicator::count();
        $assignmentCount = IndicatorAssignment::count();
        $this->seed(Iapt2026Seeder::class);
        $this->assertSame($indicatorCount, Indicator::count());
        $this->assertSame($assignmentCount, IndicatorAssignment::count());
    }
}
