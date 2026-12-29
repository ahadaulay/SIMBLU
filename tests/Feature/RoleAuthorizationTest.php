<?php

namespace Tests\Feature;

use App\Livewire\AssignmentTable;
use App\Livewire\CategoryTable;
use App\Livewire\DataCollectionTable;
use App\Livewire\ImportTable;
use App\Livewire\IndicatorDataTable;
use App\Livewire\IndicatorTable;
use App\Livewire\MetricTable;
use App\Livewire\PeriodChecklist;
use App\Livewire\RecapTable;
use App\Livewire\ReportEditor;
use App\Livewire\ReportingCycleTable;
use App\Livewire\ReportingDashboard;
use App\Livewire\ReportTable;
use App\Livewire\UnitTable;
use App\Livewire\UserTable;
use App\Models\DataCollection;
use App\Models\Indicator;
use App\Models\IndicatorAssignment;
use App\Models\IndicatorCategory;
use App\Models\IndicatorGroup;
use App\Models\RecapMetric;
use App\Models\ReportingCycle;
use App\Models\ReportingPeriod;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportRecap;
use App\Services\ReportWorkflow;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function amountField(): array
    {
        return [
            'code' => 'amount',
            'label' => 'Jumlah',
            'type' => 'NUMBER',
            'unit' => 'dokumen',
            'required' => true,
            'decimals' => 0,
            'min' => 0,
            'max' => '',
            'options' => '',
            'operation' => 'SUM',
            'operands' => '',
        ];
    }

    public function test_superadmin_manages_users_and_units_while_other_roles_are_blocked(): void
    {
        config()->set('reporting.seed_admin.email', 'superadmin@example.test');
        config()->set('reporting.seed_admin.password', 'SuperAdmin123');
        $this->seed(AdminSeeder::class);

        $superadmin = User::where('email', 'superadmin@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_SUPERADMIN, $superadmin->role);

        $unit = Unit::create(['code' => 'FTIK', 'name' => 'Fakultas Tarbiyah']);

        $this->actingAs($superadmin);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Unit Kerja')
            ->assertSee('Kelola User')
            ->assertSee('Indikator')
            ->assertSee('Pengumpulan Data');

        $this->get(route('units.index'))->assertOk()->assertSeeLivewire(UnitTable::class);
        $this->get(route('users.index'))->assertOk()->assertSee('Kelola User')->assertSeeLivewire(UserTable::class);

        // Superadmin can create an ADMIN account and filter by role.
        Livewire::test(UserTable::class)
            ->set('form.name', 'Admin Akademik')
            ->set('form.username', 'admin_akademik')
            ->set('form.email', 'admin.akademik@example.test')
            ->set('form.password', 'AdminPass123')
            ->set('form.role', User::ROLE_ADMIN)
            ->set('form.unit_id', $unit->id)
            ->set('form.active', true)
            ->call('save')
            ->assertHasNoErrors();

        $admin = User::where('email', 'admin.akademik@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertNull($admin->unit_id);

        Livewire::test(UserTable::class)
            ->set('roleFilter', User::ROLE_ADMIN)
            ->assertSee('Admin Akademik')
            ->assertDontSee('Super Admin');

        // Superadmin cannot demote or deactivate their own account.
        Livewire::test(UserTable::class)
            ->call('openEditModal', $superadmin->id)
            ->set('form.role', User::ROLE_ADMIN)
            ->call('save')
            ->assertHasErrors('form.role');

        $operator = User::factory()->create(['role' => User::ROLE_UNIT, 'unit_id' => $unit->id]);
        $pimpinan = User::factory()->create(['role' => User::ROLE_PIMPINAN]);

        // Admin sees Master Indikator & Pengumpulan Data, but NOT Unit Kerja or Kelola User.
        $this->actingAs($admin);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Kelola User')
            ->assertDontSee(route('units.index'), false)
            ->assertSee('Indikator')
            ->assertSee('Pengumpulan Data');

        foreach ([$admin, $operator, $pimpinan] as $restrictedUser) {
            $this->actingAs($restrictedUser);
            $this->get(route('units.index'))->assertForbidden();
            $this->get(route('users.index'))->assertForbidden();
            Livewire::test(UnitTable::class)->assertForbidden();
            Livewire::test(UserTable::class)->assertForbidden();
        }
    }

    public function test_admin_only_manages_own_or_superadmin_permitted_indicator_groups_and_collections(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $adminA = User::factory()->create(['name' => 'Admin Satu', 'role' => User::ROLE_ADMIN]);
        $adminB = User::factory()->create(['name' => 'Admin Dua', 'role' => User::ROLE_ADMIN]);
        $unit = Unit::create(['code' => 'LPM', 'name' => 'Lembaga Penjaminan Mutu']);
        $operator = User::factory()->create(['role' => User::ROLE_UNIT, 'unit_id' => $unit->id]);

        // Data owned by Superadmin / Admin B (not accessible by Admin A initially).
        $otherGroup = IndicatorGroup::create(['name' => 'Indikator Rahasia B', 'created_by' => $adminB->id]);
        $otherCategory = IndicatorCategory::create(['group_id' => $otherGroup->id, 'code' => 'RB-1', 'name' => 'Kategori B']);
        $otherIndicator = Indicator::create([
            'category_id' => $otherCategory->id,
            'code' => 'IND-B1',
            'name' => 'Indikator Milik B',
            'form_type' => 'SINGLE',
            'aggregation' => 'SUM',
            'result_field' => 'amount',
            'fields' => [$this->amountField()],
            'items' => [],
            'created_by' => $adminB->id,
        ]);
        $otherMetric = RecapMetric::create([
            'indicator_id' => $otherIndicator->id,
            'indicator_version' => 1,
            'code' => 'MET-B1',
            'name' => 'Metrik Milik B',
            'result_field' => 'amount',
            'aggregation' => 'SUM',
            'filter_values' => [],
        ]);

        $otherCollection = DataCollection::create(['name' => 'Pengumpulan Data B', 'created_by' => $adminB->id]);
        $otherCycle = ReportingCycle::create([
            'collection_id' => $otherCollection->id,
            'year' => 2026,
            'frequency' => 'YEARLY',
            'created_by' => $adminB->id,
        ]);
        $otherPeriod = ReportingPeriod::create([
            'cycle_id' => $otherCycle->id,
            'year' => 2026,
            'quarter' => 1,
            'deadline' => '2026-12-31',
            'status' => 'OPEN',
        ]);
        IndicatorAssignment::create([
            'period_id' => $otherPeriod->id,
            'unit_id' => $unit->id,
            'indicator_id' => $otherIndicator->id,
            'responsible_user_id' => $operator->id,
            'required' => true,
            'assigned_by' => $adminB->id,
        ]);

        // Admin A creates their own IndicatorGroup and DataCollection.
        $this->actingAs($adminA);
        Livewire::test(IndicatorDataTable::class)
            ->assertDontSee('Indikator Rahasia B')
            ->set('form.name', 'Indikator Milik A')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Indikator Milik A')
            ->assertSee('Dibuat oleh Anda');

        $ownGroup = IndicatorGroup::where('name', 'Indikator Milik A')->firstOrFail();
        $this->assertSame($adminA->id, $ownGroup->created_by);

        Livewire::test(CategoryTable::class, ['groupId' => $ownGroup->id])
            ->set('form.code', 'KA-1')
            ->set('form.name', 'Kategori A')
            ->call('save')
            ->assertHasNoErrors();
        $ownCategory = IndicatorCategory::where('group_id', $ownGroup->id)->firstOrFail();

        Livewire::test(IndicatorTable::class)
            ->assertDontSee('Indikator Milik B')
            ->set('form.category_id', (string) $ownCategory->id)
            ->set('form.code', 'IND-A1')
            ->set('form.name', 'Indikator Milik A1')
            ->call('save')
            ->assertHasNoErrors();
        $ownIndicator = Indicator::where('code', 'IND-A1')->firstOrFail();

        Livewire::test(DataCollectionTable::class)
            ->assertDontSee('Pengumpulan Data B')
            ->set('form.name', 'Pengumpulan Data A')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Pengumpulan Data A');
        $ownCollection = DataCollection::where('name', 'Pengumpulan Data A')->firstOrFail();

        Livewire::test(ReportingCycleTable::class, ['collectionId' => $ownCollection->id])
            ->call('openCreateForm')
            ->set('form.year', 2026)
            ->set('form.frequency', 'YEARLY')
            ->call('save')
            ->assertHasNoErrors();
        $ownCycle = ReportingCycle::where('collection_id', $ownCollection->id)->firstOrFail();
        $ownPeriod = $ownCycle->periods()->firstOrFail();

        Livewire::test(ReportingCycleTable::class, ['collectionId' => $ownCollection->id])
            ->call('openDetail', $ownCycle->id)
            ->set('segmentStatuses.'.$ownPeriod->id, 'OPEN')
            ->call('saveStatuses')
            ->assertHasNoErrors();

        // Admin A can assign active units to their own period & indicator, and import into them.
        Livewire::test(AssignmentTable::class)
            ->set('indicatorGroupId', (string) $ownGroup->id)
            ->set('form.period_id', (string) $ownPeriod->id)
            ->set('form.unit_id', (string) $unit->id)
            ->set('form.indicator_id', (string) $ownIndicator->id)
            ->set('form.responsible_user_id', (string) $operator->id)
            ->call('save')
            ->assertHasNoErrors();

        $importedReport = app(ReportWorkflow::class)->import(
            $ownPeriod->id,
            $unit->id,
            $ownIndicator->id,
            [['key' => 'single', 'label' => $ownIndicator->name, 'values' => ['amount' => 19]]],
            'berkas.xlsx / Rekap / 5–5'
        );
        $this->assertEquals(19, $importedReport->entries()->sole()->rows[0]['values']['amount']);

        // Admin A is blocked (403) from viewing, editing, assigning, or importing into Admin B's group/collection.
        $this->get(route('categories.show', $otherGroup))->assertForbidden();
        $this->get(route('periods.show', $otherPeriod))->assertForbidden();
        Livewire::test(IndicatorDataTable::class)->call('openEditModal', $otherGroup->id)->assertForbidden();
        Livewire::test(IndicatorDataTable::class)->call('delete', $otherGroup->id)->assertForbidden();
        Livewire::test(IndicatorDataTable::class)->call('openPermissionModal', $ownGroup->id)->assertForbidden();
        Livewire::test(CategoryTable::class, ['groupId' => $otherGroup->id])->assertForbidden();
        Livewire::test(IndicatorTable::class)->call('openEditModal', $otherIndicator->id)->assertForbidden();
        Livewire::test(MetricTable::class)->call('openEditModal', $otherMetric->id)->assertForbidden();
        Livewire::test(DataCollectionTable::class)->call('openEditModal', $otherCollection->id)->assertForbidden();
        Livewire::test(DataCollectionTable::class)->call('openDetail', $otherCollection->id)->assertForbidden();
        Livewire::test(DataCollectionTable::class)->call('openPermissionModal', $ownCollection->id)->assertForbidden();
        Livewire::test(ReportingCycleTable::class, ['collectionId' => $otherCollection->id])->assertForbidden();
        Livewire::test(PeriodChecklist::class, ['periodId' => $otherPeriod->id])->assertForbidden();
        Livewire::test(AssignmentTable::class)->call('openDetail', $otherPeriod->id, $unit->id)->assertForbidden();

        Livewire::test(ImportTable::class)
            ->assertViewHas('periods', fn ($periods): bool => $periods->pluck('id')->all() === [$ownPeriod->id])
            ->assertViewHas('indicators', fn ($indicators): bool => $indicators->pluck('id')->all() === [$ownIndicator->id]);

        try {
            app(ReportWorkflow::class)->import(
                $otherPeriod->id,
                $unit->id,
                $otherIndicator->id,
                [['key' => 'single', 'label' => $otherIndicator->name, 'values' => ['amount' => 5]]],
                'forbidden.xlsx'
            );
            $this->fail('Import into unpermitted period/indicator should have aborted with 403.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        // Superadmin grants Admin A permission to both "Indikator Rahasia B" and "Pengumpulan Data B".
        $this->actingAs($superadmin);
        Livewire::test(IndicatorDataTable::class)
            ->call('openPermissionModal', $otherGroup->id)
            ->assertDispatched('open-indicator-data-permission-modal')
            ->set('permittedAdminIds', [(string) $adminA->id])
            ->call('savePermissions')
            ->assertHasNoErrors();

        Livewire::test(DataCollectionTable::class)
            ->call('openPermissionModal', $otherCollection->id)
            ->assertDispatched('open-collection-permission-modal')
            ->set('permittedAdminIds', [(string) $adminA->id])
            ->call('savePermissions')
            ->assertHasNoErrors();

        // Admin A now has access to Admin B's group, indicators, collection, periods, and imports.
        $this->actingAs($adminA);
        Livewire::test(IndicatorDataTable::class)
            ->assertSee('Indikator Rahasia B')
            ->assertSee('Diberi izin oleh Superadmin');
        $this->get(route('categories.show', $otherGroup))->assertOk();
        $this->get(route('periods.show', $otherPeriod))->assertOk();
        Livewire::test(IndicatorTable::class)->call('openEditModal', $otherIndicator->id)->assertHasNoErrors();
        Livewire::test(AssignmentTable::class)->call('openDetail', $otherPeriod->id, $unit->id)->assertHasNoErrors();

        $permittedImport = app(ReportWorkflow::class)->import(
            $otherPeriod->id,
            $unit->id,
            $otherIndicator->id,
            [['key' => 'single', 'label' => $otherIndicator->name, 'values' => ['amount' => 42]]],
            'permitted.xlsx / Sheet1 / 5–5'
        );
        $this->assertEquals(42, $permittedImport->entries()->sole()->rows[0]['values']['amount']);

        // Superadmin revokes permission; Admin A immediately loses access again.
        $this->actingAs($superadmin);
        Livewire::test(IndicatorDataTable::class)
            ->call('openPermissionModal', $otherGroup->id)
            ->set('permittedAdminIds', [])
            ->call('savePermissions')
            ->assertHasNoErrors();
        Livewire::test(DataCollectionTable::class)
            ->call('openPermissionModal', $otherCollection->id)
            ->set('permittedAdminIds', [])
            ->call('savePermissions')
            ->assertHasNoErrors();

        $this->actingAs($adminA);
        $this->get(route('categories.show', $otherGroup))->assertForbidden();
        $this->get(route('periods.show', $otherPeriod))->assertForbidden();
    }

    public function test_admin_verification_dashboard_and_recap_are_scoped_to_permitted_data(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $adminA = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $pimpinan = User::factory()->create(['role' => User::ROLE_PIMPINAN]);
        $unit = Unit::create(['code' => 'UPT-1', 'name' => 'UPT Perpustakaan']);
        $operator = User::factory()->create(['role' => User::ROLE_UNIT, 'unit_id' => $unit->id]);

        // Own group + collection for Admin A
        $ownGroup = IndicatorGroup::create(['name' => 'Grup A', 'created_by' => $adminA->id]);
        $ownCategory = IndicatorCategory::create(['group_id' => $ownGroup->id, 'code' => 'CA', 'name' => 'Kat A']);
        $ownIndicator = Indicator::create([
            'category_id' => $ownCategory->id,
            'code' => 'IA-1',
            'name' => 'Indikator A',
            'form_type' => 'SINGLE',
            'aggregation' => 'SUM',
            'result_field' => 'amount',
            'fields' => [$this->amountField()],
            'items' => [],
            'created_by' => $adminA->id,
        ]);
        $ownCollection = DataCollection::create(['name' => 'Koleksi A', 'created_by' => $adminA->id]);
        $ownCycle = ReportingCycle::create(['collection_id' => $ownCollection->id, 'year' => 2026, 'frequency' => 'YEARLY', 'created_by' => $adminA->id]);
        $ownPeriod = ReportingPeriod::create(['cycle_id' => $ownCycle->id, 'year' => 2026, 'quarter' => 1, 'deadline' => '2026-12-31', 'status' => 'OPEN']);
        IndicatorAssignment::create(['period_id' => $ownPeriod->id, 'unit_id' => $unit->id, 'indicator_id' => $ownIndicator->id, 'responsible_user_id' => $operator->id, 'required' => true, 'assigned_by' => $adminA->id]);

        // Superadmin's separate group + collection
        $superGroup = IndicatorGroup::create(['name' => 'Grup Super', 'created_by' => $superadmin->id]);
        $superCategory = IndicatorCategory::create(['group_id' => $superGroup->id, 'code' => 'CS', 'name' => 'Kat Super']);
        $superIndicator = Indicator::create([
            'category_id' => $superCategory->id,
            'code' => 'IS-1',
            'name' => 'Indikator Super',
            'form_type' => 'SINGLE',
            'aggregation' => 'SUM',
            'result_field' => 'amount',
            'fields' => [$this->amountField()],
            'items' => [],
            'created_by' => $superadmin->id,
        ]);
        $superCollection = DataCollection::create(['name' => 'Koleksi Super', 'created_by' => $superadmin->id]);
        $superCycle = ReportingCycle::create(['collection_id' => $superCollection->id, 'year' => 2026, 'frequency' => 'YEARLY', 'created_by' => $superadmin->id]);
        $superPeriod = ReportingPeriod::create(['cycle_id' => $superCycle->id, 'year' => 2026, 'quarter' => 1, 'deadline' => '2026-12-31', 'status' => 'OPEN']);
        IndicatorAssignment::create(['period_id' => $superPeriod->id, 'unit_id' => $unit->id, 'indicator_id' => $superIndicator->id, 'responsible_user_id' => $operator->id, 'required' => true, 'assigned_by' => $superadmin->id]);

        // Unit fills & submits both reports.
        $this->actingAs($operator);
        $ownReport = app(ReportWorkflow::class)->start($ownPeriod->id, $operator);
        $ownEntry = $ownReport->entries()->sole();
        Livewire::test(ReportEditor::class, ['reportId' => $ownReport->id])
            ->set('sections.'.$ownEntry->id.'.rows.0.values.amount', 30)
            ->call('submit')
            ->assertHasNoErrors();

        $superReport = app(ReportWorkflow::class)->start($superPeriod->id, $operator);
        $superEntry = $superReport->entries()->sole();
        Livewire::test(ReportEditor::class, ['reportId' => $superReport->id])
            ->set('sections.'.$superEntry->id.'.rows.0.values.amount', 90)
            ->call('submit')
            ->assertHasNoErrors();

        // Superadmin verifies their report so it exists as VERIFIED for recap checks.
        $this->actingAs($superadmin);
        Livewire::test(ReportEditor::class, ['reportId' => $superReport->id])
            ->call('transition', 'VERIFIED')
            ->assertHasNoErrors();

        // Admin A sees & verifies own report, cannot view/verify/recap Superadmin's report.
        $this->actingAs($adminA);
        Livewire::test(ReportingDashboard::class)
            ->assertViewHas('periods', fn ($periods): bool => $periods->pluck('id')->all() === [$ownPeriod->id]);

        Livewire::test(ReportTable::class)
            ->assertViewHas('records', fn ($records): bool => collect($records->items())->pluck('id')->all() === [$ownReport->id]);

        $this->get(route('reports.show', $superReport))->assertForbidden();
        Livewire::test(ReportEditor::class, ['reportId' => $superReport->id])->assertForbidden();

        $this->get(route('reports.show', $ownReport))->assertOk();
        Livewire::test(ReportEditor::class, ['reportId' => $ownReport->id])
            ->call('transition', 'VERIFIED')
            ->assertHasNoErrors();
        $this->assertSame('VERIFIED', $ownReport->fresh()->status);

        Livewire::test(RecapTable::class)
            ->assertViewHas('periods', fn ($periods): bool => $periods->pluck('id')->all() === [$ownPeriod->id])
            ->assertViewHas('indicators', fn ($indicators): bool => $indicators->pluck('id')->all() === [$ownIndicator->id]);

        $ownRecap = app(ReportRecap::class)->build([
            'periods' => [$ownPeriod->id],
            'units' => [],
            'indicators' => [],
            'grouping' => 'PERIOD',
        ]);
        $this->assertCount(1, $ownRecap['rows']);
        $this->assertEquals(30, $ownRecap['rows'][0]['value']);

        try {
            app(ReportRecap::class)->build([
                'periods' => [$superPeriod->id],
                'units' => [],
                'indicators' => [],
                'grouping' => 'PERIOD',
            ]);
            $this->fail('Recap on unpermitted period should have aborted with 403.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        // Pimpinan can view both reports and recap across both periods, without admin rights.
        $this->actingAs($pimpinan);
        $this->get(route('reports.show', $ownReport))->assertOk();
        $this->get(route('reports.show', $superReport))->assertOk();
        $pimpinanRecap = app(ReportRecap::class)->build([
            'periods' => [$ownPeriod->id, $superPeriod->id],
            'units' => [],
            'indicators' => [],
            'grouping' => 'PERIOD',
        ]);
        $this->assertCount(2, $pimpinanRecap['rows']);
    }

    public function test_reporting_admin_command_supports_superadmin_and_admin_roles(): void
    {
        $first = User::factory()->create(['email' => 'first@example.test', 'role' => User::ROLE_UNIT]);
        $second = User::factory()->create(['email' => 'second@example.test', 'role' => null]);

        $this->artisan('reporting:admin', ['email' => 'first@example.test'])
            ->expectsConfirmation('Tetapkan first@example.test sebagai Superadmin SatuData?', 'yes')
            ->assertSuccessful();
        $this->assertSame(User::ROLE_SUPERADMIN, $first->fresh()->role);

        $this->artisan('reporting:admin', ['email' => 'second@example.test', '--role' => 'ADMIN'])
            ->expectsConfirmation('Tetapkan second@example.test sebagai Admin SatuData?', 'yes')
            ->assertSuccessful();
        $this->assertSame(User::ROLE_ADMIN, $second->fresh()->role);

        // Migration up() converts legacy ADMIN rows to SUPERADMIN cleanly.
        DB::table('users')->where('id', $second->id)->update(['role' => 'ADMIN']);
        $migration = require database_path('migrations/2026_12_28_000000_add_superadmin_and_admin_group_permissions.php');
        $migration->up();
        $this->assertSame(User::ROLE_SUPERADMIN, $second->fresh()->role);
    }
}
