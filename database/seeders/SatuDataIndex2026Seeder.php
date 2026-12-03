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

class SatuDataIndex2026Seeder extends Seeder
{
    public const IAPT_COLLECTION_NAME = 'Instrumen IAPT';

    public const IAPT_GROUP_NAME = 'Indikator Instrumen IAPT';

    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::where('email', config('reporting.seed_admin.email'))->firstOrFail();

            $this->indexExisting2026Indicators();
            $this->seedIaptEvent($admin);
        });
    }

    private function indexExisting2026Indicators(): void
    {
        Indicator::with('category')
            ->where('code', 'like', 'KL26-%')
            ->orderBy('id')
            ->each(function (Indicator $indicator): void {
                [$topic, $keywords, $public] = $this->classifyLegacyIndicator($indicator);

                $indicator->update([
                    'satudata_topic' => $topic,
                    'satudata_keywords' => $keywords,
                    'satudata_public' => $public,
                ]);
            });
    }

    /**
     * @return array{0: string, 1: string, 2: bool}
     */
    private function classifyLegacyIndicator(Indicator $indicator): array
    {
        $code = strtoupper($indicator->code);
        $name = strtolower($indicator->name);

        if (str_starts_with($code, 'KL26-BAG-UMUM-')) {
            $isPublic = str_contains($name, 'gedung') || str_contains($name, 'laboratorium');

            return [
                'SARPRAS',
                $this->keywordsFromName($indicator->name, ['sarpras', 'fasilitas', 'aset', 'bagian umum']),
                $isPublic,
            ];
        }

        if (str_starts_with($code, 'KL26-SDM-')) {
            return [
                'SDM',
                $this->keywordsFromName($indicator->name, ['SDM', 'dosen', 'tendik', 'kepegawaian']),
                true,
            ];
        }

        if (str_starts_with($code, 'KL26-HUMAS-') || str_starts_with($code, 'KL26-LPPM-')) {
            return [
                'PENELITIAN',
                $this->keywordsFromName($indicator->name, ['penelitian', 'pengabdian', 'kerja sama', 'MoU', 'publikasi']),
                true,
            ];
        }

        if (str_starts_with($code, 'KL26-LPM-') || str_starts_with($code, 'KL26-SPI-')) {
            $isLpm = str_starts_with($code, 'KL26-LPM-');

            return [
                'MUTU',
                $this->keywordsFromName($indicator->name, $isLpm ? ['mutu', 'akreditasi', 'LPM', 'BAN-PT', 'LAM'] : ['SPI', 'pengawasan', 'audit', 'internal']),
                $isLpm,
            ];
        }

        if (str_starts_with($code, 'KL26-UPT-')) {
            return [
                'LAYANAN_UPT',
                $this->keywordsFromName($indicator->name, ['UPT', 'layanan', 'penunjang']),
                true,
            ];
        }

        return [
            'AKADEMIK',
            $this->keywordsFromName($indicator->name, ['akademik', 'mahasiswa', 'prestasi', 'prodi', 'fakultas']),
            true,
        ];
    }

    private function keywordsFromName(string $name, array $base): string
    {
        $stopWords = ['realisasi', 'data', 'jumlah', 'tahun', '2026', 'dan', 'di', 'yang', 'per', 'pada', 'untuk'];
        $words = preg_split('/[^a-zA-Z0-9]+/u', strtolower($name)) ?: [];
        $extracted = array_values(array_filter(
            $words,
            static fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, $stopWords, true),
        ));

        return implode(', ', array_slice(array_values(array_unique(array_merge($base, $extracted))), 0, 10));
    }

    private function seedIaptEvent(User $admin): void
    {
        $collection = DataCollection::firstOrCreate(
            ['name' => self::IAPT_COLLECTION_NAME],
            ['created_by' => $admin->id],
        );
        $cycle = ReportingCycle::updateOrCreate(
            ['collection_id' => $collection->id, 'year' => 2026],
            ['frequency' => 'YEARLY', 'created_by' => $admin->id],
        );
        $period = ReportingPeriod::firstOrCreate(
            ['cycle_id' => $cycle->id, 'quarter' => 1],
            [
                'year' => 2026,
                'deadline' => '2026-12-31',
                'status' => 'OPEN',
            ],
        );

        $group = IndicatorGroup::firstOrCreate(
            ['name' => self::IAPT_GROUP_NAME],
            ['created_by' => $admin->id],
        );

        $calculator = app(IndicatorCalculator::class);
        $units = Unit::where('active', true)->get()->keyBy('code');
        $operators = User::where('role', 'UNIT')
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->groupBy('unit_id')
            ->map->first();

        foreach ($this->iaptDefinitions() as $def) {
            $category = IndicatorCategory::updateOrCreate(
                ['group_id' => $group->id, 'code' => $def['category_code']],
                ['name' => $def['category_name'], 'active' => true],
            );

            $calculator->validateDefinition(
                $def['fields'],
                $def['items'],
                $def['form_type'],
                $def['result_field'],
                $def['aggregation'],
                null,
            );

            $indicator = Indicator::updateOrCreate(
                ['code' => $def['code']],
                [
                    'category_id' => $category->id,
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'satudata_topic' => $def['satudata_topic'],
                    'satudata_keywords' => $def['satudata_keywords'],
                    'satudata_public' => $def['satudata_public'],
                    'form_type' => $def['form_type'],
                    'aggregation' => $def['aggregation'],
                    'direction' => $def['direction'],
                    'result_field' => $def['result_field'],
                    'denominator_field' => null,
                    'ratio_scale' => 1,
                    'requires_attachment' => false,
                    'requires_explanation' => false,
                    'active' => true,
                    'version' => 1,
                    'fields' => $def['fields'],
                    'items' => $def['items'],
                    'created_by' => $admin->id,
                ],
            )->load('category');

            foreach ($def['units'] as $unitCode) {
                $unit = $units->get($unitCode);

                if (! $unit) {
                    continue;
                }

                $operator = $operators->get($unit->id);

                IndicatorAssignment::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'unit_id' => $unit->id,
                        'indicator_id' => $indicator->id,
                    ],
                    [
                        'responsible_user_id' => $operator?->id,
                        'required' => true,
                        'assigned_by' => $admin->id,
                        'definition' => $indicator->definition(),
                    ],
                );
            }
        }
    }

    private function field(
        string $code,
        string $label,
        string $type = 'NUMBER',
        string $unit = '',
        bool $required = true,
        string $options = '',
    ): array {
        return [
            'code' => $code,
            'label' => $label,
            'type' => $type,
            'unit' => $unit,
            'required' => $required,
            'decimals' => 0,
            'min' => $type === 'NUMBER' ? 0 : null,
            'max' => null,
            'options' => $options,
            'operation' => 'SUM',
            'operands' => '',
        ];
    }

    private function iaptDefinitions(): array
    {
        return [
            [
                'category_code' => 'IAPT-MUTU',
                'category_name' => 'IAPT - Mutu & Akreditasi',
                'code' => 'IAPT26-01',
                'name' => 'Daftar SK Akreditasi Program Studi (IAPT)',
                'description' => 'Isi daftar Program Studi, nomor SK, dan unggah berkas SK akreditasi untuk keperluan Instrumen IAPT.',
                'satudata_topic' => 'MUTU',
                'satudata_keywords' => 'IAPT, akreditasi, SK, BAN-PT, LAM, prodi, dokumen, mutu',
                'satudata_public' => true,
                'form_type' => 'DYNAMIC',
                'aggregation' => 'DETAIL',
                'direction' => 'NEUTRAL',
                'result_field' => 'prodi',
                'fields' => [
                    $this->field('prodi', 'Program Studi', 'TEXT'),
                    $this->field('peringkat', 'Peringkat', 'CHOICE', '', true, "Unggul\nBaik Sekali\nBaik"),
                    $this->field('nomor_sk', 'Nomor SK', 'TEXT'),
                    $this->field('berkas_sk', 'File SK Akreditasi', 'FILE', '', false),
                ],
                'items' => [],
                'units' => ['LPM'],
            ],
            [
                'category_code' => 'IAPT-KJS',
                'category_name' => 'IAPT - Kerja Sama Tridharma',
                'code' => 'IAPT26-02',
                'name' => 'Daftar Kerja Sama Tridharma Institusi (IAPT)',
                'description' => 'Isi nama mitra kerja sama dan jumlah dokumen kerja sama aktif (cukup Nama Mitra dan Jumlah).',
                'satudata_topic' => 'PENELITIAN',
                'satudata_keywords' => 'IAPT, kerja sama, tridharma, MoU, PKS, mitra, internasional, nasional',
                'satudata_public' => true,
                'form_type' => 'DYNAMIC',
                'aggregation' => 'SUM',
                'direction' => 'UP_GOOD',
                'result_field' => 'jumlah',
                'fields' => [
                    $this->field('nama_mitra', 'Nama Mitra', 'TEXT'),
                    $this->field('jumlah', 'Jumlah', 'NUMBER', 'dokumen'),
                ],
                'items' => [],
                'units' => ['HUMAS', 'LPPM'],
            ],
            [
                'category_code' => 'IAPT-MHS',
                'category_name' => 'IAPT - Mahasiswa & Lulusan',
                'code' => 'IAPT26-03',
                'name' => 'Rekap Mahasiswa Baru, Aktif, dan Lulusan (IAPT)',
                'description' => 'Isi jumlah mahasiswa baru, aktif, dan lulusan tepat waktu pada tahun berjalan.',
                'satudata_topic' => 'AKADEMIK',
                'satudata_keywords' => 'IAPT, mahasiswa baru, mahasiswa aktif, lulusan, akademik, PDDIKTI',
                'satudata_public' => true,
                'form_type' => 'FIXED',
                'aggregation' => 'LAST',
                'direction' => 'UP_GOOD',
                'result_field' => 'jumlah',
                'fields' => [
                    $this->field('jumlah', 'Jumlah', 'NUMBER', 'orang'),
                ],
                'items' => [
                    ['code' => 'maba', 'label' => 'Mahasiswa Baru'],
                    ['code' => 'aktif', 'label' => 'Mahasiswa Aktif'],
                    ['code' => 'lulusan', 'label' => 'Lulusan Tepat Waktu'],
                ],
                'units' => ['AKADEMIK'],
            ],
        ];
    }
}
