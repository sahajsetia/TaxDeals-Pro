@php
    $comm = \App\Models\Communication::with(['taxCase', 'lead', 'sender', 'recipient'])->findOrFail(request()->route('communication'));
    $directionTone = $comm->direction === 'outbound' ? 'info' : 'success';
    $statusTone = match($comm->status) {
        'sent' => 'success',
        'draft' => 'warning',
        'failed' => 'danger',
        'queued' => 'info',
        default => 'neutral',
    };
@endphp
<x-layouts.staff>
    <div class="backend-page max-w-5xl">
        <a href="{{ route('staff.communications.index') }}" class="backend-button-ghost w-fit px-0 text-sm text-gray-400 hover:text-white">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Communications
        </a>

        <x-backend.panel :title="$comm->subject ?? '(No subject)'" subtitle="Message detail and linked lead/case context.">
            <x-slot:meta>
                <x-backend.badge :tone="$directionTone">{{ $comm->direction === 'outbound' ? 'Outbound' : 'Inbound' }}</x-backend.badge>
                <x-backend.badge :tone="$statusTone">{{ ucfirst($comm->status ?? 'draft') }}</x-backend.badge>
                <x-backend.badge>{{ ucfirst($comm->channel ?? 'email') }}</x-backend.badge>
                @if($comm->ai_generated)
                    <x-backend.badge tone="review">AI Generated</x-backend.badge>
                @endif
            </x-slot:meta>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="backend-panel-subtle">
                    <span class="text-gray-500">From:</span>
                    <span class="text-gray-300 ml-2">{{ $comm->sender->name ?? 'System' }}</span>
                </div>
                <div class="backend-panel-subtle">
                    <span class="text-gray-500">To:</span>
                    <span class="text-gray-300 ml-2">{{ $comm->recipient->name ?? '—' }}</span>
                </div>
                <div class="backend-panel-subtle">
                    <span class="text-gray-500">Date:</span>
                    <span class="text-gray-300 ml-2">{{ ($comm->sent_at ?? $comm->created_at)->format('M j, Y g:i A') }}</span>
                </div>
                <div class="backend-panel-subtle">
                    <span class="text-gray-500">Status:</span>
                    <span class="text-gray-300 ml-2">{{ ucfirst($comm->status ?? 'draft') }}</span>
                </div>
                @if($comm->taxCase)
                    <div class="backend-panel-subtle">
                        <span class="text-gray-500">Case:</span>
                        <a href="{{ route('staff.cases.show', $comm->taxCase) }}" class="text-blue-400 hover:text-blue-300 ml-2">{{ $comm->taxCase->case_number }}</a>
                    </div>
                @endif
                @if($comm->lead)
                    <div class="backend-panel-subtle">
                        <span class="text-gray-500">Lead:</span>
                        <a href="{{ route('staff.leads.show', $comm->lead) }}" class="text-blue-400 hover:text-blue-300 ml-2">{{ $comm->lead->first_name }} {{ $comm->lead->last_name }}</a>
                    </div>
                @endif
            </div>

            <div class="backend-panel-subtle">
                <div class="prose prose-invert prose-sm max-w-none text-gray-300 leading-relaxed">
                    {!! nl2br(e($comm->body ?? 'No message body.')) !!}
                </div>
            </div>
        </x-backend.panel>
    </div>
</x-layouts.staff>
