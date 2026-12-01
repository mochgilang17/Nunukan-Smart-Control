@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('topbar', 'Manajemen Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('users.index') }}">Manajemen Pengguna</a>
                <span class="sep">/</span>
                <span>{{ $user->name }}</span>
            </div>
            <h1 class="page-title">Edit Pengguna</h1>
            <p class="page-subtitle">Perbarui data akun, peran, dan penempatan tim.</p>
        </div>
        <div class="page-actions">
            <span class="badge-soft">Dibuat {{ id_date($user->created_at) }}</span>
        </div>
    </div>

    @include('users._form')
@endsection
