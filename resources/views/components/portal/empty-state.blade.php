@props([
    'title' => 'Nothing here yet',
    'copy' => null,
])

<div {{ $attributes->class(['portal-empty']) }}>
    <p class="portal-empty-title">{{ $title }}</p>

    @if($copy)
        <p class="portal-empty-copy">{{ $copy }}</p>
    @endif

    @if(isset($action))
        <div class="mt-4">
            {{ $action }}
        </div>
    @endif
</div>
