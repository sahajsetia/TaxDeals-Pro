<?php

namespace App\Livewire\Contacts;

use App\Models\Contact;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Edit extends Component
{
    public $contact, $name, $email, $phone, $message, $assigned_user, $assignedUserOptions = [];
    public $availabilityDate, $selectedTimeSlot, $showTimePanel = false, $timeSlots = [], $slotCounts = [];

    public function render()
    {
        $layout = 'components.layouts.admin';
        return view('livewire.contacts.edit')->layout($layout);
    }

    public function mount($contact_id)
    {
        $contact = Contact::find($contact_id);

         
        // Check if user has permission to edit this request
        $user = Auth::user();
        if ($user->hasRole('Editor') && !$user->hasRole('Admin')) {
            // Editor users can only edit requests assigned to them
            if ($contact->assigned_user !== $user->id) {
                abort(403, 'You can only edit requests assigned to you.');
            }
        } elseif ($user->hasRole('User') && !$user->hasRole('Admin') && !$user->hasRole('Editor')) {
            // User role users can only edit requests they created
            if ($contact->user_id !== $user->id) {
                abort(403, 'You can only edit your own requests.');
            }
        }

        // Get only editor users for assigned_user dropdown
        $this->assignedUserOptions = \App\Models\User::role('Editor')->get()->map(function ($user) {
            return [
                'label' => $user->name,
                'value' => $user->id,
            ];
        })->toArray();
        
        $this->contact = $contact;
        $this->name = $contact->name;
        $this->email = $contact->email;
        $this->phone = $contact->phone;
        $this->message = $contact->message;
        $this->assigned_user = $contact->assigned_user;
        
        // Load existing availability
        if ($contact->availability) {
            $this->availabilityDate = $contact->availability['date'];
            $this->selectedTimeSlot = $contact->availability['slot'];
        }
        
        // Generate time slots
        $this->generateTimeSlots();
        $this->updateSlotCounts();
    }
    
    public function generateTimeSlots()
    {
        $this->timeSlots = [];
        for ($hour = 10; $hour < 19; $hour++) {
            $start = $this->formatTime12Hour($hour);
            $end = $this->formatTime12Hour($hour + 1);
            $this->timeSlots[] = "{$start} - {$end}";
        }
    }

    private function formatTime12Hour($hour)
    {
        $period = $hour >= 12 ? 'PM' : 'AM';
        $displayHour = $hour > 12 ? $hour - 12 : ($hour === 0 ? 12 : $hour);
        return str_pad($displayHour, 2, '0', STR_PAD_LEFT) . ':00 ' . $period;
    }

    public function isSlotSelectable($slot)
    {
        if (!$this->availabilityDate) {
            return false;
        }

        // Use Eastern Time (handles EST & EDT automatically)
        $timezone = 'America/New_York';

        $now = \Carbon\Carbon::now($timezone);

        // Parse selected date in same timezone
        $selectedDate = \Carbon\Carbon::parse($this->availabilityDate, $timezone);

        // Extract hour from slot (e.g., "10:00 AM" from "10:00 AM - 11:00 AM")
        preg_match('/(\d{2}):00\s(AM|PM)/', $slot, $matches);
        if (!$matches) {
            return true;
        }

        $slotHour = (int) $matches[1];
        $slotPeriod = $matches[2];

        // Convert to 24-hour format
        if ($slotPeriod === 'PM' && $slotHour !== 12) {
            $slotHour += 12;
        } elseif ($slotPeriod === 'AM' && $slotHour === 12) {
            $slotHour = 0;
        }

        // Create slot datetime in Eastern timezone
        $slotDateTime = $selectedDate->copy()
            ->setHour($slotHour)
            ->setMinute(0)
            ->setSecond(0);

        // Check if slot is at least 1 hour in the future
        return $slotDateTime->greaterThan($now->copy()->addHour());
    }
    
    public function toggleTimePanel()
    {
        $this->showTimePanel = !$this->showTimePanel;
    }
    
    public function selectTimeSlot($slot)
    {
        $this->selectedTimeSlot = $slot;
        $this->showTimePanel = false;
    }
    
    public function updatedAvailabilityDate()
    {
        $this->updateSlotCounts();
    }
    
    public function updateSlotCounts()
    {
        if (!$this->availabilityDate) {
            $this->slotCounts = [];
            return;
        }

        $this->slotCounts = [];
        foreach ($this->timeSlots as $slot) {
            $count = Contact::where('availability->date', $this->availabilityDate)
                ->where('availability->slot', $slot)
                ->where('id', '!=', $this->contact->id) // Exclude current contact
                ->count();
            $this->slotCounts[$slot] = [
                'count' => $count,
                'available' => $count < 5,
                'remaining' => max(0, 5 - $count),
            ];
        }
    }

    public function update()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'message' => 'nullable|string',
            'assigned_user' => 'nullable|exists:users,id',
            'availabilityDate' => 'nullable|date',
            'selectedTimeSlot' => 'nullable|string',
        ]);

        $availability = null;
        if ($this->availabilityDate && $this->selectedTimeSlot) {
            $availability = [
                'date' => $this->availabilityDate,
                'slot' => $this->selectedTimeSlot,
                'timezone' => 'EST',
            ];
        }

        $this->contact->update([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'message' => $this->message,
            'assigned_user' => $this->assigned_user,
            'availability' => $availability,
        ]);

        // Send update email to contact
        try {
            \Mail::html(view('emails.contact-updated', [
                'contact' => [
                    'name' => $this->name,
                    'email' => $this->email,
                    'phone' => $this->phone,
                    'message' => $this->message,
                    'availability' => $availability,
                ]
            ])->render(), function ($message) {
                $message->to($this->email)
                    ->replyTo(config('mail.from.address'), config('mail.from.name'))
                    ->from(config('mail.from.address'), config('mail.from.name'))
                    ->subject('Your Contact Information Has Been Updated');
            });
        } catch (\Exception $e) {
            \Log::error('Contact update email failed: ' . $e->getMessage());
        }

        session()->flash('success', 'Contact updated successfully');
        return redirect()->route('contacts.index');
    }
}
