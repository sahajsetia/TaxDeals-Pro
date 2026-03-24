<div class="portal-page">
    @php
        $userName = auth()->user()->first_name ?? auth()->user()->name;
        $caseStatusTones = [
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
            <p class="portal-page-kicker">Portal overview</p>
            <h1 class="portal-page-title">Welcome back, {{ $userName }}.</h1>
            <p class="portal-page-subtitle">Track active tax work, missing items, messages, and the next steps your team needs from you.</p>
        </div>

        <div class="portal-toolbar">
            <a href="{{ route('portal.uploads.index') }}" class="portal-button portal-button-primary" wire:navigate>Upload documents</a>
            <a href="{{ route('portal.checklist.index') }}" class="portal-button portal-button-secondary" wire:navigate>View checklist</a>
        </div>
    </div>

    <div wire:loading class="fixed inset-0 z-50 flex items-center justify-center bg-white/50 backdrop-blur-sm">
        <div class="h-10 w-10 animate-spin rounded-full border-4 border-slate-300 border-t-blue-600"></div>
    </div>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
        <x-portal.stat label="Active Cases" :value="$activeCases->count()">
            <x-slot:detail>Currently open matters in progress.</x-slot:detail>
        </x-portal.stat>

        <x-portal.stat label="Missing Items" :value="$missingItemsCount" :tone="$missingItemsCount > 0 ? 'warning' : 'neutral'">
            <x-slot:detail>{{ $missingItemsCount > 0 ? 'Documents still needed before work can continue.' : 'No required items are currently missing.' }}</x-slot:detail>
        </x-portal.stat>

        <x-portal.stat label="Questions Pending" :value="$unansweredQuestionsCount" :tone="$unansweredQuestionsCount > 0 ? 'review' : 'neutral'">
            <x-slot:detail>{{ $unansweredQuestionsCount > 0 ? 'Please answer these to avoid delays.' : 'No unanswered questions right now.' }}</x-slot:detail>
        </x-portal.stat>

        <x-portal.stat label="New Messages" :value="$unreadMessagesCount" :tone="$unreadMessagesCount > 0 ? 'success' : 'neutral'">
            <x-slot:detail>{{ $unreadMessagesCount > 0 ? 'Unread team updates are waiting for you.' : 'You are caught up on messages.' }}</x-slot:detail>
        </x-portal.stat>
    </div>

    <div class="grid gap-7 xl:grid-cols-[minmax(0,1.7fr)_minmax(320px,1fr)]">
        <x-portal.panel title="Your active cases" subtitle="Open engagements and their current progress.">
            <x-slot:actions>
                <a href="{{ route('portal.cases.index') }}" class="portal-button portal-button-ghost" wire:navigate>View all cases</a>
            </x-slot:actions>

            @forelse($activeCases as $case)
                <x-portal.queue-row :href="route('portal.cases.show', $case)" class="mb-3 last:mb-0" wire:navigate>
                    <x-slot:eyebrow>
                        <span class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-400">{{ $case->case_number }}</span>
                    </x-slot:eyebrow>
                    <x-slot:badges>
                        <x-portal.badge :tone="$caseStatusTones[$case->status] ?? 'neutral'">
                            {{ str_replace('_', ' ', ucfirst($case->status)) }}
                        </x-portal.badge>
                    </x-slot:badges>
                    <x-slot:title>{{ $case->serviceType->name ?? 'Tax Case' }}</x-slot:title>
                    <x-slot:meta>
                        {{ $case->assignedPreparer?->name ? 'Preparer: ' . $case->assignedPreparer->name : 'Your team is organizing this case now.' }}
                    </x-slot:meta>
                    <x-slot:detail>
                        <div class="mt-3">
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span>Progress</span>
                                <span>{{ $case->completion_percentage }}%</span>
                            </div>
                            <div class="portal-progress-track mt-2">
                                <div class="portal-progress-fill" style="width: {{ $case->completion_percentage }}%"></div>
                            </div>
                        </div>
                    </x-slot:detail>
                </x-portal.queue-row>
            @empty
                <x-portal.empty-state title="No active cases yet" copy="Your cases will appear here once your engagement begins." />
            @endforelse
        </x-portal.panel>

        <div class="space-y-7">
            <x-portal.panel title="Upcoming appointments" subtitle="Your next confirmed meetings.">
                <x-slot:actions>
                    <a href="{{ route('portal.bookings.index') }}" class="portal-button portal-button-ghost" wire:navigate>View all</a>
                </x-slot:actions>

                @forelse($upcomingBookings as $booking)
                    <x-portal.queue-row class="mb-3 last:mb-0" :interactive="false">
                        <x-slot:title>{{ $booking->type ?? 'Consultation' }}</x-slot:title>
                        <x-slot:meta>{{ $booking->scheduled_at->format('M j, Y \\a\\t g:i A') }}</x-slot:meta>
                        <x-slot:detail>
                            @if($booking->meeting_link)
                                <a href="{{ $booking->meeting_link }}" target="_blank" rel="noreferrer" class="text-[11px] font-medium text-blue-700 hover:text-blue-800">Join meeting</a>
                            @else
                                <span class="text-[11px] text-slate-500">Meeting details will appear here when available.</span>
                            @endif
                        </x-slot:detail>
                    </x-portal.queue-row>
                @empty
                    <x-portal.empty-state title="No upcoming appointments" copy="When a meeting is scheduled, it will appear here." />
                @endforelse
            </x-portal.panel>

            <x-portal.panel title="Quick actions" subtitle="The fastest ways to keep your case moving.">
                <div class="grid gap-3">
                    <a href="{{ route('portal.uploads.index') }}" class="portal-panel-subtle transition hover:border-blue-200 hover:bg-blue-50/70" wire:navigate>
                        <p class="text-sm font-semibold text-slate-900">Upload documents</p>
                        <p class="mt-1 text-xs text-slate-500">Send tax forms, IDs, and supporting files securely.</p>
                    </a>
                    <a href="{{ route('portal.questions.index') }}" class="portal-panel-subtle transition hover:border-indigo-200 hover:bg-indigo-50/60" wire:navigate>
                        <p class="text-sm font-semibold text-slate-900">Answer team questions</p>
                        <p class="mt-1 text-xs text-slate-500">Reply to outstanding clarifications so work stays on track.</p>
                    </a>
                    <a href="{{ route('portal.messages.index') }}" class="portal-panel-subtle transition hover:border-emerald-200 hover:bg-emerald-50/70" wire:navigate>
                        <p class="text-sm font-semibold text-slate-900">Open messages</p>
                        <p class="mt-1 text-xs text-slate-500">Review communications from your preparer and reply from the portal.</p>
                    </a>
                    @if(config('app.business_phone'))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('app.business_phone')) }}" class="portal-panel-subtle transition hover:border-slate-300 hover:bg-slate-100/80">
                            <p class="text-sm font-semibold text-slate-900">Call support</p>
                            <p class="mt-1 text-xs text-slate-500">{{ config('app.business_phone') }}</p>
                        </a>
                    @endif
                </div>
            </x-portal.panel>
        </div>
    </div>
</div>
