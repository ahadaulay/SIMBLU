@extends('Layout.Public.master')

@section('title', $definition['name'] ?? 'Isian Indikator')

@section('content')
    @php
        $calculator = app(\App\Services\IndicatorCalculator::class);
        $entryAttachments = $attachments->whereNull('field_code');
        $visibilityLabels = config('reporting.visibilities');
        $visibilityColor = $entry->visibility === 'PUBLIC' ? 'success' : 'info';
        $reportStatusLabels = config('reporting.statuses');
    @endphp

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h4 class="mb-1">{{ $definition['name'] ?? '-' }}</h4>
                    <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                        <span>{{ $report->unit->name }}</span>
                        <span>·</span>
                        <span>{{ $report->period->label }}</span>
                        @if(!empty($definition['code']))
                            <span>· {{ $definition['code'] }}</span>
                        @endif
                        @if(!empty($definition['category']))
                            <span>· {{ $definition['category'] }}</span>
                        @endif
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light-{{ $visibilityColor }} text-{{ $visibilityColor }}">
                        {{ $visibilityLabels[$entry->visibility] ?? $entry->visibility }}
                    </span>
                    <span class="badge bg-light text-dark border">
                        {{ $reportStatusLabels[$report->status] ?? $report->status }}
                    </span>
                </div>
            </div>

            @if(!empty($definition['description']))
                <p class="text-muted">{{ $definition['description'] }}</p>
            @endif

            <p class="small text-muted mb-3">
                Penanggung jawab: <strong>{{ $entry->responsible_name ?: '-' }}</strong>
            </p>

            @if($entry->effectiveNoActivity())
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
                        @forelse($rows as $rowIndex => $row)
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
                                                $fieldFile = $attachments
                                                    ->where('row_key', $row['key'] ?? null)
                                                    ->where('field_code', $field['code'])
                                                    ->sortByDesc('id')
                                                    ->first();
                                            @endphp
                                            @if($fieldFile && filled(($row['values'] ?? [])[$field['code']] ?? null))
                                                <a class="text-break" href="{{ route('shared-entries.attachment', ['token' => $entry->share_token, 'attachment' => $fieldFile]) }}">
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
                <div class="border rounded p-2 bg-light" style="white-space: pre-line">{{ filled($entry->explanation) ? $entry->explanation : '-' }}</div>
            </div>

            <div>
                <div class="fw-semibold small text-muted mb-1">Lampiran</div>
                @forelse($entryAttachments as $attachment)
                    <div class="mb-1">
                        <a class="text-break" href="{{ route('shared-entries.attachment', ['token' => $entry->share_token, 'attachment' => $attachment]) }}">
                            <i class="ti ti-paperclip me-1"></i>{{ $attachment->name }}
                        </a>
                    </div>
                @empty
                    <span class="text-muted small">Tidak ada lampiran.</span>
                @endforelse
            </div>
        </div>
    </section>
@endsection
