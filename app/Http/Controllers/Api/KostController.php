<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KostResource;
use App\Models\Kost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KostController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $kosts = Kost::with('rooms')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->query('search').'%';
                $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($query) use ($search, $operator) {
                    $query->where('name', $operator, $search)
                        ->orWhere('address', $operator, $search);
                });
            })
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

    public function show(int $id)
    {
        $kost = Kost::with('rooms')->findOrFail($id);

        return response()->json(['data' => new KostResource($kost)]);
    }
}
