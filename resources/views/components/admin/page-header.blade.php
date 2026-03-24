@props([
    'title',
    'subtitle' => null,
    'kicker' => 'Legacy admin',
    'backHref' => null,
    'backLabel' => 'Back',
])

<div class="legacy-admin-header">
    <div class="legacy-admin-header-copy">
        @if($kicker)
            <div class="legacy-admin-kicker">{{ $kicker }}</div>
        @endif
        <h1 class="legacy-admin-title">{{ $title }}</h1>
        @if($subtitle)
            <p class="legacy-admin-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="legacy-admin-header-actions">
        @if($backHref)
            <a href="{{ $backHref }}" class="legacy-admin-button legacy-admin-button-ghost">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                {{ $backLabel }}
            </a>
        @endif

        {{ $slot }}
    </div>
</div>
