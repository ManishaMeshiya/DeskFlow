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

---

## 014 — URL-driven ticket filters with tenant-aware validation

**Date:** Day 11
**Decision:** Ticket filters (status, priority, assignee, search) live in the URL query string, are validated in `TicketIndexRequest`, and are applied with `when()` and local query scopes (`open()`, `status()`, `priority()`, `assignedTo()`, `unassigned()`, `search()`).
**Why:** Filtered views survive refreshes, work with the Back button and can be shared as links. Scopes keep each business rule in one place.
**Security:**

- The assignee filter only accepts `me`, `unassigned` or an agent ID from the user's own company, so another company's agents can't be probed through the URL.
- Every `orWhere` in search is grouped inside `where(function ...)`. Without grouping, `AND` binds tighter than `OR`, and the search condition would escape the tenant filter.
- Column names are never taken from user input; sorting uses an allow-list.
  **Frontend:** Filters call `router.get()` with `preserveState`, `preserveScroll` and `replace`. Search is debounced (300 ms) so typing sends one request instead of one per keystroke.

---

## 015 — TicketObserver: ticket numbers and automatic activity log

**Date:** Day 12
**Decision:** `TicketObserver` (registered with `#[ObservedBy]`):

- `creating`: assigns the ticket number from a per-company `ticket_sequence`, incremented inside a transaction with the company row locked (`lockForUpdate()`).
- `created` / `updated`: records activities for ticket creation, status changes (using `wasChanged()` and `getOriginal()`) and assignment changes.
- `forceDeleted`: deletes the ticket's activities and attachments.
  **Why:**
- Reading "highest number + 1" causes duplicate numbers under concurrent requests. The row lock makes simultaneous requests wait their turn. Gaps from failed inserts are accepted; duplicates are not. The `unique(company_id, number)` index is the safety net.
- Polymorphic relations have no database foreign key, so they can't cascade; cleanup must happen in code.
- Activities are created through `Activity::record()`, one shared implementation used everywhere.
  **Known limitation:** Model events don't fire for query-builder mass updates and deletes (`Ticket::where(...)->update()`), `DB::table()`, cascades, quiet saves or seeders using `WithoutModelEvents`. Bulk changes that need an activity log must process models individually (e.g. `lazyById()`).
  **Consequence:** The seeder bypasses events, so it must set each company's `ticket_sequence` itself; otherwise the next real ticket would reuse an existing number.

---

## 016 — Soft deletes for tickets, with pruning

**Date:** Day 12
**Decision:** Tickets use `SoftDeletes`. Retention rules:

- Soft-deleted tickets are permanently removed after 90 days (`Prunable`).
- Activities are removed after one year (`MassPrunable`).
  `php artisan model:prune` runs daily (scheduled in 029).
  **Why:** Accidental deletions are recoverable and deleted records remain available for audits, while pruning keeps tables from growing forever and supports data-retention requirements.
  **Trade-off:** `Prunable` on tickets is slower but fires `forceDeleted`, so the observer removes activities and attachments. `MassPrunable` on activities is much faster but fires no events, which is fine because nothing is attached to an activity. Using `MassPrunable` on tickets would leave orphaned polymorphic rows.
  **Watch out for:** soft deletes don't trigger foreign key cascades; route model binding excludes trashed tickets unless `withTrashed()` is used; unique indexes still include deleted rows.

---

## 017 — Single-database multi-tenancy enforced by a global scope

**Date:** Day 13
**Decision:** All tenant-owned models (`Ticket`, `Reply`, `Tag`, `Activity`, `Attachment`) use the `BelongsToCompany` trait, which:

- adds `TenantScope`, a global scope filtering every Eloquent query by the current company (using `qualifyColumn()` to avoid ambiguous columns in joins);
- fills `company_id` automatically on `creating`.
  The current company lives in `CurrentCompany`, bound as **scoped** in the container.
  **Why single database:** simplest and cheapest, easy cross-tenant reporting, fits many small companies. Isolation now no longer depends on remembering a `where` in every query.
  **Fail closed:** during web requests with no current company, the scope returns no rows instead of all rows. In the console (seeders, Tinker, migrations) it doesn't filter. Queue workers also run in the console, so every queued job must set the company explicitly (Week 4).
  **Why scoped:** one instance per request or job, reset afterwards, so a tenant's context can never leak into the next request under Octane or queue workers.
  **404 not 403:** route model binding goes through the scope, so another company's ticket returns 404, revealing nothing about its existence. Manual `abort_unless` checks were removed.
  **Not covered by the scope (handled explicitly):** `unique`/`exists` validation rules (use `Rule::unique()->where('company_id', ...)`), `DB::table()` and raw SQL, `withoutGlobalScope()` calls (security-sensitive, must be justified), Scout indexes, cache keys, broadcast channels, queued jobs, and the `tag_ticket` pivot.
  **Not on `User`:** the scope reads the company from the logged-in user, so scoping `User` would create an infinite loop. Users are isolated through relationships.
  **Alternatives considered:** database per tenant (stancl/tenancy) for the strongest isolation and per-tenant backups, at the cost of migrating every database and harder cross-tenant reporting; schema per tenant (PostgreSQL). A hybrid with dedicated databases for enterprise customers is the likely path if needed.

