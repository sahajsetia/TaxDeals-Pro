<?php

namespace App\Livewire\Blogs;

use App\Models\Blog;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class BlogCreate extends Component
{
    use WithFileUploads;

    protected $listeners = ['contentChanged' => 'setContent'];

    public string $title = '';
    public string $subtitle = '';
    public string $content = '';
    public $cover_image;
    public bool $is_published = true;
    public bool $is_featured = false;

    protected $rules = [
        'title' => 'required|string|max:255',
        'subtitle' => 'nullable|string|max:255',
        'content' => 'nullable|string',
        'cover_image' => 'nullable|image|max:2048',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function submit()
    {
        $this->validate();

        $data = [
            'user_id' => Auth::id(),
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'slug' => Str::slug($this->title) . '-' . Str::random(6),
            'content' => $this->content,
            'is_featured' => $this->is_featured,
            'published_at' => $this->is_published ? now() : null,
        ];

        if ($this->cover_image) {
            $path = $this->cover_image->store('blogs', 'public');
            $data['cover_image'] = $path;
        }

        $blog = Blog::create($data);

        // set content in case changed via editor event
        if ($this->content) {
            $blog->content = $this->content;
            $blog->save();
        }

        session()->flash('success', 'Blog created.');

        return redirect()->route('blogs.index');
    }

    public function setContent($content)
    {
        $this->content = $content;
    }

    public function render()
    {
        return view('livewire.blogs.blog-create')->layout('components.layouts.admin');
    }
}
