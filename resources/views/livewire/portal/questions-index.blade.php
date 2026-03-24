<div class="portal-page">
    <div class="portal-page-header">
        <div>
            <p class="portal-page-kicker">Questions</p>
            <h1 class="portal-page-title">Questions & answers</h1>
            <p class="portal-page-subtitle">Answer outstanding questions so your team has the information needed to keep preparing your return.</p>
        </div>
    </div>

    @if($unanswered->count() > 0)
        <x-portal.panel class="border-amber-200/80 bg-amber-50/70" :title="'Pending questions (' . $unanswered->count() . ')'" subtitle="These are still waiting on your response.">
            <div class="space-y-4">
                @foreach($unanswered as $question)
                    <div class="rounded-2xl border border-amber-200/80 bg-white px-5 py-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $question->question }}</p>
                                @if($question->context)
                                    <p class="mt-1 text-xs text-slate-600">{{ $question->context }}</p>
                                @endif
                                <p class="mt-1 text-[11px] uppercase tracking-[0.14em] text-amber-600">{{ $question->taxCase->case_number ?? '' }} · Asked {{ $question->created_at->diffForHumans() }}</p>

                                <div class="mt-4">
                                    <textarea wire:model="answers.{{ $question->id }}" rows="3" class="portal-textarea w-full" placeholder="Type your answer here..."></textarea>
                                    @error("answers.{$question->id}") <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                    <button wire:click="submitAnswer({{ $question->id }})" class="portal-button portal-button-primary mt-3">Submit answer</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-portal.panel>
    @endif

    <x-portal.panel title="Previously answered" subtitle="A recent history of clarifications you already sent.">
        @forelse($answered as $question)
            <div class="mb-3 rounded-2xl border border-slate-200 bg-slate-50/80 px-5 py-5 last:mb-0">
                <div class="flex items-start gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900">{{ $question->question }}</p>

                        @foreach($question->answers as $answer)
                            <div class="mt-3 rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                <p class="text-sm text-slate-700">{{ $answer->answer }}</p>
                                <p class="mt-1 text-xs text-slate-500">Answered {{ $answer->created_at->diffForHumans() }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            @if($unanswered->count() === 0)
                <x-portal.empty-state title="No questions yet" copy="If your team needs clarification, questions will appear here." />
            @endif
        @endforelse
    </x-portal.panel>
</div>
