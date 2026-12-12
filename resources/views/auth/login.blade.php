@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="card login-box">
    <h1>🦷 DentaCare</h1>
    <p class="muted">Dental clinic management system — staff login</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf {{-- protects the form from CSRF attacks --}}

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus>
        @error('username') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label style="font-weight:normal"><input type="checkbox" name="remember"> Remember me</label>

        <button type="submit" class="btn" style="width:100%;margin-top:12px">Log in</button>
    </form>
</div>
@endsection
