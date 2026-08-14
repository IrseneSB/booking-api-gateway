<?php

namespace App\Services;

use App\Datasource\NetworkHandler;

/**
 * Resource has no read methods here — ListResources/GetResource query
 * App\Models\Resource directly (see graphql/entities/resource.graphql).
 * This class exists only for the write: booking-service's own validation
 * (name/type/capacity, per the Week 3 assignment) lives on the other
 * side of this call, not here.
 */
class ResourceService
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
    public function create(array $data)
    {
        return $this->network->post('/resources', $data)['data'];
    }
}
