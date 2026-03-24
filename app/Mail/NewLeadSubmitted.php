<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewLeadSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        $urgencyLabel = match ($this->lead->urgency) {
            'critical' => '🚨 CRITICAL',
            'high'     => '⚠️ URGENT',
            'medium'   => '',
            default    => '',
        };

        $subject = trim("{$urgencyLabel} New Lead: {$this->lead->full_name} — {$this->lead->serviceType?->name}");

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.new-lead-submitted');
    }

    public function attachments(): array
    {
        return [];
    }
}
