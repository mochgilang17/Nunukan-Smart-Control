@extends('layouts.app')

@section('title', 'Tambah Survei')
@section('topbar', 'Tambah Survei')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('surveys.index') }}">Monitoring Survei</a>
                <span class="sep">/</span>
                <span>Tambah</span>
            </div>
            <h1 class="page-title">Tambah Kegiatan Survei</h1>
            <p class="page-subtitle">Lengkapi informasi kegiatan, target, jadwal, dan tim pelaksana.</p>
        </div>
    </div>

    @include('surveys._form')
@endsection
