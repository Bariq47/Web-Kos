<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\KostResource;
use App\Models\Kost;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminKostController extends Controller
{
    use HasRoleGuard;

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

    private function ownerRule(): array
    {
        return ['nullable', Rule::exists('users', 'id')->where('role', 'pemilik')];
    }

    public function index(Request $request)
    {
        $this->ensureRole($request, 'admin');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $kosts = Kost::with('rooms')
            ->when($request->filled('owner_id'), function ($query) use ($request) {
                $query->where('owner_id', $request->integer('owner_id'));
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

    public function store(Request $request)
    {
        $this->ensureRole($request, 'admin');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'description' => ['required', 'string'],
            'owner_id' => $this->ownerRule(),
            'photo' => ['nullable', 'image'],
        ]);

        $kost = new Kost;
        $kost->name = $validated['name'];
        $kost->address = $validated['address'];
        $kost->description = $validated['description'];
        $kost->owner_id = $validated['owner_id'] ?? null;
        $this->storePhoto($request, $kost);
        $kost->save();

        return response()->json(['data' => new KostResource($kost->load('rooms'))], 201);
    }

    public function show(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');

        return response()->json(['data' => new KostResource(Kost::with('rooms')->findOrFail($id))]);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');
        $kost = Kost::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string'],
            'description' => ['sometimes', 'string'],
            'owner_id' => $this->ownerRule(),
            'photo' => ['nullable', 'image'],
        ]);

        $kost->fill($validated);
        $this->storePhoto($request, $kost);
        $kost->save();

        return response()->json(['data' => new KostResource($kost->load('rooms'))]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');
        Kost::findOrFail($id)->delete();

        return response()->noContent();
    }
}
