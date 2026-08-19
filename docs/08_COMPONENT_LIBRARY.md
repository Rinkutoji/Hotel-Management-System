# 08 — Component Library

**Project:** Hotel Management System
**Scope:** React + Tailwind CSS component library for the staff-facing SPA
**Depends on:** `07_UI_DESIGN_SYSTEM.md` (every token, color, and pattern referenced below is defined there, not reinvented here), `06_API_STANDARDS.md` (props and error handling map directly to its shapes)
**Status:** Specification only — no React code in this document, by design

## 1. Overview

This document is the component inventory: what gets built, what each one's contract with the rest of the app looks like, and where it lives. `07_UI_DESIGN_SYSTEM.md` defined the tokens (color, type, spacing) and the visual patterns (what a card looks like, what a badge looks like); this document defines the actual reusable units of code that implement those patterns, so two developers building two different screens reach for the same `<StatusBadge>` instead of each hand-rolling their own.

**Documentation depth is not uniform, on purpose.** Every component gets all seven required aspects (Purpose, Props, States, Accessibility, Responsive behavior, Variants, Usage), but components that are genuinely complex or central — `DataTable`, `StatusBadge`, `Modal`, `BookingForm`, `GuestRosterEditor`, `CurrencyAmountInput`, `RoomStatusBoard` — get full prose treatment, because the non-obvious decisions live there. Simpler, more standard components (`Button`, `TextField`, `Card`) get the same seven aspects in a tighter, table-first format, because the pattern is established once and doesn't need re-explaining fifteen times. This mirrors how `06_API_STANDARDS.md` handled its 19 modules — full worked examples where behavior is genuinely distinct, consistent tables everywhere else.

## 2. Naming Conventions

| Element | Convention | Example |
|---|---|---|
| Component name | PascalCase | `BookingForm`, `StatusBadge` |
| File name | Matches component name exactly, one component per file | `BookingForm.jsx` |
| Props | camelCase | `onCheckIn`, `roomTypes` |
| Native-attribute-mirroring props | Match the HTML attribute name exactly, no prefix | `disabled`, `required`, `readOnly` — not `isDisabled` |
| Custom boolean state props | `is`/`has` prefix | `isLoading`, `hasError` — distinguishes "computed UI state" from "a native passthrough" |
| Event handler props | `on` + PascalCase verb | `onSubmit`, `onDateChange`, `onCheckIn` |
| Compound sub-components | Dot notation on the parent | `Modal.Header`, `Modal.Footer` |
| Variant prop | Always named `variant`, string enum | `variant="primary" \| "secondary" \| "ghost" \| "danger"` |

Every `variant` value used anywhere in this document traces back to a variant already named in `07_UI_DESIGN_SYSTEM.md` — this document doesn't introduce new visual variants, only the props that expose the ones already designed.

## 3. Folder Organization

A hybrid structure: truly generic primitives live in a shared location; anything with hotel-domain meaning lives with its domain.

```
src/
  components/
    ui/            Button, TextField, Select, Checkbox, DatePicker, Badge,
                    Card, Modal, Toast, Skeleton, EmptyState, Avatar,
                    Pagination, Tabs, Breadcrumb — zero hotel-domain knowledge
    layout/        AppShell, Sidebar, Topbar, PageHeader, PageContainer
    utility/       ProtectedRoute, PermissionGate, ErrorBoundary, AsyncBoundary
  features/
    dashboard/
      components/  KPICard, RoomStatusBoard, RoomStatusTile, TrendChart
    bookings/
      components/  BookingForm, GuestRosterEditor, AvailabilitySearch,
                    BookingStatusTimeline, CheckInDialog, CheckOutDialog,
                    CancelBookingDialog
      hooks/       useBookings, useBooking, useCreateBooking, ...
    rooms/
      components/  RoomTypeCard, RoomTypeForm, RoomImageUploader, AmenityPicker
      hooks/
    payments/
      components/  PaymentForm, PaymentMethodProviderSelect,
                    CurrencyAmountInput, InvoiceViewer, RefundDialog
      hooks/
    reports/
      components/  ReportFilterBar, ExportButton
      hooks/
  hooks/           Cross-cutting hooks only — usePermission, useMediaQuery, useDebounce
  lib/             API client, the cn() classname helper, formatters (currency, date)
  pages/           Route-level components that compose everything above
```

**The dividing rule between `components/` and `features/`:** would this component make sense, unchanged, in a completely different application with zero hospitality knowledge? If yes, it belongs in `components/ui/` or `components/layout/`. If it has any hotel-specific meaning — a booking, a room type, a refund — it belongs in `features/[domain]/components/`. This is a test anyone on the team can apply consistently going forward, not just a snapshot of today's inventory.

## 4. Component Composition Strategy

