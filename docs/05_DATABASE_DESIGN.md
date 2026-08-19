# 05 — Database Design

**Project:** Hotel Management System
**Scope:** Single property, USD, English, staff-only booking (v1)
**Engine:** MySQL 8.0+ / InnoDB, via Laravel 10 Eloquent
**Status:** Finalized — ready for API design (`06_API_STANDARDS.md`)

## 1. Overview

This document is the single source of truth for the data layer. It covers every table, relationship, constraint, and index in the v1 schema, why each design decision was made, and the order in which migrations and seeders must run. It assumes no prior context — anyone picking up this project cold should be able to build the database from this file alone.

The design was shaped by a small number of recurring principles, expanded on in §9:
- Prices and taxes are **locked in at the moment of booking** and never recalculated retroactively.
- Reference data that's pure metadata (payment methods, providers, tax types) lives in **lookup tables**, so adding a new one is an `INSERT`, not a migration.
- Values that drive application *behavior* (booking/room/payment status) stay as **validated strings**, not lookup tables — new behavior always needs new code regardless of where the value lives.
- Anything MySQL cannot enforce as a schema constraint (cross-table rules, range-overlap checks) is documented explicitly as an **application-layer rule**, not silently left implicit.

## 2. Entity Relationship Diagram

```mermaid
erDiagram
  ROOM_TYPES ||--o{ ROOMS : includes
  ROOM_TYPES ||--o{ ROOM_IMAGES : has
  ROOM_TYPES }o--o{ AMENITIES : offers
  ROOM_TYPES ||--o{ BOOKINGS : booked_as
  ROOMS |o--o{ BOOKINGS : assigned_to
  ROOMS ||--o{ ROOM_BLOCKS : blocked_by
  CUSTOMERS ||--o{ BOOKINGS : makes
  USERS ||--o{ BOOKINGS : creates
  BOOKINGS ||--o{ BOOKING_GUESTS : includes
  BOOKINGS ||--o{ PAYMENTS : has
  BOOKINGS ||--o{ BOOKING_TAXES : incurs
  TAX_TYPES ||--o{ BOOKING_TAXES : applied_as
  BOOKINGS ||--o| REVIEWS : receives
  PAYMENT_METHODS ||--o{ PAYMENTS : via
  PAYMENT_PROVIDERS |o--o{ PAYMENTS : routed_through
  PAYMENTS ||--|| INVOICES : generates
  PAYMENTS ||--o{ REFUNDS : may_have

  USERS {
    bigint id PK
    string email UK
  }
  CUSTOMERS {
    bigint id PK
    string phone
  }
  ROOM_TYPES {
    bigint id PK
    string name UK
  }
  ROOMS {
    bigint id PK
    bigint room_type_id FK
    string room_number UK
  }
  ROOM_IMAGES {
    bigint id PK
    bigint room_type_id FK
  }
  AMENITIES {
    bigint id PK
    string name UK
  }
  ROOM_BLOCKS {
    bigint id PK
    bigint room_id FK
  }
  BOOKINGS {
    bigint id PK
    string booking_code UK
    bigint customer_id FK
    bigint room_type_id FK
    bigint room_id FK
    string status
  }
  BOOKING_GUESTS {
    bigint id PK
    bigint booking_id FK
    boolean is_primary
  }
  TAX_TYPES {
    bigint id PK
    string code UK
  }
  BOOKING_TAXES {
    bigint id PK
    bigint booking_id FK
    bigint tax_type_id FK
  }
  PAYMENT_METHODS {
    bigint id PK
    string code UK
  }
  PAYMENT_PROVIDERS {
    bigint id PK
    string code UK
  }
  PAYMENTS {
    bigint id PK
    bigint booking_id FK
    bigint payment_method_id FK
    bigint payment_provider_id FK
    string status
  }
  INVOICES {
    bigint id PK
    bigint payment_id FK
  }
  REFUNDS {
    bigint id PK
    bigint payment_id FK
  }
  REVIEWS {
    bigint id PK
    bigint booking_id FK
  }
```

Not shown above (no FK relationships to the core graph): `settings`, `gallery_images`, and framework/package tables (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `personal_access_tokens`, `password_reset_tokens`, `sessions`, `notifications`, `activity_log`).