---

## 018 — Self-registration is for company owners

**Date:** Day 14
**Decision:** Public sign-up creates company owners only. A new user gets the database default role (`customer`) until onboarding, where `CreateCompany` creates their company and makes them its Owner. Agents join through invitations (Day 17), and customers join through the ticket portal.
**Why:** Each kind of user enters through a different path, and each path decides the role in code. `role` is never mass-assignable, so a registration request can't choose its own role (for example by sending `role=owner` or `role=agent`).

---

## 019 — Google sign-in with Socialite, linked safely to existing accounts

**Date:** Day 16
**Decision:** Users can sign in with Google through Laravel Socialite. `ResolveGoogleUser` finds the account in this order:

1. By Google ID, if the account is already linked.
2. By email, but only when Google reports the email as verified.
3. Otherwise, a new account is created.

If a matching local account has an unverified email, its password is removed before the Google ID is linked. New Google users are created with a verified email and no password, and go through onboarding like any other new owner (see 018).
**Why:**

- **Google ID first:** the ID never changes, while a user can change the email on their Google account.
- **Verified emails only:** matching on an unverified email would let anyone who adds someone else's address to a Google account take over that person's account.
- **Pre-hijacking protection:** an attacker can register with a victim's email before the victim does and set a password. If that account were linked to Google as it is, the attacker's password would still work after the real owner signs in with Google. An unverified email means nobody proved they own it, so the password is removed and only the person who just proved it through Google gets in.
- **`google_id` is never mass-assignable,** so a request can't link an account to a Google ID it doesn't control.
  **Trade-off:** Google sign-in bypasses the app's own two-factor authentication. This is accepted because Google provides its own 2FA and account protection.

---

## 020 — Authorization with TicketPolicy and gates, enforced on the server

**Date:** Day 18
**Decision:** Ticket permissions live in `TicketPolicy`; app-wide permissions that aren't tied to a model are gates (`manage-team`, `manage-billing`) in `GateServiceProvider`.

- **Customers** see only their own tickets.
- **Staff** (agents and owners) see every ticket in their company and can update and assign them.
- **Only owners** can delete, restore or force delete tickets, and manage the team and billing.

**Why:**

- **Company check in every policy method:** each method also checks that the ticket belongs to the user's company (`sameCompany()`), even though `TenantScope` already filters queries (see 017). If a query ever skips the scope (a `withoutGlobalScope()` call, a missed job context), the policy still refuses. Neither layer relies on the other.
- **404 instead of 403 when a denial would reveal a record:** `view()` uses `Response::denyAsNotFound()` for another company's ticket and for another customer's ticket, so probing ticket IDs reveals nothing, matching the tenant scope's behavior. A plain 403 with a message is used only when the user can already see the ticket (for example, an agent trying to delete one).
- **`visibleTo()` mirrors `view()`:** the ticket list uses the `visibleTo($user)` scope, which applies the same rule as `view()` (staff see everything, customers only rows where they are the customer). A ticket appears in the list exactly when its detail page opens, so the list never links to a page that returns 404 and never hides a ticket the user may open. If one rule changes, the other must change with it.
- **`can` props are for display only:** permissions are sent to React as `can` props (`create` on the list page, `update` / `assign` / `delete` on the detail page, and `manageTeam` / `manageBilling` in the shared props) so the UI can hide buttons and links the user can't use. Hiding a button isn't security: anyone can send the request directly, so every controller action still calls `Gate::authorize()`.

**Not done yet:** there's no `before()` super-admin bypass. If one is added, it must apply only to platform staff (DeskFlow employees), never to a company's owner, because a `before()` that returns `true` skips every check, including the company check, and would let a company owner act on other companies' tickets.
**Alternatives considered:** Role checks inline in controllers (`abort_unless($user->isOwner(), 403)`), which scatter rules and are easy to forget on a new action; a permissions package (spatie/laravel-permission), which is more than three fixed roles need.

---

## 021 — Public REST API with Sanctum API tokens

**Date:** Day 19
**Decision:** A versioned REST API under `/api/v1` (list, view and create tickets), authenticated with Sanctum API tokens. Owners create tokens on the API tokens settings page (`manage-api-tokens` gate).

