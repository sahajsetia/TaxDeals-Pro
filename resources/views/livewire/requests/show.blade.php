<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Legacy Request Detail') }}"
        subtitle="{{ __('Reference view for an older request record and its submitted files.') }}"
        kicker="{{ __('Utility work') }}"
        :back-href="auth()->user()->hasRole('User') && !auth()->user()->hasRole('Admin') && !auth()->user()->hasRole('Editor') ? route('settings.user-requests') : route('requests.index')"
        back-label="{{ auth()->user()->hasRole('User') && !auth()->user()->hasRole('Admin') && !auth()->user()->hasRole('Editor') ? __('Back to My Requests') : __('Back to Requests') }}"
    />

    <div class="legacy-admin-form-shell space-y-6">
        <div class="legacy-admin-detail-grid">
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Name') }}</div>
                <div class="legacy-admin-field-value">{{ $name }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Email') }}</div>
                <div class="legacy-admin-field-value">{{ $email }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Phone') }}</div>
                <div class="legacy-admin-field-value">{{ $phone }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Status') }}</div>
                <div class="legacy-admin-field-value">
                    {{ collect($statusOptions)->firstWhere('value', $status)['label'] ?? $status }}
                </div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('User') }}</div>
                <div class="legacy-admin-field-value">{{ collect($userOptions)->firstWhere('value', $user_id)['label'] ?? '' }}</div>
            </div>
            @if(auth()->user()->hasRole('Admin'))
                <div class="legacy-admin-field">
                    <div class="legacy-admin-field-label">{{ __('Assigned User') }}</div>
                    <div class="legacy-admin-field-value">{{ collect($assignedUserOptions)->firstWhere('value', $assigned_user)['label'] ?? __('Not assigned') }}</div>
                </div>
            @endif
        </div>

        <div class="legacy-admin-field">
            <div class="legacy-admin-field-label">{{ __('Comments') }}</div>
            <div class="legacy-admin-field-value whitespace-pre-line">{{ $comments }}</div>
        </div>

        <div class="legacy-admin-detail-grid">
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Files') }}</div>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if(is_array($existingFiles ?? $files) && count(($existingFiles ?? $files)))
                        @foreach(($existingFiles ?? $files) as $file)
                            @php
                                $filePath = is_array($file) ? $file['path'] ?? '' : $file;
                                $fileName = is_string($file) ? basename($file) : ($file['original_name'] ?? '');
                            @endphp
                            <a
                                href="{{ $filePath ? asset('storage/' . $filePath) : '#' }}"
                                class="legacy-admin-button legacy-admin-button-ghost px-3 py-2"
                                @if($filePath)
                                    download="{{ $fileName }}"
                                @endif
                            >
                                {{ $fileName }}
                            </a>
                        @endforeach
                    @else
                        <span class="text-sm text-slate-400">{{ __('No files attached') }}</span>
                    @endif
                </div>
            </div>

            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Additional Files') }}</div>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if(is_array($additionalExistingFiles) && count($additionalExistingFiles))
                        @foreach($additionalExistingFiles as $file)
                            @php
                                $filePath = is_array($file) ? $file['path'] ?? '' : $file;
                                $fileName = is_string($file) ? basename($file) : ($file['original_name'] ?? '');
                            @endphp
                            <a
                                href="{{ $filePath ? asset('storage/' . $filePath) : '#' }}"
                                class="legacy-admin-button legacy-admin-button-ghost px-3 py-2"
                                @if($filePath)
                                    download="{{ $fileName }}"
                                @endif
                            >
                                {{ $fileName }}
                            </a>
                        @endforeach
                    @else
                        <span class="text-sm text-slate-400">{{ __('No additional files attached') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
