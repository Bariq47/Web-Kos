<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    use HasRoleGuard;

    public function index(Request $request)
    {
        $this->ensureRole($request, 'admin');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $bookings = Booking::query()
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->query('status'));
            })
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'data' => BookingResource::collection($bookings),
            'meta' => [
                'current_page' => $bookings->currentPage(),
                'per_page' => $bookings->perPage(),
                'last_page' => $bookings->lastPage(),
                'total' => $bookings->total(),
            ],
        ]);
    }

    public function confirm(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'pending') {
            abort(409, 'Hanya booking pending yang dapat dikonfirmasi.');
        }

        $booking->status = 'confirmed';
        $booking->save();

        return response()->json(['data' => new BookingResource($booking)]);
    }
}