- **Tokens:** Sanctum stores only a hash of each token. The plain-text token is flashed to the session for one request and shown once right after creation; after that it can't be shown again, only revoked.
- **Abilities:** each token gets `tickets:read`, `tickets:write` or both, checked per route with the `abilities` middleware. Tokens expire after one year.
- **Contract:** versioned controllers, requests and resources (`Api\V1`), so a future `v2` can change the response shape without breaking existing integrations. Every response goes through an API Resource: relationships appear only when eager loaded (`whenLoaded`), dates are ISO 8601, and internal fields (priority, category, assignee, first response time) are sent only to staff.

**Why:**

- **API tokens, not SPA mode:** the Inertia app already uses session cookies, so Sanctum's SPA mode adds nothing. The API is for server-to-server integrations, which need a bearer token rather than a cookie.
- **Tokens belong to the owner who created them:** a request made with a token is authenticated as that user, so `TenantScope`, `TicketPolicy` and the existing actions (`CreateTicket`) work unchanged, with no separate API permission model to keep in sync (see 017 and 020).
- **Resources instead of returning models:** as with the Inertia props (see 008), a new database column never reaches API clients unless it's added to a resource on purpose.

**Trade-off:** a token is tied to the person who created it. If that owner leaves the company or their account is deleted, every integration using their tokens stops working. The planned fix is a per-company service account that owns integration tokens.
**Known limitation:** customers are users with a single `company_id`, so the same person can't be a customer of two companies. Creating a ticket through the API for an email that belongs to another company is rejected with a validation error. The planned fix is a separate `contacts` table for customers, keeping `users` for staff.
**Alternatives considered:** Laravel Passport (full OAuth2 server), which is the path if third-party apps ever need to act on behalf of DeskFlow users; Sanctum SPA mode, which only suits a first-party frontend on the same domain.

---

## 022 — Rate limiting by plan, token, user and company

**Date:** Day 20
**Decision:** Companies have a `plan` (`Free` or `Pro`), stored as a string column with an enum cast (see 006). Each plan's limits are defined on the `CompanyPlan` enum (`apiRequestsPerMinute()`: 60 for Free, 1,000 for Pro). Named limiters live in `RateLimitServiceProvider`:

- **API (`throttle:api`):** each token is limited to its plan's requests per minute, keyed by a SHA-1 hash of the bearer token. A second limit caps the whole company at three times that rate, keyed by `company_id`. Over the limit, the API returns a JSON 429 with a `retry_after` value.
- **Web ticket submissions (`throttle:tickets`):** 5 per minute per user, or 20 per minute per IP address when there's no logged-in user. The route is currently behind `auth`, so the per-IP limit is a fallback for a future public submission form.
- **Invitation resends:** 3 per hour for each company and email address, using `RateLimiter::attempt()` in `TeamInvitationController::resend()`. Over the limit, the owner sees a toast saying how many minutes to wait.

**Why:**

- **Limits on the enum:** each plan's numbers are kept in one place, so a new plan or a changed limit is a single edit. On Day 34, Stripe will set each company's plan, and the limits will follow without changes to the limiter code.
- **Per token, not per user:** one owner can create several tokens for different integrations. Keying by token means one runaway integration can't use up the quota of the others. The token is hashed so the raw secret never appears as a cache key.
- **Company-wide cap:** without it, a company could get around the per-token limit by creating more tokens. The cap limits the total load one company can put on the app.
- **Per user for web submissions:** users at one office often share an IP address, so a per-IP limit would block colleagues for one person's actions. IP is used only when there's no user to key by.
- **`RateLimiter::attempt()` for resends:** the limit is about a specific invitation (company and email), not the route. Keying by the email address stops an owner from flooding one inbox, which also protects the app's sending reputation, without blocking resends to other people.

**Trade-off:** counters live in the default cache store, which is currently the database. Every limited request adds cache reads and writes, and counters aren't shared reliably if the cache isn't shared across servers. They move to Redis on Day 22.
**Not done yet:** app-level limiting doesn't protect against large-scale attacks (DDoS), because each request still reaches PHP before it's rejected. Limiting at the edge (Cloudflare, Nginx `limit_req`) is the planned extra layer in front of the app.
**Alternatives considered:** one global limit per IP for everything, which punishes shared offices and doesn't separate plans; storing limits in a database table or config, which is more flexible than two fixed plans need until billing exists.

---

## 023 — Redis for cache, sessions and queues; lock-protected ticket claiming

**Date:** Day 22
**Decision:** Cache, sessions and queues move from the database to Redis. The `predis` client is used locally and `phpredis` in production. The cache uses its own Redis database (`REDIS_CACHE_DB`, database 1), separate from sessions and queues (database 0).
**Why:**

