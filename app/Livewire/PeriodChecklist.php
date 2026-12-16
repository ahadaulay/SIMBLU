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
        $this->periodId = ReportingPeriod::findOrFail($periodId)->id;
    }

    public function boot(): void
    {
        Gate::authorize('reporting-admin');
    }

    public function viewEntry(int $entryId): void
    {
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

    public function render(ReportWorkflow $workflow): View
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

        $items = $assignments->map(function (IndicatorAssignment $assignment) use ($reportsByUnit, $workflow): array {
            $report = $reportsByUnit->get($assignment->unit_id);
            $entry = $report?->entries->firstWhere('indicator_id', $assignment->indicator_id);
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
                'filled' => $filled,
                'no_activity' => $entry?->effectiveNoActivity() ?? false,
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
            ->when($search !== '', fn (Collection $rows): Collection => $rows->filter(
                fn (array $row): bool => str_contains(mb_strtolower($row['unit_name']), $search)
                    || str_contains(mb_strtolower($row['indicator_code']), $search)
                    || str_contains(mb_strtolower($row['indicator_name']), $search)
                    || str_contains(mb_strtolower((string) $row['category_name']), $search)
            ))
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

                $selectedEntry = $selectedItem + [
                    'definition' => $definition,
                    'detail_field' => app(IndicatorCalculator::class)->detailField($definition),
                    'rows' => $entry->effectiveRows(),
                    'explanation' => $entry->explanation,
                    'attachments' => $entryReport->attachments->where('entry_id', $entry->id)->values(),
                    'notes' => $entryReport->notes()->where('entry_id', $entry->id)->with('user')->latest('id')->get(),
                ];
            }
        }

        $shareEntry = $this->shareEntryId !== null
            ? $items->first(fn (array $row): bool => $row['entry']?->id === $this->shareEntryId)
            : null;

        return view('livewire.period-checklist', [
            'period' => $period,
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
