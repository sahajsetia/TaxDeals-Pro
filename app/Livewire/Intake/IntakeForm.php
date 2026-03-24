<?php

namespace App\Livewire\Intake;

use App\Mail\NewLeadSubmitted;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\ServiceType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class IntakeForm extends Component
{
    // Service config
    public string $serviceSlug;
    public ?ServiceType $serviceType = null;

    // Form steps
    public int $currentStep = 1;
    public int $totalSteps = 3;

    // Step 1: Contact info
    public string $firstName = '';
    public string $lastName = '';
    public string $email = '';
    public string $phone = '';

    // Step 2: Dynamic intake questions (answers stored as key-value)
    public array $answers = [];

    // Step 3: Urgency & preferences
    public string $urgency = 'medium';
    public string $preferredContact = 'email';
    public string $additionalNotes = '';
    public bool $consentGiven = false;

    // State
    public bool $submitted = false;
    public ?string $leadUuid = null;

    public function mount(string $serviceSlug): void
    {
        $this->serviceSlug = $serviceSlug;
        $this->serviceType = ServiceType::where('slug', $serviceSlug)->firstOrFail();

        // Initialize answers for each intake question
        foreach ($this->serviceType->intake_questions ?? [] as $index => $q) {
            $this->answers[$index] = $q['type'] === 'boolean' ? false : ($q['type'] === 'multiselect' ? [] : '');
        }
    }

    public function nextStep(): void
    {
        $this->validateStep();
        if ($this->currentStep < $this->totalSteps) {
            $this->currentStep++;
        }
    }

    public function previousStep(): void
    {
        $this->currentStep = max(1, $this->currentStep - 1);
    }

    public function submit(): void
    {
        $this->validateStep();

        if (!$this->consentGiven) {
            $this->addError('consentGiven', 'You must agree to proceed.');
            return;
        }

        // Build structured intake answers
        $structuredAnswers = [];
        foreach ($this->serviceType->intake_questions ?? [] as $index => $q) {
            $structuredAnswers[] = [
                'question' => $q['q'],
                'answer' => $this->answers[$index] ?? null,
                'type' => $q['type'],
            ];
        }

        // Find or create lead source
        $source = LeadSource::firstOrCreate(
            ['slug' => 'website-intake'],
            ['name' => 'Website Intake Form', 'is_active' => true]
        );

        // Create lead
        $lead = Lead::create([
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
            'phone' => $this->phone,
            'service_type_id' => $this->serviceType->id,
            'lead_source_id' => $source->id,
            'source_page' => url()->previous(),
            'status' => 'new',
            'urgency' => $this->urgency,
            'intake_answers' => $structuredAnswers,
            'metadata' => [
                'preferred_contact' => $this->preferredContact,
                'additional_notes' => $this->additionalNotes,
                'submitted_at' => now()->toIso8601String(),
                'user_agent' => request()->userAgent(),
            ],
        ]);

        $this->leadUuid = $lead->uuid;

        // Notify staff of new lead submission
        try {
            Mail::to(config('app.staff_email'))->send(new NewLeadSubmitted($lead));
        } catch (\Throwable $e) {
            Log::error('NewLeadSubmitted mail failed: ' . $e->getMessage());
        }

        // Dispatch AI qualification (runs async via queue)
        // Wrapped in try/catch: with QUEUE_CONNECTION=sync and no API key, job throws synchronously
        // and would crash the intake response. Lead is already saved — AI failure must not block the user.
        try {
            dispatch(new \App\Jobs\QualifyLeadJob($lead));
        } catch (\Throwable $e) {
            Log::error('QualifyLeadJob failed (sync execution): ' . $e->getMessage(), ['lead_id' => $lead->id]);
        }

        // Redirect to confirmation page
        $this->redirect(route('intake.confirmation', ['uuid' => $lead->uuid]));
    }

    private function validateStep(): void
    {
        if ($this->currentStep === 1) {
            $this->validate([
                'firstName' => 'required|string|min:2|max:100',
                'lastName' => 'required|string|min:2|max:100',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|string|max:20',
            ], [
                'firstName.required' => 'Please enter your first name.',
                'lastName.required' => 'Please enter your last name.',
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address.',
            ]);
        }

        if ($this->currentStep === 2) {
            $questions = $this->serviceType->intake_questions ?? [];
            $rules = [];
            $messages = [];

            foreach ($questions as $index => $q) {
                $isRequired = $q['required'] ?? false;
                if (!$isRequired) continue;

                $fieldKey = "answers.{$index}";
                match ($q['type']) {
                    'boolean' => null, // booleans always have a value
                    'select' => $rules[$fieldKey] = 'required|string',
                    'multiselect' => $rules[$fieldKey] = 'required|array|min:1',
                    'number' => $rules[$fieldKey] = 'required|numeric',
                    default => $rules[$fieldKey] = 'required|string|min:1',
                };

                $messages["{$fieldKey}.required"] = ($q['q'] ?? "Question " . ($index + 1)) . ' is required.';
                $messages["{$fieldKey}.min"] = ($q['q'] ?? "Question " . ($index + 1)) . ' is required.';
            }

            if (!empty($rules)) {
                $this->validate($rules, $messages);
            }
        }

        if ($this->currentStep === 3) {
            $this->validate([
                'urgency' => 'required|in:low,medium,high,critical',
                'preferredContact' => 'required|in:email,phone,either',
                'additionalNotes' => 'nullable|string|max:2000',
            ]);
        }
    }

    public function render()
    {
        return view('livewire.intake.intake-form');
    }
}