- **Redis over the database:** rate-limit counters (see 022), sessions and queued jobs are read and written on almost every request. Redis keeps them in memory, so they stop adding load to the main database, and all app servers share one store, so rate limits and locks work across servers.
- **Separate cache database:** `php artisan cache:clear` empties the whole Redis database the cache uses. With the cache in its own database, clearing it can't log users out or delete queued jobs.
- **`predis` locally, `phpredis` in production:** `predis` is pure PHP and needs no extension, so local setup stays simple. `phpredis` is a compiled extension and is faster, which matters in production.

**Production note:** Redis evicts keys when it runs out of memory if an eviction policy is set. Losing a cache entry is fine; losing a queued job or a session isn't. Queues (and sessions) therefore need either a separate Redis instance from the cache, or a `noeviction` policy on the instance they share.

**Ticket claiming:** `ClaimTicket` takes a `Cache::lock()` per ticket (`ticket:{id}:claim`, 10 seconds), then reloads the ticket inside the lock and checks that it's still unassigned before saving. If the lock is already held, or the ticket already has an assignee, the claim is refused and the agent is told who has it.

- **Why re-read inside the lock:** the ticket loaded by route model binding may be out of date by the time the lock is acquired. Without `refresh()`, two agents could both see "unassigned" and both save, with the second silently overwriting the first.
- **Why a lock instead of a single update:** claiming is expected to grow (notifying the customer, posting to Slack, syncing with integrations). Everything inside the lock runs for one agent at a time, so new steps can be added without new race conditions.
- **Simpler alternative:** an atomic conditional update, `Ticket::whereKey($id)->whereNull('assignee_id')->update([...])`, and checking whether one row changed. It needs no lock and no Redis, and is the better choice if claiming stays a single write. It bypasses model events, though, so the observer wouldn't record the assignment activity (see 015).

**Claim button:** the button uses React's `useOptimistic` to show "Claimed by you" immediately while the request runs. The server stays the source of truth: when the request finishes, React replaces the optimistic value with the assignee from the new page props. If the claim was refused, that value is the previous one, so the UI rolls back on its own and a toast says who already has the ticket. The `can.claim` prop only hides the button; the controller still authorizes every claim (see 020).

**Alternatives considered:** keeping the database cache driver, which works for one server but adds load to the main database and makes locks slower; Memcached, which supports locks but not queues, so it would mean running two stores.

---

## 024 — Background jobs on Redis queues, private attachments, delayed skeletons

**Date:** Day 23
**Decision:** Slow work runs in queued jobs on Redis (see 023). The first ones are `ProcessAttachment`, which shrinks uploaded images to at most 1,600 px and creates a 300 × 300 thumbnail, and the `TeamInvitation` email. Every job follows the same rules:

- **Tenant context:** every job that touches tenant data sets the current company through the `SetCurrentCompany` job middleware, and clears it again in a `finally` block when the job ends.
- **After commit:** jobs that depend on data written in a transaction are only queued once the transaction commits (`ShouldQueueAfterCommit`, the class-level form of `afterCommit()`).
- **Failure handling:** each job sets `tries`, `backoff` and `timeout`, and has a `failed()` method. `ProcessAttachment` runs 3 times at most, waiting 10 and then 60 seconds between tries, times out after 60 seconds, and marks the attachment `failed` and logs a warning when it gives up.
- **Idempotent, and unique where duplicates are possible:** running a job twice must give the same result as running it once. `ProcessAttachment` is also `ShouldBeUnique`, keyed by attachment ID for 10 minutes, so the same file can't be queued twice at once.
- **`retry_after` above the longest timeout:** the Redis queue's `retry_after` (90 seconds) stays higher than the longest job `timeout` (60 seconds).

**Why:**

- **Tenant context in the middleware:** queue workers run in the console, where `TenantScope` doesn't filter (see 017). Without a company set, a job's queries would see every company's data. The middleware puts the company setup in one place instead of at the top of every `handle()` method, and the job stores only the company ID it needs.
- **Scoped binding as a second layer:** `CurrentCompany` is bound as `scoped`, so Laravel also discards it between jobs. If a job ever skipped the middleware's cleanup, the next job still starts with no company, and gets no rows rather than the previous company's rows.
- **After commit:** a job queued inside a transaction can be picked up by a worker before the transaction commits. The worker then can't find the attachment, or processes data that's later rolled back. Waiting for the commit means the job only ever sees saved data.
- **Idempotent:** queues deliver jobs at least once. A worker can crash after finishing the work but before reporting success, and the job runs again. `ProcessAttachment` is safe to repeat: scaling down an image that's already small enough changes nothing, and the thumbnail is overwritten with the same result.
- **`retry_after` above the timeout:** if a job is still running when `retry_after` passes, the queue assumes the worker died and hands the job to another worker, so it runs twice at the same time. Keeping `retry_after` higher means the timeout always stops a stuck job first. Any new job with a longer timeout must raise `retry_after` too.

