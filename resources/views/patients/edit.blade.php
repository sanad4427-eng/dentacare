@extends('layouts.app')

@section('title', 'Edit patient')

@section('content')
<h1>Edit patient: {{ $patient->full_name }}</h1>
<div class="card">
    <form method="POST" action="{{ route('patients.update', $patient) }}">
        @csrf
        @method('PUT')
        @include('patients._form')
    </form>
</div>
@endsection
