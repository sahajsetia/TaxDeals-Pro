<?php

namespace App\Livewire\Blogs;

use App\Models\Blog;
use Livewire\Component;

class BlogShow extends Component
{
    public Blog $blog;

    public function mount(Blog $blog)
    {
        $this->blog = $blog;
    }

    public function render()
    {
        return view('livewire.blogs.blog-show', [
            'blog' => $this->blog,
        ])->layout('components.layouts.admin');
    }
}
