@props([
    'tone' => 'neutral',
])

@php
    $toneClasses = [
        'neutral' => 'public-badge-neutral',
        'info' => 'public-badge-info',
        'success' => 'public-badge-success',
        'warning' => 'public-badge-warning',
    ];
@endphp

<span {{ $attributes->class([$toneClasses[$tone] ?? $toneClasses['neutral']]) }}>
    {{ $slot }}
</span>
