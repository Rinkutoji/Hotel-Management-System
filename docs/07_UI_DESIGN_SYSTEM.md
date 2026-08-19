# 07 — UI Design System

**Project:** Hotel Management System
**Scope:** Design tokens and component patterns for the staff-facing React SPA
**Depends on:** `05_DATABASE_DESIGN.md` (status enums drive the badge system directly), `06_API_STANDARDS.md`
**Stack assumed:** Tailwind CSS, Framer Motion, AOS, Lucide React, Chart.js (per project scope)
**Status:** Specification only — no React code in this document, by design

## 1. Overview & Design Philosophy

This is not a marketing site — it's a tool a receptionist opens at 7am and doesn't close until their shift ends. Every decision below is made for that person first: someone doing repetitive, precise, sometimes financially sensitive tasks quickly, often with a guest standing at the counter. "Modern and elegant" here means *fast to scan, hard to misread, and calm under repetition* — not decorative. Where the brief's own references split into two camps — operational tools (Stripe Dashboard, Linear, Notion) and consumer/marketing products (Airbnb, Booking.com, Apple) — this system leans on the former for structure and the latter only for warmth in guest-facing moments (room photography, the public review page). A front desk isn't a storefront, and shouldn't be designed like one.

**One deliberate risk, spent in one place:** the Room Status Board (§12) is the single most characteristic screen in this whole system — no generic CRM or project-management tool has one, because no other kind of software needs to answer "which of our 40 rooms is dirty right now" at a glance. It gets the most design attention in this document. Everything else — tables, forms, cards, buttons — is intentionally quiet and disciplined around it, not competing for the same attention.

## 2. Design Principles

1. **Density with air, not density with clutter.** Front-desk staff need to see a lot at once (today's arrivals, room status, a customer's history) — but cramped tables are slower to scan than spacious ones, not faster. Every spacing decision in this document favors *legible density*: tight enough that nothing important requires scrolling, loose enough that rows don't blur together.
2. **Status is data, not decoration.** Every color used for a booking, room, or payment status maps to exactly one value in the database enums frozen in `05_DATABASE_DESIGN.md`. Nothing in this system uses color as pure ornament — if a color appears, it's carrying information (§3, §18).
3. **One accent, spent deliberately.** The palette has exactly one brand accent (§3). It's used for primary actions and active states, not scattered across the interface. A screen where everything is emphasized is a screen where nothing is.
4. **Boring where boring is correct.** The app shell (§10), navigation (§11), and CRUD forms (§14) follow proven, unsurprising patterns on purpose — this is where novelty actively costs the user time. Distinctiveness is spent on the one screen that's genuinely unique to this domain (§12), not smeared evenly across every screen for its own sake.
5. **Never color alone.** Every status indicator pairs color with a text label (and usually an icon). A colorblind staff member — or a screenshot shared in black and white — should never lose information (§18, §22).

## 3. Color Palette

**Core palette — six colors, each with a job, none decorative:**

| Token | Hex | Role |
|---|---|---|
| `color-primary` | `#0C5C52` | Brand accent — primary buttons, active nav item, links, focus rings |
| `color-primary-dark` | `#083D37` | Hover/pressed states for primary actions |
| `color-ink` | `#20201C` | Primary text — a warm near-black, not pure `#000` |
| `color-stone` | `#78766E` | Secondary text, icons, placeholder text |
| `color-fog` | `#F5F4F0` | Page background — warm-tinted, not sterile cool-gray, not cream |
| `color-hairline` | `#E5E3DC` | Borders, dividers, table rules |

A deep, slightly blue-leaning pine teal was chosen over the generic indigo/violet that dominates dashboard templates, and over a literal "luxury hotel" gold/maroon palette that would fight the brief's own stated references (Stripe Dashboard, Linear, Notion — none of them reach for hospitality clichés). Teal reads as calm and precise without being a cliché in either direction. Backgrounds are warm stone, not cream (`#F4F1EA`-family cream + a terracotta accent is a recognizable AI-generated-design default this system deliberately avoids) and not the cold blue-gray of default Tailwind (`slate-50`).

