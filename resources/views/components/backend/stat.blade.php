@props([
    'label',
    'value',
    'tone' => 'neutral',
])

@php
    $toneClasses = [
        'neutral' => 'backend-stat',
        'info' => 'backend-stat border-blue-800/60 bg-blue-950/20',
        'success' => 'backend-stat border-emerald-800/60 bg-emerald-950/20',
        'warning' => 'backend-stat border-amber-800/60 bg-amber-950/20',
        'danger' => 'backend-stat border-red-800/60 bg-red-950/20',
        'ai' => 'backend-stat border-cyan-800/60 bg-cyan-950/20',
    ];
@endphp

<div {{ $attributes->class([$toneClasses[$tone] ?? $toneClasses['neutral']]) }}>
    <p class="backend-stat-label">{{ $label }}</p>
    <p class="backend-stat-value">{{ $value }}</p>

    @if(isset($detail))
        <div class="backend-stat-detail">{{ $detail }}</div>
    @endif
</div>
