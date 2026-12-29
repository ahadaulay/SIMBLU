<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DataCollection;
use App\Models\Indicator;
use App\Models\IndicatorAssignment;
use App\Models\IndicatorCategory;
use App\Models\IndicatorGroup;
use App\Models\ReportAttachment;
use App\Models\ReportEntry;
use App\Models\ReportHistory;
use App\Models\ReportingCycle;
use App\Models\ReportingPeriod;
use App\Models\Unit;
use App\Models\UnitReport;
use App\Models\User;
use App\Models\VerificationNote;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Migrasi2026Seeder extends Seeder
{
    private const CATEGORY_COUNT = 18;

    private const INDICATOR_COUNT = 66;

    private const ASSIGNMENT_COUNT = 264;

    private const REPORT_COUNT = 72;

    private const ENTRY_COUNT = 264;

    public function run(): void
    {
        $fixture = $this->loadFixture();
        $this->validateFixture($fixture);

        Model::withoutTimestamps(function () use ($fixture): void {
            DB::transaction(function () use ($fixture): void {
                $admin = User::where('email', config('reporting.seed_admin.email'))->firstOrFail();
                [$units, $responsibleUsers] = $this->loadUnitsAndOperators();

                $periods = $this->seedPeriods($fixture, $admin);
                $this->seedPeriodHistories($fixture['period_histories'], $periods, $admin);

                $categories = $this->seedCategories($fixture['categories'], $admin);
                $indicators = $this->seedIndicators($fixture['indicators'], $categories, $admin);

                $this->seedAssignments($fixture['assignments'], $periods, $units, $responsibleUsers, $indicators, $admin);
                $reportsByLegacyId = $this->seedReports($fixture['reports'], $periods, $units, $responsibleUsers, $admin);
                $this->seedEntries($fixture['entries'], $reportsByLegacyId, $indicators);

                $this->seedAttachments($fixture['attachments'], $reportsByLegacyId, $indicators, $responsibleUsers, $admin);
                $this->seedVerificationNotes($fixture['verification_notes'], $reportsByLegacyId, $indicators, $admin);
                $this->seedReportHistories($fixture['report_histories'], $responsibleUsers, $admin);
            });
        });
    }

    private function loadFixture(): array
    {
        $path = database_path('seeders/data/migrasi-2026.json.gz');
        $compressed = file_get_contents($path);

        if ($compressed === false) {
            throw new RuntimeException('Fixture migrasi 2026 tidak ditemukan.');
        }

        $json = gzdecode($compressed);

        if ($json === false) {
            throw new RuntimeException('Fixture migrasi 2026 tidak dapat didekode.');
        }

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private function validateFixture(array $fixture): void
    {
        if (count($fixture['categories'] ?? []) !== self::CATEGORY_COUNT
            || count($fixture['indicators'] ?? []) !== self::INDICATOR_COUNT
            || count($fixture['assignments'] ?? []) !== self::ASSIGNMENT_COUNT
            || count($fixture['reports'] ?? []) !== self::REPORT_COUNT
            || count($fixture['entries'] ?? []) !== self::ENTRY_COUNT) {
            throw new RuntimeException('Fixture migrasi 2026 berubah atau tidak lengkap.');
        }
    }

    /**
     * @return array{0: array<string, Unit>, 1: array<string, User>}
     */
    private function loadUnitsAndOperators(): array
    {
        $units = Unit::where('active', true)->get()->keyBy('code')->all();
        $operatorsByUnitId = User::where('role', 'UNIT')
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->unique('unit_id')
            ->keyBy('unit_id');

        $responsibleUsers = [];
        foreach ($units as $code => $unit) {
            $operator = $operatorsByUnitId->get($unit->id);
            if ($operator) {
                $responsibleUsers[$code] = $operator;
            }
        }

        return [$units, $responsibleUsers];
    }

    /**
     * @return array<int, ReportingPeriod>
     */
    private function seedPeriods(array $fixture, User $admin): array
    {
        $collection = DataCollection::firstOrCreate(
            ['name' => $fixture['collection_name'] ?? DataCollection::DEFAULT_NAME],
            ['created_by' => $admin->id],
        );

        $cycleData = $fixture['cycle'];
        $cycle = ReportingCycle::updateOrCreate(
            ['collection_id' => $collection->id, 'year' => (int) $cycleData['year']],
            ['frequency' => $cycleData['frequency'], 'created_by' => $admin->id],
        );
        $cycle->forceFill([
            'created_at' => $cycleData['created_at'],
            'updated_at' => $cycleData['updated_at'],
        ])->save();

        $periods = [];
        foreach ($fixture['periods'] as $periodData) {
            $quarter = (int) $periodData['quarter'];
            $period = ReportingPeriod::updateOrCreate(
                ['cycle_id' => $cycle->id, 'quarter' => $quarter],
                [
                    'year' => (int) $periodData['year'],
                    'deadline' => $periodData['deadline'],
                    'status' => $periodData['status'],
                ],
            );
            $period->forceFill([
                'created_at' => $periodData['created_at'],
                'updated_at' => $periodData['updated_at'],
            ])->save();

            $periods[$quarter] = $period;
        }

        return $periods;
    }

    private function seedPeriodHistories(array $histories, array $periods, User $admin): void
    {
        foreach ($histories as $history) {
            $period = $periods[(int) $history['quarter']] ?? null;
            if (! $period) {
                continue;
            }

            $exists = DB::table('period_histories')
                ->where('period_id', $period->id)
                ->where('from_status', $history['from_status'])
                ->where('to_status', $history['to_status'])
                ->where('created_at', $history['created_at'])
                ->exists();

            if (! $exists) {
                DB::table('period_histories')->insert([
                    'period_id' => $period->id,
                    'user_id' => $admin->id,
                    'from_status' => $history['from_status'],
                    'to_status' => $history['to_status'],
                    'note' => $history['note'],
                    'created_at' => $history['created_at'],
                ]);
            }
        }
    }

    /**
     * @return array<string, IndicatorCategory>
     */
    private function seedCategories(array $categoryDefinitions, User $admin): array
    {
        $group = IndicatorGroup::firstOrCreate(
            ['name' => IndicatorGroup::DEFAULT_NAME],
            ['created_by' => $admin->id],
        );

        $categories = [];
        foreach ($categoryDefinitions as $catData) {
            $category = IndicatorCategory::updateOrCreate(
                ['group_id' => $group->id, 'code' => $catData['code']],
                ['name' => $catData['name'], 'active' => (bool) $catData['active']],
            );
            $category->forceFill([
                'created_at' => $catData['created_at'],
                'updated_at' => $catData['updated_at'],
            ])->save();

            $categories[$catData['code']] = $category;
        }

        return $categories;
    }

    /**
     * @return array<string, Indicator>
     */
    private function seedIndicators(array $indicatorDefinitions, array $categories, User $admin): array
    {
        $indicators = [];
        foreach ($indicatorDefinitions as $indData) {
            $category = $categories[$indData['category_code']] ?? null;
            if (! $category) {
                throw new RuntimeException('Kategori indikator tidak ditemukan: '.$indData['category_code']);
            }

            [$topic, $keywords, $public] = Reporting2026Seeder::satuDataIndexFor($indData['code'], $indData['name']);

            $indicator = Indicator::updateOrCreate(
                ['code' => $indData['code']],
                [
                    'category_id' => $category->id,
                    'name' => $indData['name'],
                    'description' => $indData['description'],
                    'satudata_topic' => $topic,
                    'satudata_keywords' => $keywords,
                    'satudata_public' => $public,
                    'form_type' => $indData['form_type'],
                    'aggregation' => $indData['aggregation'],
                    'direction' => $indData['direction'],
                    'result_field' => $indData['result_field'],
                    'denominator_field' => $indData['denominator_field'],
                    'ratio_scale' => $indData['ratio_scale'],
                    'requires_attachment' => (bool) $indData['requires_attachment'],
                    'requires_explanation' => (bool) $indData['requires_explanation'],
                    'active' => (bool) $indData['active'],
                    'version' => (int) $indData['version'],
                    'fields' => $indData['fields'],
                    'items' => $indData['items'],
                    'created_by' => $admin->id,
                ],
            );
            $indicator->forceFill([
                'created_at' => $indData['created_at'],
                'updated_at' => $indData['updated_at'],
            ])->save();

            $indicators[$indicator->code] = $indicator->load('category');
        }

        return $indicators;
    }

    private function seedAssignments(
        array $assignments,
        array $periods,
        array $units,
        array $responsibleUsers,
        array $indicators,
        User $admin,
    ): void {
        foreach ($assignments as $data) {
            $period = $periods[(int) $data['quarter']] ?? null;
            $unit = $units[$data['unit_code']] ?? null;
            $responsible = $responsibleUsers[$data['unit_code']] ?? null;
            $indicator = $indicators[$data['indicator_code']] ?? null;

            if (! $period || ! $unit || ! $responsible || ! $indicator) {
                throw new RuntimeException('Data penugasan migrasi 2026 tidak valid.');
            }

            $definition = $this->enrichDefinition($data['definition'] ?? $indicator->definition(), $indicator);

            $assignment = IndicatorAssignment::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'unit_id' => $unit->id,
                    'indicator_id' => $indicator->id,
                ],
                [
                    'responsible_user_id' => $responsible->id,
                    'required' => (bool) $data['required'],
                    'assigned_by' => $admin->id,
                    'definition' => $definition,
                ],
            );
            $assignment->forceFill([
                'created_at' => $data['created_at'],
                'updated_at' => $data['updated_at'],
            ])->save();
        }
    }

    /**
     * @return array<int, UnitReport>
     */
    private function seedReports(
        array $reports,
        array $periods,
        array $units,
        array $responsibleUsers,
        User $admin,
    ): array {
        $reportsByLegacyId = [];

        foreach ($reports as $data) {
            $period = $periods[(int) $data['quarter']] ?? null;
            $unit = $units[$data['unit_code']] ?? null;
            $responsible = $responsibleUsers[$data['unit_code']] ?? null;

            if (! $period || ! $unit || ! $responsible) {
                throw new RuntimeException('Data laporan unit migrasi 2026 tidak valid.');
            }

            $report = UnitReport::updateOrCreate(
                ['unit_id' => $unit->id, 'period_id' => $period->id],
                [
                    'created_by' => $responsible->id,
                    'verified_by' => $data['verified'] ? $admin->id : null,
                    'status' => $data['status'],
                    'version' => (int) $data['version'],
                    'submitted_at' => $data['submitted_at'],
                    'verified_at' => $data['verified_at'],
                ],
            );
            $report->forceFill([
                'created_at' => $data['created_at'],
                'updated_at' => $data['updated_at'],
            ])->save();

            $reportsByLegacyId[(int) $data['legacy_id']] = $report;
        }

        return $reportsByLegacyId;
    }

    /**
     * @return array<int, ReportEntry>
     */
    private function seedEntries(
        array $entries,
        array $reportsByLegacyId,
        array $indicators,
    ): array {
        usort($entries, static fn (array $a, array $b): int => [$a['quarter'], $a['legacy_id']] <=> [$b['quarter'], $b['legacy_id']]);

        $entriesByLegacyId = [];

        foreach ($entries as $data) {
            $report = $reportsByLegacyId[(int) $data['legacy_report_id']] ?? null;
            $indicator = $indicators[$data['indicator_code']] ?? null;

            if (! $report || ! $indicator) {
                throw new RuntimeException('Data entri laporan migrasi 2026 tidak valid.');
            }

            $sourceEntryId = null;
            if ($data['legacy_source_entry_id'] !== null) {
                $sourceEntry = $entriesByLegacyId[(int) $data['legacy_source_entry_id']] ?? null;
                if (! $sourceEntry) {
                    throw new RuntimeException('Entri sumber tidak ditemukan untuk legacy_id '.$data['legacy_id']);
                }
                $sourceEntryId = $sourceEntry->id;
            }

            $entry = ReportEntry::updateOrCreate(
                ['report_id' => $report->id, 'indicator_id' => $indicator->id],
                [
                    'source_entry_id' => $sourceEntryId,
                    'definition' => $this->enrichDefinition($data['definition'], $indicator),
                    'required' => (bool) $data['required'],
                    'no_activity' => (bool) $data['no_activity'],
                    'rows' => $data['rows'],
                    'explanation' => $data['explanation'],
                    'responsible_name' => $data['responsible_name'],
                ],
            );
            $entry->forceFill([
                'created_at' => $data['created_at'],
                'updated_at' => $data['updated_at'],
            ])->save();

            $entriesByLegacyId[(int) $data['legacy_id']] = $entry;
        }

        return $entriesByLegacyId;
    }

    private function seedAttachments(
        array $attachments,
        array $reportsByLegacyId,
        array $indicators,
        array $responsibleUsers,
        User $admin,
    ): void {
        $reportsByKey = $this->indexReportsByUnitQuarter($reportsByLegacyId);

        foreach ($attachments as $data) {
            $report = $reportsByKey[$data['unit_code'].'|'.$data['quarter']] ?? null;
            if (! $report) {
                continue;
            }

            $entryId = null;
            if ($data['indicator_code'] !== null && isset($indicators[$data['indicator_code']])) {
                $entryId = ReportEntry::where('report_id', $report->id)
                    ->where('indicator_id', $indicators[$data['indicator_code']]->id)
                    ->value('id');
            }

            $uploader = $responsibleUsers[$data['unit_code']] ?? $admin;

            $attachment = ReportAttachment::firstOrCreate(
                [
                    'report_id' => $report->id,
                    'entry_id' => $entryId,
                    'path' => $data['path'],
                ],
                [
                    'row_key' => $data['row_key'],
                    'field_code' => $data['field_code'],
                    'uploaded_by' => $uploader->id,
                    'name' => $data['name'],
                    'mime_type' => $data['mime_type'],
                    'size' => (int) $data['size'],
                ],
            );
            $attachment->forceFill([
                'created_at' => $data['created_at'],
                'updated_at' => $data['updated_at'],
            ])->save();
        }
    }

    private function seedVerificationNotes(
        array $notes,
        array $reportsByLegacyId,
        array $indicators,
        User $admin,
    ): void {
        $reportsByKey = $this->indexReportsByUnitQuarter($reportsByLegacyId);

        foreach ($notes as $data) {
            $report = $reportsByKey[$data['unit_code'].'|'.$data['quarter']] ?? null;
            if (! $report) {
                continue;
            }

            $entryId = null;
            if ($data['indicator_code'] !== null && isset($indicators[$data['indicator_code']])) {
                $entryId = ReportEntry::where('report_id', $report->id)
                    ->where('indicator_id', $indicators[$data['indicator_code']]->id)
                    ->value('id');
            }

            $exists = VerificationNote::where('report_id', $report->id)
                ->where('entry_id', $entryId)
                ->where('created_at', $data['created_at'])
                ->exists();

            if (! $exists) {
                $note = VerificationNote::create([
                    'report_id' => $report->id,
                    'entry_id' => $entryId,
                    'user_id' => $admin->id,
                    'note' => $data['note'],
                    'resolved_at' => $data['resolved_at'],
                ]);
                $note->forceFill([
                    'created_at' => $data['created_at'],
                    'updated_at' => $data['updated_at'],
                ])->save();
            }
        }
    }

    private function seedReportHistories(
        array $histories,
        array $responsibleUsers,
        User $admin,
    ): void {
        $reportsByKey = [];
        foreach (UnitReport::with(['unit', 'period'])->get() as $report) {
            $reportsByKey[$report->unit->code.'|'.$report->period->quarter] = $report;
        }

        $existingKeys = [];
        foreach (ReportHistory::all(['report_id', 'to_status', 'created_at', 'note']) as $existing) {
            $existingKeys[$existing->report_id.'|'.$existing->to_status.'|'.$existing->created_at?->format('Y-m-d H:i:s').'|'.$existing->note] = true;
        }

        foreach ($histories as $data) {
            $report = $reportsByKey[$data['unit_code'].'|'.$data['quarter']] ?? null;
            if (! $report) {
                continue;
            }

            $key = $report->id.'|'.$data['to_status'].'|'.$data['created_at'].'|'.$data['note'];
            if (isset($existingKeys[$key])) {
                continue;
            }

            $userId = in_array($data['user_role'], ['SUPERADMIN', 'ADMIN'], true)
                ? $admin->id
                : ($responsibleUsers[$data['user_unit_code']] ?? $admin)->id;

            ReportHistory::create([
                'report_id' => $report->id,
                'user_id' => $userId,
                'from_status' => $data['from_status'],
                'to_status' => $data['to_status'],
                'note' => $data['note'],
                'snapshot' => $data['snapshot'],
                'created_at' => $data['created_at'],
            ]);
            $existingKeys[$key] = true;
        }
    }

    private function enrichDefinition(array $definition, Indicator $indicator): array
    {
        return array_merge([
            'satudata_topic' => $indicator->satudata_topic,
            'satudata_keywords' => $indicator->satudata_keywords,
            'satudata_public' => $indicator->satudata_public,
        ], $definition);
    }

    /**
     * @param  array<int, UnitReport>  $reportsByLegacyId
     * @return array<string, UnitReport>
     */
    private function indexReportsByUnitQuarter(array $reportsByLegacyId): array
    {
        $indexed = [];
        foreach ($reportsByLegacyId as $report) {
            $report->loadMissing(['unit', 'period']);
            $indexed[$report->unit->code.'|'.$report->period->quarter] = $report;
        }

        return $indexed;
    }
}