**Semantic palette — the functional layer, mapped directly to database enums.** These six hues are reused consistently across every status field in the system rather than invented per-screen, so staff build one mental model instead of relearning color meaning per module:

| Token | Hex | Meaning |
|---|---|---|
| `color-success` | `#1A7F5A` | Active / good / complete |
| `color-info` | `#2563A8` | Scheduled / locked-in / future |
| `color-warning` | `#B7791F` | Waiting / in progress |
| `color-danger` | `#C1442D` | Needs attention / stop |
| `color-transitional` | `#7C6FA6` | Mid-process, neither good nor bad |
| `color-muted-warn` | `#9C6B3E` | A distinct "didn't happen" state, deliberately different from danger |

**Room status** (`05_DATABASE_DESIGN.md` §4.3):

| Value | Token | Swatch |
|---|---|---|
| `available` | `color-success` | `#1A7F5A` |
| `reserved` | `color-info` | `#2563A8` |
| `occupied` | `color-warning` | `#B7791F` |
| `cleaning` | `color-transitional` | `#7C6FA6` |
| `maintenance` | `color-danger` | `#C1442D` |

**Booking status** (`05_DATABASE_DESIGN.md` §4.4):

| Value | Token | Swatch |
|---|---|---|
| `pending` | `color-warning` | `#B7791F` |
| `confirmed` | `color-info` | `#2563A8` |
| `checked_in` | `color-success` | `#1A7F5A` |
| `checked_out` | `color-stone` | `#78766E` — deliberately low-contrast; a completed booking shouldn't compete for attention in a list |
| `cancelled` | `color-danger` | `#C1442D` |
| `no_show` | `color-muted-warn` | `#9C6B3E` — visually distinct from `cancelled`, because they mean different things operationally (a no-show may carry a fee; a cancellation may carry a refund) and a receptionist needs to tell them apart at a glance, not by reading the label |

**Payment / refund status:** `pending` → `color-warning`, `completed` → `color-success`, `failed` / `rejected` → `color-danger`. Same three hues everywhere they appear — no module invents its own meaning for amber, green, or red.

**Contrast:** every text/background pairing above is designed to clear WCAG AA (4.5:1 for body text, 3:1 for large text and UI components) — `color-ink` on `color-fog` and white sits far above that floor, and the semantic hues were chosen dark/saturated enough to hold 4.5:1 against both white and `color-fog`. Verify with an automated contrast checker during implementation rather than trusting this document's word for it — that's a five-minute check worth actually running, not skipping because it's "probably fine."

## 4. Typography

**Two families, each with a job — not the same face doing everything, and not three competing for attention:**

- **General Sans** (headings, page titles, nav labels) — a geometric grotesk with more character than the Inter-everywhere look most dashboard templates default to, while staying clean enough not to fight a data-dense interface. Weight 600 throughout; it's never used at body size, so its personality stays confined to the moments meant to carry it.
- **Inter** (body copy, table cells, form inputs, buttons) — chosen specifically for UI legibility at small sizes and excellent digit rendering, which matters more here than anywhere else in the system: this interface is read by tired people at small sizes for hours at a stretch. Both faces are free and unencumbered (Fontshare / Google Fonts), which matters for a three-week build with a real budget, not an infinite one.

**Numeric data (money, dates, room numbers) always renders with tabular figures** (`font-variant-numeric: tabular-nums`) wherever it appears in a column — a revenue table where digits don't align vertically reads as unpolished in a way most people notice without being able to name why.

