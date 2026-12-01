@extends('layouts.app')

@section('title', 'Edit Tim')
@section('topbar', 'Edit Tim')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('teams.index') }}">Data Tim</a>
                <span class="sep">/</span>
                <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                <span class="sep">/</span>
                <span>Edit</span>
            </div>
            <h1 class="page-title">Edit Tim</h1>
        </div>
    </div>

    @include('teams._form')
@endsection