- **Presentational components never fetch data.** Everything in this document receives data via props and emits intent via callback props (`onSubmit`, `onCheckIn`) — it never calls the API directly. Data-fetching lives in `features/[domain]/hooks/` (e.g. `useBookings()`), and page-level components wire hooks to presentational components. This keeps every component in this library testable in isolation and reusable outside whatever page it was first built for.
- **Compound components for anything with real internal structure.** `Modal`, `DataTable`, and `Tabs` use the dot-notation compound pattern (`<Modal><Modal.Header/><Modal.Body/><Modal.Footer/></Modal>`) rather than a single component with a dozen configuration props for header text, footer buttons, and body content. A monolithic prop list is harder to extend later than composition is.
- **Controlled by default.** Form components (`TextField`, `Select`, `DatePicker`) take `value`/`onChange` as controlled inputs — this pairs cleanly with a form library (React Hook Form or similar) managing state at the form level, rather than components managing their own hidden internal state that the form has to reach into.
- **Variant management via `class-variance-authority` (or equivalent), not hand-written conditional className strings.** Any component with more than one axis of variation (`Button` has `variant` × `size` × state) accumulates a combinatorial className problem fast if handled with ad hoc template strings. `cva` (or a similar utility) plus `tailwind-merge`/`clsx` for consumer-supplied overrides is the recommended pattern — this is an implementation detail worth deciding now, since retrofitting it after fifteen components exist is real, avoidable rework.
- **Accessibility lives in the shared component, not in each consumer's memory.** `Modal`'s focus trap, `DataTable`'s keyboard-sortable headers, `StatusBadge`'s never-color-alone rule — all implemented once, inside the component, so every screen that uses them gets the behavior for free rather than depending on whoever builds that screen remembering to add it.

## 5. How To Read This Document

Each component entry uses the same seven-part shape. Where a state genuinely doesn't apply (a static `Card` has no `loading` state of its own, for instance), it's omitted rather than padded out with "N/A" — an omission is itself information about the component.

## 6. Layout Components

### AppShell

*Purpose.* The root authenticated-app frame — sidebar, top bar, and content area, implementing `07_UI_DESIGN_SYSTEM.md` §10.

| Prop | Type | Default | Description |
|---|---|---|---|
| `children` | node | required | Routed page content |

**States:** none of its own — it's a structural wrapper.
**Accessibility:** includes a visually-hidden "skip to main content" link as its first focusable element; landmark roles (`nav`, `header`, `main`) wrap the three regions.
**Responsive:** sidebar becomes a hamburger-triggered overlay below `md` (§21 of the design system).
**Variants:** none — a single shell for the entire authenticated app.
**Usage:** wraps every authenticated route. The public review submission page (`06_API_STANDARDS.md` §15.17) deliberately does not use `AppShell` — it has no sidebar, no nav, no logged-in context to frame.

### Sidebar

| Prop | Type | Default | Description |
|---|---|---|---|
| `collapsed` | boolean | `false` | Icon-only rail vs. full 240px width |
| `onToggleCollapse` | function | required | |
| `children` | node | required | `NavGroup`/`NavItem` content |

**States:** expanded, collapsed, mobile-overlay-open.
**Accessibility:** `<nav>` landmark; the collapse toggle button carries `aria-expanded`.
**Responsive:** fixed-position rail at `md` and above; a scrim-backed overlay panel below `md`, closing on scrim click or `Escape`.
**Usage:** rendered once, inside `AppShell` — never instantiated per-page.

### Topbar

| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | required | Current page title / breadcrumb anchor |
| `onSearchChange` | function | — | Global search |
| `children` | node | — | Slot for notifications bell, user menu |

**Responsive:** the search field collapses to an icon-triggered overlay below `md`, rather than competing for space with the title and user menu on a narrow screen.
**Accessibility:** `<header>` landmark.

### PageHeader

| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | required | Renders as the page's single H1 |
| `description` | string | — | Optional supporting line beneath the title |
| `actions` | node | — | Slot for the page's primary action button(s) |

**Usage:** exactly one per page, at the top of the content area — this is what enforces "one H1 per page" from the design system's typography rules without relying on developers to remember it.

### PageContainer

| Prop | Type | Default | Description |
|---|---|---|---|
| `children` | node | required | |
| `maxWidth` | `'default'` \| `'wide'` \| `'full'` | `'default'` | `'wide'` for data-table-heavy pages; `'full'` for the Room Status Board |

**Usage:** applies the padding and width-cap rules from `07_UI_DESIGN_SYSTEM.md` §9 in one place, so no page hand-codes its own container padding.

## 7. Navigation Components

### NavItem

| Prop | Type | Default | Description |
|---|---|---|---|
| `icon` | Lucide icon component | required | |
| `label` | string | required | |
| `href` | string | required | |
| `permission` | string | required | The Spatie permission string from `06_API_STANDARDS.md` §5 gating this item |
| `active` | boolean | derived from router | |

**Accessibility:** `aria-current="page"` when active.
**Usage:** rendered by `Sidebar` only when the current user holds `permission` — not rendered at all, not shown disabled/grayed. This is the enforcement mechanism behind `07_UI_DESIGN_SYSTEM.md` §11's "a Receptionist never sees a Staff link they'd be blocked from" rule; the rule lives here, in one place, not re-implemented per nav item.

### NavGroup

| Prop | Type | Default | Description |
|---|---|---|---|
| `items` | `NavItem` props array | required | |
| `dividerBefore` | boolean | `false` | Renders the structural divider used before the Administration section |

### Breadcrumb

| Prop | Type | Default | Description |
|---|---|---|---|
| `items` | `{ label, href? }[]` | required | Last item has no `href` — it's the current page |

**Accessibility:** `<nav aria-label="Breadcrumb">` wrapping an ordered list — not a `div` with separators, so assistive tech announces it as actual navigation, not decorative text.

### Tabs

Compound component: `<Tabs><Tabs.List><Tabs.Tab>…</Tabs.Tab></Tabs.List><Tabs.Panel>…</Tabs.Panel></Tabs>`.

