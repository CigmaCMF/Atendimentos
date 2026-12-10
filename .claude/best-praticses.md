# Project maintainability and future architecture

## Status and scope

This document describes the direction for **future, gradual work** on `int_remocao_pedido`. It is not a statement that Vue/React is already installed, and it does not authorize a framework migration or dependency changes as part of an unrelated task. Follow `AGENTS.md`, applicable scoped rules and the user's current request when implementing a change.

The current application is functional, but much of the interface remains concentrated in `resources/views/gestion.blade.php`, with inline JavaScript, shared mutable state, direct DOM manipulation and separate JavaScript managers. This makes changes difficult to isolate and review. Generating `public/index.html` from those same sources prevents a second handwritten implementation, but it does not solve the underlying structure.

The application already has scoped API requests, pagination, partial mutations, version checks and on-demand record loading. Preserve these improvements. Do not describe the current API as a single JSON file or replace its existing data model with browser-owned state.

The intended direction is a Laravel application with clear domain boundaries, Orion resource/query APIs where appropriate, and a component-based frontend using **one** selected framework such as Vue or React. Migrate one coherent feature at a time while keeping existing workflows available.

## Laravel owns the application rules

- Keep validation, authorization, scheduling constraints, transactions, identity, notification records and persistence on the Laravel side. Client validation improves feedback; it does not establish permission or data integrity.
- Use Eloquent models and explicit relationships for requests, appointments, notifications, users, templates, signatures and documents. Select the fields needed by each response; protect secret/internal attributes.
- Keep controllers focused on HTTP input, authorization, calling the application operation and returning a response. Use Form Requests when validation is substantial or reused, and policies/gates for user permissions. Follow the existing project's conventions during the transition.
- Place meaningful domain operations in focused services/actions. Booking, grouped rescheduling, cancellation and notification dispatch have business rules and should remain explicit operations. Avoid adding service/repository/factory layers merely to move a few lines elsewhere.
- Maintain transaction boundaries, service-day/slot locks, optimistic record/request versions, edit leases and idempotency keys. A frontend migration must not weaken booking concurrency or change retry semantics.
- Keep external Entities, LDAP and SMS integrations behind server-side clients. Emails and notifications requiring durable processing belong in jobs handled by Horizon, with bounded timeouts and retries appropriate to the operation.
- Read environment variables through Laravel configuration files. Application code reads `config()`. Keep credentials on the server, out of HTML, browser storage, logs and generated artifacts.
- Evolve deployed schemas with reviewed incremental migrations. Seed defaults/reference records deliberately. Do not rebuild a deployed database or overwrite custom templates to simplify a UI change.
- Verify installed package versions and consult version-matched documentation before using framework/package APIs. Do not upgrade Laravel, Orion or frontend dependencies as an incidental refactor.

## Use Orion for suitable resource APIs

Orion is already part of this project. Its role is to provide consistent resource access, filtering, search, sorting, includes and pagination over Eloquent models, with application authorization still enforced.

1. Use Orion controllers for ordinary resource/query endpoints where its conventions fit the operation. Explicitly allow searchable/filterable/sortable fields, exposed scopes and relationship includes.
2. Keep pagination bounded and ordering deterministic, including a unique tie-breaker. Return stable identifiers, pagination metadata and the versions required for later edits.
3. Define response contracts intentionally. Use API Resources or the established Orion response conventions to avoid leaking database/internal fields or serializing unbounded relationships.
4. Keep specialized operations such as atomic agenda transactions, lease acquisition, import validation, notification preview/send and webhook handling in focused Laravel endpoints. Do not force them into unrestricted model CRUD to claim that everything uses Orion.
5. Introduce a versioned API boundary when a planned contract change needs it. Keep currently consumed contracts compatible until both Blade and standalone consumers have migrated.
6. Update the OpenAPI catalog and examples with each changed contract. Ordinary resource APIs and model-generated filters must not expose arbitrary SQL, arbitrary includes or unrestricted writes. The explicitly privileged operational MCP console is a separate access boundary.

The goal is consistent Laravel resource/query APIs and explicit domain operations, not a second business-rule implementation inside JavaScript.

## Move the frontend toward components

Select one framework for the migration before installing dependencies. Vue is a reasonable option for progressively mounting components into the existing Blade interface; React is also viable if it better matches the team's skills. Record the decision and use that framework consistently. Do not introduce both or add a router/state library without a concrete need.

The future frontend should have:

- Feature pages/components for agenda, request list/detail, booking, notifications and configuration sections.
- Shared form controls, tables/cards, pagination, dialogs, loading/error states and template editors.
- A small API client for transport/authentication and feature-specific data access through composables/hooks or similarly focused modules.
- Local component state for editing, with shared state only where multiple components genuinely need it. Do not recreate the current global objects inside a large framework store.
- Declarative rendering and event handling in place of growing HTML string builders, direct DOM mutation and page-wide rerender functions.
- One clear owner for navigation, URL filters and browser history. Existing server routes can host migrated components first; a client router can follow when the migrated area needs it.

Preserve browser Back/Forward, refreshable URLs, filters, pagination, leave-page warnings, held slots and lock release. A framework does not remove the need to design those behaviors.

