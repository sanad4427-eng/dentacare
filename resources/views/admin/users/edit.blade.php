@extends('layouts.app')

@section('title', 'Edit user')

@section('content')
<h1>Edit user: {{ $user->name }}</h1>
<div class="card">
    <form method="POST" action="{{ route('admin.users.update', $user) }}">
        @csrf
        @method('PUT')
        @include('admin.users._form')
    </form>
</div>
@endsection
