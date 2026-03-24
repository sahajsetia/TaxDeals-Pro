<x-layouts.staff>
    @php
        $totalComms = \App\Models\Communication::count();
        $sentToday = \App\Models\Communication::where('direction', 'outbound')->whereDate('sent_at', today())->count();
        $unread = \App\Models\Communication::where('direction', 'inbound')->whereNull('read_at')->count();
        $aiDrafted = \App\Models\Communication::where('ai_generated', true)->count();
        $comms = \App\Models\Communication::with(['taxCase', 'lead', 'sender', 'recipient'])->latest()->paginate(25);
    @endphp

    <div class="backend-page">
        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Message Workbench</p>
                <h1 class="backend-page-title">Communications</h1>
                <p class="backend-page-subtitle">Recent inbound and outbound client communication across leads and cases.</p>
            </div>
            <div class="backend-toolbar">
                <x-backend.badge tone="info">Support surface</x-backend.badge>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <x-backend.stat label="Total" :value="$totalComms" />
            <x-backend.stat label="Sent Today" :value="$sentToday" tone="info" />
            <x-backend.stat label="Unread Inbound" :value="$unread" :tone="$unread > 0 ? 'warning' : 'success'" />
            <x-backend.stat label="AI-Drafted" :value="$aiDrafted" tone="review" />
        </div>

        <x-backend.panel title="Recent Communications" subtitle="Latest client and staff communication activity.">
            <div class="backend-table-shell -m-5 rounded-none border-0">
                <table class="backend-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Direction</th>
                            <th>Channel</th>
                            <th>Subject</th>
                            <th>Case / Lead</th>
                            <th>Status</th>
                            <th>AI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($comms as $comm)
                            @php
                                $directionTone = $comm->direction === 'outbound' ? 'info' : 'success';
                                $statusTone = match($comm->status) {
                                    'sent' => 'success',
                                    'draft' => 'warning',
                                    'failed' => 'danger',
                                    'queued' => 'info',
                                    default => 'neutral',
                                };
                            @endphp
                            <tr class="backend-table-row-hover cursor-pointer" onclick="window.location='{{ route('staff.communications.show', $comm) }}'">
                                <td><span class="text-gray-400 text-xs">{{ $comm->created_at->format('M j, g:i A') }}</span></td>
                                <td><x-backend.badge :tone="$directionTone">{{ $comm->direction === 'outbound' ? 'Sent' : 'Received' }}</x-backend.badge></td>
                                <td><span class="text-gray-300 text-xs">{{ ucfirst($comm->channel ?? 'email') }}</span></td>
                                <td><span class="text-white font-medium text-sm">{{ \Illuminate\Support\Str::limit($comm->subject ?? '(No subject)', 50) }}</span></td>
                                <td class="text-gray-400 text-xs">
                                    @if($comm->taxCase)
                                        {{ $comm->taxCase->case_number }}
                                    @elseif($comm->lead)
                                        Lead: {{ $comm->lead->first_name }} {{ $comm->lead->last_name }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><x-backend.badge :tone="$statusTone">{{ ucfirst($comm->status ?? 'draft') }}</x-backend.badge></td>
                                <td>
                                    @if($comm->ai_generated)
                                        <x-backend.badge tone="review">AI</x-backend.badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6">
                                    <x-backend.empty-state title="No communications yet." copy="Messages will appear here as the team interacts with clients." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($comms->hasPages())
                <div class="pt-4">{{ $comms->links() }}</div>
            @endif
        </x-backend.panel>
    </div>
</x-layouts.staff>
