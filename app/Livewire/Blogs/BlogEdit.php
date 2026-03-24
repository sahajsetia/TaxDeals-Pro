<?php

namespace App\Livewire\Blogs;

use App\Models\Blog;
use Livewire\Component;
use Livewire\WithFileUploads;

class BlogEdit extends Component
{
    use WithFileUploads;

    public Blog $blog;

    protected $listeners = ['contentChanged' => 'setContent'];

    public string $title = '';
    public string $subtitle = '';
    public string $content = '';
    public $cover_image;
    public bool $is_published = false;
    public bool $is_featured = false;

    protected function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'cover_image' => 'nullable|image|max:2048',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function mount(Blog $blog)
    {
        $this->blog = $blog;
        $this->title = $blog->title;
        $this->subtitle = $blog->subtitle;
        $this->content = $blog->content;
        $this->is_published = (bool) $blog->published_at;
        $this->is_featured = $blog->is_featured;
    }

    public function submit()
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'content' => $this->content,
            'is_featured' => $this->is_featured,
            'published_at' => $this->is_published ? ($this->blog->published_at ?? now()) : null,
        ];

        if ($this->cover_image) {
            $path = $this->cover_image->store('blogs', 'public');
            $data['cover_image'] = $path;
        }

        $this->blog->update($data);

        if ($this->content) {
            $this->blog->content = $this->content;
            $this->blog->save();
        }

        session()->flash('success', 'Blog updated.');

        return redirect()->route('blogs.index');
    }

    public function setContent($content)
    {
        $this->content = $content;
    }

    public function render()
    {
        return view('livewire.blogs.blog-edit')->layout('components.layouts.admin');
    }
}
