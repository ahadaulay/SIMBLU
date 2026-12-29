<?php

namespace App\Livewire;

use App\Models\IndicatorAssignment;
use App\Models\ReportingPeriod;
use App\Models\UnitReport;
use App\Services\ReportWorkflow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ReportTable extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $status = '';

    public string $periodId = '';

    public function boot(): void
    {
        Gate::authorize('reporting-access');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'periodId'])) {
            $this->resetPage('draftPage');
            $this->resetPage();
        }
    }

    public function start(int $periodId, ReportWorkflow $workflow): void
    {
        $report = $workflow->start($periodId, auth()->user());
        $this->redirectRoute('reports.show', $report);
    }

    public function render(): View
    {
        $user = auth()->user();
        $baseQuery = UnitReport::with(['period', 'unit', 'entries.sourceEntry', 'attachments'])
            ->when($user->role === 'UNIT', fn ($q) => $q->where('unit_id', $user->unit_id))
            ->when(
                $user->isAdmin(),
                fn ($q) => $q->whereIn('period_id', ReportingPeriod::query()->accessibleBy($user)->select('id'))
            )
            ->when($this->periodId !== '', fn ($q) => $q->where('period_id', $this->periodId))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->whereHas('unit', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%'));

        $draftRecords = (clone $baseQuery)
            ->where('status', 'DRAFT')
            ->latest()
            ->paginate(10, ['*'], 'draftPage');

        $records = (clone $baseQuery)
            ->where('status', '!=', 'DRAFT')
            ->latest()
            ->paginate(10);

        return view('livewire.report-table', [
            'draftRecords' => $draftRecords,
            'records' => $records,
            'periods' => ReportingPeriod::query()->accessibleBy($user)->orderByDesc('year')->orderByDesc('quarter')->get(),
            'pendingPeriods' => $this->pendingPeriods(),
            'workflow' => app(ReportWorkflow::class),
        ]);
    }

    /**
     * Open periods that have indicators assigned to the unit but no report yet.
     */
    private function pendingPeriods(): Collection
    {
        $user = auth()->user();

        if ($user->role !== 'UNIT') {
            return collect();
        }

        if ($this->status !== '' && $this->status !== 'PENDING') {
            return collect();
        }

        $search = trim($this->search);
        if ($search !== '' && ! str_contains(mb_strtolower($user->unit?->name ?? ''), mb_strtolower($search))) {
            return collect();
        }

        return ReportingPeriod::with('cycle')
            ->where('status', 'OPEN')
            ->when($this->periodId !== '', fn ($q) => $q->where('id', $this->periodId))
            ->whereIn('id', IndicatorAssignment::where('unit_id', $user->unit_id)->select('period_id'))
            ->whereDoesntHave('reports', fn ($q) => $q->where('unit_id', $user->unit_id))
            ->orderByDesc('year')
            ->orderByDesc('quarter')
            ->get();
    }
}
