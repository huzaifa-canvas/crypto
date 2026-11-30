<x-app-layout title="In-App Purchases" subtitle="App Store / Google Play purchases received through RevenueCat.">

    <div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Gross revenue (USD)" :value="'$' . number_format($totals['revenue'], 2)" icon="currency" color="emerald" />
        <x-stat-card label="Used (claimed)" :value="number_format($totals['claimed'])" icon="check-circle" color="brand" />
        <x-stat-card label="Credit / not yet used" :value="number_format($totals['unclaimed'])" icon="clock" color="amber" />
        <x-stat-card label="Refunded by store" :value="number_format($totals['refunded'])" icon="x" color="rose" />
    </div>

    {{-- RevenueCat connection health --}}
    <div class="card mb-6">
        <div class="card-body flex flex-col gap-3 text-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <span class="badge {{ $webhook['api_key'] ? 'badge-green' : 'badge-red' }}">API key {{ $webhook['api_key'] ? 'set' : 'missing' }}</span>
                <span class="badge {{ $webhook['configured'] ? 'badge-green' : 'badge-red' }}">Webhook auth {{ $webhook['configured'] ? 'set' : 'missing' }}</span>
                @if ($webhook['failed'])
                    <span class="badge badge-red">{{ $webhook['failed'] }} failed webhook event(s)</span>
                @endif
            </div>
            <p class="text-slate-500 dark:text-slate-400">
                Webhook URL: <code class="text-xs">{{ url('/api/webhooks/revenuecat') }}</code>
                · Last event:
                {{ $webhook['last_event'] ? $webhook['last_event']->type . ' · ' . \Illuminate\Support\Carbon::parse($webhook['last_event']->created_at)->diffForHumans() : 'none yet' }}
            </p>
        </div>
    </div>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 dark:border-slate-700/60 md:flex-row md:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search email, product or transaction ID…" class="form-input pl-10">
            </div>
            <select name="status" class="form-select md:w-48" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-secondary"><x-icon name="funnel" class="h-4 w-4" /> Filter</button>
                @if (request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.purchases.index') }}" class="btn btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if ($purchases->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Store</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Used for</th>
                            <th>Purchased</th>
                            <th>Transaction</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchases as $p)
                            <tr>
                                <td>
                                    @if ($p->user)
                                        <p class="max-w-[12rem] truncate font-medium text-slate-900 dark:text-white">{{ $p->user->name }}</p>
                                        <p class="max-w-[12rem] truncate text-xs text-slate-500">{{ $p->user->email }}</p>
                                    @else
                                        <span class="text-slate-400" title="{{ $p->app_user_id }}">Unknown user</span>
                                    @endif
                                </td>
                                <td><code class="text-xs">{{ $p->product_id }}</code></td>
                                <td>
                                    {{ $p->store ? str_replace('_', ' ', ucwords(strtolower($p->store), '_')) : '—' }}
                                    @if ($p->environment === 'SANDBOX')
                                        <span class="badge badge-yellow ml-1">Sandbox</span>
                                    @endif
                                </td>
                                <td class="price">
                                    {{ $p->price_usd !== null ? '$' . number_format((float) $p->price_usd, 2) : '—' }}
                                    @if ($p->currency && strtoupper($p->currency) !== 'USD' && $p->price_local !== null)
                                        <span class="block text-xs text-slate-500">{{ number_format((float) $p->price_local, 2) }} {{ strtoupper($p->currency) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ ['claimed' => 'badge-green', 'unclaimed' => 'badge-yellow', 'refunded' => 'badge-red'][$p->status] ?? 'badge-gray' }}">
                                        {{ $p->status === 'unclaimed' ? 'Credit' : ucfirst($p->status) }}
                                    </span>
                                </td>
                                <td class="text-xs">
                                    @php $order = $p->purchasable_type === 'checkout_order' ? $orders->get($p->purchasable_id) : null; @endphp
                                    @if ($order && $order->item_type === 'course')
                                        <span>Course #{{ $order->item_id }}</span>
                                    @elseif ($order && Route::has('admin.consultations.show'))
                                        <a href="{{ route('admin.consultations.show', $order->item_id) }}" class="link">Consultation #{{ $order->item_id }}</a>
                                    @elseif ($p->purchasable_type === 'wallet')
                                        <span>Added to wallet</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                    @if ($order)
                                        <span class="block text-slate-500">
                                            {{ $order->reference }} · list ${{ number_format((float) $order->list_price, 2) }}@if ((float) $order->wallet_amount > 0), wallet −${{ number_format((float) $order->wallet_amount, 2) }}@endif
                                        </span>
                                    @endif
                                </td>
                                <td class="text-xs">{{ $p->purchased_at?->format('M d, Y H:i') ?? $p->created_at->format('M d, Y H:i') }}</td>
                                <td><code class="text-xs" title="{{ $p->transaction_id }}">{{ \Illuminate\Support\Str::limit($p->transaction_id, 18) }}</code></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-700/60">{{ $purchases->links() }}</div>
        @else
            <x-empty-state icon="currency" title="No purchases yet" description="In-app purchases will appear here once users buy courses or sessions in the app." />
        @endif
    </div>
</x-app-layout>
