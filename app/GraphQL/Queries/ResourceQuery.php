<?php

namespace App\GraphQL\Queries;

use App\Exceptions\GraphQLException;
use App\Services\ResourceService;

/**
 * Resolvers are the only layer allowed to talk to a Service class.
 * They translate GraphQL args into a Service call, and the Service's
 * response (already JSON-decoded by NetworkHandler) into whatever
 * shape the GraphQL type in resource.graphql expects.
 */
final class ResourceQuery
{
    protected ResourceService $resourceService;

    public function __construct()
    {
        $this->resourceService = new ResourceService;
    }

    public function listResources($_, array $args): array
    {
        $query = array_filter([
            'type' => $args['type'] ?? null,
        ]);

        return $this->resourceService->list($query);
    }

    public function getResource($_, array $args): array
    {
        $resource = $this->resourceService->find($args['id']);

        if (! $resource) {
            throw new GraphQLException('Resource not found');
        }

        return $resource;
    }
}
