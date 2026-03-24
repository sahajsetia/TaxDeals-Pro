<?php

namespace App\Livewire\Portal;

use App\Models\Booking;
use Livewire\Component;

class BookingsIndex extends Component
{
    public function render()
    {
        $user = auth()->user();

        $upcoming = Booking::where('user_id', $user->id)
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->get();

        $past = Booking::where('user_id', $user->id)
            ->where('scheduled_at', '<', now())
            ->orderByDesc('scheduled_at')
            ->take(10)
            ->get();

        return view('livewire.portal.bookings-index', [
            'upcoming' => $upcoming,
            'past' => $past,
        ]);
    }
}
