@extends('layouts.app')

@section('title', 'Add patient')

@section('content')
<h1>Add patient</h1>
<div class="card">
    <form method="POST" action="{{ route('patients.store') }}">
        @csrf
        @include('patients._form')
    </form>
</div>
@endsection
