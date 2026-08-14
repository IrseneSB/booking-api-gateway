<?php

namespace App\Models;

use Illuminate\Auth\GenericUser;

/**
 * Represents the caller, built from whatever booking-service's
 * GET /auth/me returns for the current token. Not backed by a database
 * row — the gateway has no users table of its own, booking-service owns
 * that. This only exists so `Auth::user()` and `@guard` have something
 * to check against.
 */
class GatewayUser extends GenericUser
{
    public function uuid(): ?string
    {
        return $this->attributes['uuid'] ?? null;
    }
}
