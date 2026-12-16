<div class="card p-3">
    @php
        $statusLabels = config('reporting.statuses');
        $statusColors = [
            'PENDING' => 'primary',
            'DRAFT' => 'info',
            'SUBMITTED' => 'warning',
            'REVISION' => 'danger',
            'VERIFIED' => 'success',
        ];
        $unitName = auth()->user()->unit?->name ?? '—';
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <label for="report-period">Periode</label>
            <input
                class="form-control select-search-input mb-2"
                type="search"
                placeholder="Cari periode..."
                aria-label="Cari pilihan periode laporan"
                data-select-search="report-period"
                autocomplete="off"
            >
            <select id="report-period" class="form-select" wire:model.live="periodId">
                <option value="">Semua periode</option>
                @foreach($periods as $period)
                    <option value="{{ $period->id }}">{{ $period->label }} — {{ ['DRAFT'=>'Draf','OPEN'=>'Dibuka','CLOSED'=>'Ditutup','LOCKED'=>'Dikunci'][$period->status] }}</option>
                @endforeach
            </select>
            @error('periodId')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-4">
            <label for="report-status">Status</label>
            <select id="report-status" class="form-select" wire:model.live="status">
                <option value="">Semua status</option>
                <option value="PENDING">Belum dibuka</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="report-search">Cari unit</label>
            <input id="report-search" class="form-control" wire:model.live.debounce.300ms="search">
        </div>
    </div>

    <div class="mb-4">
        <h5 class="mb-1">Laporan yang perlu diisi (Tugas baru &amp; Draf)</h5>
        <p class="text-muted small mb-3">Periode terbuka yang belum dibuka dan laporan berstatus draf.</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th>Kelengkapan indikator wajib</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php($hasTopRows = false)
                    @if($draftRecords->currentPage() === 1)
                        @foreach($pendingPeriods as $pendingPeriod)
                            @php($hasTopRows = true)
                            <tr wire:key="pending-{{ $pendingPeriod->id }}">
                                <td>{{ $unitName }}</td>
                                <td>
                                    {{ $pendingPeriod->label }}
                                    <small class="text-muted d-block">Batas: {{ $pendingPeriod->deadline?->format('d/m/Y') ?? '—' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-light-{{ $statusColors['PENDING'] }} text-{{ $statusColors['PENDING'] }}">Belum dibuka</span>
                                </td>
                                <td>0%</td>
                                <td>
                                    <button class="btn btn-sm btn-primary" wire:click="start({{ $pendingPeriod->id }})" wire:loading.attr="disabled">Isi laporan</button>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                    @foreach($draftRecords as $record)
                        @php($hasTopRows = true)
                        @php($draftColor = $statusColors[$record->status] ?? 'secondary')
                        <tr wire:key="draft-report-{{ $record->id }}">
                            <td>{{ $record->unit->name }}</td>
                            <td>
                                {{ $record->period->label }}
                                <small class="text-muted d-block">Batas: {{ $record->period->deadline?->format('d/m/Y') ?? '—' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light-{{ $draftColor }} text-{{ $draftColor }}">{{ $statusLabels[$record->status] ?? $record->status }}</span>
                            </td>
                            <td>{{ $workflow->completion($record) }}%</td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.show', $record) }}">Buka laporan</a>
                            </td>
                        </tr>
                    @endforeach
                    @if(!$hasTopRows)
                        <tr>
                            <td colspan="5" class="text-muted text-center py-3">Belum ada tugas baru atau laporan draf.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        {{ $draftRecords->links() }}
    </div>

    <hr class="my-4">

    <div>
        <h5 class="mb-1">Laporan lainnya</h5>
        <p class="text-muted small mb-3">Laporan dengan status diajukan, perlu revisi, atau terverifikasi.</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th>Kelengkapan indikator wajib</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        @php($statusColor = $statusColors[$record->status] ?? 'secondary')
                        <tr wire:key="report-{{ $record->id }}">
                            <td>{{ $record->unit->name }}</td>
                            <td>
                                {{ $record->period->label }}
                                <small class="text-muted d-block">Batas: {{ $record->period->deadline?->format('d/m/Y') ?? '—' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light-{{ $statusColor }} text-{{ $statusColor }}">{{ $statusLabels[$record->status] ?? $record->status }}</span>
                            </td>
                            <td>{{ $workflow->completion($record) }}%</td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.show', $record) }}">Buka laporan</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-muted text-center py-3">Belum ada laporan sesuai pilihan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </div>
</div>
