<?php

namespace App\Livewire\Testimonials;

use App\Models\Testimonial;
use Livewire\Component;
use Livewire\WithPagination;

class TestimonialIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => 'all'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function destroy(int $id)
    {
        $testimonial = Testimonial::find($id);

        if ($testimonial) {
            $testimonial->delete();
        }

        session()->flash('success', 'Testimonial deleted.');

        return redirect()->route('testimonials.index');
    }

    public function render()
    {
        $search = mb_strtolower($this->search);

        $testimonials = Testimonial::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->whereRaw('LOWER(client_name) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(client_title) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(quote) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(COALESCE(service_line, \'\')) LIKE ?', ["%{$search}%"]);
                });
            })
            ->when($this->status === 'published', fn ($query) => $query->published())
            ->when($this->status === 'draft', fn ($query) => $query->whereNull('published_at'))
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->paginate(12);

        return view('livewire.testimonials.testimonial-index', [
            'testimonials' => $testimonials,
            'serviceLines' => Testimonial::SERVICE_LINES,
        ])->layout('components.layouts.admin');
    }
}
