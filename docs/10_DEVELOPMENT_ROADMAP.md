# 10 — Development Roadmap

**Project:** Hotel Management System
**Timeline:** 3 weeks (15 working days), assumed solo or small (2-person) team per the original project scoping — this document optimizes for that reality, not a larger team's pace
**Depends on:** `05`–`09` (frozen architecture, API contract, design system, component library, coding standards) — this roadmap sequences building what those documents already specify; it doesn't design anything new
**Optimizes for:** a stable, production-quality MVP that survives a live presentation — not maximum feature count

## 1. Overview

**One deliberate change from the order given, worth stating up front rather than silently applying:** the requested order was Project Setup → Authentication & RBAC → Database Migrations → Seeders → ... This roadmap runs Migrations and Seeders *before* Authentication & RBAC. The reason is a plain dependency fact, not a preference: Sanctum's session handling and Spatie's role/permission tables are themselves database tables — there's no way to build working login before the schema that login depends on exists. The fix is small (items 2–4 are reordered to 3, 4, 2) and every other item stays exactly where it was given.

This roadmap operationalizes the Week 1 / Week 2 / Week 3 split first proposed when this project's scope was originally reviewed, now turned into actual days, dependencies, and checkpoints. Where the original priority tiers (Must / Should / Could) matter to how a slipping schedule gets handled, they're carried forward explicitly rather than re-litigated — this document manages the calendar; it doesn't reopen decisions `05`–`09` already settled.

## 2. Project Milestones

Seven checkpoints — each one binary, checkable, and tied to a specific day. A milestone is either hit or it isn't; there's no partial credit that hides schedule risk from whoever's tracking it.

| # | Milestone | Day | Criteria |
|---|---|---|---|
| M1 | Environment & schema live | Day 3 | Repo running end-to-end locally; every table in `05_DATABASE_DESIGN.md` migrated and seeded; CI pipeline green |
| M2 | Auth & RBAC working | Day 4 | A user in each of the three roles can log in and see a role-appropriate nav (`06_API_STANDARDS.md` §5, `07_UI_DESIGN_SYSTEM.md` §11) |
| M3 | Room & Customer management complete | Day 7 | Both Must-tier modules fully functional, backend and frontend |
| M4 | Booking engine correct | Day 9 | Availability search, creation, check-in/out, and cancellation all work; the overlap-prevention test (§7, non-negotiable) passes |
| M5 | Payments & invoicing complete | Day 12 | A payment records correctly against a booking and generates its invoice atomically, for at least Cash + one digital method |
| M6 | Feature-complete MVP | Day 13 | Every Must-tier module from the original priority table is functional |
| M7 | Production-ready & presentable | Day 15 | Deployed, hardening pass complete, demo rehearsed |

**M4 is the one milestone that matters most.** Every module built after it — Payments, Dashboard, Reports — either directly depends on booking data being correct, or is much less interesting to demo if it isn't. A slip anywhere else is recoverable by trimming a Should-tier item; a slip at M4 threatens the whole remaining schedule.

## 3. Development Phases

### Phase 1 — Foundation (Days 1–5)

- **Objective:** a running application with nothing built on top of it yet, but nothing left to invent either — schema, auth, and shell all real.
- **Deliverables:** working local environment; every migration from `05_DATABASE_DESIGN.md` §10 applied; required seed data from §11 present; login/logout/RBAC functional; `AppShell`/`Sidebar`/`Topbar` (`08_COMPONENT_LIBRARY.md` §6) in place.
- **Dependencies:** none — this phase is the dependency everything else has.
- **Estimated effort:** 5 days.
- **Definition of Done:** M1 and M2 both hit; a developer can check out the repo, run one setup command, and reach a role-appropriate empty dashboard.

### Phase 2 — Core Business Logic (Days 6–10)

