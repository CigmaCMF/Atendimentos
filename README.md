# CIGMA Remoções a Pedido

Laravel application for waste-removal requests, scheduling, validation, reports, and team configuration. Laravel lives at the repository root. The supplied HTML and JSON are archived locally under ignored `old/`; application data is stored in MariaDB, not a shared JSON document.

## Stack and layout

- PHP 8.5, Laravel 13, Sanctum, Orion, Apache, MariaDB.
- `app/Services`: scheduling, configuration, and import rules.
- `resources/views/gestion.blade.php`: management interface and original form/report behavior.
- `public/js/application-api.js`: API client, scoped cache, partial updates, and retries.
- `docker/`: Compose, Dockerfile, and Apache/PHP configuration.
- `tests/Feature/` and `tests/Frontend/`: API and browser data-layer regression tests.

The future maintainability roadmap is documented in [.claude/best-praticses.md](.claude/best-praticses.md). It describes a gradual move toward Laravel/Orion resource APIs and a component-based Vue or React frontend; it is future work, not an already-installed framework or a requirement to rewrite the app during routine fixes.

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

Set `LDAP_API_URL` and `LDAP_API_DISABLE_SSL` in root `.env`. The `admin` account authenticates against its local password in every environment. Set/reset it interactively with `php artisan admin:password`; there is no default staging/production password. Local development can enable `LOCAL_TEST_ADMIN_ENABLED=true` and run `php artisan db:seed --class=LocalTestAdminSeeder` for the test account `admin` / `123`; other accounts use LDAP.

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


## Notifications, templates, signatures and prices

All active users may explicitly send SMS/email or record a manual telephone notification. Notifications are optional and disabled by default after editing a request. The dedicated SMS/email actions open a composer for confirmation. The recipient can be changed without changing the applicant's stored contact. Notification records retain the request, appointment, NIF, actual destination, message, actor, versions and delivery history.

Manual/telephone notifications become completed when the operator confirms the contact. SMS is sent through the server-side SMS API proxy; upstream pending and pending-gateway states remain pending until the gateway reports a later state. Delivery updates arrive through the authenticated webhook or `notifications:sync`. Email is queued through Horizon; acceptance by SMTP is recorded as notified, which does not prove inbox delivery or reading.

Template management is limited to active administrators `admin`, `cemife`, `odcrpi`, `iosofe`. Sending is not restricted to that list. `/configuracao` groups Base de dados, Utilizadores, Integrações and Modelos. Modelos contains Email, SMS, Assinaturas and Preços. Email/SMS models can be created, edited and soft-deleted; earlier notification snapshots stay intact. Confirmation, rescheduling and cancellation models are provided. Dynamic variables are substituted by the server, with user content sanitized for HTML output.

Signatures support editable content and PNG/JPEG replacement images (maximum 2 MB). Image files stay in private storage; immutable versions keep queued mail snapshots reproducible. Price presentation controls table width, text size, spacing and headings. A blank title omits the title and year. Actual prices/year remain in Preços e regras. Use **Validar tabela e pré-visualizar** before saving and **Testar envio** with an explicit email destination to check the queued output. These actions send actual email to that selected test address.

Install missing default models and management roles on staging using the targeted seeders:

```sh
php artisan db:seed --class=NotificationAdministratorSeeder --force
php artisan db:seed --class=EmailTemplateSeeder --force
php artisan db:seed --class=SmsTemplateSeeder --force
```

The template seeders create missing defaults; they do not replace existing edited bodies. Custom templates/signatures and price presentation are database content, not Blade files. Use a planned database transfer when promoting those custom records; replacing `resources/` alone does not transfer them.

The new-pedido form requires the operator to confirm that the citizen was informed of the service conditions. The server records who confirmed and when. Existing requests are not retrospectively marked as confirmed. Service-sheet, list and statistics PDFs use the shared Funchal Ambiente logo; the standalone HTML embeds it at build time.

