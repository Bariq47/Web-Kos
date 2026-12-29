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

    public function index(Request $request)
    {
        $this->ensureRole($request, 'admin');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $payments = Payment::query()
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->query('status'));
            })
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'data' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'per_page' => $payments->perPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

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
