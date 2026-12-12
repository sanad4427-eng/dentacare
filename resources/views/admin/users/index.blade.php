@extends('layouts.app')

@section('title', 'Users')

@section('content')
<div class="toolbar" style="justify-content:space-between">
    <h1 style="margin:0">Users</h1>
    <a href="{{ route('admin.users.create') }}" class="btn">+ Add user</a>
</div>

<div class="card">
    {{-- Search and filter (GET form, so the filters stay in the URL) --}}
    <form method="GET" class="toolbar">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or username" style="width:260px">
        <select name="role" style="width:180px">
            <option value="">All roles</option>
            @foreach (\App\Models\User::ROLES as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        <button class="btn secondary">Filter</button>
    </form>

    <table>
        <thead>
            <tr><th>Name</th><th>Username</th><th>Role</th><th>Phone</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td>{{ $user->name }} @if($user->specialty)<div class="muted">{{ $user->specialty }}</div>@endif</td>
                <td>{{ $user->username }}</td>
                <td><span class="badge">{{ $user->role }}</span></td>
                <td>{{ $user->phone }}</td>
                <td>
                    @if ($user->is_active)
                        <span class="badge green">Active</span>
                    @else
                        <span class="badge off">Disabled</span>
                    @endif
                </td>
                <td style="white-space:nowrap">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn small secondary">Edit</a>
                    @unless ($user->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.toggle', $user) }}" class="inline">
                            @csrf @method('PATCH')
                            <button class="btn small {{ $user->is_active ? 'danger' : '' }}">
                                {{ $user->is_active ? 'Disable' : 'Enable' }}
                            </button>
                        </form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No users found.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $users->links() }}
</div>
@endsection
