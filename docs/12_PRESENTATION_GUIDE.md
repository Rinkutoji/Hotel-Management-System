# 12 — Presentation Guide

**Project:** Hotel Management System
**Purpose:** deliver a confident university presentation and live demo, backed by six documents (`05`–`11`) of real, defensible engineering decisions
**Assumed format:** ~25 minutes presenting + Q&A — adjust the timing in §1 proportionally if the actual slot is longer or shorter; the *order* and *content* below don't change either way

## Overview

Everything in this guide draws on decisions already made and documented in `05`–`11` — there's nothing new to invent here, only a story to tell about work that's already real. That's worth remembering walking in: every answer in §4 is something that was actually decided, for actual reasons, not a plausible-sounding justification improvised on the spot. Confidence here isn't a performance — it's the natural result of being able to explain *why* behind every choice, because that reasoning already exists in writing.

## 1. Presentation Structure

| Section | Time | What to actually say |
|---|---|---|
| **Introduction** | 1 min | Name, and one sentence: "a production-quality hotel management system, built end to end from database design through deployment, for a single-property hotel." Don't read this — say it like you mean it, then move on. |
| **Problem Statement** | 2 min | Ground it in the real domain, not a generic "hotels need software" line: manual or spreadsheet-based booking tracking risks double-booked rooms; payment reconciliation across cash, QR codes, and multiple banks is genuinely messy without a system that models it properly; there's no single view of which rooms are occupied, dirty, or under maintenance right now. Name the Cambodia-specific context directly — dual-currency cash payments, KHQR as a national interoperable standard — it shows the problem was actually researched, not assumed. |
| **Solution** | 2 min | The one-paragraph pitch: a staff-facing web application covering the full guest lifecycle — search, book, check in, pay, check out — with role-based access for Administrators, Managers, and Receptionists, and full financial record-keeping (invoices, refunds, tax calculation) built in from the start rather than bolted on later. |
| **Technology Stack** | 1.5 min | Laravel 10, React 18, Tailwind CSS, MySQL, Sanctum, Spatie Permission. Name each once, briefly say why (§4 has the fuller answers ready if asked) — don't over-explain here, since going deep on stack justification now steals time from the far more interesting architecture and demo sections. |
| **System Architecture** | 2 min | The layered flow from `09_CODING_STANDARDS.md` §2: Route → Controller → Form Request → Service → Model → Resource. One sentence on why: business logic has exactly one home (the Service layer), so it's implemented once and correctly, not scattered and re-approximated per controller. |
| **Database Design** | 2 min | Show the ERD if there's a slide for it. Name the entity count and one standout decision — the compounding tax model (Accommodation Tax feeding into VAT, matching actual Cambodian tax structure) is the single best "we actually researched this, we didn't just guess" moment available in the whole project. |
| **API Design** | 1.5 min | Versioned REST (`/api/v1`), 19 modules, a consistent response envelope, and specific machine-readable error codes for business-rule failures (not just generic error messages). Keep this brief — it's the least visually interesting section and the demo will show it working better than a slide describing it can. |
| **UI/UX Design** | 1.5 min | Name the one deliberate design risk: the Room Status Board, the single screen with no equivalent in a generic CRM template, because no other kind of software needs to answer "which room is dirty right now" at a glance. This is the most memorable single design fact available — use it here, then let the demo show it. |
| **Live Demonstration** | 8–10 min | The core of the presentation — see §2. Everything before this is context for what's about to be shown working. |
| **Conclusion** | 1.5 min | Summarize what was built, then name what was deliberately scoped out — seasonal pricing, housekeeping task assignment, multi-property support — as *decisions*, not gaps. "We chose not to build X in this phase, because Y" reads as engineering maturity; "we didn't have time for X" reads as a project that ran out of runway. Same facts, very different impression — say it the first way. |

Total: ~24 minutes, leaving room for Q&A inside a ~30-minute slot. If the actual allotted time is shorter, compress Technology Stack and API Design first — they're the two sections the live demo re-covers anyway; never compress the demo itself to make room for slides.