**Accessibility:** full ARIA tabs pattern — `role="tablist"`/`role="tab"`/`role="tabpanel"`, `aria-selected`, and left/right arrow keys move focus between tabs (not just `Tab` key, which should move *out* of the tab list per the standard pattern).
**Usage:** e.g. a booking detail page's Guests / Payments / Taxes sub-views. Not used for anything that isn't a genuine set of peer views over the same object — it's not a generic layout device.

## 8. Form Components

### Button

| Prop | Type | Default | Description |
|---|---|---|---|
| `variant` | `'primary'` \| `'secondary'` \| `'ghost'` \| `'danger'` | `'secondary'` | Maps directly to `07_UI_DESIGN_SYSTEM.md` §17 — no fifth variant exists |
| `size` | `'sm'` \| `'md'` \| `'lg'` | `'md'` | |
| `loading` | boolean | `false` | Replaces label with a spinner without changing button width |
| `disabled` | boolean | `false` | |
| `icon` | Lucide icon | — | |
| `iconPosition` | `'left'` \| `'right'` | `'left'` | |
| `fullWidthOnMobile` | boolean | `false` | Common for form-submit buttons in single-column mobile layouts |
| `onClick` | function | — | |

**States:** default, hover (`color-primary-dark` for primary), active/pressed (0.98 scale), disabled, loading.
**Accessibility:** a real `<button>` element; `disabled` uses the native attribute (automatically removed from tab order, not just visually dimmed); `aria-busy="true"` while loading.
**Variants:** exactly four, per §17 of the design system.
**Usage:** never more than one `primary` button visible in a given view — every other action in that view is `secondary` or `ghost`. `danger` is reserved for destructive actions specifically (cancel, reject, delete), never used for emphasis alone.

### TextField

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `value` / `onChange` | string / function | required | Controlled |
| `type` | `'text'` \| `'email'` \| `'tel'` \| `'password'` | `'text'` | |
| `error` | string | — | |
| `helpText` | string | — | |
| `required` | boolean | `false` | |
| `disabled` | boolean | `false` | |

**States:** default, focus (`shadow-focus` ring), error, disabled — per `07_UI_DESIGN_SYSTEM.md` §14.
**Accessibility:** a real `<label htmlFor>` associated with the input — never placeholder text standing in as the only label. `aria-invalid` and `aria-describedby` (pointing at the error message) are set automatically when `error` is present.
**Usage:** the default text input everywhere. For money, use `CurrencyAmountInput` (§14), not this component with a manually added `$` prefix.

### Select

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `value` / `onChange` | required | |
| `options` | `{ value, label }[]` | required | |
| `error` | string | — | |
| `placeholder` | string | — | |

**Usage:** built on the native `<select>` element for short, closed option lists (room status, payment method) — native selects get correct mobile OS picker behavior and full keyboard/screen-reader support for free. Reserve a searchable combobox pattern only for lists long enough that scanning them is the bottleneck (e.g. a future customer picker with hundreds of entries) — that's a distinct, heavier component, not a variant of this one.

### Textarea

Same prop shape and states as `TextField`, multi-line. Used for `bookings.cancellation_reason`, `refunds.reason`, `customers.notes`, `reviews.comment` moderation view.

### Checkbox

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `checked` / `onChange` | required | |
| `disabled` | boolean | `false` | |

**Accessibility:** a real `<input type="checkbox">` paired with a `<label>`, not a styled `<div>` — this is the difference between something a screen reader announces correctly and something it announces as nothing at all.

### RadioGroup

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `value` / `onChange` | required | |
| `options` | `{ value, label }[]` | required | |

**Usage:** anywhere a choice must be mutually exclusive by construction, not just by validation — the clearest example in this system is the primary-guest selector inside `GuestRosterEditor` (§12), which uses this component specifically *because* a radio group makes "more than one primary guest" structurally impossible to select, rather than relying on a validation message after the fact.

### DatePicker

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `value` / `onChange` | required | |
| `minDate` / `maxDate` | Date | — | |
| `error` | string | — | |

**Accessibility:** built on a maintained date-picker library with a known-correct keyboard/ARIA implementation (a full accessible calendar grid — arrow-key navigation, month announcement, correct focus management) rather than hand-rolled — date-picker accessibility is a well-known place for custom implementations to quietly fail.

### DateRangePicker

*Purpose.* Selects a check-in/check-out pair as one unit — used in availability search and booking creation, where the two dates are never independently meaningful.

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `startDate` / `endDate` | Date | required | |
| `onChange` | `({ startDate, endDate }) => void` | required | Fires once a complete range is picked |
| `minDate` | Date | today | Can't book a date in the past |
| `disabledDates` | `Date[]` or range list | — | For checking one specific room's availability — populated from that room's existing bookings and `room_blocks` (`05_DATABASE_DESIGN.md` §4.3) so an already-booked or blocked range is visibly unselectable, not just rejected after submission |

**States:** default, selecting-start, selecting-end (start picked, awaiting end), range-selected.
**Accessibility:** same maintained-library recommendation as `DatePicker`, extended to handle a linked start/end selection without breaking keyboard flow between the two.
**Usage:** the primary control for `GET /room-types/{id}/availability` (`06_API_STANDARDS.md` §15.5) and for setting `bookings.check_in_date`/`check_out_date` at creation.

### FileUpload

*Purpose.* Implements the file upload standard from `06_API_STANDARDS.md` §12 — used for room images, gallery images, avatars, hotel logo.

| Prop | Type | Default | Description |
|---|---|---|---|
| `onUpload` | `(files) => void` | required | |
| `accept` | string | `'image/jpeg,image/png,image/webp'` | Matches §12 exactly |
| `maxSize` | number (bytes) | 5MB | Matches §12 exactly |
| `multiple` | boolean | `false` | `true` for room images |
| `value` | existing file/URL list | — | For the edit case |

