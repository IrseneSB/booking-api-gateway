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
        $data = $this->authService->signUp([
            'email' => $args['email'],
            'password' => $args['password'],
        ]);

        if (! isset($data['token'])) {
            throw new GraphQLException('booking-service did not return a token');
        }

        return [
            'token' => $data['token'],
            'user' => $data['user'] ?? null,
        ];
    }

    public function signIn($_, array $args): array
    {
        $data = $this->authService->signIn([
            'email' => $args['email'],
            'password' => $args['password'],
        ]);

        if (! isset($data['token'])) {
            throw new GraphQLException('booking-service did not return a token');
        }

        return [
            'token' => $data['token'],
            'user' => $data['user'] ?? null,
        ];
    }
}