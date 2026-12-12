{{-- Treatment plans: a plan has numbered sessions (e.g. root canal in 3 visits). --}}
@php $isDentist = auth()->user()->isDentist(); @endphp

<div class="card">
    <h2 style="margin-top:0;font-size:18px">Treatment plans</h2>

    @forelse ($plans as $plan)
        @php $mine = $plan->dentist_id === auth()->id(); @endphp
        <div class="plan">
            <div class="toolbar" style="justify-content:space-between">
                <div>
                    <strong>{{ $plan->title }}</strong>
                    <span class="badge {{ $plan->status === 'completed' ? 'green' : ($plan->status === 'cancelled' ? 'off' : '') }}">{{ $plan->status }}</span>
                    <span class="muted">— {{ $plan->dentist->name }}, from {{ $plan->start_date->format('Y-m-d') }}</span>
                </div>
                @if ($isDentist && $mine)
                    <div>
                        @if ($plan->status === 'active')
                            <form method="POST" action="{{ route('treatment-plans.update', $plan) }}" class="inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <button class="btn small secondary">Cancel plan</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('treatment-plans.destroy', $plan) }}" class="inline" onsubmit="return confirm('Delete this plan and its sessions?')">
                            @csrf @method('DELETE')
                            <button class="btn small danger">Delete</button>
                        </form>
                    </div>
                @endif
            </div>

            <table>
                <thead><tr><th>#</th><th>Procedure</th><th>Tooth</th><th>Expected</th><th>Status</th>@if ($isDentist && $mine)<th></th>@endif</tr></thead>
                <tbody>
                @forelse ($plan->sessions as $session)
                    <tr>
                        <td>{{ $session->session_number }}</td>
                        <td>{{ $session->procedure }}</td>
                        <td>{{ $session->tooth_number ?? '—' }}</td>
                        <td>{{ $session->expected_date->format('Y-m-d') }}</td>
                        <td>
                            @if ($session->status === 'done')
                                <span class="badge green">done {{ $session->done_at?->format('Y-m-d') }}</span>
                            @else
                                <span class="badge">planned</span>
                            @endif
                        </td>
                        @if ($isDentist && $mine)
                            <td>
                                @if ($session->status === 'planned' && $plan->status === 'active')
                                    <form method="POST" action="{{ route('treatment-sessions.done', $session) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button class="btn small">Mark done</button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No sessions yet.</td></tr>
                @endforelse
                </tbody>
            </table>

            @if ($isDentist && $mine && $plan->status === 'active')
                <form method="POST" action="{{ route('treatment-sessions.store', $plan) }}" class="toolbar">
                    @csrf
                    <input type="text" name="procedure" placeholder="Procedure" required maxlength="150">
                    <input type="number" name="tooth_number" placeholder="Tooth" min="11" max="48" style="width:90px">
                    <input type="date" name="expected_date" required>
                    <button class="btn small">Add session</button>
                </form>
            @endif
        </div>
    @empty
        <p class="muted">No treatment plans.</p>
    @endforelse

    @if ($isDentist)
        <h3 style="font-size:16px">New treatment plan</h3>
        <form method="POST" action="{{ route('treatment-plans.store', $patient) }}" class="toolbar">
            @csrf
            <input type="text" name="title" placeholder="Title, e.g. Root canal – tooth 36" required maxlength="150" style="min-width:280px">
            <input type="date" name="start_date" value="{{ now()->toDateString() }}" required>
            <button class="btn">Create plan</button>
        </form>
        @error('title')<span class="error">{{ $message }}</span>@enderror
    @endif
</div>
