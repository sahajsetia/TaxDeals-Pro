@props([
    'tone' => 'neutral',
])

@php
    $toneClasses = [
        'neutral' => 'backend-badge backend-badge-neutral',
        'info' => 'backend-badge backend-badge-info',
        'success' => 'backend-badge backend-badge-success',
        'warning' => 'backend-badge backend-badge-warning',
        'danger' => 'backend-badge backend-badge-danger',
        'ai' => 'backend-badge backend-badge-ai',
        'review' => 'backend-badge backend-badge-review',
    ];
@endphp

<span {{ $attributes->class([$toneClasses[$tone] ?? $toneClasses['neutral']]) }}>
    {{ $slot }}
</span>
