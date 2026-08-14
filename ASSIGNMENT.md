# Assignment — Week 5: GraphQL & the Gateway

**Duration:** 1 week
**Stack:** PHP, Laravel, Lighthouse GraphQL
**Mode:** Individual — your own fork/branch, your own PR

---

## Goal

This is **not** a "learn PHP" assignment. You are not expected to come out of this able to write Laravel from scratch. What you need to understand is the **contract between layers**: a client sends a GraphQL query, the gateway resolves it, and somewhere underneath, a REST call goes out to `booking-service` (the Bun.js API you built in Weeks 2–4) and a JSON response comes back. Everything in this repo exists to make that one round trip legible.

Before writing anything, read `README.md` and walk through the four files it points you to (`resource.graphql` → `ResourceQuery.php` → `ResourceService.php` → `NetworkHandler.php`). Run the example query in GraphiQL and watch it actually hit your `booking-service` instance. Once you can explain what happens between you pressing "run" in GraphiQL and a row coming back from `booking-service`'s database, you're ready to start.

## What you're building

The `Booking` domain, end to end, following the exact same four-layer pattern as the `Resource` example — proxying to the same `booking-service` REST API you already built:

| REST (booking-service, from Week 3/4) | GraphQL field you add |
|---|---|
| `POST /bookings` | `CreateBooking` mutation |
| `PUT /bookings/:id` | `UpdateBooking` mutation |
| `PATCH /bookings/:id/cancel` | `CancelBooking` mutation |
| `GET /bookings` (filterable by `resource_id`, `status`, `from`/`to`) | `ListBookings` query |
| `GET /bookings/:id` | `GetBooking` query |
| `GET /availability?type=...&from=...&to=...` | `CheckAvailability` query |

You do not need to touch `booking-service` itself — if your Week 3/4 booking-service isn't fully working, coordinate with whoever owns it in your cohort, or point `BOOKING_SERVICE_URL` at a working teammate's instance for this assignment.

## Steps

1. **Schema** — add `graphql/entities/booking.graphql`. Define a `Booking` type matching the entity from the booking-service assignment (`id`, `uuid`, `resource_id`, `booked_by`, `start_time`, `end_time`, `status`, `created_at`, `updated_at`), plus the query/mutation fields from the table above with proper argument types. Remember to `extend type Query` / `extend type Mutation` — don't redeclare the root types.
2. **Service** — add `app/Services/BookingService.php`. One method per downstream endpoint, same shape as `ResourceService`. This class knows REST paths and payload shapes; it must not contain validation or business logic — that already lives in `booking-service`.
3. **Resolvers** — add `app/GraphQL/Queries/BookingQuery.php` and `app/GraphQL/Mutations/BookingMutator.php`. Each method: take `$args`, call the Service, return data shaped to match your GraphQL type. Wrap failures in `GraphQLException` where a clean client-facing error message matters (e.g. booking not found, resource conflict) rather than letting a raw REST error leak through.
4. **Wire it up** — point each schema field at its resolver with `@field(resolver: "BookingQuery@method")` / `@field(resolver: "BookingMutator@method")`, same as `resource.graphql` does.
5. **Verify** — run every query/mutation from GraphiQL against your `booking-service` instance. Confirm: a successful create, a validation failure (e.g. overlapping booking) surfaces a sane GraphQL error rather than a 500, and a cancelled booking can't be edited.

## Deliverables

1. A PR into `main` with the four files above (schema, service, query resolver, mutation resolver).
2. In the PR description: the exact GraphQL queries/mutations you ran in GraphiQL to prove each field works, with example variables — no screenshots needed, paste the query text.
3. Be ready to explain, live: what happens between GraphiQL and the database row, and why the resolver never calls `Http::` directly.

## Review

Reviewed against the actual patterns used in this repo (and the production gateways it's modeled on) — not a generic Laravel style review:

- Resolver → Service → NetworkHandler layering respected, no shortcuts (no `Http::get()` inside a resolver, no business logic inside a resolver).
- Schema types match what `booking-service` actually returns — no invented fields, no silently dropped ones.
- Errors from `booking-service` (404, 409, 400) surface as meaningful GraphQL errors, not stack traces or bare 500s.
- Mutation args match what `booking-service` expects on the REST side — no mismatched field names or missing required params.
- You can explain every line — same rule as every assignment so far.

## Rules

- You may use AI tools to learn, but you must be able to explain every line in a review session.
- Ask questions early. If you're stuck for more than an hour, ask.

Good luck!
