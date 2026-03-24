<?php

namespace App\Mail;

use App\Models\TaxCase;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CaseStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public string $oldStatus;
    public string $newStatus;

    public function __construct(public TaxCase $taxCase, string $oldStatus, string $newStatus)
    {
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }

    public function envelope(): Envelope
    {
        $label = $this->statusLabel($this->newStatus);
        return new Envelope(
            subject: "Your Tax Case Has Been Updated — {$label}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.case-status-changed',
            with: [
                'currentStatusLabel' => $this->statusLabel($this->taxCase->status),
                'oldStatusLabel'     => $this->statusLabel($this->oldStatus),
                'newStatusLabel'     => $this->statusLabel($this->newStatus),
                'clientAction'       => $this->clientAction($this->newStatus),
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'intake'            => 'Received',
            'documents_pending' => 'Documents Needed',
            'organizing'        => 'Being Organized',
            'in_preparation'    => 'In Preparation',
            'quality_check'     => 'Quality Check',
            'in_review'         => 'Under Review',
            'client_review'     => 'Ready for Your Review',
            'revisions'         => 'Revisions in Progress',
            'approved'          => 'Approved',
            'filing'            => 'Being Filed',
            'filed'             => 'Successfully Filed',
            'completed'         => 'Completed',
            'on_hold'           => 'On Hold',
            'cancelled'         => 'Cancelled',
            default             => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function clientAction(string $status): string
    {
        return match ($status) {
            'documents_pending' => 'Please log in to your portal and upload your required documents.',
            'client_review'     => 'Your return is ready for your review. Please log in to your portal to review and approve.',
            'revisions'         => 'We are making revisions based on your feedback. No action needed from you right now.',
            'approved'          => 'Your return has been approved and is ready to be filed. We will proceed shortly.',
            'filed'             => 'Your return has been filed. You should receive confirmation from the IRS/state within a few weeks.',
            'completed'         => 'Your case is now complete. Thank you for choosing US Tax Deals.',
            'on_hold'           => 'Your case is on hold. Our team will contact you with next steps.',
            default             => 'Log in to your portal to see the latest details on your case.',
        };
    }
}