## Mail, SMS and background processing

Configure SMTP in the root `.env` using `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` and `MAIL_TIMEOUT`. Use `MAIL_MAILER=log` when no delivery is wanted. `MAIL_TESTS` is the CLI test destination and the local-development redirect for ordinary request mail. Do not assume that setting it redirects staging/production mail: the explicit template test action uses the address entered by the operator.

`php artisan mail:test` queues a synthetic email exclusively to `MAIL_TESTS`. It sends actual mail when Horizon processes the job. No email is sent merely by building the HTML or listing MCP tools.

Configure `SMS_API_URL`, `SMS_APP_ID`, `SMS_APP_KEY`, `SMS_CONTEXT_ID`, `SMS_API_MOCK_ONLY`, `SMS_WEBHOOK_URL` and `SMS_WEBHOOK_TOKEN`. Use the mock SMS service during local testing and keep `SMS_API_MOCK_ONLY=true`. Only explicitly disable it when preparing an authorized real gateway environment. The public webhook URL must be reachable by the SMS API and use the shared webhook credential. The Integrações page checks/activates the matching subscription and shows its current configuration.

Horizon processes Redis queues `emails` and `notifications`. Configure the reachable Redis host, `REDIS_CLIENT=predis` and `REDIS_QUEUE_RETRY_AFTER=120`. `QUEUE_CONNECTION=redis` is the recommended default when Horizon is the worker. Staging may run Horizon under Supervisor without separate notification-worker or scheduler containers:

```sh
php artisan horizon
```

The scheduler still needs cron. For `/etc/crontab` or `/etc/cron.d`, adapt this application path and include the user field:

```cron
* * * * * www-data cd /var/www/html/int_remocao_pedido && /usr/local/bin/php artisan schedule:run > /dev/null 2>&1
```

For a personal `crontab -e`, omit `www-data`. Scheduled work includes notification reconciliation every minute, Horizon snapshots every five minutes, and expired API-token cleanup daily. After deploying job code, `php artisan horizon:terminate` lets Supervisor restart Horizon with the new code. Avoid clearing queues to apply a deployment.

## Standalone HTML and Claude API inspection

`public/index.html` is a generated, self-contained copy of the management page. It includes the current Blade page's scripts, styles, import tools and PDF logo. It is not a second implementation. Download/copy this one file to a workstation and open it in Chrome or Edge, or visit `/index.html` on the server. The existing Laravel page routes continue to work.

Build it after changing the Blade page, its JavaScript or PDF logo:

```sh
php artisan client:build --no-interaction
# Optional override; the origin must not include /api:
php artisan client:build --api-url=https://site-stg-remocao-pedido.funchal.pt --no-interaction
```

The generated default is staging. The login dialog lets the user change the API address. Only that address is saved in `localStorage`; a token is saved in `sessionStorage`, separately for each API origin. Passwords and integration secrets are never saved or compiled into the HTML. If a browser disallows storage for local files, storage is limited to the open document and reloads require login again. There is no offline database or automatic offline replay.

The HTML sends `POST /api/auth/token`, using the same LDAP authentication as the web page, with the existing local `admin` account as the exception. Tokens have `app:access` and expire after eight hours by default. Reloading/navigation fetches the current permissions from `GET /api/auth/session`. Logout revokes the current token. The existing Laravel scheduler prunes expired token rows daily (24-hour retention after expiry). Existing administrator/template permissions still apply server-side. Browser Back follows ordinary URL history (`index.html?view=agenda`, `?view=reg&id=...`, etc.). Horizon links open the server's web login separately.

### Server configuration and deployment

Deploy the application changes, configuration, public JavaScript/logo files and generated HTML together. No new Composer packages or database migrations are needed for this feature; the existing Sanctum token table is reused.

