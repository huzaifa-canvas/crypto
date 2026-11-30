{{-- Shared create/edit category form. Expects optional $category --}}
@php $category = $category ?? null; @endphp

<div class="mx-auto max-w-3xl"
     x-data="{
        title: @js(old('title', $category?->title ?? '')),
        slug: @js(old('slug', $category?->slug ?? '')),
        slugTouched: {{ $category ? 'true' : 'false' }},
        preview: @js($category?->image_path ? asset('storage/' . $category->image_path) : null),
        slugify(v) { return v.toString().toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, ''); },
     }"
     x-init="$watch('title', v => { if (!slugTouched) slug = slugify(v) })">

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Category details</h3>
                <p class="card-subtitle">Categories help students browse related courses.</p>
            </div>
        </div>
        <div class="card-body space-y-5">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Title" for="title" required>
                    <input type="text" name="title" id="title" x-model="title" required maxlength="191"
                           placeholder="e.g. Blockchain Basics" class="form-input @error('title') is-invalid @enderror">
                </x-field>
                <x-field label="Slug" for="slug" required hint="Auto-generated from the title.">
                    <input type="text" name="slug" id="slug" x-model="slug" @input="slugTouched = true" required
                           class="form-input @error('slug') is-invalid @enderror">
                </x-field>
            </div>

            <x-field label="Description" for="description">
                <textarea name="description" id="description" rows="4" placeholder="Short description of this category…"
                          class="form-textarea @error('description') is-invalid @enderror">{{ old('description', $category?->description) }}</textarea>
            </x-field>

            <x-field label="Cover image" name="image">
                <div class="flex items-center gap-5">
                    <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200 dark:bg-slate-900/40 dark:ring-slate-700">
                        <template x-if="preview"><img :src="preview" alt="" class="h-full w-full object-cover"></template>
                        <x-icon name="photo" class="h-8 w-8 text-slate-400" x-show="!preview" />
                    </div>
                    <div class="flex-1">
                        <input type="file" name="image" id="image" accept="image/*" class="form-file"
                               @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                        <p class="form-hint">PNG, JPG or WEBP up to 4MB.</p>
                    </div>
                </div>
            </x-field>

            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <span>
                    <span class="block text-sm font-medium text-slate-900 dark:text-white">Active</span>
                    <span class="block text-xs text-slate-500">Inactive categories are hidden from students.</span>
                </span>
                <input type="checkbox" name="status" value="1" class="peer sr-only" @checked(old('status', $category ? $category->status ?? true : true))>
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 dark:bg-slate-600"></span>
            </label>
        </div>
    </div>

    <div class="mt-6 flex items-center justify-end gap-3">
        <a href="{{ route('categories.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> {{ $category ? 'Save changes' : 'Create category' }}</button>
    </div>
</div>
