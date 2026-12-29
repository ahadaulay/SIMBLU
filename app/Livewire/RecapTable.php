<?php

namespace App\Livewire;

use App\Jobs\BuildReportingExport;
use App\Models\Indicator;
use App\Models\RecapMetric;
use App\Models\ReportingExport;
use App\Models\ReportingPeriod;
use App\Models\Unit;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class RecapTable extends Component
{
    public array $periodIds = [];

    public array $unitIds = [];

    public array $indicatorIds = [];

    public array $metricIds = [];

    public string $grouping = 'PERIOD';

    public string $startPeriod = '';

    public string $endPeriod = '';

    public function boot(): void
    {
        Gate::authorize('reporting-access');
    }

    public function queueExport(): void
    {
        Gate::authorize('reporting-access');
        $filters = $this->validatedFilters();
        if (ReportingExport::where('user_id', auth()->id())->whereIn('status', ['PENDING', 'PROCESSING'])->count() >= 3) {
            $this->addError('periodIds', 'Tunggu ekspor sebelumnya selesai.');

            return;
        }
        $export = ReportingExport::create(['user_id' => auth()->id(), 'filters' => $filters + ['access_role' => auth()->user()->role, 'access_unit' => auth()->user()->unit_id]]);
        BuildReportingExport::dispatch($export->id);
        session()->flash('success', 'Permintaan ekspor masuk antrean. Gunakan Perbarui status untuk memeriksa hasil.');
    }

    public function showStatistics(): void
    {
        $this->redirectRoute('recaps.statistics', $this->validatedFilters());
    }

    public function selectRange(): void
    {
        $user = auth()->user();
        $this->validate(['startPeriod' => ['required', 'exists:reporting_periods,id'], 'endPeriod' => ['required', 'exists:reporting_periods,id']]);
        $start = ReportingPeriod::findOrFail($this->startPeriod);
        $end = ReportingPeriod::findOrFail($this->endPeriod);
        abort_unless($start->isAccessibleBy($user) && $end->isAccessibleBy($user), 403);
        if ($start->deadline->greaterThan($end->deadline)) {
            $this->addError('startPeriod', 'Periode awal harus sebelum periode akhir.');

            return;
        }
        $this->periodIds = ReportingPeriod::query()
            ->accessibleBy($user)
            ->whereBetween('deadline', [
                $start->deadline,
                $end->deadline,
            ])
            ->orderBy('deadline')
            ->pluck('id')
            ->all();
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.recap-table', [
            'exports' => ReportingExport::where('user_id', $user->id)->latest()->limit(10)->get(),
            'periods' => ReportingPeriod::with('cycle')->accessibleBy($user)->orderByDesc('year')->orderBy('quarter')->get(),
            'units' => Unit::when($user->role === 'UNIT', fn ($q) => $q->whereKey($user->unit_id))->orderBy('name')->get(),
            'indicators' => Indicator::query()->accessibleBy($user)->orderBy('name')->get(),
            'metrics' => RecapMetric::where('active', true)->accessibleBy($user)->orderBy('name')->get(),
        ]);
    }

    private function validatedFilters(): array
    {
        $this->validate([
            'periodIds' => ['required', 'array', 'min:1', 'max:80'],
            'periodIds.*' => ['integer', 'distinct', 'exists:reporting_periods,id'],
            'unitIds' => ['array', 'max:300'],
            'unitIds.*' => ['integer', 'distinct', 'exists:units,id'],
            'indicatorIds' => ['array', 'max:300'],
            'indicatorIds.*' => ['integer', 'distinct', 'exists:indicators,id'],
            'metricIds' => ['array', 'max:100'],
            'metricIds.*' => ['integer', 'distinct', 'exists:recap_metrics,id'],
            'grouping' => ['required', 'in:PERIOD,YEAR,TOTAL'],
        ]);

        $user = auth()->user();
        if ($user->isAdmin()) {
            abort_unless(
                ReportingPeriod::query()->accessibleBy($user)->whereIn('id', $this->periodIds)->count() === count($this->periodIds),
                403
            );
            if ($this->indicatorIds !== []) {
                abort_unless(
                    Indicator::query()->accessibleBy($user)->whereIn('id', $this->indicatorIds)->count() === count($this->indicatorIds),
                    403
                );
            }
            if ($this->metricIds !== []) {
                abort_unless(
                    RecapMetric::query()->accessibleBy($user)->whereIn('id', $this->metricIds)->count() === count($this->metricIds),
                    403
                );
            }
        }

        return [
            'periods' => $this->periodIds,
            'units' => $this->unitIds,
            'indicators' => $this->indicatorIds,
            'metrics' => $this->metricIds,
            'grouping' => $this->grouping,
        ];
    }
}
