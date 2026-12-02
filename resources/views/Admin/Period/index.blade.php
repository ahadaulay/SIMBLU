@extends('Layout.Dashboard.master')
@section('title', 'Pengumpulan Data')
@section('content')
<h4>Pengumpulan Data</h4>
<p class="text-muted mb-4">Pusat pengaturan seluruh alur pengumpulan data.</p>
<livewire:data-collection-table />
@endsection
