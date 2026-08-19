# 09 — Coding Standards

**Project:** Hotel Management System
**Scope:** Mandatory development standards for Laravel 10 + React 18 + Tailwind CSS + MySQL
**Depends on:** `05_DATABASE_DESIGN.md`, `06_API_STANDARDS.md`, `07_UI_DESIGN_SYSTEM.md`, `08_COMPONENT_LIBRARY.md` — this document governs *how* code is written; those four govern *what* gets built. Where a rule below would contradict any of them, those documents win; this one doesn't re-decide settled architecture.
**Status:** Specification only — no implementation code in this document, by design

## 1. Overview

Every rule in this document is calibrated against one constraint that overrides generic "best practice": a three-week build. A standard that couldn't realistically survive contact with that timeline isn't a standard, it's a wish — and a coding standards document nobody can actually follow is worse than none, because it trains a team to ignore the whole document, including the parts that matter. So where a textbook-complete version of a practice exists, this document names the pragmatic subset that's actually achievable and says so explicitly, rather than either pretending the full version is realistic or quietly watering it down without saying which corners were cut.

Every rule here is also **enforceable**, not just written down. A style rule with no linter behind it is a suggestion; a testing rule with no CI gate behind it is a hope. Wherever a rule can be backed by a tool — Pint, ESLint, `Model::preventLazyLoading()`, a CI check — that tool is named specifically, because that's the difference between a rule the team follows and a rule the team remembers to follow when they feel like it.

## 2. General Principles

These aren't abstract — each one is stated the way it actually applies to this codebase, with a real decision from this project's own documentation as the concrete example.

**Clean Architecture.** One direction of dependency, always: `Route → Controller → FormRequest (input validation) → Service (business logic) → Model (persistence) → Resource (serialization) → Response`. A Controller never contains business logic; a Model never contains HTTP concerns; a Resource never computes a business value it didn't receive already-computed. This isn't decoration — it's what makes `05_DATABASE_DESIGN.md` §6.2's business rules (booking overlap, room-type consistency) have exactly one home in the codebase (the relevant Service) instead of being re-implemented, slightly differently, everywhere they're needed.

**SOLID — applied selectively, not dogmatically.** Two of the five letters do real work on a project this size: **Single Responsibility** (a `BookingService` handles booking logic and nothing else — sending a confirmation email is a different concern, handled by a listener, §3.11) and **Dependency Inversion**, applied only where it earns its cost (the payment gateway integration point genuinely benefits from an interface behind it, since providers vary; a plain Eloquent model getter does not). Wrapping every class in an interface "in case we need to swap it later" is not SOLID discipline, it's ceremony — SOLID exists to manage complexity in large, long-lived codebases, and applying it everywhere on a three-week build spends time managing complexity the project doesn't have yet.

**DRY — with an explicit brake.** Business logic that's computed once should live in exactly one place: tax calculation, price locking, and the availability-overlap check each have a single canonical implementation, called everywhere they're needed, never re-derived per caller. But don't abstract two callers that merely *look* similar today — use the rule of three: wait for a genuine third occurrence before extracting a shared abstraction. Premature DRY is its own form of technical debt, and it's harder to undo than a small amount of duplication is to tolerate.

**KISS.** Prefer the boring solution that's obviously correct over the clever one that's marginally more elegant. This project already has a concrete example on record: `booking_code`/`invoice_number` are derived from each row's own auto-increment `id` rather than a dedicated sequence-counter table, specifically because it avoided introducing a new source of write contention to solve a problem InnoDB's auto-increment already solves safely (`05_DATABASE_DESIGN.md` §9.9). That's the standard to hold every other design decision to.

**YAGNI.** `05_DATABASE_DESIGN.md` §12 names what's deliberately out of scope — seasonal pricing, housekeeping assignment, multi-property support. That fence applies to code, not just schema: don't build a generic, pluggable "pricing strategy" system because seasonal pricing *might* be wanted later. Build the flat-rate calculation that's actually needed now. Extensibility that isn't load-bearing today is a cost paid today for a benefit that may never arrive.

**Separation of Concerns.** The backend/frontend boundary is the versioned JSON contract in `06_API_STANDARDS.md` — nothing crosses it except that. React components never contain Laravel-specific assumptions; Laravel controllers never format data with the frontend's rendering in mind. Within the frontend, presentational components (`08_COMPONENT_LIBRARY.md`) never fetch data directly — that's what the hooks layer (§4.6) is for.

