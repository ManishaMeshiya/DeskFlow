# Technical Decisions

A log of the key technical choices in DeskFlow, why I made them, and the alternatives I considered.

---

## 001 — Inertia + React instead of a separate SPA with an API

**Date:** Day 1
**Decision:** Use Inertia.js with React for the frontend.
**Why:** One team (me) owns backend and frontend. Inertia keeps routing, validation and authorization on the server, so there's no separate API to build and secure for the main app.
**Alternatives considered:** A standalone React SPA with a Sanctum-protected REST API; Livewire.
**Would revisit if:** A mobile app or a separate frontend team needed the same backend. (A public API is still added separately for integrations; see Week 3.)

---

## 002 — React over Vue

**Date:** Day 1
**Decision:** Use React with TypeScript.
**Why:** React skills transfer to Python backends (FastAPI, Django), which I plan to learn next, and React has the largest job market and AI/UI library ecosystem. TypeScript catches errors before runtime.
**Alternatives considered:** Vue (popular in the Laravel community and easier to learn).

---

## 003 — Official React starter kit with Fortify

**Date:** Day 1
**Decision:** Start from Laravel's official React starter kit, which uses Fortify for authentication, with registration, password reset, email verification and two-factor authentication enabled.
**Why:** Fortify handles security-sensitive logic (password hashing, login throttling, 2FA) as a maintained package, while I keep control of the UI and business rules through `FortifyServiceProvider` and the actions in `app/Actions/Fortify`.
**Alternatives considered:** Writing auth controllers myself (Breeze-style), which gives full visibility but more code to maintain.

---

## 004 — Wayfinder for typed routes in React

**Date:** Day 1
**Decision:** Use Laravel Wayfinder (included in the starter kit) instead of hardcoded URLs.
**Why:** Routes become TypeScript functions generated from Laravel routes, so renaming or removing a route produces a compile-time error instead of a broken link.
**Alternatives considered:** Ziggy (`route('name')` helper), which is simpler but string-based.

---

## 005 — TicketNumberGenerator as a singleton

**Date:** Day 2
**Decision:** Bind `TicketNumberGenerator` as a singleton.
**Why:** It's stateless: the company and sequence number are passed in as arguments, so nothing can leak between requests, and sharing one instance avoids recreating it.
**Note:** A binding isn't strictly required, since the container can auto-wire this concrete class. I registered it to make the lifetime explicit.
**Rule I'm following:** Stateless, tenant-independent services → `singleton`. Objects holding the current user's or tenant's data (like a future `CurrentCompany`) → `scoped`, so they reset between requests and jobs under Octane and queue workers. Objects collecting temporary data → `bind`.
**Ticket sequence:** The sequence number will come from the database inside a transaction (Week 2), never from a counter stored in the service, because an in-memory counter would reset between processes and could produce duplicate numbers.

---

## 006 — String columns with enum casts instead of database ENUM columns

**Date:** Day 4
**Decision:** Store ticket status, ticket priority and user role in plain `string` columns, cast to PHP backed enums (`TicketStatus`, `TicketPriority`, `UserRole`) on the models.
**Why:** Adding a value is a code change rather than a migration. A database ENUM column needs an `ALTER TABLE` for every new value, which can lock large tables on MySQL and isn't supported natively by SQLite. With a cast, the enum is the single source of truth: the model always returns a typed enum, and the same cases can drive validation (`Rule::enum()`) and display labels.
**Trade-off:** The database no longer rejects invalid values on its own, so every write has to go through the model cast or validation. Values written with raw SQL bypass that check.
**Alternatives considered:** Native database ENUM columns; a lookup table (e.g. `statuses`) with a foreign key, which allows values to be managed at runtime but adds joins and is more than these fixed lists need.

## 007 — Minimal `$fillable` on every model

