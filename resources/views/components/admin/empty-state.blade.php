@props([
    'title' => 'Nothing here yet',
    'copy' => null,
])

<div {{ $attributes->class(['legacy-admin-empty']) }}>
    <div class="text-base font-semibold text-slate-800">{{ $title }}</div>
    @if($copy)
        <p class="mt-2 leading-7">{{ $copy }}</p>
    @endif

    {{ $slot }}
</div>
