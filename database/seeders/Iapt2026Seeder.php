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
use App\Models\User;
use App\Services\IndicatorCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Iapt2026Seeder extends Seeder
{
    public const COLLECTION_NAME = 'Instrumen IAPT';

    public const GROUP_NAME = 'Indikator Instrumen IAPT';

    private const INDICATOR_COUNT = 39;

    private const CATEGORY_COUNT = 6;

    public function run(): void
    {
        $fixture = $this->loadFixture();
        $this->validateFixture($fixture);

        DB::transaction(function () use ($fixture): void {
            $admin = User::where('email', config('reporting.seed_admin.email'))->firstOrFail();
            $lpm = Unit::where('code', 'LPM')->where('active', true)->firstOrFail();
            $responsible = User::where('unit_id', $lpm->id)
                ->where('role', 'UNIT')
                ->where('active', true)
                ->orderBy('id')
                ->first();

            $period = $this->seedPeriod($admin, (int) $fixture['year']);
            $group = IndicatorGroup::firstOrCreate(
                ['name' => self::GROUP_NAME],
                ['created_by' => $admin->id],
            );

            $fields = $this->documentFields();
            $calculator = app(IndicatorCalculator::class);
            $calculator->validateDefinition($fields, [], 'DYNAMIC', 'nama_dokumen', 'DETAIL', null);

            foreach ($fixture['categories'] as $categoryDef) {
                $category = IndicatorCategory::updateOrCreate(
                    ['group_id' => $group->id, 'code' => $categoryDef['code']],
                    ['name' => $categoryDef['name'], 'active' => true],
                );

                foreach ($categoryDef['indicators'] as $indicatorDef) {
                    $indicator = Indicator::updateOrCreate(
                        ['code' => $indicatorDef['code']],
                        [
                            'category_id' => $category->id,
                            'name' => $indicatorDef['name'],
                            'description' => $indicatorDef['description'],
                            'satudata_topic' => $indicatorDef['satudata_topic'],
                            'satudata_keywords' => $indicatorDef['satudata_keywords'],
                            'satudata_public' => (bool) $indicatorDef['satudata_public'],
                            'form_type' => 'DYNAMIC',
                            'aggregation' => 'DETAIL',
                            'direction' => 'NEUTRAL',
                            'result_field' => 'nama_dokumen',
                            'denominator_field' => null,
                            'ratio_scale' => 1,
                            'requires_attachment' => false,
                            'requires_explanation' => false,
                            'active' => true,
                            'version' => 1,
                            'fields' => $fields,
                            'items' => [],
                            'created_by' => $admin->id,
                        ],
                    )->load('category');

                    IndicatorAssignment::updateOrCreate(
                        [
                            'period_id' => $period->id,
                            'unit_id' => $lpm->id,
                            'indicator_id' => $indicator->id,
                        ],
                        [
                            'responsible_user_id' => $responsible?->id,
                            'required' => true,
                            'assigned_by' => $admin->id,
                            'definition' => $indicator->definition(),
                        ],
                    );
                }
            }
        });
    }

    private function loadFixture(): array
    {
        $json = file_get_contents(database_path('seeders/data/iapt-2026.json'));

        if ($json === false) {
            throw new RuntimeException('Fixture Instrumen IAPT 2026 tidak ditemukan.');
        }

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private function validateFixture(array $fixture): void
    {
        $categories = $fixture['categories'] ?? [];
        $indicatorCount = array_sum(array_map(
            fn (array $category): int => count($category['indicators'] ?? []),
            $categories,
        ));

        if (($fixture['year'] ?? null) !== 2026
            || ($fixture['frequency'] ?? null) !== 'YEARLY'
            || count($categories) !== self::CATEGORY_COUNT
            || $indicatorCount !== self::INDICATOR_COUNT) {
            throw new RuntimeException('Fixture Instrumen IAPT 2026 berubah atau tidak lengkap.');
        }
    }

    private function seedPeriod(User $admin, int $year): ReportingPeriod
    {
        $collection = DataCollection::firstOrCreate(
            ['name' => self::COLLECTION_NAME],
            ['created_by' => $admin->id],
        );
        $cycle = ReportingCycle::updateOrCreate(
            ['collection_id' => $collection->id, 'year' => $year],
            ['frequency' => 'YEARLY', 'created_by' => $admin->id],
        );

        $period = ReportingPeriod::firstOrCreate(
            ['cycle_id' => $cycle->id, 'quarter' => 1],
            [
                'year' => $year,
                'deadline' => $year.'-12-31',
                'status' => 'OPEN',
            ],
        );
        $period->update(['deadline' => $year.'-12-31']);

        return $period;
    }

    private function documentFields(): array
    {
        return [
            [
                'code' => 'nama_dokumen',
                'label' => 'Nama Dokumen',
                'type' => 'TEXT',
                'unit' => '',
                'required' => true,
                'decimals' => 0,
                'min' => null,
                'max' => null,
                'options' => '',
                'operation' => 'SUM',
                'operands' => '',
            ],
            [
                'code' => 'file',
                'label' => 'File',
                'type' => 'FILE',
                'unit' => '',
                'required' => true,
                'decimals' => 0,
                'min' => null,
                'max' => null,
                'options' => '',
                'operation' => 'SUM',
                'operands' => '',
            ],
        ];
    }
}
