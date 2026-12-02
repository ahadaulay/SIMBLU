<?php

namespace App\Livewire;

use App\Models\IndicatorGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class IndicatorDataTable extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public int $perPage = 10;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [
        'name' => '',
    ];

    public function boot(): void
    {
        Gate::authorize('reporting-admin');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->validateOnly('perPage', ['perPage' => ['integer', Rule::in([5, 10, 25])]]);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->dispatch('open-indicator-data-modal');
    }

    public function openEditModal(int $id): void
    {
        $record = IndicatorGroup::findOrFail($id);
        $this->editingId = $record->id;
        $this->form = ['name' => $record->name];
        $this->resetValidation();
        $this->dispatch('open-indicator-data-modal');
    }

    public function save(): void
    {
        Gate::authorize('reporting-admin');
        $data = $this->validate([
            'form.name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('indicator_groups', 'name')->ignore($this->editingId),
            ],
        ], [], [
            'form.name' => 'nama indikator data',
        ])['form'];

        DB::transaction(function () use ($data): void {
            $record = $this->editingId
                ? IndicatorGroup::lockForUpdate()->findOrFail($this->editingId)
                : new IndicatorGroup(['created_by' => auth()->id()]);

            $record->fill(['name' => trim($data['name'])])->save();
        });

        session()->flash('success', 'Indikator data berhasil disimpan.');
        $this->dispatch('close-indicator-data-modal');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        Gate::authorize('reporting-admin');

        DB::transaction(function () use ($id): void {
            $record = IndicatorGroup::lockForUpdate()->findOrFail($id);

            if ($record->categories()->exists()) {
                throw ValidationException::withMessages([
                    'delete' => 'Indikator data yang sudah memiliki kategori tidak dapat dihapus.',
                ]);
            }

            $record->delete();
        });

        session()->flash('success', 'Indikator data berhasil dihapus.');
    }

    public function render(): View
    {
        $search = trim($this->search);
        $records = IndicatorGroup::query()
            ->withCount('categories')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(in_array($this->perPage, [5, 10, 25], true) ? $this->perPage : 10);

        return view('livewire.indicator-data-table', ['records' => $records]);
    }
}
