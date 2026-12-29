<div class="building-manager">
    <style>
        .building-manager .checklist-row-expanded > td {
            border-bottom-width: 0;
            padding-bottom: .35rem;
        }
    </style>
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
        $visibilityLabels = config('reporting.visibilities');
        $visibilityColors = [
            'PRIVATE' => 'secondary',
            'LINK' => 'info',
            'PUBLIC' => 'success',
        ];
        $visibilityOptions = [
            'PRIVATE' => 'Hanya dapat diakses oleh pengguna internal yang login.',
            'LINK' => 'Dapat dibuka tanpa login oleh siapa saja yang memiliki tautan.',
            'PUBLIC' => 'Dapat dibuka lewat tautan dan siap dicari di halaman SatuData publik.',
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
                <p class="mb-0 text-muted">Pantau indikator per unit beserta rincian isiannya, atau cari langsung nilai, uraian, penanggung jawab, penjelasan, dan lampiran yang sudah diisi.</p>
            </div>
        </div>

        <div class="p-3 border-bottom">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="checklist-search">Cari unit, indikator, atau detail isian</label>
                    <input
                        id="checklist-search"
                        type="search"
                        class="form-control"
                        placeholder="Cari unit, indikator, PJ, uraian, nilai, detail, penjelasan, atau lampiran..."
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
                                    <th>Jenis data</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $item)
                                    <tr wire:key="checklist-item-{{ $item['assignment_id'] }}" @class(['checklist-row-expanded' => $item['has_detail']])>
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
                                        <td>
                                            @if($item['report'] && $item['entry'])
                                                @php
                                                    $visibilityColor = $visibilityColors[$item['visibility']] ?? 'secondary';
                                                @endphp
                                                <span class="badge bg-light-{{ $visibilityColor }} text-{{ $visibilityColor }}">
                                                    {{ $visibilityLabels[$item['visibility']] ?? $item['visibility'] }}
                                                </span>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($item['report'] && $item['entry'])
                                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm {{ $item['filled'] ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                        wire:click="viewEntry({{ $item['entry']->id }})"
                                                    >
                                                        Lihat
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-primary"
                                                        wire:click="openShareModal({{ $item['entry']->id }})"
                                                    >
                                                        <i class="ti ti-share me-1"></i>Share
                                                    </button>
                                                </div>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                                                    Belum ada laporan
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($item['has_detail'])
                                        @php
                                            $itemDefinition = $item['definition'];
                                            $itemDetailField = $item['detail_field'];
                                            $itemFormType = $itemDefinition['form_type'] ?? 'SINGLE';
                                            $showInlineDetailCol = $itemDetailField && collect($item['display_rows'])->contains(fn (array $entryRow): bool => !empty($entryRow['details']));
                                        @endphp
                                        <tr wire:key="checklist-detail-{{ $item['assignment_id'] }}">
                                            <td colspan="7" class="pt-0 pb-3 px-3">
                                                <div class="border rounded-2 bg-light p-3 ms-md-4">
                                                    @if($item['no_activity'])
                                                        <div class="small text-muted">
                                                            <i class="ti ti-info-circle me-1"></i>Tidak ada kegiatan pada indikator ini.
                                                        </div>
                                                    @endif

                                                    @if($item['display_rows'] !== [])
                                                        @if($item['is_row_filtered'])
                                                            <div class="small text-muted mb-2">
                                                                Menampilkan <strong>{{ count($item['display_rows']) }}</strong> dari <strong>{{ count($item['filled_rows']) }}</strong> baris isian yang cocok dengan pencarian. Klik <strong>Lihat</strong> untuk melihat seluruh baris.
                                                            </div>
                                                        @endif

                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-bordered align-middle bg-white mb-0">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        @if($itemFormType === 'DYNAMIC')
                                                                            <th style="width: 48px">No.</th>
                                                                        @elseif($itemFormType === 'FIXED')
                                                                            <th>Butir / uraian</th>
                                                                        @endif
                                                                        @foreach($itemDefinition['fields'] ?? [] as $field)
                                                                            <th>
                                                                                {{ $field['label'] }}
                                                                                @if(!empty($field['unit']))
                                                                                    <span class="text-muted fw-normal">({{ $field['unit'] }})</span>
                                                                                @endif
                                                                            </th>
                                                                        @endforeach
                                                                        @if($showInlineDetailCol)
                                                                            <th>Rincian detail</th>
                                                                        @endif
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($item['display_rows'] as $rowIndex => $row)
                                                                        <tr>
                                                                            @if($itemFormType === 'DYNAMIC')
                                                                                <td class="text-center text-muted">{{ $row['_number'] ?? ($rowIndex + 1) }}</td>
                                                                            @elseif($itemFormType === 'FIXED')
                                                                                <td>{{ $row['label'] ?? '-' }}</td>
                                                                            @endif
                                                                            @foreach($itemDefinition['fields'] ?? [] as $field)
                                                                                @php
                                                                                    $rawValue = $calculator->fieldValue($field, $row['values'] ?? []);
                                                                                    if (($field['type'] ?? '') === 'CALCULATED' && is_numeric($rawValue)) {
                                                                                        $rawValue = round((float) $rawValue, (int) ($field['decimals'] ?? 2));
                                                                                    }
                                                                                @endphp
                                                                                <td>
                                                                                    @if($field['type'] === 'BOOLEAN')
                                                                                        @if($rawValue === '1' || $rawValue === 1 || $rawValue === true)
                                                                                            Ya
                                                                                        @elseif($rawValue === '0' || $rawValue === 0 || $rawValue === false)
                                                                                            Tidak
                                                                                        @else
                                                                                            <span class="text-muted">—</span>
                                                                                        @endif
                                                                                    @elseif($field['type'] === 'FILE')
                                                                                        @php
                                                                                            $fieldFile = $item['attachments']
                                                                                                ->where('row_key', $row['key'] ?? null)
                                                                                                ->where('field_code', $field['code'])
                                                                                                ->sortByDesc('id')
                                                                                                ->first();
                                                                                        @endphp
                                                                                        @if($fieldFile && filled(($row['values'] ?? [])[$field['code']] ?? null))
                                                                                            <a class="text-break" href="{{ route('reports.attachment', $fieldFile) }}">
                                                                                                <i class="ti ti-file"></i> {{ $fieldFile->name }}
                                                                                            </a>
                                                                                        @elseif(filled($rawValue))
                                                                                            {{ $rawValue }}
                                                                                        @else
                                                                                            <span class="text-muted">—</span>
                                                                                        @endif
                                                                                    @elseif(filled($rawValue))
                                                                                        {{ $rawValue }}
                                                                                    @else
                                                                                        <span class="text-muted">—</span>
                                                                                    @endif
                                                                                </td>
                                                                            @endforeach
                                                                            @if($showInlineDetailCol)
                                                                                <td>
                                                                                    @if(!empty($row['details']))
                                                                                        <ul class="list-unstyled mb-0 small">
                                                                                            @foreach($row['details'] as $detail)
                                                                                                <li>
                                                                                                    {{ $detail['name'] ?? '-' }}:
                                                                                                    <strong>{{ is_numeric($detail['amount'] ?? null) ? number_format((float) $detail['amount'], (int) $itemDetailField['decimals'], ',', '.') : '-' }}</strong>
                                                                                                </li>
                                                                                            @endforeach
                                                                                        </ul>
                                                                                    @else
                                                                                        <span class="text-muted">—</span>
                                                                                    @endif
                                                                                </td>
                                                                            @endif
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    @endif

                                                    @if(filled($item['explanation']) || $item['entry_attachments']->isNotEmpty())
                                                        <div class="d-flex flex-column gap-1 {{ ($item['no_activity'] || $item['display_rows'] !== []) ? 'mt-2' : '' }} small">
                                                            @if(filled($item['explanation']))
                                                                <div>
                                                                    <span class="text-muted fw-semibold">Penjelasan:</span>
                                                                    <span style="white-space: pre-line">{{ $item['explanation'] }}</span>
                                                                </div>
                                                            @endif
                                                            @if($item['entry_attachments']->isNotEmpty())
                                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                                    <span class="text-muted fw-semibold">Lampiran:</span>
                                                                    @foreach($item['entry_attachments'] as $attachment)
                                                                        <a class="text-break" href="{{ route('reports.attachment', $attachment) }}">
                                                                            <i class="ti ti-paperclip me-1"></i>{{ $attachment->name }}
                                                                        </a>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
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

    <div class="modal fade" id="checklistEntryModal" tabindex="-1" aria-labelledby="checklistEntryModalTitle" wire:ignore.self>
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1" id="checklistEntryModalTitle">
                            {{ $selectedEntry['indicator_name'] ?? 'Detail Isian Indikator' }}
                        </h5>
                        @if($selectedEntry)
                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                                <span>{{ $selectedEntry['unit_name'] }}</span>
                                <span>·</span>
                                <span>{{ $selectedEntry['indicator_code'] }}</span>
                                @if($selectedEntry['category_name'])
                                    <span>· {{ $selectedEntry['category_name'] }}</span>
                                @endif
                                <span class="badge {{ $selectedEntry['required'] ? 'bg-light-primary text-primary' : 'bg-light text-muted' }}">
                                    {{ $selectedEntry['required'] ? 'Wajib' : 'Opsional' }}
                                </span>
                                <span class="badge {{ $selectedEntry['filled'] ? 'bg-light-success text-success' : 'bg-light-danger text-danger' }}">
                                    {{ $selectedEntry['filled'] ? 'Sudah diisi' : 'Belum diisi' }}
                                </span>
                            </div>
                        @endif
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    @if($selectedEntry)
                        @php
                            $definition = $selectedEntry['definition'];
                            $calculator = app(\App\Services\IndicatorCalculator::class);
                            $detailField = $selectedEntry['detail_field'];
                            $entryAttachments = $selectedEntry['attachments']->whereNull('field_code');
                        @endphp

                        @if(!empty($definition['description']))
                            <p class="text-muted">{{ $definition['description'] }}</p>
                        @endif

                        <p class="small text-muted mb-3">
                            Penanggung jawab: <strong>{{ $selectedEntry['responsible_name'] ?: '-' }}</strong>
                        </p>

                        @if($selectedEntry['no_activity'])
                            <div class="alert alert-info py-2">
                                Tidak ada kegiatan pada indikator ini.
                            </div>
                        @endif

                        <div class="table-responsive mb-3">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        @if($definition['form_type'] === 'DYNAMIC')
                                            <th style="width: 56px">No.</th>
                                        @else
                                            <th>Butir / uraian</th>
                                        @endif
                                        @foreach($definition['fields'] as $field)
                                            <th>
                                                {{ $field['label'] }}
                                                @if(!empty($field['unit']))
                                                    <small class="d-block text-muted fw-normal">{{ $field['unit'] }}</small>
                                                @endif
                                            </th>
                                        @endforeach
                                        @if($detailField)
                                            <th>Detail</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($selectedEntry['rows'] as $rowIndex => $row)
                                        <tr>
                                            @if($definition['form_type'] === 'DYNAMIC')
                                                <td class="text-center text-muted">{{ $rowIndex + 1 }}</td>
                                            @else
                                                <td>{{ $row['label'] ?? '-' }}</td>
                                            @endif
                                            @foreach($definition['fields'] as $field)
                                                @php
                                                    $rawValue = $calculator->fieldValue($field, $row['values'] ?? []);
                                                @endphp
                                                <td>
                                                    @if($field['type'] === 'BOOLEAN')
                                                        @if($rawValue === '1' || $rawValue === 1 || $rawValue === true)
                                                            Ya
                                                        @elseif($rawValue === '0' || $rawValue === 0 || $rawValue === false)
                                                            Tidak
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    @elseif($field['type'] === 'FILE')
                                                        @php
                                                            $fieldFile = $selectedEntry['attachments']
                                                                ->where('row_key', $row['key'] ?? null)
                                                                ->where('field_code', $field['code'])
                                                                ->sortByDesc('id')
                                                                ->first();
                                                        @endphp
                                                        @if($fieldFile && filled(($row['values'] ?? [])[$field['code']] ?? null))
                                                            <a class="text-break" href="{{ route('reports.attachment', $fieldFile) }}">
                                                                <i class="ti ti-file"></i> {{ $fieldFile->name }}
                                                            </a>
                                                        @elseif(filled($rawValue))
                                                            {{ $rawValue }}
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    @elseif(filled($rawValue))
                                                        {{ $rawValue }}
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            @if($detailField)
                                                <td>
                                                    @if(!empty($row['details']))
                                                        <ul class="list-unstyled mb-0 small">
                                                            @foreach($row['details'] as $detail)
                                                                <li>
                                                                    {{ $detail['name'] ?? '-' }}:
                                                                    <strong>{{ is_numeric($detail['amount'] ?? null) ? number_format((float) $detail['amount'], (int) $detailField['decimals'], ',', '.') : '-' }}</strong>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ 1 + count($definition['fields']) + ($detailField ? 1 : 0) }}" class="text-center text-muted">
                                                Belum ada baris isian.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mb-3">
                            <div class="fw-semibold small text-muted mb-1">Penjelasan / alasan kondisi</div>
                            <div class="border rounded p-2 bg-light" style="white-space: pre-line">{{ filled($selectedEntry['explanation']) ? $selectedEntry['explanation'] : '-' }}</div>
                        </div>

                        <div class="mb-3">
                            <div class="fw-semibold small text-muted mb-1">Lampiran</div>
                            @forelse($entryAttachments as $attachment)
                                <div class="mb-1">
                                    <a class="text-break" href="{{ route('reports.attachment', $attachment) }}">
                                        <i class="ti ti-paperclip me-1"></i>{{ $attachment->name }}
                                    </a>
                                </div>
                            @empty
                                <span class="text-muted small">Tidak ada lampiran.</span>
                            @endforelse
                        </div>

                        @if($selectedEntry['notes']->isNotEmpty())
                            <div>
                                <div class="fw-semibold small text-muted mb-1">Catatan verifikasi</div>
                                @foreach($selectedEntry['notes'] as $note)
                                    <div class="border rounded p-2 mb-2">
                                        <div style="white-space: pre-line">{{ $note->note }}</div>
                                        <small class="text-muted">
                                            {{ $note->user->name }} · {{ $note->resolved_at ? 'Diselesaikan' : 'Terbuka' }}
                                        </small>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="checklistShareModal" tabindex="-1" aria-labelledby="checklistShareModalTitle" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1" id="checklistShareModalTitle">
                            Bagikan Isian Indikator
                        </h5>
                        @if($shareEntry)
                            <div class="small text-muted">
                                {{ $shareEntry['indicator_name'] }} · {{ $shareEntry['unit_name'] }}
                            </div>
                        @endif
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <form wire:submit="saveShare">
                    <div class="modal-body">
                        @if($shareFeedback)
                            <div class="alert alert-success py-2" role="status">{{ $shareFeedback }}</div>
                        @endif

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6 mb-2">Jenis data</legend>
                            <div class="d-flex flex-column gap-2">
                                @foreach($visibilityOptions as $value => $description)
                                    <label class="border rounded p-2 d-flex align-items-start gap-2" for="share-visibility-{{ strtolower($value) }}">
                                        <input
                                            id="share-visibility-{{ strtolower($value) }}"
                                            class="form-check-input mt-1 flex-shrink-0"
                                            type="radio"
                                            name="shareVisibility"
                                            value="{{ $value }}"
                                            wire:model="shareVisibility"
                                        >
                                        <span>
                                            <strong class="d-block">{{ $visibilityLabels[$value] ?? $value }}</strong>
                                            <small class="text-muted">{{ $description }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('shareVisibility')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </fieldset>

                        @if($shareUrl)
                            <div class="border rounded p-3 bg-light">
                                <label class="form-label small fw-semibold mb-1" for="checklist-share-url">Tautan berbagi</label>
                                <div class="input-group input-group-sm">
                                    <input
                                        id="checklist-share-url"
                                        type="text"
                                        class="form-control bg-white"
                                        value="{{ $shareUrl }}"
                                        readonly
                                    >
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary"
                                        data-copy-share-url
                                    >
                                        Salin Link
                                    </button>
                                    <a
                                        class="btn btn-outline-secondary"
                                        href="{{ $shareUrl }}"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        Buka
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="small text-muted">
                                Simpan sebagai <strong>Pemilik Link</strong> atau <strong>Terbuka untuk Umum</strong> untuk membuat tautan berbagi.
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @script
        <script>
            $wire.on('open-checklist-entry-modal', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('checklistEntryModal')).show();
            });
            $wire.on('open-checklist-share-modal', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('checklistShareModal')).show();
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-copy-share-url]');
                if (!button) return;

                const input = document.getElementById('checklist-share-url');
                if (!input) return;

                const markCopied = () => {
                    const original = button.textContent;
                    button.textContent = 'Tersalin';
                    setTimeout(() => { button.textContent = original; }, 1500);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(input.value).then(markCopied).catch(() => {
                        input.select();
                        document.execCommand('copy');
                        markCopied();
                    });
                } else {
                    input.select();
                    document.execCommand('copy');
                    markCopied();
                }
            });
        </script>
    @endscript
</div>
