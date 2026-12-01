@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('topbar', 'Manajemen Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('users.index') }}">Manajemen Pengguna</a>
                <span class="sep">/</span>
                <span>Tambah</span>
            </div>
            <h1 class="page-title">Tambah Pengguna</h1>
            <p class="page-subtitle">Buat akun baru beserta peran dan penempatan timnya.</p>
        </div>
    </div>

    @include('users._form')
@endsection
