<?php

namespace App\Livewire\Staff;

use App\Models\Lead;
use App\Models\TaxCase;
use App\Models\AiRun;
use App\Models\Booking;
use App\Models\ReviewPacket;
use Livewire\Component;

class StaffDashboard extends Component
{
    public function render()
    {
        return view('livewire.staff.dashboard', [
            'newLeadsCount' => Lead::where('status', 'new')->count(),
            'qualifiedLeadsCount' => Lead::where('status', 'qualified')->count(),
            'activeCasesCount' => TaxCase::active()->count(),
            'reviewPendingCount' => TaxCase::needsReview()->count(),
            'todayBookingsCount' => Booking::whereDate('scheduled_at', today())->count(),
            'aiRunsToday' => AiRun::whereDate('created_at', today())->count(),
            'recentLeads' => Lead::with('serviceType')->latest()->take(5)->get(),
            'casesNeedingAttention' => TaxCase::with(['serviceType', 'client'])
                ->where(function ($query) {
                    $query->whereIn('status', ['documents_pending', 'organizing', 'in_preparation'])
                          ->orWhere(function ($q) {
                              $q->where('status', 'intake')
                                ->whereNull('assigned_preparer_id');
                          });
                })
                ->latest('updated_at')
                ->take(5)
                ->get(),
        ]);
    }
}
