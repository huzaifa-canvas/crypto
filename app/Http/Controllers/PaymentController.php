<?php

namespace App\Http\Controllers;

use App\Models\Payments;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payments::with(['user', 'booking.course'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('charge_id', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('first_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term)
                            ->orWhere('email', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statuses = Payments::query()->distinct()->orderBy('status')->pluck('status');

        $totals = [
            'revenue' => Payments::whereIn('status', ['paid', 'succeeded'])->sum('amount'),
            'successful' => Payments::whereIn('status', ['paid', 'succeeded'])->count(),
            'other' => Payments::whereNotIn('status', ['paid', 'succeeded'])->count(),
        ];

        return view('payments.index', compact('payments', 'statuses', 'totals'));
    }

    public function show(Payments $payment)
    {
        $payment->load(['user', 'booking.course']);

        return view('payments.show', compact('payment'));
    }
}
