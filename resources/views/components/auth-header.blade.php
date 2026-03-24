@props([
'title',
'description',
])

<div class="flex w-full flex-col text-center">
    <flux:heading class="text-black" size="xl">{{ $title }}</flux:heading>
    <flux:subheading class="text-black">{{ $description }}</flux:subheading>
</div>