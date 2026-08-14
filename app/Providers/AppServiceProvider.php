<?php

namespace App\Providers;

use App\Models\GatewayUser;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use UnexpectedValueException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::viaRequest('jwt-gateway', function (Request $request) {
            $token = $request->bearerToken();

            if (! $token) {
                return null;
            }

            try {
                $claims = (array) JWT::decode($token, new Key(env('JWT_SECRET'), 'HS256'));
            } catch (ExpiredException|SignatureInvalidException|UnexpectedValueException) {
                // Invalid/expired token -> unauthenticated, not a 500.
                // booking-service will independently reject the same
                // token on the REST side if a resolver forwards it anyway.
                return null;
            }

            return new GatewayUser($claims);
        });
    }
}
