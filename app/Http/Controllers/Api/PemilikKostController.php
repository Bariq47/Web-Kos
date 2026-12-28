<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\KostResource;
use App\Models\Booking;
use App\Models\Kost;
use Illuminate\Http\Request;

class PemilikKostController extends Controller
{
    use HasRoleGuard;

    /** Kosts of other pemilik simply do not exist here (404, not 403). */
    private function ownKost(Request $request, int $id): Kost
    {
        return Kost::where('owner_id', $request->user()->id)->findOrFail($id);
    }

    private function storePhoto(Request $request, Kost $kost): void
    {
        $file = $request->file('photo');
        if ($file === null) {
            return;
        }

        $kost->original_photoname = $file->getClientOriginalName();
        $kost->encrypted_photoname = $file->hashName();
        $file->store('public/files/DocumentPhotoKost');
        $file->move('resources/images/photoKost', $kost->original_photoname);
    }

    public function index(Request $request)
    {
        $this->ensureRole($request, 'pemilik');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $kosts = Kost::with('rooms')
            ->where('owner_id', $request->user()->id)
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'data' => KostResource::collection($kosts),
            'meta' => [
                'current_page' => $kosts->currentPage(),
                'per_page' => $kosts->perPage(),
                'last_page' => $kosts->lastPage(),
                'total' => $kosts->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureRole($request, 'pemilik');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'description' => ['required', 'string'],
            'photo' => ['nullable', 'image'],
            // Any owner_id sent by the client is deliberately ignored.
        ]);

        $kost = new Kost;
        $kost->name = $validated['name'];
        $kost->address = $validated['address'];
        $kost->description = $validated['description'];
        $kost->owner_id = $request->user()->id;
        $this->storePhoto($request, $kost);
        $kost->save();

        return response()->json(['data' => new KostResource($kost->load('rooms'))], 201);
    }

    public function show(Request $request, int $id)
    {
        $this->ensureRole($request, 'pemilik');
        $kost = $this->ownKost($request, $id);
        $this->authorize('view', $kost);

        return response()->json(['data' => new KostResource($kost->load('rooms'))]);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureRole($request, 'pemilik');
        $kost = $this->ownKost($request, $id);
        $this->authorize('update', $kost);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string'],
            'description' => ['sometimes', 'string'],
            'photo' => ['nullable', 'image'],
        ]);

        $kost->fill($validated);
        $this->storePhoto($request, $kost);
        $kost->save();

        return response()->json(['data' => new KostResource($kost->load('rooms'))]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->ensureRole($request, 'pemilik');
        $kost = $this->ownKost($request, $id);
        $this->authorize('delete', $kost);
        $kost->delete();

        return response()->noContent();
    }

    /** Bookings against rooms of this pemilik's kosts (read-only). */
    public function bookings(Request $request)
    {
        $this->ensureRole($request, 'pemilik');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $bookings = Booking::whereHas('room.kost', function ($query) use ($request) {
            $query->where('owner_id', $request->user()->id);
        })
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
}
