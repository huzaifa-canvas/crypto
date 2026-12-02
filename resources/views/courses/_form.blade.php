{{-- Shared create/edit course form. Expects: $cats, optional $course --}}
@php $course = $course ?? null; @endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3"
     x-data="{
        name: @js(old('name', $course?->name ?? '')),
        slug: @js(old('slug', $course?->slug ?? '')),
        slugTouched: {{ $course ? 'true' : 'false' }},
        preview: @js($course?->feature_image ? asset('storage/' . $course->feature_image) : null),
        slugify(v) { return v.toString().toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, ''); },
     }"
     x-init="$watch('name', v => { if (!slugTouched) slug = slugify(v) })">

    {{-- Main column --}}
    <div class="space-y-6 lg:col-span-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Course details</h3>
                    <p class="card-subtitle">Basic information students will see.</p>
                </div>
            </div>
            <div class="card-body space-y-5">
                <x-field label="Course name" for="name" required>
                    <input type="text" name="name" id="name" x-model="name" required maxlength="191"
                           placeholder="e.g. Crypto Trading Fundamentals"
                           class="form-input @error('name') is-invalid @enderror">
                </x-field>

                <x-field label="Slug" for="slug" required hint="Used in the course URL. Generated from the name automatically.">
                    <div class="flex rounded-xl shadow-sm">
                        <span class="inline-flex items-center rounded-l-xl border border-r-0 border-slate-300 bg-slate-50 px-3 text-sm text-slate-500 dark:border-slate-600 dark:bg-slate-800">/courses/</span>
                        <input type="text" name="slug" id="slug" x-model="slug" @input="slugTouched = true" required
                               class="form-input rounded-l-none shadow-none @error('slug') is-invalid @enderror">
                    </div>
                </x-field>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="Category" for="category_id">
                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">— Uncategorized —</option>
                            @foreach ($cats as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id', $course?->category_id) == $cat->id)>{{ $cat->title }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    <x-field label="Author / Instructor" for="author">
                        <input type="text" name="author" id="author" value="{{ old('author', $course?->author) }}"
                               placeholder="e.g. Jane Smith" class="form-input @error('author') is-invalid @enderror">
                    </x-field>
                </div>

                <x-field label="Description" for="description" hint="What will students learn in this course?">
                    <textarea name="description" id="description" rows="7"
                              placeholder="Write a short overview of the course…"
                              class="form-textarea @error('description') is-invalid @enderror">{{ old('description', $course?->description) }}</textarea>
                </x-field>

                <x-field label="What you'll learn" for="what_you_learn" hint="Shown on the app's Course Detail screen. Use new lines for separate points.">
                    <textarea name="what_you_learn" id="what_you_learn" rows="5"
                              placeholder="e.g. Read market trends, use technical analysis, manage risk…"
                              class="form-textarea @error('what_you_learn') is-invalid @enderror">{{ old('what_you_learn', $course?->what_you_learn) }}</textarea>
                </x-field>
            </div>
        </div>
    </div>

    {{-- Side column --}}
    <div class="space-y-6">
        {{-- Pricing --}}
        @php
            // is_free: 1 = Free, 0 = Paid (naya course default Free)
            $pricingType = (string) old('is_free', $course ? (int) $course->is_free : 1) === '0' ? 'paid' : 'free';
            $pricingPrice = old('price', $pricingType === 'paid' && (float) ($course?->price ?? 0) > 0 ? $course->price : '');
        @endphp
        {{-- Free select karne par price khali ho jati hai (server 0 save karta hai); Paid par price lazmi --}}
        <div class="card" x-data="{ type: @js($pricingType), price: @js((string) $pricingPrice) }"
             x-init="$watch('type', v => { if (v !== 'paid') price = '' })">
            <div class="card-header"><h3 class="card-title">Pricing</h3></div>
            <div class="card-body space-y-5">
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1 dark:bg-slate-900/60">
                    <label class="cursor-pointer">
                        <input type="radio" name="is_free" value="1" @change="type = 'free'" class="peer sr-only" @checked($pricingType !== 'paid')>
                        <span class="block rounded-lg py-2 text-center text-sm font-semibold text-slate-500 transition peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm dark:peer-checked:bg-slate-700 dark:peer-checked:text-white">Free</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="is_free" value="0" @change="type = 'paid'" class="peer sr-only" @checked($pricingType === 'paid')>
                        <span class="block rounded-lg py-2 text-center text-sm font-semibold text-slate-500 transition peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm dark:peer-checked:bg-slate-700 dark:peer-checked:text-white">Paid</span>
                    </label>
                </div>

                <div x-show="type === 'paid'" @if ($pricingType !== 'paid') style="display: none" @endif>
                    <x-field label="Price (USD)" for="price" name="price" required>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">$</span>
                            <input type="number" step="5" min="5" name="price" id="price" placeholder="e.g. 150"
                                   x-model="price" :required="type === 'paid'" :disabled="type !== 'paid'"
                                   value="{{ $pricingPrice }}"
                                   class="form-input pl-8 @error('price') is-invalid @enderror">
                        </div>
                    </x-field>
                </div>
                <p x-show="type !== 'paid'" @if ($pricingType === 'paid') style="display: none" @endif class="text-sm text-slate-500">
                    This course is free for all students.
                </p>
                @error('is_free')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Visibility --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Visibility</h3></div>
            <div class="card-body space-y-4">
                <label class="flex cursor-pointer items-start justify-between gap-4">
                    <span>
                        <span class="block text-sm font-medium text-slate-900 dark:text-white">Published</span>
                        <span class="block text-xs text-slate-500">Visible to students in the app.</span>
                    </span>
                    <input type="checkbox" name="status" value="1" class="peer sr-only" @checked(old('status', $course ? $course->status : true))>
                    <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 dark:bg-slate-600"></span>
                </label>
                <label class="flex cursor-pointer items-start justify-between gap-4">
                    <span>
                        <span class="block text-sm font-medium text-slate-900 dark:text-white">Featured</span>
                        <span class="block text-xs text-slate-500">Highlight this course on the home screen.</span>
                    </span>
                    <input type="checkbox" name="featured" value="1" class="peer sr-only" @checked(old('featured', $course?->featured))>
                    <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 dark:bg-slate-600"></span>
                </label>
            </div>
        </div>

        {{-- Image --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Feature image</h3></div>
            <div class="card-body">
                <label for="feature_image" class="group relative flex aspect-video cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 text-center transition hover:border-brand-400 hover:bg-brand-50/40 dark:border-slate-600 dark:bg-slate-900/40">
                    <template x-if="preview">
                        <img :src="preview" alt="" class="absolute inset-0 h-full w-full object-cover">
                    </template>
                    <div x-show="!preview" class="px-4">
                        <x-icon name="photo" class="mx-auto h-9 w-9 text-slate-400 group-hover:text-brand-500" />
                        <p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">Click to upload</p>
                        <p class="text-xs text-slate-500">PNG, JPG or WEBP · max 4MB</p>
                    </div>
                    <div x-show="preview" x-cloak class="absolute inset-0 flex items-center justify-center bg-slate-900/50 opacity-0 transition group-hover:opacity-100">
                        <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-slate-800">Change image</span>
                    </div>
                </label>
                <input type="file" name="feature_image" id="feature_image" accept="image/*" class="sr-only"
                       @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)">
                @error('feature_image')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Preview video --}}
        <div class="card" x-data="{ fileName: null, remove: false }">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Preview video</h3>
                    <p class="card-subtitle">Plays on the Course Detail screen before purchase.</p>
                </div>
            </div>
            <div class="card-body space-y-3">
                @if ($course?->preview_video)
                    <div x-show="!remove && !fileName">
                        <video src="{{ asset($course->preview_video) }}" controls preload="metadata" class="aspect-video w-full rounded-xl bg-black"></video>
                        <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                            <input type="checkbox" name="remove_preview_video" value="1" x-model="remove" class="form-checkbox"> Remove current video
                        </label>
                    </div>
                @endif
                <label for="preview_video" class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-4 transition hover:border-brand-400 dark:border-slate-600 dark:bg-slate-900/40">
                    <x-icon name="play" class="h-6 w-6 shrink-0 text-slate-400" />
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-slate-700 dark:text-slate-300" x-text="fileName || '{{ $course?->preview_video ? 'Replace video' : 'Upload video' }}'"></span>
                        <span class="block text-xs text-slate-500">MP4, MOV or WEBM · max 200MB</span>
                    </span>
                </label>
                <input type="file" name="preview_video" id="preview_video" accept="video/mp4,video/quicktime,video/webm" class="sr-only"
                       @change="fileName = $event.target.files[0]?.name">
                @error('preview_video')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>
</div>

{{-- Sticky action bar --}}
<div class="sticky bottom-0 z-10 -mx-4 mt-6 border-t border-slate-200 bg-white/90 px-4 py-4 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 dark:border-slate-800 dark:bg-slate-950/90">
    <div class="mx-auto flex max-w-7xl items-center justify-end gap-3">
        <a href="{{ route('courses.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check-circle" class="h-4 w-4" /> {{ $course ? 'Save changes' : 'Create course' }}
        </button>
    </div>
</div>
