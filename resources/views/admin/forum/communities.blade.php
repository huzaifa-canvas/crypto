<x-app-layout title="Community Forum" subtitle="Communities created by app users. Inactive communities are hidden from the app.">
    @include('admin.forum._tabs', ['current' => 'communities', 'pendingReports' => $counts['pending_reports']])

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 md:flex-row md:items-center dark:border-slate-700/60">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search communities…" class="form-input pl-10">
            </div>
            <select name="status" class="form-select md:w-44" onchange="this.form.submit()">
                <option value="">All ({{ $counts['all'] }})</option>
                <option value="active" @selected(request('status') === 'active')>Active ({{ $counts['active'] }})</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive ({{ $counts['inactive'] }})</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if (request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.forum.communities.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if ($communities->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Community</th>
                            <th>Created by</th>
                            <th class="text-right">Members</th>
                            <th class="text-right">Posts</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($communities as $c)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        @if ($c->icon)
                                            <img src="{{ asset($c->icon) }}" alt="" class="thumb h-9 w-9 rounded-full">
                                        @else
                                            <span class="avatar h-9 w-9 text-xs">{{ strtoupper(mb_substr($c->name, 0, 2)) }}</span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.forum.posts.index', ['community' => $c->id]) }}" class="block truncate font-medium text-slate-900 hover:underline dark:text-white">{{ $c->name }}</a>
                                            <span class="block max-w-xs truncate text-xs text-slate-500">/{{ $c->slug }}{{ $c->description ? ' · ' . Str::limit($c->description, 50) : '' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($c->creator)
                                        <span class="block text-slate-900 dark:text-white">{{ $c->creator->name }}</span>
                                        <span class="text-xs text-slate-500">{{ $c->creator->email }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($c->members_count) }}</td>
                                <td class="text-right">{{ number_format($c->posts_count) }}</td>
                                <td><x-status-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
                                <td class="text-xs text-slate-500">{{ $c->created_at?->format('M d, Y') }}</td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <form method="POST" action="{{ route('admin.forum.communities.toggle', $c->id) }}">
                                            @csrf
                                            <button class="btn btn-ghost btn-sm">{{ $c->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                        <x-delete-button :action="route('admin.forum.communities.destroy', $c->id)"
                                                         confirm="Delete this community? Its posts will no longer be visible in the app." />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($communities->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $communities->links() }}</div>
            @endif
        @else
            <x-empty-state icon="users" :title="request()->hasAny(['search', 'status']) ? 'No communities found' : 'No communities yet'"
                           description="Communities are created by users from the mobile app." />
        @endif
    </div>
</x-app-layout>