## 3. Laravel Standards

### 3.1 PSR-12

Enforced by **Laravel Pint** (Laravel 10's built-in formatter, PSR-12 by default, zero-config) run as a CI gate on every pull request and recommended as a pre-commit hook locally. "Follow PSR-12" is not, by itself, an enforceable rule — a tool that fails the build on violation is. New Service and Action classes declare `strict_types=1`; this isn't retrofitted onto Laravel's own framework-generated files, where it isn't worth the churn.

### 3.2 Folder Organization

Extends Laravel's standard `app/` structure with the layers this project actually uses:

```
app/
  Http/
    Controllers/Api/V1/   Thin controllers, one per resource, matching 06's route groups
    Requests/             One Form Request per write endpoint — mandatory, see §3.6
    Resources/            One Resource per model exposed via the API
    Middleware/
  Models/
  Services/               Business logic — see §3.7
  Policies/                Object-level authorization — see §3.9
  Events/  Listeners/     Decoupled, non-critical side effects only — see §3.11
  Jobs/                   Queued, fire-and-forget work only — see §3.12
  Exceptions/             Domain exceptions mapped to 06_API_STANDARDS.md §16's error codes
  Providers/
```

No `Repositories/` directory by default — see §3.8 for the one case where a targeted exception is justified.

### 3.3 Naming Conventions

| Element | Convention | Example |
|---|---|---|
| Model | Singular PascalCase | `Booking`, `RoomType` |
| Controller | PascalCase + `Controller` | `BookingController` |
| Form Request | PascalCase + action + `Request` | `StoreBookingRequest`, `CheckInBookingRequest` |
| Service | PascalCase + `Service` | `BookingService` |
| Policy | PascalCase + `Policy` | `PaymentPolicy` |
| Resource | PascalCase + `Resource` | `BookingResource` |
| Custom exception | PascalCase + `Exception`, one per `error_code` | `RoomNotAvailableException` |
| Routes | kebab-case, versioned | already fixed by `06_API_STANDARDS.md` §3 — not re-decided here |

### 3.4 Models

- `$fillable` declared explicitly on every model — `$guarded = []` is never used. This isn't a style preference; an empty `$guarded` disables Laravel's mass-assignment protection entirely, and it's exactly the security anti-pattern `06_API_STANDARDS.md` §14 rules out.
- `$hidden` on every field that must never serialize — `password`, `remember_token` — so no Resource has to remember to strip them (`06_API_STANDARDS.md` §7).
- `$casts` for every typed attribute: decimals cast as `decimal:2` for money, dates as `date`/`datetime`, and status columns cast to a PHP backed enum matching the `CHECK` constraint's allowed values exactly (`05_DATABASE_DESIGN.md` §6.1) — the enum is the single source of truth for valid values in code, not a string compared against a magic literal somewhere in a controller.
- Relationships and query scopes only. No business logic on a Model beyond that — a Model answers "what data do I have and how do I relate to other data," never "should this booking be allowed."

### 3.5 Controllers

- Every controller method does exactly three things, in order: validate (delegated entirely to a Form Request, §3.6), call a Service method, return a Resource. Nothing else.
- One method per REST action (`index`/`store`/`show`/`update`/`destroy`) plus one per custom action, matching `06_API_STANDARDS.md`'s action-endpoint convention exactly (`checkIn`, `checkOut`, `cancel`).
- Implicit route-model binding (`{booking}` in the route resolves straight to a `Booking` instance) is the default — no controller method manually calls `Booking::findOrFail($id)` when Laravel already does it at the routing layer.
- No direct business-logic queries in a controller. A controller calling `Booking::where(...)->count()` to check availability is a controller that's grown a Service inside itself.

### 3.6 Form Requests

Every write endpoint (`POST`/`PATCH`) validates through a dedicated Form Request — already mandatory per `06_API_STANDARDS.md` §10, restated here as a hard rule, not re-derived. `authorize()` returns `true` by default, since coarse permission checks already happen at the route-middleware layer (§3.10); it's only overridden to call a Policy when a request needs *object-level* authorization beyond the route-level permission — e.g. checking the specific booking being cancelled, not just "can this role cancel bookings in general." This is where `06_API_STANDARDS.md` §5's two-layer RBAC model (middleware = coarse, Policy = fine) actually gets invoked in code.

### 3.7 Services

- One Service per domain aggregate — `BookingService`, `PaymentService`, `RefundService` — never one general-purpose `AppService` everything gets dumped into.
- This is where the business rules named in `05_DATABASE_DESIGN.md` §6.2 and `06_API_STANDARDS.md` §16 actually live in code: `BookingService::create()` is where the overlap check, room-type consistency check, and tax calculation happen, inside a single database transaction (§3.13).
- Services return Models or plain DTOs, never Resources — a Resource is an HTTP-layer concern, and a Service that constructs one has quietly taken on knowledge of the HTTP layer it shouldn't have.
- Services throw domain exceptions (§3.14) on business rule failures. A Service never returns an HTTP status code or constructs a JSON error response itself.

### 3.8 Repositories — only where justified

No generic Repository-per-model layer. Eloquent models already are the data-access abstraction for this project; wrapping every one in a `BookingRepository` that just forwards to Eloquent underneath adds a layer with no behavior of its own — pure ceremony, and exactly the kind of premature abstraction §2's DRY discussion warns against (a Repository interface exists to make swapping the underlying data store possible, and that's not a realistic near-term need here).

