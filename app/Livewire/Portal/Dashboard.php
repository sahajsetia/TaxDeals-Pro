<?php

namespace App\Livewire\Portal;

use App\Models\TaxCase;
use App\Models\Communication;
use App\Models\Document;
use App\Models\MissingItem;
use App\Models\PortalQuestion;
use App\Models\Booking;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();

        $cases = TaxCase::where('client_id', $user->id)
            ->with(['serviceType', 'assignedPreparer'])
            ->latest()
            ->get();

        $activeCases = $cases->whereNotIn('status', ['completed', 'closed']);
        $completedCases = $cases->whereIn('status', ['completed', 'closed']);

        $missingItemsCount = MissingItem::whereHas('checklist', function ($q) use ($user) {
            $q->whereHas('taxCase', fn ($c) => $c->where('client_id', $user->id));
        })->where('status', 'missing')->count();

        $unansweredQuestionsCount = PortalQuestion::whereHas('taxCase', function ($q) use ($user) {
            $q->where('client_id', $user->id);
        })->where('is_answered', false)->count();

        $unreadMessagesCount = Communication::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $upcomingBookings = Booking::where('user_id', $user->id)
            ->where('scheduled_at', '>=', now())
            ->where('status', 'confirmed')
            ->orderBy('scheduled_at')
            ->take(3)
            ->get();

        return view('livewire.portal.dashboard', [
            'activeCases' => $activeCases,
            'completedCases' => $completedCases,
            'missingItemsCount' => $missingItemsCount,
            'unansweredQuestionsCount' => $unansweredQuestionsCount,
            'unreadMessagesCount' => $unreadMessagesCount,
            'upcomingBookings' => $upcomingBookings,
        ]);
    }
}
