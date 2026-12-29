<?php

namespace App\Livewire;

use App\Models\IndicatorAssignment;
use App\Models\ReportEntry;
use App\Models\ReportingPeriod;
use App\Models\UnitReport;
use App\Services\IndicatorCalculator;
use App\Services\ReportWorkflow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PeriodChecklist extends Component
{
    #[Locked]
    public int $periodId;

    public string $search = '';

    public string $unitId = '';

    public string $fillStatus = '';

    public ?int $selectedEntryId = null;

    #[Locked]
    public ?int $shareEntryId = null;

    public string $shareVisibility = ReportEntry::VISIBILITY_PRIVATE;

    public ?string $shareUrl = null;

    public ?string $shareFeedback = null;

    public function mount(int $periodId): void
    {
        $period = ReportingPeriod::findOrFail($periodId);
        abort_unless($period->isAccessibleBy(auth()->user()), 403);
        $this->periodId = $period->id;
    }

    public function boot(): void
    {
        Gate::authorize('reporting-admin');
    }

    public function viewEntry(int $entryId): void
    {
        abort_unless(ReportingPeriod::findOrFail($this->periodId)->isAccessibleBy(auth()->user()), 403);
        $exists = ReportEntry::query()
            ->whereKey($entryId)
            ->whereHas('report', fn ($query) => $query->where('period_id', $this->periodId))
            ->exists();
        abort_unless($exists, 404);

        $this->selectedEntryId = $entryId;
        $this->dispatch('open-checklist-entry-modal');
    }

    public function openShareModal(int $entryId): void
    {
        abort_unless(ReportingPeriod::findOrFail($this->periodId)->isAccessibleBy(auth()->user()), 403);
        $entry = $this->findPeriodEntry($entryId);

        $this->shareEntryId = $entry->id;
        $this->shareVisibility = $entry->visibility;
        $this->shareUrl = $entry->shareUrl();
        $this->shareFeedback = null;
        $this->resetValidation();
        $this->dispatch('open-checklist-share-modal');
    }

    public function saveShare(): void
    {
        Gate::authorize('reporting-admin');
        abort_unless(ReportingPeriod::findOrFail($this->periodId)->isAccessibleBy(auth()->user()), 403);
        abort_if($this->shareEntryId === null, 404);

        $data = $this->validate([
            'shareVisibility' => ['required', Rule::in(array_keys(config('reporting.visibilities', [])))],
        ], [], [
            'shareVisibility' => 'jenis data',
        ]);

        $shareUrl = DB::transaction(function () use ($data): ?string {
            $entry = $this->findPeriodEntry($this->shareEntryId, true);
            $entry->updateVisibility($data['shareVisibility']);

            return $entry->shareUrl();
        });

        $this->shareUrl = $shareUrl;
        $this->shareFeedback = 'Pengaturan berbagi berhasil disimpan.';
    }

    public function render(ReportWorkflow $workflow, IndicatorCalculator $calculator): View
    {
        $period = ReportingPeriod::findOrFail($this->periodId);
        $assignments = IndicatorAssignment::with(['unit', 'indicator.category', 'responsible'])
            ->where('period_id', $this->periodId)
            ->get()
            ->sortBy([
                fn (IndicatorAssignment $assignment): string => mb_strtolower($assignment->unit->name),
                fn (IndicatorAssignment $assignment): string => mb_strtolower($assignment->indicator->category?->name ?? ''),
                fn (IndicatorAssignment $assignment): string => mb_strtolower($assignment->indicator->name),
            ])
            ->values();

        $reportsByUnit = UnitReport::with(['entries.sourceEntry', 'attachments'])
            ->where('period_id', $this->periodId)
            ->get()
            ->keyBy('unit_id');

        $items = $assignments->map(function (IndicatorAssignment $assignment) use ($reportsByUnit, $workflow, $calculator): array {
            $report = $reportsByUnit->get($assignment->unit_id);
            $entry = $report?->entries->firstWhere('indicator_id', $assignment->indicator_id);
            $definition = $entry?->definition ?? [];
            $attachments = $report && $entry
                ? $report->attachments->where('entry_id', $entry->id)->values()
                : collect();
            $entryAttachments = $attachments->whereNull('field_code')->values();
            $noActivity = $entry?->effectiveNoActivity() ?? false;
            $explanation = trim((string) ($entry?->explanation ?? ''));
            $filledRows = $entry
                ? $this->filledRows($entry->effectiveRows(), $definition)
                : [];
            $filled = $report !== null
                && $entry !== null
                && $workflow->isEntryComplete($report, $entry, true);

            return [
                'assignment_id' => $assignment->id,
                'unit_id' => $assignment->unit_id,
                'unit_name' => $assignment->unit->name,
                'indicator_id' => $assignment->indicator_id,
                'indicator_code' => $assignment->indicator->code,
                'indicator_name' => $assignment->indicator->name,
                'category_name' => $assignment->indicator->category?->name,
                'responsible_name' => $assignment->responsible?->name ?? $entry?->responsible_name,
                'required' => $assignment->required,
                'report' => $report,
                'entry' => $entry,
                'definition' => $definition,
                'detail_field' => $entry ? $calculator->detailField($definition) : null,
                'attachments' => $attachments,
                'entry_attachments' => $entryAttachments,
                'explanation' => $explanation,
                'filled_rows' => $filledRows,
                'display_rows' => $filledRows,
                'is_row_filtered' => false,
                'has_detail' => $entry !== null && (
                    $noActivity
                    || $filledRows !== []
                    || $explanation !== ''
                    || $entryAttachments->isNotEmpty()
                ),
                'filled' => $filled,
                'no_activity' => $noActivity,
                'visibility' => $entry?->visibility ?? ReportEntry::VISIBILITY_PRIVATE,
            ];
        });

        $unitSummaries = $items->groupBy('unit_id')->map(function (Collection $unitItems) use ($reportsByUnit): array {
            $first = $unitItems->first();
            $report = $reportsByUnit->get($first['unit_id']);
            $total = $unitItems->count();
            $filled = $unitItems->where('filled', true)->count();
            $completed = $report !== null
                && $report->status !== 'REVISION'
                && (
                    in_array($report->status, ['SUBMITTED', 'VERIFIED'], true)
                    || ($total > 0 && $filled === $total)
                );

            return [
                'unit_id' => $first['unit_id'],
                'unit_name' => $first['unit_name'],
                'report' => $report,
                'total' => $total,
                'filled' => $filled,
                'completed' => $completed,
            ];
        });

        $search = mb_strtolower(trim($this->search));
        $filtered = $items
            ->when($this->unitId !== '', fn (Collection $rows): Collection => $rows->where('unit_id', (int) $this->unitId))
            ->when($this->fillStatus === 'FILLED', fn (Collection $rows): Collection => $rows->where('filled', true))
            ->when($this->fillStatus === 'UNFILLED', fn (Collection $rows): Collection => $rows->where('filled', false))
            ->when($search !== '', fn (Collection $rows): Collection => $rows
                ->map(fn (array $row): ?array => $this->matchChecklistItem($row, $calculator, $search))
                ->filter())
            ->values();

        $unitGroups = $filtered
            ->groupBy('unit_id')
            ->map(function (Collection $groupItems, int $unitId) use ($unitSummaries): array {
                return $unitSummaries->get($unitId) + [
                    'items' => $groupItems->values(),
                ];
            })
            ->values();

        $selectedEntry = null;
        if ($this->selectedEntryId !== null) {
            $selectedItem = $items->first(fn (array $row): bool => $row['entry']?->id === $this->selectedEntryId);
            if ($selectedItem) {
                $entry = $selectedItem['entry'];
                $entryReport = $selectedItem['report'];
                $definition = $entry->definition;

                $selectedEntry = array_merge($selectedItem, [
                    'definition' => $definition,
                    'detail_field' => $calculator->detailField($definition),
                    'rows' => $entry->effectiveRows(),
                    'explanation' => $entry->explanation,
                    'attachments' => $entryReport->attachments->where('entry_id', $entry->id)->values(),
                    'notes' => $entryReport->notes()->where('entry_id', $entry->id)->with('user')->latest('id')->get(),
                ]);
            }
        }

        $shareEntry = $this->shareEntryId !== null
            ? $items->first(fn (array $row): bool => $row['entry']?->id === $this->shareEntryId)
            : null;

        return view('livewire.period-checklist', [
            'period' => $period,
            'calculator' => $calculator,
            'totalIndicators' => $items->count(),
            'filledIndicators' => $items->where('filled', true)->count(),
            'totalUnits' => $unitSummaries->count(),
            'completedUnits' => $unitSummaries->where('completed', true)->count(),
            'units' => $unitSummaries->values(),
            'unitGroups' => $unitGroups,
            'selectedEntry' => $selectedEntry,
            'shareEntry' => $shareEntry,
        ]);
    }

    private function filledRows(array $rows, array $definition): array
    {
        $isDynamic = ($definition['form_type'] ?? 'SINGLE') === 'DYNAMIC';
        $fields = $definition['fields'] ?? [];
        $filled = [];

        foreach ($rows as $index => $row) {
            $hasDetails = collect($row['details'] ?? [])->contains(
                fn (array $detail): bool => trim((string) ($detail['name'] ?? '')) !== ''
                    || (($detail['amount'] ?? null) !== null && ($detail['amount'] ?? '') !== '')
            );
            $hasLabel = $isDynamic && trim((string) ($row['label'] ?? '')) !== '';
            $hasValues = collect($fields)->contains(function (array $field) use ($row): bool {
                $value = ($row['values'] ?? [])[$field['code']] ?? null;

                return $value !== null && $value !== '';
            });

            if ($hasDetails || $hasLabel || $hasValues) {
                $row['_number'] = $index + 1;
                $filled[] = $row;
            }
        }

        return $filled;
    }

    private function matchChecklistItem(array $row, IndicatorCalculator $calculator, string $search): ?array
    {
        $matchesHeader = str_contains(mb_strtolower($row['unit_name']), $search)
            || str_contains(mb_strtolower($row['indicator_code']), $search)
            || str_contains(mb_strtolower($row['indicator_name']), $search)
            || str_contains(mb_strtolower((string) $row['category_name']), $search)
            || str_contains(mb_strtolower((string) $row['responsible_name']), $search);

        $matchesExtra = ($row['explanation'] !== '' && str_contains(mb_strtolower($row['explanation']), $search))
            || ($row['no_activity'] && str_contains('tidak ada kegiatan', $search))
            || $row['entry_attachments']->contains(
                fn ($attachment): bool => str_contains(mb_strtolower($attachment->name), $search)
            );

        $matchingRows = array_values(array_filter(
            $row['filled_rows'],
            fn (array $entryRow): bool => $this->rowMatchesSearch(
                $entryRow,
                $row['definition'],
                $row['attachments'],
                $calculator,
                $search,
            ),
        ));

        if (! $matchesHeader && ! $matchesExtra && $matchingRows === []) {
            return null;
        }

        if (! $matchesHeader && $matchingRows !== []) {
            $row['display_rows'] = $matchingRows;
            $row['is_row_filtered'] = count($matchingRows) < count($row['filled_rows']);
        }

        return $row;
    }

    private function rowMatchesSearch(
        array $row,
        array $definition,
        Collection $attachments,
        IndicatorCalculator $calculator,
        string $search,
    ): bool {
        if (($definition['form_type'] ?? 'SINGLE') !== 'SINGLE'
            && str_contains(mb_strtolower((string) ($row['label'] ?? '')), $search)) {
            return true;
        }

        $values = $row['values'] ?? [];
        foreach ($definition['fields'] ?? [] as $field) {
            $rawValue = $calculator->fieldValue($field, $values);

            foreach ($this->searchableFieldTokens($field, $rawValue, $row, $attachments) as $token) {
                if ($token !== '' && str_contains(mb_strtolower($token), $search)) {
                    return true;
                }
            }
        }

        $detailDecimals = (int) ($calculator->detailField($definition)['decimals'] ?? 0);
        foreach ($row['details'] ?? [] as $detail) {
            if (str_contains(mb_strtolower((string) ($detail['name'] ?? '')), $search)) {
                return true;
            }

            $amount = $detail['amount'] ?? null;
            if (is_numeric($amount)) {
                $formattedAmount = number_format((float) $amount, $detailDecimals, ',', '.');
                if (str_contains(mb_strtolower((string) $amount), $search)
                    || str_contains(mb_strtolower($formattedAmount), $search)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function searchableFieldTokens(array $field, mixed $rawValue, array $row, Collection $attachments): array
    {
        $type = $field['type'] ?? 'TEXT';

        if ($type === 'BOOLEAN') {
            if ($rawValue === '1' || $rawValue === 1 || $rawValue === true) {
                return ['Ya'];
            }
            if ($rawValue === '0' || $rawValue === 0 || $rawValue === false) {
                return ['Tidak'];
            }

            return [];
        }

        if ($type === 'FILE') {
            $fieldFile = $attachments
                ->where('row_key', $row['key'] ?? null)
                ->where('field_code', $field['code'])
                ->sortByDesc('id')
                ->first();

            return array_values(array_filter([
                (string) ($fieldFile?->name ?? ''),
                (string) ($rawValue ?? ''),
            ]));
        }

        if (in_array($type, ['NUMBER', 'CALCULATED'], true)) {
            if (! is_numeric($rawValue)) {
                return [];
            }

            $decimals = (int) ($field['decimals'] ?? 0);
            $rounded = $type === 'CALCULATED' ? round((float) $rawValue, $decimals) : $rawValue;

            return [
                (string) $rounded,
                number_format((float) $rounded, $decimals, ',', '.'),
            ];
        }

        if ($type === 'DATE' && filled($rawValue)) {
            $dateText = (string) $rawValue;
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateText, $matches)) {
                return [$dateText, "{$matches[3]}/{$matches[2]}/{$matches[1]}"];
            }

            return [$dateText];
        }

        return filled($rawValue) ? [(string) $rawValue] : [];
    }

    private function findPeriodEntry(int $entryId, bool $forUpdate = false): ReportEntry
    {
        $query = ReportEntry::query()
            ->whereKey($entryId)
            ->whereHas('report', fn ($query) => $query->where('period_id', $this->periodId));

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $entry = $query->first();
        abort_if($entry === null, 404);

        return $entry;
    }
}
