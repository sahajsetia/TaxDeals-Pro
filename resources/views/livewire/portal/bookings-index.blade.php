<div>
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Appointments</h1>

    {{-- Upcoming --}}
    <div class="mb-8">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-3">Upcoming</h2>
        @forelse($upcoming as $booking)
        <div class="bg-white rounded-xl border border-gray-200 p-5 mb-3">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">{{ $booking->type ?? 'Consultation' }}</h3>
                    <div class="flex items-center gap-2 mt-1.5">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="text-sm text-gray-600">{{ $booking->scheduled_at->format('l, F j, Y') }}</span>
                    </div>
                    <div class="flex items-center gap-2 mt-1">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="text-sm text-gray-600">{{ $booking->scheduled_at->format('g:i A') }} ({{ $booking->duration ?? 30 }} min)</span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-2">
                    @php
                        $statusColors = [
                            'confirmed' => 'bg-green-100 text-green-700',
                            'pending' => 'bg-amber-100 text-amber-700',
                            'cancelled' => 'bg-red-100 text-red-700',
                        ];
                    @endphp
                    <span class="text-xs font-medium px-2.5 py-1 rounded-full {{ $statusColors[$booking->status] ?? 'bg-gray-100 text-gray-700' }}">
                        {{ ucfirst($booking->status) }}
                    </span>
                    @if($booking->meeting_link)
                    <a href="{{ $booking->meeting_link }}" target="_blank"
                        class="inline-flex items-center gap-1 text-sm text-blue-600 hover:text-blue-700 font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        Join Meeting
                    </a>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center">
            <p class="text-gray-400">No upcoming appointments scheduled.</p>
        </div>
        @endforelse
    </div>

    {{-- Past Appointments --}}
    @if($past->count() > 0)
    <div>
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-3">Past</h2>
        @foreach($past as $booking)
        <div class="bg-white rounded-xl border border-gray-200 p-4 mb-2 opacity-60">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-sm font-medium text-gray-700">{{ $booking->type ?? 'Consultation' }}</span>
                    <span class="text-xs text-gray-400 ml-2">{{ $booking->scheduled_at->format('M j, Y \a\t g:i A') }}</span>
                </div>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">{{ ucfirst($booking->status) }}</span>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
