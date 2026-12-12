@extends('layouts.app')

@section('title', 'Add user')

@section('content')
<h1>Add user</h1>
<div class="card">
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        @include('admin.users._form')
    </form>
</div>
@endsection