## 3. Naming Conventions

| Element | Convention | Example |
|---|---|---|
| Table names | snake_case, plural | `room_types`, `bookings` |
| Primary key | always `id`, `BIGINT UNSIGNED AUTO_INCREMENT` | `id` |
| Foreign key (single-purpose) | `{singular_parent}_id` | `room_type_id`, `customer_id` |
| Foreign key (role-specific, same parent) | named for the role, not the parent | `created_by`, `cancelled_by`, `approved_by`, `processed_by`, `recorded_by` — all → `users.id` |
| Booleans | `is_` / `has_` prefix | `is_active`, `is_primary`, `is_approved` (one deliberate exception: `requires_provider` reads more naturally than the prefixed alternative) |
| Point-in-time timestamps | `_at` suffix | `paid_at`, `issued_at`, `approved_at` |
| Calendar dates (no time) | `_date` suffix | `check_in_date`, `start_date` |
| Standard timestamps | `created_at` / `updated_at` / `deleted_at` | Laravel default |
| Money | `DECIMAL(10,2)` — never `FLOAT`/`DOUBLE` | `total_amount` |
| Status / state-machine values | `VARCHAR(20)` + `CHECK`, lowercase snake_case values | `'checked_in'`, `'bank_transfer'` |
| Reference/lookup tables | always a `code` (machine-stable) + `name` (display) pair | `payment_methods.code` / `.name` |

**Two governing rules, applied consistently across every table below:**
1. If a set of values is pure reference data with no attached code behavior → lookup table (`payment_methods`, `payment_providers`, `tax_types`).
2. If the values drive state-machine logic → `VARCHAR` + `CHECK`, not a lookup table (`rooms.status`, `bookings.status`, `payments.status`, `refunds.status`).

## 4. Table Specifications

### 4.1 Identity & Access

**users** — staff only; customers never authenticate in v1.

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT |
| name | VARCHAR(150) | NOT NULL |
| email | VARCHAR(150) | NOT NULL, UNIQUE |
| email_verified_at | TIMESTAMP | NULL |
| password | VARCHAR(255) | NOT NULL |
| phone | VARCHAR(30) | NULL |
| avatar_path | VARCHAR(255) | NULL |
| is_active | BOOLEAN | NOT NULL, DEFAULT TRUE |
| last_login_at | TIMESTAMP | NULL |
| remember_token | VARCHAR(100) | NULL |
| created_at / updated_at / deleted_at | TIMESTAMP | soft delete |

*Indexes:* `UNIQUE(email)`, `INDEX(is_active)`

