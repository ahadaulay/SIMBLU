<?php

namespace App\Livewire;

use App\Models\DataCollection;
use App\Models\User;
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

    #[Locked]
    public ?int $permissionCollectionId = null;

    public array $permittedAdminIds = [];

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
        abort_unless($record->isAccessibleBy(auth()->user()), 403);
        $this->editingId = $record->id;
        $this->form = ['name' => $record->name];
        $this->resetValidation();
        $this->dispatch('open-collection-modal');
    }

    public function openPermissionModal(int $id): void
    {
        Gate::authorize('reporting-superadmin');
        $collection = DataCollection::with('permittedUsers:id')->findOrFail($id);
        $this->permissionCollectionId = $collection->id;
        $this->permittedAdminIds = $collection->permittedUsers
            ->pluck('id')
            ->map(fn ($adminId): string => (string) $adminId)
            ->all();
        $this->resetValidation();
        $this->dispatch('open-collection-permission-modal');
    }

    public function savePermissions(): void
    {
        Gate::authorize('reporting-superadmin');
        abort_if($this->permissionCollectionId === null, 404);

        $validated = $this->validate([
            'permittedAdminIds' => ['array', 'max:200'],
            'permittedAdminIds.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('role', User::ROLE_ADMIN),
            ],
        ]);

        DB::transaction(function () use ($validated): void {
            $collection = DataCollection::lockForUpdate()->findOrFail($this->permissionCollectionId);
            $adminIds = array_map('intval', $validated['permittedAdminIds'] ?? []);
            $collection->permittedUsers()->syncWithPivotValues($adminIds, ['granted_by' => auth()->id()]);
        });

        session()->flash('success', 'Izin akses admin untuk pengumpulan data berhasil disimpan.');
        $this->dispatch('close-collection-permission-modal');
        $this->reset(['permissionCollectionId', 'permittedAdminIds']);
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
            if ($this->editingId) {
                $record = DataCollection::lockForUpdate()->findOrFail($this->editingId);
                abort_unless($record->isAccessibleBy(auth()->user()), 403);
            } else {
                $record = new DataCollection(['created_by' => auth()->id()]);
            }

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
            abort_unless($record->isAccessibleBy(auth()->user()), 403);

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
        $collection = DataCollection::findOrFail($id);
        abort_unless($collection->isAccessibleBy(auth()->user()), 403);
        $this->detailId = $collection->id;
        $this->dispatch('open-collection-detail-modal');
    }

    public function render(): View
    {
        $search = trim($this->search);
        $user = auth()->user();
        $records = DataCollection::query()
            ->accessibleBy($user)
            ->with('creator:id,name,role')
            ->withCount(['cycles', 'permittedUsers'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(in_array($this->perPage, [5, 10, 25], true) ? $this->perPage : 10);

        return view('livewire.data-collection-table', [
            'records' => $records,
            'detail' => $this->detailId ? DataCollection::query()->accessibleBy($user)->find($this->detailId) : null,
            'adminUsers' => $user->isSuperAdmin()
                ? User::where('role', User::ROLE_ADMIN)->orderBy('name')->get(['id', 'name', 'email', 'active'])
                : collect(),
            'permissionCollection' => $this->permissionCollectionId
                ? DataCollection::with('creator:id,name,role')->find($this->permissionCollectionId)
                : null,
        ]);
    }
}
