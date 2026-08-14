# Booking API Gateway (skeleton)

A Laravel + [Lighthouse](https://lighthouse-php.com) GraphQL gateway that sits in front of `booking-service` (the Bun.js REST API from the earlier assignments). Its only job is to translate GraphQL queries/mutations into REST calls and shape the response — it holds no booking business logic of its own.

## Structure

```
app/
  GraphQL/
    Queries/       # one class per domain, resolver methods only
    Mutations/      # same, for writes
  Services/         # one class per downstream domain, wraps NetworkHandler
  Datasource/
    NetworkHandler.php   # generic REST client (auth header, GET/POST/PUT/PATCH/DELETE)
  Exceptions/
    GraphQLException.php # thrown by Services/NetworkHandler on a failed downstream call
graphql/
  schema.graphql          # root file, #imports everything in entities/
  entities/
    resource.graphql      # working example: Resource type + ListResources/GetResource
```

**The contract between layers is fixed:** a GraphQL resolver never calls `Http::` directly — it calls a `Service`, which calls `NetworkHandler`, which calls `booking-service`. This is the same layering used in the real gateways (`user-api-gateway`, `pos-api-gateway`, `admin-api-gateway`).

## What's already wired up (read this first)

`ListResources` / `GetResource` in `graphql/entities/resource.graphql` are a complete, working example of the full chain:

1. `graphql/entities/resource.graphql` — declares the `Resource` type and the two query fields, pointing each at a resolver with `@field(resolver: "ResourceQuery@method")`.
2. `app/GraphQL/Queries/ResourceQuery.php` — the resolver. Takes GraphQL args, calls the Service, returns data shaped to match the GraphQL type.
3. `app/Services/ResourceService.php` — one method per downstream endpoint (`GET /resources`, `GET /resources/:id`). No business logic — just request shaping.
4. `app/Datasource/NetworkHandler.php` — the shared REST client. Forwards the caller's bearer token, throws `GraphQLException` on a failed response.

Read these four files in order before starting the assignment — that's the pattern you're extending.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set `BOOKING_SERVICE_URL` in `.env` to wherever your `booking-service` instance is running (e.g. `http://localhost:3000`), then:

```bash
php artisan serve
```

GraphQL endpoint: `http://localhost:8000/graphql`. GraphiQL/IDE is enabled in local (`config/graphiql.php`) — visit `http://localhost:8000/graphiql` to explore and run queries interactively.

Try the working example:

```graphql
query {
  ListResources(type: "room") {
    id
    name
    type
    capacity
  }
}
```

## Assignment

See [ASSIGNMENT.md](ASSIGNMENT.md).
