<?php
namespace App\Http\Controllers;

use App\Models\Payments;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payments::latest()->paginate(15);
        return view('payments.index', compact('payments'));
    }

    public function show(Payments $payment)
    {
        return view('payments.show', compact('payment'));
    }
}
