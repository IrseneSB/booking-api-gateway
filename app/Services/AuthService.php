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

    // signIn() is intentionally left out — that's part of the assignment.
    // It's the same shape as signUp(): post to booking-service's
    // POST /auth/signin and return the response.
}
