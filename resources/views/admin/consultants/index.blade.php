<x-app-layout title="Consultants" subtitle="Experts users can book 1-on-1 sessions with from the app.">
    <x-slot name="actions">
        <a href="{{ route('admin.specializations.index') }}" class="btn btn-secondary"><x-icon name="tag" class="h-4 w-4" /> Specializations</a>
        <a href="{{ route('admin.consultants.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add consultant</a>
    </x-slot>

    <form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row">
        <div class="relative flex-1 sm:max-w-sm">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or title…" class="form-input pl-10">
        </div>
        <select name="status" class="form-select sm:w-44" onchange="this.form.submit()">
            <option value="">All consultants</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            <option value="featured" @selected(request('status') === 'featured')>Featured</option>
        </select>
        <div class="flex gap-2">
            <button class="btn btn-secondary">Search</button>
            @if (request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.consultants.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($consultants->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Consultant</th>
                            <th>Rate</th>
                            <th>Specializations</th>
                            <th>Rating</th>
                            <th>Upcoming</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($consultants as $consultant)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.consultants.show', $consultant) }}" class="flex items-center gap-3">
                                        @if ($consultant->photo)
                                            <img src="{{ asset($consultant->photo) }}" alt="" class="thumb h-10 w-10 rounded-full">
                                        @else
                                            <span class="avatar h-10 w-10 text-sm">{{ Str::upper(Str::substr($consultant->name, 0, 1)) }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-slate-900 dark:text-white">{{ $consultant->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $consultant->title ?: '—' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    <span class="font-semibold text-slate-900 dark:text-white">${{ number_format((float) $consultant->hourly_rate, 2) }}</span><span class="text-xs text-slate-500">/hr</span>
                                    <span class="block text-xs text-slate-500">{{ $consultant->session_duration }} min session</span>
                                </td>
                                <td class="whitespace-normal">
                                    <div class="flex max-w-xs flex-wrap gap-1">
                                        @forelse ($consultant->specializations as $spec)
                                            <span class="badge badge-gray">{{ $spec->name }}</span>
                                        @empty
                                            <span class="text-slate-400">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="star" class="h-4 w-4 text-amber-400" />
                                        {{ number_format($consultant->rating, 1) }}
                                        <span class="text-xs text-slate-500">({{ $consultant->reviews_count }})</span>
                                    </span>
                                </td>
                                <td>{{ $consultant->upcoming_bookings_count }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        <x-status-badge :status="$consultant->status ? 'active' : 'inactive'" />
                                        @if ($consultant->is_featured)
                                            <span class="badge badge-yellow">Featured</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.consultants.show', $consultant) }}" class="icon-btn" title="View"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                    <a href="{{ route('admin.consultants.edit', $consultant) }}" class="icon-btn" title="Edit"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                    <x-delete-button :action="route('admin.consultants.destroy', $consultant)" confirm="Delete this consultant? Existing bookings are kept." />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($consultants->hasPages())
                <div class="border-t border-slate-100 p-4 dark:border-slate-700/60">{{ $consultants->links() }}</div>
            @endif
        @else
            <x-empty-state icon="users" :title="request()->hasAny(['search', 'status']) ? 'No consultants found' : 'No consultants yet'" description="Add consultants so users can book 1-on-1 sessions from the app.">
                <a href="{{ route('admin.consultants.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add consultant</a>
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
