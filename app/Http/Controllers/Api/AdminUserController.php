<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HasRoleGuard;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    use HasRoleGuard;

    public function index(Request $request)
    {
        $this->ensureRole($request, 'admin');
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $users = User::query()
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->query('role'));
            })
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'data' => UserResource::collection($users),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureRole($request, 'admin');

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'pemilik', 'penyewa'])],
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return response()->json(['data' => new UserResource($user)], 201);
    }

    public function show(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');

        return response()->json(['data' => new UserResource(User::findOrFail($id))]);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');
        $user = User::findOrFail($id);

        // The system must never be left without an admin.
        if ($user->isAdmin()
            && $request->input('role') !== 'admin'
            && User::where('role', 'admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => ['Admin terakhir tidak dapat diubah rolenya.'],
            ]);
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'pemilik', 'penyewa'])],
        ]);

        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        return response()->json(['data' => new UserResource($user)]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->ensureRole($request, 'admin');
        $user = User::findOrFail($id);

        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'user' => ['Anda tidak dapat menghapus akun sendiri.'],
            ]);
        }

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'user' => ['Admin terakhir tidak dapat dihapus.'],
            ]);
        }

        $user->delete();

        return response()->noContent();
    }
}
