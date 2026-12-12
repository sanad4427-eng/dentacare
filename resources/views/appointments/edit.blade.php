@extends('layouts.app')

@section('title', 'Edit appointment')

@section('content')
<h1>Edit appointment</h1>
<div class="card">
    <form method="POST" action="{{ route('appointments.update', $appointment) }}">
        @csrf
        @method('PUT')
        @include('appointments._form')
    </form>
</div>
@endsection
