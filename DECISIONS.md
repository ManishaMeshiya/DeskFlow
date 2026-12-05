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
