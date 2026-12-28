<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    use HasRoleGuard;

    /** Manual verification: pending -> completed, its invoice -> paid. */
    public function verify(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');
        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'pending') {
            abort(409, 'Hanya pembayaran pending yang dapat diverifikasi.');
        }

        DB::transaction(function () use ($payment) {
            $payment->status = 'completed';
            $payment->save();

            if ($payment->invoice) {
                $payment->invoice->status = 'paid';
                $payment->invoice->save();
            }
        });

        return response()->json(['data' => new PaymentResource($payment->fresh())]);
    }
}