```dotenv
APP_URL=https://site-stg-remocao-pedido.funchal.pt
STATIC_CLIENT_API_URL=https://site-stg-remocao-pedido.funchal.pt
STATIC_CLIENT_TOKEN_MINUTES=480
API_ALLOWED_ORIGINS=https://site-stg-remocao-pedido.funchal.pt,http://localhost:42922
API_ALLOW_FILE_ORIGIN=true
```

`file://` documents send `Origin: null`. Enabling `API_ALLOW_FILE_ORIGIN` allows that opaque origin without cookies; every internal operation still needs an explicit Bearer token. Sandboxed documents can also have a null origin, so CORS is not an authorization boundary. Disable this option if local files are no longer required. Other web origins must be explicitly listed. Use HTTPS for remote APIs; only loopback development origins allow HTTP. HTTP Bearer requests bypass cookie/CSRF session middleware; the web application's cookie requests keep their CSRF protection.

After deploying:

```sh
php artisan optimize:clear
php artisan client:build --no-interaction
```

Make sure the reverse proxy permits `/index.html`, `/api/auth/*`, `/api/docs` and the application API. A proxy/SSO login page or 403 before Laravel cannot be fixed in the downloaded HTML. No deployment to staging is performed by the build command.

### API documentation

`GET /api/docs` returns OpenAPI 3.1 JSON with the actual route catalog, controller references, authentication, query parameters, important request bodies and workflow notes. This endpoint contains no tokens or live records. The database schema and data queries require an inspection token. The catalog covers all routes, but generic request-body entries are not exhaustive validators; the implementing Form Requests/controllers remain authoritative. In particular, do not send notifications merely to test discovery.

### Dedicated Claude access

Create the account/token on the environment whose data Claude should inspect:

```sh
php artisan api:inspection-token --days=7 --no-interaction
```

This creates a dedicated `claude` account with no password, administrator role or operator role. Interactive LDAP/web/token login for this reserved username is refused. The command writes an expiring token to `storage/app/private/claude-api-token` with mode `0600` and prints only the path. The token has **only** `inspection:read`. Re-running the command rotates/revokes prior inspection tokens. It refuses to overwrite an existing application account named `claude`. Keep this private file outside `public` and version control.

Available endpoints:

- `GET /api/inspection/agenda`: validated date/text/NIF/code/status filters; paginated, default 25, maximum 200 rows per page.
- `GET /api/inspection/statistics`: year/month aggregates.
- `GET /api/inspection/schema`: columns and foreign keys for domain tables. Excludes users, personal access tokens and settings values.

Inspection tokens cannot use the ordinary application API, send email/SMS, upload files or change pedidos. There is no arbitrary SQL endpoint. Application tokens cannot use inspection endpoints either. API data can include personal information; use filters and retrieve only the records needed for the requested analysis.

Revoke access:

```sh
php artisan api:inspection-token --revoke --no-interaction
```

### MCP setup for Claude Desktop / Claude Code

`php artisan api:mcp` is a local stdio MCP bridge. It uses the dedicated remote API endpoints, not direct database access or Laravel Boost's developer tools. It supports the 2025-11-25 initialize protocol and older negotiated revisions; newer clients can use their legacy compatibility path. It is not a public HTTP MCP endpoint.

Four read-only tools are available: `api_documentation`, `query_agenda`, `statistics`, `database_schema`. Documentation and schema are also MCP resources. No credentials appear in tool arguments or responses. In default read-only mode the bridge sends only allowlisted GET requests, does not follow redirects and uses normal TLS verification. Optional operational tools below use a separate credential and fixed POST operation requests.

For the existing local Docker setup, merge `docs/claude-mcp.example.json` into your Claude MCP configuration. The token remains in the API container's private storage volume. The example connects to the **local** API; it does not grant access to staging.

For staging, deploy the API first, issue a staging inspection token with the command above, and securely copy its private token file to the machine running Claude. With this repository and PHP 8.5 available there:

