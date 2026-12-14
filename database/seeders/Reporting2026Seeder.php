<?php

namespace Database\Seeders;

use App\Models\DataCollection;
use App\Models\Indicator;
use App\Models\IndicatorAssignment;
use App\Models\IndicatorCategory;
use App\Models\IndicatorGroup;
use App\Models\ReportingCycle;
use App\Models\ReportingPeriod;
use App\Models\Unit;
use App\Models\UnitReport;
use App\Models\User;
use App\Services\IndicatorCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Reporting2026Seeder extends Seeder
{
    private const SOURCE_SHA256 = 'e854446b93c1277ef3d1803c15b90c0ad412e2cb9e087361db134419f2a868f1';

    private const UNIT_COUNT = 18;

    private const INDICATOR_COUNT = 66;

    private const VERIFIED_REPORT_COUNT = 54;

    private const VERIFIED_ENTRY_COUNT = 198;

    public function run(): void
    {
        $fixture = $this->loadFixture();
        $values = $this->loadValues();
        $this->validateFixture($fixture);
        $this->validateValues($values);

        DB::transaction(function () use ($fixture, $values): void {
            $admin = User::where('email', config('reporting.seed_admin.email'))->firstOrFail();
            $periods = $this->seedPeriods($admin);
            $group = IndicatorGroup::firstOrCreate(
                ['name' => IndicatorGroup::DEFAULT_NAME],
                ['created_by' => $admin->id],
            );

            $units = [];
            $responsibleUsers = [];
            $indicators = [];

            foreach ($fixture['units'] as $unitDefinition) {
                $unit = Unit::where('code', $unitDefinition['unit_code'])
                    ->where('active', true)
                    ->firstOrFail();
                $responsible = User::where('unit_id', $unit->id)
                    ->where('role', 'UNIT')
                    ->where('active', true)
                    ->firstOrFail();
                $units[$unit->code] = $unit;
                $responsibleUsers[$unit->code] = $responsible;
                $category = IndicatorCategory::updateOrCreate(
                    ['group_id' => $group->id, 'code' => $unitDefinition['category_code']],
                    ['name' => $unitDefinition['category_name'], 'active' => true],
                );

                foreach ($unitDefinition['indicators'] as $definition) {
                    $indicator = $this->seedIndicator(
                        $admin,
                        $category,
                        $unitDefinition['sheet'],
                        $definition,
                    );
                    $indicators[$indicator->code] = $indicator->load('category');

                    foreach ($periods as $period) {
                        IndicatorAssignment::updateOrCreate(
                            [
                                'period_id' => $period->id,
                                'unit_id' => $unit->id,
                                'indicator_id' => $indicator->id,
                            ],
                            [
                                'responsible_user_id' => $responsible->id,
                                'required' => true,
                                'assigned_by' => $admin->id,
                            ],
                        );
                    }
                }
            }

            $this->seedVerifiedReports($values, $periods, $units, $responsibleUsers, $indicators, $admin);
            $this->seedDraftReports($fixture, $periods[4], $units, $responsibleUsers, $indicators);
        });
    }

    private function loadValues(): array
    {
        $json = file_get_contents(database_path('seeders/data/reporting-2026-values.json'));

        if ($json === false) {
            throw new RuntimeException('Fixture nilai pelaporan 2026 tidak ditemukan.');
        }

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private function loadFixture(): array
    {
        $json = file_get_contents(database_path('seeders/data/reporting-2026.json'));

        if ($json === false) {
            throw new RuntimeException('Fixture pelaporan 2026 tidak ditemukan.');
        }

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private function validateFixture(array $fixture): void
    {
        $indicatorCount = array_sum(array_map(
            fn (array $unit): int => count($unit['indicators'] ?? []),
            $fixture['units'] ?? [],
        ));

        if (($fixture['year'] ?? null) !== 2026
            || ($fixture['frequency'] ?? null) !== 'QUARTERLY'
            || ($fixture['source_sha256'] ?? null) !== self::SOURCE_SHA256
            || count($fixture['units'] ?? []) !== self::UNIT_COUNT
            || $indicatorCount !== self::INDICATOR_COUNT) {
            throw new RuntimeException('Fixture pelaporan 2026 berubah atau tidak lengkap.');
        }
    }

    private function validateValues(array $fixture): void
    {
        $entryCount = array_sum(array_map(
            fn (array $report): int => count($report['entries'] ?? []),
            $fixture['reports'] ?? [],
        ));

        if (($fixture['year'] ?? null) !== 2026
            || ($fixture['source_sha256'] ?? null) !== self::SOURCE_SHA256
            || count($fixture['reports'] ?? []) !== self::VERIFIED_REPORT_COUNT
            || $entryCount !== self::VERIFIED_ENTRY_COUNT) {
            throw new RuntimeException('Fixture nilai pelaporan 2026 berubah atau tidak lengkap.');
        }
    }

    private function seedPeriods(User $admin): array
    {
        $collection = DataCollection::firstOrCreate(
            ['name' => DataCollection::DEFAULT_NAME],
            ['created_by' => $admin->id],
        );
        $cycle = ReportingCycle::updateOrCreate(
            ['collection_id' => $collection->id, 'year' => 2026],
            ['frequency' => 'QUARTERLY', 'created_by' => $admin->id],
        );
        $deadlines = [
            1 => '2026-03-31',
            2 => '2026-06-30',
            3 => '2026-09-30',
            4 => '2026-12-31',
        ];
        $periods = [];

        foreach ($deadlines as $quarter => $deadline) {
            $period = ReportingPeriod::firstOrCreate(
                ['cycle_id' => $cycle->id, 'quarter' => $quarter],
                [
                    'year' => 2026,
                    'deadline' => $deadline,
                    'status' => $quarter === 4 ? 'OPEN' : 'CLOSED',
                ],
            );

            $period->update([
                'cycle_id' => $cycle->id,
                'deadline' => $deadline,
            ]);
            $periods[$quarter] = $period;
        }

        return $periods;
    }

    private function seedVerifiedReports(
        array $fixture,
        array $periods,
        array $units,
        array $responsibleUsers,
        array $indicators,
        User $admin,
    ): void {
        $calculator = app(IndicatorCalculator::class);

        foreach ($fixture['reports'] as $reportDefinition) {
            $unit = $units[$reportDefinition['unit_code']] ?? null;
            $responsible = $responsibleUsers[$reportDefinition['unit_code']] ?? null;
            $period = $periods[$reportDefinition['quarter']] ?? null;

            if (! $unit || ! $responsible || ! $period || $reportDefinition['quarter'] === 4) {
                throw new RuntimeException('Unit atau periode pada fixture nilai pelaporan 2026 tidak valid.');
            }

            $report = UnitReport::updateOrCreate(
                ['unit_id' => $unit->id, 'period_id' => $period->id],
                [
                    'created_by' => $responsible->id,
                    'verified_by' => $admin->id,
                    'status' => 'VERIFIED',
                    'version' => 1,
                    'submitted_at' => $period->deadline->format('Y-m-d').' 09:00:00',
                    'verified_at' => $period->deadline->format('Y-m-d').' 10:00:00',
                ],
            );

            foreach ($reportDefinition['entries'] as $entryDefinition) {
                $indicator = $indicators[$entryDefinition['indicator_code']] ?? null;

                if (! $indicator) {
                    throw new RuntimeException('Indikator pada fixture nilai pelaporan 2026 tidak ditemukan.');
                }

                $definition = $indicator->definition();
                $noActivity = (bool) $entryDefinition['no_activity'];
                $rows = $calculator->normalize(
                    $definition,
                    $entryDefinition['rows'],
                    true,
                    $noActivity,
                );

                $report->entries()->updateOrCreate(
                    ['indicator_id' => $indicator->id],
                    [
                        'definition' => $definition,
                        'required' => true,
                        'no_activity' => $noActivity,
                        'rows' => $rows,
                        'explanation' => $entryDefinition['explanation'] ?: null,
                        'responsible_name' => $responsible->name,
                    ],
                );
            }
        }
    }

    private function seedDraftReports(
        array $fixture,
        ReportingPeriod $period,
        array $units,
        array $responsibleUsers,
        array $indicators,
    ): void {
        foreach ($fixture['units'] as $unitDefinition) {
            $unit = $units[$unitDefinition['unit_code']];
            $responsible = $responsibleUsers[$unitDefinition['unit_code']];
            $report = UnitReport::firstOrCreate(
                ['unit_id' => $unit->id, 'period_id' => $period->id],
                [
                    'created_by' => $responsible->id,
                    'status' => 'DRAFT',
                    'version' => 1,
                ],
            );

            foreach ($unitDefinition['indicators'] as $indicatorDefinition) {
                $indicator = $indicators[$indicatorDefinition['code']];
                $definition = $indicator->definition();

                $report->entries()->firstOrCreate(
                    ['indicator_id' => $indicator->id],
                    [
                        'definition' => $definition,
                        'required' => true,
                        'no_activity' => false,
                        'rows' => $this->blankRows($definition),
                        'explanation' => null,
                        'responsible_name' => $responsible->name,
                    ],
                );
            }
        }
    }

    private function blankRows(array $definition): array
    {
        if ($definition['form_type'] === 'DYNAMIC') {
            return [];
        }

        $items = $definition['form_type'] === 'SINGLE'
            ? [['code' => 'single', 'label' => $definition['name']]]
            : $definition['items'];

        return array_map(fn (array $item): array => [
            'key' => $item['code'],
            'label' => $item['label'],
            'values' => array_fill_keys(array_column($definition['fields'], 'code'), null),
            'details' => [],
        ], $items);
    }

    private function seedIndicator(
        User $admin,
        IndicatorCategory $category,
        string $sheet,
        array $definition,
    ): Indicator {
        [$topic, $keywords, $public] = self::satuDataIndexFor($definition['code'], $definition['name']);

        return Indicator::updateOrCreate(
            ['code' => $definition['code']],
            [
                'category_id' => $category->id,
                'name' => $definition['name'],
                'description' => sprintf(
                    'Sumber: sheet %s, baris %s pada DATA LAPORAN KINERJA LAYANAN 2026.xlsx.',
                    $sheet,
                    $definition['source_rows'],
                ),
                'satudata_topic' => $topic,
                'satudata_keywords' => $keywords,
                'satudata_public' => $public,
                'form_type' => $definition['form_type'],
                'aggregation' => $definition['aggregation'],
                'direction' => 'NEUTRAL',
                'result_field' => $definition['result_field'],
                'denominator_field' => null,
                'ratio_scale' => 1,
                'requires_attachment' => false,
                'requires_explanation' => false,
                'active' => true,
                'version' => 1,
                'fields' => $definition['fields'],
                'items' => $definition['items'],
                'created_by' => $admin->id,
            ],
        );
    }

    /**
     * @return array{0: string, 1: string, 2: bool}
     */
    public static function satuDataIndexFor(string $code, string $name): array
    {
        $upperCode = strtoupper($code);
        $lowerName = strtolower($name);

        if (str_starts_with($upperCode, 'KL26-BAG-UMUM-')) {
            return [
                'SARPRAS',
                self::keywordsFromName($name, ['sarpras', 'fasilitas', 'aset', 'bagian umum']),
                str_contains($lowerName, 'gedung') || str_contains($lowerName, 'laboratorium'),
            ];
        }

        if (str_starts_with($upperCode, 'KL26-SDM-')) {
            return [
                'SDM',
                self::keywordsFromName($name, ['SDM', 'dosen', 'tendik', 'kepegawaian']),
                true,
            ];
        }

        if (str_starts_with($upperCode, 'KL26-HUMAS-') || str_starts_with($upperCode, 'KL26-LPPM-')) {
            return [
                'PENELITIAN',
                self::keywordsFromName($name, ['penelitian', 'pengabdian', 'kerja sama', 'MoU', 'publikasi']),
                true,
            ];
        }

        if (str_starts_with($upperCode, 'KL26-LPM-') || str_starts_with($upperCode, 'KL26-SPI-')) {
            $isLpm = str_starts_with($upperCode, 'KL26-LPM-');

            return [
                'MUTU',
                self::keywordsFromName($name, $isLpm ? ['mutu', 'akreditasi', 'LPM', 'BAN-PT', 'LAM'] : ['SPI', 'pengawasan', 'audit', 'internal']),
                $isLpm,
            ];
        }

        if (str_starts_with($upperCode, 'KL26-UPT-')) {
            return [
                'LAYANAN_UPT',
                self::keywordsFromName($name, ['UPT', 'layanan', 'penunjang']),
                true,
            ];
        }

        return [
            'AKADEMIK',
            self::keywordsFromName($name, ['akademik', 'mahasiswa', 'prestasi', 'prodi', 'fakultas']),
            true,
        ];
    }

    private static function keywordsFromName(string $name, array $base): string
    {
        $stopWords = ['realisasi', 'data', 'jumlah', 'tahun', '2026', 'dan', 'di', 'yang', 'per', 'pada', 'untuk'];
        $words = preg_split('/[^a-zA-Z0-9]+/u', strtolower($name)) ?: [];
        $extracted = array_values(array_filter(
            $words,
            static fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, $stopWords, true),
        ));

        return implode(', ', array_slice(array_values(array_unique(array_merge($base, $extracted))), 0, 10));
    }
}
