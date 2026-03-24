<x-layouts.staff>
    <div>
        <h1 class="text-2xl font-bold mb-6">Audit Logs</h1>

        {{-- Use CaseStatusHistory as the primary audit trail until dedicated AuditLog model exists --}}
        <div class="bg-gray-800 rounded-xl border border-gray-700 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-700">
                <h2 class="font-semibold text-white">Recent Status Changes</h2>
                <p class="text-xs text-gray-500 mt-1">Case status transitions tracked automatically</p>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Case</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">From</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">To</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Changed By</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $histories = \App\Models\CaseStatusHistory::with(['taxCase', 'changedBy'])
                            ->latest()
                            ->paginate(30);
                    @endphp
                    @forelse($histories as $h)
                    <tr class="border-b border-gray-700/50 hover:bg-gray-700/30">
                        <td class="px-4 py-3 text-gray-400 text-xs">{{ $h->created_at->format('M j, g:i A') }}</td>
                        <td class="px-4 py-3">
                            @if($h->taxCase)
                            <a href="{{ route('staff.cases.show', $h->taxCase) }}" class="text-blue-400 hover:text-blue-300 text-sm">{{ $h->taxCase->case_number }}</a>
                            @else
                            <span class="text-gray-500">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-1 rounded-full bg-gray-700 text-gray-300">{{ str_replace('_', ' ', $h->from_status ?? '—') }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-1 rounded-full bg-blue-900/50 text-blue-300">{{ str_replace('_', ' ', $h->to_status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-400 text-sm">{{ $h->changedBy->name ?? 'System' }}</td>
                        <td class="px-4 py-3 text-gray-500 text-xs">{{ Str::limit($h->notes, 40) ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-gray-500">
                            No audit log entries yet. Status changes will appear here automatically.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            @if($histories->hasPages())
            <div class="px-4 py-3 border-t border-gray-700">{{ $histories->links() }}</div>
            @endif
        </div>

        <p class="text-xs text-gray-600 mt-4">Note: Full audit logging (user actions, data changes) will be available in a future update. Currently tracking case status transitions.</p>
    </div>
</x-layouts.staff>
