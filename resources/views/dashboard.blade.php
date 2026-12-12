@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<h1>Welcome, {{ auth()->user()->name }}</h1>

{{-- $stats comes from DashboardController and is different for each role --}}
<div class="stats">
    @foreach ($stats as $label => $number)
        <div class="stat">
            <div class="num">{{ $number }}</div>
            <div class="label">{{ $label }}</div>
        </div>
    @endforeach
</div>
@endsection