**Ticket attachments:** files are stored on the private `local` disk (`storage/app/private`), never on the public disk. They're served only through `AttachmentController`, which checks the `view` permission of `TicketPolicy` for the attachment's ticket before streaming the file (see 020). Uploads are limited to PNG, JPEG, WebP and PDF, up to 5 MB.

- **Why:** a file on the public disk can be downloaded by anyone who has its URL, with no login and no tenant check. Going through a controller means a customer can only open attachments on their own tickets, and another company's attachment returns 404 like the ticket itself.
- **Trade-off:** every download goes through PHP instead of the web server, which is slower. Temporary signed URLs, or a private S3 bucket with pre-signed URLs, are the next step if downloads become heavy.

**Loading skeletons:** the ticket list shows skeleton cards only when a visit takes longer than 200 ms (the `useInertiaLoading` hook).

- **Why:** most visits finish in under 200 ms. Showing a skeleton for those would make the page flash between the skeleton and the real content, which looks slower than showing nothing.

**Alternatives considered:** processing images during the upload request, which is simpler but makes the user wait and can hit the request timeout on large files; a database queue, which works but adds load to the main database (see 023); passing the company to each job's `handle()` method instead of a middleware, which works until one job forgets.

---

## 025 — Bulk close with job batches and polled progress

**Date:** Day 24
**Decision:** Agents can close up to 100 tickets at once. Each ticket gets a `CloseTicket` job, and the jobs run as one batch with `allowFailures()`. Before dispatching, the IDs are validated against the current company and every ticket passes `TicketPolicy` (see 017, 020).

- **`CloseTicket`:** idempotent, batchable and tenant-aware (see 024). It saves through Eloquent, so the observer logs each status change (see 015).
- **Progress:** the batch ID is kept in the session, so each user has one active bulk action. The `bulkClose` prop is polled every 2 seconds with a partial reload, and polling stops when the batch finishes.

**Why:** the tickets are independent, so one failure shouldn't stop the rest. The cap keeps a single request bounded. Checking every ticket means a bulk action can never do more than closing them one by one. Chains are kept for dependent steps, such as export → compress → email.

**Not done yet:** the log shows bulk changes as made by "System"; passing the agent to the job as the causer is planned. A `bulk_actions` table replaces the session key if users need more than one active action.

---

## 026 — Horizon manages the Redis queues

**Date:** Day 25
**Decision:** Horizon runs the Redis queue workers with one supervisor per queue:

| Supervisor           | Queue     | Processes          | Timeout |
| -------------------- | --------- | ------------------ | ------- |
| `supervisor-ai`      | `ai`      | 2–5, auto-balanced | 120 s   |
| `supervisor-mail`    | `mail`    | 2                  | 30 s    |
| `supervisor-default` | `default` | 1–3, auto-balanced | 60 s    |

- **`retry_after`** stays above the longest timeout (120 s), so a slow AI job is never handed to a second worker (see 024).
- **Tags:** jobs are tagged `company:<id>`, so one tenant's jobs can be found in the dashboard.
- **Dashboard access:** only platform admins listed in `PLATFORM_ADMIN_EMAILS`, never company owners.
- **Production:** Supervisor keeps `php artisan horizon` running, and `horizon:terminate` runs on every deploy so workers load the new code.

**Why:** separate supervisors mean slow AI work can't delay emails. Horizon isn't tenant-aware: its dashboard shows every company's jobs, so it's restricted to platform admins.

**Alternatives considered:** SQS on AWS, which is fully managed but doesn't work with Horizon; the database driver, which is fine for tiny apps (see 023).

---

## 027 — Domain events for assignment and replies, database notifications and a bell

**Date:** Day 26
**Decision:** `TicketAssigned` and `ReplyPosted` are domain events, dispatched by the code that does the action (`ClaimTicket`, `assignToMe`, `TicketReplyController`), not by a model observer. Both implement `ShouldDispatchAfterCommit`, so nothing hears about an assignment or reply that's later rolled back. Listeners are found by event discovery in `app/Listeners`, with no manual registration.