**The one justified exception:** a genuinely complex, *reused* query — not a full CRUD wrapper, a specific query. The room-availability overlap check appears in booking creation, availability search, and check-in room assignment (three real, current callers, clearing the rule-of-three bar from §2). That belongs in a small, focused class (an `AvailabilityChecker` or an Eloquent query scope), not duplicated three times, and not wrapped in a generic Repository pattern it doesn't need.

### 3.9 API Resources

Mandatory on every response, per `06_API_STANDARDS.md` §7 — restated, not re-derived. Additional standards specific to this document:
- Resources are "dumb": they format data they're handed, they never compute a business value (a Resource formats `total_amount`, it doesn't calculate it).
- Relationships are included via `whenLoaded()`, never by triggering a fresh query from inside the Resource — this is the concrete mechanism that keeps Resources from becoming an N+1 source (§7.1).
- Paginated collections use Laravel's native Resource Collection output — the exact `data`/`links`/`meta` shape already frozen in `06_API_STANDARDS.md` §7, never a hand-rolled pagination wrapper.

### 3.10 Policies

One Policy per model that needs authorization beyond what route-level permission middleware already covers — the fine-grained half of `06_API_STANDARDS.md` §5's two-layer model (a Receptionist can generally record payments; a specific payment's refund-eligibility might still need an object-level check). Registered via Laravel's naming-convention auto-discovery (`{Model}Policy`) rather than manual registration, to avoid a growing list of boilerplate bindings that's easy to forget to update.

### 3.11 Events & Listeners

Used for side effects that are **not required for the triggering action's correctness** — and only those. The dividing line is atomicity: if the side effect must be guaranteed to happen alongside the action (invoice generation on payment, per `06_API_STANDARDS.md` §15.12's "generated server-side as a direct consequence of the payment"), it's a direct, synchronous call inside the same Service method and the same transaction — not an event, because an event/listener that fails or is deferred could leave a payment permanently without its invoice, which is exactly the guarantee that endpoint exists to make.

What *does* belong in an event: genuinely optional, non-critical notifications (FR-50's in-app notifications for new bookings, today's check-ins, payments received) — if a notification listener fails, no booking or payment should roll back because of it. That's the actual test for "should this be an event": would it be acceptable for this to fail silently without affecting the main operation? If no, it's a direct call. If yes, it's a listener.

### 3.12 Queued Jobs

Outbound email (password reset, `06_API_STANDARDS.md` §4) is always queued — a synchronous SMTP call blocking an HTTP response is a real latency and reliability risk regardless of project size, and Laravel makes this nearly free to do correctly. For a three-week build, the `database` queue driver is the right choice over standing up Redis purely for this — it needs no new infrastructure and is entirely sufficient at this system's volume. PDF invoice generation (`06_API_STANDARDS.md` §15.15) is **not** queued — it's requested on-demand and fast enough that synchronous generation is simpler and gives a better user experience than a queue-and-poll pattern would for a single-page document.

Nothing on the critical booking/payment transaction path is ever queued, for the same atomicity reason as §3.11.

### 3.13 Database Transactions