**States:** idle, dragging-over, uploading (with progress), error (specific message — "File too large" / "Unsupported file type," never a generic failure), success.
**Accessibility:** drag-and-drop is a progressive enhancement, not the only path in — the drop zone is also a real, keyboard-focusable, `Enter`/`Space`-activatable control that opens the native file picker. Drag-and-drop alone would silently exclude keyboard and screen-reader users entirely.
**Usage:** `room_images` (multiple), `gallery_images` (multiple), `users.avatar_path` / `settings.logo_path` (single).

### FormField

*Purpose.* The generic label/error/help-text/required-asterisk wrapper specified in `07_UI_DESIGN_SYSTEM.md` §14. `TextField`, `Select`, `Textarea`, and `Checkbox` all compose this internally — consumers reach for those directly in the common case, and drop down to `FormField` only when wrapping a genuinely custom input that doesn't have its own dedicated component yet.

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | |
| `htmlFor` | string | required | Must match the wrapped input's `id` |
| `error` | string | — | |
| `helpText` | string | — | |
| `required` | boolean | `false` | Renders the `color-stone` asterisk from §14 — not `color-danger` |

### SearchInput

| Prop | Type | Default | Description |
|---|---|---|---|
| `value` / `onChange` | required | |
| `placeholder` | string | required | A real example value, not a generic "Search…" (per the writing guidance in §24 of the design system) |
| `onClear` | function | — | |

**Usage:** the top bar's global search, and the per-module search on Customers and the flat Booking Guests lookup (`06_API_STANDARDS.md` §15.9/§15.10) — same component, different `placeholder` and search scope passed in by the consuming page.

## 9. Data Display Components

### DataTable

*Purpose.* The single table implementation behind every list view in the system — Bookings, Customers, Payments, Rooms, Reports. One component, so a fix or improvement (better empty state, better mobile behavior) lands everywhere at once instead of N times.

| Prop | Type | Default | Description |
|---|---|---|---|
| `columns` | `{ key, label, sortable?, align?, render? }[]` | required | `render` overrides default cell rendering — used for the status column (§18) and numeric columns |
| `data` | array | required | |
| `loading` | boolean | `false` | |
| `error` | string \| null | `null` | |
| `emptyState` | `{ title, description, action? }` | — | Passed straight to `EmptyState` |
| `pagination` | `{ currentPage, perPage, total, onPageChange }` | — | Mirrors `06_API_STANDARDS.md` §8's `meta` shape field-for-field, so wiring an API response into this prop is a direct pass-through, not a reshaping step |
| `sortBy` / `sortDirection` / `onSortChange` | string / `'asc'\|'desc'` / function | — | Matches the `?sort=field` / `?sort=-field` convention from §9 of the API doc |
| `onRowClick` | `(row) => void` | — | |
| `renderMobileCard` | `(row) => node` | — | See Responsive below |
| `variant` | `'default'` \| `'compact'` | `'default'` | `compact` for nested tables (e.g. a payments list embedded in a booking detail view) |

**States:** default, loading (skeleton rows via `Skeleton`, §10 — never a spinner blocking the whole table), error (inline message + retry action), empty (`EmptyState`).
**Accessibility:** real `<table>`/`<thead>`/`<tbody>` markup with `scope="col"` headers — never `<div>` grids styled to look like a table. Sortable headers are real buttons, operable with `Enter`/`Space`, not click-only. Rows with `onRowClick` are also `Enter`-activatable when focused, not mouse-only.
**Responsive:** below the `md` breakpoint, `DataTable` switches to the stacked-card layout specified in `07_UI_DESIGN_SYSTEM.md` §21 automatically — internally, via a media-query check — rendering `renderMobileCard(row)` for each row instead of table markup. This is implemented once, here, so no page has to separately solve "what does this table look like on a phone."
**Usage:** every list view in the system goes through this component. A page that needs a table should never hand-roll its own `<table>`.

### Pagination

| Prop | Type | Default | Description |
|---|---|---|---|
| `currentPage` / `total` / `perPage` | number | required | |
| `onPageChange` | function | required | |

**Usage:** consumed internally by `DataTable` in the common case; exposed standalone for paginated content that isn't tabular (e.g. a photo gallery grid).

### StatusBadge

*Purpose.* The single rendering of every status value in the system — room, booking, payment, and refund status alike — implementing the color mapping and dual density treatment from `07_UI_DESIGN_SYSTEM.md` §3 and §18 exactly.

| Prop | Type | Default | Description |
|---|---|---|---|
| `status` | string | required | One of the enum values frozen in `05_DATABASE_DESIGN.md` §4 |
| `domain` | `'room'` \| `'booking'` \| `'payment'` \| `'refund'` | required | Selects which set of valid values and icon mapping applies |
| `variant` | `'dot'` \| `'pill'` | `'dot'` | `dot` for table cells, `pill` for detail-view headers — matching the density-appropriate split in §18, not a free stylistic choice per screen |
| `size` | `'sm'` \| `'md'` | `'sm'` | |

**Accessibility:** the color is never the only signal — a text label is always rendered alongside it (and an icon, in the `pill` variant), directly implementing "never color alone" from the design system's core principles and its accessibility section (§22). This is why `StatusBadge` takes `status` as a string and renders real text, rather than exposing a bare `color` prop that a well-meaning consumer could use to render a colored dot with no label.
**Usage:** any time a status value from the schema is displayed anywhere in the UI — a raw string like `checked_in` is never rendered directly as plain text on a screen.

