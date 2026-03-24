<x-layouts.app :title="__('Blog | US Tax Deals')" :description="__('Browse tax, bookkeeping, compliance, and operational guidance from US Tax Deals.')">
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-section-head">
                        <span class="public-kicker">Resources</span>
                        <h1 class="public-title">Practical articles on tax, bookkeeping, and compliance operations.</h1>
                        <p class="public-copy">Browse recent posts from the US Tax Deals team. Use search to narrow the list when you are looking for a specific topic.</p>
                    </div>
                    <div class="public-panel-subtle">
                        <form id="blog-search-form" method="GET" action="{{ route('blog.index') }}">
                            <label class="public-form-label">Search articles</label>
                            <input id="blog-search-input" name="search" value="{{ $search }}" placeholder="Search by title" class="public-input" onkeydown="if(event.key==='Enter'){event.preventDefault();}" />
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container">
                @if($featured)
                    <article class="public-panel mb-6 grid gap-6 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:items-center">
                        <div class="overflow-hidden rounded-[1.6rem] border border-slate-200 bg-slate-50">
                            @if ($featured->cover_image)
                                <img src="{{ asset('storage/' . $featured->cover_image) }}" alt="{{ $featured->title }}" class="h-72 w-full object-cover" />
                            @else
                                <div class="flex h-72 items-center justify-center text-sm text-slate-500">Featured article</div>
                            @endif
                        </div>
                        <div>
                            <x-public.badge tone="warning">Featured article</x-public.badge>
                            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">
                                {{ $featured->published_at ? $featured->published_at->format('d M Y') : 'Draft' }}
                            </p>
                            <h2 class="mt-4 text-3xl font-semibold tracking-tight text-slate-950">
                                <a href="{{ route('blog.show', $featured->slug) }}" class="transition hover:text-blue-800">{{ $featured->title }}</a>
                            </h2>
                            @if($featured->subtitle)
                                <p class="mt-4 text-base leading-8 text-slate-600">{{ $featured->subtitle }}</p>
                            @endif
                            <p class="mt-4 text-sm leading-7 text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($featured->content), 220) }}</p>
                            <a href="{{ route('blog.show', $featured->slug) }}" class="public-button public-button-primary mt-6">Read featured article</a>
                        </div>
                    </article>
                @endif

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <div class="space-y-6">
                        @foreach ($blogs as $post)
                            <article class="public-panel grid gap-5 md:grid-cols-[16rem_minmax(0,1fr)] md:items-start">
                                <div class="overflow-hidden rounded-[1.4rem] border border-slate-200 bg-slate-50">
                                    @if ($post->cover_image)
                                        <img src="{{ asset('storage/' . $post->cover_image) }}" alt="{{ $post->title }}" class="h-52 w-full object-cover" />
                                    @else
                                        <div class="flex h-52 items-center justify-center text-sm text-slate-500">No image</div>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">
                                        {{ $post->published_at ? $post->published_at->format('d M Y') : 'Draft' }}
                                    </p>
                                    <h2 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="transition hover:text-blue-800">{{ $post->title }}</a>
                                    </h2>
                                    @if($post->subtitle)
                                        <p class="mt-3 text-sm leading-7 text-slate-600">{{ $post->subtitle }}</p>
                                    @endif
                                    <p class="mt-4 text-sm leading-7 text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 170) }}</p>
                                    <a href="{{ route('blog.show', $post->slug) }}" class="public-button public-button-primary mt-6">Read article</a>
                                </div>
                            </article>
                        @endforeach

                        <div>
                            {{ $blogs->links() }}
                        </div>
                    </div>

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
    <script>
        (function(){
            const input = document.getElementById('blog-search-input');
            const form = document.getElementById('blog-search-form');
            if (!input || !form) return;
            let timer = null;
            input.addEventListener('input', function(){
                clearTimeout(timer);
                timer = setTimeout(() => form.submit(), 500);
            });
        })();
    </script>
</x-layouts.app>
