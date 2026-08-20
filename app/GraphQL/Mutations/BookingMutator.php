<?php

namespace App\GraphQL\Mutations;

use App\Exceptions\GraphQLException;
use App\Models\Booking;
use App\Services\BookingService;

final class BookingMutator
{
    protected BookingService $bookingService;

    public function __construct()
    {
        $this->bookingService = new BookingService;
    }

    public function create($_, array $args): Booking
    {
        try {
            $data = $this->bookingService->create([
                'resource_id' => $args['resource_id'],
                'start_time' => $args['start_time'],
                'end_time' => $args['end_time'],
            ]);
        } catch (GraphQLException $e) {
            throw new GraphQLException($e->getMessage());
        }

        return Booking::find($data['id'] ?? null);
    }

    public function update($_, array $args): Booking
    {
        $id = $args['id'];

        try {
            $data = $this->bookingService->update($id, [
                'start_time' => $args['start_time'] ?? null,
                'end_time' => $args['end_time'] ?? null,
            ]);
        } catch (GraphQLException $e) {
            throw new GraphQLException($e->getMessage());
        }

        return Booking::find($data['id'] ?? $id);
    }

    public function cancel($_, array $args): Booking
    {
        $id = $args['id'];

        try {
            $data = $this->bookingService->cancel($id);
        } catch (GraphQLException $e) {
            throw new GraphQLException($e->getMessage());
        }

        return Booking::find($data['id'] ?? $id);
    }
}