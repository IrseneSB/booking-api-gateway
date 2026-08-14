<?php

namespace App\Providers;

use App\Exceptions\GraphQLException;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\RequestGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

/**
 * Same pattern the real gateways use (user-api-gateway, pos-api-gateway,
 * admin-api-gateway): the gateway never verifies a token itself. It asks
 * whichever service owns identity "who is this?" and trusts the answer.
 * There, that's a shared auth-service. Here, booking-service owns its own
 * auth, so it plays that role — AuthService::authUser() calls its
 * GET /auth/me, which is protected by the same JWT middleware guarding
 * /bookings/*.
 *
 * Also mirrors the real gateways in how little that REST call does: it
 * only resolves *which* user the token belongs to. The actual User object
 * returned to Auth::user() is then loaded locally via Eloquent — same
 * split as App\Models\Resource, just for one row instead of a list.
 */
class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::extend('custom', function ($app, $name, array $config) {
            return new RequestGuard(function ($request) {
                $token = $request->bearerToken();

                if (! $token) {
                    return null;
                }

                try {
                    $response = Cache::remember(
                        "gateway_auth_user_{$token}",
                        now()->addSeconds(60),
                        fn () => (new AuthService)->authUser()
                    );
                } catch (GraphQLException) {
                    // booking-service rejected the token (401) -> unauthenticated,
                    // not a 500. Don't cache the failure, a retry with a fresh
                    // token from the same client shouldn't be blocked by it.
                    return null;
                }

                if (empty($response['id'])) {
                    return null;
                }

                return User::find($response['id']);
            }, $app['request']);
        });
    }
}
