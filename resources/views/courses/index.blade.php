<x-app-layout title="Courses" subtitle="Manage your course catalogue, pricing and content.">
    <x-slot name="actions">
        <a href="{{ route('courses.create') }}" class="btn btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> Add course
        </a>
    </x-slot>

    {{-- Quick status tabs --}}
    @php
        $tabs = [
            ['All', $counts['all'], []],
            ['Published', $counts['active'], ['status' => 'active']],
            ['Draft', $counts['draft'], ['status' => 'draft']],
        ];
    @endphp
    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
        @foreach ($tabs as [$label, $count, $params])
            @php $active = request('status') === ($params['status'] ?? null); @endphp
            <a href="{{ route('courses.index', $params) }}"
               class="-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
                      {{ $active ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
                {{ $label }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        {{-- Filter toolbar --}}
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-slate-700/60 md:flex-row md:items-center">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by name, author or slug…" class="form-input pl-10">
            </div>
            <select name="category" class="form-select md:w-52" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach ($cats as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category') == $cat->id)>{{ $cat->title }}</option>
                @endforeach
            </select>
            <select name="type" class="form-select md:w-40" onchange="this.form.submit()">
                <option value="">Free &amp; paid</option>
                <option value="unpaid" @selected(request('type') === 'unpaid')>Free</option>
                <option value="paid" @selected(request('type') === 'paid')>Paid</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-secondary"><x-icon name="funnel" class="h-4 w-4" /> Filter</button>
                @if (request()->hasAny(['search', 'category', 'type', 'status']))
                    <a href="{{ route('courses.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if ($courses->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th class="text-center">Modules</th>
                            <th class="text-center">Bookings</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courses as $course)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        @if ($course->feature_image)
                                            <img src="{{ asset('storage/' . $course->feature_image) }}" alt="" class="thumb h-12 w-16">
                                        @else
                                            <span class="flex h-12 w-16 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-50 to-violet-100 text-brand-500 dark:from-brand-500/10 dark:to-violet-500/10">
                                                <x-icon name="academic-cap" class="h-6 w-6" />
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('courses.show', $course) }}" class="flex items-center gap-1.5 font-semibold text-slate-900 hover:text-brand-600 dark:text-white">
                                                <span class="max-w-[16rem] truncate">{{ $course->name }}</span>
                                                @if ($course->featured)
                                                    <x-icon name="star" class="h-4 w-4 shrink-0 fill-amber-400 text-amber-400" title="Featured" />
                                                @endif
                                            </a>
                                            <p class="text-xs text-slate-500">{{ $course->author ? 'by ' . $course->author : '/' . $course->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($course->category)
                                        <span class="badge badge-indigo">{{ $course->category->title }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($course->payment_status === 'paid')
                                        <span class="font-semibold text-slate-900 dark:text-white">${{ number_format((float) $course->price, 2) }}</span>
                                    @else
                                        <span class="badge badge-blue">Free</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $course->modules_count }}</td>
                                <td class="text-center">
                                    <a href="{{ route('bookings.index', ['course' => $course->id]) }}" class="font-semibold text-slate-900 hover:text-brand-600 dark:text-white">{{ $course->bookings_count }}</a>
                                </td>
                                <td>
                                    <x-status-badge :status="$course->status ? 'active' : 'draft'">{{ $course->status ? 'Published' : 'Draft' }}</x-status-badge>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('courses.show', $course) }}" class="icon-btn" title="Modules &amp; sessions"><x-icon name="stack" class="h-[18px] w-[18px]" /></a>
                                        <a href="{{ route('courses.edit', $course) }}" class="icon-btn" title="Edit"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                        <x-delete-button :action="route('courses.destroy', $course)" confirm="Delete this course? All modules, sessions and bookings for it will also be removed." />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($courses->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $courses->links() }}</div>
            @endif
        @else
            <x-empty-state icon="academic-cap"
                           :title="request()->hasAny(['search', 'category', 'type', 'status']) ? 'No courses match your filters' : 'No courses yet'"
                           description="Courses you create will show up here.">
                <a href="{{ route('courses.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add course</a>
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
