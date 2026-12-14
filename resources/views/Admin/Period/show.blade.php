@extends('Layout.Dashboard.master')

@section('title', 'Checklist Isian · '.$period->label)

@section('content')
    @php
        $periodStatuses = [
            'DRAFT' => ['Draf', 'secondary'],
            'OPEN' => ['Dibuka', 'success'],
            'CLOSED' => ['Ditutup', 'warning'],
            'LOCKED' => ['Dikunci', 'dark'],
        ];
        [$statusLabel, $statusColor] = $periodStatuses[$period->status] ?? [$period->status, 'secondary'];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h4 class="mb-0">{{ $period->label }}</h4>
                <span class="badge bg-light-{{ $statusColor }} text-{{ $statusColor }}">{{ $statusLabel }}</span>
            </div>
            <p class="text-muted mb-0">
                Checklist pengisian per indikator · batas pengisian {{ $period->deadline->format('d/m/Y') }}.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('assignments.index', ['period' => $period->id]) }}">
                <i class="ti ti-settings me-1"></i>
                Atur Unit & Indikator
            </a>
            <a class="btn btn-light" href="{{ route('periods.index') }}">
                <i class="ti ti-arrow-left me-1"></i>
                Kembali ke Pengumpulan Data
            </a>
        </div>
    </div>

    <livewire:period-checklist :period-id="$period->id" />
@endsection