- **Event payload:** `TicketAssigned` carries the ticket and `assignedBy` (null when the system assigns it). The assignee isn't passed: the listener reloads the ticket and reads `$ticket->assignee`, so it notifies whoever holds the ticket when the job runs. `assignedBy` must be passed, because the ticket doesn't store who made the change and a queued listener has no logged-in user. `ReplyPosted` carries the reply.
- **Listeners** (`SendTicketAssignedNotification`, `SendReplyNotification`) are queued on the `mail` queue, retry 3 times and set the tenant through `SetCurrentCompany` (see 024). Each has a `shouldQueue()` check, so a job is only queued when someone will actually be notified.
- **Who hears what:** on assignment, only the assignee, and not when they assigned the ticket to themselves (claim, assign to me). On a reply: a customer reply goes to the assignee, a staff reply goes to the customer, and internal notes notify nobody.
- **Notifications** (`TicketAssignedNotification`, `NewReplyNotification`) aren't queued themselves; they're sent inside the listener's job. Both use `mail` and `database`, except that a reply goes to a user without a password (who can't log in to see the bell) by email only. The stored payload is `type`, `ticket_id`, `ticket_number`, `subject` and `message`.
- **Bell:** a shared `notifications` prop (unread count and the latest 10), defined as a closure so a partial reload (`router.reload({ only: ['notifications'] })`) runs just those two queries. The dropdown reloads it when opened, and "Mark all as read" posts with `only: ['notifications']`.
- **Mark as read:** clicking a notification posts to `notifications/{id}/read`, which marks it read and redirects to the ticket built from `ticket_id`. The link isn't stored, so changing a route doesn't break old notifications. The ID is looked up through `$user->notifications()`, so another user's notification returns 404.

**Why an event, not the observer:** an observer fires on every save of the model, from anywhere: seeders, imports, bulk jobs, an admin fixing data in tinker. Sending email is a business reaction to "an agent was assigned", which is an intent, not a column change. Dispatching the event where the intent happens means the email goes out only when someone actually assigns a ticket, carries who did it (`assignedBy`), and can gain more listeners (Slack, SLA timers) without touching the action. The observer stays for model bookkeeping that must happen on every write: ticket numbers and the activity log (see 015).

**Trade-off:** every new way of assigning a ticket must remember to dispatch `TicketAssigned`; an observer would catch them all. Today there are two places, both covered by tests. Running notifications inside the listener's job means one job per event instead of one per channel, but the database write also waits behind emails on the `mail` queue.
**Not done yet:**

- **Assignment notifications:** both current paths are self-assignment, so none are sent yet. They start once an owner can assign a ticket to another agent.
- **Customers:** they aren't told when an agent picks up their ticket. `TicketPickedUp` exists for that but isn't sent.
- **Listener gaps:** the listeners have no `failed()` method or `company:<id>` tags yet (see 024, 026).
- **Live updates:** the bell only updates when it's opened or on navigation. Pushing notifications over a websocket would update it live.
- **Email settings:** there's no per-user setting to turn email off.

**Alternatives considered:** sending notifications from `TicketObserver::updated()` when `assignee_id` changes, rejected for the reasons above; `$dispatchesEvents` on the model, which has the same problem; passing the assignee on the event as well, dropped because the ticket already has it; polling the bell every few seconds, which costs a request per open tab for data that rarely changes.

---

## 028 — Broadcasting with Reverb: live replies, new-ticket alerts, viewers and typing

**Date:** Day 27
**Decision:** Reverb is the WebSocket server (`BROADCAST_CONNECTION=reverb`), and the React pages use `@laravel/echo-react` hooks. Three channels are authorized in `routes/channels.php`:

| Channel                        | Type     | Who can join                                               | Carries                          |
| ------------------------------ | -------- | ---------------------------------------------------------- | -------------------------------- |
| `private-ticket.{id}`          | private  | `TicketPolicy::view`: company staff, the ticket's customer | `ReplyPosted`                    |
| `presence-ticket.{id}.viewers` | presence | same as above; returns `id`, `name`, `avatar`              | who's viewing, `typing` whispers |
| `private-company.{id}`         | private  | the company's staff only (owner and agents)                | `TicketCreated`                  |

- **Events:** `ReplyPosted` (existing) and `TicketCreated` (new, dispatched by `CreateTicket`, so web and API both send it) implement `ShouldBroadcast` and keep `ShouldDispatchAfterCommit`. Each `broadcastWith()` sends only what the page needs: the reply in the same shape as the `replies` prop, and for a ticket the number, subject and customer name, never the body.
- **Internal notes** are never broadcast (`broadcastWhen()`), because the ticket's customer can join `private-ticket.{id}`.
- **`toOthers()`:** the reply controller uses `broadcast(new ReplyPosted($reply))->toOthers()`, so the author's tab doesn't get its own reply twice (it already gets it from the Inertia redirect). Inertia v3 has no Axios, so Echo can't add `X-Socket-ID` itself; `socketId.resolveUsing(() => echo().socketId())` in `app.tsx` makes Inertia send it. Live replies are also de-duplicated by ID on the client, in case a page reload already contains them.
- **Tenancy:** `{ticket}` channel bindings go through the tenant scope, so another company's ticket is never found and the subscription is refused.
- **Typing:** client events (whispers) on the presence channel, throttled to one per second, hidden after 3 seconds of silence, and cleared with `typing: false` when the reply is sent. They never reach Laravel.
- **New tickets:** the tickets list shows a toast with a "View" action and reloads only the `tickets` prop, which keeps the current filters and page.

