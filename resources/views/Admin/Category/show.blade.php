@extends('Layout.Dashboard.master')
@section('title', $group->name)
@section('content')
<h4>{{ $group->name }}</h4>
<p class="text-muted mb-4">Kategori indikator untuk indikator data ini.</p>
<livewire:category-table :group-id="$group->id" />
@endsection
