@props([
    'tone' => 'info',
])

@php
    $toneClass = match ($tone) {
        'success' => 'legacy-admin-alert legacy-admin-alert-success',
        'warning' => 'legacy-admin-alert legacy-admin-alert-warning',
        'danger', 'error' => 'legacy-admin-alert legacy-admin-alert-danger',
        default => 'legacy-admin-alert legacy-admin-alert-info',
    };
@endphp

<div {{ $attributes->class([$toneClass]) }}>
    {{ $slot }}
</div>