*Package-managed, not hand-designed:* `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (spatie/laravel-permission); `personal_access_tokens` (Sanctum); `password_reset_tokens`, `sessions` (Laravel core).

### 4.2 Guests

**customers** — the primary booker; a CRM-style record that persists across many bookings over time.

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| full_name | VARCHAR(150) | NOT NULL |
| email | VARCHAR(150) | NULL |
| phone | VARCHAR(30) | NOT NULL |
| id_type | VARCHAR(30) | NULL |
| id_number | VARCHAR(50) | NULL |
| nationality | VARCHAR(80) | NULL |
| date_of_birth | DATE | NULL |
| notes | TEXT | NULL |
| is_active | BOOLEAN | NOT NULL, DEFAULT TRUE |
| created_by | BIGINT UNSIGNED | FK → users.id, NULL |
| created_at / updated_at / deleted_at | TIMESTAMP | soft delete |

*Indexes:* `INDEX(phone)`, `INDEX(full_name)`, `INDEX(id_number)`

**booking_guests** — new in this revision. The complete occupant roster for one specific stay, including the primary guest.

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| booking_id | BIGINT UNSIGNED | FK → bookings.id, NOT NULL |
| full_name | VARCHAR(150) | NOT NULL |
| is_primary | BOOLEAN | NOT NULL, DEFAULT FALSE |
| is_child | BOOLEAN | NOT NULL, DEFAULT FALSE |
| id_type | VARCHAR(30) | NULL |
| id_number | VARCHAR(50) | NULL |
| nationality | VARCHAR(80) | NULL |
| date_of_birth | DATE | NULL |
| created_at / updated_at | TIMESTAMP | |

*Indexes:* `INDEX(booking_id)`, `INDEX(id_number)`

*Design note:* this table intentionally does **not** carry a foreign key back to `customers`. Its job is to be an immutable point-in-time identity snapshot for compliance/registration purposes — every field is copied in at booking/check-in time, not live-joined, for the same reason `rate_per_night` is snapshotted on `bookings` (see §9). `is_child` exists because many jurisdictions don't require formal ID for minors — a NULL `id_number` there is expected, not missing data.

### 4.3 Room Inventory

**room_types**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(100) | NOT NULL, UNIQUE |
| description | TEXT | NULL |
| base_price | DECIMAL(10,2) | NOT NULL |
| max_adults | TINYINT UNSIGNED | NOT NULL, DEFAULT 2 |
| max_children | TINYINT UNSIGNED | NOT NULL, DEFAULT 0 |
| size_sqm | DECIMAL(6,2) | NULL |
| is_active | BOOLEAN | NOT NULL, DEFAULT TRUE |
| created_at / updated_at / deleted_at | TIMESTAMP | soft delete |

**amenities** — `id` PK, `name VARCHAR(80)` UNIQUE, `icon VARCHAR(80)` NULL

**room_type_amenities** (pivot) — `room_type_id` FK, `amenity_id` FK, composite PK, both `ON DELETE CASCADE`

**room_images**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| room_type_id | BIGINT UNSIGNED | FK → room_types.id, NOT NULL |
| image_path | VARCHAR(255) | NOT NULL |
| is_primary | BOOLEAN | NOT NULL, DEFAULT FALSE |
| sort_order | SMALLINT UNSIGNED | NOT NULL, DEFAULT 0 |
| created_at / updated_at | TIMESTAMP | |

*Index:* `INDEX(room_type_id)`

**rooms**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| room_type_id | BIGINT UNSIGNED | FK → room_types.id, NOT NULL |
| room_number | VARCHAR(20) | NOT NULL, UNIQUE |
| floor | VARCHAR(10) | NULL |
| status | VARCHAR(20) | NOT NULL, DEFAULT 'available', `CHECK IN ('available','reserved','occupied','cleaning','maintenance')` |
| notes | TEXT | NULL |
| created_at / updated_at / deleted_at | TIMESTAMP | soft delete |

*Indexes:* `UNIQUE(room_number)`, `INDEX(room_type_id)`, `INDEX(status)`

**room_blocks** — date-ranged unavailability (maintenance, renovation, owner use), independent of guest bookings.

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| room_id | BIGINT UNSIGNED | FK → rooms.id, NOT NULL |
| start_date | DATE | NOT NULL |
| end_date | DATE | NOT NULL, `CHECK (end_date > start_date)` |
| block_type | VARCHAR(20) | NOT NULL, `CHECK IN ('maintenance','renovation','owner_use','other')` |
| reason | TEXT | NULL |
| created_by | BIGINT UNSIGNED | FK → users.id, NOT NULL |
| created_at / updated_at | TIMESTAMP | |

*Index:* `INDEX(room_id, start_date, end_date)`

### 4.4 Bookings & Tax

**bookings** — the central transactional entity.

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| booking_code | VARCHAR(20) | NOT NULL, UNIQUE |
| customer_id | BIGINT UNSIGNED | FK → customers.id, NOT NULL |
| room_type_id | BIGINT UNSIGNED | FK → room_types.id, NOT NULL |
| room_id | BIGINT UNSIGNED | FK → rooms.id, NULL |
| check_in_date | DATE | NOT NULL |
| check_out_date | DATE | NOT NULL, `CHECK (check_out_date > check_in_date)` |
| actual_check_in_at | TIMESTAMP | NULL |
| actual_check_out_at | TIMESTAMP | NULL |
| adults | TINYINT UNSIGNED | NOT NULL, DEFAULT 1, `CHECK (adults >= 1)` |
| children | TINYINT UNSIGNED | NOT NULL, DEFAULT 0 |
| status | VARCHAR(20) | NOT NULL, DEFAULT 'pending', `CHECK IN ('pending','confirmed','checked_in','checked_out','cancelled','no_show')` |
| rate_per_night | DECIMAL(10,2) | NOT NULL — locked at booking time |
| subtotal | DECIMAL(10,2) | NOT NULL |
| tax_amount | DECIMAL(10,2) | NOT NULL, DEFAULT 0 — cached sum of `booking_taxes.amount` |
| discount_amount | DECIMAL(10,2) | NOT NULL, DEFAULT 0 |
| total_amount | DECIMAL(10,2) | NOT NULL |
| deposit_required | BOOLEAN | NOT NULL, DEFAULT FALSE |
| deposit_amount | DECIMAL(10,2) | NULL, `CHECK (deposit_amount IS NULL OR deposit_amount <= total_amount)` |
| cancellation_reason | TEXT | NULL |
| cancelled_at | TIMESTAMP | NULL |
| cancelled_by | BIGINT UNSIGNED | FK → users.id, NULL |
| created_by | BIGINT UNSIGNED | FK → users.id, NOT NULL |
| created_at / updated_at / deleted_at | TIMESTAMP | soft delete |

*Indexes:* `UNIQUE(booking_code)`, `INDEX(customer_id)`, `INDEX(room_id, check_in_date, check_out_date)`, `INDEX(room_type_id, check_in_date, check_out_date)`, `INDEX(status, check_in_date)`, `INDEX(status, check_out_date)`

**tax_types**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| code | VARCHAR(30) | NOT NULL, UNIQUE |
| name | VARCHAR(80) | NOT NULL |
| rate | DECIMAL(5,2) | NOT NULL |
| calculation_order | TINYINT UNSIGNED | NOT NULL, DEFAULT 1 — lower calculates first; each tax's base = subtotal + taxes with a lower order |
| is_active | BOOLEAN | NOT NULL, DEFAULT TRUE |
| created_at / updated_at | TIMESTAMP | |

*Seed:* `('accommodation_tax','Accommodation Tax',2.00,1)`, `('vat','VAT',10.00,2)`

**booking_taxes**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| booking_id | BIGINT UNSIGNED | FK → bookings.id, NOT NULL |
| tax_type_id | BIGINT UNSIGNED | FK → tax_types.id, NOT NULL |
| taxable_base | DECIMAL(10,2) | NOT NULL — snapshotted |
| rate_applied | DECIMAL(5,2) | NOT NULL — snapshotted |
| amount | DECIMAL(10,2) | NOT NULL |
| created_at / updated_at | TIMESTAMP | |

*Indexes:* `UNIQUE(booking_id, tax_type_id)`, `INDEX(booking_id)`

### 4.5 Payments & Financial Documents

**payment_methods** — `id` PK, `code` UNIQUE, `name`, `requires_provider BOOLEAN NOT NULL DEFAULT TRUE`, `is_active`, `sort_order`, `config JSON` NULL
*Seed:* `('cash','Cash',false)`, `('khqr','KHQR',true)`, `('bank_transfer','Bank Transfer',true)`

**payment_providers** — `id` PK, `code` UNIQUE, `name`, `is_active`, `sort_order`, `config JSON` NULL
*Seed:* `bakong`, `aba`, `acleda`, `wing`, `canadia`, `other`

**payments**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| booking_id | BIGINT UNSIGNED | FK → bookings.id, NOT NULL |
| payment_method_id | BIGINT UNSIGNED | FK → payment_methods.id, NOT NULL |
| payment_provider_id | BIGINT UNSIGNED | FK → payment_providers.id, NULL |
| amount | DECIMAL(10,2) | NOT NULL, `CHECK (amount > 0)` — canonical USD value |
| currency | CHAR(3) | NOT NULL, DEFAULT 'USD' |
| exchange_rate | DECIMAL(10,4) | NOT NULL, DEFAULT 1.0000 |
| amount_tendered | DECIMAL(12,2) | NULL — actual amount received in `currency`, when not USD |
| status | VARCHAR(20) | NOT NULL, DEFAULT 'completed', `CHECK IN ('pending','completed','failed')` |
| reference_number | VARCHAR(100) | NULL |
| paid_at | TIMESTAMP | NOT NULL |
| recorded_by | BIGINT UNSIGNED | FK → users.id, NOT NULL |
| notes | TEXT | NULL |
| created_at / updated_at | TIMESTAMP | |

*Indexes:* `INDEX(booking_id)`, `INDEX(payment_method_id)`, `INDEX(payment_provider_id)`, `INDEX(status, paid_at)`

**invoices** — `id` PK, `invoice_number` UNIQUE, `booking_id` FK NOT NULL, `payment_id` FK NOT NULL UNIQUE, `amount DECIMAL(10,2)`, `issued_at TIMESTAMP` NOT NULL, `notes`, timestamps
*Indexes:* `UNIQUE(invoice_number)`, `UNIQUE(payment_id)`, `INDEX(booking_id)`, `INDEX(issued_at)`

**refunds**

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| payment_id | BIGINT UNSIGNED | FK → payments.id, NOT NULL |
| booking_id | BIGINT UNSIGNED | FK → bookings.id, NOT NULL |
| amount | DECIMAL(10,2) | NOT NULL, `CHECK (amount > 0)` |
| currency | CHAR(3) | NOT NULL, DEFAULT 'USD' |
| exchange_rate | DECIMAL(10,4) | NOT NULL, DEFAULT 1.0000 |
| amount_tendered | DECIMAL(12,2) | NULL |
| reason | TEXT | NULL |
| status | VARCHAR(20) | NOT NULL, DEFAULT 'pending', `CHECK IN ('pending','completed','rejected')` |
| processed_by | BIGINT UNSIGNED | FK → users.id, NULL |
| processed_at | TIMESTAMP | NULL |
| created_at / updated_at | TIMESTAMP | |

*Indexes:* `INDEX(payment_id)`, `INDEX(booking_id)`

### 4.6 Supporting & Standalone

**reviews** — `id` PK, `booking_id` FK NOT NULL UNIQUE, `customer_id` FK NOT NULL, `rating TINYINT` `CHECK (rating BETWEEN 1 AND 5)`, `comment`, `is_approved` DEFAULT FALSE, `approved_by` FK NULL, `approved_at`, timestamps
*Indexes:* `UNIQUE(booking_id)`, `INDEX(is_approved)`

**gallery_images** — `id`, `image_path`, `caption`, `category`, `sort_order`, `is_active`, timestamps

**settings** (single row, `id` always 1) — `hotel_name`, `address`, `phone`, `email`, `logo_path`, `check_in_time`, `check_out_time`, `currency CHAR(3) DEFAULT 'USD'`, `timezone VARCHAR(50) NOT NULL DEFAULT 'Asia/Phnom_Penh'`, `deposit_default_required`, `deposit_default_percentage`, `cancellation_window_hours`, `cancellation_fee_percentage`, `min_stay_nights`, `max_stay_nights`, `updated_at`

*Note:* `tax_rate`/`tax_inclusive` were removed from this table — tax is now fully modeled through `tax_types`/`booking_taxes`, and keeping both would create two conflicting sources of truth. `timezone` was added so "today" boundary logic (dashboard, daily reports) is a documented, data-driven setting rather than a hardcoded string somewhere in application code.

**notifications** (Laravel default), **activity_log** (spatie/laravel-activitylog) — package-managed, unchanged.

## 5. Relationships & Referential Integrity

### 5.1 Relationship Summary

- A **room type** includes many **rooms**, has many **room images**, and offers many **amenities** (many-to-many).
- A **room** may be **blocked** for date ranges independent of bookings, and is optionally assigned to many **bookings** over time.
- A **customer** makes many **bookings**; a **user** (staff) creates many bookings and may cancel them.
- A **booking** references exactly one room type and, once assigned, one room; includes a roster of **booking guests**; incurs zero or more **booking taxes**; has zero or more **payments**; may receive one **review**.
- A **tax type** is applied across many booking tax lines.
- A **payment** is made via one **payment method** and, when applicable, one **payment provider**; generates exactly one **invoice**; may have one or more **refunds**.

### 5.2 Primary & Foreign Keys

| Table | Primary Key | Foreign Keys |
|---|---|---|
| users | id | — |
| customers | id | created_by → users.id |
| booking_guests | id | booking_id → bookings.id |
| room_types | id | — |
| amenities | id | — |
| room_type_amenities | (room_type_id, amenity_id) | room_type_id → room_types.id; amenity_id → amenities.id |
| room_images | id | room_type_id → room_types.id |
| rooms | id | room_type_id → room_types.id |
| room_blocks | id | room_id → rooms.id; created_by → users.id |
| bookings | id | customer_id → customers.id; room_type_id → room_types.id; room_id → rooms.id; cancelled_by → users.id; created_by → users.id |
| tax_types | id | — |
| booking_taxes | id | booking_id → bookings.id; tax_type_id → tax_types.id |
| payment_methods | id | — |
| payment_providers | id | — |
| payments | id | booking_id → bookings.id; payment_method_id → payment_methods.id; payment_provider_id → payment_providers.id; recorded_by → users.id |
| invoices | id | booking_id → bookings.id; payment_id → payments.id |
| refunds | id | payment_id → payments.id; booking_id → bookings.id; processed_by → users.id |
| reviews | id | booking_id → bookings.id; customer_id → customers.id; approved_by → users.id |
| gallery_images | id | — |
| settings | id (always 1) | — |

### 5.3 ON DELETE Rules

| Foreign Key | Rule | Rationale |
|---|---|---|
| rooms.room_type_id | RESTRICT | never orphan booking history |
| room_images.room_type_id | CASCADE | meaningless without the type |
| room_type_amenities.* | CASCADE | pivot cleanup |
| room_blocks.room_id | CASCADE | operational data, no independent audit value |
| bookings.customer_id, .room_type_id | RESTRICT | preserve history |
| bookings.room_id | SET NULL | unassign, don't destroy the booking |
| bookings.created_by, .cancelled_by | RESTRICT | staff are deactivated, not deleted |
| booking_guests.booking_id | CASCADE | meaningless without the booking |
| booking_taxes.booking_id | CASCADE | meaningless without the booking |
| booking_taxes.tax_type_id | RESTRICT | never lose a historical tax reference |
| payments.* (all FKs) | RESTRICT | financial records are immutable |
| invoices.*, refunds.* | RESTRICT | legal/financial documents |
| reviews.booking_id | CASCADE | meaningless without the stay |
| reviews.customer_id | RESTRICT | consistent with the rest |

## 6. Constraints

### 6.1 Database-level (CHECK, enforced by MySQL 8.0.16+)

- `rooms.status`, `bookings.status`, `payments.status`, `refunds.status` — `CHECK IN (...)` against their respective allowed value sets
- `room_blocks`: `end_date > start_date`; `block_type IN (...)`
- `bookings`: `check_out_date > check_in_date`; `adults >= 1`; `deposit_amount IS NULL OR deposit_amount <= total_amount`
- `payments`, `refunds`: `amount > 0`
- `reviews`: `rating BETWEEN 1 AND 5`

### 6.2 Application-level (MySQL cannot express these — no cross-table subqueries in CHECK)

| Rule | Enforced where |
|---|---|
| No two active bookings (or a booking and a room_block) may overlap on the same room | Service layer, inside a DB transaction with row locking at write time |
| `rooms.room_type_id` must equal `bookings.room_type_id` whenever `room_id` is assigned to a booking | Service layer, at assignment/check-in time |
| Exactly one `booking_guests` row per booking must have `is_primary = true` | Service layer, when guests are created or edited |
| `payments.payment_provider_id` is required when the selected `payment_methods.requires_provider = true` | Form Request validation, driven by the `requires_provider` flag, not a hardcoded method check |

## 7. Indexing Strategy

Indexes are chosen against the queries that will actually run, not applied uniformly to every foreign key:

| Table | Index | Serves |
|---|---|---|
| bookings | (room_id, check_in_date, check_out_date) | Overlap check when assigning/validating a specific room |
| bookings | (room_type_id, check_in_date, check_out_date) | Type-level availability search |
| bookings | (status, check_in_date) | Dashboard "today's arrivals" |
| bookings | (status, check_out_date) | Dashboard "today's departures" |
| payments | (status, paid_at) | Revenue reports (always filter completed + date range together) |
| invoices | (issued_at) | Financial exports by date range |
| room_blocks | (room_id, start_date, end_date) | Same overlap-check shape as bookings |

**Known limitation, accepted as-is:** `customers.phone` / `.full_name` indexes only help prefix (`LIKE 'x%'`) searches — a standard B-tree index cannot serve a leading-wildcard `LIKE '%x%'` query at all. At a single hotel's customer volume, a full scan is fast enough that this doesn't need a `FULLTEXT` index yet; revisit if search ever feels slow or the table grows past the tens of thousands of rows.

## 8. Data Dictionary

Business meaning of each table, plus any column whose purpose isn't obvious from its name alone.

| Table | Represents |
|---|---|
| users | Staff accounts (Administrator, Manager, Receptionist) — the only accounts that authenticate |
| customers | The primary booker's CRM record — one row per person, reused across their booking history |
| booking_guests | Snapshot of every person physically staying under one specific booking, for registration/compliance |
| room_types | A sellable category (e.g., "Deluxe Double") — what's priced and marketed |
| rooms | A specific physical unit belonging to a room type |
| room_blocks | A scheduled period where a room can't be sold, for reasons other than a guest booking |
| bookings | One reservation: dates, guest, room type, assigned room, and the locked-in price |
| tax_types | The tax regime — currently Accommodation Tax and VAT, compounding in sequence |
| booking_taxes | The tax breakdown actually applied to one booking, locked in at booking time |
| payment_methods | *How* money moved: Cash, KHQR, or Bank Transfer |
| payment_providers | *Through which institution* — Bakong, ABA, ACLEDA, Wing, Canadia, or Others |
| payments | One settlement event against a booking |
| invoices | The immutable receipt generated for exactly one payment |
| refunds | Money returned against a specific prior payment |
| reviews | A guest's post-stay feedback, gated behind staff approval before it's public |
| settings | The hotel's single configuration record — profile, policy defaults, timezone |

**Non-obvious columns:**
- `tax_types.calculation_order` — determines cascading order; a tax with order 2 is calculated on subtotal *plus* every tax with order 1, not on subtotal alone.
- `payment_methods.requires_provider` — drives whether the UI/validation demands a provider selection; data-driven so a future method doesn't need a code change to get this right.
- `bookings.rate_per_night` / `subtotal` / `tax_amount` / `total_amount` — all locked at booking time; changing `room_types.base_price` or `tax_types.rate` later never alters an existing booking's numbers.
- `payments.amount` vs `.amount_tendered` — `amount` is always the USD-equivalent used everywhere else in the system; `amount_tendered` + `exchange_rate` only populate when cash was physically received in a non-USD currency.
- `booking_guests.is_child` — expected to pair with a NULL `id_number`; this is normal, not incomplete data.

## 9. Design Rationale

The recurring decisions that shape this schema, consolidated:

1. **Book the type, assign the room later.** `bookings.room_type_id` is required; `bookings.room_id` is nullable. Availability is sold at the type level (how hotels actually operate — you sell "a Deluxe Double," not "room 214" — until a specific unit is assigned at or before check-in).
2. **Prices and taxes are locked in, not recalculated.** `rate_per_night`, `subtotal`, `tax_amount`, `total_amount` are stored, not derived live from `room_types`/`tax_types`. This is a deliberate departure from strict 3NF — recalculating retroactively when a price or tax rate changes later would silently alter historical bookings, which is a correctness bug, not a feature.
3. **Payment Method and Payment Provider are independent dimensions.** ABA can appear as a provider whether the method was KHQR (guest scanned via their ABA app) or Bank Transfer (guest wired to the hotel's ABA account). Modeling them as one combined list would mean a combinatorial explosion of rows; modeling them separately lets either be extended — a new provider is one `INSERT`, never a migration.
4. **Lookup table vs. validated string is a deliberate, consistent split, not an inconsistency.** Payment methods/providers/tax types are pure reference data — no code behaves differently based on which provider was used — so they're lookup tables. Booking/room/payment/refund status values drive actual state-machine logic (check-in triggers room-status changes, cancellation triggers refund eligibility) — a new status always needs a code change regardless of where the value lives, so making status database-editable would be misleading. Both patterns appear in this schema on purpose.
5. **"Path-through" foreign keys are intentional, not oversights.** `invoices.booking_id`, `refunds.booking_id`, `reviews.customer_id` are each derivable through one join and are, on paper, a 3NF violation. They're kept because the rows they live on are write-once — payments, invoices, and refunds are never edited after creation — so the update anomaly 3NF exists to prevent cannot occur here. The join savings on common queries ("all invoices for this booking") are worth the theoretical redundancy.
6. **`booking_guests` is a compliance snapshot, decoupled from both `customers` and from `bookings.adults`/`.children`.** It doesn't reference `customers` because its job is to record who was physically present for one stay, independent of whether that person has any ongoing CRM relationship. It's also deliberately *not* reconciled against the adult/children counts — those drive pricing/capacity checks and must never block a check-in just because one companion's ID hasn't been entered yet. The trade-off: nothing stops the two from drifting apart (e.g., 2 adults counted, only 1 guest registered). That's accepted as a soft, UI-level warning opportunity rather than a hard constraint, since blocking on it would be operationally worse than the drift itself.
7. **Cambodia's tax structure is compounding, not flat.** Accommodation Tax (2%) applies to the room charge; VAT (10%) applies on top of room charge *plus* Accommodation Tax. `tax_types.calculation_order` models this generally — it degrades gracefully to simple parallel taxes if a flat model is ever all that's needed, so it isn't over-fit to this one case.
8. **Currency capture on payments/refunds exists because Cash is genuinely dual-currency here.** `amount` stays the canonical USD figure everything else depends on; `currency`/`exchange_rate`/`amount_tendered` only matter when a guest hands over KHR cash, and are locked in at the transaction, same as everything else that's price-related in this schema.
9. **Code generation avoids a shared counter table on purpose.** `booking_code` and `invoice_number` are set immediately after insert, derived from each row's own auto-increment `id` (e.g., `BK-000123`) rather than through a separate sequence table with its own `next_value` counter. A dedicated counter table was considered and rejected — it would introduce a new point of lock contention under concurrent writes, solving the uniqueness problem by creating a smaller version of the same problem. Riding on InnoDB's already-safe auto-increment avoids that entirely.
10. **Every cross-table rule MySQL cannot express as a CHECK is named explicitly, not left implicit.** Booking overlap prevention, room-type/room consistency, the single-primary-guest rule, and conditional provider requirement are all documented in §6.2 rather than assumed to be "handled somewhere." A rule that only exists as tribal knowledge in someone's head is a rule that gets missed during a rewrite.

## 10. Migration Order

Grouped into dependency-safe batches; within a batch, order doesn't matter.

1. **Foundation (no dependencies):** users, settings, amenities, gallery_images, payment_methods, payment_providers, tax_types, room_types
   *(plus package migrations: spatie/laravel-permission tables, Sanctum's personal_access_tokens, Laravel's password_reset_tokens/sessions — run via their normal install process, after users)*
2. **Depends on batch 1:** customers, rooms, room_images, room_type_amenities
3. room_blocks
4. bookings
5. booking_guests, booking_taxes, payments
6. invoices, refunds, reviews

## 11. Seeder Order

**Required in every environment, including production** — the application will not behave correctly without this reference data:
1. settings (the one hotel-info row)
2. payment_methods
3. payment_providers
4. tax_types
5. Spatie roles + permissions
6. amenities (a starter list; staff can extend via the UI)
7. users (at least one Administrator account, to bootstrap access)

**Development/demo only — never run against production:**
8. room_types, rooms, room_images (sample inventory)
9. customers (fake guest records)
10. bookings, booking_guests, booking_taxes, payments, invoices (sample transactional data, for testing dashboards and reports)
11. reviews, gallery_images

## 12. Appendix — Deferred / Out of Scope for v1

Confirmed intentional exclusions, not oversights:

- Seasonal / date-based room pricing (single `base_price` only)
- Housekeeping task assignment (`rooms.status = 'cleaning'` is a manual toggle, no staff-assignment tracking)
- Multi-property / multi-tenant support
- OTA / channel manager sync
- POS, restaurant, or mini-bar billing
- Customer self-service booking or authentication
- Multi-language (i18n) UI
