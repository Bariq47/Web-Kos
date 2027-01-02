<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Models\Kost;
use App\Models\Room;
use Illuminate\Http\Request;

class PemilikRoomController extends Controller
{
    use HasRoleGuard;

    /** Rooms live under a kost; only rooms of the pemilik's own kosts exist here. */
    private function ownRoom(Request $request, int $id): Room
    {
        return Room::whereHas('kost', function ($query) use ($request) {
            $query->where('owner_id', $request->user()->id);
        })->findOrFail($id);
    }

    public function store(Request $request, int $kostId)
    {
        $this->ensureRole($request, 'pemilik');

        $kost = Kost::where('owner_id', $request->user()->id)->findOrFail($kostId);
        $this->authorize('update', $kost);

        $validated = $request->validate([
            'room_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric'],
            'availability' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],
            'price_per_day' => ['required', 'numeric'],
        ]);

        $room = Room::create([
            'kost_id' => $kost->id,
            'room_name' => $validated['room_name'],
            'price' => $validated['price'],
            'availability' => $validated['availability'],
            'description' => $validated['description'] ?? null,
            'price_per_day' => $validated['price_per_day'],
        ]);

        return response()->json(['data' => new RoomResource($room)], 201);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureRole($request, 'pemilik');
        $room = $this->ownRoom($request, $id);
        $this->authorize('update', $room->kost);

        $validated = $request->validate([
            'room_name' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric'],
            'availability' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price_per_day' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
        ]);

        $room->update($validated);

        return response()->json(['data' => new RoomResource($room)]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->ensureRole($request, 'pemilik');
        $room = $this->ownRoom($request, $id);
        $this->authorize('delete', $room->kost);
        $room->delete();

        return response()->noContent();
    }
}
