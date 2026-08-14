<?php

namespace App\GraphQL\Mutations;

use App\Models\Resource;
use App\Services\ResourceService;

/**
 * The write-path counterpart to ResourceQuery's directive-only reads.
 * Same four-layer chain as AuthMutator@signUp: resolver -> Service ->
 * NetworkHandler -> booking-service REST, because creating a Resource is
 * a state change booking-service must own, not something a directive
 * can express against the read model.
 */
final class ResourceMutator
{
    protected ResourceService $resourceService;

    public function __construct()
    {
        $this->resourceService = new ResourceService;
    }

    /**
     * Writes via REST, then reads the canonical row back through the
     * local read model instead of hand-shaping the REST response into
     * a Resource — same pattern as the real gateways' addDeliveryAddress:
     * take the created id off the response, re-fetch it locally, return
     * that. Keeps "what a Resource looks like" defined in exactly one
     * place (the Eloquent model), not duplicated in every write path.
     */
    public function create($_, array $args): Resource
    {
        $data = $this->resourceService->create([
            'name' => $args['name'],
            'type' => $args['type'],
            'capacity' => $args['capacity'],
        ]);

        $resource = Resource::find($data['id'] ?? null);

        return $resource;
    }
}
