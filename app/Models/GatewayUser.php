<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

/**
 * Represents the caller, built from whatever booking-service's
 * GET /auth/me returns for the current token.
 *
 * In the real gateways, the equivalent (App\Models\Auth\User) is a full
 * Eloquent model on a local read-only DB connection — the same pattern
 * App\Models\Resource uses here. That works there because every
 * gateway/service shares one fixed `auth_service.users` schema. It
 * doesn't apply here: each booking-service fork's users table has
 * whatever shape that student chose in Week 4, so there's no fixed
 * schema to model against. This is the plain-array equivalent — same
 * `Authenticatable` contract, no backing table.
 */
class GatewayUser implements AuthenticatableContract
{
    use Authenticatable;

    public function __construct(protected array $attributes)
    {
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->attributes['id'] ?? null;
    }

    // No password/remember-token here — there's no session, every request
    // re-authenticates via the guard in AuthServiceProvider. Overridden so
    // the trait's defaults (which expect Eloquent-style properties) don't
    // touch attributes that don't exist on a plain array-backed object.
    public function getAuthPassword(): ?string
    {
        return null;
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        //
    }

    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function uuid(): ?string
    {
        return $this->attributes['uuid'] ?? null;
    }
}