```json
{
  "mcpServers": {
    "cigma-readonly": {
      "command": "/absolute/path/to/php",
      "args": [
        "/absolute/path/to/int_remocao_pedido/artisan",
        "api:mcp",
        "--url=https://site-stg-remocao-pedido.funchal.pt",
        "--token-file=/absolute/private/path/staging-cigma-token",
        "--no-interaction"
      ]
    }
  }
}
```

Configure only the read-only bridge for this account. The repository's existing development MCP/Boost configuration is a separate developer capability and is not the restricted Claude integration.


### Local Claude MCP example

The complete local read-only configuration is:

```json
{
  "mcpServers": {
    "cigma-readonly": {
      "command": "docker",
      "args": ["exec", "-i", "int_remocao_pedido", "php", "artisan", "api:mcp", "--url=http://127.0.0.1", "--no-interaction"]
    }
  }
}
```

The private inspection token created in the API container stays in its named storage volume. Local and staging tokens are separate; creating a local account does not create a staging account.

## Optional authenticated Artisan tools for Claude

Operational MCP access is separate from the read-only inspection token and the browser's application token. With `api:mcp --operations`, the dedicated operational credential permits **every registered Artisan command** on the target deployment. There is no command allowlist. The API endpoint is `POST /api/mcp/artisan`, disabled until explicitly enabled.

This is full application command access: migrations, seeders, database wipes, imports, queue control, notification-sending commands, config inspection and Tinker are included. Tinker can execute PHP and reach operating-system capabilities available to the application process. Token holders are responsible for commands and their consequences. Passing an argument array avoids an intermediate shell; it does not sandbox the commands themselves. Never put this credential in the frontend or give it to a read-only consumer.

Generate a random credential yourself, for example:

```sh
openssl rand -hex 32
```

Configure the **target server's** root `.env`:

```dotenv
MCP_ARTISAN_ENABLED=true
MCP_ARTISAN_TOKEN="paste-the-generated-secret-here"
MCP_ARTISAN_TIMEOUT=30
MCP_ARTISAN_CONTROL_STORE=file
# Optional PHP CLI executable override:
MCP_ARTISAN_PHP_BINARY=/usr/local/bin/php
```

Replace the placeholder; the server refuses credentials shorter than 32 characters. Keep the key in ignored environment files or a secret manager, never in URLs, HTML, prompts, source control or tool arguments. Use different keys per environment. `MCP_ARTISAN_ALLOWED_OPERATIONS` has been removed; an old value in `.env` is ignored and can be deleted.

| MCP tool | API operation | Behavior |
| --- | --- | --- |
| `artisan_run` | `run` | Any registered command with a `command` name and optional `arguments` string array |
| `artisan_routes` | `routes` | Shortcut for `route:list --json --except-vendor`, with optional `path`/HTTP `method` filters |
| `artisan_schedules` | `schedules` | Shortcut for `schedule:list --json` |
| `artisan_build_client` | `build-client` | Shortcut for `client:build`, using server `STATIC_CLIENT_API_URL` |
| `artisan_access_tests` | `tests` | Shortcut for the existing isolated access test suite |

Example `artisan_run` tool arguments:

```json
{
  "command": "route:list",
  "arguments": ["--path=api", "--json"]
}
```

Use `command: "list"` with `arguments: ["--raw"]` to discover registered commands. Supply each positional argument/option as a separate string. Do not pass a shell command line as the command name. Commands are checked against the installed Laravel command registry; unknown command names return 422. Arguments are limited to 100 strings of at most 16,384 characters each, with NUL bytes rejected. Whitespace and empty string arguments are preserved.

The equivalent authenticated HTTP request body is:

```json
{
  "operation": "run",
  "parameters": {
    "command": "route:list",
    "arguments": ["--path=api", "--json"]
  }
}
```

Most commands receive `--no-interaction --no-ansi`. For `test`, the runner uses PHPUnit's `--colors=never` instead because the test wrapper forwards options to PHPUnit. Production commands that require explicit confirmation may need their own `--force` option; it is not added automatically. Interactive stdin/TTY sessions are not provided. Long-running workers must be invoked with appropriate bounded options or managed outside this request/response tool.

