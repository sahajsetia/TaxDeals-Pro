<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $featured = Blog::query()
            ->published()
            ->featured()
            ->latest('published_at')
            ->first();

        $query = Blog::query()->published()
            ->when($search, function($q) use ($search) {
                $lower = mb_strtolower($search);
                $q->where(function ($inner) use ($lower) {
                    $inner->whereRaw('LOWER(title) LIKE ?', ["%{$lower}%"])
                        ->orWhereRaw('LOWER(subtitle) LIKE ?', ["%{$lower}%"])
                        ->orWhereRaw('LOWER(content) LIKE ?', ["%{$lower}%"]);
                });
            })
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->orderByDesc('published_at');

        $blogs = $query->paginate(10)->withQueryString();

        $latest = Blog::published()
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->orderByDesc('published_at')
            ->take(10)
            ->get();

        return view('blogs.index', [
            'blogs' => $blogs,
            'latest' => $latest,
            'search' => $search,
            'featured' => $featured,
        ]);
    }

    public function show($slug)
    {
        $blog = Blog::published()->where('slug', $slug)->firstOrFail();

        return view('blogs.show', [
            'blog' => $blog,
            'latest' => Blog::published()
                ->whereKeyNot($blog->id)
                ->orderByDesc('published_at')
                ->take(10)
                ->get(),
        ]);
    }

    public function destroy(Blog $blog)
    {
        $blog->delete();
        return redirect()->route('blogs.index')->with('success', 'Blog deleted');
    }
}
