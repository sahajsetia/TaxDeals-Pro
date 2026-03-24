<?php

namespace App\Livewire\Blogs;

use App\Models\Blog;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Schema;

class BlogIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public ?string $sortColumn = 'published_at';
    public string $sortDirection = 'desc';

    protected $queryString = [
        'search' => ['except' => ''],
    ];

    public function mount()
    {
        $this->search = request()->query('search', $this->search);
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $search = $this->search;
        $query = Blog::query()
            ->when($search, function($q) use ($search) {
                $lower = mb_strtolower($search);
                $q->where(function($sq) use ($lower) {
                    $sq->whereRaw('LOWER(title) LIKE ?', ["%{$lower}%"])
                       ->orWhereRaw('LOWER(subtitle) LIKE ?', ["%{$lower}%"])
                       ->orWhereRaw('LOWER(content) LIKE ?', ["%{$lower}%"]);
                });
            })
            ->when($this->sortColumn, function($q){
                if (Schema::hasColumn((new Blog())->getTable(), $this->sortColumn)) {
                    $q->orderBy($this->sortColumn, $this->sortDirection);
                }
            });

        $blogs = $query->paginate(10);

        return view('livewire.blogs.blog-index', [
            'blogs' => $blogs,
        ])->layout('components.layouts.admin');
    }

    public function sortBy(string $column)
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function destroy($id)
    {
        $blog = Blog::find($id);
        if ($blog) $blog->delete();
        session()->flash('success', 'Blog deleted.');
        return redirect()->route('blogs.index');
    }
}
