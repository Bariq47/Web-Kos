<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;
use RealRashid\SweetAlert\Facades\Alert;

class BookingController extends Controller
{
    /** Only the penyewa's own bookings are ever visible/modifiable here. */
    private function ownBooking(string $id): Booking
    {
        return Booking::where('user_id', auth()->id())->findOrFail($id);
    }

    public function index()
    {
        $bookings = Booking::with(['room.kost'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('penyewa.booking.index', compact('bookings'));
    }

    public function create(Request $request)
    {
        $rooms = Room::with('kost')->where('availability', true)->get();
        $selectedRoomId = $request->query('room_id');

        return view('penyewa.booking.create', compact('rooms', 'selectedRoomId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if (! $room->availability) {
            return redirect()->back()
                ->withErrors(['room_id' => 'Kamar ini tidak tersedia.'])
                ->withInput();
        }

        $booking = new Booking;
        $booking->room_id = $room->id;
        $booking->user_id = auth()->id();
        $booking->booking_date = now()->toDateString();
        $booking->start_date = $validated['start_date'];
        $booking->end_date = $validated['end_date'];
        $booking->status = 'pending';
        $booking->save();

        Alert::success('Booking Dibuat', 'Booking Anda menunggu konfirmasi.');

        return redirect()->route('booking.index');
    }

    public function show(string $id)
    {
        $booking = $this->ownBooking($id)->load(['room.kost']);

        return view('penyewa.booking.show', compact('booking'));
    }

    public function edit(string $id)
    {
        $booking = $this->ownBooking($id);

        if ($booking->status !== 'pending') {
            return redirect()->route('booking.index')
                ->withErrors(['status' => 'Hanya booking pending yang dapat diubah.']);
        }

        return view('penyewa.booking.edit', compact('booking'));
    }

    public function update(Request $request, string $id)
    {
        $booking = $this->ownBooking($id);

        if ($booking->status !== 'pending') {
            return redirect()->route('booking.index')
                ->withErrors(['status' => 'Hanya booking pending yang dapat diubah.']);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $booking->update($validated);

        Alert::success('Booking Diperbarui', 'Tanggal booking berhasil diubah.');

        return redirect()->route('booking.index');
    }

    /** Cancelling keeps the row (history) and flips the status. */
    public function destroy(string $id)
    {
        $booking = $this->ownBooking($id);
        $booking->status = 'cancelled';
        $booking->save();

        Alert::success('Booking Dibatalkan', 'Booking berhasil dibatalkan.');

        return redirect()->route('booking.index');
    }
}