Non-negotiable, per `05_DATABASE_DESIGN.md`'s own stated reliability requirement — restated here as the concrete mechanism: `DB::transaction()` wraps, at minimum:
- **Booking creation** — the booking row, `booking_taxes` rows, and `booking_guests` rows insert atomically; a failure partway through never leaves a booking without its tax breakdown.
- **Check-in / check-out** — the booking status update and the room status update happen together; a room is never left `occupied` with no corresponding `checked_in` booking, or vice versa.
- **Payment recording** — the payment insert and its invoice insert happen together (§3.11's atomicity point, made concrete).
- **Refund approval** — the refund status update happens atomically with any downstream booking balance adjustment.

**The booking-overlap check is performed inside this same transaction, with `lockForUpdate()` on the candidate room's existing bookings before the insert.** This is the actual Laravel mechanism behind `05_DATABASE_DESIGN.md` §6.2's "enforced at the application layer, with row locking" note and Risk R3 from the original project scoping — without the row lock, two simultaneous requests can both pass the overlap check before either commits, and the double-booking the entire schema was designed to prevent happens anyway. This is the single most safety-critical line item in this whole document.

### 3.14 Exception Handling

Each business rule violation gets its own exception class, one per `error_code` in `06_API_STANDARDS.md` §16 — `RoomNotAvailableException`, `PrimaryGuestRequiredException`, and so on. Services throw them; they never construct a response. The application's exception handler is the single place that renders each exception class into the exact JSON shape and HTTP status (`409` vs `422`, per §11 of the API doc) already specified there — meaning the mapping from "a rule fired" to "the HTTP contract" exists in exactly one place, not scattered across every controller that might hit that rule.

### 3.15 Logging

Laravel's own logging (Monolog) is for technical/operational events — errors, warnings, unexpected states. It is a different system from Spatie Activitylog (`05_DATABASE_DESIGN.md`'s `activity_log` table), which is the structured, queryable *business* audit trail (who did what, to which record, when) — don't route business-audit concerns through `Log::info()` calls that Activitylog already handles properly. Financial actions (payments recorded, refunds processed) log to a dedicated channel, separate from general application noise, so an audit review isn't wading through routine request logs to find them. Never logged, under any channel: passwords, tokens, full payment credentials — the same rule as `06_API_STANDARDS.md` §14, restated because a logging statement is an easy place for this to leak by accident.

### 3.16 Validation

Form Requests are the only validation surface (§3.6, restated from `06_API_STANDARDS.md` §10). Where a validation rule repeats across more than one Form Request — a "valid date range" check used in both booking creation and availability search — it's extracted into a custom `Rule` class, not copy-pasted. DRY (§2) applied to validation specifically, not just to business logic.

### 3.17 Route Conventions

Already fixed by `06_API_STANDARDS.md` §2–3 — versioned, kebab-case, nested only where the child has no independent meaning. `Route::apiResource()` is used wherever the full CRUD set genuinely applies; custom actions (`check-in`, `cancel`, `approve`) are explicit route definitions, matching the API doc's action-endpoint convention exactly. Routes are grouped by version and middleware stack (`auth:sanctum`, the relevant `permission:` gate) in `routes/api.php` — never a middleware check duplicated inline inside a controller method that the route group already handles.

## 4. React Standards

### 4.1 Functional Components Only

No class components, anywhere, full stop — React 18 plus hooks makes this an easy, uncontroversial rule to hold to consistently across a team, and consistency here is worth more than any edge-case argument for a class component.

### 4.2 Hooks

Rules of Hooks (top-level calls only, no conditional hooks) enforced by the `eslint-plugin-react-hooks` `rules-of-hooks` and `exhaustive-deps` rules in CI — not left to code review to catch by eye. `useMemo`/`useCallback` are used for a *measured* reason (an expensive computation, or preventing a genuinely expensive child re-render) — not applied reflexively to every value and function as a default habit. Memoizing something that didn't need it isn't free: it's additional code the next person has to read and be sure is still correct, for a performance benefit that was never confirmed to exist. This is §2's KISS/YAGNI principles applied to hook usage specifically.

### 4.3 Component Composition

Governed entirely by `08_COMPONENT_LIBRARY.md` §4 — presentational components never fetch data, compound components for anything with real internal structure, `cva` for variant management. Not re-derived here.

### 4.4 State Management Strategy

