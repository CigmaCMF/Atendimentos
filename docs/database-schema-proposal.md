# Database schema

The JSON snapshot contains `agend`, `feriados`, `impressoes`, `utilizadores`, `alertas`, notes, configuration, deletion markers, and sync metadata. `agend` currently contains 4,778 rows and mixes actual requests with schedule-slot records such as holds, reservations, and tolerances. The schema below separates these concepts while preserving legacy identifiers for import reconciliation.

## Core tables and relationships

```mermaid
erDiagram
    USERS ||--o{ SERVICE_REQUESTS : registers
    USERS ||--o{ REQUEST_EVENTS : performs
    SERVICE_REQUESTS ||--o{ REQUEST_EVENTS : has
    SERVICE_REQUESTS ||--o{ APPOINTMENTS : receives
    APPOINTMENTS ||--o{ APPOINTMENT_SLOTS : reserves
    SCHEDULE_SLOTS ||--o{ APPOINTMENT_SLOTS : assigned_to
    USERS ||--o{ PRINT_LOGS : records
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ DOCUMENTS : uploads
```

### `users` and `operators`

`users` contains LDAP-authenticated Laravel accounts, with unique login, name/email, password hash placeholder, active flag, and source `legacy_id`. The user import also preserves role labels and IDs in `legacy_roles` and `legacy_user_roles`; administrator membership is used for server-side authorization. `operators` preserves the legacy `utilizadores` directory (legacy id/key, login, name, email) and links matching usernames to `users`. The legacy user list has no passwords; authentication remains LDAP-only.

### `service_requests`

One row per public request: nullable `legacy_id`, unique nullable `legacy_key`, external request `codigo` (indexed but not unique because the UI permits confirmed duplicates), applicant name, NIF, phone, email, address, parish, requested objects, service type, reason, notes, status, `submitted_at`, and timestamps. Index `codigo`, `nif`, `status`, and submission date. Preserve NIF as text.

### `schedule_slots`

One row per concrete date/time slot generated from agenda rules. Fields: `id`, `service_date`, `starts_at`, `ends_at`, and timestamps. Enforce uniqueness on `(service_date, starts_at)` to prevent duplicate slot inventory.

### `appointments` and `appointment_slots`

An appointment is the booking or reservation lifecycle record, linked to a request when one exists. Store type (`collection`, `tolerance`, `reservation`), state (`held`, `reserved`, `confirmed`, `cancelled`, `expired`), nullable `hold_expires_at`, nullable `group_uuid`, and timestamps. The join table connects an appointment to one or more schedule slots. A transaction must lock affected slots and reject a slot that already has an active appointment. Keep the join table history; enforce current exclusivity in transaction logic. Expire holds on the server; a browser timer is not authoritative.

The import preserves repeated date/time rows as separate legacy appointments linked to the same unique schedule slot. This keeps the source history intact while making availability treat the slot as occupied. It does not silently choose a winner among legacy conflicts.

### `holidays`

Based on `feriados`: date, description, optional legacy id, and timestamps. Add a unique index on date.

### `request_events`

Append-only request and scheduling history: nullable request and actor foreign keys, event type, event time, and JSON metadata. Import parseable `historico` entries; retain unparsed history as a source payload.

### `print_logs`

Based on `impressoes`: printed date, timestamp, file name, location, operator, optional user foreign key, and nullable legacy id.

### `announcements`

Based on `alertas`: message, expiry, author, and timestamps. The current snapshot has no alert rows.

### `application_settings`

One row per setting key/value, with update timestamp and actor. Use it for agenda date bounds, daily slot limits, fees, public guidance, and operator links. Keep secrets out of settings and source control.

### Operational metadata and private documents

`application_changes` supplies a monotonic revision used for lightweight refresh polling. `agenda_transactions` records request IDs, request hashes, and committed responses so retrying a booking transaction does not duplicate history or appointments. `documents` stores private file ownership, paths, MIME types, names, and sizes; file bytes live on the private storage disk.

Appointments carry stable `record_key` identifiers, operational dates/times, outcomes, history, server expiry, and optimistic `row_version`. Shared request fields have a separate version on `service_requests` so editing a different slot in the same group cannot overwrite a newer applicant change. Settings and directory resources are versioned too. A shared/exclusive settings lock coordinates bookings with configuration changes and imports.

`legacy_application_states` is retained only as an upgrade archive. Runtime APIs read normalized tables and never replace a full JSON state. `audit_logs` records authenticated actions and public submissions without copying applicant details into audit metadata.

## Import mapping and decisions

- Map request-bearing `agend` rows to `service_requests` and booking records to `appointments`; connect active bookings to generated `schedule_slots` through `appointment_slots`.
- Convert `A agendar` and `Reserva` to held/reserved appointments, carrying expiry and group identifier. Convert `TOLERÂNCIA` to an appointment type and feriado rows to holidays/blocked availability.
- Generate availability from working days, date bounds, holidays, and slot rules; avoid persisting every future empty slot unless reporting requires it.
- Preserve `legacy_id` and `_c` as reconciliation keys. Do not carry browser-session ids, file locks, deletion tombstones, or sync revisions into the database concurrency model.
- The import command's dry-run reports row counts and unmapped agenda IDs/times without returning applicant data. The supplied source contains 4,778 agenda entries, 51 holidays, 32 operators, and 6 print logs. Keep the source JSON in restricted backup storage and out of Git.

## Public API and data protection

Limit public endpoints to submission and narrow availability reads; authenticate and authorize operator endpoints. Apply rate limits, server validation, audit logs, retention rules, TLS, and database backups. Transactions and slot locking must prevent double bookings.
