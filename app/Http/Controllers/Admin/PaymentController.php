<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Models\Payment;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(ListRequest $request): View
    {
        $query = $request->filterQuery(Payment::with('order')->select(['id', 'order_id', 'provider', 'invoice_id', 'payment_id', 'amount', 'status', 'paid_at', 'verified_at', 'created_at']), [], ['status' => 'status', 'provider' => 'provider']);

        return view('admin.payments.index', ['payments' => $query->latest('id')->paginate(20)->withQueryString(), 'providers' => Payment::distinct()->orderBy('provider')->pluck('provider')]);
    }
}