## 2. Live Demo Flow

The given order is the right one, and it's worth saying why rather than just following it: it mirrors the actual guest lifecycle, and — critically — it uses **one continuous example running through every step**, not ten disconnected mini-demos. Booking the same room for the same guest all the way through to their invoice is far more convincing than showing ten unrelated screenshots-in-motion.

| Step | Show | Say |
|---|---|---|
| **1. Login** | Log in as Administrator (or Manager) | "Sanctum handles session authentication; Spatie Permission drives what this role can see — three roles exist, each scoped differently." |
| **2. Dashboard** | The KPI row, then the Room Status Board specifically | "This board is grouped by floor, color-coded by status, and reflects real room state live — it's the one screen in this system with no equivalent in a generic admin template." |
| **3. Room Types** | Open one room type; show its amenities and images | "Room types are what's priced and marketed; physical rooms are a separate concept — that split is what lets the booking flow sell 'a Deluxe Double' before a specific room number is ever assigned." |
| **4. Rooms** | The room list, with status badges | "Each room belongs to a type and carries its own live status — available, occupied, cleaning, maintenance." |
| **5. Customers** | Search for a customer by partial name or phone | "Search hits an indexed lookup — and this is the primary guest record; a separate roster tracks every occupant per stay, since one booking can include several people." |
| **6. Booking Process** | Search availability for real dates → create the booking → point at the tax breakdown | "Accommodation Tax calculates first, then VAT calculates on top of the room charge *plus* that tax — that's the actual Cambodian tax structure, not a flat estimate. And behind the scenes, this insert is protected by a database-level lock that makes double-booking structurally impossible, not just unlikely." |
| **7. Payment** | Record a payment against that same booking — ideally KHQR with a specific provider selected | "Method and provider are two separate fields on purpose — KHQR is *how* the money moved, Bakong or ABA is *which* institution — so adding a new bank later is one database row, not a code change." |
| **8. Invoice** | Show the invoice that appeared immediately after the payment | "Every payment generates exactly one invoice, in the same database transaction as the payment itself — there's no window where one could exist without the other." |
| **9. Reports** | Open a revenue or occupancy report covering today | "This reconciles directly against the booking and payment just created — it's reading the same data the dashboard reads, not a separately-maintained summary that could drift out of sync." |
| **10. Settings** | Hotel info, tax rates, currency | "This is the one configuration screen — deliberately a single record, since this is a single-property system by design, not an oversight." |

## 3. Demo Dataset

Small enough to stay legible, varied enough to actually demonstrate the system — an all-identical dataset (every room "available," every booking "confirmed") proves nothing, because it never exercises the parts of the system built specifically to handle variety.

**Rooms:** 3–4 room types, 3–4 physical rooms each (10–15 rooms total) — enough to make the Room Status Board look like a real small property without becoming visually cluttered on a shared screen. Concrete, presentable numbers: Standard Single ($25/night), Standard Double ($35/night), Deluxe Double ($45/night), Family Suite ($75/night).

**Customers:** 6–8 records mixing local and international names, reflecting the hotel's actual guest base — e.g. Sok Dara, Chan Sopheak, alongside John Miller, Yuki Tanaka. A dataset that's only one nationality undersells a system built with a genuinely international, dual-currency guest base in mind.

**Bookings:** deliberately mixed status — a couple `checked_in` (currently in-house, visible on the Room Status Board as occupied), a couple `confirmed` (upcoming arrivals), one or two `checked_out` (history for the Reports section to have something real to summarize), and one each of `cancelled` and `no_show` specifically to show those states render distinctly, not just exist as unused enum values.

**Payments:** mixed methods and providers — at least one Cash payment (ideally with a non-USD `amount_tendered` to show the currency conversion working), one KHQR via Bakong, and one Bank Transfer via a different bank — enough variety to prove the method/provider architecture actually functions, not just that one hardcoded example works.