Three kinds of state, three different tools — the decision is made by asking which kind a given piece of state is, not by defaulting to one tool for everything:

| Kind of state | Tool | Example |
|---|---|---|
| Server data — owned by the API, cached locally | React Query (§4.7) | Bookings, customers, room availability |
| Local UI state — ephemeral, scoped to one part of the tree | `useState` | Is this modal open, current form draft values |
| Small, slow-changing, needed across a distant part of the tree | Context (§4.6) | Current authenticated user and permissions |

**No global client-state library (Redux, Zustand, or similar) is used in this project.** Nearly everything that would typically motivate one is actually server state, and React Query already owns that; the genuine UI-state needs remaining are small enough that Context and `useState` cover them without adding a fourth state-management concept for the team to reason about. Reaching for a global store here would be solving a problem this project mostly doesn't have.

### 4.5 Folder Structure

Fixed by `08_COMPONENT_LIBRARY.md` §3 — `components/ui/`, `components/layout/`, `features/[domain]/components/` + `features/[domain]/hooks/`, top-level `hooks/` for genuinely cross-cutting hooks only, `lib/` for the API client and formatters. This document doesn't introduce a second structure; every new file has exactly one correct home, decided by the test already stated there.

### 4.6 Custom Hooks

- Named `use` + PascalCase (`useBookings`, `useCreateBooking`), living in `features/[domain]/hooks/` unless genuinely cross-cutting.
- One hook per API concern: a list-with-filters hook, a single-record hook, and one mutation hook per write action — each wrapping React Query underneath (§4.7).
- Mutation hooks are where `06_API_STANDARDS.md` §16's `error_code` values get normalized into a shape components can consume directly, mirroring the backend's own layering: just as a Service is the one place a business rule is implemented, a mutation hook is the one place its corresponding frontend error-handling is implemented — not re-parsed inside every component that happens to call it.
- **The API client (`lib/`) is the single transformation boundary between the API's snake_case contract (`06_API_STANDARDS.md` §3) and this library's camelCase props (`08_COMPONENT_LIBRARY.md` §2).** Every response is converted from snake_case to camelCase in exactly one place, before it reaches any hook. No hook and no component ever performs this conversion itself — a boundary implemented in more than one place isn't a boundary, and both existing conventions stay correct on their own side of it.
- Context (`AuthContext` for the current user/permissions; a toast-dispatch context) is used sparingly and deliberately — never as a general-purpose global-state dumping ground for things that would otherwise be `useState` or a React Query cache entry. If a value doesn't need to cross a genuinely distant part of the tree, it doesn't need Context.

### 4.7 React Query

The default tool for all server data. Query keys are structured and hierarchical (`['bookings', filters]`, `['booking', id]`), so a targeted cache invalidation is possible after a mutation — creating a booking invalidates `['bookings']`, not the entire cache. Mutations invalidate their related query keys on success as standard practice, not an afterthought added when stale data is noticed in testing.

### 4.8 Error Boundaries

`ErrorBoundary` and `AsyncBoundary` are defined in `08_COMPONENT_LIBRARY.md` §16 — placed at the route level, wrapping each page individually, so a render error in one page's tree shows that page's fallback rather than blanking the entire application.

### 4.9 Lazy Loading & Code Splitting

Every route is its own code-split chunk via `React.lazy()` + `Suspense` — a user opening the Bookings page doesn't download the Reports page's code (including Chart.js, which is pulled in only by the Dashboard and Reports routes that actually render charts, not the main bundle). This is the concrete mechanism behind the performance goal in §7.6; the "why" lives there, the "how" lives here.

## 5. Tailwind Standards

### 5.1 Utility-First Rules

Utility classes are written directly in JSX for one-off styling. `@apply` is **not** used to recreate component-style CSS classes — that's fighting the utility-first model rather than using it. The actual rule for "this combination of utilities keeps showing up": if it repeats three or more times (the same rule-of-three from §2), it becomes a React component with its variants managed via `cva` (§5.2), living in `08_COMPONENT_LIBRARY.md`'s inventory — not a new `@apply`'d class. This is the concrete reason the component library exists at all: it's where repeated utility combinations go, instead of into CSS.

### 5.2 CVA Usage

