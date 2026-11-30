<x-app-layout title="Categories" subtitle="Group your courses so students can find them easily.">
    <x-slot name="actions">
        <a href="{{ route('categories.create') }}" class="btn btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> Add category
        </a>
    </x-slot>

    <form method="GET" class="mb-6 flex gap-3">
        <div class="relative flex-1 sm:max-w-sm">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search categories…" class="form-input pl-10">
        </div>
        <button class="btn btn-secondary">Search</button>
        @if (request('search'))
            <a href="{{ route('categories.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>

    @if ($categories->isNotEmpty())
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($categories as $category)
                <div class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="relative h-36 overflow-hidden">
                        @if ($category->image_path)
                            <img src="{{ asset('storage/' . $category->image_path) }}" alt="" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        @else
                            @php
                                $gradients = ['from-brand-500 to-violet-500', 'from-sky-500 to-brand-500', 'from-violet-500 to-fuchsia-500', 'from-emerald-500 to-sky-500', 'from-amber-500 to-rose-500'];
                            @endphp
                            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br {{ $gradients[$category->id % count($gradients)] }}">
                                <x-icon name="tag" class="h-10 w-10 text-white/80" />
                            </div>
                        @endif
                        <div class="absolute right-3 top-3">
                            @if ($category->status ?? true)
                                <span class="badge bg-white/90 text-emerald-700 ring-white/50">Active</span>
                            @else
                                <span class="badge bg-white/90 text-slate-600 ring-white/50">Inactive</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold text-slate-900 dark:text-white">{{ $category->title }}</h3>
                                <p class="truncate text-xs text-slate-500">/{{ $category->slug }}</p>
                            </div>
                            <a href="{{ route('courses.index', ['category' => $category->id]) }}" class="badge badge-indigo shrink-0" title="View courses">
                                {{ $category->courses_count }} {{ Str::plural('course', $category->courses_count) }}
                            </a>
                        </div>
                        <p class="mt-3 line-clamp-2 flex-1 text-sm text-slate-500 dark:text-slate-400">{{ $category->description ?: 'No description.' }}</p>
                        <div class="mt-4 flex items-center justify-end gap-1 border-t border-slate-100 pt-3 dark:border-slate-700/60">
                            <a href="{{ route('categories.edit', $category) }}" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                            <x-delete-button :action="route('categories.destroy', $category)" confirm="Delete this category? Courses in it will become uncategorized." />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($categories->hasPages())
            <div class="mt-6">{{ $categories->links() }}</div>
        @endif
    @else
        <div class="card">
            <x-empty-state icon="tag" :title="request('search') ? 'No categories found' : 'No categories yet'" description="Create categories to organise your courses.">
                <a href="{{ route('categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add category</a>
            </x-empty-state>
        </div>
    @endif
</x-app-layout>
