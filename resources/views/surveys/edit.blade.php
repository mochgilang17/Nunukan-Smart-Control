@extends('layouts.app')

@section('title', 'Edit Survei')
@section('topbar', 'Edit Survei')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-line">
                <a href="{{ route('surveys.index') }}">Monitoring Survei</a>
                <span class="sep">/</span>
                <a href="{{ route('surveys.show', $survey) }}">{{ $survey->code }}</a>
                <span class="sep">/</span>
                <span>Edit</span>
            </div>
            <h1 class="page-title">Edit Kegiatan Survei</h1>
            <p class="page-subtitle">{{ $survey->name }}</p>
        </div>
    </div>

    @include('surveys._form')
@endsection
