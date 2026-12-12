@extends('layouts.app')

@section('title', 'Edit service')

@section('content')
<h1>Edit service: {{ $service->name }}</h1>
<div class="card">
    <form method="POST" action="{{ route('admin.services.update', $service) }}">
        @csrf
        @method('PUT')
        @include('admin.services._form')
    </form>
</div>
@endsection
