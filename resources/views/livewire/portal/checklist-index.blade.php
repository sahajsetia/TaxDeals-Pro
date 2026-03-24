<div class="portal-page">
    <div class="portal-page-header">
        <div>
            <p class="portal-page-kicker">Document checklist</p>
            <h1 class="portal-page-title">Checklist & uploads</h1>
            <p class="portal-page-subtitle">Track what is still needed, what you already uploaded, and what is awaiting staff confirmation.</p>
        </div>

        <div class="portal-toolbar">
            <a href="{{ route('portal.uploads.index') }}" class="portal-button portal-button-primary" wire:navigate>Upload documents</a>
        </div>
    </div>

    @if($missingItems->count() > 0)
        <x-portal.panel class="border-amber-200/80 bg-amber-50/80" title="{{ $missingItems->count() }} item(s) still needed" subtitle="These requested items are still blocking progress.">
            <div class="space-y-2">
                @foreach($missingItems as $item)
                    <div class="rounded-2xl border border-amber-200/80 bg-white/70 px-4 py-3">
                        <p class="text-sm font-semibold text-amber-900">{{ $item->label }}</p>
                        @if($item->description)
                            <p class="mt-1 text-xs text-amber-800">{{ $item->description }}</p>
                        @endif
                        <p class="mt-1 text-[11px] uppercase tracking-[0.14em] text-amber-600">{{ $item->checklist->taxCase->case_number }}</p>
                    </div>
                @endforeach
            </div>
        </x-portal.panel>
    @endif

    @forelse($checklists as $checklist)
        @php
            $percentage = $checklist->progress['percentage'] ?? 0;
            $bookkeepingSummary = $bookkeepingSummaries[$checklist->taxCase->id] ?? null;
            $isBookkeepingMonthly = $checklist->type === 'bookkeeping_monthly';
        @endphp

        <x-portal.panel class="mb-6" :title="$checklist->name" :subtitle="$checklist->taxCase->case_number . ' · ' . ($checklist->taxCase->serviceType->name ?? 'Tax Case')">
            <x-slot:meta>
                <x-portal.badge :tone="$percentage >= 100 ? 'success' : 'info'">{{ $percentage }}% complete</x-portal.badge>
            </x-slot:meta>

            @if($isBookkeepingMonthly)
                <div class="mb-4 rounded-[1.35rem] border border-blue-200/80 bg-blue-50/70 px-4 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-portal.badge tone="info">Bookkeeping month</x-portal.badge>
                        <p class="text-sm font-medium text-slate-900">{{ $bookkeepingSummary['period_label'] ?? 'Active period' }}</p>
                    </div>
                    <p class="mt-2 text-xs text-slate-600">
                        Missing required inputs: {{ $bookkeepingSummary['missing_required'] ?? 0 }}
                        @if(($bookkeepingSummary['required_total'] ?? 0) > 0)
                            · Received: {{ $bookkeepingSummary['completed_required'] ?? 0 }}/{{ $bookkeepingSummary['required_total'] }}
                        @endif
                    </p>
                </div>
            @endif

            <div class="portal-progress-track">
                <div class="portal-progress-fill" style="width: {{ $percentage }}%"></div>
            </div>

            <div class="mt-5 space-y-4">
                @foreach($checklist->items as $item)
                    @php
                        $guidance = $guidanceByItem[$item->id] ?? null;
                        $requestState = is_array($guidance['request_state'] ?? null) ? $guidance['request_state'] : [];
                    @endphp

                    <div class="rounded-2xl border border-slate-200 bg-slate-50/80 px-4 py-4">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 shrink-0">
                                @if($item->is_complete)
                                    <div class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                @else
                                    <div class="h-6 w-6 rounded-full border-2 border-amber-400 bg-white"></div>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900 {{ $item->is_complete ? 'line-through text-slate-400' : '' }}">{{ $item->label }}</p>

                                    @if($item->is_complete)
                                        <x-portal.badge tone="success">Confirmed received</x-portal.badge>
                                    @elseif(($guidance['status'] ?? null) === 'uploaded_awaiting_staff_review')
                                        <x-portal.badge tone="info">Uploaded, awaiting staff review</x-portal.badge>
                                    @elseif(($guidance['status'] ?? null) === 'resolved')
                                        <x-portal.badge tone="success">Resolved</x-portal.badge>
                                    @else
                                        <x-portal.badge tone="warning">Still needed</x-portal.badge>
                                    @endif
                                </div>

                                @if($guidance)
                                    <p class="mt-2 text-xs text-slate-600">{{ $guidance['message'] ?? '' }}</p>
                                    @if(!empty($guidance['period_label']) && $isBookkeepingMonthly)
                                        <p class="mt-1 text-xs font-medium text-blue-700">Period: {{ $guidance['period_label'] }}</p>
                                    @endif
                                    @if(!empty($guidance['suggested_document_name']))
                                        <p class="mt-1 text-xs font-medium text-blue-700">Detected upload: {{ $guidance['suggested_document_name'] }}</p>
                                    @endif
                                    @if(!empty($requestState))
                                        <p class="mt-1 text-xs text-slate-500">
                                            @if(!empty($requestState['requested_at']))
                                                Requested {{ \Illuminate\Support\Carbon::parse($requestState['requested_at'])->diffForHumans() }}
                                            @endif
                                            @if(!empty($requestState['reminder_count']))
                                                · {{ $requestState['reminder_count'] }} chase{{ $requestState['reminder_count'] === 1 ? '' : 's' }}
                                            @endif
                                        </p>
                                    @endif
                                @endif

                                @if($item->completedByDocument)
                                    <p class="mt-2 text-xs text-emerald-700">Uploaded: {{ $item->completedByDocument->original_filename }}</p>
                                @endif

                                @unless($item->is_complete)
                                    <div class="mt-4 rounded-2xl border border-slate-200 bg-white px-3 py-3">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <input type="file" wire:model="uploads.{{ $item->id }}" class="block text-xs text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100">

                                            @if(isset($uploads[$item->id]))
                                                <button wire:click="fulfillRequest({{ $item->id }})" class="portal-button portal-button-primary">
                                                    {{ $isBookkeepingMonthly ? 'Upload for review' : 'Upload file' }}
                                                </button>
                                            @endif
                                        </div>

                                        <div wire:loading wire:target="uploads.{{ $item->id }}" class="mt-2 text-xs font-medium text-blue-600">Reading file...</div>
                                        <div wire:loading wire:target="fulfillRequest({{ $item->id }})" class="mt-2 text-xs font-medium text-blue-600">Uploading to secure storage...</div>

                                        @if(session()->has('success_' . $item->id))
                                            <div class="mt-2 text-xs font-medium text-emerald-700">{{ session('success_' . $item->id) }}</div>
                                        @endif

                                        @error('uploads.' . $item->id)
                                            <div class="mt-2 text-xs font-medium text-red-600">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endunless
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-portal.panel>
    @empty
        <x-portal.empty-state title="No checklists yet" copy="Checklists will appear here once your case is being organized." />
    @endforelse
</div>