### EmptyState

| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | string | required | Names the space — "No bookings yet," not "No results" |
| `description` | string | — | One line explaining why, or what to do |
| `action` | `{ label, onClick }` | — | A direct verb-first action, e.g. "New booking" |

**Usage:** an invitation to act, per `07_UI_DESIGN_SYSTEM.md` §24 — never a dead end with no next step offered. Consumed by `DataTable`'s empty state and used standalone (e.g. a dashboard section with nothing scheduled today).

### Avatar

| Prop | Type | Default | Description |
|---|---|---|---|
| `name` | string | required | Used to derive initials when no image is available |
| `imageUrl` | string | — | |
| `size` | `'sm'` \| `'md'` \| `'lg'` | `'md'` | |

**Usage:** user menu, staff list, customer detail header.

## 10. Feedback Components

### Modal

Compound component: `<Modal open onClose><Modal.Header/><Modal.Body/><Modal.Footer/></Modal>` — see §4 on why compound over a monolithic prop list.

| Prop | Type | Default | Description |
|---|---|---|---|
| `open` | boolean | required | |
| `onClose` | function | required | |
| `size` | `'sm'` \| `'md'` \| `'lg'` | `'md'` | ~400px / ~480–640px / ~800px, per `07_UI_DESIGN_SYSTEM.md` §16 |

**Accessibility:** focus trap while open (focus can never silently land on content behind the modal); `Escape` closes it (suppressed only mid-submission); focus returns to the triggering element on close. All implemented once, inside `Modal` itself — every consumer gets this for free rather than needing to remember to add it (§4).
**Usage:** any focused create/edit form or confirmation. Not used for content that's better served by simply navigating to its own page (a full booking detail view, for instance, is a page, not a modal).

### Toast

| Prop | Type | Default | Description |
|---|---|---|---|
| `variant` | `'success'` \| `'error'` \| `'info'` \| `'warning'` | required | Same four semantic hues as everywhere else (§3) |
| `message` | string | required | Matches the action just taken — "Booking cancelled," not "Success!" (§24) |
| `action` | `{ label, onClick }` | — | e.g. "Undo" |
| `autoDismissMs` | number | 4000 | `error` toasts default to not auto-dismissing |

**Accessibility:** `error` toasts use `role="alert"` (assertive — interrupts screen reader output, appropriate for something that needs attention now); `success`/`info`/`warning` use `role="status"` (polite — announced without interrupting).
**Usage:** transient confirmation of an action just taken. For a persistent, page-level warning that isn't tied to a single action, use `Alert` instead — the two are not interchangeable.

### Alert

| Prop | Type | Default | Description |
|---|---|---|---|
| `variant` | `'success'` \| `'error'` \| `'info'` \| `'warning'` | required | |
| `title` | string | — | |
| `description` | string | required | |
| `action` | `{ label, onClick }` | — | |
| `dismissible` | boolean | `false` | |

**Usage:** inline, persistent, part of page layout — e.g. "This booking has an outstanding balance" at the top of a booking detail view. Never used for a one-off confirmation; that's `Toast`.

### ConfirmDialog

*Purpose.* The specific "are you sure?" pattern, built on `Modal` rather than duplicating focus-trap/escape logic from scratch.

| Prop | Type | Default | Description |
|---|---|---|---|
| `open` | boolean | required | |
| `title` / `description` | string | required | |
| `confirmLabel` / `cancelLabel` | string | `'Confirm'` / `'Cancel'` | Always overridden with the real action — "Cancel booking," not "Confirm" |
| `variant` | `'default'` \| `'danger'` | `'default'` | `danger` renders the confirm button in `color-danger`, per §16 |
| `onConfirm` / `onCancel` | function | required | |

**Usage:** cancel booking, reject refund, delete a room type — anywhere an action needs a deliberate second step before it executes.

### Skeleton

| Prop | Type | Default | Description |
|---|---|---|---|
| `variant` | `'text'` \| `'rect'` \| `'circle'` | `'text'` | |
| `width` / `height` | string/number | — | |
| `count` | number | `1` | Renders multiple in sequence — e.g. skeleton table rows |

