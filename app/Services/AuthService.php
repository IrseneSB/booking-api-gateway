<?php

namespace App\Services;

use App\Datasource\NetworkHandler;

/**
 * Talks to booking-service's /auth REST endpoints. Same pattern as
 * ResourceService — the gateway never issues or verifies these
 * credentials itself, it just relays signup/signin to the service
 * that owns the users table.
 */
class AuthService
{
    protected NetworkHandler $network;

    public function __construct()
    {
        $this->network = new NetworkHandler(env('BOOKING_SERVICE_URL'));
    }

    /**
     * booking-service wraps every success response as
     * { success, message, data } (see its src/common/HttpResponse.ts) —
     * unwrap here so callers only ever deal with the actual payload.
     */
    public function signUp(array $data)
    {
        return $this->network->post('/auth/signup', $data)['data'];
    }

    /**
     * Same shape as signUp() — proxies to booking-service's
     * POST /auth/signin and unwraps the response envelope.
     */
    public function signIn(array $data)
    {
        return $this->network->post('/auth/signin', $data)['data'];
    }

    /**
     * Used by AuthServiceProvider's guard to resolve who the current
     * request's bearer token belongs to. Only the `id` in the response
     * actually matters — the guard loads the real User locally via
     * Eloquent afterward, same split as Resource. Requires booking-service
     * to expose a GET /auth/me protected by the same JWT middleware
     * guarding /bookings/* — add one if your fork doesn't have it yet,
     * it's a couple of lines given the middleware already computes
     * req.user.
     */
    public function authUser()
    {
        return $this->network->get('/auth/me')['data'];
    }
}