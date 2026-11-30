<x-app-layout title="Specializations" subtitle="Tabs shown on the app's “Find a Consultant” screen (Trading, Portfolio, DeFi…).">
    <x-slot name="actions">
        <a href="{{ route('admin.consultants.index') }}" class="btn btn-secondary"><x-icon name="users" class="h-4 w-4" /> Consultants</a>
        <a href="{{ route('admin.specializations.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add specialization</a>
    </x-slot>

    <form method="GET" class="mb-6 flex gap-3">
        <div class="relative flex-1 sm:max-w-sm">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search specializations…" class="form-input pl-10">
        </div>
        <button class="btn btn-secondary">Search</button>
        @if (request('search'))
            <a href="{{ route('admin.specializations.index') }}" class="btn btn-ghost">Reset</a>
        @endif
    </form>

    <div class="card overflow-hidden">
        @if ($specializations->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Order</th>
                            <th>Consultants</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($specializations as $spec)
                            <tr>
                                <td class="font-semibold text-slate-900 dark:text-white">{{ $spec->name }}</td>
                                <td class="text-slate-500">{{ $spec->slug }}</td>
                                <td>{{ $spec->sort_order }}</td>
                                <td>
                                    <a href="{{ route('admin.consultants.index') }}" class="badge badge-indigo">{{ $spec->consultants_count }}</a>
                                </td>
                                <td><x-status-badge :status="$spec->status ? 'active' : 'inactive'" /></td>
                                <td class="text-right">
                                    <a href="{{ route('admin.specializations.edit', $spec) }}" class="icon-btn" title="Edit"><x-icon name="pencil" class="h-[18px] w-[18px]" /></a>
                                    <x-delete-button :action="route('admin.specializations.destroy', $spec)" confirm="Delete this specialization? Consultants will simply lose this tag." />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($specializations->hasPages())
                <div class="border-t border-slate-100 p-4 dark:border-slate-700/60">{{ $specializations->links() }}</div>
            @endif
        @else
            <x-empty-state icon="tag" title="No specializations yet" description="Create specializations like Trading, Portfolio or DeFi to group consultants.">
                <a href="{{ route('admin.specializations.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add specialization</a>
            </x-empty-state>
        @endif
    </div>
</x-app-layout>
