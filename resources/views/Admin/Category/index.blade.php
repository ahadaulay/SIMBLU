@extends('Layout.Dashboard.master')
@section('title', 'Indikator')
@section('content')
<h4>Indikator</h4>
<p class="text-muted mb-4">Pilih indikator data, lalu kelola kategori dan formulirnya.</p>
<livewire:indicator-data-table />
@endsection
