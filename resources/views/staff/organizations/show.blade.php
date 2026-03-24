<x-layouts.staff>
    <div class="max-w-4xl">
        <a href="{{ route('staff.organizations.index') }}" class="inline-flex items-center text-sm text-gray-400 hover:text-white mb-4">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Organizations
        </a>

        <div class="bg-gray-800 rounded-xl border border-gray-700 p-6 mt-4">
            <div class="text-center py-8">
                <svg class="w-12 h-12 text-gray-600 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <h2 class="text-lg font-semibold text-white mb-2">Organization Detail View</h2>
                <p class="text-gray-500 text-sm">Organization profiles with members, case history, and billing will be available once the Organization model is implemented.</p>
            </div>
        </div>
    </div>
</x-layouts.staff>
