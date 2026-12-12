@extends('layouts.app')

@section('title', 'Services')

@section('content')
<div class="toolbar" style="justify-content:space-between">
    <h1 style="margin:0">Services and prices</h1>
    <a href="{{ route('admin.services.create') }}" class="btn">+ Add service</a>
</div>

<div class="card">
    <p class="muted">Changing a price affects new treatments only. Old records keep the price they had.</p>
    <table>
        <thead><tr><th>Service</th><th>Price (LYD)</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($services as $service)
            <tr>
                <td>{{ $service->name }}</td>
                <td>{{ $service->price }}</td>
                <td>
                    @if ($service->is_active)
                        <span class="badge green">Active</span>
                    @else
                        <span class="badge off">Hidden</span>
                    @endif
                </td>
                <td><a href="{{ route('admin.services.edit', $service) }}" class="btn small secondary">Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
