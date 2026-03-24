@php
    $run = \App\Models\AiRun::with(['taxCase', 'lead', 'triggeredBy'])->findOrFail(request()->route('aiRun'));
@endphp
<x-layouts.staff>
    <div class="backend-page max-w-5xl">
        <a href="{{ route('staff.ai-runs.index') }}" class="inline-flex items-center gap-1 text-sm backend-muted transition hover:text-white" wire:navigate>
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to AI Operations
        </a>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Intelligence</p>
                <h1 class="backend-page-title">AI Run: {{ str_replace('_', ' ', ucfirst($run->agent_type)) }}</h1>
                <p class="backend-page-subtitle">Execution detail, provenance, and structured input/output for this AI run.</p>
            </div>
            @php
                $statusTone = match($run->status) {
                    'completed' => 'success',
                    'running' => 'info',
                    'failed' => 'danger',
                    default => 'neutral',
                };
            @endphp
            <div class="backend-toolbar">
                <x-backend.badge :tone="$statusTone">{{ ucfirst($run->status) }}</x-backend.badge>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="backend-stat">
                <p class="backend-stat-label">Agent Type</p>
                <p class="backend-stat-value text-lg">{{ str_replace('_', ' ', ucfirst($run->agent_type)) }}</p>
            </div>
            <div class="backend-stat">
                <p class="backend-stat-label">Duration</p>
                <p class="backend-stat-value text-lg">{{ $run->duration_ms ? number_format($run->duration_ms) . 'ms' : '—' }}</p>
            </div>
            <div class="backend-stat">
                <p class="backend-stat-label">Tokens Used</p>
                <p class="backend-stat-value text-lg">{{ $run->tokens_used ? number_format($run->tokens_used) : '—' }}</p>
            </div>
            <div class="backend-stat">
                <p class="backend-stat-label">Triggered By</p>
                <p class="backend-stat-value text-lg">{{ $run->triggeredBy->name ?? 'System' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @if($run->taxCase)
                <x-backend.panel title="Case Context">
                    <a href="{{ route('staff.cases.show', $run->taxCase) }}" class="text-sm font-medium text-blue-300 hover:text-blue-200" wire:navigate>{{ $run->taxCase->case_number }}</a>
                </x-backend.panel>
            @endif
            @if($run->lead)
                <x-backend.panel title="Lead Context">
                    <a href="{{ route('staff.leads.show', $run->lead) }}" class="text-sm font-medium text-blue-300 hover:text-blue-200" wire:navigate>{{ $run->lead->first_name }} {{ $run->lead->last_name }}</a>
                </x-backend.panel>
            @endif
        </div>

        @if($run->status === 'failed' && $run->error_message)
            <x-backend.panel title="Error">
                <pre class="whitespace-pre-wrap rounded-2xl border border-red-500/30 bg-red-950/20 p-4 text-sm font-mono text-red-200">{{ $run->error_message }}</pre>
            </x-backend.panel>
        @endif

        @if($run->input_data)
            <x-backend.panel title="Input Data">
                <pre class="max-h-96 overflow-y-auto rounded-2xl border border-slate-700 bg-slate-950/70 p-4 text-sm font-mono text-slate-300">{{ json_encode($run->input_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </x-backend.panel>
        @endif

        @if($run->output_data)
            <x-backend.panel title="Output Data">
                <pre class="max-h-96 overflow-y-auto rounded-2xl border border-slate-700 bg-slate-950/70 p-4 text-sm font-mono text-slate-300">{{ json_encode($run->output_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </x-backend.panel>
        @endif

        <p class="text-xs backend-muted">Created: {{ $run->created_at->format('M j, Y g:i:s A') }} &middot; UUID: {{ $run->uuid }}</p>
    </div>
</x-layouts.staff>
