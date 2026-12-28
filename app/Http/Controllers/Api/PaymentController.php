<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    use HasRoleGuard;

    /** Only the penyewa's own bookings can be paid / listed. */
    private function ownBooking(Request $request, int $bookingId): Booking
    {
        return Booking::where('user_id', $request->user()->id)->findOrFail($bookingId);
    }

    public function store(Request $request, int $bookingId)
    {
        $this->ensureRole($request, 'penyewa');
        $booking = $this->ownBooking($request, $bookingId);

        if ($booking->status !== 'confirmed') {
            abort(409, 'Hanya booking yang sudah dikonfirmasi yang dapat dibayar.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $payment = DB::transaction(function () use ($booking, $validated) {
            $payment = Payment::create([
                'booking_id' => $booking->id,
                'amount' => $validated['amount'],
                'payment_date' => now(),
                'status' => 'pending',
                'invoice_url' => null,
            ]);

            Invoice::create([
                'payment_id' => $payment->id,
                'invoice_date' => now(),
                'amount' => $validated['amount'],
                'status' => 'pending',
            ]);

            return $payment;
        });

        return response()->json(['data' => new PaymentResource($payment)], 201);
    }

    public function index(Request $request, int $bookingId)
    {
        $this->ensureRole($request, 'penyewa');
        $booking = $this->ownBooking($request, $bookingId);
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $payments = Payment::where('booking_id', $booking->id)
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
}