| Role | Face / Weight | Size / Line height | Usage |
|---|---|---|---|
| Display | General Sans 600 | 32px / 40px | Login screen, empty-state headlines — rare |
| H1 — page title | General Sans 600 | 24px / 32px | One per page |
| H2 — section header | General Sans 600 | 18px / 28px | Card group headers, modal titles |
| H3 — subsection | General Sans 600 | 16px / 24px | Card headers |
| Table column label | Inter 600, uppercase, 0.04em tracking | 12px / 16px | `color-stone` — the Stripe-Dashboard-style quiet micro-label above dense data |
| Body | Inter 400 | 14px / 20px | Default UI text — deliberately 14px, not 16px; density matters more here than in prose |
| Body — emphasis | Inter 500 | 14px / 20px | Field labels, table primary column |
| Small / meta | Inter 400 | 12px / 16px | Timestamps, helper text — `color-stone` |
| Numeric / tabular | Inter 500, tabular-nums | 14px / 20px | Money, dates, room numbers in tables |

## 5. Spacing System

Base unit: **4px** — deliberately aligned with Tailwind's default spacing scale, since fighting the framework's own grain for the sake of a "unique" number would cost real implementation time for zero visible benefit.

| Token | Value | Typical use |
|---|---|---|
| `space-xs` | 4px | Icon-to-label gap, tight inline spacing |
| `space-sm` | 8px | Button internal padding (vertical), badge padding |
| `space-md` | 12px | Form field internal padding, table cell padding (vertical) |
| `space-base` | 16px | Card internal padding, table cell padding (horizontal), gap between related form fields |
| `space-lg` | 24px | Gap between unrelated form fields, card grid gutter |
| `space-xl` | 32px | Gap between page sections |
| `space-2xl` | 48px | Page top padding, gap above/below the Room Status Board |
| `space-3xl` | 64px | Rare — empty-state vertical centering only |

## 6. Border Radius

| Token | Value | Use |
|---|---|---|
| `radius-sm` | 6px | Inputs, small buttons, table row hover highlight |
| `radius-md` | 10px | Cards, modals, standard buttons |
| `radius-lg` | 16px | Room Status Board tiles specifically — a touch friendlier than the rest of the system, marking that screen as the one place with a slightly different texture |
| `radius-full` | 9999px | Status badges (pill shape — the standard, most scannable convention for a status chip), avatars |

Zero-radius (the hairline-rule "broadsheet" look) was considered and rejected — it reads as editorial/publishing, not as a financial operations tool, and would fight the calm, contained quality the rest of this system is built around.

## 7. Shadows / Elevation

Shadows are restrained throughout — closer to Stripe/Linear's near-invisible elevation than a heavy drop-shadow aesthetic. Elevation should be felt, not seen.

| Token | Value | Use |
|---|---|---|
| `shadow-none` | none | Table rows, inline content, flat cards on a bordered surface |
| `shadow-sm` | `0 1px 2px rgba(32,28,20,0.04)` | Cards at rest |
| `shadow-md` | `0 4px 12px rgba(32,28,20,0.08)` | Dropdowns, popovers, hover-elevated cards |
| `shadow-lg` | `0 12px 32px rgba(32,28,20,0.12)` | Modals, dialogs |
| `shadow-focus` | `0 0 0 3px rgba(12,92,82,0.25)` | Keyboard focus ring — primary color at low opacity, see §22 |

No colored or "glow" shadows anywhere except the focus ring, which is functional, not decorative.

## 8. Icons

**Lucide React**, per the project's stated stack. Stroke width **1.75px** system-wide (a deliberate step down from Lucide's 2px default — reads slightly more refined at dashboard scale, applied as a single global override rather than left to vary per icon).

| Size | Use |
|---|---|
| 16px | Inline with body text, table cell icons |
| 20px | Default UI icon size — nav, buttons, form fields |
| 24px | Section headers, empty-state illustrations |

Icon color inherits from context: `color-stone` for neutral/decorative-but-functional icons, `color-ink` for icons carrying equal weight to adjacent text, semantic colors *only* when the icon itself represents a status (a checkmark for `completed`, never a green icon next to unrelated content just because green "looks nice"). No purely decorative icon is placed without either an action or a label attached — an icon with no function is noise in a tool this dense.

## 9. Grid System

12-column responsive grid. Gutters: **24px** at desktop, **16px** at tablet and mobile (`space-lg` / `space-base`).

