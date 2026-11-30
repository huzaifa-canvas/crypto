<x-app-layout title="Community Forum" subtitle="Posts and comments reported by users. Dismiss false reports or remove the content.">
    @include('admin.forum._tabs', ['current' => 'reports', 'pendingReports' => $counts['pending']])

    {{-- Status filter --}}
    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['pending' => 'Pending', 'resolved' => 'Removed', 'dismissed' => 'Dismissed'] as $s => $label)
            <a href="{{ route('admin.forum.reports.index', array_filter(['status' => $s, 'type' => request('type')])) }}"
               class="btn btn-sm {{ $status === $s ? 'btn-primary' : 'btn-secondary' }}">
                {{ $label }} <span class="opacity-70">({{ $counts[$s] }})</span>
            </a>
        @endforeach
        <span class="flex-1"></span>
        <form method="GET">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="type" class="form-select h-9 w-40" onchange="this.form.submit()">
                <option value="">Posts & comments</option>
                <option value="post" @selected(request('type') === 'post')>Posts only</option>
                <option value="comment" @selected(request('type') === 'comment')>Comments only</option>
            </select>
        </form>
    </div>

    @if ($groups->isNotEmpty())
        <div class="space-y-4">
            @foreach ($groups as $g)
                @php
                    $item = $g->item;
                    $isPost = $g->reportable_type === 'post';
                    $community = $isPost ? $item?->community : $item?->post?->community;
                    $reasonCounts = $g->reports->countBy('reason')->sortDesc();
                @endphp
                <div class="card" x-data="{ open: false }">
                    <div class="card-body flex flex-col gap-4 lg:flex-row lg:items-start">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge {{ $isPost ? 'badge-indigo' : 'badge-blue' }}">{{ $isPost ? 'Post' : 'Comment' }} #{{ $g->reportable_id }}</span>
                                @if ($community)<span class="badge badge-gray">{{ $community->name }}</span>@endif
                                @if ($item?->trashed())<span class="badge badge-red">Removed</span>@endif
                                <span class="badge badge-red">{{ $g->reports_count }} {{ Str::plural('report', $g->reports_count) }}</span>
                            </div>

                            @if (! $item)
                                <p class="mt-3 text-sm italic text-slate-500">This content no longer exists.</p>
                            @elseif ($isPost)
                                <h3 class="mt-3 font-semibold text-slate-900 dark:text-white">{{ $item->title }}</h3>
                                @if ($item->body)<p class="mt-1 whitespace-pre-line text-sm text-slate-600 dark:text-slate-400">{{ Str::limit($item->body, 400) }}</p>@endif
                                @if ($item->link_url)<p class="mt-1 truncate text-xs text-slate-500">{{ $item->link_url }}</p>@endif
                                @if ($item->image)<img src="{{ asset($item->image) }}" alt="" class="thumb mt-3 h-28 w-auto">@endif
                            @else
                                <p class="mt-3 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ Str::limit($item->body, 400) }}</p>
                                @if ($item->post)<p class="mt-1 text-xs text-slate-500">On post: “{{ Str::limit($item->post->title, 80) }}”</p>@endif
                            @endif

                            <p class="mt-3 text-xs text-slate-500">
                                By {{ $item?->user ? $item->user->name . ' (' . $item->user->email . ')' : '[deleted]' }}
                                · last reported {{ \Illuminate\Support\Carbon::parse($g->last_reported_at)->diffForHumans() }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($reasonCounts as $reason => $n)
                                    <span class="badge badge-yellow">{{ ucfirst($reason) }} × {{ $n }}</span>
                                @endforeach
                                <button type="button" @click="open = !open" class="text-xs font-medium text-brand-600 hover:underline dark:text-brand-400"
                                        x-text="open ? 'Hide reports' : 'Show reports'"></button>
                            </div>

                            <ul x-show="open" x-cloak class="mt-3 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200 dark:divide-slate-700/60 dark:ring-slate-700">
                                @foreach ($g->reports as $r)
                                    <li class="px-4 py-2.5 text-sm">
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $r->reporter?->name ?? 'Deleted user' }}</span>
                                        <span class="text-slate-500">· {{ ucfirst($r->reason) }} · {{ $r->created_at?->diffForHumans() }}</span>
                                        @if ($r->details)<p class="mt-0.5 text-slate-600 dark:text-slate-400">{{ $r->details }}</p>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        @if ($status === 'pending')
                            <div class="flex shrink-0 gap-2 lg:flex-col">
                                <form method="POST" action="{{ route('admin.forum.reports.action') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="{{ $g->reportable_type }}">
                                    <input type="hidden" name="id" value="{{ $g->reportable_id }}">
                                    <input type="hidden" name="action" value="remove">
                                    <button class="btn btn-danger btn-sm w-full" onclick="return confirm('Remove this {{ $g->reportable_type }} from the app?')">
                                        <x-icon name="trash" class="h-4 w-4" /> Remove {{ $g->reportable_type }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.forum.reports.action') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="{{ $g->reportable_type }}">
                                    <input type="hidden" name="id" value="{{ $g->reportable_id }}">
                                    <input type="hidden" name="action" value="dismiss">
                                    <button class="btn btn-secondary btn-sm w-full"><x-icon name="check-circle" class="h-4 w-4" /> Dismiss</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if ($groups->hasPages())
            <div class="mt-6">{{ $groups->links() }}</div>
        @endif
    @else
        <div class="card">
            <x-empty-state icon="shield" :title="$status === 'pending' ? 'No pending reports' : 'Nothing here'"
                           description="Reports from app users will show up here for review." />
        </div>
    @endif
</x-app-layout>