Per `08_COMPONENT_LIBRARY.md` §4 — one `cva()` call per component, co-located in that component's own file, never a separate shared "variants" file that drifts out of sync with the components it describes. Variant axes and values match the documented `Props` table for that component exactly (`Button`'s `cva` variants are `primary | secondary | ghost | danger`, not a fifth value invented at implementation time that the design system never specified).

### 5.3 Class Ordering

Enforced automatically by `prettier-plugin-tailwindcss` on save/commit — not a manually-applied convention anyone has to remember. Consistent class order across the codebase makes diffs smaller and makes two similar components easier to compare at a glance; a tool guaranteeing that is worth the two-minute setup cost.

### 5.4 Responsive Rules

Mobile-first, matching Tailwind's own default paradigm: unprefixed utilities target the smallest screen, `sm:`/`md:`/`lg:` prefixes layer on overrides for larger viewports. Breakpoint values are exactly the ones already fixed in `07_UI_DESIGN_SYSTEM.md` §21 — no new breakpoint scale is introduced here.

## 6. TypeScript / JavaScript Conventions

The frontend is JavaScript, per `Project_Context.md`'s stated stack — this isn't revisited here, but it isn't left unaddressed either.

**Current convention (JavaScript):**
- **PropTypes** (the `prop-types` package) on every component in `08_COMPONENT_LIBRARY.md`'s inventory — 58 reused components with undocumented, unchecked prop shapes is a real cost even without full TypeScript; PropTypes gets runtime validation and self-documentation at a fraction of a migration's cost. One-off page components that compose the library don't need this same rigor — the value is concentrated in the reused layer, same logic as this document's "full treatment where complexity lives" pattern throughout.
- JSDoc comments on non-trivial function signatures in `lib/` and `hooks/` (parameter and return shapes) — anywhere a reader would otherwise have to trace into the function body to know what it expects or returns.

**Migration path, if TypeScript is adopted later — not required now, defined so it isn't a scramble if the decision changes:**
1. Enable `allowJs` + `checkJs` in a `tsconfig.json` first, *before* renaming a single file — this gets baseline type-checking against JSDoc annotations on the existing `.js` files with zero file churn, and surfaces how much work a full migration would actually be.
2. Migrate file-by-file, starting with `lib/` (smallest surface, highest reuse, most valuable to get typed first) and `hooks/`, then `components/ui/` (58 components, but each one's prop shape is already documented in `08_COMPONENT_LIBRARY.md`, which becomes the migration's source of truth rather than something to reverse-engineer from usage).
3. `features/*/components/` last — the most numerous files, but each one individually lower-value to convert first since they're consumed by fewer other files.
4. JavaScript and TypeScript files coexist throughout — this is a gradual conversion, never a big-bang rewrite blocking other work.

## 7. Git Workflow

### 7.1 Branch Naming

`type/short-description` — `feature/booking-creation`, `fix/room-status-race-condition`, `chore/update-dependencies`. Simple enough to enforce with a branch-name regex in CI if it ever needs enforcing beyond convention.

### 7.2 Commit Message Convention

Conventional Commits — `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`. Standard, tool-supported (changelog generation, commit linting), and no heavier than a three-week team can sustain.

### 7.3 Pull Request Checklist

Author's own check before requesting review — short enough to actually get followed:
- [ ] Linked to the requirement/task it implements
- [ ] Pint / ESLint pass (CI-enforced — this box exists as a confirmation, not the actual gate)
- [ ] New or changed business logic has the test coverage §8 requires
- [ ] Migrations included if the schema changed, and match `05_DATABASE_DESIGN.md` exactly
- [ ] No secrets or credentials in the diff
- [ ] Self-reviewed the full diff before requesting review

### 7.4 Code Review Checklist

The reviewer's job is distinct from the author's — partly to catch drift from the architecture documents, which an author deep in one feature is the wrong person to self-audit:
- [ ] Matches `05`–`08`'s architecture — right layer, right folder, no new pattern invented where an existing one already covers this
- [ ] Business rules from `05_DATABASE_DESIGN.md` §6.2 / `06_API_STANDARDS.md` §16 implemented correctly where relevant, not approximated
- [ ] No N+1 query risk introduced (§9.1)
- [ ] No missing authorization check (route middleware *and* Policy, where a Policy is warranted)
- [ ] The diff is scoped to one concern — not a feature bundled with an unrelated refactor that makes the actual change harder to review

## 8. Testing Standards

