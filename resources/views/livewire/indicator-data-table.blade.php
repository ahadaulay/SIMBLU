<div class="building-manager">
    @if(session()->has('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @error('delete')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card building-table-card">
        <div class="building-table-heading">
            <div>
                <h5 class="mb-1">Indikator Data</h5>
                <p class="mb-0 text-muted">Setiap indikator data memiliki kategori indikator sendiri.</p>
            </div>
            <button class="btn btn-primary" wire:click="openCreateModal">
                <i class="ti ti-plus me-1"></i>
                Tambah Indikator Data
            </button>
        </div>
        <div class="building-toolbar">
            <label class="visually-hidden" for="indicator-data-search">Cari indikator data</label>
            <input id="indicator-data-search" type="search" class="form-control" placeholder="Cari indikator data..." wire:model.live.debounce.300ms="search">
            <label for="indicator-data-per-page">Tampilkan</label>
            <select id="indicator-data-per-page" class="form-select w-auto" wire:model.live="perPage">
                <option>5</option>
                <option>10</option>
                <option>25</option>
            </select>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Indikator data</th>
                        <th>Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr wire:key="indicator-data-{{ $record->id }}">
                            <td>{{ $records->firstItem() + $loop->index }}</td>
                            <td><strong>{{ $record->name }}</strong></td>
                            <td>{{ $record->categories_count }} kategori</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-primary" href="{{ route('categories.show', $record) }}">
                                        <i class="ti ti-category-2 me-1"></i>
                                        Detail
                                    </a>
                                    <button class="btn btn-sm btn-outline-primary" wire:click="openEditModal({{ $record->id }})">
                                        Ubah
                                    </button>
                                    @if($record->categories_count === 0)
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            wire:click="delete({{ $record->id }})"
                                            wire:confirm="Hapus {{ $record->name }}?"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center p-4">Belum ada indikator data. Tambah indikator data untuk memulai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $records->links() }}</div>
    </section>

    <div class="modal fade" id="indicatorDataModal" tabindex="-1" aria-labelledby="indicatorDataModalTitle" data-bs-backdrop="static" data-bs-keyboard="false" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="indicatorDataModalTitle">{{ $editingId ? 'Ubah' : 'Tambah' }} Indikator Data</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form wire:submit="save">
                    <div class="modal-body">
                        <label class="form-label" for="indicator-data-name">Nama indikator data</label>
                        <input id="indicator-data-name" type="text" class="form-control" placeholder="Contoh: Indikator Data Kinerja Layanan Unit" wire:model="form.name">
                        @error('form.name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @script
        <script>
            $wire.on('open-indicator-data-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('indicatorDataModal')).show());
            $wire.on('close-indicator-data-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('indicatorDataModal')).hide());
        </script>
    @endscript
</div>