**Usage:** content placeholders during loading — `DataTable` rows, `KPICard` values. Never a spinner blocking an entire region that will resolve into structured content; reserve `Spinner` for small, genuinely indeterminate loads (a button's own loading state).

### Spinner

| Prop | Type | Default | Description |
|---|---|---|---|
| `size` | `'sm'` \| `'md'` | `'sm'` | |

**Usage:** small, inline, indeterminate loading — inside a loading `Button` (§8), or a brief inline fetch that doesn't warrant a full skeleton layout.

## 11. Dashboard Components

### KPICard

| Prop | Type | Default | Description |
|---|---|---|---|
| `label` | string | required | e.g. "Today's revenue" |
| `value` | string | required | Pre-formatted (currency/percentage) by the caller |
| `trend` | `{ direction: 'up'\|'down', percentage }` | — | vs. yesterday |
| `icon` | Lucide icon | — | |
| `loading` | boolean | `false` | Renders a `Skeleton` in place of `value` |

**Usage:** the four-across dashboard KPI row (`07_UI_DESIGN_SYSTEM.md` §12). Content is role-scoped by the page composing this component, not by `KPICard` itself — Receptionist and Manager dashboards pass different `label`/`value` sets into the same component.

### RoomStatusBoard

*Purpose.* The system's signature screen (`07_UI_DESIGN_SYSTEM.md` §12) — implemented as a composition of `RoomStatusTile`, grouped by floor.

| Prop | Type | Default | Description |
|---|---|---|---|
| `rooms` | `{ id, roomNumber, floor, status, currentGuestName?, checkOutDate? }[]` | required | |
| `groupBy` | `'floor'` | `'floor'` | Real structural grouping, not arbitrary sort (§12) |
| `onTileClick` | `(room) => void` | — | |
| `legend` | boolean | `true` | The always-visible color-to-label legend — this is accessibility infrastructure, not a decorative footnote, and shouldn't be turned off in practice |

**Accessibility:** the legend is what makes the board usable for anyone who can't reliably distinguish the five status hues by color alone — see §22's "never color alone" principle applied at board scale, not just per-tile.
**Responsive:** full tile grid at `lg` and above; a scrollable single-column list below that, per `07_UI_DESIGN_SYSTEM.md` §21.
**Usage:** the dashboard, and nowhere else — this isn't the component used for the Rooms management list (that's `DataTable` + `StatusBadge`, since a CRUD list has different needs than an at-a-glance overview).

### RoomStatusTile

| Prop | Type | Default | Description |
|---|---|---|---|
| `roomNumber` | string | required | |
| `status` | room status enum | required | |
| `currentGuestName` / `checkOutDate` | string | — | Shown in the hover/tap popover for `occupied`/`reserved` rooms only |
| `onClick` | function | — | |

**States:** default, hover (reveals the guest popover), focus-visible (keyboard equivalent of hover).
**Usage:** never used standalone outside `RoomStatusBoard` — it has no meaning without the floor-grouping context around it.

### TrendChart

| Prop | Type | Default | Description |
|---|---|---|---|
| `data` | series data | required | |
| `type` | `'line'` \| `'bar'` \| `'donut'` | `'line'` | Line for trends over time, bar for comparisons, donut for composition — per `07_UI_DESIGN_SYSTEM.md` §19 |
| `dateRange` / `onDateRangeChange` | — | — | |

**Usage:** the dashboard trend chart *and* every chart in the Reports module (§15) — there is no separate `ReportChart` component. A report's chart is this same component with different `data` and `type` passed in; inventing a parallel component for the same job would just be two things to keep visually consistent instead of one.

*Note on "Recent Bookings":* the dashboard's recent-bookings list is `DataTable` with `variant="compact"`, a fixed small column set, and a "View all" link below it — not a bespoke component. Composing the existing table rather than building a new one for a slightly different context is the same discipline as the `TrendChart` note above.

## 12. Booking Components

### BookingForm

*Purpose.* Creates or edits a booking — the most complex form in the system, composing `DateRangePicker`, `Select`, and `GuestRosterEditor`.

| Prop | Type | Default | Description |
|---|---|---|---|
| `mode` | `'create'` \| `'edit'` | required | In `edit` mode, most fields lock once the booking is `checked_in`, per `06_API_STANDARDS.md` §15.11 |
| `initialValues` | booking shape | — | |
| `roomTypes` | array | required | |
| `onSubmit` | function | required | |
| `serverError` | `{ message, error_code, errors? }` | — | The raw error response from `06_API_STANDARDS.md` §11/§16 |

**Server error mapping** — this form doesn't show a generic failure banner for every error; it routes by `error_code`:

| `error_code` | Surfaced as |
|---|---|
| `ROOM_NOT_AVAILABLE` | Form-level `Alert` — it's about the type+date combination, not any single field |
| `ROOM_TYPE_MISMATCH` | Field error on the room-assignment control |
| `PRIMARY_GUEST_REQUIRED` | Surfaced inside `GuestRosterEditor` directly |
| anything else / plain validation `errors` | Standard field-level errors via `FormField` |

**Usage:** booking creation and the limited pre-check-in edit flow. Not used for check-in, check-out, or cancellation — those are distinct actions with their own dialogs (below), not edits to this form.

### GuestRosterEditor

*Purpose.* Manages the `booking_guests` roster for one booking, including the single-primary-guest rule from `05_DATABASE_DESIGN.md` §6.2.

| Prop | Type | Default | Description |
|---|---|---|---|
| `guests` | `{ id?, fullName, isPrimary, isChild, idType?, idNumber?, nationality? }[]` | required | |
| `onChange` | function | required | |
| `maxGuests` | number | — | Informational, from the booked room type's `max_adults`/`max_children` — not a hard block (§9.6 of the schema doc: registration and headcount are deliberately allowed to drift) |

**Usage:** the primary-guest selector is a `RadioGroup`, not a column of independent checkboxes — this makes "zero primary guests" and "two primary guests" impossible to construct from the UI itself, rather than something caught by validation after submission. This is the concrete UI answer to an app-layer rule that lives in the API (`06_API_STANDARDS.md` §6.2/§16): the interface makes the invalid state unrepresentable instead of just rejecting it.

### AvailabilitySearch

*Purpose.* The entry point into booking creation — searches room-type availability before a booking is ever created.

| Prop | Type | Default | Description |
|---|---|---|---|
| `roomTypes` | array | required | |
| `onSearch` | `({ roomTypeId?, checkIn, checkOut, adults, children }) => void` | required | |

Composes `DateRangePicker`, a room-type `Select` (optional — search can be "any type"), and guest-count inputs. Results render as `RoomTypeCard`s (§13) each showing an available-room count for the searched range, with a "Book this type" action that hands off into `BookingForm` pre-filled.

