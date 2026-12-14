<div class="building-manager">
    @php
        $fillPercentage = $totalIndicators > 0
            ? (int) round(100 * $filledIndicators / $totalIndicators)
            : 0;
        $reportStatusLabels = config('reporting.statuses');
        $reportStatusColors = [
            'DRAFT' => 'info',
            'SUBMITTED' => 'warning',
            'REVISION' => 'danger',
            'VERIFIED' => 'success',
        ];
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-light-primary text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px">
                        <i class="ti ti-clipboard-text fs-6"></i>
                    </span>
                    <div>
                        <small class="text-muted d-block">Jumlah Indikator</small>
                        <h3 class="mb-0">{{ number_format($totalIndicators) }}</h3>
                        <small class="text-muted">Ditugaskan ke {{ number_format($totalUnits) }} unit</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-light-success text-success d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px">
                        <i class="ti ti-circle-check fs-6"></i>
                    </span>
                    <div>
                        <small class="text-muted d-block">Indikator Sudah Diisi</small>
                        <h3 class="mb-0">{{ number_format($filledIndicators) }}</h3>
                        <small class="text-muted">{{ $fillPercentage }}% dari {{ number_format($totalIndicators) }} indikator</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-light-info text-info d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px">
                        <i class="ti ti-building fs-6"></i>
                    </span>
                    <div>
                        <small class="text-muted d-block">Unit Sudah Selesai</small>
                        <h3 class="mb-0">{{ number_format($completedUnits) }}</h3>
                        <small class="text-muted">dari {{ number_format($totalUnits) }} unit ditugaskan</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="card building-table-card mb-4">
        <div class="building-table-heading">
            <div>
                <h5 class="mb-1">Checklist Indikator per Unit</h5>
                <p class="mb-0 text-muted">Pantau setiap indikator yang ditugaskan per unit, lalu klik Lihat untuk membuka detail isiannya.</p>
            </div>
        </div>

        <div class="p-3 border-bottom">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="checklist-search">Cari unit atau indikator</label>
                    <input
                        id="checklist-search"
                        type="search"
                        class="form-control"
                        placeholder="Cari nama unit, kode, atau nama indikator..."
                        wire:model.live.debounce.300ms="search"
                    >
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="checklist-unit">Filter unit</label>
                    <select id="checklist-unit" class="form-select" wire:model.live="unitId">
                        <option value="">Semua unit</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit['unit_id'] }}">{{ $unit['unit_name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="checklist-status">Status isian</label>
                    <select id="checklist-status" class="form-select" wire:model.live="fillStatus">
                        <option value="">Semua status</option>
                        <option value="FILLED">Sudah diisi</option>
                        <option value="UNFILLED">Belum diisi</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="p-3">
            @forelse($unitGroups as $group)
                @php
                    $report = $group['report'];
                    $statusText = $report ? ($reportStatusLabels[$report->status] ?? $report->status) : 'Belum Melapor';
                    $statusTone = $report ? ($reportStatusColors[$report->status] ?? 'secondary') : 'secondary';
                @endphp

                <div class="card border mb-3" wire:key="checklist-unit-{{ $group['unit_id'] }}">
                    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <strong>{{ $group['unit_name'] }}</strong>
                            <span class="badge bg-light-{{ $statusTone }} text-{{ $statusTone }}">{{ $statusText }}</span>
                            @if($group['completed'])
                                <span class="badge bg-success">Selesai</span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span class="small text-muted">
                                <strong>{{ $group['filled'] }} / {{ $group['total'] }}</strong> indikator terisi
                            </span>
                            @if($report)
                                <a
                                    class="btn btn-sm btn-outline-primary"
                                    href="{{ route('reports.show', ['report' => $report, 'back' => 'period']) }}"
                                >
                                    Buka Laporan
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 56px">Cek</th>
                                    <th>Indikator</th>
                                    <th>Penanggung jawab</th>
                                    <th>Kewajiban</th>
                                    <th>Status isian</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $item)
                                    <tr wire:key="checklist-item-{{ $item['assignment_id'] }}">
                                        <td>
                                            @if($item['filled'])
                                                <span class="text-success fs-5" title="Sudah diisi" aria-label="Sudah diisi">
                                                    <i class="ti ti-circle-check"></i>
                                                </span>
                                            @else
                                                <span class="text-muted fs-5" title="Belum diisi" aria-label="Belum diisi">
                                                    <i class="ti ti-circle"></i>
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $item['indicator_name'] }}</div>
                                            <small class="text-muted">
                                                {{ $item['indicator_code'] }}
                                                @if($item['category_name'])
                                                    · {{ $item['category_name'] }}
                                                @endif
                                            </small>
                                        </td>
                                        <td>{{ $item['responsible_name'] ?: '-' }}</td>
                                        <td>
                                            <span class="badge {{ $item['required'] ? 'bg-light-primary text-primary' : 'bg-light text-muted' }}">
                                                {{ $item['required'] ? 'Wajib' : 'Opsional' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($item['filled'])
                                                <span class="badge bg-light-success text-success">Sudah diisi</span>
                                                @if($item['no_activity'])
                                                    <small class="d-block text-muted">Tidak ada kegiatan</small>
                                                @endif
                                            @else
                                                <span class="badge bg-light-danger text-danger">Belum diisi</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($item['report'] && $item['entry'])
                                                <a
                                                    class="btn btn-sm {{ $item['filled'] ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                    href="{{ route('reports.show', ['report' => $item['report'], 'back' => 'period']) }}#entry-{{ $item['entry']->id }}"
                                                >
                                                    Lihat
                                                </a>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                                                    Belum ada laporan
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted p-4">
                    @if($totalIndicators === 0)
                        Belum ada indikator yang ditugaskan pada periode ini. Klik <strong>Atur Unit & Indikator</strong> untuk menambahkan penugasan.
                    @else
                        Tidak ada indikator yang sesuai dengan filter saat ini.
                    @endif
                </div>
            @endforelse
        </div>
    </section>
</div>
