<div class="portal-page">
    @php
        $statusTones = [
            'intake' => 'neutral',
            'documents_pending' => 'warning',
            'organizing' => 'info',
            'in_preparation' => 'review',
            'in_review' => 'ai',
            'client_review' => 'info',
            'approved' => 'success',
            'filed' => 'success',
            'completed' => 'success',
        ];
    @endphp

    <div class="portal-page-header">
        <div>
            <p class="portal-page-kicker">Case detail</p>
            <h1 class="portal-page-title">{{ $taxCase->serviceType->name ?? 'Tax Case' }}</h1>
            <p class="portal-page-subtitle">
                <span class="font-mono">{{ $taxCase->case_number }}</span>
                @if($taxCase->tax_year)
                    · Tax year {{ $taxCase->tax_year }}
                @endif
            </p>
        </div>

        <div class="portal-toolbar">
            <x-portal.badge :tone="$statusTones[$taxCase->status] ?? 'neutral'">
                {{ str_replace('_', ' ', ucfirst($taxCase->status)) }}
            </x-portal.badge>
            <a href="{{ route('portal.uploads.index') }}" class="portal-button portal-button-primary" wire:navigate>Upload documents</a>
        </div>
    </div>

    @if($taxCase->engagement_fee > 0)
        @php
            $billingTone = $taxCase->payment_status === 'paid'
                ? 'success'
                : ($taxCase->payment_status === 'waived' ? 'neutral' : 'danger');
        @endphp

        <x-portal.panel class="{{ $taxCase->payment_status === 'paid' ? 'border-emerald-200/80 bg-emerald-50/70' : ($taxCase->payment_status === 'waived' ? 'border-slate-200' : 'border-red-200/80 bg-red-50/70') }}"
            :title="$taxCase->payment_status === 'paid' ? 'Paid in full' : ($taxCase->payment_status === 'waived' ? 'Fee waived' : 'Balance due: $' . number_format($taxCase->engagement_fee, 2))"
            :subtitle="$taxCase->payment_status === 'paid'
                ? 'Your engagement fee has been securely received.'
                : ($taxCase->payment_status === 'waived'
                    ? 'Your engagement fee has been waived.'
                    : 'Please contact your preparer to process payment securely.')">
            <x-slot:meta>
                <x-portal.badge :tone="$billingTone">{{ ucfirst($taxCase->payment_status) }}</x-portal.badge>
            </x-slot:meta>
            @if($taxCase->payment_status !== 'paid' && $taxCase->payment_status !== 'waived')
                <p class="text-sm text-red-800">Engagement fee: ${{ number_format($taxCase->engagement_fee, 2) }}</p>
            @endif
        </x-portal.panel>
    @endif

    <x-portal.panel title="Case progress" subtitle="Recent movement on this engagement.">
        <x-slot:meta>
            <x-portal.badge tone="info">{{ $taxCase->completion_percentage }}% complete</x-portal.badge>
        </x-slot:meta>

        <div class="portal-progress-track">
            <div class="portal-progress-fill" style="width: {{ $taxCase->completion_percentage }}%"></div>
        </div>

        <div class="mt-5 space-y-3">
            @forelse($taxCase->statusHistory->sortByDesc('created_at')->take(5) as $history)
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <p class="text-sm text-slate-700">
                        Status changed to <span class="font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($history->to_status)) }}</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">{{ $history->created_at->diffForHumans() }}</p>
                    @if($history->notes)
                        <p class="mt-1 text-xs text-slate-600">{{ $history->notes }}</p>
                    @endif
                </div>
            @empty
                <x-portal.empty-state title="No recent status changes" copy="Updates will appear here as work progresses." />
            @endforelse
        </div>
    </x-portal.panel>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        @if(($taxCase->serviceType->slug ?? null) === 'bookkeeping')
            @php
                $caseMeta = is_array($taxCase->metadata ?? null) ? $taxCase->metadata : [];
                $bookkeepingMeta = is_array($caseMeta['bookkeeping'] ?? null) ? $caseMeta['bookkeeping'] : [];
                $periodLabel = $bookkeepingMeta['service_period_label'] ?? $bookkeepingMeta['period_label'] ?? 'Current month';
                $dueDate = $bookkeepingMeta['due_date'] ?? $bookkeepingMeta['close_due_date'] ?? null;
            @endphp
            <x-portal.panel title="Bookkeeping month" subtitle="The active monthly bookkeeping cycle your team is currently working through.">
                <div class="space-y-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">{{ $periodLabel }}</p>
                        <p class="mt-1 text-xs text-slate-500">Use the checklist and upload center to send monthly inputs for this bookkeeping period.</p>
                    </div>
                    @if($dueDate)
                        <p class="text-sm text-slate-700">Close due date: {{ \Illuminate\Support\Carbon::parse($dueDate)->format('M j, Y') }}</p>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('portal.checklist.index') }}" class="portal-button portal-button-secondary" wire:navigate>View monthly requests</a>
                        <a href="{{ route('portal.uploads.index') }}" class="portal-button portal-button-primary" wire:navigate>Upload monthly inputs</a>
                    </div>
                </div>
            </x-portal.panel>
        @endif

        <x-portal.panel title="Case details" subtitle="Basic information about your engagement.">
            <dl class="space-y-4">
                @if($taxCase->assignedPreparer)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-sm text-slate-500">Preparer</dt>
                        <dd class="text-sm font-medium text-slate-900">{{ $taxCase->assignedPreparer->name }}</dd>
                    </div>
                @endif
                @if($taxCase->assignedReviewer)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-sm text-slate-500">Reviewer</dt>
                        <dd class="text-sm font-medium text-slate-900">{{ $taxCase->assignedReviewer->name }}</dd>
                    </div>
                @endif
                @if($taxCase->filing_deadline)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-sm text-slate-500">Filing deadline</dt>
                        <dd class="text-sm font-medium text-slate-900">{{ $taxCase->filing_deadline->format('M j, Y') }}</dd>
                    </div>
                @endif
                @if($taxCase->engagement_fee)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-sm text-slate-500">Engagement fee</dt>
                        <dd class="text-sm font-medium text-slate-900">${{ number_format($taxCase->engagement_fee, 2) }}</dd>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-slate-500">Created</dt>
                    <dd class="text-sm font-medium text-slate-900">{{ $taxCase->created_at->format('M j, Y') }}</dd>
                </div>
            </dl>
        </x-portal.panel>

        <x-portal.panel :title="'Documents (' . $taxCase->documents->count() . ')'" subtitle="Recent files attached to this case.">
            <x-slot:actions>
                <a href="{{ route('portal.uploads.index') }}" class="portal-button portal-button-ghost" wire:navigate>Upload</a>
            </x-slot:actions>

            @forelse($taxCase->documents->take(5) as $doc)
                <x-portal.queue-row class="mb-3 last:mb-0" :interactive="false">
                    <x-slot:title>{{ $doc->original_filename }}</x-slot:title>
                    <x-slot:meta>{{ $doc->created_at->diffForHumans() }}</x-slot:meta>
                    <x-slot:detail>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($doc->category)
                                <x-portal.badge tone="neutral">{{ $doc->category->name }}</x-portal.badge>
                            @endif
                            <span class="text-[11px] text-slate-500">{{ $doc->file_size_formatted }}</span>
                        </div>
                    </x-slot:detail>
                </x-portal.queue-row>
            @empty
                <x-portal.empty-state title="No documents uploaded yet" copy="Use the upload center to securely send files for this case." />
            @endforelse
        </x-portal.panel>

        <x-portal.panel class="xl:col-span-2" title="Messages with your preparer" subtitle="Questions, updates, and replies for this case.">
            <div class="max-h-[32rem] space-y-4 overflow-y-auto pr-2">
                @forelse($taxCase->communications->sortBy('created_at') as $msg)
                    @if($msg->direction === 'outbound')
                        <div class="flex flex-col items-start">
                            <span class="mb-1 text-xs text-slate-500">{{ $msg->sender->name ?? 'Preparer' }} · {{ $msg->created_at->format('M j g:iA') }}</span>
                            <div class="portal-message-in max-w-[88%]">
                                {{ $msg->body }}
                            </div>
                        </div>
                    @else
                        <div class="flex flex-col items-end">
                            <span class="mb-1 text-xs text-slate-500">You · {{ $msg->created_at->format('M j g:iA') }}</span>
                            <div class="portal-message-out max-w-[88%]">
                                {{ $msg->body }}
                            </div>
                        </div>
                    @endif
                @empty
                    <x-portal.empty-state title="No messages yet" copy="Start the conversation here if you need anything from your preparer." />
                @endforelse
            </div>

            <div class="mt-5 border-t border-slate-200 pt-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <textarea wire:model.defer="newMessageBody" rows="3" class="portal-textarea flex-1" placeholder="Type a message to your preparer..."></textarea>
                    <button wire:click="sendMessage" class="portal-button portal-button-primary justify-center sm:self-end">Send</button>
                </div>
            </div>
        </x-portal.panel>

        @foreach($taxCase->checklists as $checklist)
            @php
                $checklistPercentage = $checklist->progress['percentage'] ?? 0;
            @endphp

            <x-portal.panel class="xl:col-span-2" :title="$checklist->name" subtitle="Requested items and completion status for this case.">
                <x-slot:meta>
                    <x-portal.badge :tone="$checklistPercentage >= 100 ? 'success' : 'info'">{{ $checklistPercentage }}% complete</x-portal.badge>
                </x-slot:meta>

                <div class="portal-progress-track">
                    <div class="portal-progress-fill" style="width: {{ $checklistPercentage }}%"></div>
                </div>

                <div class="mt-5 space-y-3">
                    @foreach($checklist->items as $item)
                        <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <div class="mt-0.5 shrink-0">
                                @if($item->is_complete)
                                    <div class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                @else
                                    <div class="h-6 w-6 rounded-full border-2 border-slate-300 bg-white"></div>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-medium {{ $item->is_complete ? 'text-slate-400 line-through' : 'text-slate-800' }}">{{ $item->label }}</p>
                                    <x-portal.badge :tone="$item->is_complete ? 'success' : 'warning'">
                                        {{ $item->is_complete ? 'Received' : 'Pending' }}
                                    </x-portal.badge>
                                </div>

                                @if($item->description)
                                    <p class="mt-1 text-xs text-slate-500">{{ $item->description }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-portal.panel>
        @endforeach
    </div>
</div>
