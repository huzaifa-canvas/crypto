<x-app-layout title="Referrals" subtitle="Users earn a wallet reward when someone signs up with their code, usable as a discount on courses and sessions.">
    <x-slot name="actions">
        <a href="{{ route('admin.settings.edit') }}" class="btn btn-secondary">
            <x-icon name="gift" class="h-4 w-4" /> Reward per signup: ${{ number_format($summary['reward'], 2) }}
        </a>
    </x-slot>

    @php $money = fn ($v) => '$' . number_format((float) $v, 2); @endphp

    {{-- Summary --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Rewards given" :value="$money($summary['total_bonuses'])" icon="gift" color="brand" :hint="$summary['referrals'] . ' referral signups'" />
        <x-stat-card label="In wallets (unused)" :value="$money($summary['outstanding'])" icon="clock" color="amber" :hint="$summary['wallets_to_pay'] . ' users with balance'"
                     :href="route('admin.referrals.index', ['tab' => 'wallets'])" />
        <x-stat-card label="Used on bookings" :value="$money($summary['used'])" icon="credit-card" color="emerald" />
        <x-stat-card label="Reward per signup" :value="$money($summary['reward'])" icon="currency" color="sky" :href="route('admin.settings.edit')" />
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
        <div class="xl:col-span-3">
            <div class="tabs mb-4">
                @foreach (['referrals' => 'Referral signups', 'wallets' => 'Wallets'] as $key => $label)
                    <a href="{{ route('admin.referrals.index', $key === 'wallets' ? ['tab' => 'wallets'] : []) }}"
                       class="tab {{ $tab === $key ? 'tab-active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="card overflow-hidden">
                <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 md:flex-row md:items-center dark:border-slate-700/60">
                    @if ($tab === 'wallets')<input type="hidden" name="tab" value="wallets">@endif
                    <div class="relative flex-1">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email or referral code…" class="form-input pl-10">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary">Search</button>
                        @if (request()->filled('search'))
                            <a href="{{ route('admin.referrals.index', $tab === 'wallets' ? ['tab' => 'wallets'] : []) }}" class="btn btn-ghost">Reset</a>
                        @endif
                    </div>
                </form>

                @if ($rows->isEmpty())
                    <x-empty-state icon="gift" title="Nothing here yet"
                                   description="{{ $tab === 'wallets' ? 'Wallets appear once a user earns a referral reward.' : 'Referral signups appear when new users register with someone’s code.' }}" />
                @elseif ($tab === 'referrals')
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Referrer</th>
                                    <th>Signed up (friend)</th>
                                    <th>Reward</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $tx)
                                    <tr>
                                        <td>
                                            @if ($tx->user)
                                                <p class="font-medium text-slate-900 dark:text-white">{{ $tx->user->name }}</p>
                                                <p class="text-xs text-slate-500">{{ $tx->user->email }} · <code>{{ $tx->user->referral_code }}</code></p>
                                            @else
                                                <span class="text-slate-400">Deleted user</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($tx->referredUser)
                                                <p class="font-medium text-slate-900 dark:text-white">{{ $tx->referredUser->name }}</p>
                                                <p class="text-xs text-slate-500">{{ $tx->referredUser->email }}</p>
                                            @else
                                                <span class="text-slate-400">Deleted user</span>
                                            @endif
                                        </td>
                                        <td class="price">{{ $money($tx->amount) }}</td>
                                        <td class="text-xs">{{ $tx->created_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Referrals</th>
                                    <th>Total earned</th>
                                    <th>Wallet balance</th>
                                    <th class="text-right">Adjust balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $u)
                                    <tr>
                                        <td>
                                            <p class="font-medium text-slate-900 dark:text-white">{{ $u->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $u->email }} · <code>{{ $u->referral_code }}</code></p>
                                        </td>
                                        <td>{{ $u->referrals_count }}</td>
                                        <td>{{ $money($u->total_earned) }}</td>
                                        <td class="price">{{ $money($u->wallet_balance) }}</td>
                                        <td class="text-right">
                                            <form method="POST" action="{{ route('admin.referrals.adjust') }}" class="inline-flex items-center gap-2">
                                                @csrf
                                                <input type="hidden" name="user_id" value="{{ $u->id }}">
                                                <input type="number" name="amount" step="0.01" required placeholder="+5 / -5"
                                                       class="form-input h-9 w-24 text-right" aria-label="Amount (+ add, − remove)">
                                                <input type="text" name="note" required maxlength="255" placeholder="Reason" class="form-input h-9 w-40" aria-label="Reason">
                                                <button class="btn btn-secondary btn-sm">Adjust</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($rows->hasPages())
                    <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $rows->links() }}</div>
                @endif
            </div>
        </div>

        {{-- Recent payouts --}}
        <div class="card h-fit">
            <div class="card-header"><h3 class="card-title">Recent adjustments</h3></div>
            <div class="card-body space-y-3">
                @forelse ($recentPayouts as $p)
                    <div class="flex items-start justify-between gap-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-slate-900 dark:text-white">{{ $p->user?->name ?? 'Deleted user' }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $p->description }}</p>
                            <p class="text-xs text-slate-500">{{ $p->created_at->format('M d, Y') }}{{ $p->admin ? ' · by ' . $p->admin->name : '' }}</p>
                        </div>
                        <span class="price whitespace-nowrap">{{ (float) $p->amount > 0 ? '+' : '−' }}{{ $money(abs((float) $p->amount)) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No manual adjustments yet.</p>
                @endforelse
                <p class="form-hint border-t border-slate-100 pt-3 dark:border-slate-700/60">
                    Wallet money can only be used as a discount on courses and consultations (not withdrawn). Use Adjust for support cases; the user is notified.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
