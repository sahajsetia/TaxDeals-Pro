@props([
    'title' => 'Nothing here yet',
    'copy' => null,
])

<div {{ $attributes->class(['backend-empty']) }}>
    <p class="backend-empty-title">{{ $title }}</p>

    @if($copy)
        <p class="backend-empty-copy">{{ $copy }}</p>
    @endif

    @if(isset($action))
        <div class="mt-4">
            {{ $action }}
        </div>
    @endif
</div>
