<x-app-layout :title="'Consultation ' . $booking->reference" :subtitle="'Booked ' . $booking->created_at->format('M d, Y \a\t H:i') . ' UTC'">
    <x-slot name="breadcrumb">
        <a href="{{ route('admin.consultations.index') }}" class="hover:text-slate-900 dark:hover:text-white">Consultations</a> / {{ $booking->reference }}
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('admin.consultations.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Back</a>
    </x-slot>

    @php
        $consultant = $booking->consultant;
        $tz = $consultant->timezone ?? 'UTC';
        $canCancel = in_array($booking->status, ['pending', 'confirmed'], true);
    @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Overview --}}
            <div class="card card-body">
                <div class="grid grid-cols-2 gap-6 sm:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Status</p>
                        <div class="mt-2">@include('admin.consultations._status', ['value' => $booking->status])</div>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Payment</p>
                        <div class="mt-2">@include('admin.consultations._status', ['value' => $booking->payment_status])</div>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Amount</p>
                        <p class="mt-2 font-semibold text-slate-900 dark:text-white">${{ number_format((float) $booking->amount, 2) }} <span class="text-xs uppercase text-slate-500">{{ $booking->currency }}</span></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Duration</p>
                        <p class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $booking->duration_minutes }} min</p>
                    </div>
                </div>
            </div>

            {{-- Schedule --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Schedule</h3></div>
                <dl class="card-body divide-y divide-slate-100 py-2 dark:divide-slate-700/60">
                    <div class="dl-row"><dt>UTC</dt><dd>{{ $booking->starts_at->format('D, M d, Y g:i A') }} – {{ $booking->ends_at->format('g:i A') }}</dd></div>
                    <div class="dl-row"><dt>Consultant time ({{ $tz }})</dt><dd>{{ $booking->starts_at->copy()->setTimezone($tz)->format('D, M d, Y g:i A') }} – {{ $booking->ends_at->copy()->setTimezone($tz)->format('g:i A') }}</dd></div>
                    <div class="dl-row"><dt>Starts</dt><dd>{{ $booking->starts_at->diffForHumans() }}</dd></div>
                </dl>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6 dark:border-slate-700/60">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Session topic</p>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $booking->topic ?: 'No topic provided.' }}</p>
                </div>
            </div>

            {{-- Notes + meeting link --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Admin notes & meeting link</h3>
                        <p class="card-subtitle">Video calls (Zoom / Agora) will be integrated later. You can paste a link manually for now.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.consultations.update', $booking) }}" class="card-body space-y-5">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <x-field label="Provider" for="meeting_provider">
                            <select name="meeting_provider" id="meeting_provider" class="form-select">
                                <option value="">None</option>
                                @foreach (['zoom' => 'Zoom', 'agora' => 'Agora', 'google_meet' => 'Google Meet', 'other' => 'Other'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('meeting_provider', $booking->meeting_provider) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Meeting URL" for="meeting_url" class="sm:col-span-2">
                            <input type="url" name="meeting_url" id="meeting_url" value="{{ old('meeting_url', $booking->meeting_url) }}" placeholder="https://…"
                                   class="form-input @error('meeting_url') is-invalid @enderror">
                        </x-field>
                    </div>
                    <x-field label="Internal notes" for="admin_notes" hint="Only visible to admins.">
                        <textarea name="admin_notes" id="admin_notes" rows="3" class="form-textarea">{{ old('admin_notes', $booking->admin_notes) }}</textarea>
                    </x-field>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary"><x-icon name="check-circle" class="h-4 w-4" /> Save</button>
                    </div>
                </form>
            </div>

            @if ($booking->review)
                <div class="card">
                    <div class="card-header"><h3 class="card-title">User review</h3></div>
                    <div class="card-body">
                        <span class="flex items-center gap-0.5">
                            @for ($i = 1; $i <= 5; $i++)
                                <x-icon name="star" class="h-5 w-5 {{ $i <= $booking->review->rating ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600' }}" />
                            @endfor
                        </span>
                        @if ($booking->review->review)<p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $booking->review->review }}</p>@endif
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Actions --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Actions</h3></div>
                <div class="card-body space-y-3">
                    @if ($booking->status === 'confirmed')
                        <form method="POST" action="{{ route('admin.consultations.complete', $booking) }}" onsubmit="return confirm('Mark this session as completed?')">
                            @csrf
                            <button class="btn btn-primary w-full"><x-icon name="check-circle" class="h-4 w-4" /> Mark completed</button>
                        </form>
                    @endif

                    @if ($canCancel)
                        <form method="POST" action="{{ route('admin.consultations.cancel', $booking) }}" class="space-y-2" x-data="{ open: false }">
                            @csrf
                            <button type="button" class="btn btn-danger w-full" x-show="!open" @click="open = true"><x-icon name="x" class="h-4 w-4" /> Cancel booking</button>
                            <div x-show="open" x-cloak class="space-y-2">
                                <textarea name="cancel_reason" rows="2" class="form-textarea" placeholder="Reason (sent to the user)"></textarea>
                                <div class="flex gap-2">
                                    <button type="button" class="btn btn-secondary flex-1" @click="open = false">Back</button>
                                    <button type="submit" class="btn btn-danger flex-1">Confirm cancel</button>
                                </div>
                                @if ($booking->payment_status === 'paid')
                                    <p class="form-hint">The full session price goes to the user's wallet for their next booking. Store refunds are handled by Apple / Google (RevenueCat updates the status automatically).</p>
                                @endif
                            </div>
                        </form>
                    @endif

                    @if (!$canCancel && $booking->status !== 'confirmed')
                        <p class="text-sm text-slate-500">No actions available for this booking.</p>
                    @endif

                    @if ($booking->status === 'cancelled')
                        <div class="rounded-xl border border-slate-200 p-3 text-xs text-slate-500 dark:border-slate-700">
                            Cancelled by {{ $booking->cancelled_by ?? '—' }} {{ $booking->cancelled_at?->diffForHumans() }}
                            @if ($booking->cancel_reason)<br>Reason: {{ $booking->cancel_reason }}@endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- User --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">User</h3></div>
                <div class="card-body">
                    @if ($booking->user)
                        <a href="{{ route('users.show', $booking->user) }}" class="font-semibold text-slate-900 hover:text-brand-600 dark:text-white">{{ trim($booking->user->first_name . ' ' . $booking->user->last_name) }}</a>
                        <p class="text-sm text-slate-500">{{ $booking->user->email }}</p>
                        @if ($booking->user->phone)<p class="text-sm text-slate-500">{{ $booking->user->phone }}</p>@endif
                    @else
                        <p class="text-sm text-slate-500">User deleted.</p>
                    @endif
                </div>
            </div>

            {{-- Consultant --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Consultant</h3></div>
                <div class="card-body flex items-center gap-3">
                    @if ($consultant?->photo)
                        <img src="{{ asset($consultant->photo) }}" alt="" class="thumb h-12 w-12 rounded-full">
                    @else
                        <span class="avatar h-12 w-12">{{ Str::upper(Str::substr($consultant->name ?? '?', 0, 1)) }}</span>
                    @endif
                    <div>
                        @if ($consultant && !$consultant->trashed())
                            <a href="{{ route('admin.consultants.show', $consultant) }}" class="font-semibold text-slate-900 hover:text-brand-600 dark:text-white">{{ $consultant->name }}</a>
                        @else
                            <span class="font-semibold text-slate-900 dark:text-white">{{ $consultant->name ?? '—' }}</span> <span class="badge badge-gray">Deleted</span>
                        @endif
                        <p class="text-sm text-slate-500">{{ $consultant->title ?? '' }}</p>
                    </div>
                </div>
            </div>

            {{-- Payment --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Payment</h3></div>
                <dl class="card-body divide-y divide-slate-100 py-2 dark:divide-slate-700/60">
                    <div class="dl-row"><dt>Provider</dt><dd class="text-xs">RevenueCat (in-app purchase)</dd></div>
                    <div class="dl-row"><dt>Store transaction</dt><dd class="truncate text-xs">{{ $booking->charge_id ?: '—' }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