**Date:** Day 5
**Decision:** `$fillable` lists only fields a user types into a form. `company_id`, `customer_id`, `role`, `status`, `priority` and `number` are set in code.
**Why:** An allow-list protects new columns by default and stops users injecting tenant or role fields. Combined with `$request->validated()` for defense in depth.

---

## 008 — Share only selected fields with the frontend

**Date:** Day 6
**Decision:** Shared Inertia props use `only([...])` for the user and company instead of whole models. Expensive shared values are wrapped in closures.
**Why:** Everything shared is visible in the browser. Sharing whole models would expose any new column automatically.
**Note:** Flash toasts use the starter kit's existing Inertia flash event (`useFlashToast`) instead of a custom shared `flash` prop, to avoid duplicating an existing feature.

---

## 009 — Replies store their own `company_id` (denormalization)

**Date:** Day 8
**Decision:** The `replies` table stores `company_id`, even though it can be derived from the ticket.
**Why:** Tenant scoping and company-wide queries work without joining `tickets`, which is faster and simpler.
**Trade-off:** The same fact now lives in two places and could become inconsistent. Mitigation: `company_id` is never mass-assignable and is always set from the ticket in code (and automatically by the `BelongsToCompany` trait from Day 13).
**Alternative:** `hasManyThrough(Reply::class, Ticket::class)`, which is always consistent but needs a join. I implemented it to learn the relationship; a plain `hasMany` would be the production choice.

---

## 010 — Ticket tags use a pivot table with timestamps

**Date:** Day 8
**Decision:** Tickets and tags are many-to-many through `tag_ticket` (Laravel's naming convention), with a composite primary key and pivot timestamps via `withTimestamps()`.
**Why:** When a tag was added describes the link, not the ticket or the tag, so it belongs on the pivot. The composite key prevents duplicate tags. Extra pivot data (e.g. `added_by`) can be exposed with `withPivot()`.
**Tenancy note:** The pivot has no `company_id`, so attached tag IDs must be validated to belong to the ticket's company.

---

## 011 — Relationships named by role, not by model

**Date:** Day 8
**Decision:** Relationships are named after the role a model plays: `customer()`, `assignee()`, `author()`, `submittedTickets()`, `assignedTickets()`, instead of `user()`.
**Why:** One model often relates to another in several ways (a ticket has both a customer and an assignee from `users`), and role names make code read naturally: `$reply->author->name`.

---

## 012 — Pagination links keep the current query string

**Date:** Day 10
**Decision:** The ticket list paginator uses `->paginate(25)->withQueryString()`.
**Why:** By default, Laravel's pagination links contain only `?page=N`, so clicking "page 2" on a filtered list (`?status=open&priority=high`) silently drops the filters and shows unfiltered results while the UI still looks filtered. `withQueryString()` copies all current query parameters into every pagination link, so each page stays within the active filters. Added before filters exist (Day 11) to prevent the bug instead of discovering it later.
**Alternative considered:** `->appends([...])`, which keeps only specific parameters. Useful when some URL parameters must not carry over between pages; not needed here.

---

## 013 — Lazy loading prevented outside production

**Date:** Day 10
**Decision:** `Model::preventLazyLoading(! app()->isProduction())` in `AppServiceProvider::boot()`. All list pages eager load relationships with `with()`, select only needed columns (including keys), and use `withCount()` for numbers instead of loading records.
**Why:** N+1 queries are invisible in code review and grow with the data: the ticket list went from ~100 queries to a constant handful after eager loading. Throwing in development catches every accidental lazy load immediately.
**Production behavior:** Not enabled in production, so a missed case slows a page instead of crashing it for users. A planned improvement is `handleLazyLoadingViolationUsing()` to log violations in production instead of ignoring them.
**Measured result:** The ticket list runs a constant number of queries whether a page shows 25 or 100 tickets, which proves the N+1 is gone.
**Related:** Offset pagination (`paginate()`) because agents need page numbers; `cursorPaginate()` is the alternative for infinite scroll, the public API or very large tables.
