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
  schema.graphql          # root file, #imports types/ then entities/
  types/
    resource.graphql      # the Resource type
    auth.graphql           # the AuthUser / AuthPayload types
  entities/
    resource.graphql      # working example: ListResources/GetResource fields + resolvers
    auth.graphql           # working example: SignUp mutation + guarded Me query
```

`types/` holds plain type definitions; `entities/` holds the `extend type Query`/`extend type Mutation` fields that resolve them. Keeping them separate is the convention the real gateways use — it means you can see everything queryable/mutable in `entities/` without wading through type shapes.

**The contract between layers is fixed:** a GraphQL resolver never calls `Http::` directly — it calls a `Service`, which calls `NetworkHandler`, which calls `booking-service`. This is the same layering used in the real gateways (`user-api-gateway`, `pos-api-gateway`, `admin-api-gateway`).

## What's already wired up (read this first)

`ListResources` / `GetResource` in `graphql/entities/resource.graphql` are a complete, working example of the full chain:

1. `graphql/entities/resource.graphql` — declares the `Resource` type and the two query fields, pointing each at a resolver with `@field(resolver: "ResourceQuery@method")`.
2. `app/GraphQL/Queries/ResourceQuery.php` — the resolver. Takes GraphQL args, calls the Service, returns data shaped to match the GraphQL type.
3. `app/Services/ResourceService.php` — one method per downstream endpoint (`GET /resources`, `GET /resources/:id`). No business logic — just request shaping.
4. `app/Datasource/NetworkHandler.php` — the shared REST client. Forwards the caller's bearer token, throws `GraphQLException` on a failed response.

Read these four files in order before starting the assignment — that's the pattern you're extending.

## Auth — how `@guard` actually works here

Your `booking-service` fork issues its own JWTs (Week 4). This gateway doesn't have a users table and doesn't issue tokens — it **verifies the same JWT** `booking-service` signs, using a shared `JWT_SECRET`, so Lighthouse's `@guard` directive can genuinely reject unauthenticated requests instead of being a no-op.

- `app/Providers/AppServiceProvider.php` registers a stateless guard via `Auth::viaRequest('jwt-gateway', ...)`: it reads the bearer token off the request, decodes it with `firebase/php-jwt` against `JWT_SECRET`, and returns an `App\Models\GatewayUser` (or `null` if missing/invalid/expired).
- `config/auth.php` wires that up as the `api` guard and makes it the default, so Lighthouse's `@guard` (which falls back to the default guard when `config/lighthouse.php`'s `guards` is `null`) uses it automatically.
- `graphql/entities/auth.graphql`'s `Me` query is `@guard`-protected and is the proof this works: call it without a token and get an `Unauthenticated` GraphQL error; call it with a valid `booking-service` JWT and get the decoded identity back.
- `SignUp` is implemented and proxies to `booking-service POST /auth/signup`. `SignIn` is **not** — that's part of the assignment.

Set `JWT_SECRET` in `.env` to the exact value your `booking-service` fork uses to sign tokens, or `@guard`/`Me` will reject every token as invalid.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set `BOOKING_SERVICE_URL` and `JWT_SECRET` in `.env` (see above), then:

```bash
php artisan serve
```

GraphQL endpoint: `http://localhost:8000/graphql`. GraphiQL/IDE is enabled in local (`config/graphiql.php`) — visit `http://localhost:8000/graphiql` to explore and run queries interactively.

Try the working examples:

```graphql
query {
  ListResources(type: "room") {
    id
    name
    type
    capacity
  }
}

mutation {
  SignUp(email: "test@example.com", password: "secret123") {
    token
    user { id email }
  }
}
```

Then, once you've either used that `SignUp` token or signed in via `booking-service`'s REST `/auth/signin` directly (curl), set it as the `Authorization: Bearer <token>` header in GraphiQL and try:

```graphql
query {
  Me { id uuid email }
}
```

## Assignment

See [ASSIGNMENT.md](ASSIGNMENT.md).