**Why `ShouldBroadcast`, not `ShouldBroadcastNow`:** a queued broadcast (on the `default` queue under Horizon, see 026) means a slow or stopped Reverb server never slows down or breaks posting a reply or opening a ticket. The delay is one queue hop, which can't be noticed in a chat-style thread.

**Why a separate presence channel:** `private-ticket.{id}` and `presence-ticket.{id}` would share one `ticket.{id}` callback, which must return a boolean for one and user data for the other. A `.viewers` suffix keeps each callback's purpose clear.

**Not done yet:**

- **Internal notes live:** they would need a staff-only channel such as `private-ticket.{id}.staff`.
- **Bell:** notifications could also be broadcast on `App.Models.User.{id}` to update the bell live (see 027).
- **Production:** Reverb needs its own long-running process (Supervisor, like Horizon) and a TLS proxy in front, with `REVERB_SCHEME=https`.

**Alternatives considered:** polling the replies prop (a request per open tab every few seconds), Pusher (hosted, but paid and data leaves our infrastructure), and Inertia v3 live props (they reload props by name, while the hooks give full control over the payload, presence and whispers).

---

## 029 — Scheduled tasks: SLA alerts, auto-close, daily summary and pruning

**Date:** Day 28
**Decision:** Every scheduled task is defined in `routes/console.php` with the `Schedule` facade. On the server, a single cron entry (`* * * * * php artisan schedule:run`) runs the scheduler every minute, and the scheduler decides what is due. Locally, `schedule:work` does the same job without cron and runs as a `php artisan dev` process (registered in `AppServiceProvider`). Settings live in `config/deskflow.php`:

- `sla_hours` (`DESKFLOW_SLA_HOURS`, default 24)
- `auto_close_days` (`DESKFLOW_AUTO_CLOSE_DAYS`, default 7)
- `report_timezone` (`DESKFLOW_REPORT_TIMEZONE`, default `America/Halifax`): the timezone for business and nightly tasks, and for the day a summary covers

| Task                                              | When                   | Guards                                    |
| ------------------------------------------------- | ---------------------- | ----------------------------------------- |
| `tickets:check-sla` (`CheckSlaBreaches`)          | hourly                 | `withoutOverlapping(30)`, `onOneServer()` |
| `tickets:auto-close` (`AutoCloseResolvedTickets`) | 04:00, report timezone | `withoutOverlapping(60)`, `onOneServer()` |
| `reports:daily-summary` (`SendDailySummaries`)    | 08:00, report timezone | `onOneServer()`                           |
| `model:prune`                                     | 03:00, report timezone | `onOneServer()`, `runInBackground()`      |
| `sanctum:prune-expired --hours=24`                | daily (midnight UTC)   | `onOneServer()`                           |
| `queue:prune-failed --hours=168`                  | daily (midnight UTC)   | `onOneServer()`                           |
| `queue:prune-batches --hours=48 --unfinished=72`  | daily (midnight UTC)   | `onOneServer()`                           |
| `horizon:snapshot`                                | every 5 minutes        | `onOneServer()`                           |

