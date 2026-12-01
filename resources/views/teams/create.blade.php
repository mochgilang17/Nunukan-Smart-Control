@extends('layouts.app')

@section('title', 'Tambah Tim')
@section('topbar', 'Tambah Tim')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('teams.index') }}">Data Tim</a>
                <span class="sep">/</span>
                <span>Tambah</span>
            </div>
            <h1 class="page-title">Tambah Tim</h1>
        </div>
    </div>

    @php($team = new \App\Models\Team(['is_active' => true]))
    @include('teams._form')
@endsection
