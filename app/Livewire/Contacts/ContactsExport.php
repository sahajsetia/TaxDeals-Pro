<?php

namespace App\Livewire\Contacts;

use App\Models\Contact;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ContactsExport implements FromCollection, WithHeadings
{
    protected $ids;

    public function __construct($ids = [])
    {
        $this->ids = $ids;
    }

    public function collection()
    {
        // Load contacts with related assigned user
        return Contact::with('assignedUser')
            ->whereIn('id', $this->ids)
            ->get()
            ->map(function ($contact) {
                return [
                    'ID'            => $contact->id,
                    'Name'          => $contact->name,
                    'Email'         => $contact->email,
                    'Phone'         => $contact->phone,
                    'Message'       => $contact->message,
                    'Assigned User' => $contact->assignedUser?->name ?? 'Unassigned',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Email',
            'Phone',
            'Message',
            'Assigned User',
        ];
    }
}
