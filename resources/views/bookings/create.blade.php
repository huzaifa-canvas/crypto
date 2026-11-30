<x-app-layout title="Create booking" subtitle="Manually enrol a user in a course.">
    <x-slot name="breadcrumb">
        <a href="{{ route('bookings.index') }}" class="hover:text-slate-900 dark:hover:text-white">Bookings</a> / New
    </x-slot>

    <form action="{{ route('bookings.store') }}" method="POST" class="mx-auto max-w-3xl">
        @csrf

        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Student &amp; course</h3>
                    <p class="card-subtitle">Who is enrolling, and in which course?</p>
                </div>
            </div>
            <div class="card-body space-y-5">
                <x-field label="Student" for="user_id" required>
                    <select name="user_id" id="user_id" required class="form-select @error('user_id') is-invalid @enderror">
                        <option value="">Select a user…</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(old('user_id', request('user')) == $user->id)>{{ $user->name }} — {{ $user->email }}</option>
                        @endforeach
                    </select>
                </x-field>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="Course" for="course_id" required>
                        <select name="course_id" id="course_id" required class="form-select @error('course_id') is-invalid @enderror">
                            <option value="">Select a course…</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected(old('course_id', request('course')) == $course->id)>
                                    {{ $course->name }} ({{ (float) $course->price > 0 ? '$' . number_format((float) $course->price, 2) : 'Free' }})
                                </option>
                            @endforeach
                        </select>
                    </x-field>

                    <x-field label="Booking date" for="booking_date" required>
                        <input type="date" name="booking_date" id="booking_date" required
                               value="{{ old('booking_date', date('Y-m-d')) }}"
                               class="form-input @error('booking_date') is-invalid @enderror">
                    </x-field>
                </div>
            </div>
        </div>

        <div class="card mt-6">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Status</h3>
                    <p class="card-subtitle">Payment and learning progress.</p>
                </div>
            </div>
            <div class="card-body">
                @include('bookings._status-fields')
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('bookings.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> Create booking</button>
        </div>
    </form>
</x-app-layout>
