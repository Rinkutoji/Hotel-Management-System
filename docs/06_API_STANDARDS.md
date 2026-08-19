# 06 — API Standards

**Project:** Hotel Management System
**Base:** Laravel 10, Sanctum (SPA/cookie auth), Spatie Laravel Permission
**Depends on:** `05_DATABASE_DESIGN.md` (frozen) — every endpoint, enum, and validation rule below maps directly to that schema
**Consumers:** the staff-facing React SPA (primary), plus a small unauthenticated public surface (gallery, approved reviews)
**Status:** Specification only — no Laravel code included in this document, by design

## 1. Overview

This document is the contract between the Laravel API and the React frontend. Part A (§2–14) defines conventions that apply to *every* endpoint once, so they aren't repeated 19 times. Part B (§15) is the module-by-module reference — an endpoint table per module, plus fully worked request/response examples for the modules whose behavior genuinely differs from plain CRUD (Authentication, Bookings, Payments). Every other module follows the Part A conventions exactly; where a module has its own quirk, it's called out explicitly rather than assumed.

## 2. API Versioning

All routes are prefixed `/api/v1`. URI versioning was chosen over header-based versioning (`Accept: application/vnd.hotelms.v1+json`) for one practical reason: this API has a single first-party consumer (the project's own React SPA), so the extra indirection of content negotiation buys nothing and makes debugging harder — a version in the URL is visible in the browser network tab, in logs, and in curl commands without extra headers. When a `v2` is eventually needed, it's a new route group; `v1` stays live for a documented deprecation window rather than being mutated in place.

## 3. Base URL & Endpoint Naming Conventions

- **Base:** `https://{domain}/api/v1`
- **URL segments:** kebab-case, plural nouns — `/room-types`, `/booking-guests`, `/payment-methods`. This is standard REST practice and is a *distinct* convention from JSON body casing (next point) — don't conflate the two.
- **JSON body/response fields:** snake_case, matching the database column names exactly (`room_type_id`, `check_in_date`). This is a deliberate choice: Laravel's default Eloquent serialization is already snake_case, so every API Resource needs zero field-name mapping. The alternative (camelCase for a "nicer" JS feel) would mean hand-mapping every attribute in every Resource class, for a stylistic preference with real ongoing maintenance cost. Not chosen.
- **Nesting:** nest a route only where the child has no meaning outside its parent (`/bookings/{id}/guests`, `/room-types/{id}/images`). Where a resource is also looked up independently in practice (payments, invoices), it gets a flat top-level route *in addition to* any nested create route. Over-nesting everything is a common REST mistake this API deliberately avoids.
- **HTTP verbs:** GET (read), POST (create, or a non-CRUD action), PATCH (partial update — the default for updates; PUT is not used, to avoid two update verbs with unclear division of labor), DELETE (soft-delete, where a delete verb is exposed at all — several modules deliberately don't expose one; see §15).
- **Non-CRUD actions:** modeled as `POST /{resource}/{id}/{verb}` — e.g. `POST /bookings/{id}/check-in`, `POST /bookings/{id}/cancel`, `POST /refunds/{id}/approve`. This is pragmatic, widely-used REST practice for state transitions that don't map to a plain field update, and it's used consistently everywhere a status transition needs its own audit trail (see the Design Rationale cross-reference in §15.9).
- **Timestamps:** every timestamp in every request/response is ISO 8601, always UTC (`2026-08-01T07:00:00Z`). This matches `05_DATABASE_DESIGN.md`'s stated timezone policy — the API never converts to `Asia/Phnom_Penh`; that conversion is the frontend's job, consistently, in one place. Calendar-only dates (`check_in_date`, `check_out_date`) are plain `YYYY-MM-DD`, no time component, no timezone ambiguity possible.

## 4. Authentication (Sanctum)

Staff authenticate via **Sanctum's SPA (cookie + session) mode** — not Bearer tokens. This is a first-party React client served from a trusted domain, not a third-party API consumer, so cookie-based session auth with CSRF protection is the correct mode, not an incidental one. Concretely:

1. Frontend requests `GET /sanctum/csrf-cookie` once (Sanctum's built-in route) — sets the `XSRF-TOKEN` cookie.
2. Frontend `POST /api/v1/auth/login` with `email` + `password`. On success, Laravel establishes a normal session; the session cookie is set automatically.
3. Every subsequent request automatically carries the session cookie (browser default) plus an `X-XSRF-TOKEN` header (axios reads this from the cookie automatically when configured with `withCredentials: true`).
4. The SPA's domain must be listed in `sanctum.stateful` for step 2–3 to work — this is a one-time config concern, not a per-request one.

Sanctum supports token-based (Bearer) auth simultaneously for non-browser clients on the *same* guard configuration, without redesigning anything — worth knowing if a mobile app or third-party integration is ever added, but not needed for v1.

| Endpoint | Method | Auth | Notes |
|---|---|---|---|
| `/sanctum/csrf-cookie` | GET | none | Sanctum built-in |
| `/api/v1/auth/login` | POST | none | `throttle:auth` (5/min/IP — see §13) |
| `/api/v1/auth/logout` | POST | session | invalidates current session |
| `/api/v1/auth/me` | GET | session | current user's profile |
| `/api/v1/auth/profile` | PATCH | session | update own name/phone/avatar |
| `/api/v1/auth/change-password` | POST | session | requires current password |
| `/api/v1/auth/forgot-password` | POST | none | `throttle:auth` |
| `/api/v1/auth/reset-password` | POST | none | `throttle:auth` |

All routes other than the six above and the `/api/v1/public/*` namespace (§15.17) require an authenticated session — enforced by Laravel's `auth:sanctum` middleware on the route group, not per-controller.

## 5. Role-Based Access Control

Two layers, not one, and they answer different questions:

- **Spatie role/permission middleware** — route-level, coarse-grained: *"can this role even hit this endpoint at all?"* Applied as middleware on route groups (`permission:manage-bookings`), never checked ad hoc inside a controller method.
- **Laravel Policies** — object-level, fine-grained, only where the coarse check isn't enough (e.g. a Receptionist can view bookings generally, but the rules around *voiding a specific payment* need a per-object check, not just a role check).

**Administrator** is implemented as a `Gate::before` bypass, not by explicitly granting it every permission. This is a one-line implementation detail worth stating as policy: it means a newly added permission automatically covers Administrators without anyone remembering to grant it — the alternative (explicit grants) silently breaks the moment someone adds a permission and forgets the Admin grant.

**Permission matrix:**

| Permission | Administrator | Manager | Receptionist |
|---|---|---|---|
| manage-staff | ✅ | – | – |
| manage-settings | ✅ | – | – |
| view-room-types | ✅ | ✅ | ✅ (view only) |
| manage-room-types | ✅ | ✅ | – |
| manage-rooms | ✅ | ✅ | – |
| manage-amenities | ✅ | ✅ | – |
| manage-customers | ✅ | ✅ | ✅ |
| manage-bookings | ✅ | ✅ | ✅ |
| cancel-bookings | ✅ | ✅ | ✅ |
| record-payments | ✅ | ✅ | ✅ |
| process-refunds | ✅ | ✅ | – |
| manage-payment-providers | ✅ | – | – |
| approve-reviews | ✅ | ✅ | – |
| view-reports | ✅ | ✅ | – |
| view-reports-daily | ✅ | ✅ | ✅ (today's ops only, not historical) |
| view-activity-log | ✅ | ✅ (view only) | – |

Every endpoint table in §15 states its required permission explicitly — no endpoint ships without one named.

## 6. Request Format

- `Content-Type: application/json` for all requests except file uploads (`multipart/form-data`).
- `Accept: application/json` and `X-Requested-With: XMLHttpRequest` on every request — the latter tells Laravel this is an AJAX call, which affects whether an auth failure returns a 401 JSON response versus a redirect.
- `X-XSRF-TOKEN` on every state-changing request, read by axios from the `XSRF-TOKEN` cookie automatically.
- Request bodies use the same snake_case field names as the response (§3) — no asymmetry between what you send and what you get back.

## 7. Response Format & API Resources

Every response — with no exception — is serialized through a Laravel API Resource class. Controllers never return a raw Eloquent model or array; this is a hard rule, not a preference, because it's the only place field visibility (hiding `password`, shaping `payments.amount` vs `amount_tendered`, converting stored file paths to full URLs) is guaranteed to be applied consistently rather than per-controller.

**Single resource:**
```json
{
  "data": {
    "id": 42,
    "booking_code": "BK-000042",
    "status": "confirmed"
  }
}
```

**Collection (paginated)** — this is Laravel's native `paginate()` → Resource collection output, not a custom wrapper:
```json
{
  "data": [ { "id": 42, "...": "..." } ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 42,
    "last_page": 3
  },
  "links": {
    "first": "https://.../bookings?page=1",
    "last": "https://.../bookings?page=3",
    "prev": null,
    "next": "https://.../bookings?page=2"
  }
}
```

Sensitive fields (`users.password`, `remember_token`) are excluded via the model's `$hidden` property — Resources shouldn't have to remember to strip these on every response; the model should make it structurally impossible to leak them.

## 8. Pagination

`?page=1&per_page=15` — default `per_page` is **15**, maximum is **100** (a request for more is silently clamped, not rejected, so a careless frontend request never becomes a production incident). Every list endpoint in §15 is paginated by default; none return an unbounded array.

## 9. Filtering, Sorting & Searching

Query parameter conventions (implementation recommended via `spatie/laravel-query-builder`, which already fits this stack's existing Spatie-package ecosystem and removes the need for hand-rolled query-building per controller):

- **Filtering:** `?filter[field]=value` — e.g. `?filter[status]=confirmed&filter[room_type_id]=3`. Date ranges use paired keys: `?filter[check_in_date_from]=2026-08-01&filter[check_in_date_to]=2026-08-10`.
- **Sorting:** `?sort=field` (ascending), `?sort=-field` (descending, leading minus) — matches JSON:API convention.
- **Searching:** `?search=term`, matched against a documented field list per module (specified in each module's table in §15, not left to guesswork).

**Known limitation, inherited from the schema, not new here:** search on `customers` and `booking_guests` runs `LIKE '%term%'` against indexed columns. Per `05_DATABASE_DESIGN.md` §7, a leading wildcard can't use a standard B-tree index — this is an accepted trade-off at current data volumes, not an oversight, and the API layer doesn't try to paper over it with a fix that belongs in the database layer.

## 10. Validation Rules

Every write endpoint (`POST`/`PATCH`) validates through a dedicated Form Request class — never inline `$request->validate()` in a controller. This keeps controllers thin (per the project's stated architecture principles) and makes every validation rule independently testable.

General conventions applied everywhere:
- Enum-like fields (`status`, `block_type`) validated with an explicit allow-list matching the database `CHECK` constraint exactly — the frontend gets a clear `422` with the exact allowed values, not a `500` from a database constraint violation bubbling up unhandled.
- Foreign keys validated with an existence check against the target table before the request reaches the database layer.
- Dates validated as real dates, with relative rules where the schema has them (`check_out_date` must be `after:check_in_date`, mirroring the DB `CHECK` — validated in both places deliberately: the API layer for a fast, friendly error; the DB layer as the non-negotiable backstop).
- Money fields: numeric, minimum `0.01` where a `CHECK (amount > 0)` exists at the DB layer, exactly two decimal places.
- Every business rule listed in `05_DATABASE_DESIGN.md` §6.2 (booking overlap, room-type/room consistency, single-primary-guest, conditional provider requirement) is validated at this layer *before* any database write is attempted — the whole point of naming those rules explicitly in the schema doc was so they'd have a concrete home here, not just live as tribal knowledge.

## 11. Error Handling & HTTP Status Codes

| Code | Meaning | Used for |
|---|---|---|
| 200 | OK | Successful GET, PATCH, or action endpoint |
| 201 | Created | Successful POST creating a new resource |
| 204 | No Content | Successful DELETE |
| 401 | Unauthorized | No valid session |
| 403 | Forbidden | Authenticated, but lacks the required permission |
| 404 | Not Found | Resource doesn't exist, *or* the caller shouldn't know it exists |
| 409 | Conflict | Request conflicts with current resource **state** (double-booking, invalid status transition) |
| 422 | Unprocessable Entity | Request is well-formed but fails validation or a business input rule |
| 429 | Too Many Requests | Rate limit exceeded |
| 500 | Internal Server Error | Unhandled exception — never leaks a stack trace outside local development |

**409 vs 422 is a deliberate distinction, not interchangeable.** A double-booking attempt isn't "invalid input" — the request would have been perfectly valid a second earlier, before another booking took the room. That's a conflict with current state, which is exactly what 409 means. A missing required field, or a deposit exceeding the total, is wrong regardless of timing — that's 422. The full mapping is in the Appendix (§16).

**Standard validation error envelope** (this is Laravel's default `ValidationException` JSON shape — deliberately not overridden):
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "check_out_date": ["The check out date must be after check in date."]
  }
}
```

**Business-rule error envelope** (409/422 cases from the Appendix registry) adds a machine-readable code so the frontend can distinguish "generic validation" from "this specific rule fired" without string-matching a message:
```json
{
  "message": "This room is already booked for the selected dates.",
  "error_code": "ROOM_NOT_AVAILABLE"
}
```

## 12. File Upload Standards

Relevant to `room_images`, `gallery_images`, `users.avatar_path`, `settings.logo_path`.

- `multipart/form-data`, field name `file` (or `files[]` for multi-image upload on `room_images`).
- Max size: **5 MB** per file.
- Allowed types: `image/jpeg`, `image/png`, `image/webp` only.
- Storage goes through Laravel's filesystem abstraction (a disk), so moving from local storage in development to S3-compatible storage in production is a config change, not a code change.
- Responses never return a bare relative path. The Resource layer converts the stored path into a full, directly-usable URL (`Storage::url(...)`) — the frontend should never need to know the storage disk's base path or concatenate it manually.

## 13. Rate Limiting

Three named limiters (Laravel's `RateLimiter::for(...)`):

| Limiter | Limit | Applies to |
|---|---|---|
| `api` | 60 requests/min per authenticated user | All standard authenticated routes |
| `auth` | 5 requests/min per IP | Login, forgot-password, reset-password (FR-7's brute-force resistance requirement) |
| `public-write` | 3 requests/day per IP | The one unauthenticated write endpoint this API exposes — public review submission (§15.17) |

`public-write` is deliberately far stricter than anything else in this document: it's the only place an unauthenticated request can write to the database at all, and it warrants a different threat model than an authenticated staff session does.

## 14. Security Best Practices

- **CSRF:** enforced by Sanctum's SPA cookie mode on every state-changing request (§4).
- **Mass assignment:** every model declares `$fillable` explicitly; `Model::create($request->all())` is never used — the Form Request's validated array is passed through, not the raw request.
- **Authorization:** the two-layer model in §5 — middleware for route access, Policies for object-level nuance.
- **404 vs 403:** where a resource's existence is itself sensitive information the caller shouldn't have (rare in this system, but relevant for e.g. a Receptionist probing another hotel's data in a future multi-property version), return 404 rather than 403. For v1's single-property scope this mostly collapses to 403, stated here for consistency going forward.
- **Hidden fields:** `$hidden` on models, not manual stripping per Resource (§7).
- **Output encoding:** free-text fields (`reviews.comment`, `bookings.notes`) are stored as submitted; encoding against XSS happens at render time in the frontend, not by mutating stored data — the API's job is to store what was actually entered.
- **SQL injection:** Eloquent's parameterized queries by default; no raw query interpolation of user input, anywhere.
- **HTTPS:** enforced in production at the infrastructure layer; the API assumes it's never served over plain HTTP outside local development.

## 15. Module Reference

Every endpoint below follows §2–14 exactly unless a note says otherwise. Full worked request/response examples are given for the three modules with genuinely distinct behavior — Authentication, Bookings, Payments — since every other module's request/response shape is a direct, predictable application of the same envelope, pagination, and error format already shown.

### 15.1 Authentication

Covered fully in §4 — endpoints, flow, and rate limiting aren't repeated here.

### 15.2 Users

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/users` | manage-staff | filter: role, is_active |
| POST | `/users` | manage-staff | creates account + sends invite/reset link |
| GET | `/users/{id}` | manage-staff | |
| PATCH | `/users/{id}` | manage-staff | includes toggling `is_active` — the normal "deactivate" path (FR-43) |
| DELETE | `/users/{id}` | manage-staff | soft delete; reserved for true account removal, not routine deactivation — see `05_DATABASE_DESIGN.md` §9 on the `is_active` vs `deleted_at` distinction |
| POST | `/users/{id}/reset-password` | manage-staff | Admin-triggered reset for a locked-out staff member, distinct from the self-service `/auth/forgot-password` flow |

### 15.3 Roles & Permissions

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/roles` | manage-staff | the three fixed v1 roles |
| GET | `/permissions` | manage-staff | full permission list from §5 |
| GET | `/roles/{role}/permissions` | manage-staff | what a given role can do |
| PUT | `/users/{id}/role` | manage-staff | assigns/replaces the user's single role |

`PUT /users/{id}/role` takes a singular `role` in the body and *replaces* whatever role the user has, deliberately not exposing Spatie's underlying many-to-many add/remove — the business rule is one role per staff member (stated in `05_DATABASE_DESIGN.md`), and the API is designed around that rule rather than the package's raw capability. Custom role/permission creation isn't exposed via API in v1: a genuinely new role needs corresponding permission-gated code to mean anything, so it's a deploy, not an API call — consistent with the same reasoning in §14 of the schema doc about status values.

### 15.4 Dashboard

Read-only aggregation — no CRUD.

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/dashboard/summary` | view-reports-daily | today's occupancy %, revenue, arrivals/departures |
| GET | `/dashboard/recent-bookings` | view-reports-daily | |
| GET | `/dashboard/room-status` | view-reports-daily | the room-status grid |
| GET | `/dashboard/trends` | view-reports | `?from=&to=` — revenue/occupancy chart data; gated behind the fuller permission since it's historical/analytical, not front-desk-daily |

**Response content is role-scoped, not just endpoint-gated.** The same `/dashboard/summary` call returns hotel-wide financials for Administrator/Manager and a front-desk-relevant subset for Receptionist — the scoping happens inside the controller based on the authenticated user's role, not via separate endpoints per role.

### 15.5 Room Types

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/room-types` | view-room-types | filter: is_active; sort: base_price, name |
| POST | `/room-types` | manage-room-types | |
| GET | `/room-types/{id}` | view-room-types | |
| PATCH | `/room-types/{id}` | manage-room-types | |
| DELETE | `/room-types/{id}` | manage-room-types | `409` if active rooms or bookings still reference it — checked proactively, not left to surface as a raw DB constraint error |
| GET | `/room-types/{id}/availability` | view-room-types | `?check_in=&check_out=` — the core FR-24 search; returns count of free rooms of this type for the range |
| PUT | `/room-types/{id}/amenities` | manage-room-types | replaces the full amenity list (sync, not append) |

### 15.6 Rooms

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/rooms` | view-room-types | filter: room_type_id, status; search: room_number |
| POST | `/rooms` | manage-rooms | |
| GET | `/rooms/{id}` | view-room-types | |
| PATCH | `/rooms/{id}` | manage-rooms | |
| DELETE | `/rooms/{id}` | manage-rooms | |
| POST | `/rooms/{id}/status` | manage-rooms | dedicated action for status transitions — a business-meaningful change, not a generic field edit, so it doesn't share a route with PATCH |
| GET | `/rooms/{id}/availability` | view-room-types | `?check_in=&check_out=` — per-room check, used when manually assigning a specific unit |
| GET | `/rooms/{id}/blocks` | manage-rooms | |
| POST | `/rooms/{id}/blocks` | manage-rooms | creates a `room_blocks` entry (maintenance, renovation, etc.) |
| DELETE | `/room-blocks/{id}` | manage-rooms | |

### 15.7 Room Images

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/room-types/{roomTypeId}/images` | view-room-types | |
| POST | `/room-types/{roomTypeId}/images` | manage-room-types | multipart, `files[]` — see §12 |
| PATCH | `/room-images/{id}` | manage-room-types | flat once you have the ID — toggling `is_primary`, reordering |
| DELETE | `/room-images/{id}` | manage-room-types | |

### 15.8 Amenities

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/amenities` | view-room-types | |
| POST | `/amenities` | manage-amenities | |
| PATCH | `/amenities/{id}` | manage-amenities | |
| DELETE | `/amenities/{id}` | manage-amenities | |

### 15.9 Customers

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/customers` | manage-customers | search: full_name, phone, id_number (see the `LIKE` caveat in §9) |
| POST | `/customers` | manage-customers | |
| GET | `/customers/{id}` | manage-customers | |
| PATCH | `/customers/{id}` | manage-customers | includes `is_active` toggle |
| DELETE | `/customers/{id}` | manage-customers | soft delete; routine deactivation goes through PATCH, same pattern as Users |
| GET | `/customers/{id}/bookings` | manage-customers | booking history, FR-22 |

### 15.10 Booking Guests

Fully nested for management — a guest roster row has no meaning outside its booking — plus one flat, read-only search route for the cross-booking compliance lookup the schema's `id_number` index exists to support.

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/bookings/{bookingId}/guests` | manage-bookings | |
| POST | `/bookings/{bookingId}/guests` | manage-bookings | |
| PATCH | `/booking-guests/{id}` | manage-bookings | flat once you have the ID |
| DELETE | `/booking-guests/{id}` | manage-bookings | `409 PRIMARY_GUEST_REQUIRED` if this is the booking's only `is_primary` row |
| GET | `/booking-guests` | manage-bookings | `?search=` — cross-booking lookup by name/id_number, not scoped to one booking |

### 15.11 Bookings

The central module — this is where most of the business rules from `05_DATABASE_DESIGN.md` §6.2 actually fire, so it gets the most detailed treatment.

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/bookings` | manage-bookings | filter: status, room_type_id, customer_id, check_in_date range; sort: check_in_date, created_at |
| POST | `/bookings` | manage-bookings | see example below |
| GET | `/bookings/{id}` | manage-bookings | |
| PATCH | `/bookings/{id}` | manage-bookings | dates/room assignment only, and only before `checked_in` — most fields become immutable once a stay is underway |
| POST | `/bookings/{id}/check-in` | manage-bookings | optionally assigns `room_id` if not already set |
| POST | `/bookings/{id}/check-out` | manage-bookings | `409` if `total_amount` isn't fully settled and no override is passed |
| POST | `/bookings/{id}/cancel` | cancel-bookings | requires `cancellation_reason` in the body |
| POST | `/bookings/{id}/no-show` | cancel-bookings | marks a `confirmed` booking whose guest never arrived; no request body required — there's no `no_show_reason` field in the schema the way there is `cancellation_reason`, so none is expected here |
| GET | `/bookings/{id}/guests` | manage-bookings | see §15.10 |
| GET | `/bookings/{id}/payments` | manage-bookings | see §15.12 |
| GET | `/bookings/{id}/taxes` | manage-bookings | the `booking_taxes` breakdown |

**There is no `DELETE /bookings/{id}`.** Cancellation is the only removal path, and it's deliberately a distinct action (not a bare delete) because it needs to capture a reason, an actor, and a timestamp, and because `05_DATABASE_DESIGN.md`'s BR-10 rules out hard deletion of bookings entirely. Exposing a DELETE verb here would invite exactly the wrong mental model.

Like check-in and check-out, `/no-show` returns `409 INVALID_STATUS_TRANSITION` (§16) if the booking isn't currently `confirmed` — the same error code already defined for this exact category of failure, not a new one introduced for this one endpoint.

**Typical flow:** search `GET /room-types/{id}/availability` → `POST /bookings` → (optionally) `POST /bookings/{id}/check-in` on arrival → `POST /bookings/{id}/payments` → `POST /bookings/{id}/check-out`.

**Create — request:**
```json
POST /api/v1/bookings
{
  "customer_id": 118,
  "room_type_id": 3,
  "room_id": null,
  "check_in_date": "2026-08-10",
  "check_out_date": "2026-08-13",
  "adults": 2,
  "children": 0,
  "guests": [
    { "full_name": "Sok Dara", "is_primary": true, "id_type": "passport", "id_number": "N1234567", "nationality": "Cambodian" },
    { "full_name": "Chan Sophea", "is_primary": false, "nationality": "Cambodian" }
  ]
}
```
`guests` is optional at creation — the roster can also be built up later via §15.10. `room_id` is nullable, per the type-then-assign model.

**Create — response `201`:**
```json
{
  "data": {
    "id": 512,
    "booking_code": "BK-000512",
    "customer_id": 118,
    "room_type_id": 3,
    "room_id": null,
    "check_in_date": "2026-08-10",
    "check_out_date": "2026-08-13",
    "status": "pending",
    "adults": 2,
    "children": 0,
    "rate_per_night": "45.00",
    "subtotal": "135.00",
    "tax_amount": "16.47",
    "discount_amount": "0.00",
    "total_amount": "151.47",
    "deposit_required": true,
    "deposit_amount": "45.44",
    "taxes": [
      { "tax_type": "accommodation_tax", "taxable_base": "135.00", "rate_applied": "2.00", "amount": "2.70" },
      { "tax_type": "vat", "taxable_base": "137.70", "rate_applied": "10.00", "amount": "13.77" }
    ],
    "guests": [
      { "id": 890, "full_name": "Sok Dara", "is_primary": true },
      { "id": 891, "full_name": "Chan Sophea", "is_primary": false }
    ],
    "created_at": "2026-07-24T09:15:00Z"
  }
}
```
Note the VAT line: its `taxable_base` (137.70) is the subtotal *plus* the accommodation tax, not the subtotal alone — this is `tax_types.calculation_order` in action, not a display quirk.

**Create — conflict response `409`** (another booking already holds the last room of this type for an overlapping range):
```json
{
  "message": "No rooms of this type are available for the selected dates.",
  "error_code": "ROOM_NOT_AVAILABLE"
}
```

**Check-in — request/response**, assigning a room at the moment of arrival:
```json
POST /api/v1/bookings/512/check-in
{ "room_id": 214 }
```
```json
{
  "data": {
    "id": 512,
    "status": "checked_in",
    "room_id": 214,
    "actual_check_in_at": "2026-08-10T07:32:00Z"
  }
}
```
If `room_id` belongs to a different room type than the booking, the response is `422`:
```json
{
  "message": "Room 105 is a Standard Single; this booking is for Deluxe Double.",
  "error_code": "ROOM_TYPE_MISMATCH"
}
```

### 15.12 Payments

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| POST | `/bookings/{id}/payments` | record-payments | the canonical create route — always in the context of a booking |
| GET | `/payments` | manage-bookings | flat, for accounting/reporting views; filter: payment_method_id, payment_provider_id, status, paid_at range |
| GET | `/payments/{id}` | manage-bookings | |

**There is no `PATCH` or `DELETE` on payments.** They're immutable financial records once created (`05_DATABASE_DESIGN.md` §5.3/§9) — a mistaken entry is corrected through the refunds workflow (§15.16), never by editing or deleting the original row. This is a deliberate absence, not an incomplete endpoint list.

**Create — USD via KHQR:**
```json
POST /api/v1/bookings/512/payments
{
  "payment_method_id": 2,
  "payment_provider_id": 1,
  "amount": 45.44,
  "reference_number": "KHQR-88213",
  "paid_at": "2026-07-24T09:20:00Z"
}
```
```json
{
  "data": {
    "id": 901,
    "booking_id": 512,
    "payment_method": "khqr",
    "payment_provider": "bakong",
    "amount": "45.44",
    "currency": "USD",
    "exchange_rate": "1.0000",
    "status": "completed",
    "reference_number": "KHQR-88213",
    "paid_at": "2026-07-24T09:20:00Z",
    "invoice": { "id": 733, "invoice_number": "INV-000733", "issued_at": "2026-07-24T09:20:01Z" }
  }
}
```
The invoice is generated server-side as a direct consequence of the payment and returned nested — there's no separate "now create the invoice" call, matching the 1:1 relationship in the schema.

**Create — Cash tendered in KHR.** The client sends what was physically handed over; the server computes the canonical USD `amount`, never the other way around — payment math is never trusted from the client:
```json
POST /api/v1/bookings/512/payments
{
  "payment_method_id": 1,
  "currency": "KHR",
  "amount_tendered": 186300,
  "exchange_rate": 4100
}
```
```json
{
  "data": {
    "id": 902,
    "booking_id": 512,
    "payment_method": "cash",
    "payment_provider": null,
    "amount": "45.44",
    "currency": "KHR",
    "exchange_rate": "4100.0000",
    "amount_tendered": "186300.00",
    "status": "completed",
    "paid_at": "2026-07-24T09:25:00Z"
  }
}
```

**Missing provider on a method that requires one — `422`:**
```json
{
  "message": "A payment provider is required for this payment method.",
  "error_code": "PROVIDER_REQUIRED",
  "errors": { "payment_provider_id": ["The payment provider field is required when payment method requires a provider."] }
}
```

### 15.13 Payment Methods

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/payment-methods` | record-payments | populates the payment-recording dropdown |
| PATCH | `/payment-methods/{id}` | manage-payment-providers | `is_active`, `config`, `sort_order` only |

No `POST`/`DELETE`. Methods are seeded (`cash`, `khqr`, `bank_transfer`) and fixed for v1 — a genuinely new method needs code to handle its behavior regardless of the database row (§5, and `05_DATABASE_DESIGN.md` §9.4), so it's a deploy, not an API call. `manage-payment-providers` doubles as the general "payment configuration" permission for both this module and §15.14, rather than two near-identical Admin-only permissions existing side by side.

### 15.14 Payment Providers

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/payment-providers` | record-payments | populates the provider dropdown |
| POST | `/payment-providers` | manage-payment-providers | |
| PATCH | `/payment-providers/{id}` | manage-payment-providers | |
| DELETE | `/payment-providers/{id}` | manage-payment-providers | `409` if referenced by historical payments — deactivate via `is_active` instead |

This is where the extensibility this table was built for (§9.3 of the schema doc) becomes real: adding a seventh provider is `POST /payment-providers`, live immediately, no deployment.

### 15.15 Invoices

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/invoices` | manage-bookings | filter: booking_id, issued_at range |
| GET | `/invoices/{id}` | manage-bookings | |
| GET | `/invoices/{id}/download` | manage-bookings | returns `application/pdf`, not JSON |

No `POST`/`PATCH`/`DELETE` — invoices are a system-generated side effect of creating a payment (§15.12), never created or edited directly by a client request.

### 15.16 Refunds

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/refunds` | manage-bookings | filter: booking_id, payment_id, status |
| POST | `/payments/{id}/refunds` | record-payments | creates as `status: "pending"` |
| GET | `/refunds/{id}` | manage-bookings | |
| POST | `/refunds/{id}/approve` | process-refunds | Manager+ only |
| POST | `/refunds/{id}/reject` | process-refunds | Manager+ only |

Creation and approval are deliberately separate steps requiring different permissions — whoever records a payment can *request* a refund, but completing one (money actually leaving) needs Manager-level sign-off. This mirrors ordinary internal financial controls and maps directly onto the existing permission split in §5, not a new concept invented for this module.

```json
POST /api/v1/refunds/210/approve
```
```json
{
  "data": {
    "id": 210,
    "payment_id": 902,
    "booking_id": 512,
    "amount": "45.44",
    "status": "completed",
    "processed_by": 7,
    "processed_at": "2026-07-25T03:10:00Z"
  }
}
```

### 15.17 Reviews

The only module with an unauthenticated write path, since customers have no accounts in v1 — worth reading carefully rather than assuming it follows the standard pattern.

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/reviews` | approve-reviews | staff view, all reviews regardless of approval; filter: is_approved, rating |
| GET | `/public/reviews` | none | approved reviews only — for a marketing page |
| POST | `/public/bookings/{booking_code}/reviews` | none | `throttle:public-write` (3/day/IP, §13) |
| POST | `/reviews/{id}/approve` | approve-reviews | |
| POST | `/reviews/{id}/reject` | approve-reviews | leaves `is_approved: false` permanently rather than deleting |

**Why `booking_code` and not a login:** a guest has no account to authenticate with, but they do have their booking reference from check-out — a non-sequential, low-guessability string that functions as a lightweight capability token scoped to exactly one stay. This is why it lives under the explicit `/public` namespace (§4) rather than as an auth-exempt route mixed into the regular route file, and why its rate limit (3/day/IP) is far stricter than anything else in this document — it's the one place an anonymous request can write to the database at all, and it's treated with a correspondingly different threat model.

```json
POST /api/v1/public/bookings/BK-000512/reviews
{
  "rating": 5,
  "comment": "Great stay, friendly staff."
}
```
```json
{
  "data": {
    "id": 340,
    "rating": 5,
    "comment": "Great stay, friendly staff.",
    "is_approved": false,
    "created_at": "2026-08-14T02:00:00Z"
  }
}
```
`404` if the booking code doesn't exist or hasn't reached `checked_out` yet — reviews can't be left for a stay that hasn't happened.

### 15.18 Reports

Read-only, date-parameterized.

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/reports/daily-revenue` | view-reports-daily | `?date=` |
| GET | `/reports/monthly-revenue` | view-reports | `?month=&year=` |
| GET | `/reports/occupancy` | view-reports | `?from=&to=` |
| GET | `/reports/bookings` | view-reports | `?from=&to=&status=` |
| GET | `/reports/customers` | view-reports | repeat-guest / revenue-by-customer |

Every report endpoint accepts `?format=csv` as an alternative to the default JSON, returning `text/csv` for direct spreadsheet export — a small addition over the bare minimum, but a genuinely expected one for anything labeled a "report."

### 15.19 Settings

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| GET | `/settings` | any authenticated user | every role needs to read hotel info, check-in/out times, currency |
| PATCH | `/settings` | manage-settings | Admin only |

No `POST` (a second settings row can't meaningfully exist — `05_DATABASE_DESIGN.md` enforces this as a single row) and no `DELETE`.

## 16. Appendix — Business Error Code Registry

Every custom `error_code` used anywhere in this document, in one place:

| error_code | HTTP | Fires when |
|---|---|---|
| `ROOM_NOT_AVAILABLE` | 409 | Booking or room_block overlap on the requested room/type + dates |
| `INVALID_STATUS_TRANSITION` | 409 | e.g. checking in an already-cancelled or already-checked-out booking |
| `OVERPAYMENT` | 409 | Sum of payments would exceed `total_amount` without an explicit override |
| `ROOM_TYPE_MISMATCH` | 422 | Assigned `room_id`'s type doesn't match the booking's `room_type_id` |
| `PRIMARY_GUEST_REQUIRED` | 422 | A booking would be left with zero, or more than one, `is_primary` guest |
| `PROVIDER_REQUIRED` | 422 | `payment_provider_id` omitted when the chosen method's `requires_provider` is true |
| `DEPOSIT_EXCEEDS_TOTAL` | 422 | `deposit_amount` greater than `total_amount` |

409 vs 422 follows §11: state conflicts get 409, input that's simply invalid regardless of timing gets 422. Every code here maps to a rule named explicitly in `05_DATABASE_DESIGN.md` §6.2 — nothing in this table is a new rule invented at the API layer; this is that same rule set given an HTTP-shaped contract.
