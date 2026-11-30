<x-app-layout :title="'Edit: ' . $page->title" subtitle="Plain text. Separate sections with a blank line; a line like '1. Heading' becomes a heading, lines starting with '- ' become a list.">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.pages.index') }}" class="hover:text-slate-900 dark:hover:text-white">Pages</a> / Edit
    </x-slot>

    <form method="POST" action="{{ route('admin.pages.update', $page) }}" x-data="{ content: @js(old('content', $page->content ?? '')), tab: 'write' }">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-body space-y-5">
                    <x-field label="Title" for="title" name="title" required>
                        <input type="text" name="title" id="title" required maxlength="191" value="{{ old('title', $page->title) }}"
                               class="form-input @error('title') is-invalid @enderror">
                    </x-field>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="content" class="form-label mb-0">Content</label>
                            <div class="flex gap-1 rounded-lg bg-slate-100 p-0.5 dark:bg-slate-900/60">
                                <button type="button" @click="tab = 'write'" class="rounded-md px-3 py-1 text-xs font-semibold"
                                        :class="tab === 'write' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500'">Write</button>
                                <button type="button" @click="tab = 'preview'" class="rounded-md px-3 py-1 text-xs font-semibold"
                                        :class="tab === 'preview' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500'">Preview</button>
                            </div>
                        </div>
                        <textarea name="content" id="content" rows="18" x-show="tab === 'write'" x-model="content"
                                  class="form-textarea font-mono text-[13px] @error('content') is-invalid @enderror"></textarea>
                        {{-- Preview: escaped text (x-text), no HTML execution --}}
                        <div x-show="tab === 'preview'" x-cloak
                             class="min-h-[20rem] whitespace-pre-line rounded-xl p-4 text-sm leading-relaxed text-slate-700 ring-1 ring-slate-200 dark:text-slate-300 dark:ring-slate-700"
                             x-text="content || 'Nothing to preview.'"></div>
                        @error('content')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Visibility</h3></div>
                    <div class="card-body">
                        <label class="flex cursor-pointer items-start justify-between gap-4">
                            <span>
                                <span class="block text-sm font-medium text-slate-900 dark:text-white">Published</span>
                                <span class="block text-xs text-slate-500">Hidden pages return 404 on the web and in the app.</span>
                            </span>
                            <input type="checkbox" name="status" value="1" class="peer sr-only" @checked(old('status', $page->status))>
                            <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 dark:bg-slate-600"></span>
                        </label>
                    </div>
                </div>
                <div class="card card-body">
                    <dl class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <div class="dl-row"><dt>Slug</dt><dd>{{ $page->slug }}</dd></div>
                        <div class="dl-row"><dt>Web</dt><dd class="text-xs"><a href="{{ route('pages.show', $page->slug) }}" target="_blank" rel="noopener" class="hover:text-brand-300">/pages/{{ $page->slug }}</a></dd></div>
                        <div class="dl-row"><dt>Updated</dt><dd>{{ $page->updated_at?->format('M d, Y H:i') }}</dd></div>
                    </dl>
                </div>
                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> Save page</button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
