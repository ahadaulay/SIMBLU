<?php

namespace App\Livewire;

use App\Models\Indicator;
use App\Models\IndicatorCategory;
use App\Services\IndicatorCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class IndicatorTable extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public int $editingVersion = 0;

    public string $search = '';

    public string $topicFilter = '';

    public int $perPage = 10;

    public string $sortDirection = 'asc';

    public array $form = ['category_id' => '', 'code' => '', 'name' => '', 'description' => '', 'satudata_topic' => '', 'satudata_keywords' => '', 'satudata_public' => false, 'form_type' => 'SINGLE', 'aggregation' => 'SUM', 'direction' => 'NEUTRAL', 'result_field' => 'amount', 'denominator_field' => '', 'ratio_scale' => 1, 'requires_attachment' => false, 'requires_explanation' => false, 'active' => true];

    public array $fields = [['code' => 'amount', 'label' => 'Jumlah', 'type' => 'NUMBER', 'unit' => '', 'required' => true, 'decimals' => 0, 'min' => 0, 'max' => '', 'options' => '', 'operation' => 'SUM', 'operands' => '']];

    public array $items = [];

    #[Locked]
    public array $fieldIdentities = [null];

    #[Locked]
    public array $itemIdentities = [];

    #[Locked]
    public ?int $categoryId = null;

    public bool $createOnLoad = false;

    public function mount(): void
    {
        $categoryId = request()->integer('category');
        $this->categoryId = IndicatorCategory::query()
            ->accessibleBy(auth()->user())
            ->whereKey($categoryId)
            ->exists()
            ? $categoryId
            : null;
        $this->createOnLoad = $this->categoryId !== null && request()->boolean('create');
    }

    public function boot(): void
    {
        Gate::authorize('reporting-admin');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTopicFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->validateOnly('perPage', ['perPage' => [Rule::in([5, 10, 25])]]);
        $this->resetPage();
    }

    public function sortBy(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'editingVersion', 'form', 'fields', 'items', 'fieldIdentities', 'itemIdentities']);
        $this->resetValidation();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->dispatch('open-indicator-modal');
    }

    public function openContextCreateModal(): void
    {
        $this->openCreateModal();
        $this->form['category_id'] = $this->categoryId;
        $this->createOnLoad = false;
    }

    public function openEditModal(int $id): void
    {
        $indicator = Indicator::findOrFail($id);
        abort_unless(Indicator::query()->accessibleBy(auth()->user())->whereKey($indicator->id)->exists(), 403);
        $this->editingId = $id;
        $this->editingVersion = $indicator->version;
        $this->form = $indicator->only(array_keys($this->form));
        $this->form['satudata_topic'] = (string) ($this->form['satudata_topic'] ?? '');
        $this->form['satudata_keywords'] = (string) ($this->form['satudata_keywords'] ?? '');
        $this->form['satudata_public'] = (bool) ($this->form['satudata_public'] ?? false);
        $this->fields = $indicator->fields;
        $this->items = $indicator->items;
        $this->fieldIdentities = array_map(Indicator::partIdentity(...), $this->fields);
        $this->itemIdentities = array_map(Indicator::partIdentity(...), $this->items);
        $this->resetValidation();
        $this->dispatch('open-indicator-modal');
    }

    public function addField(): void
    {
        if (count($this->fields) < 30) {
            $this->fields[] = ['code' => '', 'label' => '', 'type' => 'NUMBER', 'unit' => '', 'required' => true, 'decimals' => 0, 'min' => '', 'max' => '', 'options' => '', 'operation' => 'SUM', 'operands' => ''];
            $this->fieldIdentities[array_key_last($this->fields)] = (string) Str::uuid();
        }
    }

    public function removeField(int $index): void
    {
        unset($this->fields[$index], $this->fieldIdentities[$index]);
        $this->fields = array_values($this->fields);
        $this->fieldIdentities = array_values($this->fieldIdentities);
    }

    public function addItem(): void
    {
        if (count($this->items) < 300) {
            $this->items[] = ['code' => '', 'label' => ''];
            $this->itemIdentities[array_key_last($this->items)] = (string) Str::uuid();
        }
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index], $this->itemIdentities[$index]);
        $this->items = array_values($this->items);
        $this->itemIdentities = array_values($this->itemIdentities);
    }

    public function save(IndicatorCalculator $calculator): void
    {
        Gate::authorize('reporting-admin');
        $data = $this->validate([
            'form.category_id' => ['required', Rule::exists('indicator_categories', 'id')],
            'form.code' => ['required', 'alpha_dash:ascii', 'max:30', Rule::unique('indicators', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:5000'],
            'form.satudata_topic' => ['nullable', Rule::in(array_keys(config('reporting.satudata_topics', [])))],
            'form.satudata_keywords' => ['nullable', 'string', 'max:500'],
            'form.satudata_public' => ['boolean'],
            'form.form_type' => ['required', Rule::in(['SINGLE', 'FIXED', 'DYNAMIC'])],
            'form.aggregation' => ['required', Rule::in(array_keys(config('reporting.aggregations')))],
            'form.direction' => ['required', Rule::in(['UP_GOOD', 'DOWN_GOOD', 'NEUTRAL'])],
            'form.result_field' => ['required', 'string', 'max:30'],
            'form.denominator_field' => ['nullable', 'string', 'max:30'],
            'form.ratio_scale' => ['required', Rule::in([1, 100])],
            'form.requires_attachment' => ['boolean'], 'form.requires_explanation' => ['boolean'], 'form.active' => ['boolean'],
        ])['form'];
        $data['satudata_topic'] = ($data['satudata_topic'] ?? '') !== '' ? $data['satudata_topic'] : null;
        $data['satudata_keywords'] = trim((string) ($data['satudata_keywords'] ?? '')) ?: null;
        abort_unless(
            IndicatorCategory::query()->accessibleBy(auth()->user())->whereKey($data['category_id'])->exists(),
            403
        );
        $calculator->validateDefinition($this->fields, $this->items, $data['form_type'], $data['result_field'], $data['aggregation'], $data['denominator_field'] ?: null);
        $versionBumped = false;
        DB::transaction(function () use ($data, &$versionBumped): void {
            if ($this->editingId) {
                $indicator = Indicator::lockForUpdate()->findOrFail($this->editingId);
                abort_unless(Indicator::query()->accessibleBy(auth()->user())->whereKey($indicator->id)->exists(), 403);
            } else {
                $indicator = new Indicator;
            }
            if ($indicator->exists && $indicator->version !== $this->editingVersion) {
                throw ValidationException::withMessages(['form.name' => 'Formulir diubah admin lain. Muat ulang sebelum menyimpan.']);
            }
            $identifiedFields = $this->identifyParts($this->fields, $this->fieldIdentities);
            $identifiedItems = $this->identifyParts($this->items, $this->itemIdentities);
            $structuralChanged = ! $indicator->exists
                || Indicator::structuralSignature($indicator->getAttributes(), $indicator->fields ?? [], $indicator->items ?? [])
                !== Indicator::structuralSignature($data, $identifiedFields, $identifiedItems);

            $indicator->fill($data + [
                'fields' => $identifiedFields,
                'items' => $identifiedItems,
            ]);
            if (! $indicator->exists) {
                $indicator->version = 1;
            } elseif ($structuralChanged) {
                $indicator->version = $indicator->version + 1;
                $versionBumped = true;
            }
            $indicator->created_by ??= auth()->id();
            $indicator->save();
        });
        $this->dispatch('close-indicator-modal');
        $this->resetForm();
        session()->flash(
            'success',
            $versionBumped
                ? 'Indikator disimpan. Laporan yang sudah dibuat tetap memakai versi sebelumnya.'
                : 'Indikator dan index SatuData disimpan.'
        );
    }

    private function identifyParts(array $parts, array $identities): array
    {
        foreach ($parts as $index => &$part) {
            $part['identity'] = $identities[$index] ?? (string) Str::uuid();
        }

        return $parts;
    }

    public function render(): View
    {
        $user = auth()->user();
        $selectedCategory = $this->categoryId
            ? IndicatorCategory::query()->accessibleBy($user)->find($this->categoryId)
            : null;
        $search = trim($this->search);

        return view('livewire.indicator-table', [
            'records' => Indicator::with('category')
                ->accessibleBy($user)
                ->when($this->categoryId, fn ($query) => $query->where('category_id', $this->categoryId))
                ->when($this->topicFilter !== '', fn ($query) => $query->where('satudata_topic', $this->topicFilter))
                ->when($search !== '', fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%')
                    ->orWhere('satudata_keywords', 'like', '%'.$search.'%')))
                ->orderBy('name', $this->sortDirection === 'desc' ? 'desc' : 'asc')
                ->paginate(in_array($this->perPage, [5, 10, 25]) ? $this->perPage : 10),
            'categories' => IndicatorCategory::with('group')
                ->accessibleBy($user)
                ->when($selectedCategory, fn ($query) => $query->where('group_id', $selectedCategory->group_id))
                ->orderBy('name')
                ->get(),
            'selectedCategory' => $selectedCategory,
        ]);
    }
}
