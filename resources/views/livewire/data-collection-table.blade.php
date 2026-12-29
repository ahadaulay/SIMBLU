<div class="building-manager">
    @if(session()->has('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @error('delete')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <div class="row g-3 mb-4">
        @foreach([
            ['1', 'Pilih Data', 'Tambah data, lalu buka Detail.', 'ti-database', 'primary'],
            ['2', 'Buat Periode Tahun', 'Pilih tahunan, bulanan, triwulanan, atau semesteran.', 'ti-calendar-plus', 'info'],
            ['3', 'Isi & Verifikasi', 'Unit mengisi lalu admin memverifikasi laporan.', 'ti-clipboard-check', 'warning'],
            ['4', 'Unduh Laporan', 'Hasilkan Excel baku atau laporan custom.', 'ti-file-spreadsheet', 'success'],
        ] as [$number, $title, $description, $icon, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body d-flex gap-3">
                        <span class="rounded-circle bg-light-{{ $color }} text-{{ $color }} d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px">
                            <i class="ti {{ $icon }} fs-6"></i>
                        </span>
                        <div>
                            <small class="text-muted">Langkah {{ $number }}</small>
                            <h6 class="mb-1">{{ $title }}</h6>
                            <p class="small text-muted mb-0">{{ $description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <section class="card building-table-card">
        <div class="building-table-heading">
            <div>
                <h5 class="mb-1">Pengumpulan Data</h5>
                <p class="mb-0 text-muted">Setiap data memiliki periode tahun sendiri.</p>
            </div>
            <button class="btn btn-primary" wire:click="openCreateModal">
                <i class="ti ti-plus me-1"></i>
                Tambah Data
            </button>
        </div>
        <div class="building-toolbar">
            <label class="visually-hidden" for="collection-search">Cari data</label>
            <input id="collection-search" type="search" class="form-control" placeholder="Cari data..." wire:model.live.debounce.300ms="search">
            <label for="collection-per-page">Tampilkan</label>
            <select id="collection-per-page" class="form-select w-auto" wire:model.live="perPage">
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
                        <th>Data</th>
                        <th>Periode tahun</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr wire:key="collection-{{ $record->id }}">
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
                            <td>{{ $record->cycles_count }} tahun</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <button class="btn btn-sm btn-primary" wire:click="openDetail({{ $record->id }})">
                                        <i class="ti ti-calendar-event me-1"></i>
                                        Detail
                                    </button>
                                    @can('reporting-superadmin')
                                        <button class="btn btn-sm btn-outline-secondary" type="button" wire:click="openPermissionModal({{ $record->id }})">
                                            <i class="ti ti-user-check me-1"></i>
                                            Izin Admin{{ $record->permitted_users_count ? ' ('.$record->permitted_users_count.')' : '' }}
                                        </button>
                                    @endcan
                                    <button class="btn btn-sm btn-outline-primary" wire:click="openEditModal({{ $record->id }})">
                                        Ubah
                                    </button>
                                    @if($record->cycles_count === 0)
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            wire:click="delete({{ $record->id }})"
                                            wire:confirm="Hapus data {{ $record->name }}?"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center p-4">Belum ada data. Tambah data untuk memulai pengumpulan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $records->links() }}</div>
    </section>

    <div class="modal fade" id="collectionModal" tabindex="-1" aria-labelledby="collectionModalTitle" data-bs-backdrop="static" data-bs-keyboard="false" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="collectionModalTitle">{{ $editingId ? 'Ubah' : 'Tambah' }} Data</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form wire:submit="save">
                    <div class="modal-body">
                        <label class="form-label" for="collection-name">Nama data</label>
                        <input id="collection-name" type="text" class="form-control" placeholder="Contoh: Data Maturity Rating" wire:model="form.name">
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

    <div class="modal fade" id="collectionDetailModal" tabindex="-1" aria-labelledby="collectionDetailTitle" data-bs-backdrop="static" data-bs-keyboard="false" wire:ignore.self>
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="collectionDetailTitle">Periode Tahun</h5>
                        <p class="mb-0 text-muted">{{ $detail?->name }}</p>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if($detail)
                        <livewire:reporting-cycle-table :collection-id="$detail->id" :key="'cycles-'.$detail->id" />
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('reporting-superadmin')
        <div class="modal fade" id="collectionPermissionModal" tabindex="-1" aria-labelledby="collectionPermissionTitle" data-bs-backdrop="static" data-bs-keyboard="false" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1" id="collectionPermissionTitle">Izin Admin · Pengumpulan Data</h5>
                            @if($permissionCollection)
                                <small class="text-muted">{{ $permissionCollection->name }}</small>
                            @endif
                        </div>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <form wire:submit="savePermissions">
                        <div class="modal-body">
                            @if($permissionCollection?->creator && $permissionCollection->creator->role === \App\Models\User::ROLE_ADMIN)
                                <div class="alert alert-info py-2 small">
                                    Pembuat data (<strong>{{ $permissionCollection->creator->name }}</strong>) otomatis memiliki akses penuh pada pengumpulan data ini.
                                </div>
                            @endif
                            <p class="small text-muted mb-2">
                                Pilih akun role <strong>Admin</strong> yang diizinkan mengelola periode tahun, penugasan, impor, verifikasi laporan, dan rekap pada data ini:
                            </p>
                            @forelse($adminUsers as $adminUser)
                                <label class="border rounded p-2 mb-2 d-flex align-items-center gap-2" for="perm-col-admin-{{ $adminUser->id }}">
                                    <input
                                        id="perm-col-admin-{{ $adminUser->id }}"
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
            $wire.on('open-collection-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('collectionModal')).show());
            $wire.on('close-collection-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('collectionModal')).hide());
            $wire.on('open-collection-detail-modal', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('collectionDetailModal')).show());
            $wire.on('open-collection-permission-modal', () => {
                const modal = document.getElementById('collectionPermissionModal');
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
            });
            $wire.on('close-collection-permission-modal', () => {
                const modal = document.getElementById('collectionPermissionModal');
                if (modal) bootstrap.Modal.getOrCreateInstance(modal).hide();
            });
        </script>
    @endscript
</div>
