<div class="portal-page">
    <div class="portal-page-header">
        <div>
            <p class="portal-page-kicker">Secure upload center</p>
            <h1 class="portal-page-title">Upload documents</h1>
            <p class="portal-page-subtitle">Send tax forms and supporting files securely. Your team will review them and match them to the right case.</p>
        </div>
    </div>

    @if($showSuccess)
        <x-portal.panel class="border-emerald-200/80 bg-emerald-50/80" title="Documents uploaded successfully" subtitle="Your files were received and queued for staff review.">
            <p class="text-sm text-emerald-900">You can continue uploading additional files or return to your checklist to see what is still needed.</p>
        </x-portal.panel>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,1fr)]">
        <x-portal.panel title="Send files" subtitle="Choose the case, optionally pick a document type, and upload one or more files.">
            <form wire:submit="submit" class="space-y-5">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Select case</label>
                    <select wire:model="selectedCaseId" class="portal-select w-full">
                        <option value="">Choose a case...</option>
                        @foreach($cases as $case)
                            <option value="{{ $case->id }}">{{ $case->case_number }} — {{ $case->serviceType->name ?? 'Tax Case' }}</option>
                        @endforeach
                    </select>
                    @error('selectedCaseId') <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>

                @if(($selectedCase?->serviceType->slug ?? null) === 'bookkeeping' && $bookkeepingSummary)
                    <div class="rounded-[1.35rem] border border-blue-200/80 bg-blue-50/70 px-4 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-portal.badge tone="info">Active bookkeeping period</x-portal.badge>
                            <p class="text-sm font-semibold text-slate-900">{{ $bookkeepingSummary['period_label'] ?? 'Current month' }}</p>
                        </div>
                        <p class="mt-2 text-xs text-slate-600">
                            Missing required inputs: {{ $bookkeepingSummary['missing_required'] ?? 0 }}
                            · Received: {{ $bookkeepingSummary['completed_required'] ?? 0 }}/{{ $bookkeepingSummary['required_total'] ?? 0 }}
                        </p>

                        @if(!empty($bookkeepingSummary['initialized']))
                            <div class="mt-4">
                                <label class="mb-2 block text-sm font-medium text-slate-700">Align upload to a bookkeeping request (optional)</label>
                                <select wire:model="selectedBookkeepingItemId" class="portal-select w-full">
                                    <option value="">General bookkeeping upload</option>
                                    @foreach(($bookkeepingSummary['items'] ?? []) as $item)
                                        @if(!empty($item['id']))
                                            <option value="{{ $item['id'] }}">
                                                {{ $item['label'] }}
                                                @if(!empty($item['is_complete']))
                                                    — already received
                                                @elseif(($item['portal_status'] ?? null) === 'uploaded_awaiting_review')
                                                    — uploaded, awaiting review
                                                @elseif(($item['portal_status'] ?? null) === 'resolved')
                                                    — resolved
                                                @else
                                                    — still needed
                                                @endif
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                <p class="mt-2 text-xs text-slate-500">Choose the matching monthly request when you know it. Staff will still review before marking it complete.</p>
                            </div>
                        @else
                            <p class="mt-4 text-xs text-slate-500">Your team has not synced a monthly bookkeeping checklist yet for this period. You can still upload bookkeeping files generally.</p>
                        @endif
                    </div>
                @endif

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Document category (optional)</label>
                    <select wire:model="categoryId" class="portal-select w-full">
                        <option value="">Auto-detect</option>
                        @foreach($categories as $group => $cats)
                            <optgroup label="{{ ucfirst(str_replace('_', ' ', $group)) }}">
                                @foreach($cats as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Files</label>
                    <div class="rounded-[1.4rem] border-2 border-dashed border-slate-300 bg-slate-50/80 px-6 py-10 text-center">
                        <svg class="mx-auto mb-3 h-10 w-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        <p class="text-sm font-medium text-slate-700">Drag and drop or browse your device</p>
                        <p class="mt-1 text-xs text-slate-500">PDF, JPG, PNG, DOC, XLS, CSV — up to 20MB each.</p>
                        <input type="file" wire:model="uploads" multiple class="mt-4 block w-full text-xs text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    @error('uploads.*') <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p> @enderror

                    @if(count($uploads) > 0)
                        <div class="mt-3 space-y-2">
                            @foreach($uploads as $file)
                                <div class="portal-panel-subtle flex items-center justify-between gap-3">
                                    <span class="truncate text-sm text-slate-700">{{ $file->getClientOriginalName() }}</span>
                                    <span class="shrink-0 text-xs text-slate-500">{{ number_format($file->getSize() / 1024, 0) }} KB</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Notes (optional)</label>
                    <textarea wire:model="notes" rows="3" class="portal-textarea w-full" placeholder="Add any context that helps your preparer understand these files."></textarea>
                </div>

                <button type="submit" class="portal-button portal-button-primary w-full justify-center" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">Upload documents</span>
                    <span wire:loading wire:target="submit">Uploading...</span>
                </button>
            </form>
        </x-portal.panel>

        <div class="space-y-6">
            <x-portal.panel title="Recent uploads" subtitle="The latest files you sent through the portal.">
                @forelse($recentUploads as $doc)
                    <x-portal.queue-row class="mb-3 last:mb-0" :interactive="false">
                        <x-slot:title>{{ $doc->original_filename }}</x-slot:title>
                        <x-slot:meta>{{ $doc->taxCase?->case_number ?? 'Unlinked case' }} · {{ $doc->created_at->diffForHumans() }}</x-slot:meta>
                        <x-slot:detail>
                            @if($doc->category)
                                <x-portal.badge tone="neutral">{{ $doc->category->name }}</x-portal.badge>
                            @else
                                <span class="text-[11px] text-slate-500">Pending category detection</span>
                            @endif
                        </x-slot:detail>
                    </x-portal.queue-row>
                @empty
                    <x-portal.empty-state title="No uploads yet" copy="Files you upload here will appear in this activity list." />
                @endforelse
            </x-portal.panel>

            <x-portal.panel title="Upload tips" subtitle="A few ways to help your team review files faster.">
                <div class="space-y-3 text-sm text-slate-600">
                    <div class="portal-panel-subtle">
                        Upload one document set at a time and choose the matching case whenever possible.
                    </div>
                    <div class="portal-panel-subtle">
                        Clear photos and complete PDFs help reduce review delays and follow-up questions.
                    </div>
                    <div class="portal-panel-subtle">
                        If you are unsure about the category, leave it on auto-detect and add a short note.
                    </div>
                </div>
            </x-portal.panel>
        </div>
    </div>
</div>
