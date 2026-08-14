# Booking API Gateway (skeleton)

A Laravel + [Lighthouse](https://lighthouse-php.com) GraphQL gateway that sits in front of `booking-service` (the Bun.js REST API from the earlier assignments). It holds no booking business logic of its own — it either reads `booking-service`'s database directly or forwards a REST call to it.

## Structure

```
app/
  GraphQL/
    Queries/       # resolver classes — only for queries @all/@find/@paginate can't express
    Mutations/      # one class per domain, resolver methods for writes
  Models/           # read-only Eloquent models, one per downstream table
  Services/         # one class per domain that needs a REST write, wraps NetworkHandler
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

## Reads vs writes — the rule that matters most here

This is the one thing that trips people up coming from a "gateway just proxies REST" mental model, so it gets its own section before anything else:

**Queries (reads) go straight to `booking-service`'s database. Mutations (writes) go through its REST API.** The only exception is `Me`, which calls `booking-service`'s `GET /auth/me` — identity can't be read from a local DB table because each `booking-service` fork's users table has whatever shape that student chose in Week 4, there's nothing standardized to model. Every other read has a fixed, known shape (`resources`, `bookings` — the entities from the Week 3 team assignment), so those are read directly.

This is the same split the real gateways use (see `INTERN_ASSIGNMENT_2_ARCHITECTURE.md` from Week 1): "reads are served by the gateway itself... writes are sent through the broker to the owning microservice." There's no broker here, but the principle is identical — a read is just a query against data that already exists; involving the network and the owning service's business logic is only necessary when something is actually changing.

`ListResources` / `GetResource` in `graphql/entities/resource.graphql` are the working example of the **read** path — and for a plain read like this, there's no resolver class at all:

```graphql
extend type Query {
    ListResources(type: String @eq): [Resource!]! @all
    GetResource(id: ID! @eq): Resource @find
}
```

1. `graphql/entities/resource.graphql` — declares the two query fields directly against the `Resource` type, using Lighthouse's built-in `@all`/`@find`/`@eq` directives instead of a resolver. `@all` runs `Resource::all()` (filtered by `@eq` on `type` when given); `@find` runs `Resource::where('id', ...)->first()`. Lighthouse infers the model from the field's return type (`Resource` → `App\Models\Resource`, its default namespace).
2. `app/Models/Resource.php` — an Eloquent model on the `booking` DB connection (`config/database.php`), pointed at `booking-service`'s Postgres. Uses `ReadOnlyTrait` (`michaelachrisco/readonly`) so `save()`/`delete()`/etc. throw — this model exists to read, and only to read.

A resolver class is for when you need to do something beyond "look this up" — reshape a response, call another service, apply logic the query builder can't express. Plain lookups like this don't need one; that's the same reason the real gateways' simplest reads (`GetAccountTiers: [AccountTier!]! @all`, `GetSingleUser(uuid: String! @eq): UserMasked @first`) skip a resolver too.

`CreateResource`, right below the two read fields in the same `resource.graphql`, is the working example of the **write** path for this same domain: `ResourceMutator@create` → `ResourceService@create` → `NetworkHandler` → `booking-service POST /resources`. `SignUp` in `auth.graphql` is the same chain applied to auth. Both exist so you can see, side by side, why a read gets a directive and a write gets a resolver — it's not that mutations always need more code, it's that a write is a state change booking-service has to own, and only booking-service can validate/persist it.

Read the Resource files above, then the Auth ones below, before starting the assignment — that's the pattern you're extending for `Booking`, which has both reads (`ListBookings`, `GetBooking` — DB) and writes (`CreateBooking`, `UpdateBooking`, `CancelBooking` — REST).

## Auth — how `@guard` actually works here

This mirrors exactly how the real gateways (`user-api-gateway`, `pos-api-gateway`, `admin-api-gateway`) do it: **the gateway never verifies a token itself.** It asks whichever service owns identity "who is this?" and trusts the answer. In production that's a shared auth-service; here, `booking-service` owns its own auth, so it plays that role.

- `app/Services/AuthService.php::authUser()` calls `booking-service`'s `GET /auth/me` — the same endpoint the client would hit directly, protected by the same JWT middleware guarding `/bookings/*`. Only the `id` in its response actually matters here. If your `booking-service` fork doesn't have this route yet, add it; the middleware already computes `req.user`, so it's a couple of lines to return it.
- `app/Providers/AuthServiceProvider.php` registers a `custom` guard via `Auth::extend()` + `Illuminate\Auth\RequestGuard` (the exact pattern the real gateways use, right down to the class). Its callback: pull the bearer token off the request, call `authUser()` (cached 60s so a burst of requests from one client doesn't hammer `booking-service`) to resolve an `id`, then load the real user **locally** — `App\Models\User::find($id)`, same `booking` DB connection and `ReadOnlyTrait` as `Resource`. Returns `null` at any step there's no token, `booking-service` rejects it, or no matching row exists.
- `app/Models/User.php` implements `Authenticatable` directly (`use ReadOnlyTrait, Authenticatable;`), same as the real gateways' `User` model — that's what lets `AuthServiceProvider` hand it straight to Laravel's auth system. Unlike `Resource`, this table's shape isn't standardized across student `booking-service` forks (each defined their own `users` table in Week 4), so you may need to adjust its `$table`/columns to match yours.
- `config/auth.php` wires that as the `api` guard and makes it the default, so Lighthouse's `@guard` (which falls back to the default guard when `config/lighthouse.php`'s `guards` is `null`) uses it automatically.
- `graphql/entities/auth.graphql`'s `Me` query is `@guard`-protected and is the proof this works: call it without a token and get an `Unauthenticated` GraphQL error; call it with a valid token and get the identity read back locally.
- `SignUp` is implemented and proxies to `booking-service POST /auth/signup`. `SignIn` is **not** — that's part of the assignment.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set `BOOKING_SERVICE_URL` **and** the `BOOKING_DB_*` variables in `.env` (see above) — `BOOKING_SERVICE_URL` is used for writes and `/auth/me`; `BOOKING_DB_*` must point at the same Postgres database your `booking-service` fork's TypeORM migrations ran against, since `ListResources`/`GetResource` read it directly. Then:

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

`CreateResource` is the write-path counterpart to `ListResources` — it's `@guard`-protected, so set the `Authorization: Bearer <token>` header (from `SignUp` above, or `booking-service`'s REST `/auth/signin` directly) before running it:

```graphql
mutation {
  CreateResource(name: "Room 4B", type: "room", capacity: 6) {
    id
    name
    type
    capacity
  }
}
```

Then confirm it shows up without a network round trip — `ListResources` reads straight from the same row `CreateResource` just wrote, since both ultimately touch the same `resources` table, one over REST and one over Eloquent.

Then, once you've either used that `SignUp` token or signed in via `booking-service`'s REST `/auth/signin` directly (curl), set it as the `Authorization: Bearer <token>` header in GraphiQL and try:

```graphql
query {
  Me { id uuid email }
}
```

## Assignment

See [ASSIGNMENT.md](ASSIGNMENT.md).
