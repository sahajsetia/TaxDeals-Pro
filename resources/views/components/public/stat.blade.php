@props([
    'label',
    'value',
])

<div {{ $attributes->class(['public-stat', 'min-w-0']) }}>
    <div class="public-stat-value">{{ $value }}</div>
    <div class="public-stat-label">{{ $label }}</div>

    @if(isset($detail))
        <div class="mt-2 text-sm text-slate-600">{{ $detail }}</div>
    @endif
</div>
