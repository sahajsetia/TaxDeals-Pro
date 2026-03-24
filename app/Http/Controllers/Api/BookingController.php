<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ServiceType;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'service_type_id' => 'nullable|exists:service_types,id',
            'scheduled_at' => 'required|date|after:now',
            'type' => 'nullable|string|in:consultation,tax_review,general',
            'notes' => 'nullable|string|max:1000',
        ]);

        $booking = Booking::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'service_type_id' => $validated['service_type_id'] ?? null,
            'scheduled_at' => $validated['scheduled_at'],
            'duration' => 30,
            'type' => $validated['type'] ?? 'consultation',
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'uuid' => $booking->uuid,
            'message' => 'Your consultation has been requested. We\'ll confirm shortly.',
        ], 201);
    }

    public function availableSlots(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date|after_or_equal:today',
        ]);

        $date = Carbon::parse($validated['date']);

        // Business hours: 9 AM - 5 PM EST, 30-min slots
        $slots = [];
        $start = $date->copy()->setTime(9, 0);
        $end = $date->copy()->setTime(17, 0);

        // Get existing bookings for the date
        $existingBookings = Booking::whereDate('scheduled_at', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->pluck('scheduled_at')
            ->map(fn ($dt) => Carbon::parse($dt)->format('H:i'))
            ->toArray();

        while ($start < $end) {
            $timeSlot = $start->format('H:i');
            $slots[] = [
                'time' => $timeSlot,
                'datetime' => $start->toIso8601String(),
                'available' => !in_array($timeSlot, $existingBookings),
            ];
            $start->addMinutes(30);
        }

        // Skip weekends
        if ($date->isWeekend()) {
            $slots = array_map(fn ($s) => array_merge($s, ['available' => false]), $slots);
        }

        return response()->json([
            'date' => $date->toDateString(),
            'slots' => $slots,
        ]);
    }
}
