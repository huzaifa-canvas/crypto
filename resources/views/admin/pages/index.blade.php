<x-app-layout title="Pages" subtitle="Public web pages for Privacy Policy, Terms and Help (also used by the app).">
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($pages as $page)
            <div class="card flex flex-col">
                <div class="card-body flex flex-1 flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold text-slate-900 dark:text-white">{{ $page->title }}</h3>
                            <a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener" class="block truncate text-xs text-slate-500 hover:text-brand-300">/pages/{{ $page->slug }}</a>
                        </div>
                        <x-status-badge :status="$page->status ? 'active' : 'inactive'">{{ $page->status ? 'Published' : 'Hidden' }}</x-status-badge>
                    </div>
                    <p class="mt-3 line-clamp-3 flex-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ $page->content ? Str::limit(strip_tags($page->content), 180) : 'No content yet.' }}
                    </p>
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-700/60">
                        <span class="text-xs text-slate-500">Updated {{ $page->updated_at?->diffForHumans() }}</span>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">View</a>
                            <a href="{{ route('admin.pages.edit', $page) }}" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card md:col-span-2 xl:col-span-3">
                <x-empty-state icon="document" title="No pages" description="Run the migrations to create the default pages." />
            </div>
        @endforelse
    </div>
</x-app-layout>