## 4. Common Questions

Answers worth having ready verbatim in your head, not read off a card — each one is a real reason from the actual design process, not a plausible-sounding justification invented for the defense.

**Why Laravel?**
Batteries-included for exactly what this project needed: authentication (Sanctum), authorization (Policies, plus Spatie for roles/permissions), a mature ORM (Eloquent), and a built-in testing framework — all first-party, all working together, on a three-week timeline where assembling those pieces individually from separate libraries would have cost real time for no real benefit. It's also widely and affordably hosted, which mattered for a project without an enterprise infrastructure budget.

**Why React?**
Component reusability, concretely: this system has 58 documented, reused components (`08_COMPONENT_LIBRARY.md`) because a hotel management UI has enormous structural repetition — every module needs a list, a detail view, and a form. React's component model is exactly suited to defining each of those patterns once and reusing it, rather than rebuilding similar UI nineteen times across nineteen modules.

**Why Tailwind CSS?**
Utility-first means the design system's specific tokens — the exact palette, spacing scale, radius values in `07_UI_DESIGN_SYSTEM.md` — translate directly into utility classes without fighting a pre-styled component framework's own visual opinions. A heavier framework like Bootstrap would have made the system's one deliberate visual signature, the Room Status Board, harder to build exactly as designed, not easier.

**Why MySQL?**
Mature, extremely well-supported by Laravel specifically, and affordably hosted almost everywhere — and concretely load-bearing for this schema: MySQL 8.0.16+'s `CHECK` constraint support is what enforces several of the schema's actual business rules (valid status values, `check_out_date` after `check_in_date`) at the database level, not just in application code.

**Why REST API?**
A clean, well-understood contract between a Laravel backend and a React frontend, versioned and documented once (`06_API_STANDARDS.md`) so both sides can be built against a fixed agreement. GraphQL was a real alternative considered and set aside — it solves an over-fetching problem this project's fixed, well-known set of screens doesn't actually have, at the cost of real added complexity. That's a YAGNI call, not an oversight.

**Why RBAC?**
Because the three roles genuinely have different responsibilities and different risk exposure, not as a security formality: a Receptionist should be able to record a payment but shouldn't be the one approving a refund; only an Administrator should touch staff accounts or hotel-wide settings. The permission matrix in `06_API_STANDARDS.md` §5 maps directly onto how the front desk actually operates.

**How is double-booking prevented?**
This is the one to have completely solid. MySQL has no native way to declare "no two rows may have overlapping date ranges" as a schema constraint — so the check happens in the application layer, inside a database transaction, with a row-level lock (`lockForUpdate()`) taken on the candidate room's existing bookings *before* the new booking is inserted. That lock is what actually closes the race condition: without it, two simultaneous requests could each check availability, each see the room as free, and both insert — the lock forces the second request to wait for the first transaction to finish, at which point it correctly sees the room as taken.

**Why store timestamps in UTC?**
One unambiguous reference point regardless of server configuration, with local-time conversion happening only in the display layer (the frontend, using the hotel's configured timezone). The alternative — storing local time directly — creates a specific, well-known bug class where "today" boundary logic (today's arrivals, daily revenue) breaks near midnight. Storing in UTC and converting once, in one place, for display avoids that entirely.

**How are payments handled?**
Two separate concepts, not one: payment *method* (Cash, KHQR, Bank Transfer — how the money moved) and payment *provider* (Bakong, ABA, ACLEDA, and others — which institution it moved through). That split exists because KHQR and a specific bank like Bakong aren't actually two competing payment rails — one is a QR standard, the other is one of several institutions that can settle it — and modeling them as two independent fields means a new provider is a database row, not a code change. Every payment also generates its invoice in the same atomic transaction, and cash payments carry their own currency and exchange rate, since guests do genuinely pay in either USD or Cambodian riel.

