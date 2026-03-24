<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Blogs') }}"
        subtitle="{{ __('Maintain public blog content from the legacy admin utility area.') }}"
        kicker="{{ __('Content') }}"
    >
        @if(auth()->user()->hasRole('Admin') || auth()->user()->can('create blog'))
            <a href="{{ route('blogs.create') }}" class="legacy-admin-button legacy-admin-button-primary">{{ __('Create Blog') }}</a>
        @endif
    </x-admin.page-header>

    <div class="legacy-admin-toolbar">
        <input type="text" wire:model.live.debounce.300ms="search" wire:keydown.enter.prevent placeholder="Search blogs..." data-flux-control class="legacy-admin-search" />
    </div>

    @if (session()->has('success'))
        <x-admin.alert tone="success">{{ session('success') }}</x-admin.alert>
    @endif

    <div class="legacy-admin-table-shell">
        <table class="legacy-admin-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Featured') }}</th>
                    <th>{{ __('Updated') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($blogs as $blog)
                    <tr wire:key="blog-row-{{ $blog->id }}">
                        <td>
                            <div class="font-medium text-slate-900">{{ $blog->title }}</div>
                            @if($blog->subtitle)
                                <div class="mt-1 text-sm text-slate-500">{{ $blog->subtitle }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="inline-flex rounded-full border px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] {{ $blog->published_at ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                {{ $blog->published_at ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td>{{ $blog->is_featured ? 'Featured' : 'Standard' }}</td>
                        <td>{{ $blog->updated_at?->format('M d, Y') ?: '-' }}</td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                @if(auth()->user()->hasRole('Admin') || auth()->user()->can('edit blog'))
                                    <a href="{{ route('blogs.edit', $blog->id) }}" class="legacy-admin-button legacy-admin-button-secondary px-3 py-2">{{ __('Edit') }}</a>
                                @endif
                                @if(auth()->user()->hasRole('Admin') || auth()->user()->can('view blog'))
                                    <a href="{{ route('blogs.show', $blog->id) }}" class="legacy-admin-button legacy-admin-button-ghost px-3 py-2">{{ __('Show') }}</a>
                                @endif
                                @if(auth()->user()->hasRole('Admin') || auth()->user()->can('delete blog'))
                                    <button wire:click="destroy({{ $blog->id }})" onclick="confirm('Are you sure you want to delete this blog?') || event.stopImmediatePropagation()" class="legacy-admin-button legacy-admin-button-danger px-3 py-2">{{ __('Delete') }}</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin.empty-state title="{{ __('No blogs found') }}" copy="{{ __('Create a post or try a different search.') }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $blogs->links() }}
    </div>
</div>