Full coverage isn't realistic in three weeks and isn't the goal — this restates the priority already set in the project's own non-functional requirements, now with the structure to act on it. Test effort is spent where a bug is expensive, not spread evenly across code where a bug is cheap to notice and fix.

### 8.1 Unit Tests

Target: Service methods with real business logic — `BookingService`'s overlap and tax calculation, `PaymentService`'s currency conversion. **Non-negotiable, regardless of time pressure:** the booking-overlap check and the price/tax calculation logic. A Service method that's a thin wrapper around `Model::create($data)` with no logic of its own isn't worth a dedicated unit test — that's testing Eloquent, not this codebase.

### 8.2 Feature Tests

Laravel's HTTP-level tests, hitting real routes against a real (test) database. Target: the critical paths end to end — booking creation including the `409 ROOM_NOT_AVAILABLE` case, check-in/check-out status transitions, payment recording including its atomic invoice generation (§3.13), refund approval. Simple CRUD on low-stakes reference data (Amenities, Payment Providers) gets lighter coverage — a bug there is cheap to spot and cheap to fix; the time saved is better spent on the paths where a bug means a double-booked room or a wrong invoice.

### 8.3 API (Contract) Tests

In Laravel specifically, Feature Tests already *are* API tests — there's no separate framework-level category. What's worth calling out as its own concern is **contract testing**: asserting the exact JSON shape (envelope, field names, `error_code` values) matches `06_API_STANDARDS.md` precisely, not just that the status code is right. A Feature Test can confirm a booking was created correctly while still returning a response shape the frontend doesn't expect — contract assertions catch that class of bug specifically.

### 8.4 Component Tests

**Vitest** (pairs directly with Vite, per the stated stack) + **React Testing Library** (behavior-focused — what a user sees and does, not implementation detail). Target: the components with genuine logic — `GuestRosterEditor`'s single-primary enforcement, `CurrencyAmountInput`'s computed preview, `PaymentMethodProviderSelect`'s conditional provider requirement (`08_COMPONENT_LIBRARY.md` §12/§14) — the same components that earned full documentation treatment in that document earn test coverage here, for the same reason: that's where the real behavior lives. A purely presentational component (`Card`, `Avatar`) rendering its props correctly is not worth a dedicated test.

## 9. Performance Standards

### 9.1 Database Queries, Eager Loading & N+1 Prevention

Any endpoint whose Resource includes relationship data eager-loads it via `with()` — a `BookingResource` that includes the customer's name means the controller called `Booking::with('customer')`, never a customer lookup firing once per row inside a loop. This is enforced, not just requested: `Model::preventLazyLoading()` is enabled in local and testing environments (a genuine, specific Laravel 10 capability), which throws immediately the moment lazy-loading occurs — turning an N+1 query from a slow production endpoint discovered later into a failed test discovered immediately. This is the single most effective, lowest-effort performance rule available to this project, and it's a one-line service-provider call, not a process anyone has to remember to follow.

### 9.2 Caching

Cached: reference/lookup data that's read constantly and written rarely — `payment_methods`, `payment_providers`, `tax_types`, `settings`, `amenities`. Simple key-based caching via Laravel's cache facade, invalidated on write.

**Not cached, deliberately:** room availability, booking lists, anything the overlap-prevention system (`05_DATABASE_DESIGN.md` §6.2) depends on being current. Serving a stale "available" answer for a room that's actually just been booked isn't a performance bug, it's a correctness bug that undermines the one guarantee this entire schema was built around — the caching layer never gets to be the reason a double-booking happens.

### 9.3 Image Optimization

Room and gallery images are resized/optimized server-side on upload — never stored and served exactly as the client uploaded them (up to the 5MB ceiling in `06_API_STANDARDS.md` §12). The frontend requests appropriately-sized images per context: a `RoomStatusTile` popover doesn't load the same file a full gallery lightbox does.

### 9.4 Code Splitting

Covered mechanically in §4.9 — the performance case for it: this system is used from front-desk hardware and network conditions this project doesn't get to choose, and every route that isn't the one currently open shouldn't cost anything on first load.

## 10. Security Standards

Authentication, authorization, and CSRF are fully specified in `06_API_STANDARDS.md` §4/§5/§14 — this document doesn't re-derive them, it holds code to implementing them exactly as specified there. What follows is what's specifically new at the coding-standards level: what code review checks for, not what the API contract already states.

