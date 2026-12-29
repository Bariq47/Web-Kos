<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Wishlist;

class WishlistController extends Controller
{
    /** Toggle the logged-in penyewa's wishlist entry for a room. */
    public function toggle(Room $room)
    {
        $wishlist = Wishlist::where('user_id', auth()->id())
            ->where('room_id', $room->id)
            ->first();

        if ($wishlist) {
            $wishlist->delete();
        } else {
            Wishlist::create([
                'user_id' => auth()->id(),
                'room_id' => $room->id,
            ]);
        }

        return redirect()->back();
    }
}
