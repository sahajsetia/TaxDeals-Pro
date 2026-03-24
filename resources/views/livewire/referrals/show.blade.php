<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Referral Detail') }}"
        subtitle="{{ __('Reference view for a legacy referral record.') }}"
        kicker="{{ __('Utility work') }}"
        :back-href="route('referrals.index')"
        back-label="{{ __('Back to Referrals') }}"
    />

    <div class="legacy-admin-form-shell">
        <div class="legacy-admin-detail-grid">
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Your Name') }}</div>
                <div class="legacy-admin-field-value">{{ $name }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Your Email') }}</div>
                <div class="legacy-admin-field-value">{{ $email }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Your Phone') }}</div>
                <div class="legacy-admin-field-value">{{ $phone }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Referral Name') }}</div>
                <div class="legacy-admin-field-value">{{ $ref_name }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Referral Email') }}</div>
                <div class="legacy-admin-field-value">{{ $ref_email }}</div>
            </div>
            <div class="legacy-admin-field">
                <div class="legacy-admin-field-label">{{ __('Referral Phone') }}</div>
                <div class="legacy-admin-field-value">{{ $ref_phone }}</div>
            </div>
        </div>

        <div class="legacy-admin-field mt-6">
            <div class="legacy-admin-field-label">{{ __('Comments') }}</div>
            <div class="legacy-admin-field-value whitespace-pre-line">{{ $comments }}</div>
        </div>
    </div>
</div>
