<?php

namespace App\GraphQL\Queries;

use Illuminate\Support\Facades\Auth;

/**
 * `Me` is guarded (@guard in auth.graphql) — Lighthouse's
 * AttemptAuthentication middleware runs the "api" guard from
 * config/auth.php (see AppServiceProvider) before this resolver is
 * ever called. If the JWT is missing/invalid/expired, the request
 * never reaches this method; GraphQL returns an "Unauthenticated"
 * error instead.
 */
final class AuthQuery
{
    public function me($_, array $args): array
    {
        $user = Auth::user();

        return [
            'id' => $user->getAuthIdentifier(),
            'uuid' => $user->uuid(),
            'email' => $user->getAttribute('email'),
        ];
    }
}
