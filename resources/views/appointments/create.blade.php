@extends('layouts.app')

@section('title', 'Book appointment')

@section('content')
<h1>Book appointment</h1>
<div class="card">
    <form method="POST" action="{{ route('appointments.store') }}">
        @csrf
        @include('appointments._form')
    </form>
</div>
@endsection