Content width is **not** constrained the way a marketing site would be — a 1200px centered column that suits a landing page actively hurts a 15-column booking table. The content area uses available width up to a generous **1920px** cap (beyond that, extra whitespace at the outer edges rather than stretching tables uncomfortably wide). Card grids (dashboard KPIs, the Room Status Board) use `auto-fit`/`minmax` behavior rather than a fixed column count, so they reflow sensibly at any width instead of leaving an awkward half-empty row at odd breakpoints.

## 10. Layout Rules — App Shell

A fixed, unsurprising shell — sidebar, top bar, content — the same structure Stripe Dashboard, Linear, and Notion all converge on for a reason: it's the shell that gets out of the way fastest for someone using the tool all day.

- **Sidebar:** 240px expanded, collapsible to 64px icon-only. Fixed position, full viewport height, `color-ink` background (the one place in the system that inverts to dark — it reads as a stable anchor against everything else being light).
- **Top bar:** 64px height. Page title/breadcrumb left, global search center, notifications and user menu right. Sticky on scroll.
- **Content area:** padding `space-xl` (32px) at desktop, `space-base` (16px) at mobile. Width per §9.
- **Mobile:** sidebar becomes a hamburger-triggered overlay below the `md` breakpoint (§21) — it doesn't try to persist as a squeezed icon rail on a phone screen.

## 11. Navigation

Nav visibility is driven directly by the permission matrix in `06_API_STANDARDS.md` §5 — an item that requires a permission the current user doesn't hold isn't grayed out, it isn't rendered at all. A Receptionist never sees a "Staff" link they'd immediately be blocked from; the nav itself is the first layer of access control, not just a visual afterthought.

| Item | Icon | Permission | Visible to |
|---|---|---|---|
| Dashboard | `layout-dashboard` | — | All |
| Bookings | `calendar-check` | manage-bookings | All |
| Customers | `users` | manage-customers | All |
| Rooms *(Room Types, Rooms, Amenities)* | `bed-double` | view-room-types | All (edit actions further gated by manage-room-types inside) |
| Payments *(Payments, Invoices, Refunds)* | `credit-card` | record-payments | All |
| Reviews | `star` | approve-reviews | Administrator, Manager |
| Reports | `bar-chart-3` | view-reports / view-reports-daily | All (Receptionist sees a reduced set — §15.18 of the API doc) |
| — divider — | | | |
| Staff | `shield` | manage-staff | Administrator |
| Settings *(Hotel Info, Tax, Activity Log)* | `settings` | view-activity-log | Administrator (full); Manager (Activity Log sub-view only) |

The divider before Staff/Settings is a genuine structural signal, not decoration: everything above it is daily operations; everything below it is system configuration touched rarely, by one role — with one deliberate exception. The nav item's own gate is `view-activity-log`, not `manage-settings`: every role holding `manage-settings` also holds `view-activity-log` (`06_API_STANDARDS.md` §5), so this single permission — `NavItem`'s existing single-string prop, unchanged — correctly shows the item to both Administrator and Manager without inventing multi-permission gating. Once inside, `manage-settings` (via `PermissionGate`, `08_COMPONENT_LIBRARY.md` §16) is what actually gates the Hotel Info and Tax sections specifically, which is why Manager lands on Activity Log without being able to edit either. Staff stays invisible to anyone without `manage-staff`, with nothing ever shown disabled or grayed out to tease access that isn't granted.

## 12. Dashboard Design

**Layout, top to bottom:**
1. KPI row — four cards: Today's Occupancy, Today's Revenue, Today's Arrivals, Today's Departures. Big number (General Sans 600, 28px), label below in `color-stone`, optional small trend indicator (▲/▼ + % vs. yesterday). `space-lg` gutter, four-across at desktop collapsing to two-across at tablet, one-across at mobile.
2. **The Room Status Board** — see below.
3. Recent Bookings — a compact, non-paginated table, six rows, "View all" link to the full Bookings module.
4. Trend chart — revenue/occupancy over a selectable range (§19).