**How does the system scale?**
Honestly: scale wasn't the primary constraint here, and that was a deliberate choice, not an oversight — this serves one property and a handful of staff, not internet-scale traffic, and over-engineering for hypothetical scale this project doesn't have would have been the wrong use of a three-week timeline. That said, the API is stateless, which makes horizontal scaling (more application servers behind a load balancer) straightforward if it were ever actually needed, and the database indexing strategy (`05_DATABASE_DESIGN.md` §7) was built around real, specific query patterns rather than guessed at — so the foundation for scaling later is sound, even though scaling now wasn't the goal.

## 5. Technical Highlights

The things worth bringing up even if nobody asks — one memorable sentence each, with the fuller explanation in §4 if it's followed up on.

- **Booking overlap prevention:** "Row-level database locking inside a transaction makes double-booking structurally impossible, not just unlikely."
- **Database transactions:** "Every multi-step operation either fully succeeds or fully fails — there's no state where a room is marked occupied with no booking behind it, or a booking exists with half its tax breakdown missing."
- **Atomic payment + invoice creation:** "Every payment generates exactly one invoice, in the same transaction, by construction — not by convention someone has to remember to follow."
- **RBAC:** "Three roles, a documented permission matrix, and access control enforced at both the route level and, where it genuinely matters, the individual-record level."
- **Reusable component library:** "Fifty-eight documented components — and everywhere two screens needed similar UI, they share one component instead of two that could quietly drift apart from each other over time."
- **API architecture:** "A versioned, consistently-structured REST API where every business rule that can fail has a specific, documented machine-readable error code — the frontend always knows exactly what happened, never just that something did."
- **Responsive UI:** "The design system specifies exactly how dense data tables become mobile-friendly card lists below a defined breakpoint — a documented rule, not a hope that it works out."
- **Clean Architecture:** "Controllers are three steps long, always — validate, call a service, return a response — because every business rule has exactly one home in the codebase, not one approximation per controller that happens to need it."

## 6. Demo Checklist

Verify every one of these the day before, not the morning of — and again, briefly, right before walking in:

- [ ] Database freshly seeded with the demo dataset from §3 (`05_DATABASE_DESIGN.md` §11's demo seeders, not just the bare required set)
- [ ] Room images actually load — check this specifically; a broken image icon on the first screen shown is a bad first impression to open on
- [ ] The sample bookings exist and show the intended mix of statuses (§3) — confirm at least one is genuinely `checked_in` so the Room Status Board has something occupied to show
- [ ] Reports return real numbers reconciling against the seeded bookings/payments, not an empty state
- [ ] Payments and invoice generation both work end to end — record one manually as a rehearsal, not just a code review confirming the logic looks right
- [ ] Authentication works for the specific account you'll log in with — test *that exact account*, not just "login works in general"
- [ ] Run the whole flow once, start to finish, out loud, the day before — on whatever machine/environment will actually be used to present, not a different one that happens to also work

## 7. Backup Plan

**If the internet is unavailable:** present from a fully local environment — your own machine running the app locally needs no internet connection at all. This is the single most important fallback to have ready, and the reason it's worth rehearsing the demo locally at least once, not only against the deployed version.

**If the API fails:** if a local fallback also isn't viable in the moment, a short screen recording of the full demo flow (§2), made during rehearsal, is the last resort — and it's a completely legitimate one. Framing matters here: "here's a recording of it working, and I'm glad to walk through exactly why" is a strong recovery, not an admission of failure. Even without a working demo at all, `05`–`08` are thorough enough to walk an examiner through the architecture and reasoning directly from the documents.

**If a specific demo action fails unexpectedly:** stay calm and narrate what *should* be happening — that alone demonstrates real understanding, independent of whether the live system cooperates in the moment. Keep one already-existing booking in the seeded dataset as a pre-tested alternate path specifically for this scenario: if creating a *new* booking hits an unexpected issue live, pivot to showing check-in, payment, and invoice generation on a booking that already exists instead. A live bug handled with composure reads as competence under pressure, not incompetence — it's one of the few moments in a defense where how you react matters as much as what you built.
