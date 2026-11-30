{{-- Shared create/edit specialization form. Expects optional $specialization --}}
@php $specialization = $specialization ?? null; @endphp

<div class="mx-auto max-w-2xl">
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Specialization details</h3>
                <p class="card-subtitle">Shown as a filter tab in the mobile app.</p>
            </div>
        </div>
        <div class="card-body space-y-5">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Name" for="name" required>
                    <input type="text" name="name" id="name" value="{{ old('name', $specialization?->name) }}" required maxlength="60"
                           placeholder="e.g. DeFi" class="form-input @error('name') is-invalid @enderror">
                </x-field>
                <x-field label="Slug" for="slug" hint="Leave empty to generate from the name.">
                    <input type="text" name="slug" id="slug" value="{{ old('slug', $specialization?->slug) }}" maxlength="70"
                           class="form-input @error('slug') is-invalid @enderror">
                </x-field>
            </div>

            <x-field label="Sort order" for="sort_order" hint="Lower numbers appear first.">
                <input type="number" name="sort_order" id="sort_order" min="0" value="{{ old('sort_order', $specialization?->sort_order ?? 0) }}"
                       class="form-input sm:w-40 @error('sort_order') is-invalid @enderror">
            </x-field>

            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <span>
                    <span class="block text-sm font-medium text-slate-900 dark:text-white">Active</span>
                    <span class="block text-xs text-slate-500">Inactive specializations are hidden in the app.</span>
                </span>
                <input type="checkbox" name="status" value="1" class="peer sr-only" @checked(old('status', $specialization ? $specialization->status : true))>
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 dark:bg-slate-600"></span>
            </label>
        </div>
    </div>

    <div class="mt-6 flex items-center justify-end gap-3">
        <a href="{{ route('admin.specializations.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> {{ $specialization ? 'Save changes' : 'Create specialization' }}</button>
    </div>
</div>
