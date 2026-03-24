<x-layouts.staff>
    <div>
        <h1 class="text-2xl font-bold mb-6">Organizations</h1>

        <div class="bg-gray-800 rounded-xl border border-gray-700 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-700">
                <h2 class="font-semibold text-white">CPA Firms & Business Partners</h2>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Cases</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $orgs = collect();
                        if (class_exists(\App\Models\Organization::class)) {
                            try { $orgs = \App\Models\Organization::withCount('cases')->paginate(20); } catch (\Throwable $e) { $orgs = collect(); }
                        }
                    @endphp
                    @forelse($orgs as $org)
                    <tr class="border-b border-gray-700/50 hover:bg-gray-700/30">
                        <td class="px-4 py-3 text-white font-medium">{{ $org->name }}</td>
                        <td class="px-4 py-3 text-gray-400 text-sm">{{ $org->type ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-400 text-sm">{{ $org->cases_count }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-medium px-2 py-1 rounded-full {{ $org->is_active ? 'bg-green-900/50 text-green-300' : 'bg-gray-700 text-gray-400' }}">{{ $org->is_active ? 'Active' : 'Inactive' }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-4 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 text-gray-600 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            No organizations registered yet. CPA firms and business partners will appear here when onboarded.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.staff>
