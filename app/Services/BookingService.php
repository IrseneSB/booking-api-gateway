<?php

namespace App\Services;

use App\Datasource\NetworkHandler;

class BookingService
{
    protected NetworkHandler $network;

    public function __construct()
    {
        $this->network = new NetworkHandler(env('BOOKING_SERVICE_URL'));
    }

    public function create(array $data)
    {
        return $this->network->post('/bookings', $data)['data'];
    }

    public function update(int $id, array $data)
    {
        return $this->network->put("/bookings/{$id}", $data)['data'];
    }

    public function cancel(int $id)
    {
        return $this->network->patch("/bookings/{$id}/cancel")['data'];
    }
}