Content is role-scoped per `06_API_STANDARDS.md` §15.4: Administrator/Manager see hotel-wide figures; Receptionist's KPI row shows front-desk-relevant numbers (arrivals/departures/occupancy) without the revenue figures a Manager would see — same layout, different data, decided server-side.

### The Room Status Board

This is the system's signature screen — the one artifact a generic project-management or CRM template has no equivalent for, because no other kind of software needs to answer "which of our rooms is dirty right now" at a glance, under time pressure.

- **Grouping:** tiles are grouped by `rooms.floor`, with a small floor-label divider (`Floor 2`, Inter 600, `color-stone`, `space-base` top margin) between groups — a real structural fact about the building, not an arbitrary sort.
- **Tile:** 96px × 96px, `radius-lg` (16px — the one place in the system using the larger radius, marking this screen as texturally distinct). Background is a pale tint (8–10% opacity) of the room's status color, not a solid saturated fill — forty solid-colored tiles side by side would read as loud rather than scannable. A 4px left border in the full-strength status color carries the actual signal.
- **Content:** room number (Inter 600, 16px, `color-ink`) top-left; a small status icon + one-word label (`Available`, `Cleaning`...) beneath it in the status color — color is reinforced by text and icon together, never carrying meaning alone (§2, principle 5).
- **Interaction:** hovering or tapping a tile reveals guest name and check-out date (for `occupied`/`reserved` rooms) in a small popover — the tile itself stays uncluttered; detail is progressive, not front-loaded.
- **Legend:** a persistent, always-visible legend (small color chips + labels for all five statuses) sits at the top-right of the board. This isn't optional polish — it's the accessibility backstop for anyone who can't reliably distinguish the five hues by color alone.

## 13. Table Design

The most-used component in the system — bookings, customers, payments, and every report all render through this same pattern.

