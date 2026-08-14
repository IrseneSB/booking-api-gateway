# Assignment — Week 5: GraphQL & the Gateway

**Duration:** 1 week
**Stack:** PHP, Laravel, Lighthouse GraphQL
**Mode:** Individual — your own fork/branch, your own PR

---

## Goal

This is **not** a "learn PHP" assignment. You are not expected to come out of this able to write Laravel from scratch. What you need to understand is the **contract between layers**: a client sends a GraphQL query, the gateway resolves it, and somewhere underneath, a REST call goes out to `booking-service` (the Bun.js API you built and secured) and a JSON response comes back. Everything in this repo exists to make that one round trip legible.

Before writing anything, read `README.md` in full — especially "Reads vs writes" and "Auth — how `@guard` actually works here" — and walk through these files in order: `graphql/entities/resource.graphql` → `app/Models/Resource.php` (the **read** path — no resolver class, `@all`/`@find` query the model directly), then `auth.graphql` → `AuthMutator.php` → `AuthService.php` → `NetworkHandler.php` (the **write** path), then `AuthQuery.php` → `AuthService.php::authUser()` → `AuthServiceProvider.php` (the one read that's an exception and goes over REST, because identity can't be read from a local DB table of unknown shape). Run the working examples in GraphiQL — `ListResources`, `SignUp`, and `Me` (with and without a token) — against your own `booking-service` instance. Once you can explain why `ListResources` never touches the network but `SignUp` and `Me` do, you're ready to start.

Your `booking-service` fork already has its own auth (`/auth/signup`, `/auth/signin`, JWT-protected `/bookings/*`) from Week 4 — there is no separate `auth-service` here. The gateway doesn't issue tokens, doesn't own a users table, and doesn't verify the JWT itself: `@guard` works by asking `booking-service`'s own `GET /auth/me` who the token belongs to, exactly the way the real gateways ask a shared auth-service. `NetworkHandler` also forwards that same token on to `booking-service` for every downstream Booking call, which independently enforces its own rules. See "Note on auth" below for why there's no separate service.

## What you're building

Two things, both extending patterns already demonstrated in this repo:

**1. `SignIn`** — the one piece of the auth example left unbuilt. `SignUp` is done (`auth.graphql`, `AuthMutator@signUp`, `AuthService@signUp`); `SignIn` is the same shape, proxying to `booking-service POST /auth/signin`. Add `AuthService@signIn()` and `AuthMutator@signIn()`, and a `SignIn` field in `auth.graphql` — no `@guard` on it, obviously, since you don't have a token yet when you're signing in.

**2. The `Booking` domain**, end to end — reads via `App\Models\Booking` (like `Resource`), writes via `booking-service`'s REST API (like `SignUp`):

| Field | Path | Guarded? |
|---|---|---|
| `ListBookings` (filterable by `resource_id`, `status`, `from`/`to`) | reads `bookings` table directly | yes |
| `GetBooking` | reads `bookings` table directly | yes |
| `CreateBooking` | `POST /bookings` via `BookingService` | yes |
| `UpdateBooking` | `PUT /bookings/:id` via `BookingService` | yes |
| `CancelBooking` | `PATCH /bookings/:id/cancel` via `BookingService` | yes |
| `CheckAvailability` | reads `resources`/`bookings` directly — see note below | no |

Unlike the auth pass-through you built in `booking-service` itself, you now have a genuinely working `@guard` here — use it. Put `@guard` on every Booking field above except `CheckAvailability`, the same way `Me` does in `auth.graphql`. Lighthouse will reject an unauthenticated call with an `Unauthenticated` error before your resolver — or, for the directive-only reads, before the query even runs.

`CheckAvailability` is a read but not a *simple* one — "which resources of a type are free for a whole time range" needs to check a resource's own availability window (Feature 1 from the booking-service assignment) against overlapping confirmed bookings, logic no built-in directive expresses. Write it as a resolver method in `BookingQuery.php` that queries `Resource`/`Booking` directly (still no REST call, still a read) — this is the case "when a resolver class earns its place" that the README's Reads vs writes section points at.

You do not need to touch `booking-service` itself — you just need to point `BOOKING_SERVICE_URL` at a working instance for booking-service.

## Requirements

**Schema** — add `graphql/types/booking.graphql` with a `Booking` type matching the entity from the booking-service assignment (`id`, `uuid`, `resource_id`, `user_id`, `start_time`, `end_time`, `status`, `created_at`, `updated_at` — note `booked_by` became `user_id` in Week 4), and `graphql/entities/booking.graphql` with every field from the table above — same `types/` vs `entities/` split as `resource.graphql`/`auth.graphql`.

**Read model** — add `app/Models/Booking.php`: an Eloquent model on the `booking` connection, `ReadOnlyTrait`, `$table = 'bookings'` — same shape as `app/Models/Resource.php`. `ListBookings`/`GetBooking` resolve against it using `@paginate`/`@find`/`@whereConditions`/`@eq` directives in `booking.graphql`, the same way `ListResources`/`GetResource` do — no resolver class needed for these two.

**Service (writes)** — add `app/Services/BookingService.php`. One method per REST endpoint (`create`, `update`, `cancel`), same shape as `AuthService`. This class knows REST paths and payload shapes; it must not contain validation or business logic — that already lives in `booking-service`. `booking-service`'s `src/common/HttpResponse.ts` wraps every success response as `{ success, message, data }` — unwrap `['data']` in the Service method, the same way `AuthService@signUp` already does, so your resolvers never see the envelope.

