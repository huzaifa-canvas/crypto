<x-app-layout title="Edit booking #{{ $booking->id }}" subtitle="Update payment status and learning progress.">
    <x-slot name="breadcrumb">
        <a href="{{ route('bookings.index') }}" class="hover:text-slate-900 dark:hover:text-white">Bookings</a> /
        <a href="{{ route('bookings.show', $booking) }}" class="hover:text-slate-900 dark:hover:text-white">#{{ $booking->id }}</a> / Edit
    </x-slot>

    <form action="{{ route('bookings.update', $booking) }}" method="POST" class="mx-auto max-w-3xl">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-900/40">
                    <span class="avatar h-10 w-10 text-sm">{{ $booking->user->initials ?? '?' }}</span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Student</p>
                        <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $booking->user->name ?? 'Deleted user' }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $booking->user->email ?? '' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-900/40">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                        <x-icon name="academic-cap" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Course</p>
                        <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $booking->course->name ?? 'Deleted course' }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $booking->course && $booking->course->payment_status === 'paid' ? '$' . number_format((float) $booking->course->price, 2) : 'Free' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-6">
            <div class="card-header">
                <h3 class="card-title">Booking status</h3>
            </div>
            <div class="card-body space-y-5">
                <x-field label="Booking date" for="booking_date" class="sm:w-1/2 sm:pr-2.5">
                    <input type="date" name="booking_date" id="booking_date"
                           value="{{ old('booking_date', $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('Y-m-d') : '') }}"
                           class="form-input @error('booking_date') is-invalid @enderror">
                </x-field>

                @include('bookings._status-fields', ['booking' => $booking])
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('bookings.show', $booking) }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> Save changes</button>
        </div>
    </form>
</x-app-layout>
