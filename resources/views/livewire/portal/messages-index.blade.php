<div class="portal-page">
    <div class="portal-page-header">
        <div>
            <p class="portal-page-kicker">Messages</p>
            <h1 class="portal-page-title">Your team updates</h1>
            <p class="portal-page-subtitle">Review recent communications from your tax team and jump into the related case when needed.</p>
        </div>
    </div>

    <x-portal.panel title="Recent messages" subtitle="Unread messages are highlighted until you open them.">
        @forelse($messages as $message)
            <div class="mb-3 last:mb-0">
                <div class="portal-panel-subtle {{ !$message->read_at ? 'border-blue-200 bg-blue-50/60' : '' }}"
                    @if(!$message->read_at) wire:click="markAsRead({{ $message->id }})" @endif>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if(!$message->read_at)
                                    <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                                @endif
                                <p class="text-sm font-semibold text-slate-900">{{ $message->subject ?? 'Message' }}</p>
                                @if($message->channel)
                                    <x-portal.badge tone="neutral">{{ ucfirst($message->channel) }}</x-portal.badge>
                                @endif
                            </div>

                            @if($message->sender)
                                <p class="mt-1 text-xs text-slate-500">From {{ $message->sender->name }}</p>
                            @endif

                            <div class="mt-3 text-sm leading-relaxed text-slate-700">
                                {{ Str::limit($message->body, 300) }}
                            </div>
                        </div>

                        <div class="shrink-0 text-xs text-slate-400">
                            {{ $message->created_at->diffForHumans() }}
                        </div>
                    </div>

                    @if($message->taxCase)
                        <div class="mt-3 border-t border-slate-200 pt-3">
                            <a href="{{ route('portal.cases.show', $message->taxCase) }}" class="text-xs font-medium text-blue-700 hover:text-blue-800" wire:navigate>
                                View case {{ $message->taxCase->case_number }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <x-portal.empty-state title="No messages yet" copy="Messages from your tax team will appear here." />
        @endforelse
    </x-portal.panel>
</div>
