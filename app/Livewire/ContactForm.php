<?php

namespace App\Livewire;

use App\Models\Contact;
use Livewire\Component;

class ContactForm extends Component
{
    public $name, $email, $phone, $message;
    public $availabilityDate;
    public $selectedTimeSlot;
    public $showTimePanel = false;
    public $timeSlots = [];
    public $slotCounts = [];

    protected $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255',
        'phone' => 'required|string|max:20',
        'message' => 'required|string|max:1000',
        'availabilityDate' => 'required|date|after_or_equal:today',
        'selectedTimeSlot' => 'required|string',
    ];

    protected $messages = [
        'availabilityDate.required' => 'Please select a date for your availability.',
        'availabilityDate.after_or_equal' => 'Please select today or a future date.',
        'selectedTimeSlot.required' => 'Please select a time slot.',
    ];

    public function mount()
    {
        // Generate time slots from 10 AM to 7 PM (1 hour intervals)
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

        // Use EST/EDT timezone
        $now = \Carbon\Carbon::now('America/New_York'); 
        $selectedDate = \Carbon\Carbon::parse($this->availabilityDate, 'America/New_York');

        // Extract hour from slot (e.g., "10:00 AM" from "10:00 AM - 11:00 AM")
        preg_match('/(\d{2}):00\s(AM|PM)/', $slot, $matches);
        if (!$matches) return true;

        $slotHour = (int)$matches[1];
        $slotPeriod = $matches[2];

        // Convert to 24-hour format
        if ($slotPeriod === 'PM' && $slotHour !== 12) {
            $slotHour += 12;
        } elseif ($slotPeriod === 'AM' && $slotHour === 12) {
            $slotHour = 0;
        }

        // Create slot datetime in EST
        $slotDateTime = $selectedDate->copy()
            ->setHour($slotHour)
            ->setMinute(0)
            ->setSecond(0)
            ->setTimezone('America/New_York');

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
        $this->validateSlotAvailability();
    }

    #[\Livewire\Attributes\On('availability-date-changed')]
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
                ->count();
            $this->slotCounts[$slot] = [
                'count' => $count,
                'available' => $count < 5,
                'remaining' => max(0, 5 - $count),
            ];
        }
    }

    public function validateSlotAvailability()
    {
        if (!$this->availabilityDate || !$this->selectedTimeSlot) {
            return;
        }

        $count = Contact::where('availability->date', $this->availabilityDate)
            ->where('availability->slot', $this->selectedTimeSlot)
            ->count();

        if ($count >= 5) {
            $this->addError('selectedTimeSlot', 'This time slot is fully booked. Please select another slot.');
            $this->selectedTimeSlot = null;
        }
    }

    public function submit()
    {
        $this->validateSlotAvailability();
        
        $this->validate();

        $availability = [
            'date' => $this->availabilityDate,
            'slot' => $this->selectedTimeSlot,
            'timezone' => 'EST',
        ];

        Contact::create([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'message' => $this->message,
            'availability' => $availability,
        ]);

        // Send email notification
        try {
            \Mail::html(view('emails.contact-notification', [
                'contact' => [
                    'name' => $this->name,
                    'email' => $this->email,
                    'phone' => $this->phone,
                    'message' => $this->message,
                    'availability' => $availability,
                ]
            ])->render(), function ($message) {
                $message->to(config('mail.from.address'))
                    ->replyTo($this->email, $this->name)
                    ->from(config('mail.from.address'), config('mail.from.name'))
                    ->subject('New Contact Form Submission - ' . $this->name);
            });
        } catch (\Exception $e) {
            // Silently fail if mail config is not set up
            \Log::error('Contact form email failed: ' . $e->getMessage());
        }

        // Reset form
        $this->reset(['name', 'email', 'phone', 'message', 'availabilityDate', 'selectedTimeSlot']);
        $this->showTimePanel = false;

        // Show success message
        session()->flash('success', 'Thank you for your message! We will get back to you soon.');
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
} 