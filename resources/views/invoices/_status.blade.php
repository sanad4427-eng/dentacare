@php
    $class = ['paid' => 'green', 'partial' => '', 'unpaid' => 'red'][$status] ?? '';
@endphp
<span class="badge {{ $class }}">{{ $status }}</span>