- **SLA check:**
    - **What counts as a breach:** an `open` ticket (the `open()` scope; `pending` means we're waiting on the customer) with no first response `sla_hours` after it was opened.
    - **Each ticket alerts once:** the command claims each ticket with a conditional update (`whereNull('sla_breached_at')` → set `sla_breached_at`). Only the run whose update changes a row dispatches the `SlaBreached` event, so overlapping runs or servers can't alert twice.
    - **Who is told:** the queued listener `SendSlaBreachNotification` (`mail` queue, 3 tries, `SetCurrentCompany`) reloads the ticket and does nothing if it has been answered since. Otherwise it notifies the assignee, or every owner when the ticket is unassigned.
    - **How:** `SlaBreachedNotification` (mail, database, broadcast) isn't queued itself; it's sent inside the listener's job, like the notifications in 027.
- **Auto-close:**
    - **Which tickets:** `resolved` tickets whose `resolved_at` and latest reply are both more than `auto_close_days` old.
    - **How they close:** each ticket's `status` is set and saved through the model, so `TicketObserver` logs the change with no causer (a system action, see 015). `status` isn't fillable (see 007), so `update(['status' => ...])` would silently drop it outside production.
    - **Checking first:** `--dry-run` reports how many tickets would close without changing anything.
- **`resolved_at` is kept by the observer:** `TicketObserver::updating()` sets it when a ticket becomes `resolved`, clears it when the ticket is reopened (an active status), and keeps it from `resolved` to `closed`. Auto-close depends on it being right.
- **Daily summary:**
    - **Which day:** the command fixes the day once (yesterday in `report_timezone`, or `--date`), so a retried job still reports the same day.
    - **One job per active company:** it queues one `SendDailySummary` per company with `is_active` set, on `mail`, carrying only the company ID and the date. Deactivated companies get no email.
    - **What it counts:** the job runs under `SetCurrentCompany`, so every `Ticket` query is tenant-scoped. It counts new, resolved and SLA-breached tickets for the day, then tickets open now and the average first response. The day runs from midnight to midnight in `report_timezone`, converted to UTC because timestamps are stored in UTC. The window is half-open (`>= start`, `< end`), so a ticket stamped at exactly midnight counts in the new day only; `whereBetween()` includes both ends and would count it in two summaries. The job then emails the owners. The email is sent even when the counts are zero.
    - **Never sent twice:** `Cache::add("daily-summary:{company}:{date}")` lets the first job through and stops repeats, for example if the scheduler fires twice. If sending fails, the key is removed so the retry can send.
- **Indexes:** `(status, resolved_at)` for the auto-close query and `(first_responded_at, sla_breached_at)` for the hourly SLA query, because both run across all companies.
- **Pruning:**
    - **`model:prune`:** finds `Ticket` (soft-deleted for 90 days, see 016) and `Activity` (older than a year) by itself.
    - **The other prune commands:** they clear expired API tokens (see 021), failed jobs older than a week, and bulk-close batch records (see 025).
    - **`horizon:snapshot`:** fills the Horizon metrics graphs (see 026).

**Why commands, not scheduled closures or `Schedule::job()`:**

- **Run by hand:** a command can be run directly (`php artisan tickets:check-sla`) and tried safely (`--dry-run`).
- **Visible:** each command shows up by name in `schedule:list`.
- **Background runs:** commands support `runInBackground()`.

Anything that sends email goes through the queue (a listener or a job per company), so a slow mail server never holds up the scheduler.

**Why an event for SLA breaches:** this follows 027. The command records the fact ("this ticket breached"), and what happens next (email, bell, later Slack or escalation) is a listener's job, so new reactions don't touch the command.

**Why `onOneServer()` on every task:** each app server runs `schedule:run`, and the Redis cache lock (see 023) lets only the first server run a task. `withoutOverlapping()` solves a different problem: a run still going when the next one is due. Its lock expires well before the next run, so a crashed run doesn't block it.

**Why the report timezone:** owners read the summary in the morning and think in local days. A UTC day would split an evening's tickets across two reports and send the email in the middle of the night. Nightly work runs at local night for the same reason.

**Not done yet:**

- **Company timezones:** every company gets its summary for the same `report_timezone` day. Companies have no timezone setting of their own yet.
- **Next-response SLA:** only the first response is tracked. A customer follow-up that waits `sla_hours` doesn't alert.
- **Business hours:** the SLA window includes nights and weekends.
- **Notifications table:** database notifications are never pruned.

**Alternatives considered:** mass updates for auto-close, rejected because they skip the observer and the activity log (see 015); `CloseTicket` jobs for auto-close, rejected because a ticket could be reopened between the query and the job running; sending SLA notifications from the command, rejected because the notifications should be queued like every other notification (see 027); `ShouldBeUnique` for the summary job, rejected because its lock is released when the job finishes, so a second dispatch later the same day would still send.

---

## 030 — Ticket search with Scout and Meilisearch

**Date:** Day 30
**Decision:** Tickets are indexed with Laravel Scout and Meilisearch.

- **Document:** `number`, `subject`, `body` (capped at 5,000 characters) and `customer_name`, plus `company_id`, `customer_id`, `assignee_id`, `status`, `priority` and `created_at` for filtering and sorting.
- **Ranking:** searchable attributes are ordered `number`, `subject`, customer, then `body`.
- **Tenancy:** global scopes don't apply to the search engine, so every search goes through `Ticket::searchFor($user, $term)`, which always filters by the user's `company_id` (and `customer_id` for customers). Hydrating through the scoped Eloquent query is a second layer only. `shouldBeSearchable()` refuses tenantless tickets.
- **Indexing:** queued on the `scout` queue (processed by `supervisor-default`) with `after_commit`, so search is eventually consistent.
- **Command palette:** calls a throttled JSON endpoint (`search.tickets`, 60/min), debounces input, cancels superseded requests with `AbortController` and turns off cmdk's client-side filtering (`shouldFilter={false}`).
- **Tests:** use Scout's `collection` driver.

**Trade-offs:** the index is denormalized, so renaming a customer needs a re-index. The ticket list keeps its `LIKE` search until its filters move into the engine.