- **Row height:** 48px — enough for 14px text and real padding without wasting vertical space on a screen meant to show a lot at once.
- **Row dividers:** a single `color-hairline` bottom border per row. No zebra striping — with a restrained palette, alternating row shading reads as dated rather than helpful; a clean hairline is quieter and just as scannable.
- **Header:** sticky on scroll, `color-fog` background, column labels use the micro-label typography from §4 (12px uppercase, letter-spaced, `color-stone`). Sortable columns show a chevron on hover, filled when active — matching the `?sort=field` / `?sort=-field` convention from `06_API_STANDARDS.md` §9.
- **Row hover:** subtle `color-fog` background tint — never a saturated highlight.
- **Row click:** the entire row is the click target for opening detail, not a small icon-button squeezed into the last column — this is a list someone uses fifty times a shift, and a bigger target is a real, not cosmetic, improvement.
- **Status column:** always the Status Badge component (§18) — a table never renders a raw status string as plain text.
- **Numeric columns:** right-aligned, tabular figures (§4).
- **Empty state:** never a bare "No results." Per the interface's voice (§24), an empty table is an invitation to act — "No bookings yet" with a direct "New booking" button, not a dead end.
- **Loading state:** skeleton rows in place of the eventual content, not a spinner blocking the whole table — better perceived performance for a page that's opened dozens of times a day.
- **Pagination:** bottom-aligned, mirrors `06_API_STANDARDS.md` §8 exactly (page size options capped at the API's own 100-row maximum).

## 14. Form Design

- **Label position:** above the field, always — better scanning, and it degrades to mobile without any layout change needed.
- **Field height:** 40px — a comfortable click target without being oversized on a form with a dozen fields.
- **States:** default (`color-hairline` border) → focus (`color-primary` border + `shadow-focus` ring, §7/§22) → error (`color-danger` border, inline message below in `color-danger`, 12px) → disabled (`color-fog` background, `color-stone` text).
- **Required marker:** a small asterisk in `color-stone`, not `color-danger` — red is reserved for something actually being wrong; a static "this field is required" label shouldn't borrow the same visual alarm as a real validation failure.
- **Validation timing:** on blur, plus on submit — not on every keystroke, which reads as impatient rather than helpful.
- **Multi-step forms:** a numbered step indicator is used *only* where the steps are a genuine sequence — booking creation (dates → room → guests → review) qualifies, since the order carries real information about what depends on what. It is not used decoratively on forms that are really just one flat set of fields.
- **Money fields:** `$` prefix, tabular-nums, right-aligned value.
- **Date fields:** a calendar picker, never raw text entry — date-range logic (`check_in_date`/`check_out_date`) is central enough to this whole system that a mistyped date is a real operational risk, not just a UX nicety to avoid.

## 15. Card Design

- **Background:** pure white — deliberately distinct from the `color-fog` page background, so cards read as raised content rather than blending into the page.
- **Border + shadow together, not either alone:** `color-hairline` 1px border plus `shadow-sm`. The hairline keeps edges crisp even where a subtle shadow might not render distinctly on every display; the shadow adds just enough separation that the border doesn't feel like a flat outline.
- **Padding:** `space-base` (16px) for compact cards (dashboard KPIs), `space-lg` (24px) for content cards.
- **Radius:** `radius-md` (10px).
- **Header (where present):** H3 typography, with an optional right-aligned action (`View all`) — never a card with two competing headline treatments.
- **Clickable cards:** on hover, `shadow-md` and a barely-there background tint, transitioning per §20's timing — the elevation change itself is the affordance; no separate "click here" label needed.

## 16. Modal Design

- **Overlay:** `color-ink` at 40% opacity behind the modal.
- **Container:** white, `radius-md`, `shadow-lg`. Width scales to content: confirmations ~400px, forms ~480–640px, detail views up to ~800px — never one fixed width forced onto every use case.
- **Header:** H2 title, close icon top-right.
- **Footer:** actions right-aligned, secondary action (`Cancel`) to the left of the primary action — the primary action is always the rightmost, matching near-universal platform convention; this is exactly the kind of pattern where "different for its own sake" would cost users real hesitation.
- **Destructive confirmations** (cancel a booking, reject a refund): the primary button itself uses `color-danger`, not the brand teal — the button's own color carries the weight of the action, consistent with §2's "status is data, not decoration" applied to actions as well as labels.
- **Focus trap:** keyboard focus is contained within the modal while open; `Escape` closes it (except mid-submission). This is a hard accessibility requirement, not a nice-to-have (§22).
- **Motion:** fade + scale from 0.96→1 + slight upward slide, 200ms ease-out (§20).

## 17. Buttons

| Variant | Background | Text | Use |
|---|---|---|---|
| Primary | `color-primary` | white | The one primary action per view — never more than one competing for emphasis |
| Secondary | white, `color-hairline` border | `color-ink` | Cancel, Back, secondary actions |
| Ghost | transparent | `color-primary` | Low-emphasis / tertiary actions |
| Danger | `color-danger` | white | Destructive actions specifically — Cancel booking, Reject refund, Delete |

- **Sizes:** sm (32px, inline table actions), md (40px, default), lg (48px, rare — login, standalone CTAs).
- **States:** hover darkens (`color-primary-dark` for primary); active/pressed adds a 0.98 scale (§20); disabled drops to 40% opacity with pointer-events removed; loading replaces the label with a spinner *without changing the button's width*, so the surrounding layout doesn't jump.
- **Icon buttons:** square, same height as their text-button equivalent, single clear purpose (close, delete) — never a mystery icon with no adjacent label anywhere in the flow.
- **Labels are commands, not descriptions:** `Save changes`, `Cancel booking`, `Approve refund` — never `Submit` or `OK`. See §24.

## 18. Status Badges

Colors are already fixed by the enum mapping in §3 — this section is the *shape* of the badge, and it isn't one fixed shape: density decides which treatment applies.

**In tables (many rows at once):** a 6px solid dot in the full-strength status color, plus a sentence-case label in `color-ink` — no background pill. Forty colored pills stacked in a column compete with each other; a small dot is calm at density and still fully legible.

**In detail views (one status, more prominent):** the fuller pill treatment — `radius-full`, background at 10–12% tint of the status color, text in the full-strength status color, Inter 500, 12px, sentence case (not uppercase — a wall of uppercase pills reads as louder than the information warrants).

Both treatments always pair color with a text label — never a bare colored dot or bare colored pill with no word attached (§2, principle 5; §22).

## 19. Charts

Chart.js, per the stated stack.

- **Color:** `color-primary` for a single data series (e.g. the revenue trend line). Semantic colors (§3) are used *only* when a chart is explicitly showing a status breakdown — a "bookings by status" chart uses the exact same six hues as the badges, not a fresh palette invented for that one chart.
- **Type by purpose, not by default:** line charts for trends over time (revenue, occupancy), bar charts for comparisons (revenue by room type), donut charts for composition (payment method mix). Picking the chart type that matches the question being asked is part of the design, not an implementation afterthought.
- **Restraint:** no 3D effects, no heavy gradients, no bouncy load-in animation — a brief 200ms fade/grow on first render, and nothing on data updates. A chart re-rendering after every filter change doesn't need to re-announce itself with a flourish every time.
- **Gridlines:** `color-hairline` at reduced opacity; axis labels use the micro-label typography from §4.
- **Tooltips:** white background, `shadow-md`, values formatted with the same tabular/currency rules as everywhere else in the system — a tooltip showing `$1234.5` instead of `$1,234.50` would undercut every other careful number-formatting decision in this document.

## 20. Animation & Motion (60 FPS)

Motion here has a functional job, not just an aesthetic one: this interface is used for entire shifts, and an interface that performs a little flourish every time it does something ordinary becomes fatiguing by hour three. Restraint is a usability requirement, not just a taste preference.

**Used deliberately:**
- Page/route transitions: 150–200ms fade.
- Modal open/close: per §16.
- Toast notifications: slide in from top-right, auto-dismiss with a subtle progress indicator.
- Button press: 0.98 scale, 100ms — confirms the click registered.
- **Status-change confirmation:** when an action changes a status (check-in succeeds, a payment completes), the affected badge gets a brief 300ms color transition — this is the one animation carrying real information (a state genuinely changed) rather than decorating an already-static screen.

**Deliberately not used:**
- Staggered row-by-row reveal animations on table load — a table opened fifty times a shift doesn't need to perform an entrance every time; it needs to just be there.
- Scroll-triggered reveals — a marketing-site pattern with no place in a dashboard, where content should be present, not discovered.
- Any animation on dense repeated elements (badges, table cells) beyond the one status-change pulse above.

**Hard technical rule for hitting 60 FPS:** animate only `transform` and `opacity`. Never animate `width`, `height`, `top`, or `left` directly — these force layout recalculation on every frame and cannot reliably hit 60 FPS regardless of how simple the animation looks on paper. This is the single most important line in this section for whoever implements it.

**Reduced motion:** every animation above respects `prefers-reduced-motion` — decorative and non-essential motion is disabled outright for users who've set that OS-level preference; state changes still communicate (via the badge/color change itself), just without the transition.

## 21. Responsive Breakpoints

Tailwind's default breakpoints, kept rather than replaced — there's no real benefit to inventing a custom scale when the framework's own grain already fits.

| Breakpoint | Width | Behavior change |
|---|---|---|
| `sm` | 640px | Single-column forms become comfortable; KPI cards remain single-column |
| `md` | 768px | Sidebar collapses to a hamburger-triggered overlay below this width |
| `lg` | 1024px | KPI row goes to 4-across; Room Status Board shows full tile grid rather than a scroll-list |
| `xl` | 1280px | Two-column layouts (e.g. booking detail + guest roster side-by-side) become available |
| `2xl` | 1536px | Content stops growing proportionally; extra width becomes margin up to the 1920px cap (§9) |

**Tables on small screens are the one place that needs a real layout change, not just reflow.** A ten-column booking table cannot usefully shrink to fit 375px. Below `md`, dense tables (Bookings, Payments, Customers) switch from a table layout to a **stacked card list** — each row becomes a compact card showing the two or three fields that matter most at a glance (e.g. guest name, dates, status badge) plus a tap target to open full detail. This is a genuine structural change, called out explicitly rather than left as an implicit "make it responsive" instruction that tends to produce a squeezed, half-working table on a phone.

## 22. Accessibility (WCAG Basics)

A practical baseline, not a certified audit — consistent with the scope already set for this project (`Project_Context.md`'s non-functional requirements). These are the concrete things worth actually doing, not a promise of full WCAG 2.1 AA compliance:

- **Contrast:** every color pairing in §3 targets AA (4.5:1 body text, 3:1 large text/UI components) — verify with a contrast checker during implementation rather than assuming the document got it right by eye.
- **Keyboard navigation:** every interactive element is reachable by `Tab` in a logical order, with the `shadow-focus` ring (§7) visible on whichever element currently has focus. Focus outlines are never removed without a replacement that's at least as visible.
- **Never color alone:** the single most important accessibility rule in this whole document, already load-bearing in §2, §3, and §18 — every status is color *plus* text *plus*, usually, an icon.
- **Real form labels:** every input has a programmatically associated `<label>`, not placeholder text standing in as the only label — placeholder text disappears the moment someone starts typing, which makes it useless as a permanent reference and is a common, easy-to-avoid accessibility failure.
- **Modal focus trap:** per §16 — focus never silently escapes to content behind an open modal.
- **Alt text:** every image (room photos, gallery) gets a real, descriptive alt attribute, not a filename or an empty string used to silence a linter.
- **Semantic HTML:** real `<button>`, `<table>`, `<nav>` elements, not `<div>`s styled to look like them — screen readers depend on the actual element, not its visual appearance.
- **Reduced motion:** per §20.

## 23. Dark Mode Strategy (Optional)

Flagged optional in scope, and reasonably so: this is a tool used at a front desk in a lit lobby, not a consumer app used in bed at midnight — dark mode is a genuine "Could" for this specific project, not a "Should," and is called out here as a strategy to build toward rather than a fully-specified second design system to build now.

**Approach:** every color in §3 becomes a CSS custom property, with a `data-theme="dark"` override set substituting new values — never a parallel, separately-maintained dark stylesheet. Light and dark mode should be the *same* design system reading two different token sets, not two designs that happen to coexist.

**Core substitutions, as a starting point (exact values to be finalized at implementation, not treated as final here given the "optional" scope):**

| Token | Light | Dark (starting point) |
|---|---|---|
| `color-fog` (background) | `#F5F4F0` | `#1C1B18` |
| `color-ink` (text) | `#20201C` | `#F0EFEA` |
| `color-hairline` (border) | `#E5E3DC` | `#33322C` |
| `color-primary` | `#0C5C52` | `#3D9187` — lightened; the light-mode value doesn't carry enough contrast on a dark background at the same saturation |

The six semantic status hues (§3) each need a similarly lightened dark-mode variant for the same reason — computed and contrast-checked at implementation time against the actual dark background, not reused at their light-mode values by default.

## 24. Voice & Microcopy

A short but real part of this system — inconsistent wording undermines a design system as much as inconsistent spacing does.

- **Active voice, name the actual action:** `Save changes`, not `Submit`. `Cancel booking`, not `Confirm`.
- **A label's word persists through the whole flow:** if the button says `Cancel booking`, the resulting toast says `Booking cancelled` — not a generic `Success!`. The vocabulary is how staff learn their way around the product; switching words mid-flow makes them re-learn it every time.
- **Errors state what happened and how to fix it, without apologizing or hedging:** `Check-out date must be after check-in date`, not `Oops, something went wrong.` The interface reports facts; it doesn't perform embarrassment.
- **Empty states are an invitation, not a dead end:** `No bookings yet` plus a direct `New booking` action — never a bare "No results" with nothing else on the screen.
- **Terminology matches the system's own vocabulary wherever it's already guest-facing-safe:** a booking that's `checked_in` in the database is `Checked in` on screen, not reworded to `Guest arrived` or similar — reducing the gap between what staff read and what the system actually recorded avoids a whole category of "wait, is that the same thing?" confusion.
