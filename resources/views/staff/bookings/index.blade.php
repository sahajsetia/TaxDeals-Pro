<x-layouts.staff>
    <div>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold">Bookings</h1>
            <div class="flex items-center gap-3">
                <span class="text-sm text-gray-400">
                    {{ \App\Models\Booking::whereDate('scheduled_at', today())->count() }} today
                </span>
            </div>
        </div>

        {{-- Quick Stats --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            @php
                $upcoming = \App\Models\Booking::upcoming()->count();
                $todayCount = \App\Models\Booking::whereDate('scheduled_at', today())->where('status', '!=', 'cancelled')->count();
                $completedThisWeek = \App\Models\Booking::where('status', 'completed')->whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
                $cancelledThisMonth = \App\Models\Booking::where('status', 'cancelled')->whereMonth('scheduled_at', now()->month)->count();
            @endphp
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-4">
                <p class="text-xs font-semibold text-gray-500 uppercase">Upcoming</p>
                <p class="text-2xl font-bold text-white mt-1">{{ $upcoming }}</p>
            </div>
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-4">
                <p class="text-xs font-semibold text-gray-500 uppercase">Today</p>
                <p class="text-2xl font-bold text-blue-400 mt-1">{{ $todayCount }}</p>
            </div>
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-4">
                <p class="text-xs font-semibold text-gray-500 uppercase">Completed This Week</p>
                <p class="text-2xl font-bold text-green-400 mt-1">{{ $completedThisWeek }}</p>
            </div>
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-4">
                <p class="text-xs font-semibold text-gray-500 uppercase">Cancelled This Month</p>
                <p class="text-2xl font-bold text-red-400 mt-1">{{ $cancelledThisMonth }}</p>
            </div>
        </div>

        {{-- Bookings Table --}}
        <div class="bg-gray-800 rounded-xl border border-gray-700 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-700 flex items-center justify-between">
                <h2 class="font-semibold text-white">Upcoming Bookings</h2>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Date & Time</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Service</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Duration</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Assigned To</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Meeting</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $bookings = \App\Models\Booking::with(['serviceType', 'assignee', 'lead'])
                            ->where('status', '!=', 'cancelled')
                            ->orderBy('scheduled_at')
                            ->paginate(20);
                    @endphp
                    @forelse($bookings as $booking)
                    <tr class="border-b border-gray-700/50 hover:bg-gray-700/30">
                        <td class="px-4 py-3">
                            <span class="text-white font-medium text-xs">{{ $booking->scheduled_at->format('M j, Y') }}</span>
                            <span class="text-gray-500 text-xs block">{{ $booking->scheduled_at->format('g:i A') }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-white font-medium">{{ $booking->first_name }} {{ $booking->last_name }}</span>
                            <span class="text-gray-500 text-xs block">{{ $booking->email }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-blue-900/50 text-blue-300">{{ ucfirst(str_replace('_', ' ', $booking->type ?? 'consultation')) }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-300 text-sm">{{ $booking->serviceType->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-400 text-sm">{{ $booking->duration ?? 30 }} min</td>
                        <td class="px-4 py-3 text-gray-400 text-sm">{{ $booking->assignee->name ?? 'Unassigned' }}</td>
                        <td class="px-4 py-3">
                            @php
                                $sc = ['scheduled' => 'bg-blue-900/50 text-blue-300', 'confirmed' => 'bg-green-900/50 text-green-300', 'completed' => 'bg-gray-700 text-gray-300', 'no_show' => 'bg-red-900/50 text-red-300'];
                            @endphp
                            <span class="text-xs font-medium px-2 py-1 rounded-full {{ $sc[$booking->status] ?? 'bg-gray-700 text-gray-300' }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if($booking->meeting_link)
                            <a href="{{ $booking->meeting_link }}" target="_blank" class="text-xs text-blue-400 hover:text-blue-300">Join</a>
                            @else
                            <span class="text-gray-600 text-xs">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 text-gray-600 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            No bookings found. Bookings appear here when clients schedule consultations through the intake flow.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            @if($bookings->hasPages())
            <div class="px-4 py-3 border-t border-gray-700">{{ $bookings->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.staff>
