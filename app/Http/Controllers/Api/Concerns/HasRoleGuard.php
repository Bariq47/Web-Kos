<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\Request;

trait HasRoleGuard
{
    /**
     * API counterpart of the web RoleMiddleware: web redirects, the API
     * aborts with 403 (rendered as {code: "forbidden"} by the Handler).
     */
    protected function ensureRole(Request $request, string $role): void
    {
        abort_unless($request->user()?->role === $role, 403);
    }
}
