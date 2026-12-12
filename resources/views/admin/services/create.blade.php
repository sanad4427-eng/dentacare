@extends('layouts.app')

@section('title', 'Add service')

@section('content')
<h1>Add service</h1>
<div class="card">
    <form method="POST" action="{{ route('admin.services.store') }}">
        @csrf
        @include('admin.services._form')
    </form>
</div>
@endsection
