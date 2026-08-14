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

This mirrors exactly how the real gateways (`user-api-gateway`, `pos-api-gateway`, `admin-api-gateway`) do it: **the gateway never verifies a token itself.** It asks whichever service owns identity "who is this?" and trusts the answer. In production that's a shared auth-service; here, `booking-service` owns its own auth, so it plays that role.

- `app/Services/AuthService.php::authUser()` calls `booking-service`'s `GET /auth/me` — the same endpoint the client would hit directly, protected by the same JWT middleware guarding `/bookings/*`. If your `booking-service` fork doesn't have this route yet, add it; the middleware already computes `req.user`, so it's a couple of lines to return it.
- `app/Providers/AuthServiceProvider.php` registers a `custom` guard via `Auth::extend()` + `Illuminate\Auth\RequestGuard` (the exact pattern the real gateways use, right down to the class): its callback pulls the bearer token off the request, calls `authUser()` (cached 60s so a burst of requests from one client doesn't hammer `booking-service`), and returns an `App\Models\GatewayUser` built from the response — or `null` if there's no token, or `booking-service` rejects it.
- `config/auth.php` wires that as the `api` guard and makes it the default, so Lighthouse's `@guard` (which falls back to the default guard when `config/lighthouse.php`'s `guards` is `null`) uses it automatically.
- `graphql/entities/auth.graphql`'s `Me` query is `@guard`-protected and is the proof this works: call it without a token and get an `Unauthenticated` GraphQL error; call it with a valid token and get the identity `booking-service` returned back.
- `SignUp` is implemented and proxies to `booking-service POST /auth/signup`. `SignIn` is **not** — that's part of the assignment.

One simplification versus the real gateways: they keep a local read-only replica of the user table (an Eloquent model) so the guard doesn't need a network round trip on every request beyond the cache window. This skeleton skips that — `GatewayUser` is built directly from `authUser()`'s response, no local DB. That's a reasonable thing to point out is missing if you want to go further.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set `BOOKING_SERVICE_URL` in `.env` (see above), then:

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