- **Objective:** every Must-tier operational module (Rooms, Customers, Bookings) working correctly, with the booking engine specifically held to the same rigor as `09_CODING_STANDARDS.md` §3.13 and §8.1 demand — this is where the project's hardest, highest-stakes logic lives, and where the schedule's real risk concentrates.
- **Deliverables:** Room and Customer modules complete (backend + frontend); Booking module complete — availability search, creation with atomic overlap checking, guest roster, check-in/check-out/cancel actions, and their frontend components (`08_COMPONENT_LIBRARY.md` §12).
- **Dependencies:** Phase 1 complete (auth, schema, shell).
- **Estimated effort:** 5 days.
- **Definition of Done:** M3 and M4 both hit; the non-negotiable overlap and tax-calculation tests (§7) pass, not just "the happy path looks right in manual testing."

### Phase 3 — Completion & Hardening (Days 11–15)

- **Objective:** every remaining Must-tier module built, the system tested to the standard `09_CODING_STANDARDS.md` §8 actually requires (not aspirationally), deployed, and rehearsed for presentation — in that order of priority if time runs short.
- **Deliverables:** Payment module (recording, invoicing, refunds); Dashboard; Reports; Notifications; Settings; Reviews; the critical-path Feature Tests from §8.2; a deployed environment; a rehearsed demo.
- **Dependencies:** Phase 2's booking engine, since payments, dashboard figures, and reports all read booking data.
- **Estimated effort:** 5 days, with 2 of those days (14–15) reserved specifically for hardening, bug-fixing, and presentation prep rather than new feature work — see §8.
- **Definition of Done:** M5, M6, and M7 all hit; the system could be handed to a stranger to click through without them hitting an obvious bug in a Must-tier flow.

## 4. Sprint Planning

Three sprints, one per phase — each with a single-sentence goal, not a long backlog of ceremony. For a solo or two-person team on a 15-day clock, the process itself has to earn its time cost:

| Sprint | Days | Sprint Goal |
|---|---|---|
| Sprint 1 | 1–5 | The app exists, and you can log into it as the right role |
| Sprint 2 | 6–10 | The core guest lifecycle works, and the one rule that matters most (no double-booking) is provably true, not just apparently true |
| Sprint 3 | 11–15 | Everything Must-tier works, is tested, is deployed, and has been rehearsed out loud at least once |

**Ceremonies, deliberately minimal:**
- **Daily:** a 10–15 minute check-in — written, if solo — covering what finished yesterday, today's focus, and anything blocking. This is tracking drift early, not a status-theater meeting.
- **End of each sprint:** a short, honest check against that phase's Definition of Done (§3) — did this week actually hit what it needed to, not "did it feel productive."
- **Explicitly not included:** story-pointing, backlog grooming, or a formal retrospective ceremony. These earn their cost on a team running many sprints over months; on a single 15-day project that ends when it ends, they're process spent on process, not on the product.

## 5. Task Breakdown & Implementation Order

| # | Task | Objective | Depends on | Effort | Definition of Done |
|---|---|---|---|---|---|
| 1 | Project Setup | Laravel, React/Vite, Tailwind scaffolded; Git + CI configured; `.env.example` per `09_CODING_STANDARDS.md` §10.4 | — | 1 day | `php artisan serve` and `npm run dev` both run cleanly; CI pipeline exists and is green on an empty commit |
| 2 | Database Migrations | Every table in `05_DATABASE_DESIGN.md` §10's batch order created | Setup | 1 day | `migrate:fresh` runs clean; every table, including package tables, exists |
| 3 | Seeders | The "required in every environment" data from `05_DATABASE_DESIGN.md` §11 | Migrations | 0.5 day | payment methods, providers, tax types, roles, starter amenities, and one Administrator account all exist after `db:seed` |
| 4 | Authentication & RBAC | Sanctum SPA login/logout/profile; Spatie roles wired; `AppShell`/`ProtectedRoute` | Seeders (roles must exist first) | 1.5 days | one test account per role can log in and see correctly role-scoped navigation |
| 5 | Room Module | Room Type / Room / Amenity / Room Image CRUD, backend and frontend | Auth & RBAC | 2 days | staff can create a room type, attach images and amenities, add physical rooms, and see status changes reflected |
| 6 | Customer Module | Customer CRUD and search, backend and frontend | Auth & RBAC | 1 day | staff can create, search, and edit a customer and view their (initially empty) booking history |
| 7 | Booking Module | Availability search; creation with atomic overlap check, tax calculation, and guest roster; check-in/check-out/cancel | Room + Customer modules | 3 days | the overlap-prevention test passes; a full search-to-checkout lifecycle works and is covered by a Feature Test |
| 8 | Payment Module | Payment method/provider admin; payment recording with atomic invoice generation; refunds | Booking module | 2 days | a recorded payment produces exactly one invoice in the same transaction; a refund can be requested and approved |
| 9 | Dashboard | KPI row, Room Status Board, trend chart | Booking + Payment modules | 1 day | the Room Status Board reflects live room state; KPI figures match an independent manual check |
| 10 | Reports | Daily/monthly revenue, occupancy, booking, customer reports; CSV export | Booking + Payment modules | 1 day | each report's numbers reconcile against a manually verified sample set |
| 11 | Notifications | In-app notifications for new bookings, today's check-ins, payments received | Booking + Payment modules | 0.5 day | a new booking or payment produces a visible notification for the appropriate role |
| 12 | Testing | The non-negotiable unit tests plus critical-path Feature Tests, per `09_CODING_STANDARDS.md` §8 | All modules above | Woven in throughout, plus 1 dedicated day | overlap-check and tax-calculation unit tests pass; booking/payment/check-in/out Feature Tests pass in CI |
| 13 | Deployment | Production environment provisioned; migrations and required seeders run against it | Testing | 0.5 day | the deployed URL is reachable; a real login and booking creation succeed against it, not just localhost |

