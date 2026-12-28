<?php

namespace App\Policies;

use App\Models\Kost;
use App\Models\User;

class KostPolicy
{
    /**
     * Admins manage every kost; everyone else is bound by the regular
     * checks below. Returning null means "fall through to the method".
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPemilik();
    }

    public function view(User $user, Kost $kost): bool
    {
        return $user->isAdmin() || $kost->owner_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isPemilik();
    }

    public function update(User $user, Kost $kost): bool
    {
        return $user->isAdmin() || $kost->owner_id === $user->id;
    }

    public function delete(User $user, Kost $kost): bool
    {
        return $user->isAdmin() || $kost->owner_id === $user->id;
    }
}
