<?php

namespace App\Livewire;

use App\Models\DataCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class DataCollectionTable extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public int $perPage = 10;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $detailId = null;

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
        $this->dispatch('open-collection-modal');
    }

    public function openEditModal(int $id): void
    {
        $record = DataCollection::findOrFail($id);
        $this->editingId = $record->id;
        $this->form = ['name' => $record->name];
        $this->resetValidation();
        $this->dispatch('open-collection-modal');
    }

    public function save(): void
    {
        Gate::authorize('reporting-admin');
        $data = $this->validate([
            'form.name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('data_collections', 'name')->ignore($this->editingId),
            ],
        ], [], [
            'form.name' => 'nama data',
        ])['form'];

        DB::transaction(function () use ($data): void {
            $record = $this->editingId
                ? DataCollection::lockForUpdate()->findOrFail($this->editingId)
                : new DataCollection(['created_by' => auth()->id()]);

            $record->fill(['name' => trim($data['name'])])->save();
        });

        session()->flash('success', 'Data pengumpulan berhasil disimpan.');
        $this->dispatch('close-collection-modal');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        Gate::authorize('reporting-admin');

        DB::transaction(function () use ($id): void {
            $record = DataCollection::lockForUpdate()->findOrFail($id);

            if ($record->cycles()->exists()) {
                throw ValidationException::withMessages([
                    'delete' => 'Data yang sudah memiliki periode tahun tidak dapat dihapus.',
                ]);
            }

            $record->delete();
        });

        session()->flash('success', 'Data pengumpulan berhasil dihapus.');
    }

    public function openDetail(int $id): void
    {
        $this->detailId = DataCollection::findOrFail($id)->id;
        $this->dispatch('open-collection-detail-modal');
    }

    public function render(): View
    {
        $search = trim($this->search);
        $records = DataCollection::query()
            ->withCount('cycles')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(in_array($this->perPage, [5, 10, 25], true) ? $this->perPage : 10);

        return view('livewire.data-collection-table', [
            'records' => $records,
            'detail' => $this->detailId ? DataCollection::find($this->detailId) : null,
        ]);
    }
}
