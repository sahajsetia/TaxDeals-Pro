<?php

namespace App\Livewire\Portal;

use App\Models\Communication;
use Livewire\Component;

class MessagesIndex extends Component
{
    public function markAsRead(int $messageId): void
    {
        Communication::where('id', $messageId)
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function render()
    {
        $messages = Communication::where('user_id', auth()->id())
            ->with(['sender', 'taxCase'])
            ->latest()
            ->get();

        return view('livewire.portal.messages-index', [
            'messages' => $messages,
        ]);
    }
}
