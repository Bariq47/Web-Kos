<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    use HasRoleGuard;

    /** Only the authenticated penyewa's own bookings are visible. */
    private function ownBooking(Request $request, int $id): Booking
    {
        return Booking::where('user_id', $request->user()->id)->findOrFail($id);
    }

    public function index(Request $request)
    {
        $this->ensureRole($request, 'penyewa');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $bookings = Booking::where('user_id', $request->user()->id)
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

    public function store(Request $request)
    {
        $this->ensureRole($request, 'penyewa');

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if (! $room->availability) {
            throw ValidationException::withMessages([
                'room_id' => ['Kamar ini tidak tersedia.'],
            ]);
        }

        $booking = Booking::create([
            'room_id' => $room->id,
            'user_id' => $request->user()->id,
            'booking_date' => now()->toDateString(),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => 'pending',
        ]);

        return response()->json(['data' => new BookingResource($booking)], 201);
    }

    public function show(Request $request, int $id)
    {
        $this->ensureRole($request, 'penyewa');

        return response()->json(['data' => new BookingResource($this->ownBooking($request, $id))]);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureRole($request, 'penyewa');
        $booking = $this->ownBooking($request, $id);

        if ($booking->status !== 'pending') {
            abort(409, 'Hanya booking pending yang dapat diubah.');
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $booking->update($validated);

        return response()->json(['data' => new BookingResource($booking)]);
    }

    /** Cancelling keeps the row (history) and flips the status. */
    public function destroy(Request $request, int $id)
    {
        $this->ensureRole($request, 'penyewa');
        $booking = $this->ownBooking($request, $id);

        if ($booking->status === 'cancelled') {
            abort(409, 'Booking ini sudah dibatalkan.');
        }

        $booking->status = 'cancelled';
        $booking->save();

        return response()->json(['data' => new BookingResource($booking)]);
    }
}
