<x-layouts.app.header :title="$title ?? 'UsTaxDeals'" :description="$description ?? null">
    <!-- <flux:main> -->
        {{ $slot }}
    <!-- </flux:main> -->
</x-layouts.app.header>