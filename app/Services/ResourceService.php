<?php

namespace App\Services;

use App\Datasource\NetworkHandler;

/**
 * Talks to booking-service's /resources REST endpoints.
 * This is the pattern every other *Service class in this gateway follows:
 * one method per downstream endpoint, no business logic — that lives in
 * booking-service. This class only knows how to shape the request/response.
 */
class ResourceService
{
    protected NetworkHandler $network;

    public function __construct()
    {
        $this->network = new NetworkHandler(env('BOOKING_SERVICE_URL'));
    }

    public function list(array $query = [])
    {
        return $this->network->get('/resources', $query);
    }

    public function find(string $id)
    {
        return $this->network->get("/resources/{$id}");
    }
}