Do not discard the existing Blade page and attempt a complete rewrite in one release. While a feature is still implemented by the current code, make the smallest coherent change and avoid creating new globals or duplicating transport/authentication logic.

## Let the API load and update data in parts

Navigation within migrated frontend areas should update the needed components and requests instead of reloading the full application and fetching unrelated data. This is a future improvement to expand gradually; ordinary Laravel page loads remain valid during the transition.

- Keep bootstrap small: identity/permissions and essential shared reference/configuration data. Do not load all appointments, document bodies, notification history or templates at startup.
- Load the visible agenda date range, one list page, one selected record or one configuration section when needed.
- Perform filtering, sorting, search and aggregation on the server. Do not download an entire table merely to filter it in the browser.
- Fetch notification history, document metadata/content and integration details only when their panel/action needs them. Keep explicit backup export separate from routine browsing.
- Send changed fields or explicit domain commands. Preserve server-controlled actor identity, versions, validation and audit history.
- After saving, update the affected record and invalidate/refetch only the relevant list/range/summary. Reserve a full reload for a deliberate recovery path or a real application-version transition.
- Keep cache entries scoped by resource, filters, page and date range. Protect unsaved edits when applying background refreshes.
- Cancel obsolete searches where possible, and reject late responses for an old selection. Show usable loading, validation, conflict and retry states.
- Run independent requests concurrently when useful. Sequence requests only when later work depends on an earlier result; a long promise chain is not a substitute for smaller endpoints.
- Measure payload size, request count, response time and query count before introducing caching or extra abstraction. Avoid N+1 queries and broad eager loads.

## Keep the two delivery modes maintainable

The existing management routes render `gestion.blade.php`; `client:build` produces the standalone `public/index.html`. The generated HTML is a distribution artifact: do not hand-edit it or maintain a separate copy of domain logic there.

During the transition, preserve both delivery modes or explicitly agree a changed distribution requirement with the user. Once a frontend build tool is introduced, adapt the build/distribution pipeline to produce the required hosted and standalone artifacts from one component source tree. A single downloadable HTML file may require a deliberate packaging step; do not silently introduce required sibling assets or remove the local-file use case.

Keep API origins configurable. Preserve the distinction between hosted cookie/CSRF sessions and standalone Bearer-token sessions. Store the API address as a preference; do not move integration secrets or long-lived operational credentials into browser storage.

## Suggested migration sequence

### 1. Establish contracts and regression coverage

Inventory booking, grouped requests, rescheduling, cancellation, validation, imports, PDFs, notifications, templates and configuration. Record the API calls and expected behavior. Resolve outdated test fixtures/expectations deliberately; do not suppress failures to label the migration complete. Capture useful payload/query measurements.

### 2. Clarify backend resource boundaries

Use the existing Eloquent relationships, Orion search endpoint and focused services as the starting point. Add/adjust bounded resource endpoints and documented responses only where a migrated feature needs them. Keep concurrency and authorization checks on the server.

### 3. Introduce one frontend framework in a limited area

Choose a feature with clear boundaries, such as the request list. Mount its component in the existing page, reuse the current authenticated API, and preserve URL filters and pagination. Introduce a reproducible frontend build only after the framework/dependency choice is approved.

### 4. Move feature by feature

Migrate request detail and notification composition, then configuration sections, agenda and booking as appropriate to their risk. Complex booking flows need concurrency and unsaved-edit coverage before replacement. Share components/API utilities as real reuse appears.

For each completed feature, remove its superseded rendering/state path after checking behavior. Avoid leaving two active implementations to maintain indefinitely.

### 5. Improve navigation and distribution

When the necessary pages are migrated, replace full page navigation within that area with the selected framework's navigation/data-loading approach. Preserve browser history and direct links. Update `client:build`, deployment steps and downloadable artifacts together.

### 6. Retire the monolith gradually

Reduce `gestion.blade.php` to an application shell or smaller hosting views once its feature logic has moved. Remove obsolete JavaScript/managers and compatibility adapters only when no active path needs them. Keep the database/API contracts stable or version their changes deliberately.

## Completion criteria for each step

A migrated feature is complete when its observable behavior is covered, the relevant Laravel/Orion authorization and validation still apply, data loading remains bounded, stale responses and concurrent edits are handled, browser navigation works, and its old implementation is retired where appropriate. Include notification opt-in, editable recipients, HTML sanitization and record history when those behaviors are in scope.

Use meaningful feature/API tests for backend boundaries, component/client tests for interaction and data loading, and browser checks for critical workflows. Use synthetic records and mocked integrations for tests. Check generated PDFs/email layouts when changing their presentation. Fix the smallest failing layer; do not rewrite unrelated working code or add tests that only mirror implementation text.

Keep MCP inspection and operational credentials separate. The user has explicitly authorized ALL registered Artisan commands for the operational token, including migrations, seeders and Tinker/PHP execution. Preserve that documented scope; do not silently add an allowlist or grant the same privileges to the inspection token/browser. Operational tokens are full application command credentials. A frontend or architecture refactor must not embed them in the UI or change their scope without an explicit request.

Document the affected commands, environment variables and API contracts in `README.md`. See [routine update instructions](../README.md#updating-an-existing-installation). Every step should be small enough to review, deploy and roll back without requiring the remainder of the roadmap to be finished.
