# Database schema

The application uses MariaDB and a fresh migration baseline. The original HTML/JSON and the superseded migrations are local rollback material under ignored `old/`; they are not runtime dependencies.

## Relationships

```mermaid
erDiagram
    USERS }o--o{ ROLES : role_user
    USERS ||--o{ SERVICE_REQUESTS : registers
    SERVICE_REQUESTS ||--o{ APPOINTMENTS : schedules
    SERVICE_DAYS ||--o{ APPOINTMENTS : contains
    BOOKING_GROUPS o|--o{ APPOINTMENTS : groups
    APPOINTMENTS ||--o{ APPOINTMENT_EVENTS : records
    APPOINTMENTS ||--o| APPOINTMENT_EDIT_LOCKS : leases
    USERS ||--o{ APPOINTMENT_EVENTS : performs
    APPOINTMENTS o|--o{ DOCUMENTS : attaches
    SERVICE_DAYS o|--o{ DOCUMENTS : archives
    DOCUMENTS o|--o{ PRINT_LOGS : records
    USERS ||--o{ PRINT_LOGS : prints
    USERS ||--o{ ANNOUNCEMENTS : publishes
    USERS ||--o{ AUDIT_LOGS : performs
```

## Domain tables

| Table | Responsibility |
| --- | --- |
| `users` | A single identity per unique LDAP login; name, optional unique email, active flag, directory visibility, and optimistic version. LDAP accounts have a nullable password. Only the explicitly enabled local test administrator has a local password. |
| `roles`, `role_user` | Named roles and their account memberships. Directory editing cannot change roles or activation. Removing a directory entry only clears `is_operator`. Login names are immutable through directory editing. |
| `service_requests` | Applicant/contact/address snapshot for a request, requested items, notes, request code, submission channel/time, creator, and request version. Several appointments can share this row. Codes are indexed, but intentionally not unique: the workflow permits repeated codes. |
| `service_days` | One date primary key per used service day. Its row is locked for booking concurrency; empty hourly inventory and a slot pivot are unnecessary. |
| `booking_groups` | A stable group identifier and creator, including groups of temporary reservations before confirmation. |
| `appointments` | Date/time interval, request and group references, category, lifecycle status, cancellation type/reason, registration time, temporary expiry/session, exception justification, and version. Closure labels are stored only for non-request closures; request codes come from the linked request. |
| `appointment_events` | The single source of booking history: appointment, actor, event type, message, and occurrence time. Imported free-text history is retained as an imported event, without a second copy of applicant data. |
| `appointment_edit_locks` | One expiring editor lease per appointment, with user and browser session. Temporary editor state is separate from business fields. |
| `holidays` | Unique date and description. |
| `announcements` | Message, date window, importance, creator, and version. Author details are obtained through the user relation. |
| `documents` | Private file metadata, creator, and either a service-day or appointment foreign key. Bytes remain on the private storage disk. |
| `print_logs` | Printing time, service date, actor, archive filename/location, optional private document link, and version. A log can describe a workstation copy even when no server document exists. |

`registered_at` records when an individual booking was registered or confirmed; `submitted_at` belongs to the request, and `created_at` records row creation. They have distinct meanings.

Applicant addresses remain request snapshots, so changing an entity's preferred address cannot rewrite past requests. NIF and phone are strings. Parish remains text because historical values and Entities data are not a fixed internal identifier catalogue.

## Infrastructure

- `application_settings`: allowed configuration keys as a primary key, JSON value, update actor, and optimistic/import versions. No credentials, old snapshot markers, or fake lock settings.
- `application_locks`: shared/exclusive coordination of bookings, imports, and configuration changes.
- `application_revisions`: one monotonically increasing version for polling, updated atomically inside the write transaction. It replaces an ever-growing change table whose payload was never read.
- `agenda_transactions`: UUID request ID, authenticated actor, request hash, committed JSON response, and creation time for safe retries.
- `audit_logs`: authentication and administrative actions, actor, request context, and limited metadata.
- Laravel sessions, cache, jobs, and Sanctum token tables remain for the configured framework services.

## Keys, constraints, and concurrency

Internal relations use integer foreign keys. API resources have one required unique `public_id`; the existing string identifiers remain stable for bookmarks and import reconciliation. Newly created browser records use UUIDs. Duplicate `legacy_id`, `legacy_key`, and `record_key` columns have been removed.

MariaDB checks enforce hourly intervals within 08:00–14:00, category/status compatibility, a request reference for collection appointments, cancellation details, temporary expiry, announcement date order, and exactly one valid document ownership shape. Foreign keys protect referenced users, requests, groups, dates, and documents. Operational removal of bookings is a soft deletion; events and attachments remain attached.

Booking transactions lock existing appointments/requests and the affected service days in a consistent order, check versions, reject overlapping active intervals, and commit grouped changes together. Historic imported overlaps remain visible; normal API writes cannot introduce a new overlap. A unique date/time index alone would not correctly handle cancelled bookings, expiring holds, or multi-hour intervals.

Indexes support calendar ranges, appointment state/category/date, exact request code and NIF searches, event retrieval, print order, and document ownership. The API loads history in one batched query only when details are requested.

`row_version` prevents stale edits. `imported_version` records the last import version so a later upsert preserves application edits, including shared request edits made through another appointment. `imported_from_access` is a source flag used by the interface, not a duplicate identifier.

## Seeders and imports

- `CoreSeeder`: required role names, application coordination row, and revision counter.
- `TeamUserSeeder`: supplied staff identities and role memberships, idempotently, without fabricated passwords.
- `DatabaseSeeder`: core/team setup and the optional local test administrator.
- `LocalTestAdminSeeder`: local environment plus explicit configuration flag only; `admin` / `123`.

Migrations define structure; seeders define initial data. JSON/Access/CSV import is an authenticated administrative boundary that maps into this schema. There is no runtime snapshot table or one-time upgrade command. Expired temporary holds are not restored as active bookings. Back up MariaDB and private document storage together.