### 10.1 XSS

React escapes rendered content by default — this handles most of the surface automatically. The actual risk is `dangerouslySetInnerHTML`, which is **never used in this codebase** without an explicit sanitization step (e.g. DOMPurify) and a specific sign-off in code review — not a blanket "avoid it," a hard rule with no silent exceptions.

### 10.2 SQL Injection

Eloquent's parameterized query builder is the default and covers nearly everything this project needs. Raw queries (`DB::raw()`, `whereRaw()`) require a code comment explaining specifically why the query builder couldn't express the query — typically a complex reporting aggregate — and must never interpolate user input directly into the raw string, full stop.

### 10.3 File Upload Validation

Per `06_API_STANDARDS.md` §12 — server-side validation checks actual file content, not the client-reported `Content-Type` header (which is trivially spoofable). Laravel's `mimes:` validation rule does content-sniffing, not extension-matching, and that's the mechanism relied on here specifically, not a weaker check that happens to look similar.

### 10.4 Secrets Management

All secrets — database credentials, mail credentials, any future payment-provider API keys — live in `.env`, which is never committed (`.gitignore`'d, checked in CI). `.env.example` is checked in, listing every required key with no real values, so a new environment setup doesn't require reverse-engineering what's needed from the codebase. This directly extends a decision already made in `05_DATABASE_DESIGN.md`: `payment_methods.config` and `payment_providers.config` are explicitly non-secret, display-only JSON (a merchant display name, not an API key) — actual credentials for a real Bakong/ABA/etc. integration belong in `.env`/application config, never in that column, and never hardcoded anywhere in the codebase.

## 11. Documentation Standards

### 11.1 PHPDoc Usage

Required on every Service method — that's where a business rule's *reasoning* lives, and reasoning isn't visible in the code itself the way behavior is (why VAT is calculated on subtotal-plus-accommodation-tax rather than subtotal alone isn't obvious from reading the arithmetic; it's obvious from one line pointing at where that's decided). Not required on simple Eloquent accessors or straightforward CRUD methods, where the code already reads as its own documentation and a mandated docblock would be three lines restating the method signature in prose.

### 11.2 Inline Comments

Comments explain **why**, not **what**. Code that needs a comment to explain what it does is usually better served by clearer naming than by a comment — the comment is a signal to rename, not a substitute for renaming. A comment earns its place when it captures a non-obvious business reason a reader can't get from the code alone:

```
// VAT is calculated on subtotal + accommodation tax, not subtotal alone —
// see 05_DATABASE_DESIGN.md §9.7 for the compounding tax rule.
```

That's a comment worth having. `// increment counter` above `$i++` is not.

### 11.3 README Updates

The README stays a "how to run this locally" document — environment setup, install steps, how to run tests. It links to `docs/05`–`09` for architecture rather than re-explaining any of it inline. Documentation that exists in two places drifts; keeping the README narrow and the `docs/` folder authoritative means there's exactly one place to keep current, not two.

## 12. Definition of Done

A piece of work is done when every applicable item below is true — not aspirational per-project goals, a checklist a reviewer can actually apply:

- [ ] Pint (backend) and ESLint (frontend) pass in CI
- [ ] Business logic has the test coverage §8 requires for its category — non-negotiable for booking-overlap and pricing/tax logic specifically
- [ ] No lazy-loading violations (`Model::preventLazyLoading()` passes locally, §9.1)
- [ ] API responses match `06_API_STANDARDS.md` exactly — envelope shape, status codes, `error_code` values where applicable
- [ ] UI uses `07_UI_DESIGN_SYSTEM.md` tokens and `08_COMPONENT_LIBRARY.md` components — no one-off styling that duplicates a component the library already defines
- [ ] Accessibility basics from `07_UI_DESIGN_SYSTEM.md` §22 are met for any new interactive element (keyboard reachable, labeled, focus-visible)
- [ ] No secrets in the diff; new required config keys are added to `.env.example`
- [ ] PR checklist (§7.3) and code review checklist (§7.4) both satisfied
- [ ] New Service methods have the PHPDoc §11.1 requires

Work that doesn't clear every applicable line isn't blocked forever — it's shipped with the gap named explicitly (a follow-up task, a comment, a note in the PR) rather than silently. The standard this document holds the team to is honesty about what's finished and what isn't, not an unbroken record of every box checked on every single change.
