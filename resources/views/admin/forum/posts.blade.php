<x-app-layout title="Community Forum" subtitle="Recent posts across all communities.">
    @include('admin.forum._tabs', ['current' => 'posts'])

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 md:flex-row md:items-center dark:border-slate-700/60">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search post title or text…" class="form-input pl-10">
            </div>
            <select name="community" class="form-select md:w-56" onchange="this.form.submit()">
                <option value="">All communities</option>
                @foreach ($communities as $c)
                    <option value="{{ $c->id }}" @selected(request('community') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if (request()->hasAny(['search', 'community']))
                    <a href="{{ route('admin.forum.posts.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if ($posts->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Post</th>
                            <th>Community</th>
                            <th>Author</th>
                            <th class="text-right">Score</th>
                            <th class="text-right">Comments</th>
                            <th>Posted</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $p)
                            <tr>
                                <td class="max-w-sm">
                                    <div class="flex items-center gap-2">
                                        @if ($p->is_pinned)<span class="badge badge-yellow">Pinned</span>@endif
                                        @if ($p->is_locked)<span class="badge badge-gray">Locked</span>@endif
                                        <span class="badge badge-blue">{{ ucfirst($p->type) }}</span>
                                    </div>
                                    <p class="mt-1 truncate font-medium text-slate-900 dark:text-white" title="{{ $p->title }}">{{ $p->title }}</p>
                                    @if ($p->body)<p class="truncate text-xs text-slate-500">{{ Str::limit($p->body, 90) }}</p>@endif
                                </td>
                                <td>{{ $p->community?->name ?? '—' }}</td>
                                <td>
                                    @if ($p->user)
                                        <span class="block text-slate-900 dark:text-white">{{ $p->user->name }}</span>
                                        <span class="text-xs text-slate-500">{{ $p->user->email }}</span>
                                    @else
                                        <span class="text-slate-400">[deleted]</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ $p->score }}</td>
                                <td class="text-right">{{ $p->comments_count }}</td>
                                <td class="text-xs text-slate-500">{{ $p->created_at?->diffForHumans() }}</td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <form method="POST" action="{{ route('admin.forum.posts.toggle', [$p->id, 'pin']) }}">
                                            @csrf
                                            <button class="btn btn-ghost btn-sm">{{ $p->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.forum.posts.toggle', [$p->id, 'lock']) }}">
                                            @csrf
                                            <button class="btn btn-ghost btn-sm">{{ $p->is_locked ? 'Unlock' : 'Lock' }}</button>
                                        </form>
                                        <x-delete-button :action="route('admin.forum.posts.destroy', $p->id)" confirm="Remove this post from the app?" label="Remove post" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($posts->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $posts->links() }}</div>
            @endif
        @else
            <x-empty-state icon="document" title="No posts found" />
        @endif
    </div>
</x-app-layout>
