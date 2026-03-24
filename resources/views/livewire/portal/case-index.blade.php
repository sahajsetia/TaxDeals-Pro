<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">My Cases</h1>
        <div class="flex gap-2">
            <button wire:click="$set('filter', 'active')"
                class="px-3 py-1.5 text-sm font-medium rounded-lg {{ $filter === 'active' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                Active
            </button>
            <button wire:click="$set('filter', 'completed')"
                class="px-3 py-1.5 text-sm font-medium rounded-lg {{ $filter === 'completed' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                Completed
            </button>
            <button wire:click="$set('filter', 'all')"
                class="px-3 py-1.5 text-sm font-medium rounded-lg {{ $filter === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                All
            </button>
        </div>
    </div>

    <div class="space-y-4">
        @forelse($cases as $case)
        <a href="{{ route('portal.cases.show', $case) }}" class="block bg-white rounded-xl border border-gray-200 p-5 hover:border-blue-300 transition-colors" wire:navigate>
            <div class="flex items-center justify-between mb-3">
                <div>
                    <span class="text-xs font-mono text-gray-400">{{ $case->case_number }}</span>
                    <h3 class="text-base font-semibold text-gray-900 mt-0.5">{{ $case->serviceType->name ?? 'Tax Case' }}</h3>
                </div>
                @php
                    $statusColors = [
                        'intake' => 'bg-gray-100 text-gray-700',
                        'documents_pending' => 'bg-amber-100 text-amber-700',
                        'organizing' => 'bg-blue-100 text-blue-700',
                        'in_preparation' => 'bg-indigo-100 text-indigo-700',
                        'in_review' => 'bg-purple-100 text-purple-700',
                        'client_review' => 'bg-cyan-100 text-cyan-700',
                        'approved' => 'bg-green-100 text-green-700',
                        'filed' => 'bg-emerald-100 text-emerald-700',
                        'completed' => 'bg-green-100 text-green-800',
                    ];
                @endphp
                <span class="text-xs font-medium px-2.5 py-1 rounded-full {{ $statusColors[$case->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ str_replace('_', ' ', ucfirst($case->status)) }}
                </span>
            </div>

            <div class="flex items-center gap-6 text-sm text-gray-500 mb-3">
                @if($case->tax_year)
                <span>Tax Year: {{ $case->tax_year }}</span>
                @endif
                <span>Created: {{ $case->created_at->format('M j, Y') }}</span>
                @if($case->filing_deadline)
                <span>Deadline: {{ $case->filing_deadline->format('M j, Y') }}</span>
                @endif
            </div>

            <div class="w-full bg-gray-100 rounded-full h-2">
                <div class="bg-blue-600 h-2 rounded-full transition-all" style="width: {{ $case->completion_percentage }}%"></div>
            </div>
            <p class="text-xs text-gray-400 mt-1.5">{{ $case->completion_percentage }}% complete</p>
        </a>
        @empty
        <div class="bg-white rounded-xl border border-gray-200 p-12 text-center">
            <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <h3 class="text-lg font-semibold text-gray-700">No {{ $filter !== 'all' ? $filter : '' }} cases found</h3>
            <p class="text-gray-400 mt-1">Your tax cases will appear here once your engagement begins.</p>
        </div>
        @endforelse
    </div>
</div>
