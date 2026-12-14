<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DataCollection;
use App\Models\Indicator;
use App\Models\IndicatorCategory;
use App\Models\IndicatorGroup;
use App\Models\ReportAttachment;
use App\Models\ReportEntry;
use App\Models\ReportHistory;
use App\Models\ReportingPeriod;
use App\Models\UnitReport;
use App\Models\User;
use App\Models\VerificationNote;
use App\Services\ReferenceSpreadsheetExport;
use App\Services\ReportRecap;
use Database\Seeders\AdminSeeder;
use Database\Seeders\Iapt2026Seeder;
use Database\Seeders\Migrasi2026Seeder;
use Database\Seeders\Reporting2026Seeder;
use Database\Seeders\UnitAccountSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class Migrasi2026SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_migrated_2026_data_in_the_current_schema_format(): void
    {
        $this->seedMigrasi2026();

        $this->assertDatabaseHas('data_collections', ['name' => DataCollection::DEFAULT_NAME]);
        $this->assertDatabaseHas('data_collections', ['name' => Iapt2026Seeder::COLLECTION_NAME]);
        $this->assertDatabaseHas('indicator_groups', ['name' => IndicatorGroup::DEFAULT_NAME]);
        $this->assertDatabaseHas('indicator_groups', ['name' => Iapt2026Seeder::GROUP_NAME]);

        $klGroup = IndicatorGroup::where('name', IndicatorGroup::DEFAULT_NAME)->firstOrFail();
        $this->assertSame(18, IndicatorCategory::where('group_id', $klGroup->id)->count());

        $klIndicators = Indicator::where('code', 'like', 'KL26-%')->get();
        $this->assertCount(66, $klIndicators);
        $this->assertSame(66, $klIndicators->whereNotNull('satudata_topic')->count());
        $this->assertSame(66, $klIndicators->whereNotNull('satudata_keywords')->count());

        // Edited indicators from siblu (1).sql preserve their versions and new items.
        $beasiswa = Indicator::where('code', 'KL26-AKADEMIK-05')->firstOrFail();
        $this->assertSame(4, $beasiswa->version);
        $this->assertCount(6, $beasiswa->items);

        $pasca = Indicator::where('code', 'KL26-PASCA-01')->firstOrFail();
        $this->assertSame(3, $pasca->version);

        $akreditasi = Indicator::where('code', 'KL26-LPM-01')->firstOrFail();
        $this->assertSame(2, $akreditasi->version);
        $this->assertCount(43, $akreditasi->items);
        $this->assertSame('S-1 Sains Data', $akreditasi->items[42]['label']);

        // Periods preserve statuses (TW3 was reopened) and history.
        $collection = DataCollection::where('name', DataCollection::DEFAULT_NAME)->firstOrFail();
        $periods = ReportingPeriod::query()
            ->whereHas('cycle', fn ($q) => $q->where('collection_id', $collection->id)->where('year', 2026))
            ->orderBy('quarter')
            ->get();
        $this->assertSame(['CLOSED', 'CLOSED', 'OPEN', 'OPEN'], $periods->pluck('status')->all());
        $this->assertSame(1, DB::table('period_histories')->count());

        // Reports, entries, attachments, verification notes, and histories.
        $this->assertDatabaseCount('unit_reports', 72);
        $this->assertDatabaseCount('report_entries', 264);
        $this->assertSame(53, UnitReport::where('status', 'VERIFIED')->count());
        $this->assertSame(12, UnitReport::where('status', 'SUBMITTED')->count());
        $this->assertSame(1, UnitReport::where('status', 'REVISION')->count());
        $this->assertSame(6, UnitReport::where('status', 'DRAFT')->count());

        $this->assertSame(7, ReportEntry::whereNotNull('source_entry_id')->count());
        $this->assertSame(1, ReportAttachment::count());
        $attachment = ReportAttachment::firstOrFail();
        $this->assertNull($attachment->row_key);
        $this->assertNull($attachment->field_code);
        $this->assertSame('reporting/67/w9tISTY1Q45Ovbjx5Nm4WJ2smYgIBYozd7dns2rx.pdf', $attachment->path);
        $this->assertNotNull($attachment->entry_id);

        $this->assertSame(5, VerificationNote::count());
        $this->assertSame(126, ReportHistory::count());

        // Historical TW1 entry for KL26-LPM-01 keeps v1 definition (42 items), TW4 keeps v2 (43 items).
        $lpmTw1Entry = ReportEntry::where('indicator_id', $akreditasi->id)
            ->whereHas('report.period', fn ($q) => $q->where('quarter', 1))
            ->firstOrFail();
        $lpmTw4Entry = ReportEntry::where('indicator_id', $akreditasi->id)
            ->whereHas('report.period', fn ($q) => $q->where('quarter', 4))
            ->firstOrFail();
        $this->assertSame(1, $lpmTw1Entry->definition['version']);
        $this->assertCount(42, $lpmTw1Entry->definition['items']);
        $this->assertSame(2, $lpmTw4Entry->definition['version']);
        $this->assertCount(43, $lpmTw4Entry->rows);
        $this->assertSame('Izin Pembukaan Prodi', $lpmTw4Entry->rows[42]['values']['jumlah']);

        // Recap and export work cleanly on migrated data.
        $this->actingAs(User::where('email', 'superadmin@example.test')->firstOrFail());
        $result = app(ReportRecap::class)->build([
            'periods' => $periods->pluck('id')->all(),
            'units' => [],
            'indicators' => [],
            'grouping' => 'PERIOD',
        ]);
        $path = app(ReferenceSpreadsheetExport::class)->create($result);
        $zip = new ZipArchive;
        try {
            $this->assertTrue($zip->open($path) === true);
        } finally {
            $zip->close();
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_it_is_idempotent_and_can_override_reporting_2026_seeder(): void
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
            Migrasi2026Seeder::class,
            Migrasi2026Seeder::class,
        ]);

        $this->assertDatabaseCount('unit_reports', 72);
        $this->assertDatabaseCount('report_entries', 264);
        $this->assertDatabaseCount('report_attachments', 1);
        $this->assertDatabaseCount('verification_notes', 5);
        $this->assertDatabaseCount('report_histories', 126);
        $this->assertSame(1, DB::table('period_histories')->count());
        $this->assertSame(53, UnitReport::where('status', 'VERIFIED')->count());
        $this->assertSame(1, UnitReport::where('status', 'REVISION')->count());
    }

    private function seedMigrasi2026(): void
    {
        config()->set('reporting.seed_admin.email', 'superadmin@example.test');
        config()->set('reporting.seed_admin.password', 'AdminPassword123');
        config()->set('reporting.seed_unit.password', 'UnitPassword123');

        $this->seed([
            AdminSeeder::class,
            UnitSeeder::class,
            UnitAccountSeeder::class,
            Migrasi2026Seeder::class,
            Iapt2026Seeder::class,
        ]);
    }
}
