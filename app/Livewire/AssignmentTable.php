<?php

namespace App\Livewire;

use App\Models\Indicator;
use App\Models\IndicatorAssignment;
use App\Models\IndicatorCategory;
use App\Models\IndicatorGroup;
use App\Models\ReportingPeriod;
use App\Models\Unit;
use App\Models\UnitReport;
use App\Models\User;
use App\Services\ReportWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AssignmentTable extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    public string $search = '';

    public array $form = [
        'period_id' => '',
        'unit_id' => '',
        'indicator_id' => '',
        'responsible_user_id' => '',
        'required' => true,
    ];

    // Chosen before the indicator so the list only shows that data's categories.
    public string $indicatorGroupId = '';

    #[Locked]
    public ?int $periodId = null;

    public bool $createOnLoad = false;

    #[Locked]
    public ?int $detailPeriodId = null;

    #[Locked]
    public ?int $detailUnitId = null;

    public bool $detailMode = false;

    #[Locked]
    public ?array $pendingIndicatorUpdate = null;

    public function mount(): void
    {
        $periodId = request()->integer('period');
        $this->periodId = ReportingPeriod::query()
            ->accessibleBy(auth()->user())
            ->whereKey($periodId)
            ->exists()
            ? $periodId
            : null;
        $this->createOnLoad = $this->periodId !== null && request()->boolean('create');
    }

    public function boot(): void
    {
        Gate::authorize('reporting-admin');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->reset(['form', 'editingId', 'detailPeriodId', 'detailUnitId', 'detailMode', 'pendingIndicatorUpdate']);
        $this->form['period_id'] = $this->periodId;
        $this->indicatorGroupId = '';
        $this->resetValidation();
        $this->dispatch('open-assignment-modal');
    }

    public function updatedFormUnitId(): void
    {
        $this->form['responsible_user_id'] = '';
    }

    public function updatedIndicatorGroupId(): void
    {
        $this->form['indicator_id'] = '';
        $this->resetValidation('form.indicator_id');
    }

    public function openContextCreateModal(): void
    {
        $this->openCreateModal();
        $this->form['period_id'] = $this->periodId;
        $this->createOnLoad = false;
    }

    public function openDetail(int $periodId, int $unitId): void
    {
        abort_unless(ReportingPeriod::findOrFail($periodId)->isAccessibleBy(auth()->user()), 403);
        IndicatorAssignment::query()
            ->where('period_id', $periodId)
            ->where('unit_id', $unitId)
            ->firstOrFail();

        $this->reset(['form', 'editingId', 'pendingIndicatorUpdate']);
        $this->resetValidation();
        $this->detailPeriodId = $periodId;
        $this->detailUnitId = $unitId;
        $this->detailMode = true;
        $this->form['period_id'] = $periodId;
        $this->form['unit_id'] = $unitId;
        $this->indicatorGroupId = '';
        $this->dispatch('open-assignment-modal');
    }

    public function editIndicator(int $id): void
    {
        abort_unless(
            $this->detailPeriodId && ReportingPeriod::findOrFail($this->detailPeriodId)->isAccessibleBy(auth()->user()),
            403
        );
        $record = IndicatorAssignment::query()
            ->where('period_id', $this->detailPeriodId)
            ->where('unit_id', $this->detailUnitId)
            ->findOrFail($id);
        abort_unless(
            Indicator::query()->accessibleBy(auth()->user())->whereKey($record->indicator_id)->exists(),
            403
        );

        $this->editingId = $record->id;
        $this->form = $record->only(array_keys($this->form));
        $this->indicatorGroupId = (string) ($record->indicator?->category?->group_id ?? '');
        $this->resetValidation();
    }

    public function cancelIndicatorEdit(): void
    {
        $this->editingId = null;
        $this->form = [
            'period_id' => $this->detailPeriodId,
            'unit_id' => $this->detailUnitId,
            'indicator_id' => '',
            'responsible_user_id' => '',
            'required' => true,
        ];
        $this->resetValidation();
    }

    public function deleteIndicator(int $id): void
    {
        Gate::authorize('reporting-admin');

        $closeModal = DB::transaction(function () use ($id): bool {
            $period = ReportingPeriod::lockForUpdate()->findOrFail($this->detailPeriodId);
            abort_unless($period->isAccessibleBy(auth()->user()), 403);
            $assignment = IndicatorAssignment::query()
                ->where('period_id', $period->id)
                ->where('unit_id', $this->detailUnitId)
                ->lockForUpdate()
                ->findOrFail($id);
            abort_unless(
                Indicator::query()->accessibleBy(auth()->user())->whereKey($assignment->indicator_id)->exists(),
                403
            );
            $reportExists = UnitReport::query()
                ->where('period_id', $period->id)
                ->where('unit_id', $this->detailUnitId)
                ->exists();

            if (! in_array($period->status, ['DRAFT', 'OPEN'], true) || $reportExists) {
                throw ValidationException::withMessages([
                    'form.indicator_id' => 'Indikator tidak dapat dihapus setelah laporan unit dibuat atau periode ditutup.',
                ]);
            }

            $assignment->delete();

            return ! IndicatorAssignment::query()
                ->where('period_id', $period->id)
                ->where('unit_id', $this->detailUnitId)
                ->exists();
        });

        session()->flash('success', 'Indikator berhasil dihapus dari penugasan unit.');
        $this->cancelIndicatorEdit();

        if ($closeModal) {
            $this->reset(['detailPeriodId', 'detailUnitId', 'detailMode']);
            $this->dispatch('close-assignment-modal');
        }
    }

    public function updateIndicator(int $id, ReportWorkflow $workflow): void
    {
        $this->cancelIndicatorOverwrite();
        abort_unless($this->detailPeriodId && $this->detailUnitId, 404);

        $pending = $workflow->updateAssignedIndicator($this->detailPeriodId, $this->detailUnitId, $id);
        if ($pending !== null) {
            $this->pendingIndicatorUpdate = $pending + ['id' => $id];
            $this->addError('updateIndicator', $pending['message']);

            return;
        }

        session()->flash('success', 'Definisi indikator diperbarui dari Kategori Indikator.');
    }

    public function confirmIndicatorOverwrite(ReportWorkflow $workflow): void
    {
        $pending = $this->pendingIndicatorUpdate;
        abort_unless($pending && $this->detailPeriodId && $this->detailUnitId, 404);
        $this->cancelIndicatorOverwrite();
        $workflow->updateAssignedIndicator($this->detailPeriodId, $this->detailUnitId, $pending['id'], $pending['confirmation']);
        session()->flash('success', 'Definisi indikator diperbarui dan isian barisnya ditimpa.');
    }

    public function cancelIndicatorOverwrite(): void
    {
        $this->reset('pendingIndicatorUpdate');
        $this->resetValidation('updateIndicator');
    }

    public function openEditModal(int $id): void
    {
        $record = IndicatorAssignment::findOrFail($id);
        abort_unless(ReportingPeriod::findOrFail($record->period_id)->isAccessibleBy(auth()->user()), 403);
        abort_unless(
            Indicator::query()->accessibleBy(auth()->user())->whereKey($record->indicator_id)->exists(),
            403
        );
        $this->editingId = $id;
        $this->form = $record->only(array_keys($this->form));
        $this->indicatorGroupId = (string) ($record->indicator?->category?->group_id ?? '');
        $this->resetValidation();
        $this->dispatch('open-assignment-modal');
    }

    public function save(): void
    {
        Gate::authorize('reporting-admin');

        // The page period is fixed, so new unit assignments always use it.
        if ($this->periodId && ! $this->editingId && ! $this->detailMode) {
            $this->form['period_id'] = $this->periodId;
        }

        $groupId = is_numeric($this->indicatorGroupId) ? (int) $this->indicatorGroupId : 0;
        $data = $this->validate([
            'indicatorGroupId' => ['required', Rule::exists('indicator_groups', 'id')],
            'form.period_id' => ['required', Rule::exists('reporting_periods', 'id')],
            'form.unit_id' => ['required', Rule::exists('units', 'id')->where('active', true)],
            'form.indicator_id' => [
                'required',
                Rule::exists('indicators', 'id')
                    ->where('active', true)
                    // The indicator must come from the chosen indicator data.
                    ->whereIn('category_id', IndicatorCategory::where('group_id', $groupId)->pluck('id')->all()),
                Rule::unique('indicator_assignments', 'indicator_id')
                    ->where('period_id', $this->form['period_id'])
                    ->where('unit_id', $this->form['unit_id'])
                    ->ignore($this->editingId),
            ],
            'form.responsible_user_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('unit_id', $this->form['unit_id'])
                    ->where('role', 'UNIT')
                    ->where('active', true),
            ],
            'form.required' => ['boolean'],
        ], [
            'form.indicator_id.exists' => 'Pilih indikator dari indikator data yang dipilih.',
        ], [
            'indicatorGroupId' => 'indikator data',
        ])['form'];

        $user = auth()->user();
        abort_unless(IndicatorGroup::findOrFail($groupId)->isAccessibleBy($user), 403);
        abort_unless(ReportingPeriod::findOrFail($data['period_id'])->isAccessibleBy($user), 403);
        abort_unless(Indicator::query()->accessibleBy($user)->whereKey($data['indicator_id'])->exists(), 403);

        DB::transaction(function () use ($data, $user): void {
            if ($this->editingId) {
                $record = IndicatorAssignment::findOrFail($this->editingId);
                abort_unless(ReportingPeriod::findOrFail($record->period_id)->isAccessibleBy($user), 403);
                abort_unless(Indicator::query()->accessibleBy($user)->whereKey($record->indicator_id)->exists(), 403);
            } else {
                $record = new IndicatorAssignment;
            }

            // Kunci pasangan periode-unit secara berurutan untuk mencegah konflik transaksi.
            $pairs = [[$data['period_id'], $data['unit_id']]];

            if ($record->exists) {
                $pairs[] = [$record->period_id, $record->unit_id];
            }

            sort($pairs);

            foreach ($pairs as [$periodId, $unitId]) {
                $period = ReportingPeriod::lockForUpdate()->findOrFail($periodId);
                $reportExists = UnitReport::where('period_id', $periodId)
                    ->where('unit_id', $unitId)
                    ->exists();

                if (! in_array($period->status, ['DRAFT', 'OPEN'], true) || $reportExists) {
                    throw ValidationException::withMessages([
                        'form.period_id' => 'Penugasan hanya dapat diubah sebelum laporan unit dibuat dan sebelum periode ditutup.',
                    ]);
                }
            }

            $record->fill($data + ['assigned_by' => auth()->id()])->save();
        });

        session()->flash('success', 'Penugasan disimpan.');

        if ($this->detailMode) {
            $this->cancelIndicatorEdit();

            return;
        }

        $this->dispatch('close-assignment-modal');
        $this->reset(['form', 'editingId', 'indicatorGroupId']);
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.assignment-group-table', [
            'records' => IndicatorAssignment::query()
                ->select(['period_id', 'unit_id'])
                ->selectRaw('COUNT(*) as indicators_count')
                ->with(['period', 'unit'])
                ->when(
                    $user->isAdmin(),
                    fn ($query) => $query->whereIn(
                        'period_id',
                        ReportingPeriod::query()->accessibleBy($user)->select('id')
                    )
                )
                ->when($this->periodId, fn ($query) => $query->where('period_id', $this->periodId))
                ->whereHas(
                    'unit',
                    fn ($query) => $query->where('name', 'like', '%'.trim($this->search).'%')
                )
                ->groupBy(['period_id', 'unit_id'])
                ->orderByRaw('MAX(created_at) DESC')
                ->paginate(10),
            'periods' => ReportingPeriod::query()
                ->accessibleBy($user)
                ->orderByDesc('year')
                ->orderByDesc('quarter')
                ->get(),
            'units' => Unit::where('active', true)
                ->orderBy('name')
                ->get(),
            'indicatorGroups' => IndicatorGroup::query()
                ->accessibleBy($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'indicators' => is_numeric($this->indicatorGroupId)
                ? Indicator::with('category')
                    ->accessibleBy($user)
                    ->where('active', true)
                    ->whereHas(
                        'category',
                        fn ($category) => $category->where('group_id', (int) $this->indicatorGroupId)
                    )
                    ->orderBy('name')
                    ->get()
                : collect(),
            'selectedPeriod' => $this->periodId ? ReportingPeriod::query()->accessibleBy($user)->find($this->periodId) : null,
            'detailPeriod' => $this->detailPeriodId ? ReportingPeriod::find($this->detailPeriodId) : null,
            'detailReportStatus' => $this->detailMode
                ? UnitReport::where('period_id', $this->detailPeriodId)->where('unit_id', $this->detailUnitId)->value('status')
                : null,
            'detailUnit' => $this->detailUnitId ? Unit::find($this->detailUnitId) : null,
            'detailAssignments' => $this->detailMode
                ? IndicatorAssignment::with(['indicator', 'responsible'])
                    ->where('period_id', $this->detailPeriodId)
                    ->where('unit_id', $this->detailUnitId)
                    ->orderBy('indicator_id')
                    ->get()
                : collect(),
            'responsibleUsers' => $this->form['unit_id']
                ? User::where('unit_id', $this->form['unit_id'])
                    ->where('role', 'UNIT')
                    ->where('active', true)
                    ->orderBy('name')
                    ->get()
                : collect(),
        ]);
    }
}
