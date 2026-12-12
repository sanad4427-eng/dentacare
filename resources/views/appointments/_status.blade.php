{{-- Coloured status badge: booked / done / cancelled --}}
@php
    $class = ['booked' => '', 'done' => 'green', 'cancelled' => 'off'][$status] ?? '';
@endphp
<span class="badge {{ $class }}">{{ ucfirst($status) }}</span>
