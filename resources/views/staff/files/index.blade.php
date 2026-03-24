<x-layouts.staff>
    <div
        class="backend-page space-y-6"
        x-data="{
            uploadCaseId: @js((string) ($filters['case_id'] ?? '')),
            replaceOptions: @js($replaceOptionsByCase),
        }">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-backend.stat label="Archived Files" :value="number_format($stats['total'])" tone="info">
                <x-slot:detail>Current filtered archive volume.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Awaiting Review" :value="number_format($stats['awaiting_review'])" tone="warning">
                <x-slot:detail>Uploads that still need staff review or verification.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Manual Imports" :value="number_format($stats['manual_imports'])" tone="neutral">
                <x-slot:detail>Files manually brought in from staff channels.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Duplicate Flags" :value="number_format($stats['duplicates_flagged'])" tone="danger">
                <x-slot:detail>Likely duplicate files identified inside the same case.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Version Replacements" :value="number_format($stats['version_replacements'])" tone="success">
                <x-slot:detail>Files explicitly marked as newer replacement versions.</x-slot:detail>
            </x-backend.stat>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(360px,0.95fr)_minmax(0,1.45fr)]">
            <x-backend.panel title="Manual Intake Upload" subtitle="Bring in files from WhatsApp, email, or staff desktops and attach them to the right client service context.">
                <form method="POST" action="{{ route('staff.files.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Target Case</label>
                        <select name="case_id" class="backend-select" x-model="uploadCaseId" required>
                            <option value="">Choose a client case...</option>
                            @foreach($cases as $case)
                                <option value="{{ $case->id }}" @selected((string) old('case_id', $filters['case_id']) === (string) $case->id)>
                                    {{ $case->client?->name ?? 'Unknown client' }} · {{ $case->case_number }} · {{ $case->serviceType?->name ?? 'Service' }}
                                </option>
                            @endforeach
                        </select>
                        @error('case_id') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Source</label>
                            <select name="source_type" class="backend-select" required>
                                @foreach($sourceOptions as $key => $option)
                                    <option value="{{ $key }}" @selected(old('source_type', 'staff_manual') === $key)>{{ $option['label'] }}</option>
                                @endforeach
                            </select>
                            @error('source_type') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Source Detail</label>
                            <input type="text" name="source_detail" value="{{ old('source_detail') }}" class="backend-input" placeholder="WhatsApp from owner, manual email thread, etc.">
                            @error('source_detail') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Document Category</label>
                        <select name="category_id" class="backend-select">
                            <option value="">Let the review pipeline classify it</option>
                            @foreach($categories as $group => $groupCategories)
                                <optgroup label="{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $group)) }}">
                                    @foreach($groupCategories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('category_id') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="uploadCaseId && replaceOptions[uploadCaseId] && replaceOptions[uploadCaseId].length" x-cloak>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Replacement Version Of</label>
                        <select name="replace_document_id" class="backend-select">
                            <option value="">Keep as a separate archive item</option>
                            <template x-for="item in (replaceOptions[uploadCaseId] || [])" :key="item.id">
                                <option :value="item.id" x-text="item.label + ' · ' + item.created_at"></option>
                            </template>
                        </select>
                        <p class="mt-2 text-xs text-gray-500">Use this when the new file is replacing an older archive version. The prior file stays preserved and the new upload is versioned.</p>
                        @error('replace_document_id') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Files</label>
                        <input type="file" name="files[]" multiple class="backend-input file:mr-4 file:rounded-full file:border-0 file:bg-blue-500/10 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-blue-200 hover:file:bg-blue-500/20">
                        <p class="mt-2 text-xs text-gray-500">PDF, image, Office, CSV, and TXT files up to 20MB each. The standard extraction and classification pipeline starts immediately after upload.</p>
                        @error('files') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                        @error('files.*') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Staff Note</label>
                        <textarea name="notes" rows="4" class="backend-textarea" placeholder="Context for the file manager and the review team.">{{ old('notes') }}</textarea>
                        @error('notes') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-cyan-800/40 bg-cyan-950/20 px-4 py-3 text-sm text-cyan-100">
                        <p class="font-semibold text-white">Assistive routing behavior</p>
                        <p class="mt-1 text-xs text-cyan-100/80">Manual uploads inherit the selected client case, then run through extraction, AI classification, and field-candidate jobs. Hints remain assistive only; nothing auto-routes silently.</p>
                    </div>

                    <button type="submit" class="backend-button-primary w-full justify-center">
                        Upload Into Client Archive
                    </button>
                </form>
            </x-backend.panel>

            <div class="space-y-6">
                <x-backend.panel title="Archive Filters" subtitle="Narrow the archive by client, case, service, source, or current review state.">
                    <form method="GET" action="{{ route('staff.files.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <div class="md:col-span-2 xl:col-span-3">
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Search</label>
                            <input type="text" name="search" value="{{ $filters['search'] }}" class="backend-input" placeholder="Filename, case number, client, uploader, or classification">
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Client</label>
                            <select name="client_id" class="backend-select">
                                <option value="">All clients</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" @selected((string) $filters['client_id'] === (string) $client->id)>
                                        {{ $client->name }}{{ $client->email ? ' · ' . $client->email : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Case</label>
                            <select name="case_id" class="backend-select">
                                <option value="">All cases</option>
                                @foreach($cases as $case)
                                    <option value="{{ $case->id }}" @selected((string) $filters['case_id'] === (string) $case->id)>
                                        {{ $case->case_number }} · {{ $case->serviceType?->name ?? 'Service' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Service</label>
                            <select name="service_type_id" class="backend-select">
                                <option value="">All services</option>
                                @foreach($serviceTypes as $serviceType)
                                    <option value="{{ $serviceType->id }}" @selected((string) $filters['service_type_id'] === (string) $serviceType->id)>{{ $serviceType->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Source</label>
                            <select name="source_type" class="backend-select">
                                <option value="">All sources</option>
                                @foreach($sourceOptions as $key => $option)
                                    <option value="{{ $key }}" @selected($filters['source_type'] === $key)>{{ $option['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Status</label>
                            <select name="status" class="backend-select">
                                <option value="">All statuses</option>
                                @foreach($statusOptions as $key => $label)
                                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2 xl:col-span-3 flex flex-wrap items-center gap-3">
                            <button type="submit" class="backend-button-primary">Apply Filters</button>
                            <a href="{{ route('staff.files.index') }}" class="backend-button-ghost">Clear</a>
                        </div>
                    </form>
                </x-backend.panel>

                <x-backend.panel title="Client Archive" subtitle="Every document keeps source, upload actor, case linkage, and version context together.">
                    @if($documents->count() > 0)
                        <div class="space-y-3">
                            @foreach($documents as $document)
                                @php
                                    $extraction = $document->getExtractionPayload()['extraction'] ?? [];
                                    $sourceDetail = data_get($document->metadata, 'source_detail');
                                @endphp
                                <div class="rounded-3xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.58)] px-5 py-4">
                                    <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                                        <div class="min-w-0 space-y-3">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-sm font-semibold text-white">{{ $document->original_filename }}</p>
                                                    <x-backend.badge :tone="$document->source_tone">{{ $document->source_label_text }}</x-backend.badge>
                                                    <x-backend.badge tone="{{ $document->status === 'verified' ? 'success' : ($document->status === 'rejected' ? 'danger' : 'warning') }}">
                                                        {{ \Illuminate\Support\Str::headline($document->status) }}
                                                    </x-backend.badge>
                                                    @if($document->is_superseded)
                                                        <x-backend.badge tone="warning">Superseded</x-backend.badge>
                                                    @endif
                                                </div>
                                                <p class="mt-1 text-xs text-gray-400">
                                                    {{ $document->taxCase?->client?->name ?? 'Unknown client' }}
                                                    · {{ $document->taxCase?->case_number ?? 'No case' }}
                                                    · {{ $document->taxCase?->serviceType?->name ?? 'No service' }}
                                                    · uploaded {{ $document->created_at->diffForHumans() }}
                                                    @if($document->uploader)
                                                        · by {{ $document->uploader->name }}
                                                    @endif
                                                </p>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                @if($document->category)
                                                    <x-backend.badge tone="neutral">{{ $document->category->name }}</x-backend.badge>
                                                @endif
                                                @if($document->ai_classification)
                                                    <x-backend.badge tone="ai">
                                                        AI: {{ strtoupper($document->ai_classification) }}
                                                        @if($document->ai_confidence)
                                                            · {{ number_format((float) $document->ai_confidence * 100, 0) }}%
                                                        @endif
                                                    </x-backend.badge>
                                                @else
                                                    <x-backend.badge tone="info">AI assist {{ \Illuminate\Support\Str::headline($extraction['status'] ?? 'queued') }}</x-backend.badge>
                                                @endif
                                                <span class="text-gray-500">{{ $document->file_size_formatted }}</span>
                                                @if($document->version > 1)
                                                    <x-backend.badge tone="success">Version {{ $document->version }}</x-backend.badge>
                                                @endif
                                                @if($document->duplicateOfDocument)
                                                    <x-backend.badge tone="danger">Likely duplicate of #{{ $document->duplicateOfDocument->id }}</x-backend.badge>
                                                @endif
                                                @if($document->replacedDocument)
                                                    <x-backend.badge tone="warning">Replaces v{{ $document->replacedDocument->version }}</x-backend.badge>
                                                @endif
                                            </div>

                                            @if($document->notes || $sourceDetail || data_get($document->metadata, 'assistive.filename_hint'))
                                                <div class="space-y-1 text-xs text-gray-400">
                                                    @if($sourceDetail)
                                                        <p><span class="font-semibold text-gray-200">Source detail:</span> {{ $sourceDetail }}</p>
                                                    @endif
                                                    @if($document->notes)
                                                        <p><span class="font-semibold text-gray-200">Staff note:</span> {{ $document->notes }}</p>
                                                    @endif
                                                    @if(data_get($document->metadata, 'assistive.filename_hint'))
                                                        <p><span class="font-semibold text-cyan-200">Routing hint:</span> {{ data_get($document->metadata, 'assistive.filename_hint') }}</p>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <div class="flex shrink-0 flex-wrap gap-2">
                                            <a href="{{ route('staff.cases.show', $document->taxCase) }}#documents" class="backend-button-secondary" wire:navigate>Open Case</a>
                                            <a href="{{ route('staff.files.download', $document) }}" class="backend-button-ghost">Download</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-5">
                            {{ $documents->links() }}
                        </div>
                    @else
                        <x-backend.empty-state title="No files in this archive view" copy="Adjust the filters or add a manual upload to start building the centralized client document archive." />
                    @endif
                </x-backend.panel>
            </div>
        </div>
    </div>
</x-layouts.staff>