Disabled access returns 404; wrong credentials return 401; an empty/short server credential returns 503; invalid command names or malformed arguments return 422. Requests are limited to ten per minute and run one at a time; concurrent execution returns 409. Timeout defaults to 30 seconds and is capped at 60 seconds. Set proxy/PHP request timeouts longer than the command timeout. These execution limits are not a command permission allowlist.

The control cache store defaults to `file`, independent of application database tables, so schema changes do not prevent later restoration commands from authenticating or acquiring a lock. For multiple API hosts, configure a suitable shared independent store with `MCP_ARTISAN_CONTROL_STORE`. Do not choose the database being operated on.

Each execution records `mcp.artisan.started` and a finished/failed/timed-out event in `audit_logs`, with request ID, operation, command name, argument count and exit code. **Argument contents are not logged**, because unrestricted commands may receive passwords or other sensitive data. Responses contain `command`, `successful`, `exit_code`, `output`, `error_output`, `request_id` and `truncated`; stdout/stderr are capped at 64 KiB each and the configured operational keys are redacted. Other data/secrets printed by the requested command can be returned to the privileged token holder. Nonzero exit codes become failed MCP tool results; timeouts return 504. If the audit database/table is unavailable, execution remains possible and audit metadata falls back to the application log (then PHP error log if needed). Commands changing the audit tables can affect database audit records. This is necessary for full command access to remain usable during database restoration.

The `artisan_access_tests` shortcut retains its isolated setup: `APP_ENV=testing`, in-memory SQLite, empty `DB_URL`, array cache/session/mail, synchronous queueing and a unique `APP_CONFIG_CACHE` path. It runs `StaticClientAccessTest.php` only and requires PHPUnit/dev dependencies and PDO SQLite. **General `artisan_run` execution uses the deployment environment**, including when the caller chooses a different test command/path; use the isolated shortcut when that is the desired behavior. The full token can run commands that change deployment data or send real messages.

The build shortcut needs write permission on `public/index.html`. Other commands run under the API process's OS user and permissions. The token is not an OS/container isolation boundary. The tool does not perform automatic confirmation or restrict destructive registered commands.

### Enable the tools locally

After changing a Docker `env_file`, recreate the affected API container so its environment is refreshed, then clear cached Laravel configuration:

```sh
docker compose -f docker/compose.yaml up -d --force-recreate api
docker exec int_remocao_pedido php artisan optimize:clear
```

Merge this configuration into Claude Desktop/Code (also available as `docs/claude-mcp-operations.example.json`):

```json
{
  "mcpServers": {
    "cigma-operations": {
      "command": "docker",
      "args": ["exec", "-i", "int_remocao_pedido", "php", "artisan", "api:mcp", "--url=http://127.0.0.1", "--operations", "--no-interaction"]
    }
  }
}
```

For the local launcher, the bridge can use `MCP_ARTISAN_TOKEN` already configured in that application's environment. Without `--operations`, it exposes only the original four read-only tools even when the command credential exists. With the flag, it adds the five operational tools, including general `artisan_run`; the target server checks its enable flag and credential for every execution.

### Connect to staging from a separate machine

Configure `MCP_ARTISAN_CLIENT_TOKEN` in the ignored `.env` of the checkout running the MCP bridge. Its value must match staging's `MCP_ARTISAN_TOKEN`. This client variable does not enable operational access on the target server. Use staging's separate inspection token file for data queries.

```json
{
  "mcpServers": {
    "cigma-staging-operations": {
      "command": "/absolute/path/to/php",
      "args": [
        "/absolute/path/to/int_remocao_pedido/artisan", "api:mcp",
        "--url=https://site-stg-remocao-pedido.funchal.pt",
        "--token-file=/absolute/private/path/staging-cigma-token",
        "--operations", "--no-interaction"
      ]
    }
  }
}
```

