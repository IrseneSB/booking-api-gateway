<?php

namespace App\GraphQL\Mutations;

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

    public function create($_, array $args): array
    {
        return $this->resourceService->create([
            'name' => $args['name'],
            'type' => $args['type'],
            'capacity' => $args['capacity'],
        ]);
    }
}
