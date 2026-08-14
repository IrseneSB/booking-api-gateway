<?php

namespace App\GraphQL\Queries;

use Illuminate\Support\Facades\Auth;

/**
 * `Me` is guarded (@guard in auth.graphql) — Lighthouse's
 * AttemptAuthentication middleware runs the "api" guard from
 * config/auth.php (see AuthServiceProvider) before this resolver is
 * ever called. If the JWT is missing/invalid/expired, the request
 * never reaches this method; GraphQL returns an "Unauthenticated"
 * error instead.
 */
final class AuthQuery
{
    public function me($_, array $args): array
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        return [
            'id' => $user->id,
            'uuid' => $user->uuid ?? null,
            'email' => $user->email,
        ];
    }
}
