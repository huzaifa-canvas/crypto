<x-app-layout title="Booking #{{ $booking->id }}" :subtitle="'Created ' . $booking->created_at?->format('M d, Y \a\t H:i')">
    <x-slot name="breadcrumb">
        <a href="{{ route('bookings.index') }}" class="hover:text-slate-900 dark:hover:text-white">Bookings</a> / #{{ $booking->id }}
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('bookings.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Back</a>
        <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit booking</a>
    </x-slot>

    @php $progress = max(0, min(100, (int) $booking->progress)); @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Status overview --}}
            <div class="card card-body">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Payment</p>
                        <div class="mt-2"><x-status-badge :status="$booking->payment_status" class="text-sm" /></div>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Course status</p>
                        <div class="mt-2"><x-status-badge :status="$booking->course_status ?? 'not_started'" class="text-sm" /></div>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Booked on</p>
                        <p class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('M d, Y') : '—' }}</p>
                    </div>
                </div>
                <div class="mt-6">
                    <div class="mb-2 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700 dark:text-slate-300">Learning progress</span>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $progress }}%</span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700/60">
                        <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-violet-500" style="width: {{ $progress }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Course --}}
            <div class="card overflow-hidden">
                <div class="card-header"><h3 class="card-title">Course</h3></div>
                @if ($booking->course)
                    <div class="card-body flex flex-col gap-5 sm:flex-row">
                        @if ($booking->course->feature_image)
                            <img src="{{ asset('storage/' . $booking->course->feature_image) }}" alt="" class="thumb aspect-video w-full sm:w-48">
                        @else
                            <div class="flex aspect-video w-full shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-500 sm:w-48">
                                <x-icon name="academic-cap" class="h-10 w-10 text-white/80" />
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('courses.show', $booking->course) }}" class="text-lg font-semibold text-slate-900 hover:text-brand-600 dark:text-white">{{ $booking->course->name }}</a>
                            <dl class="mt-2 divide-y divide-slate-100 dark:divide-slate-700/60">
                                <div class="dl-row"><dt>Category</dt><dd>{{ $booking->course->category->title ?? '—' }}</dd></div>
                                <div class="dl-row"><dt>Author</dt><dd>{{ $booking->course->author ?: '—' }}</dd></div>
                                <div class="dl-row"><dt>Price</dt><dd>{{ ! $booking->course->is_free ? '$' . number_format((float) $booking->course->price, 2) : 'Free' }}</dd></div>
                            </dl>
                        </div>
                    </div>
                @else
                    <x-empty-state icon="academic-cap" title="Course was deleted" />
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Certificate (course complete hone par khud banta hai) --}}
            @if ($booking->certificate)
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Certificate</h3></div>
                    <div class="card-body space-y-4">
                        <dl class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            <div class="dl-row"><dt>Certificate ID</dt><dd class="font-semibold">{{ $booking->certificate->certificate_no }}</dd></div>
                            <div class="dl-row"><dt>Issued</dt><dd>{{ $booking->certificate->issued_at->format('M d, Y') }}</dd></div>
                        </dl>
                        @if ($booking->certificate->file_path)
                            <a href="{{ \App\Support\Media::url($booking->certificate->file_path) }}" target="_blank" rel="noopener" class="btn btn-secondary w-full justify-center">
                                <x-icon name="document" class="h-4 w-4" /> View certificate (PDF)
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Student --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Student</h3></div>
                @if ($booking->user)
                    <div class="card-body">
                        <div class="flex items-center gap-3">
                            <span class="avatar h-12 w-12">{{ $booking->user->initials }}</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $booking->user->name }}</p>
                                <p class="truncate text-sm text-slate-500">{{ $booking->user->email }}</p>
                            </div>
                        </div>
                        <dl class="mt-4 divide-y divide-slate-100 dark:divide-slate-700/60">
                            <div class="dl-row"><dt>Phone</dt><dd>{{ $booking->user->phone ?: '—' }}</dd></div>
                            <div class="dl-row"><dt>Member since</dt><dd>{{ $booking->user->created_at?->format('M Y') }}</dd></div>
                        </dl>
                        <a href="{{ route('users.show', $booking->user) }}" class="btn btn-secondary mt-4 w-full">View profile</a>
                    </div>
                @else
                    <x-empty-state icon="user" title="User was deleted" />
                @endif
            </div>

            {{-- Payment --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Payment</h3></div>
                <div class="card-body">
                    @if ($booking->payment)
                        <dl class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            <div class="dl-row"><dt>Amount</dt><dd>{{ strtoupper($booking->payment->currency ?? 'usd') }} {{ number_format((float) $booking->payment->amount, 2) }}</dd></div>
                            <div class="dl-row"><dt>Status</dt><dd><x-status-badge :status="$booking->payment->status" /></dd></div>
                            <div class="dl-row"><dt>Date</dt><dd>{{ $booking->payment->created_at?->format('M d, Y') }}</dd></div>
                        </dl>
                        <a href="{{ route('payments.show', $booking->payment) }}" class="btn btn-secondary mt-4 w-full">View transaction</a>
                    @else
                        <p class="text-sm text-slate-500">No payment transaction is linked to this booking.</p>
                    @endif
                </div>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-semibold text-rose-600 dark:text-rose-400">Danger zone</h3>
                <p class="mt-1 text-sm text-slate-500">Deleting a booking removes the enrolment permanently.</p>
                <form action="{{ route('bookings.destroy', $booking) }}" method="POST" class="mt-4" onsubmit="return confirm('Delete this booking permanently?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger w-full"><x-icon name="trash" class="h-4 w-4" /> Delete booking</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