**Honest arithmetic note:** these estimates total roughly 16 days of ideal-case effort against 15 available days — that gap is the point, not an error. It's exactly why the Must/Should/Could tiering from the original project scoping still governs what gives first: Reports' CSV export, the Customer Report specifically, and a fuller Notifications experience are the first things compressed if the schedule is tight. The booking engine (#7) and payment recording (#8) are never where time gets taken from.

## 6. Day-by-Day Schedule

| Day | Week | Focus | Key tasks |
|---|---|---|---|
| 1 | 1 | Project Setup | Scaffold Laravel + React/Vite + Tailwind; Git repo; CI skeleton; `.env.example` |
| 2 | 1 | Database Migrations | Every table, in `05_DATABASE_DESIGN.md` §10's dependency-safe batch order |
| 3 | 1 | Seeders + role setup | Required reference data (§11 of the schema doc); Spatie roles/permissions defined |
| 4 | 1 | Authentication & RBAC | Sanctum SPA auth; login/logout/profile; `AppShell`/`Sidebar`/`ProtectedRoute` |
| 5 | 1 | **Buffer** / Room Module start | Catch up on Days 1–4 if needed; otherwise begin Room Module backend |
| 6 | 2 | Room Module | Finish backend; build frontend (`RoomTypeCard`, `RoomTypeForm`, `RoomImageUploader`, `AmenityPicker`) |
| 7 | 2 | Customer Module + Booking start | Customer CRUD/search complete; begin Booking backend (availability search) |
| 8 | 2 | **Booking core** — highest-risk day | Booking creation: overlap check with row locking, tax calculation, guest roster |
| 9 | 2 | Booking frontend + actions | `BookingForm`, `GuestRosterEditor`, `AvailabilitySearch`; check-in/check-out/cancel |
| 10 | 2 | **Buffer** / Payment Module start | Catch up on the Booking Module if needed; otherwise begin Payment backend |
| 11 | 3 | Payment Module backend | Method/provider-aware recording; atomic invoice generation; currency handling |
| 12 | 3 | Payment frontend + Dashboard | `PaymentForm`, `CurrencyAmountInput`, `InvoiceViewer`; Refunds; KPI row + Room Status Board |
| 13 | 3 | Reports, Notifications, Settings, Reviews | Remaining Must-tier modules; trim Should-tier scope here first if behind |
| 14 | 3 | **Hardening** | Non-negotiable tests (overlap, tax calc); critical Feature Tests; bug fixing; demo data seeded |
| 15 | 3 | Deployment + Presentation prep | Deploy; smoke-test on the deployed environment; rehearse the demo (§9) |

Days 5 and 10 are genuine buffer, not padding disguised as a task — each is explicitly dual-purpose (catch-up if the prior four days ran long, or a head start on the next block if they didn't). Day 14 is buffer in substance even though it's named for testing: it's the day nothing new gets built, and everything already built gets made to actually hold up.

## 7. Risk Mitigation

Carried forward and updated from the original project risk assessment — not re-derived from scratch. Several risks are now resolved by decisions made since; a few are new, specific to scheduling rather than architecture.

| Risk | Status | Mitigation |
|---|---|---|
| Scope exceeds what 3 weeks can deliver | Still live | This entire roadmap is the mitigation — Must/Should/Could tiering decides what gives first, in the order stated in §5's arithmetic note |
| Real payment gateway onboarding delayed by external institutions | Reduced | The Method/Provider architecture (`06_API_STANDARDS.md` §15.13–14) means the build isn't blocked on every provider being ready — Cash + one method ships regardless |
| Double-booking race condition | Design-resolved, verification-pending | Enforced via `lockForUpdate()` inside a transaction (`09_CODING_STANDARDS.md` §3.13) — genuinely resolved only once the Day 8/§8.1 test passes, not before |
| Gaps in role/permission enforcement | Mitigated | `06_API_STANDARDS.md` §5's matrix + `ProtectedRoute`/`PermissionGate` (`08_COMPONENT_LIBRARY.md` §16) — verify against all three roles specifically on Day 4, not just the role being actively developed against |
| UI polish underestimated in time cost | Mitigated | `07`/`08` already made every visual and component decision — build time isn't spent deciding, only implementing |
| Currency/tax rounding bugs | Design-resolved, verification-pending | `tax_types`' compounding model plus `payments.currency`/`.exchange_rate` (`05_DATABASE_DESIGN.md` §4.4/§4.5) — resolved once the tax-calculation unit test (§8.1) passes |
| Testing cut first under time pressure | Mitigated | `09_CODING_STANDARDS.md` §8's explicit tiering, plus Day 14 ring-fenced specifically so hardening can't quietly get skipped |
| Bus factor of one, if solo | Still live | Keep this document and `05`–`09` current as decisions are made — they're the record a second person (or a tired future you) would need |
| No backup/restore plan before presentation | Now actionable | §9's checklist — a database backup and a clean demo reseed are explicit steps, not an afterthought |
| **New — Day 8 is the schedule's single point of failure** | New | Everything from Payments onward reads booking data; if Day 8 slips, protect it by pulling from Days 5/10's buffer before touching Must-tier scope elsewhere |
| **New — no redundancy for illness/unavailability** | New | If solo, the 15-day schedule has no slack beyond §8's buffer for a lost day; if a day is lost, the first thing to trim is Should-tier scope (§5), never the Day 14 hardening pass |

## 8. Buffer Time Philosophy

Buffer is distributed, not lumped at the end. Two single days (5 and 10) sit right after the two riskiest four-day stretches, so a slip is caught and absorbed close to where it happened rather than discovered as a pile-up in Week 3. Day 14 is a third, larger buffer in substance — nothing new is built that day, which means any slippage across the whole project has one more full day to be absorbed by before Day 15 has to be deployment and rehearsal, not triage. A schedule with all its slack at the very end tends to have that slack consumed by Week 1 overruns before Week 3 ever gets to use it; distributing it protects against exactly that failure mode.

## 9. Presentation Preparation Checklist

- [ ] Run the **development/demo seeders** from `05_DATABASE_DESIGN.md` §11 (not just the required-in-production set) — an empty or barely-populated database is a weak demo regardless of how correct the code is
- [ ] Rehearse one specific demo script at least once, out loud, start to finish: dashboard → search availability → create a booking → check in → record a payment (showing the invoice generate) → check out → cancel a *different* booking to show that path too
- [ ] Run that exact script against the **deployed** environment, not localhost — configuration differences between local and production are a classic place for a demo to break that a code review would never catch
- [ ] Take a full database backup immediately before presentation day, and reseed to a clean demo state right before presenting — not whatever state the last rehearsal left it in
- [ ] Prepare a fallback — screenshots or a short screen recording of the key flows — in case the live demo hits a network or environment issue on the day
- [ ] Be ready to explain the handful of decisions most likely to be asked about: why staff-only booking in v1, how double-booking is actually prevented, and why payment method and payment provider are modeled as two separate things rather than one
