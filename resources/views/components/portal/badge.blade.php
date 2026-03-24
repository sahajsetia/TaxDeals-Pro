@props([
    'tone' => 'neutral',
])

@php
    $toneClasses = [
        'neutral' => 'portal-badge portal-badge-neutral',
        'info' => 'portal-badge portal-badge-info',
        'success' => 'portal-badge portal-badge-success',
        'warning' => 'portal-badge portal-badge-warning',
        'danger' => 'portal-badge portal-badge-danger',
        'review' => 'portal-badge portal-badge-review',
        'ai' => 'portal-badge portal-badge-ai',
    ];
@endphp

<span {{ $attributes->class([$toneClasses[$tone] ?? $toneClasses['neutral']]) }}>
    {{ $slot }}
</span>
