# Assignment — Week 5: GraphQL & the Gateway

**Duration:** 1 week
**Stack:** PHP, Laravel, Lighthouse GraphQL
**Mode:** Individual — your own fork/branch, your own PR

---

## Goal

This is **not** a "learn PHP" assignment. You are not expected to come out of this able to write Laravel from scratch. What you need to understand is the **contract between layers**: a client sends a GraphQL query, the gateway resolves it, and somewhere underneath, a REST call goes out to `booking-service` (the Bun.js API you built and secured in Weeks 2–4) and a JSON response comes back. Everything in this repo exists to make that one round trip legible.

Before writing anything, read `README.md` in full, including the "Auth — how `@guard` actually works here" section, and walk through these files in order: `resource.graphql` → `ResourceQuery.php` → `ResourceService.php` → `NetworkHandler.php`, then `auth.graphql` → `AuthMutator.php` → `AuthQuery.php` → `AuthService.php::authUser()` → `AuthServiceProvider.php`. Run the working examples in GraphiQL — `ListResources`, `SignUp`, and `Me` (with and without a token) — against your own `booking-service` instance. Once you can explain what happens between you pressing "run" in GraphiQL and a row coming back from `booking-service`'s database — and separately, what happens when `@guard` rejects an unauthenticated `Me` call before your resolver even runs — you're ready to start.

Your `booking-service` fork already has its own auth (`/auth/signup`, `/auth/signin`, JWT-protected `/bookings/*`) from Week 4 — there is no separate `auth-service` here. The gateway doesn't issue tokens, doesn't own a users table, and doesn't verify the JWT itself: `@guard` works by asking `booking-service`'s own `GET /auth/me` who the token belongs to, exactly the way the real gateways ask a shared auth-service. `NetworkHandler` also forwards that same token on to `booking-service` for every downstream Booking call, which independently enforces its own rules. See "Note on auth" below for why there's no separate service.

## What you're building

Two things, both extending patterns already demonstrated in this repo:

**1. `SignIn`** — the one piece of the auth example left unbuilt. `SignUp` is done (`auth.graphql`, `AuthMutator@signUp`, `AuthService@signUp`); `SignIn` is the same shape, proxying to `booking-service POST /auth/signin`. Add `AuthService@signIn()` and `AuthMutator@signIn()`, and a `SignIn` field in `auth.graphql` — no `@guard` on it, obviously, since you don't have a token yet when you're signing in.

**2. The `Booking` domain**, end to end, following the exact same four-layer pattern as `Resource` — proxying to the same `booking-service` REST API you already built and secured:

| REST (booking-service, from Week 3/4) | GraphQL field you add | Guarded? |
|---|---|---|
| `POST /bookings` | `CreateBooking` mutation | yes |
| `PUT /bookings/:id` | `UpdateBooking` mutation | yes |
| `PATCH /bookings/:id/cancel` | `CancelBooking` mutation | yes |
| `GET /bookings` (filterable by `resource_id`, `status`, `from`/`to`) | `ListBookings` query | yes |
| `GET /bookings/:id` | `GetBooking` query | yes |
| `GET /availability?type=...&from=...&to=...` | `CheckAvailability` query | no |

Unlike the auth pass-through you built in `booking-service` itself, you now have a genuinely working `@guard` here — use it. Put `@guard` on every Booking field above except `CheckAvailability`, the same way `Me` does in `auth.graphql`. Lighthouse will reject an unauthenticated call with an `Unauthenticated` error before `BookingQuery`/`BookingMutator` ever runs.

You do not need to touch `booking-service` itself — if your Week 3/4 booking-service isn't fully working, coordinate with whoever owns it in your cohort, or point `BOOKING_SERVICE_URL` at a working teammate's instance for this assignment.

## Requirements

**Schema** — add `graphql/types/booking.graphql` with a `Booking` type matching the entity from the booking-service assignment (`id`, `uuid`, `resource_id`, `user_id`, `start_time`, `end_time`, `status`, `created_at`, `updated_at` — note `booked_by` became `user_id` in Week 4), and `graphql/entities/booking.graphql` with every query/mutation field from the table above (with proper argument types and `@guard` where noted) — same `types/` vs `entities/` split as `resource.graphql`/`auth.graphql`.