Remote calls require HTTPS (loopback development allows HTTP). The bridge does not follow redirects or retry operational POST requests automatically. The target reverse proxy must permit `/api/mcp/artisan`; a proxy-level 403 or SSO gate happens before this credential can be checked. The stdio bridge is for Claude Desktop/Code and compatible local MCP hosts, not a public HTTP MCP connector URL.

### Disable or rotate access

Set `MCP_ARTISAN_ENABLED=false` to disable all operations, or replace `MCP_ARTISAN_TOKEN` to rotate the command credential. Refresh the target container/process environment and clear/rebuild Laravel's config cache as appropriate. Update `MCP_ARTISAN_CLIENT_TOKEN` on remote bridge machines and restart their Claude MCP process after rotation. The separate read-only token can be revoked with `api:inspection-token --revoke`.

## Updating an existing installation

Deploy the full changed application, not only `resources/`: API/controllers, configuration, routes, JavaScript and public assets may all be part of a release. Keep the existing `.env`, application key, database and private storage volume.

For the current standalone/MCP changes, **no new migrations or routine seeders are required**. After copying/deploying the code, run these commands inside the application's runtime/container from the repository root:

```sh
php artisan optimize:clear
php artisan client:build --no-interaction
php artisan horizon:terminate --no-interaction
```

`client:build` uses `STATIC_CLIENT_API_URL` (staging by default); pass `--api-url=https://site-stg-remocao-pedido.funchal.pt` if you want to set that default explicitly for this build. A browser's previously saved API-address preference still takes precedence until the user changes it at login. Replace workstation copies with the newly generated `public/index.html` when distributing UI changes.

Horizon must be running under a process manager that restarts it after `horizon:terminate`. The command lets the current job finish before workers restart with the new code. Continue the existing scheduler cron; no new notification/scheduler container is needed for this update.

For the local Docker setup, the equivalent commands are:

```sh
docker exec int_remocao_pedido php artisan optimize:clear
docker exec int_remocao_pedido php artisan client:build --no-interaction
docker exec int-remocao-pedido-horizon php artisan horizon:terminate --no-interaction
```

On staging where Horizon is managed by Supervisor in the same runtime, use that runtime/container's `php artisan horizon:terminate` instead of the separate local Horizon-container name.

Additional steps depend on what actually changed:

| Change | Additional action |
| --- | --- |
| `composer.lock` changed | Run `composer install --prefer-dist --optimize-autoloader --no-interaction` in the target runtime before the Artisan commands. Deploy locked versions; do not use `composer update` as a deployment command. Use the deployment's normal `--no-dev` policy; operational access tests need PHPUnit/dev dependencies. |
| New reviewed migration files | Back up data and run `php artisan migrate --force --no-interaction` after clearing stale config, before reopening the updated UI. |
| Missing default templates/management roles | Run only the appropriate targeted seeders documented above. They are not a required step on every update. |
| Docker image, Dockerfile or runtime dependencies changed | Rebuild/pull the intended image and recreate the affected services, then run the release's application commands. |
| Values supplied through Docker `env_file` changed | Recreate every process/container that receives those values. `config:clear` alone cannot replace the environment inherited by an already-created container. |
| SMTP/SMS configuration, queue code or other long-running process configuration changed | Refresh its environment and restart the affected managed process gracefully. |
| Cached configuration/views are used | After environment values and the HTML build are correct, rebuild the caches with `php artisan config:cache` and `php artisan view:cache`. |
| MCP command credentials or bridge code changed | Update the appropriate server/client values and restart Claude's MCP process. Confirm the target server's enable flag and credential. |

Do not run `key:generate`, database rebuild commands or the local test-admin seeder as routine update steps. Do not regenerate an inspection token unless provisioning/rotating it is intended: issuing a replacement revokes the earlier inspection tokens. The application currently has no required npm/Vite build; introducing Vue/React and its build is part of the future roadmap.

