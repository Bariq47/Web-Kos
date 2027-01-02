<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'rental_type' => ['required', 'in:daily,monthly'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if (! $room->availability) {
            throw ValidationException::withMessages([
                'room_id' => ['Kamar ini tidak tersedia.'],
            ]);
        }

        // Hitung total harga di server. Harian memakai tanggal selesai dari
        // client, bulanan memakai durasi bulan dan tanggal selesai diturunkan
        // server (start + durasi bulan - 1 hari), jadi client tidak bisa
        // mengirim sewa bulanan kurang dari satu bulan penuh.
        $durationMonths = isset($validated['duration_months']) ? (int) $validated['duration_months'] : null;

        if ($validated['rental_type'] === 'daily') {
            if (empty($validated['end_date'])) {
                throw ValidationException::withMessages([
                    'end_date' => ['Tanggal selesai wajib diisi untuk sewa harian.'],
                ]);
            }
            $endDate = $validated['end_date'];
        } else {
            if ($durationMonths === null) {
                throw ValidationException::withMessages([
                    'duration_months' => ['Durasi sewa bulanan wajib diisi (1-12 bulan).'],
                ]);
            }
            $endDate = $this->monthlyEndDate(Carbon::parse($validated['start_date']), $durationMonths)->toDateString();
        }

        $total_price = $this->calculateTotal($room, $validated['rental_type'], $validated['start_date'], $endDate, $durationMonths);

        $booking = Booking::create([
            'room_id' => $room->id,
            'user_id' => $request->user()->id,
            'booking_date' => now()->toDateString(),
            'start_date' => $validated['start_date'],
            'end_date' => $endDate,
            'rental_type' => $validated['rental_type'],
            'total_price' => $total_price,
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
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'rental_type' => ['sometimes', 'in:daily,monthly'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $rentalType = $validated['rental_type'] ?? $booking->rental_type;
        $room = Room::findOrFail($booking->room_id);
        $durationMonths = isset($validated['duration_months']) ? (int) $validated['duration_months'] : null;

        if ($rentalType === 'daily') {
            if (empty($validated['end_date'])) {
                throw ValidationException::withMessages([
                    'end_date' => ['Tanggal selesai wajib diisi untuk sewa harian.'],
                ]);
            }
            $endDate = $validated['end_date'];
        } else {
            if ($durationMonths === null) {
                throw ValidationException::withMessages([
                    'duration_months' => ['Durasi sewa bulanan wajib diisi (1-12 bulan).'],
                ]);
            }
            $endDate = $this->monthlyEndDate(Carbon::parse($validated['start_date']), $durationMonths)->toDateString();
        }

        $totalPrice = $this->calculateTotal(
            $room,
            $rentalType,
            $validated['start_date'],
            $endDate,
            $durationMonths
        );

        $booking->update([
            'start_date' => $validated['start_date'],
            'end_date' => $endDate,
            'rental_type' => $rentalType,
            'total_price' => $totalPrice,
        ]);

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

    private function calculateTotal(Room $room, string $rentalType, string $startDate, string $endDate, ?int $durationMonths = null): float
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        if ($rentalType === 'daily') {
            if ($room->price_per_day === null || (float) $room->price_per_day <= 0) {
                throw ValidationException::withMessages([
                    'rental_type' => ['Harga kamar ini belum diatur pemilik.'],
                ]);
            }

            return round($start->diffInDays($end) * (float) $room->price_per_day, 2);
        }

        if ((float) $room->price <= 0) {
            throw ValidationException::withMessages([
                'rental_type' => ['Harga bulanan kamar ini belum diatur pemilik.'],
            ]);
        }

        $months = $durationMonths ?? $this->billableMonths($start, $end);
        $expectedEnd = $this->monthlyEndDate($start, $months);

        if (! $end->equalTo($expectedEnd)) {
            throw ValidationException::withMessages([
                'end_date' => ['Tanggal selesai sewa bulanan harus tepat '.$months.' bulan sejak tanggal mulai.'],
            ]);
        }

        return round($months * (float) $room->price, 2);
    }

    private function monthlyEndDate(Carbon $start, int $durationMonths): Carbon
    {
        return $start->copy()->addMonthsNoOverflow(max(1, $durationMonths))->subDay();
    }

    private function billableMonths(Carbon $start, Carbon $end): int
    {
        if ($end->lte($start)) {
            return 1;
        }

        $fullMonths = (int) $start->diffInMonths($end);
        $anchor = $start->copy()->addMonthsNoOverflow($fullMonths);

        return max(1, $fullMonths + ($anchor->diffInDays($end) > 0 ? 1 : 0));
    }
}
