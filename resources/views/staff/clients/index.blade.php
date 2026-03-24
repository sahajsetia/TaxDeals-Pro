<x-layouts.staff>
    @php
        $visibleClients = $clients->getCollection();
        $activePortalCount = $visibleClients->where('portal_onboarded', true)->count();
        $activeCaseCount = $visibleClients->sum('active_cases_count');
    @endphp

    <div class="backend-page space-y-6">
        <div class="grid gap-4 md:grid-cols-3">
            <x-backend.stat label="Client Accounts" :value="number_format($clients->total())" tone="info">
                <x-slot:detail>Client profiles currently visible in the operating system.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Portal Active" :value="number_format($activePortalCount)" tone="success">
                <x-slot:detail>Profiles on this page with portal onboarding completed.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Open Services" :value="number_format($activeCaseCount)" tone="warning">
                <x-slot:detail>Active services represented in the current result set.</x-slot:detail>
            </x-backend.stat>
        </div>

        <x-backend.panel title="Client Search" subtitle="Find the right client account by name, portal state, or linked service.">
            <form method="GET" action="{{ route('staff.clients.index') }}" class="grid gap-4 md:grid-cols-3 xl:grid-cols-4">
                <div class="md:col-span-2 xl:col-span-2">
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" class="backend-input" placeholder="Name, email, phone, or linked case">
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Portal State</label>
                    <select name="portal" class="backend-select">
                        <option value="">All portal states</option>
                        <option value="active" @selected($filters['portal'] === 'active')>Portal active</option>
                        <option value="inactive" @selected($filters['portal'] === 'inactive')>Portal pending</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Service</label>
                    <select name="service_type_id" class="backend-select">
                        <option value="">All services</option>
                        @foreach($serviceTypes as $serviceType)
                            <option value="{{ $serviceType->id }}" @selected((string) $filters['service_type_id'] === (string) $serviceType->id)>{{ $serviceType->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 xl:col-span-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="backend-button-primary">Apply Filters</button>
                    <a href="{{ route('staff.clients.index') }}" class="backend-button-ghost">Clear</a>
                </div>
            </form>
        </x-backend.panel>

        <x-backend.panel title="Client Control Surfaces" subtitle="Open the full account view for service relationships, document archive history, and portal visibility.">
            @if($clients->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[rgba(41,53,72,0.88)] text-sm">
                        <thead>
                            <tr class="text-left text-[11px] uppercase tracking-[0.16em] text-gray-500">
                                <th class="px-4 py-3 font-semibold">Client</th>
                                <th class="px-4 py-3 font-semibold">Organization</th>
                                <th class="px-4 py-3 font-semibold">Portal</th>
                                <th class="px-4 py-3 font-semibold">Cases</th>
                                <th class="px-4 py-3 font-semibold">Profile</th>
                                <th class="px-4 py-3 font-semibold"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[rgba(41,53,72,0.72)]">
                            @foreach($clients as $client)
                                <tr class="align-top">
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-white">{{ $client->name }}</p>
                                        <p class="mt-1 text-xs text-gray-400">{{ $client->email }}</p>
                                        @if($client->phone)
                                            <p class="mt-1 text-xs text-gray-500">{{ $client->phone }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-gray-300">
                                        {{ $client->organization?->name ?? 'Independent / not linked' }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-backend.badge :tone="$client->portal_onboarded ? 'success' : 'warning'">
                                            {{ $client->portal_onboarded ? 'Portal Active' : 'Portal Pending' }}
                                        </x-backend.badge>
                                    </td>
                                    <td class="px-4 py-4 text-gray-300">
                                        <p>{{ $client->cases_count }} total</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ $client->active_cases_count }} active</p>
                                    </td>
                                    <td class="px-4 py-4 text-gray-300">
                                        <p>{{ $client->filing_status ? \Illuminate\Support\Str::headline(str_replace('_', ' ', $client->filing_status)) : 'Filing profile not set' }}</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ $client->last_login_at ? 'Last login ' . $client->last_login_at->diffForHumans() : 'No login recorded' }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <a href="{{ route('staff.clients.show', $client) }}" class="backend-button-secondary" wire:navigate>Open Control Center</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5">
                    {{ $clients->links() }}
                </div>
            @else
                <x-backend.empty-state title="No client accounts matched this filter" copy="Broaden the search or remove service and portal filters to see more client profiles." />
            @endif
        </x-backend.panel>
    </div>
</x-layouts.staff>
