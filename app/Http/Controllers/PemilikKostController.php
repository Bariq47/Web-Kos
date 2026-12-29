<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Kost;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use PDF;
use RealRashid\SweetAlert\Facades\Alert;

class PemilikKostController extends Controller
{
    /**
     * Every query is scoped to the logged-in pemilik: other owners'
     * kosts simply do not exist from this controller's point of view
     * (findOrFail -> 404), and KostPolicy is checked as a second layer.
     */
    private function ownKost(string $id): Kost
    {
        $kost = Kost::where('owner_id', auth()->id())->findOrFail($id);
        $this->authorize('view', $kost);

        return $kost;
    }

    private function validateKost(Request $request, bool $imageRequired)
    {
        return Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'description' => 'required|string',
            'image' => ($imageRequired ? 'required' : 'nullable|image'),
            'room_name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'availability' => 'required|boolean',
        ], [
            'required' => ':Attribute harus diisi.',
            'email' => 'Isi :attribute dengan format yang benar',
        ]);
    }

    private function storePhoto(Request $request): array
    {
        $file = $request->file('image');
        $names = ['original_photoname' => null, 'encrypted_photoname' => null];

        if ($file != null) {
            $names['original_photoname'] = $file->getClientOriginalName();
            $names['encrypted_photoname'] = $file->hashName();
            $file->store('public/files/DocumentPhotoKost');
            $file->move('resources/images/photoKost', $names['original_photoname']);
        }

        return $names;
    }

    public function index()
    {
        $this->authorize('viewAny', Kost::class);
        $kosts = Kost::where('owner_id', auth()->id())->with('rooms')->get();

        return view('pemilik.index', compact('kosts'));
    }

    public function create()
    {
        $this->authorize('create', Kost::class);

        return view('pemilik.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Kost::class);

        $validator = $this->validateKost($request, true);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $kost = new Kost;
        $kost->name = $request->name;
        $kost->address = $request->address;
        $kost->description = $request->description;
        // Ownership always comes from the authenticated user, never input.
        $kost->owner_id = auth()->id();
        foreach ($this->storePhoto($request) as $key => $value) {
            $kost->{$key} = $value;
        }
        $kost->save();

        $room = new Room;
        $room->room_name = $request->room_name;
        $room->price = $request->price;
        $room->availability = $request->availability;
        $room->description = $request->description;
        $room->kost_id = $kost->id;
        $room->save();

        Alert::success('Berhasil Menambahkan', 'Data Kos Berhasil Ditambahkan.');

        return redirect()->route('dashboard-pemilik.index');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $kost = Kost::where('owner_id', auth()->id())->with('rooms')->findOrFail($id);
        $this->authorize('view', $kost);

        return view('pemilik.edit', compact('kost'));
    }

    public function update(Request $request, $id)
    {
        $kost = $this->ownKost($id);
        $this->authorize('update', $kost);

        $validator = $this->validateKost($request, false);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        foreach ($this->storePhoto($request) as $key => $value) {
            if ($value !== null) {
                $kost->{$key} = $value;
            }
        }
        $kost->name = $request->name;
        $kost->address = $request->address;
        $kost->description = $request->description;
        $kost->save();

        $room = Room::where('kost_id', $kost->id)->first();
        if (! $room) {
            $room = new Room;
            $room->kost_id = $kost->id;
        }
        $room->room_name = $request->room_name;
        $room->price = $request->price;
        $room->availability = $request->availability;
        $room->description = $request->room_description ?? $request->description;
        $room->save();

        Alert::success('Edit Berhasil', 'Data Kos Berhasil di Edit.');

        return redirect()->route('dashboard-pemilik.index');
    }

    public function destroy(string $id)
    {
        $kost = $this->ownKost($id);
        $this->authorize('delete', $kost);
        $kost->delete();

        Alert::success('Hapus Berhasil', 'Data Sudah Terhapus.');

        return redirect()->route('dashboard-pemilik.index');
    }

    public function downloadPDF($id)
    {
        $kost = $this->ownKost($id);
        $pdf = PDF::loadView('admin.pdf', compact('kost'));

        return $pdf->download('kost-ku_details.pdf');
    }

    /** Bookings made against rooms of this pemilik's kosts (read-only). */
    public function daftarBooking()
    {
        $this->authorize('viewAny', Kost::class);

        $bookings = Booking::with(['room.kost', 'user'])
            ->whereHas('room.kost', fn ($query) => $query->where('owner_id', auth()->id()))
            ->latest()
            ->get();

        return view('pemilik.daftarBooking', compact('bookings'));
    }
}