### BookingStatusTimeline

| Prop | Type | Default | Description |
|---|---|---|---|
| `booking` | booking shape with status history timestamps | required | |

**Usage:** a genuine numbered sequence (created → confirmed → checked in → checked out, with the cancelled/no-show branch shown distinctly) — a legitimate use of sequential numbering per `07_UI_DESIGN_SYSTEM.md`'s "structural devices should encode real information" principle, unlike a decorative step-count used where there's no real order.

### CheckInDialog, CheckOutDialog, CancelBookingDialog

All three compose `ConfirmDialog` (§10) rather than being built from scratch — the only differences are the extra content each one needs:

- **CheckInDialog** adds an optional room-assignment `Select`, shown only if `room_id` isn't already set — matching `06_API_STANDARDS.md` §15.11's check-in endpoint accepting `room_id` inline.
- **CheckOutDialog** adds an outstanding-balance `Alert` if the booking isn't fully settled, matching the API's `409` case for an unsettled check-out.
- **CancelBookingDialog** uses `variant="danger"` and adds a required `Textarea` for `cancellation_reason` — the confirm action is disabled until a reason is entered, since the API requires it (`06_API_STANDARDS.md` §15.11).

## 13. Room Components

### RoomTypeCard

| Prop | Type | Default | Description |
|---|---|---|---|
| `roomType` | `{ name, basePrice, primaryImage, amenities }` | required | |
| `onClick` | function | — | |
| `availableCount` | number | — | Only populated in the `AvailabilitySearch` results context (§12) |

**Usage:** the room-type management grid, and the results list inside `AvailabilitySearch`. Same component, `availableCount` present or absent depending on context.

### RoomTypeForm