**Service** — add `app/Services/BookingService.php`. One method per downstream endpoint, same shape as `ResourceService`. This class knows REST paths and payload shapes; it must not contain validation or business logic — that already lives in `booking-service`. `booking-service`'s `src/common/HttpResponse.ts` wraps every success response as `{ success, message, data }` — unwrap `['data']` in the Service method, the same way `ResourceService@list`/`find` and `AuthService@signUp` already do, so your resolvers never see the envelope.

**Auth** — extend `app/Services/AuthService.php` with `signIn()`, and `app/GraphQL/Mutations/AuthMutator.php` with a `signIn()` resolver, mirroring `signUp()`. `NetworkHandler` already forwards whatever bearer token the client sends to `booking-service` on every request — you don't need to touch it. If `Me` returns `Unauthenticated` even with a token you know is valid, check that your `booking-service` fork actually has a `GET /auth/me` route — see "Note on auth" below.

**Resolvers** — add `app/GraphQL/Queries/BookingQuery.php` and `app/GraphQL/Mutations/BookingMutator.php`. Each method: take `$args`, call the Service, return data shaped to match your GraphQL type. Wrap failures in `GraphQLException` where a clean client-facing error message matters (e.g. booking not found, overlapping booking) rather than letting a raw REST error leak through.

**Wiring** — point each schema field at its resolver with `@field(resolver: "BookingQuery@method")` / `@field(resolver: "BookingMutator@method")`, same as `resource.graphql` and `auth.graphql` do.

**Verification** — from GraphiQL: sign up (or reuse an existing user), sign in, take the returned token, set it as the `Authorization: Bearer <token>` header, and confirm `Me` resolves. Then create/list/cancel a booking with that header set, and confirm a cancelled booking can't be edited further (`booking-service` should already reject this — you're proving the error surfaces cleanly through the gateway). Finally, remove the header and confirm every guarded Booking field now returns `Unauthenticated` — from `@guard`, before your resolver code even runs — rather than reaching `booking-service` at all.

## Note on auth

You might expect a separate `auth-service` at this point — the real Greep gateways do call a shared one. We're not doing that here: your `booking-service` fork already owns its own auth (its own JWT secret, its own users table), so there's nothing shared to centralize yet. Splitting auth into its own service only pays off once multiple services need to trust the *same* identity — that's a future assignment.

What *is* the same as the real gateways is the mechanism: the gateway asks the service that owns identity "who is this?" (`GET /auth/me`) rather than verifying the token itself. If your `booking-service` doesn't have that route, add it — it's a thin wrapper around the same JWT middleware already protecting `/bookings/*`, just returning `req.user` instead of calling `next()`. One difference from the real gateways worth naming: they cache a local read-only copy of the user table so most requests don't need the round trip at all; this skeleton always asks `booking-service` (cached 60s in `AuthServiceProvider`), which is simpler but means the gateway is down if `booking-service` is down. That trade-off is worth being able to explain, not just accept.

## Deliverables

1. A PR into `main` with the files above (`booking.graphql`, `BookingService`, `AuthService::signIn`, `AuthMutator::signIn`, `BookingQuery`, `BookingMutator`).
2. In the PR description: the exact GraphQL mutations/queries you ran in GraphiQL to prove each field works, in order (sign in → `Me` with token → create booking → list bookings → cancel → confirm `Unauthenticated` without a token), with example variables — no screenshots needed, paste the query text.
3. Be ready to explain, live: what happens between GraphiQL and the database row, why the resolver never calls `Http::` directly, and why both the gateway *and* `booking-service` check the token instead of just one of them.

## Bonus

- `CheckAvailability` implemented against `GET /availability` with proper `from`/`to`/`type` args.
- A custom Lighthouse error formatter so a `booking-service` 409 (overlapping booking) reaches the client as a distinct GraphQL error code instead of a generic message.
- A custom Lighthouse error formatter that turns Laravel's default `Unauthenticated` message into something that names which field was guarded.

## Learning Resources

- **Lighthouse docs** — https://lighthouse-php.com/6/getting-started/installation.html (focus on: Defining Fields, Resolvers, the `@field` and `@guard` directives)
- **Lighthouse schema basics** — https://lighthouse-php.com/6/the-basics/schema.html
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
