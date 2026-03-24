@props([
    'label',
    'value',
    'tone' => 'neutral',
])

@php
    $toneClasses = [
        'neutral' => 'portal-stat',
        'info' => 'portal-stat border-blue-200/80 bg-blue-50/80',
        'success' => 'portal-stat border-emerald-200/80 bg-emerald-50/80',
        'warning' => 'portal-stat border-amber-200/80 bg-amber-50/80',
        'danger' => 'portal-stat border-red-200/80 bg-red-50/80',
        'review' => 'portal-stat border-indigo-200/80 bg-indigo-50/80',
        'ai' => 'portal-stat border-cyan-200/80 bg-cyan-50/80',
    ];
@endphp

<div {{ $attributes->class([$toneClasses[$tone] ?? $toneClasses['neutral']]) }}>
    <p class="portal-stat-label">{{ $label }}</p>
    <p class="portal-stat-value">{{ $value }}</p>

    @if(isset($detail))
        <div class="portal-stat-detail">{{ $detail }}</div>
    @endif
</div>
