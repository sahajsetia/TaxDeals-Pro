<?php

namespace App\Livewire\Testimonials;

use App\Models\Testimonial;
use Livewire\Component;

class TestimonialShow extends Component
{
    public Testimonial $testimonial;

    public function mount(Testimonial $testimonial): void
    {
        $this->testimonial = $testimonial;
    }

    public function destroy()
    {
        $this->testimonial->delete();

        session()->flash('success', 'Testimonial deleted.');

        return redirect()->route('testimonials.index');
    }

    public function render()
    {
        return view('livewire.testimonials.testimonial-show', [
            'testimonial' => $this->testimonial,
        ])->layout('components.layouts.admin');
    }
}