Standard `mode`/`initialValues`/`onSubmit` shape (§12's `BookingForm` pattern, without the guest-roster complexity). Composes `TextField`, `Textarea`, `AmenityPicker`, and a `MoneyInput` for `base_price`.

**`MoneyInput`** (a small primitive introduced here, living in `components/ui/`): a `$`-prefixed, tabular-nums, right-aligned numeric field for single-currency USD amounts — `room_types.base_price`, `refunds.amount` display. This is deliberately a separate, simpler component from `CurrencyAmountInput` (§14): `base_price` is always USD with no exchange-rate concept, and giving it the full dual-currency input would expose complexity that field can never actually use.

### RoomImageUploader

Composes `FileUpload` (§8) plus a reorderable gallery grid matching `room_images.sort_order`, and a "set as primary" action per image matching `room_images.is_primary`.

**Accessibility:** drag-to-reorder has a keyboard-operable equivalent — explicit "move up" / "move down" buttons on each image, focusable and screen-reader-labeled — for the same reason `FileUpload`'s drop zone isn't drag-only (§8). Reordering by drag alone is another classic, easy-to-miss accessibility gap, worth naming explicitly rather than assuming "drag and drop" is a complete answer.

### AmenityPicker

| Prop | Type | Default | Description |
|---|---|---|---|
| `selectedAmenityIds` | number[] | required | |
| `allAmenities` | `{ id, name, icon }[]` | required | |
| `onChange` | function | required | |

**Usage:** a multi-select checkbox/tag picker for the `room_type_amenities` many-to-many relationship (`05_DATABASE_DESIGN.md` §4.3), wired to `PUT /room-types/{id}/amenities` (`06_API_STANDARDS.md` §15.5) — the picker syncs the full list on submit, matching that endpoint's replace-not-append semantics.

## 14. Payment Components

### PaymentForm

Composes `PaymentMethodProviderSelect` and `CurrencyAmountInput`. On submit, maps the `PROVIDER_REQUIRED` error code (`06_API_STANDARDS.md` §16) to a field error on the provider control — the same server-error-routing discipline as `BookingForm` (§12).

### PaymentMethodProviderSelect

*Purpose.* The one component that visibly implements the method/provider relationship from `06_API_STANDARDS.md` §15.13–15.14 — this is the clearest example in the whole library of a UI control whose behavior is genuinely data-driven rather than hardcoded.

| Prop | Type | Default | Description |
|---|---|---|---|
| `methods` | `{ id, code, name, requiresProvider }[]` | required | |
| `providers` | `{ id, code, name }[]` | required | |
| `selectedMethodId` / `onMethodChange` | required | |
| `selectedProviderId` / `onProviderChange` | required | |

**Usage:** the provider `Select` only renders as a required field when the currently-selected method's `requiresProvider` is `true` — reading that flag off the method object, not a hardcoded `if (method === 'khqr')` check anywhere in this component. Adding a fourth payment method later changes this control's behavior automatically, with zero code change here, exactly matching the reasoning already documented in `06_API_STANDARDS.md` §15.13.

### CurrencyAmountInput

*Purpose.* Implements the dual-currency cash-payment case from `06_API_STANDARDS.md` §15.12 — the input a receptionist uses when a guest hands over KHR instead of USD.

| Prop | Type | Default | Description |
|---|---|---|---|
| `currency` / `onCurrencyChange` | `'USD'` \| `'KHR'` | `'USD'` | |
| `amountTendered` / `onAmountTenderedChange` | number | — | The physical amount received, in `currency` |
| `exchangeRate` / `onExchangeRateChange` | number | — | Only rendered when `currency !== 'USD'` |

**Behavior:** when `currency` is `USD`, this is a plain `MoneyInput`. When it isn't, an exchange-rate field appears and a **read-only** computed USD-equivalent preview is shown beneath it (`amountTendered ÷ exchangeRate`) — read-only because, exactly as specified in `06_API_STANDARDS.md` §15.12, the client never gets to assert the final canonical amount; this preview is UX feedback only, and the server recomputes the authoritative figure from the same two numbers on submit. The component doesn't pretend otherwise.
**Usage:** the payment-recording flow, wherever `payments.currency`/`.exchange_rate`/`.amount_tendered` are captured.

### InvoiceViewer

| Prop | Type | Default | Description |
|---|---|---|---|
| `invoice` | invoice shape | required | |
| `onDownload` | function | required | Hits `GET /invoices/{id}/download` (`06_API_STANDARDS.md` §15.15) |

**Usage:** read-only — there's no `InvoiceForm`, matching the API's own absence of `POST`/`PATCH` on invoices (they're system-generated).

### RefundDialog

| Prop | Type | Default | Description |
|---|---|---|---|
| `mode` | `'request'` \| `'approve'` | required | Fields and available actions differ — requesting needs an amount and reason; approving is a review-and-confirm step, per the `record-payments` / `process-refunds` permission split in `06_API_STANDARDS.md` §15.16 |
| `payment` | payment shape | required | |
| `onSubmit` | function | required | |

Composes `ConfirmDialog`, `MoneyInput` (defaulting to the original payment amount, editable for partial refunds), and `Textarea` for the reason.

## 15. Report Components

### ReportFilterBar

| Prop | Type | Default | Description |
|---|---|---|---|
| `dateRange` / `onDateRangeChange` | required | |
| `additionalFilters` | filter config | — | e.g. a status `Select` on the Bookings report only |
| `onExport` | function | required | |

Composes `DateRangePicker`, any report-specific `Select`s, and an `ExportButton`.

### ExportButton

| Prop | Type | Default | Description |
|---|---|---|---|
| `onExport` | function | required | Requests `?format=csv` per `06_API_STANDARDS.md` §15.18 |
| `loading` | boolean | `false` | |

**Note:** report pages otherwise compose `DataTable` and `TrendChart` directly — there is no bespoke report-only table or chart component, for the same reason stated in §11: one component kept consistent everywhere beats two components that quietly drift apart.

## 16. Utility Components

### ProtectedRoute

| Prop | Type | Default | Description |
|---|---|---|---|
| `permission` | string | required | A permission from `06_API_STANDARDS.md` §5 |
| `children` | node | required | |

**Usage:** wraps a route definition; redirects (or shows a not-authorized state) if the current user lacks `permission`. This is the route-level half of access control — `NavItem` (§7) hides the link, `ProtectedRoute` blocks the destination even if reached by a direct URL. Both exist because either one alone is incomplete: hiding a link isn't the same as actually blocking the page.

### PermissionGate

| Prop | Type | Default | Description |
|---|---|---|---|
| `permission` | string | required | |
| `children` | node | required | |
| `fallback` | node | — | |

**Usage:** the *inline* counterpart to `ProtectedRoute` — for hiding a single element (an "Edit" button, say) within a page that a role can otherwise fully view. Not a route guard; don't reach for this where `ProtectedRoute` is the correct tool, and vice versa.

### ErrorBoundary

Standard React error boundary — catches render errors within its subtree and shows `fallback` instead of a blank white screen.

### AsyncBoundary

Combines `Suspense`, `ErrorBoundary`, and a `Skeleton` loading fallback into one wrapper, so pages loading async data get consistent loading/error handling without each one separately wiring up the same three pieces.

## 17. Appendix — Full Component Index

Every component in this document, with its folder home, as a build checklist.

| Component | Category | Location |
|---|---|---|
| AppShell, Sidebar, Topbar, PageHeader, PageContainer | Layout | `components/layout/` |
| NavItem, NavGroup | Navigation | `components/layout/` (tightly coupled to `Sidebar`) |
| Breadcrumb, Tabs | Navigation | `components/ui/` |
| Button, TextField, Select, Textarea, Checkbox, RadioGroup, DatePicker, DateRangePicker, FileUpload, FormField, SearchInput, MoneyInput | Form | `components/ui/` |
| DataTable, Pagination, StatusBadge, EmptyState, Avatar | Data Display | `components/ui/` |
| Modal, Toast, Alert, ConfirmDialog, Skeleton, Spinner | Feedback | `components/ui/` |
| KPICard, RoomStatusBoard, RoomStatusTile, TrendChart | Dashboard | `features/dashboard/components/` |
| BookingForm, GuestRosterEditor, AvailabilitySearch, BookingStatusTimeline, CheckInDialog, CheckOutDialog, CancelBookingDialog | Booking | `features/bookings/components/` |
| RoomTypeCard, RoomTypeForm, RoomImageUploader, AmenityPicker | Room | `features/rooms/components/` |
| PaymentForm, PaymentMethodProviderSelect, CurrencyAmountInput, InvoiceViewer, RefundDialog | Payment | `features/payments/components/` |
| ReportFilterBar, ExportButton | Report | `features/reports/components/` |
| ProtectedRoute, PermissionGate, ErrorBoundary, AsyncBoundary | Utility | `components/utility/` |

Fifty-eight components total, none of them duplicating another's job — every deliberate reuse (`TrendChart` serving both Dashboard and Reports, `DataTable` serving every list view, `ConfirmDialog` underlying every confirmation dialog) is called out explicitly above rather than left for someone to notice, or not, later.
