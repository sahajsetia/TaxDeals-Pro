<x-layouts.staff>
    <div class="backend-page space-y-6">
        <a href="{{ route('staff.clients.index') }}" class="backend-button-ghost w-fit px-0 text-sm text-gray-400 hover:text-white" wire:navigate>
            <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Clients
        </a>

        <div class="backend-page-header">
            <div>
                <p class="backend-page-kicker">Client account</p>
                <h1 class="backend-page-title mt-1">{{ $client->name }}</h1>
                <p class="backend-page-subtitle mt-2">
                    {{ $client->email }}
                    @if($client->phone)
                        · {{ $client->phone }}
                    @endif
                    @if($client->organization)
                        · {{ $client->organization->name }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-backend.badge :tone="$client->portal_onboarded ? 'success' : 'warning'">
                    {{ $client->portal_onboarded ? 'Portal Active' : 'Portal Pending' }}
                </x-backend.badge>
                <x-backend.badge tone="neutral">{{ $client->roles->pluck('name')->join(', ') ?: 'Client' }}</x-backend.badge>
                <a href="{{ route('staff.files.index', ['client_id' => $client->id]) }}" class="backend-button-secondary" wire:navigate>Open File Hub</a>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-backend.stat label="Linked Cases" :value="number_format($stats['total_cases'])" tone="info">
                <x-slot:detail>{{ $stats['active_services'] }} active service relationship(s).</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Archive Documents" :value="number_format($stats['documents'])" tone="review">
                <x-slot:detail>{{ $stats['awaiting_review_documents'] }} still awaiting review.</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Open Missing Items" :value="number_format($stats['open_missing_items'])" tone="warning">
                <x-slot:detail>{{ $stats['unanswered_questions'] }} unanswered portal question(s).</x-slot:detail>
            </x-backend.stat>
            <x-backend.stat label="Communication Load" :value="number_format($stats['communications'])" tone="success">
                <x-slot:detail>{{ $stats['awaiting_staff_reply'] }} inbound replies awaiting staff follow-through.</x-slot:detail>
            </x-backend.stat>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.45fr)_380px]">
            <div class="space-y-6">
                <x-backend.panel title="Assistive Account Summary" subtitle="Rule-backed account view using current services, archive history, missing items, and message state.">
                    <div class="rounded-3xl border border-cyan-800/40 bg-cyan-950/20 px-5 py-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-backend.badge tone="ai">Assistive</x-backend.badge>
                            <p class="text-sm font-semibold text-white">{{ $summary['headline'] }}</p>
                        </div>

                        <div class="mt-4 grid gap-3 md:grid-cols-3">
                            @foreach($summary['signals'] as $signal)
                                <x-backend.stat :label="$signal['label']" :value="$signal['value']" :tone="$signal['tone']" />
                            @endforeach
                        </div>

                        <div class="mt-4 space-y-2 text-sm text-cyan-50/90">
                            @foreach($summary['bullets'] as $bullet)
                                <div class="rounded-2xl border border-cyan-800/30 bg-slate-950/20 px-4 py-3">{{ $bullet }}</div>
                            @endforeach
                        </div>
                    </div>
                </x-backend.panel>

                <x-backend.panel title="Service Relationships" subtitle="Every active or historical case linked to this client account, including staffing and current service status.">
                    @if($serviceGroups->isNotEmpty())
                        <div class="mb-5 grid gap-3 md:grid-cols-2">
                            @foreach($serviceGroups as $group)
                                <div class="rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-white">{{ $group['label'] }}</p>
                                            <p class="mt-1 text-xs text-gray-500">{{ $group['count'] }} linked case(s) · {{ $group['open_count'] }} active</p>
                                        </div>
                                        @if($group['latest_case'])
                                            <a href="{{ route('staff.cases.show', $group['latest_case']) }}" class="backend-button-ghost text-xs" wire:navigate>Open latest</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($cases->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($cases as $case)
                                <div class="rounded-3xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.58)] px-5 py-4">
                                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm font-semibold text-white">{{ $case->case_number }}</p>
                                                <x-backend.badge tone="info">{{ $case->serviceType?->name ?? 'Service pending' }}</x-backend.badge>
                                                <x-backend.badge tone="{{ in_array($case->status, ['completed', 'filed'], true) ? 'success' : 'warning' }}">
                                                    {{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $case->status)) }}
                                                </x-backend.badge>
                                            </div>
                                            <p class="mt-1 text-xs text-gray-400">
                                                Preparer: {{ $case->assignedPreparer?->name ?? 'Unassigned' }}
                                                · Reviewer: {{ $case->assignedReviewer?->name ?? 'Unassigned' }}
                                                @if($case->filing_deadline)
                                                    · Filing deadline {{ $case->filing_deadline->format('M j, Y') }}
                                                @endif
                                            </p>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('staff.files.index', ['client_id' => $client->id, 'case_id' => $case->id]) }}" class="backend-button-secondary" wire:navigate>Archive</a>
                                            <a href="{{ route('staff.cases.show', $case) }}" class="backend-button-ghost" wire:navigate>Open Case</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-backend.empty-state title="No linked cases yet" copy="This client account has not been converted into an active case or service relationship yet." />
                    @endif
                </x-backend.panel>

                <x-backend.panel title="Document Archive" subtitle="Recent documents across every linked case, including source, version context, and archive actions.">
                    @if($documents->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($documents as $document)
                                <div class="rounded-3xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.58)] px-5 py-4">
                                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm font-semibold text-white">{{ $document->original_filename }}</p>
                                                <x-backend.badge :tone="$document->source_tone">{{ $document->source_label_text }}</x-backend.badge>
                                                @if($document->category)
                                                    <x-backend.badge tone="neutral">{{ $document->category->name }}</x-backend.badge>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-xs text-gray-400">
                                                {{ $document->taxCase?->case_number }} · {{ $document->taxCase?->serviceType?->name ?? 'Service' }}
                                                · uploaded {{ $document->created_at->diffForHumans() }}
                                                @if($document->uploader)
                                                    · by {{ $document->uploader->name }}
                                                @endif
                                            </p>
                                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                                <x-backend.badge tone="{{ $document->status === 'verified' ? 'success' : ($document->status === 'rejected' ? 'danger' : 'warning') }}">
                                                    {{ \Illuminate\Support\Str::headline($document->status) }}
                                                </x-backend.badge>
                                                @if($document->ai_classification)
                                                    <x-backend.badge tone="ai">
                                                        AI {{ strtoupper($document->ai_classification) }}
                                                        @if($document->ai_confidence)
                                                            · {{ number_format((float) $document->ai_confidence * 100, 0) }}%
                                                        @endif
                                                    </x-backend.badge>
                                                @endif
                                                @if($document->duplicateOfDocument)
                                                    <x-backend.badge tone="danger">Likely duplicate</x-backend.badge>
                                                @endif
                                                @if($document->replacedDocument)
                                                    <x-backend.badge tone="warning">Version {{ $document->version }}</x-backend.badge>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('staff.files.download', $document) }}" class="backend-button-secondary">Download</a>
                                            <a href="{{ route('staff.cases.show', $document->taxCase) }}#documents" class="backend-button-ghost" wire:navigate>Open Case</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-backend.empty-state title="No archived documents yet" copy="Use the Client File Hub to add portal files, staff manual imports, or manual channel intake into this client account." />
                    @endif
                </x-backend.panel>

                <x-backend.panel title="Communications History" subtitle="Cross-case client communication visibility from one account control surface.">
                    @if($communications->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($communications as $communication)
                                <div class="rounded-3xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.58)] px-5 py-4">
                                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <x-backend.badge :tone="$communication->direction === 'inbound' ? 'success' : 'info'">
                                                    {{ $communication->direction === 'inbound' ? 'Client Reply' : 'Staff Message' }}
                                                </x-backend.badge>
                                                <x-backend.badge tone="neutral">{{ \Illuminate\Support\Str::headline($communication->channel) }}</x-backend.badge>
                                                @if($communication->taxCase)
                                                    <x-backend.badge tone="review">{{ $communication->taxCase->case_number }}</x-backend.badge>
                                                @endif
                                            </div>
                                            <p class="mt-2 text-sm text-white">{{ $communication->subject ?: 'Case communication' }}</p>
                                            <p class="mt-1 text-xs text-gray-400">
                                                {{ $communication->sender?->name ?? 'System' }}
                                                · {{ $communication->created_at->diffForHumans() }}
                                            </p>
                                            <p class="mt-3 line-clamp-3 text-sm text-gray-300">{{ $communication->body }}</p>
                                        </div>

                                        @if($communication->taxCase)
                                            <a href="{{ route('staff.cases.show', $communication->taxCase) }}#communications" class="backend-button-ghost" wire:navigate>Open Thread</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-backend.empty-state title="No communication history yet" copy="When staff or the client message through a linked case, the history will show up here." />
                    @endif
                </x-backend.panel>

                <x-backend.panel title="Open Requests & Missing Items" subtitle="Outstanding requests that are still keeping the client account from moving cleanly.">
                    <div class="grid gap-6 lg:grid-cols-2">
                        <div>
                            <h3 class="mb-3 text-sm font-semibold text-white">Missing Items</h3>
                            @forelse($missingItems as $item)
                                <div class="mb-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3 last:mb-0">
                                    <p class="text-sm font-medium text-white">{{ $item->label }}</p>
                                    <p class="mt-1 text-xs text-gray-400">{{ $item->taxCase?->case_number }} · {{ $item->taxCase?->serviceType?->name ?? 'Service' }}</p>
                                    <p class="mt-1 text-xs text-gray-500">Status: {{ \Illuminate\Support\Str::headline($item->status) }} · Reminders: {{ $item->reminder_count }}</p>
                                </div>
                            @empty
                                <x-backend.empty-state title="No open missing items" copy="There are no unresolved missing-item requests for this client right now." />
                            @endforelse
                        </div>

                        <div>
                            <h3 class="mb-3 text-sm font-semibold text-white">Portal Questions</h3>
                            @forelse($portalQuestions as $question)
                                <div class="mb-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3 last:mb-0">
                                    <p class="text-sm font-medium text-white">{{ $question->question }}</p>
                                    <p class="mt-1 text-xs text-gray-400">{{ $question->taxCase?->case_number }} · {{ $question->taxCase?->serviceType?->name ?? 'Service' }}</p>
                                    <p class="mt-1 text-xs text-gray-500">Priority: {{ \Illuminate\Support\Str::headline($question->priority ?? 'normal') }}</p>
                                </div>
                            @empty
                                <x-backend.empty-state title="No unanswered portal questions" copy="Current portal questions have been answered or no questions have been raised yet." />
                            @endforelse
                        </div>
                    </div>
                </x-backend.panel>
            </div>

            <div class="space-y-6">
                <x-backend.panel title="Profile & Admin Control" subtitle="Core identity, filing profile, and portal-control visibility in one place.">
                    @if(auth()->user()?->hasAnyRole(['Admin', 'Staff']))
                        <form method="POST" action="{{ route('staff.clients.update', $client) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Name</label>
                                <input type="text" name="name" value="{{ old('name', $client->name) }}" class="backend-input">
                                @error('name') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Email</label>
                                    <input type="email" name="email" value="{{ old('email', $client->email) }}" class="backend-input">
                                    @error('email') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Phone</label>
                                    <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" class="backend-input">
                                    @error('phone') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Organization</label>
                                    <select name="organization_id" class="backend-select">
                                        <option value="">No linked organization</option>
                                        @foreach($organizations as $organization)
                                            <option value="{{ $organization->id }}" @selected((string) old('organization_id', $client->organization_id) === (string) $organization->id)>{{ $organization->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('organization_id') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Filing Status</label>
                                    <select name="filing_status" class="backend-select">
                                        <option value="">Not set</option>
                                        @foreach(['single' => 'Single', 'married_joint' => 'Married filing jointly', 'married_separate' => 'Married filing separately', 'head_of_household' => 'Head of household', 'widow' => 'Qualifying widow(er)'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old('filing_status', $client->filing_status) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('filing_status') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">SSN Last 4</label>
                                    <input type="text" name="ssn_last_four" value="{{ old('ssn_last_four', $client->ssn_last_four) }}" class="backend-input" maxlength="4">
                                    @error('ssn_last_four') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Date of Birth</label>
                                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($client->date_of_birth)->format('Y-m-d')) }}" class="backend-input">
                                    @error('date_of_birth') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Timezone</label>
                                    <input type="text" name="timezone" value="{{ old('timezone', $client->timezone) }}" class="backend-input">
                                    @error('timezone') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Address</label>
                                <textarea name="address" rows="2" class="backend-textarea">{{ old('address', $client->address) }}</textarea>
                                @error('address') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">City</label>
                                    <input type="text" name="city" value="{{ old('city', $client->city) }}" class="backend-input">
                                    @error('city') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">State</label>
                                    <input type="text" name="state" value="{{ old('state', $client->state) }}" class="backend-input">
                                    @error('state') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">ZIP</label>
                                    <input type="text" name="zip" value="{{ old('zip', $client->zip) }}" class="backend-input">
                                    @error('zip') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="rounded-2xl border border-amber-700/30 bg-amber-950/20 px-4 py-4">
                                <label class="flex items-start gap-3 text-sm text-amber-100">
                                    <input type="checkbox" name="portal_onboarded" value="1" class="backend-checkbox mt-1" @checked(old('portal_onboarded', $client->portal_onboarded))>
                                    <span>
                                        <span class="font-semibold text-white">Admin portal-state override</span>
                                        <span class="mt-1 block text-xs text-amber-100/80">This controls the visible onboarding marker used across staff and client surfaces. It does not silently assign or remove application roles.</span>
                                    </span>
                                </label>
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Admin Override Note</label>
                                <textarea name="admin_override_note" rows="3" class="backend-textarea" placeholder="Why this profile or portal-state change was made.">{{ old('admin_override_note') }}</textarea>
                                @error('admin_override_note') <p class="mt-2 text-xs text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <button type="submit" class="backend-button-primary w-full justify-center">Save Client Control Changes</button>
                        </form>
                    @else
                        <div class="rounded-3xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.58)] px-5 py-4 text-sm text-gray-300">
                            Profile editing is limited to Admin and Staff roles. This account view still exposes archive history, service relationships, and communication context for assigned operators.
                        </div>
                    @endif
                </x-backend.panel>

                <x-backend.panel title="Access & Filing Visibility" subtitle="Read-only access posture, timing, and filing-profile signals.">
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3">
                            <span class="text-gray-400">Portal state</span>
                            <x-backend.badge :tone="$client->portal_onboarded ? 'success' : 'warning'">{{ $client->portal_onboarded ? 'Active' : 'Pending' }}</x-backend.badge>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3">
                            <span class="text-gray-400">Email verified</span>
                            <span class="text-white">{{ $client->email_verified_at ? $client->email_verified_at->format('M j, Y') : 'Not verified' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3">
                            <span class="text-gray-400">Last login</span>
                            <span class="text-white">{{ $client->last_login_at ? $client->last_login_at->diffForHumans() : 'No login recorded' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3">
                            <span class="text-gray-400">Filing profile</span>
                            <span class="text-white">{{ $client->filing_status ? \Illuminate\Support\Str::headline(str_replace('_', ' ', $client->filing_status)) : 'Not set' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[rgba(41,53,72,0.88)] bg-[rgba(8,17,31,0.56)] px-4 py-3">
                            <span class="text-gray-400">Timezone</span>
                            <span class="text-white">{{ $client->timezone ?? 'America/New_York' }}</span>
                        </div>
                    </div>
                </x-backend.panel>
            </div>
        </div>
    </div>
</x-layouts.staff>