After the update, check the health endpoint, login, agenda, configuration, generated HTML and the relevant queue/integration workflow. A source deployment does not bypass staging's reverse-proxy/VPN access policy.

## Deployment checklist

1. Back up MariaDB and the private document-storage volume before schema/data work.
2. Deploy application, configuration, views and public files together; a `resources/`-only upload misses the JavaScript and API changes.
3. Set `APP_ENV=staging` or `production`, the correct HTTPS `APP_URL`, database/Redis/integration values and a unique application key. Keep `APP_DEBUG=false` outside local development.
4. Install dependencies. Apply reviewed outstanding migrations with `php artisan migrate --force`. This does not authorize rebuilding an older independently deployed database with the pre-production baseline.
5. Run only the targeted seeders needed for missing roles/models. Configure the local break-glass administrator with `php artisan admin:password` when needed.
6. Run `php artisan optimize:clear`, then `php artisan client:build` with the intended default API origin. If you use cached configuration, rebuild it after the environment values are correct.
7. Restart Horizon gracefully, and confirm Supervisor plus scheduler cron are running. No additional scheduler container is necessary when cron already executes `schedule:run`.
8. Check `/api/health`, the web login, `/index.html`, `/api/docs` and the token login. Verify CORS from a workstation copy of the HTML. Local-file browser automation may be blocked by the automation tool even when Chrome/Edge can open the file normally.
9. Provision inspection credentials on the actual target environment. Enable full operational MCP only for trusted token holders, using a separate strong credential.
10. Test delivery using explicit test destinations and the SMS mock. Do not use real citizen contacts to validate configuration.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| `{{ asset(...) }}` appears in a requested JS URL | A Blade directive was placed inside `@verbatim`, or a server template was copied without compilation. Rebuild the standalone artifact with `client:build`. |
| Updated UI is missing | Deploy the relevant `public/js` files as well as Blade; rebuild `index.html`; clear compiled views/config and browser cache where appropriate. |
| Login fails for `admin` | Use the local database password. Set it using `admin:password`; LDAP does not validate this account. The optional `123` seeder is for explicitly enabled local development only. |
| Configuration gear/templates are hidden | Refresh the login/profile and check administrator role plus the template allowlist. The targeted administrator seeder adds the supplied management users. |
| Browser says CORS/network error | Check the actual API origin in the login dialog, HTTPS/VPN access, proxy policy and `API_ALLOW_FILE_ORIGIN`/`API_ALLOWED_ORIGINS`. |
| Standalone login returns 401 | Token expired/revoked; sign in again. Password failures return validation errors. |
| Request returns 409 | Reload current versions. Reuse exactly the original transaction ID/payload only for a lost response, not a changed edit. |
| Email/SMS stays queued | Check Horizon queues, Redis connectivity, scheduler and integration status. Pending gateway is not delivered. |
| Price variable says prices are missing | Save valid year/prices under Preços e regras, then validate the email price layout. A title may be blank; actual prices cannot. |
| MCP command tool is absent | Launch with `--operations` and configure the operational client/server credential. Default MCP stays read-only. |
| MCP command returns 404/401/422 | Check server enable flag / matching key / registered command and argument shape respectively. A reverse-proxy 403 is a separate access policy. |
| MCP build/test command fails | Read the returned exit code and bounded output; check PHP CLI path, write permissions, PDO SQLite and dev dependencies. |

## Focused checks for standalone and MCP changes

```sh
php artisan test --compact tests/Feature/StaticClientAccessTest.php tests/Feature/McpArtisanAccessTest.php
node --test tests/Frontend/*.test.mjs
vendor/bin/pint --dirty --format agent
php artisan client:build --no-interaction
```

The `artisan_access_tests` shortcut runs only `StaticClientAccessTest.php`; full operational token holders can also select other tests through `artisan_run`. Existing full-suite confirmation/notification expectations may require updates for later features; a green focused check does not establish that every older integration test passes.
