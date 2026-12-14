<div class="building-manager">
    @if(session()->has('cycle-success'))
        <div class="alert alert-success" role="status">
            {{ session('cycle-success') }}
        </div>
    @endif

    @if($detailCycle)
        <section>
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h6 class="mb-1">Alur Pelaporan {{ $detailCycle->year }}</h6>
                    <p class="mb-0 text-muted">
                        {{ $detailCycle->frequency_label }} · atur status, penugasan, lalu pantau laporan.
                    </p>
                </div>
                <button class="btn btn-light" type="button" wire:click="closeDetail">
                    <i class="ti ti-arrow-left me-1"></i>
                    Kembali
                </button>
            </div>

            <form wire:submit="saveStatuses">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Periode pengisian</th>
                                <th>Batas pengisian</th>
                                <th>Status</th>
                                <th>Langkah berikutnya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($detailCycle->periods as $period)
                                <tr wire:key="cycle-period-{{ $period->id }}">
                                    <td><strong>{{ $period->label }}</strong></td>
                                    <td>{{ $period->deadline->format('d/m/Y') }}</td>
                                    <td style="min-width: 170px">
                                        <label class="visually-hidden" for="segment-status-{{ $period->id }}">Status {{ $period->label }}</label>
                                        <select id="segment-status-{{ $period->id }}" class="form-select" wire:model="segmentStatuses.{{ $period->id }}">
                                            <option value="DRAFT">Draf</option>
                                            <option value="OPEN">Dibuka</option>
                                            <option value="CLOSED">Ditutup</option>
                                            <option value="LOCKED">Dikunci</option>
                                        </select>
                                        @error('segmentStatuses.'.$period->id)
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a
                                                class="btn btn-sm btn-outline-primary"
                                                href="{{ route('assignments.index', ['period' => $period->id]) }}"
                                            >
                                                Atur Unit & Indikator
                                            </a>
                                            <a
                                                class="btn btn-sm btn-outline-secondary"
                                                href="{{ route('periods.show', $period) }}"
                                            >
                                                Lihat Isian
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end">
                    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">
                        Simpan Status
                    </button>
                </div>
            </form>
        </section>
    @else
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="mb-0 text-muted">
                Buat tahun sekali, lalu sistem menyiapkan seluruh jadwal pengisian.
            </p>

            @unless($showCreateForm)
                <button class="btn btn-primary" type="button" wire:click="openCreateForm">
                    <i class="ti ti-calendar-plus me-1"></i>
                    Buat Periode Tahun
                </button>
            @endunless
        </div>

        @if($showCreateForm)
            <form class="card border p-3 mb-3" wire:submit="save">
                <h6 class="mb-3">Buat Periode Tahun</h6>

                <div class="alert alert-info">
                    Jadwal dan batas pengisian dibuat otomatis sampai akhir setiap bulan, triwulan, semester, atau tahun.
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="cycle-year-{{ $collectionId }}">Tahun pelaporan</label>
                        <input id="cycle-year-{{ $collectionId }}" class="form-control" type="number" wire:model="form.year">
                        @error('form.year')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="cycle-frequency-{{ $collectionId }}">Pola pengisian</label>
                        <select id="cycle-frequency-{{ $collectionId }}" class="form-select" wire:model="form.frequency">
                            <option value="YEARLY">Setiap tahun (1 kali)</option>
                            <option value="MONTHLY">Setiap bulan (12 kali)</option>
                            <option value="QUARTERLY">Setiap triwulan (4 kali)</option>
                            <option value="SEMESTERLY">Setiap semester (2 kali)</option>
                        </select>
                        @error('form.frequency')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button class="btn btn-light" type="button" wire:click="closeCreateForm">Batal</button>
                    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">
                        Buat Periode
                    </button>
                </div>
            </form>
        @endif

        <div class="building-toolbar px-0">
            <label class="visually-hidden" for="cycle-search-{{ $collectionId }}">Cari tahun</label>
            <input
                id="cycle-search-{{ $collectionId }}"
                class="form-control"
                type="search"
                placeholder="Cari tahun..."
                wire:model.live.debounce.300ms="search"
            >

            <label for="cycle-per-page-{{ $collectionId }}">Tampilkan</label>
            <select id="cycle-per-page-{{ $collectionId }}" class="form-select w-auto" wire:model.live="perPage">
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
                        <th>Tahun</th>
                        <th>Pola pengisian</th>
                        <th>Jadwal</th>
                        <th>Status aktif</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cycles as $cycle)
                        <tr wire:key="cycle-{{ $cycle->id }}">
                            <td>{{ $cycles->firstItem() + $loop->index }}</td>
                            <td><strong>{{ $cycle->year }}</strong></td>
                            <td>{{ $cycle->frequency_label }}</td>
                            <td>{{ $cycle->periods_count }} periode pengisian</td>
                            <td>{{ $cycle->open_periods_count }} sedang dibuka</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        class="btn btn-sm btn-primary"
                                        type="button"
                                        wire:click="openDetail({{ $cycle->id }})"
                                    >
                                        <i class="ti ti-settings me-1"></i>
                                        Kelola Alur
                                    </button>

                                    @php
                                        $reportQuery = http_build_query([
                                            'periods' => $cycle->periods->pluck('id')->all(),
                                            'units' => [],
                                            'indicators' => [],
                                            'metrics' => [],
                                            'grouping' => 'PERIOD',
                                            'format' => 'reference',
                                        ]);
                                    @endphp

                                    <a
                                        class="btn btn-sm btn-outline-success"
                                        href="{{ route('recaps.export') }}?{{ $reportQuery }}"
                                    >
                                        <i class="ti ti-file-spreadsheet me-1"></i>
                                        Laporan Baku
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-4 text-center">
                                Belum ada periode tahun. Buat periode untuk memulai pelaporan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3">{{ $cycles->links() }}</div>
    @endif
</div>
