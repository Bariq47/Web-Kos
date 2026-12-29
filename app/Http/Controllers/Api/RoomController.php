<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $rooms = Room::query()
            ->when($request->filled('kost_id'), function ($query) use ($request) {
                $query->where('kost_id', $request->integer('kost_id'));
            })
            ->when($request->has('available'), function ($query) use ($request) {
                $query->where('availability', $request->boolean('available'));
            })
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'data' => RoomResource::collection($rooms),
            'meta' => [
                'current_page' => $rooms->currentPage(),
                'per_page' => $rooms->perPage(),
                'last_page' => $rooms->lastPage(),
                'total' => $rooms->total(),
            ],
        ]);
    }
}
