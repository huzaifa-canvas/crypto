<x-app-layout :title="$course->name" subtitle="Course builder — organise modules and sessions.">
    <x-slot name="breadcrumb">
        <a href="{{ route('courses.index') }}" class="hover:text-slate-900 dark:hover:text-white">Courses</a> / Builder
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('courses.edit', $course) }}" class="btn btn-secondary"><x-icon name="pencil" class="h-4 w-4" /> Edit details</a>
        <a href="#add-module" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add module</a>
    </x-slot>

    @php $sessionCount = $course->modules->sum(fn ($m) => $m->sessions->count()); @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- ===== Modules ===== --}}
        <div class="space-y-4 lg:col-span-2">
            @forelse ($course->modules as $module)
                <div class="card overflow-hidden" x-data="{ open: true, editing: false }">
                    {{-- Module header --}}
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-700/60 dark:bg-slate-900/30">
                        <button type="button" @click="open = !open" class="icon-btn" :aria-expanded="open">
                            <x-icon name="chevron-down" class="h-4 w-4 transition" ::class="open ? '' : '-rotate-90'" />
                        </button>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white">{{ $loop->iteration }}</span>

                        <div class="min-w-0 flex-1" x-show="!editing">
                            <h3 class="truncate font-semibold text-slate-900 dark:text-white">{{ $module->title }}</h3>
                            <p class="text-xs text-slate-500">{{ $module->sessions->count() }} {{ Str::plural('session', $module->sessions->count()) }} · Order {{ $module->sort_order }}</p>
                        </div>

                        <form x-show="editing" x-cloak action="{{ route('modules.update', $module) }}" method="POST" class="flex flex-1 flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="text" name="title" value="{{ $module->title }}" required class="form-input h-9 min-w-[10rem] flex-1">
                            <input type="number" name="sort_order" value="{{ $module->sort_order }}" class="form-input h-9 w-20" title="Order">
                            <button class="btn btn-primary btn-sm">Save</button>
                            <button type="button" @click="editing = false" class="btn btn-ghost btn-sm">Cancel</button>
                        </form>

                        <div class="flex items-center gap-1" x-show="!editing">
                            <button type="button" @click="editing = true; open = true" class="icon-btn" title="Rename module"><x-icon name="pencil" class="h-[18px] w-[18px]" /></button>
                            <x-delete-button :action="route('modules.destroy', $module)" confirm="Delete this module and all of its sessions?" label="Delete module" />
                        </div>
                    </div>

                    <div x-show="open" x-transition.opacity>
                        {{-- Sessions --}}
                        @if ($module->sessions->isNotEmpty())
                            <ul class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                @foreach ($module->sessions as $session)
                                    @php
                                        $mime = (string) $session->mime_type;
                                        $sIcon = str_starts_with($mime, 'video') ? 'play' : (str_starts_with($mime, 'image') ? 'photo' : 'document');
                                    @endphp
                                    <li class="px-5 py-3.5" x-data="{ edit: false }">
                                        <div class="flex items-center gap-3" x-show="!edit">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-700/60 dark:text-slate-300">
                                                <x-icon :name="$sIcon" class="h-5 w-5" />
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $session->title }}</p>
                                                <p class="truncate text-xs text-slate-500">
                                                    @if ($session->duration_seconds)
                                                        <span class="font-medium text-slate-600 dark:text-slate-300">{{ intdiv($session->duration_seconds, 3600) ? intdiv($session->duration_seconds, 3600) . 'h ' : '' }}{{ intdiv($session->duration_seconds % 3600, 60) }}m</span> ·
                                                    @endif
                                                    {{ $session->description ? Str::limit($session->description, 80) : ($mime ?: 'No file attached') }}
                                                </p>
                                            </div>
                                            @if ($session->file_path)
                                                <a href="{{ asset('storage/' . $session->file_path) }}" target="_blank" class="icon-btn" title="Open file"><x-icon name="eye" class="h-[18px] w-[18px]" /></a>
                                            @endif
                                            <button type="button" @click="edit = true" class="icon-btn" title="Edit session"><x-icon name="pencil" class="h-[18px] w-[18px]" /></button>
                                            <x-delete-button :action="route('sessions.destroy', $session)" confirm="Delete this session?" label="Delete session" />
                                        </div>

                                        {{-- Inline edit --}}
                                        <form x-show="edit" x-cloak action="{{ route('sessions.update', $session) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="module_id" value="{{ $module->id }}">
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                                <input type="text" name="title" value="{{ $session->title }}" required class="form-input" placeholder="Session title">
                                                <input type="number" name="duration_minutes" step="0.01" min="0" max="1440"
                                                       value="{{ $session->duration_seconds ? round($session->duration_seconds / 60, 2) : '' }}"
                                                       class="form-input" placeholder="Duration (minutes)" title="Duration in minutes">
                                                <input type="file" name="file_path" class="form-file self-center">
                                            </div>
                                            <textarea name="description" rows="2" class="form-textarea" placeholder="Description (optional)">{{ $session->description }}</textarea>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" @click="edit = false" class="btn btn-ghost btn-sm">Cancel</button>
                                                <button class="btn btn-primary btn-sm">Save session</button>
                                            </div>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="px-5 py-6 text-center text-sm text-slate-500">No sessions in this module yet.</p>
                        @endif

                        {{-- Add session --}}
                        <div class="border-t border-dashed border-slate-200 bg-slate-50/50 px-5 py-4 dark:border-slate-700 dark:bg-slate-900/20" x-data="{ adding: false }">
                            <button type="button" x-show="!adding" @click="adding = true" class="flex items-center gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                <x-icon name="plus" class="h-4 w-4" /> Add session
                            </button>
                            <form x-show="adding" x-cloak action="{{ route('courses.sessions.store', $course) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <input type="hidden" name="module_id" value="{{ $module->id }}">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label class="form-label">Session title <span class="req">*</span></label>
                                        <input type="text" name="title" required class="form-input" placeholder="e.g. Introduction to wallets">
                                    </div>
                                    <div>
                                        <label class="form-label">Duration (minutes)</label>
                                        <input type="number" name="duration_minutes" step="0.01" min="0" max="1440" class="form-input" placeholder="e.g. 63">
                                    </div>
                                    <div>
                                        <label class="form-label">File (video, PDF, image…)</label>
                                        <input type="file" name="file_path" class="form-file mt-1">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label">Description</label>
                                    <textarea name="description" rows="2" class="form-textarea" placeholder="Optional"></textarea>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="adding = false" class="btn btn-ghost btn-sm">Cancel</button>
                                    <button class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Add session</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card">
                    <x-empty-state icon="stack" title="No modules yet" description="Modules group your sessions into sections. Add the first one using the form." />
                </div>
            @endforelse

            {{-- Add module --}}
            <div id="add-module" class="card scroll-mt-24">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Add a new module</h3>
                        <p class="card-subtitle">Modules are shown in ascending order.</p>
                    </div>
                </div>
                <form action="{{ route('courses.modules.store', $course) }}" method="POST" class="card-body flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf
                    <x-field label="Module title" for="module_title" name="title" required class="flex-1">
                        <input type="text" id="module_title" name="title" required placeholder="e.g. Getting started" class="form-input @error('title') is-invalid @enderror">
                    </x-field>
                    <x-field label="Order" for="sort_order" name="sort_order" class="sm:w-28">
                        <input type="number" id="sort_order" name="sort_order" value="{{ $course->modules->count() + 1 }}" class="form-input">
                    </x-field>
                    <button type="submit" class="btn btn-primary h-11"><x-icon name="plus" class="h-4 w-4" /> Add module</button>
                </form>
            </div>
        </div>

        {{-- ===== Summary sidebar ===== --}}
        <div class="space-y-6">
            <div class="card overflow-hidden">
                @if ($course->feature_image)
                    <img src="{{ asset('storage/' . $course->feature_image) }}" alt="" class="aspect-video w-full object-cover">
                @else
                    <div class="flex aspect-video items-center justify-center bg-gradient-to-br from-brand-500 via-violet-500 to-fuchsia-500">
                        <x-icon name="academic-cap" class="h-14 w-14 text-white/80" />
                    </div>
                @endif
                <div class="card-body">
                    <div class="flex flex-wrap gap-2">
                        <x-status-badge :status="$course->status ? 'active' : 'draft'">{{ $course->status ? 'Published' : 'Draft' }}</x-status-badge>
                        @if ($course->featured)<span class="badge badge-yellow">Featured</span>@endif
                        @if ($course->category)<span class="badge badge-indigo">{{ $course->category->title }}</span>@endif
                    </div>
                    <dl class="mt-4 divide-y divide-slate-100 dark:divide-slate-700/60">
                        <div class="dl-row"><dt>Price</dt><dd>{{ $course->payment_status === 'paid' ? '$' . number_format((float) $course->price, 2) : 'Free' }}</dd></div>
                        <div class="dl-row"><dt>Author</dt><dd>{{ $course->author ?: '—' }}</dd></div>
                        <div class="dl-row"><dt>Modules</dt><dd>{{ $course->modules->count() }}</dd></div>
                        <div class="dl-row"><dt>Sessions</dt><dd>{{ $sessionCount }}</dd></div>
                        <div class="dl-row"><dt>Bookings</dt><dd><a href="{{ route('bookings.index', ['course' => $course->id]) }}" class="link">{{ $course->bookings_count }}</a></dd></div>
                        <div class="dl-row"><dt>Created</dt><dd>{{ $course->created_at?->format('M d, Y') }}</dd></div>
                    </dl>
                </div>
            </div>

            @if ($course->description)
                <div class="card card-body">
                    <h3 class="card-title">About this course</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $course->description }}</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