**Auth** — extend `app/Services/AuthService.php` with `signIn()`, and `app/GraphQL/Mutations/AuthMutator.php` with a `signIn()` resolver, mirroring `signUp()`. `NetworkHandler` already forwards whatever bearer token the client sends to `booking-service` on every request — you don't need to touch it. If `Me` returns `Unauthenticated` even with a token you know is valid, check that your `booking-service` fork actually has a `GET /auth/me` route — see "Note on auth" below.

**Mutation resolvers** — add `app/GraphQL/Mutations/BookingMutator.php` for `CreateBooking`/`UpdateBooking`/`CancelBooking`. Follow `ResourceMutator@create`'s shape exactly: call `BookingService`, pull the row's `id` out of the response, then return `Booking::find($id)` — read the canonical row back through the local model rather than hand-shaping the REST response into a `Booking`. Wrap failures in `GraphQLException` where a clean client-facing error message matters (e.g. overlapping booking, cancelling something already cancelled) rather than letting a raw REST error leak through.

**`CheckAvailability` resolver** — add `app/GraphQL/Queries/BookingQuery.php` with just this one method (the reads that map cleanly to a directive don't need it). Queries `Resource`/`Booking` directly, no REST call.

**Wiring** — point each mutation field at its resolver with `@field(resolver: "BookingMutator@method")`, and `CheckAvailability` at `@field(resolver: "BookingQuery@checkAvailability")`, same as `auth.graphql` does for `SignUp`.

**Verification** — from GraphiQL: sign up (or reuse an existing user), sign in, take the returned token, set it as the `Authorization: Bearer <token>` header, and confirm `Me` resolves. Then create/list/cancel a booking with that header set, and confirm a cancelled booking can't be edited further (`booking-service` should already reject this — you're proving the error surfaces cleanly through the gateway). Finally, remove the header and confirm every guarded Booking field now returns `Unauthenticated` — from `@guard`, before your resolver code even runs — rather than reaching `booking-service` at all.

## Note on auth

You might expect a separate `auth-service` at this point — the real Greep gateways do call a shared one. We're not doing that here: your `booking-service` fork already owns its own auth (its own JWT secret, its own users table), so there's nothing shared to centralize yet.

What *is* the same as the real gateways is the mechanism: the gateway asks the service that owns identity "who is this?" (`GET /auth/me`) rather than verifying the token itself. If your `booking-service` doesn't have that route, add it — it's a thin wrapper around the same JWT middleware already protecting `/bookings/*`, just returning `req.user` instead of calling `next()`.

## Deliverables

1. A PR into `main` with the files above (`types/booking.graphql`, `entities/booking.graphql`, `Booking.php`, `BookingService`, `AuthService::signIn`, `AuthMutator::signIn`, `BookingQuery::checkAvailability`, `BookingMutator`).
2. In the PR description: the exact GraphQL mutations/queries you ran in GraphiQL to prove each field works, in order (sign in → `Me` with token → create booking → list bookings → cancel → confirm `Unauthenticated` without a token), with example variables — no screenshots needed, paste the query text.
3. Be ready to explain, live: what happens between GraphiQL and the database row, why the resolver never calls `Http::` directly, and why both the gateway *and* `booking-service` check the token instead of just one of them.

## Bonus

- A custom Lighthouse error formatter so a `booking-service` 409 (overlapping booking) reaches the client as a distinct GraphQL error code instead of a generic message.
- A custom Lighthouse error formatter that turns Laravel's default `Unauthenticated` message into something that names which field was guarded.
- `ListBookings`' `status`/`from`/`to` filtering implemented via `@whereConditions` in the schema instead of query logic in a resolver — see `graphql/schema-directives.graphql` (generated by Lighthouse) for what it supports.

## Learning Resources

- **Lighthouse docs** — https://lighthouse-php.com/6/getting-started/installation.html (focus on: Defining Fields, Resolvers, the `@field` and `@guard` directives)
- **Lighthouse schema basics** — https://lighthouse-php.com/6/the-basics/schema.html
- **Lighthouse Eloquent directives** — https://lighthouse-php.com/6/eloquent/getting-started.html (`@all`, `@find`, `@paginate`, `@whereConditions`, `@eq` — what `ListResources`/`GetResource` use, and what `ListBookings`/`GetBooking` should use too)
- **Laravel authentication — writing a custom guard** — https://laravel.com/docs/authentication#adding-custom-guards (the exact mechanism `AuthServiceProvider` uses here, via `Illuminate\Auth\RequestGuard`)
- **GraphQL over HTTP / how a GraphQL server actually works** — https://graphql.org/learn/serving-over-http/
- **API gateway pattern** — https://microservices.io/patterns/apigateway.html (same one from Week 1 — revisit it now that you're building the thing it describes)
- **Why delegate identity to the service that owns it, instead of verifying tokens everywhere** — https://microservices.io/patterns/security/access-token.html
- **Laravel HTTP Client** (what `NetworkHandler` wraps) — https://laravel.com/docs/http-client
- **Laravel Cache facade** (what `AuthServiceProvider` uses to avoid hitting `/auth/me` on every request) — https://laravel.com/docs/cache

## Rules

- You may use AI tools to learn, but you must be able to explain every line in a review session.
- Ask questions early. If you're stuck for more than an hour, ask.

Good luck!
