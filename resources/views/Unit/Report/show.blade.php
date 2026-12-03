@extends('Layout.Dashboard.master')
@section('title','Detail Laporan')
@section('content')
@if(request('back') === 'period' && auth()->user()->can('reporting-admin'))
<a href="{{ route('periods.show', $report->period_id) }}" class="btn btn-light mb-3">Kembali ke checklist periode</a>
@else
<a href="{{ route('reports.index') }}" class="btn btn-light mb-3">Kembali ke daftar laporan</a>
@endif
<livewire:report-editor :report-id="$report->id" />
@endsection
