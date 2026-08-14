# Assignment — Week 5: GraphQL & the Gateway

**Duration:** 1 week
**Stack:** PHP, Laravel, Lighthouse GraphQL
**Mode:** Individual — your own fork/branch, your own PR

---

## Goal

This is **not** a "learn PHP" assignment. You are not expected to come out of this able to write Laravel from scratch. What you need to understand is the **contract between layers**: a client sends a GraphQL query, the gateway resolves it, and somewhere underneath, a REST call goes out to `booking-service` (the Bun.js API you built and secured in Weeks 2–4) and a JSON response comes back. Everything in this repo exists to make that one round trip legible.

Before writing anything, read `README.md` and walk through the four files it points you to (`resource.graphql` → `ResourceQuery.php` → `ResourceService.php` → `NetworkHandler.php`). Run the example query in GraphiQL and watch it actually hit your `booking-service` instance. Once you can explain what happens between you pressing "run" in GraphiQL and a row coming back from `booking-service`'s database, you're ready to start.

Your `booking-service` fork already has its own auth (`/auth/signup`, `/auth/signin`, JWT-protected `/bookings/*`) from Week 4 — there is no separate `auth-service` here. The gateway does not re-implement auth; it passes the caller's token through to `booking-service` and lets `booking-service` be the one that says yes or no. This mirrors how the real gateways work, minus the shared auth-service — see "Note on auth" below for why.

## What you're building

The `Booking` domain, end to end, following the exact same four-layer pattern as the `Resource` example — proxying to the same `booking-service` REST API you already built and secured:

| REST (booking-service, from Week 3/4) | GraphQL field you add |
|---|---|
| `POST /auth/signup` | `SignUp` mutation |
| `POST /auth/signin` | `SignIn` mutation (returns the JWT the client uses for everything below) |
| `POST /bookings` | `CreateBooking` mutation |
| `PUT /bookings/:id` | `UpdateBooking` mutation |
| `PATCH /bookings/:id/cancel` | `CancelBooking` mutation |
| `GET /bookings` (filterable by `resource_id`, `status`, `from`/`to`) | `ListBookings` query |
| `GET /bookings/:id` | `GetBooking` query |
| `GET /availability?type=...&from=...&to=...` | `CheckAvailability` query |

You do not need to touch `booking-service` itself — if your Week 3/4/4-auth booking-service isn't fully working, coordinate with whoever owns it in your cohort, or point `BOOKING_SERVICE_URL` at a working teammate's instance for this assignment.

## Requirements

**Schema** — add `graphql/entities/booking.graphql`. Define a `Booking` type matching the entity from the booking-service assignment (`id`, `uuid`, `resource_id`, `user_id`, `start_time`, `end_time`, `status`, `created_at`, `updated_at` — note `booked_by` became `user_id` in Week 4), plus every query/mutation field from the table above with proper argument types.

Note that `@guard` in this skeleton would check *Laravel's* auth state, which we've deliberately left unconfigured — nothing here logs a Laravel user in. Don't reach for `@guard` on the Booking fields; enforcement is `booking-service`'s job, not the gateway's — see "Auth pass-through" below.

**Service** — add `app/Services/BookingService.php`. One method per downstream endpoint, same shape as `ResourceService`. This class knows REST paths and payload shapes; it must not contain validation or business logic — that already lives in `booking-service`.

**Auth pass-through** — add `app/Services/AuthService.php` with `signUp()`/`signIn()` calling `POST /auth/signup` / `POST /auth/signin`. For every other Booking call, the client sends `Authorization: Bearer <token>` on the GraphQL request; `NetworkHandler` already forwards that header untouched to `booking-service` — you don't need to write any JWT verification code in this repo. If the token is missing/expired/invalid, `booking-service` returns a 401, and `NetworkHandler` turns that into a `GraphQLException` your resolver lets propagate.

**Resolvers** — add `app/GraphQL/Queries/BookingQuery.php` and `app/GraphQL/Mutations/BookingMutator.php`. Each method: take `$args`, call the Service, return data shaped to match your GraphQL type. Wrap failures in `GraphQLException` where a clean client-facing error message matters (e.g. booking not found, overlapping booking) rather than letting a raw REST error leak through.

**Wiring** — point each schema field at its resolver with `@field(resolver: "BookingQuery@method")` / `@field(resolver: "BookingMutator@method")`, same as `resource.graphql` does.

**Verification** — run every query/mutation from GraphiQL against your `booking-service` instance: sign up, sign in, use the returned token to create/list/cancel a booking, and confirm an unauthenticated or expired-token request comes back as a clean GraphQL error, not a 500. Also confirm a cancelled booking can't be edited further (`booking-service` should already reject this — you're just proving the error surfaces correctly through the gateway).

## Note on auth

You might expect a separate `auth-service` at this point — the real Greep gateways do call a shared one. We're not doing that here: your `booking-service` fork already owns its own auth (its own JWT secret, its own users table), so there's nothing shared to centralize yet. Splitting auth into its own service only pays off once multiple services need to trust the *same* identity — that's a future assignment. For now, treat the gateway as a dumb pipe for the token: it never inspects or verifies the JWT itself, it just forwards it and trusts `booking-service`'s 401.

## Deliverables

1. A PR into `main` with the files above (schema, `BookingService`, `AuthService`, query resolver, mutation resolver).
2. In the PR description: the exact GraphQL mutations/queries you ran in GraphiQL to prove each field works, in order (sign up → sign in → create booking using the token → list bookings → cancel → confirm 401 without a token), with example variables — no screenshots needed, paste the query text.
3. Be ready to explain, live: what happens between GraphiQL and the database row, why the resolver never calls `Http::` directly, and why the gateway doesn't verify the JWT itself.

## Bonus

- `CheckAvailability` implemented against `GET /availability` with proper `from`/`to`/`type` args.
- A custom Lighthouse error formatter so a `booking-service` 409 (overlapping booking) reaches the client as a distinct GraphQL error code instead of a generic message.

## Learning Resources

- **Lighthouse docs** — https://lighthouse-php.com/6/getting-started/installation.html (focus on: Defining Fields, Resolvers, the `@field` and `@guard` directives)
- **Lighthouse schema basics** — https://lighthouse-php.com/6/the-basics/schema.html
- **GraphQL over HTTP / how a GraphQL server actually works** — https://graphql.org/learn/serving-over-http/
- **API gateway pattern** — https://microservices.io/patterns/apigateway.html (same one from Week 1 — revisit it now that you're building the thing it describes)
- **Why JWTs let a gateway trust a token without calling the issuer for every request** — https://jwt.io/introduction (structure of a JWT, why a valid signature is enough)
- **Laravel HTTP Client** (what `NetworkHandler` wraps) — https://laravel.com/docs/http-client

## Rules

- You may use AI tools to learn, but you must be able to explain every line in a review session.
- Ask questions early. If you're stuck for more than an hour, ask.

Good luck!
