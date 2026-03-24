<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ $blog->title }}"
        subtitle="{{ $blog->subtitle }}"
        kicker="{{ __('Content') }}"
        :back-href="route('blogs.index')"
        back-label="{{ __('Back to Blogs') }}"
    >
        <a href="{{ route('blogs.edit', $blog) }}" class="legacy-admin-button legacy-admin-button-secondary">{{ __('Edit') }}</a>
        <form method="POST" action="{{ route('blogs.destroy', $blog) }}" onsubmit="return confirm('Are you sure you want to delete this blog?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="legacy-admin-button legacy-admin-button-danger">{{ __('Delete') }}</button>
        </form>
    </x-admin.page-header>

    <div class="legacy-admin-card">
        <div class="mb-5 flex flex-wrap gap-2">
            <span class="inline-flex rounded-full border px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] {{ $blog->published_at ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                {{ $blog->published_at ? 'Published' : 'Draft' }}
            </span>
            @if($blog->is_featured)
                <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-blue-700">Featured</span>
            @endif
        </div>

        @if ($blog->cover_image)
            <div class="mb-5">
                <img src="{{ asset('storage/' . $blog->cover_image) }}" class="h-48 w-full rounded-[1.4rem] object-cover md:w-[360px]" />
            </div>
        @endif

        <div class="legacy-admin-blog-content prose max-w-none text-slate-800">
            <div class="leading-relaxed">
                {!! $blog->content !!}
            </div>
        </div>
    </div>
</div>
