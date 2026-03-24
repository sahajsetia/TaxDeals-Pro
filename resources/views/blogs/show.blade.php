<x-layouts.app :title="$blog->title" :description="$blog->subtitle">
    <style>
        .blog-content iframe { max-width: 100%; height: auto; aspect-ratio: 16 / 9; }
        .blog-content img { max-width: 100%; height: auto; }
    </style>

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <article class="public-article">
                        <a href="{{ route('blog.index') }}" class="public-pill-link">← Back to articles</a>
                        <p class="mt-6 text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">
                            {{ optional($blog->author)->name ?? 'Author' }}
                            @if($blog->published_at)
                                · {{ $blog->published_at->format('d M Y') }}
                            @endif
                        </p>
                        <h1 class="mt-4 text-4xl font-semibold tracking-tight text-slate-950">{{ $blog->title }}</h1>
                        @if($blog->subtitle)
                            <p class="mt-4 text-lg leading-8 text-slate-600">{{ $blog->subtitle }}</p>
                        @endif

                        @if ($blog->cover_image)
                            <div class="mt-6 overflow-hidden rounded-[1.5rem] border border-slate-200 bg-slate-50">
                                <img src="{{ asset('storage/' . $blog->cover_image) }}" alt="{{ $blog->title }}" class="h-72 w-full object-cover" />
                            </div>
                        @endif

                        <div class="public-prose blog-content mt-8">
                            {!! $blog->content !!}
                        </div>
                    </article>

                    <aside class="public-panel-subtle h-fit">
                        <p class="public-section-kicker">Latest</p>
                        <div class="mt-4 space-y-3">
                            @foreach ($latest as $l)
                                <a href="{{ route('blog.show', $l->slug) }}" class="block text-sm font-medium leading-6 text-slate-700 transition hover:text-blue-800">{{ $l->title }}</a>
                            @endforeach
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
