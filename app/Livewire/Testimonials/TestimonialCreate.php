<?php

namespace App\Livewire\Testimonials;

use App\Models\Testimonial;
use Livewire\Component;
use Livewire\WithFileUploads;

class TestimonialCreate extends Component
{
    use WithFileUploads;

    public string $client_name = '';
    public string $client_title = '';
    public string $headline = '';
    public string $quote = '';
    public string $service_line = 'general';
    public string $location_label = '';
    public int $rating = 5;
    public $photo;
    public string $video_url = '';
    public bool $is_featured = false;
    public int $sort_order = 0;
    public bool $is_published = false;

    protected function rules(): array
    {
        return [
            'client_name' => 'required|string|max:255',
            'client_title' => 'nullable|string|max:255',
            'headline' => 'nullable|string|max:255',
            'quote' => 'required|string|max:3000',
            'service_line' => 'nullable|string|max:60',
            'location_label' => 'nullable|string|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'photo' => 'nullable|image|max:2048',
            'video_url' => 'nullable|url|max:500',
            'is_featured' => 'boolean',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_published' => 'boolean',
        ];
    }

    public function submit()
    {
        $validated = $this->validate();

        $data = [
            'client_name' => $validated['client_name'],
            'client_title' => $validated['client_title'] ?: null,
            'headline' => $validated['headline'] ?: null,
            'quote' => $validated['quote'],
            'service_line' => $validated['service_line'] ?: null,
            'location_label' => $validated['location_label'] ?: null,
            'rating' => $validated['rating'],
            'video_url' => $validated['video_url'] ?: null,
            'is_featured' => (bool) $validated['is_featured'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'published_at' => $validated['is_published'] ? now() : null,
        ];

        if ($this->photo) {
            $data['photo_path'] = $this->photo->store('testimonials', 'public');
        }

        Testimonial::create($data);

        session()->flash('success', 'Testimonial created.');

        return redirect()->route('testimonials.index');
    }

    public function render()
    {
        return view('livewire.testimonials.testimonial-create', [
            'serviceLines' => Testimonial::SERVICE_LINES,
        ])->layout('components.layouts.admin');
    }
}
