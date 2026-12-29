<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\WishlistResource;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use HasRoleGuard;

    public function index(Request $request)
    {
        $this->ensureRole($request, 'penyewa');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $wishlists = Wishlist::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'data' => WishlistResource::collection($wishlists),
            'meta' => [
                'current_page' => $wishlists->currentPage(),
                'per_page' => $wishlists->perPage(),
                'last_page' => $wishlists->lastPage(),
                'total' => $wishlists->total(),
            ],
        ]);
    }

    public function toggle(Request $request)
    {
        $this->ensureRole($request, 'penyewa');

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
        ]);

        $wishlist = Wishlist::where('user_id', $request->user()->id)
            ->where('room_id', $validated['room_id'])
            ->first();

        if ($wishlist) {
            $wishlist->delete();
            $wishlisted = false;
        } else {
            Wishlist::create([
                'user_id' => $request->user()->id,
                'room_id' => $validated['room_id'],
            ]);
            $wishlisted = true;
        }

        return response()->json(['data' => [
            'room_id' => (int) $validated['room_id'],
            'wishlisted' => $wishlisted,
        ]]);
    }
}
