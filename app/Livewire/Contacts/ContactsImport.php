<?php

namespace App\Livewire\Contacts;

use App\Models\Contact;
use App\Models\User;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ContactsImport implements ToModel, WithHeadingRow
{
    /**
     * Each row is passed as an array with keys from the heading row
     */
    public function model(array $row)
    {
        // Find user by name (case insensitive match)
        $userId = null;
        if (!empty($row['assigned_user'])) {
            $user = User::where('name', $row['assigned_user'])->first();
            $userId = $user?->id;
        }

        return new Contact([
            'name'          => $row['name'] ?? null,
            'email'         => $row['email'] ?? null,
            'phone'         => $row['phone'] ?? null,
            'message'       => $row['message'] ?? null,
            'assigned_user' => $userId, // store as user_id
        ]);
    }
}
