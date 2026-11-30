{{-- Forum moderation section tabs. Expects: $current (communities|posts|reports), optional $pendingReports --}}
<div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
    @foreach ([
        'communities' => ['Communities', route('admin.forum.communities.index')],
        'posts'       => ['Posts', route('admin.forum.posts.index')],
        'reports'     => ['Reports', route('admin.forum.reports.index')],
    ] as $key => [$label, $url])
        @php $active = $current === $key; @endphp
        <a href="{{ $url }}"
           class="-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
                  {{ $active ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200' }}">
            {{ $label }}
            @if ($key === 'reports' && ($pendingReports ?? 0) > 0)
                <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ $pendingReports }}</span>
            @endif
        </a>
    @endforeach
</div>
