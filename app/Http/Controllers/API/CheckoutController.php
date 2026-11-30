<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CheckoutOrder;
use App\Models\ConsultationBooking;
use App\Models\CourseBooking;
use App\Services\Payments\PurchaseService;
use Illuminate\Http\Request;

/**
 * Checkout order (course ya consultation) ka status / confirm / cancel.
 *
 * Mobile flow:
 *   1. POST /course/{id}/checkout  ya  POST /consultants/{id}/book  → payment.order_id + payment.product_id
 *   2. RevenueCat SDK: purchase(product_id)
 *   3. POST /checkout/{order_id}/confirm → 200 paid | 402 abhi nahi mili (dobara try) | 409 order khatam
 */
class CheckoutController extends Controller
{
    /** GET /checkout/{id} */
    public function show(Request $request, int $id)
    {
        return response()->json(['status' => true, 'data' => $this->data($this->order($request, $id))]);
    }

    /** POST /checkout/{id}/confirm */
    public function confirm(Request $request, int $id, PurchaseService $purchases)
    {
        $order = $purchases->confirm($this->order($request, $id));

        return match ($order->status) {
            CheckoutOrder::STATUS_PAID => response()->json([
                'status'  => true,
                'message' => $order->item_type === CheckoutOrder::ITEM_COURSE ? 'Enrolled successfully.' : 'Consultation booked successfully.',
                'data'    => $this->data($order),
            ]),
            CheckoutOrder::STATUS_PENDING => response()->json([
                'status'  => false,
                'message' => 'Payment not received yet. Please try again in a moment.',
                'data'    => $this->data($order),
            ], 402),
            default => response()->json([
                'status'  => false,
                'message' => 'This checkout is no longer active. If you paid, the amount has been added to your wallet.',
                'data'    => $this->data($order),
            ], 409),
        };
    }

    /** POST /checkout/{id}/cancel: user ne payment screen band kar di. Wallet discount wapas. */
    public function cancel(Request $request, int $id, PurchaseService $purchases)
    {
        $order = $this->order($request, $id);

        if (!$order->isPending()) {
            return response()->json(['status' => false, 'message' => 'This checkout can no longer be cancelled.', 'data' => $this->data($order)], 422);
        }

        $purchases->cancelOrder($order);

        return response()->json([
            'status'         => true,
            'message'        => 'Checkout cancelled.',
            'wallet_balance' => (float) $request->user()->fresh()->wallet_balance,
            'data'           => $this->data($order->fresh()),
        ]);
    }

    private function order(Request $request, int $id): CheckoutOrder
    {
        return CheckoutOrder::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function data(CheckoutOrder $order): array
    {
        $data = $order->toPaymentArray() + ['item_type' => $order->item_type, 'item_id' => $order->item_id];

        if ($order->status === CheckoutOrder::STATUS_PAID) {
            $data['course_booking_id'] = $order->item_type === CheckoutOrder::ITEM_COURSE
                ? CourseBooking::where('user_id', $order->user_id)->where('course_id', $order->item_id)->where('payment_status', 'paid')->latest('id')->value('id')
                : null;
            $data['consultation_status'] = $order->item_type === CheckoutOrder::ITEM_CONSULTATION
                ? ConsultationBooking::whereKey($order->item_id)->value('status')
                : null;
        }

        return $data;
    }
}
