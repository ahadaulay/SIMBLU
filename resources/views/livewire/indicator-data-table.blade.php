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
                            <td>
                                <strong>{{ $record->name }}</strong>
                                @can('reporting-superadmin')
                                    @if($record->creator)
                                        <small class="d-block text-muted">Pembuat: {{ $record->creator->name }}</small>
                                    @endif
                                @else
                                    <small class="d-block text-muted">
                                        {{ (int) $record->created_by === (int) auth()->id() ? 'Dibuat oleh Anda' : 'Diberi izin oleh Superadmin' }}
                                    </small>
                                @endcan
                            </td>
                            <td>{{ $record->categories_count }} kategori</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-primary" href="{{ route('categories.show', $record) }}">
                                        <i class="ti ti-category-2 me-1"></i>
                                        Detail
                                    </a>
                                    @can('reporting-superadmin')
                                        <button class="btn btn-sm btn-outline-secondary" type="button" wire:click="openPermissionModal({{ $record->id }})">
                                            <i class="ti ti-user-check me-1"></i>
                                            Izin Admin{{ $record->permitted_users_count ? ' ('.$record->permitted_users_count.')' : '' }}
                                        </button>
                                    @endcan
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

    @can('reporting-superadmin')
        <div class="modal fade" id="indicatorDataPermissionModal" tabindex="-1" aria-labelledby="indicatorDataPermissionTitle" data-bs-backdrop="static" data-bs-keyboard="false" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1" id="indicatorDataPermissionTitle">Izin Admin · Indikator Data</h5>
                            @if($permissionGroup)
                                <small class="text-muted">{{ $permissionGroup->name }}</small>
                            @endif
                        </div>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <form wire:submit="savePermissions">
                        <div class="modal-body">
                            @if($permissionGroup?->creator && $permissionGroup->creator->role === \App\Models\User::ROLE_ADMIN)
                                <div class="alert alert-info py-2 small">
                                    Pembuat data (<strong>{{ $permissionGroup->creator->name }}</strong>) otomatis memiliki akses penuh pada indikator data ini.
                                </div>
                            @endif
                            <p class="small text-muted mb-2">
                                Pilih akun role <strong>Admin</strong> yang diizinkan mengelola kategori, indikator, pemetaan rekap, dan pilihan impor pada grup ini:
                            </p>
                            @forelse($adminUsers as $adminUser)
                                <label class="border rounded p-2 mb-2 d-flex align-items-center gap-2" for="perm-ind-admin-{{ $adminUser->id }}">
                                    <input
                                        id="perm-ind-admin-{{ $adminUser->id }}"
                                        class="form-check-input mt-0"
                                        type="checkbox"
                                        value="{{ $adminUser->id }}"
                                        wire:model="permittedAdminIds"
                                    >
                                    <span>
                                        <strong class="d-block">{{ $adminUser->name }}{{ !$adminUser->active ? ' (Nonaktif)' : '' }}</strong>
                                        <small class="text-muted">{{ $adminUser->email }}</small>
                                    </span>
                                </label>
                            @empty
                                <p class="text-muted small mb-0">Belum ada akun dengan role Admin. Buat akun Admin di menu Kelola User terlebih dahulu.</p>
                            @endforelse
                            @error('permittedAdminIds')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                            @error('permittedAdminIds.*')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Simpan Izin</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    @script
        <script>
            $wire.on('open-indicator-data-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('indicatorDataModal')).show());
            $wire.on('close-indicator-data-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('indicatorDataModal')).hide());
            $wire.on('open-indicator-data-permission-modal', () => {
                const modal = document.getElementById('indicatorDataPermissionModal');
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
            });
            $wire.on('close-indicator-data-permission-modal', () => {
                const modal = document.getElementById('indicatorDataPermissionModal');
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).hide();
            });
        </script>
    @endscript
</div>
