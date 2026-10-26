# CIGMA Remoções a Pedido

Laravel application for waste-removal requests, scheduling, validation, reports, and team configuration. Laravel lives at the repository root. The supplied HTML and JSON are archived locally under ignored `old/`; application data is stored in MariaDB, not a shared JSON document.

## Stack and layout

- PHP 8.5, Laravel 13, Sanctum, Orion, Apache, MariaDB.
- `app/Services`: scheduling, configuration, and import rules.
- `resources/views/gestion.blade.php`: management interface and original form/report behavior.
- `public/js/application-api.js`: API client, scoped cache, partial updates, and retries.
- `docker/`: Compose, Dockerfile, and Apache/PHP configuration.
- `tests/Feature/` and `tests/Frontend/`: API and browser data-layer regression tests.

## Local setup

Copy `.env.example` to `.env` and configure the application key, database, LDAP, and Entities integration. This is the single application environment file. `docker/.env` contains Docker settings only, currently `APP_PORT=42922`; its example is `docker/.env.example`. Both actual env files are ignored by Git.

```sh
docker compose -f docker/compose.yaml up -d --build
docker compose -f docker/compose.yaml exec api php artisan migrate --seed --force
```

The container remains named `int_remocao_pedido`; its existing named storage/vendor volumes and external `cmf-local` network are preserved. MariaDB must be available on that network with the configured database/account. The local application uses port 42922, with health at `/api/health`.

For a fresh installation, install Composer dependencies and generate the application key before starting. The container supplies dependencies; CLI commands can run using `docker compose -f docker/compose.yaml exec api php artisan …`.

## Authentication and Entities

`/` requires login; `/pedido` is the focused public request form. The management screens use ordinary Laravel web routes: `/agenda`, `/estatisticas`, `/precos-regras`, `/configuracao`, and `/registos/{key}`. They share the existing Blade interface and API client. Menu navigation performs a normal page load; agenda dates, list filters/pagination, and statistics periods are reflected in query parameters. Record links carry a validated local return URL. Browser Back/Forward and refresh therefore restore the selected screen without an additional frontend framework. Unsaved forms retain a leave-page warning; temporary holds and edit leases are released when leaving. LDAP authentication provisions a local user on first successful login. Imported roles control administrator access to configuration, holidays, directory management, backup, and restoration. Actions are recorded in `audit_logs`; request history is recorded in `appointment_events`.

Set `LDAP_API_URL` and `LDAP_API_DISABLE_SSL` in root `.env`. Local development can enable `LOCAL_TEST_ADMIN_ENABLED=true` and run `php artisan db:seed --class=LocalTestAdminSeeder` for the test account `admin` / `123`; other accounts use LDAP.

Set `ENTITIES_API_URL`, `ENTITIES_TOKEN_URL`, `ENTITIES_CLIENT_ID`, and `ENTITIES_CLIENT_SECRET` in root `.env`. Laravel requests a client credentials access token, caches it encrypted until shortly before expiry, and renews it once if a search returns 401. The search endpoint requires `ENTITIES_SCOPE=see-entities`. A static `ENTITIES_API_TOKEN` is supported when client credentials are absent. The browser posts only the NIF to authenticated `POST /api/entities/search`. Laravel adds the bearer token, contacts Entities, and returns its JSON content. Credentials are never returned to the browser. After changing environment values, recreate the container and clear cached configuration if enabled:

```sh
docker compose -f docker/compose.yaml up -d --force-recreate api
docker compose -f docker/compose.yaml exec api php artisan config:clear
```

Import requires an authenticated administrator.

## Data access and concurrency

Startup loads small configuration/directory summaries and the visible calendar range. Calendar pages and paginated lists are fetched on demand; individual request details, search, statistics, and print history use separate requests. Full backup export is explicit. JSON, HTML, and scripts support HTTP compression.

Agenda writes send only changed fields to `POST /api/agenda/transactions`. Transactions lock affected service-day rows, validate server rules, enforce record/request versions, and commit grouped operations together. Transaction IDs make retries safe after a lost response. The server controls actor identity, history, hold/reservation expiry, and edit leases. Public submissions use the same booking service and service-day locks.

Private PDFs and attachment metadata are stored on the server. An optional local folder remains a workstation preference for additional PDF copies.

## Import and backup

The administrator page uses `GET /api/app/export` and `POST /api/app/import`. Import supports upsert or explicit replacement, validates the complete input before committing, preserves newer application edits during upsert, and supports UUID record IDs. Access and CSV adapters use this same authenticated import path. Secrets and workstation folder handles are excluded.

CLI validation and upsert:

```sh
php artisan app:import-data old/cigma_remocoes_dados.json --dry-run
php artisan app:import-data old/cigma_remocoes_dados.json
```

The migrations are a fresh, pre-production baseline. The local database has been rebuilt and its operational data restored. The superseded migrations and private SQL/JSON/document rollback backups are under ignored `old/`; there is no legacy snapshot table or upgrade command. Do not apply this baseline over an independently deployed older database without a planned backup and rebuild. Back up MariaDB and private document storage together.

`php artisan db:seed` installs core coordination records, roles, and the supplied staff accounts. It is idempotent and leaves LDAP passwords unset. The test administrator is seeded only in the local environment when explicitly enabled. See the schema document for table responsibilities, integrity constraints, and versioning.

See [database relationships](docs/database-schema-proposal.md).

## Verification

```sh
php artisan test --compact
npm test
```

The focused suite covers booking conflicts, grouped reservations, partial updates, stale versions, expiry, validation, imports, permissions, private documents, Entities proxy behavior, pagination, and safe retries. These commands do not import or erase the local MariaDB dataset.

## Audit and archived files

The `old/` directory contains the original HTML/JSON, obsolete scaffold views/assets/tests, the unused SQLite database, and duplicate generated editor tooling. It is excluded from Git and the Docker build. Runtime data remains in MariaDB and the named private-storage volume. The active page does not require Vite, Vue, or an npm build; Node is used only for the client regression tests.

The audit covers API transactions/concurrency, LDAP provisioning with controlled responses, active-account enforcement, administrator permissions, route/query restoration, grouped team reservations, field validation, scoped atomic imports, private documents, OAuth renewal, and preferred-address mapping. Real browser checks cover public submission, internal search/editing, menu navigation, and Back restoration. A service-sheet PDF was generated and archived successfully during the browser audit, but browser security blocked opening its preview; preview/physical printing remains unverified. Live LDAP sign-in and the binary Access parser require a real domain account and `.accdb` file; the supplied Access attachment is a shortcut, not a database. Import validation and rollback are tested independently.

The schema cleanup is covered by API regression tests on SQLite and MariaDB, plus the JavaScript data-layer suite. The full local restore is compared against its backup before the application is reopened. Real MariaDB concurrency returned one success and one conflict for simultaneous booking of the same slot; all disposable audit data was removed.
