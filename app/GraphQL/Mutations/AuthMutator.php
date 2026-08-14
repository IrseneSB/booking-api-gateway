<?php

namespace App\GraphQL\Mutations;

use App\Exceptions\GraphQLException;
use App\Services\AuthService;

final class AuthMutator
{
    protected AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService;
    }

    public function signUp($_, array $args): array
    {
        $response = $this->authService->signUp([
            'email' => $args['email'],
            'password' => $args['password'],
        ]);

        return $this->toAuthPayload($response);
    }

    /**
     * booking-service's exact response shape is whatever each student's
     * Week 4 implementation returns — this normalizes the common cases
     * (a bare {token, user} object, or one wrapped in {data: {...}}) into
     * the AuthPayload type in auth.graphql. Adjust to match your own
     * booking-service response if it differs.
     */
    private function toAuthPayload($response): array
    {
        $data = $response['data'] ?? $response;

        $token = $data['token'] ?? null;

        if (! $token) {
            throw new GraphQLException('booking-service did not return a token');
        }

        return [
            'token' => $token,
            'user' => $data['user'] ?? null,
        ];
    }
}
