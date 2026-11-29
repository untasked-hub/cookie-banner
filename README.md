# CookieBanner Studio

CookieBanner Studio is an open-source consent banner platform that adds embeddable, privacy-friendly cookie consent to the sites you build, powered by Laravel, Vue, and Inertia.

## Features

- **Studio UI** to configure banner copy, appearance, and consent categories with a live preview.
- **Embed script generator** that provides a script tag for your site. The banner remembers visitor choices and can enable scripts marked with accepted categories.
- **Consent analytics** with accept, reject, and custom choice totals, daily trends, and category opt-in rates.
- **Agent and site onboarding API** at `/api/v1` for workspace registration, bearer token management, site configuration, and embed installation details.
- **Domain-host validation** that accepts hostnames and HTTP(S) URLs during site setup and stores the normalized host.

## Quick start

Install PHP 8.4 or later with PDO SQLite, Composer, and Node.js 22. Run these commands from the project root.

```bash
mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs storage/app/public
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set `DB_CONNECTION=sqlite` in `.env`, then run the following.

```bash
php artisan migrate
npm run build
PHP_CLI_SERVER_WORKERS=4 php artisan serve --port=8080 --no-reload
```

Open <http://localhost:8080> to explore the demo or create a workspace, add your site, and copy its embed tag.

Use **Run doctor** in Studio after signing in, or run `php artisan cookiebanner:doctor` from the project root. Add `--json` for a machine-readable report. The Studio check makes an HTTP request to the embed URL, so the PHP development server needs multiple workers when it serves that URL itself.

## Install and publish changes

Copy the default tag from Studio’s Install checklist or use `install.script_tag` from the onboarding API. Paste it into the page’s `<head>`. The tag stays the same when you publish banner changes. Visitors load the latest configuration on their next page load.

If your site requires Subresource Integrity, open **Advanced installation options** in the checklist or use `install.pinned_script_tag` from the API. After publishing a banner change or whenever the embed runtime changes, replace the entire pinned tag everywhere it is installed. The browser checks the integrity hash against the downloaded script and blocks it if the hash is out of date.

## Preferences link and withdrawing consent

Copy the preferences link from Studio or from `install.preferences_snippet` in the onboarding API response. Paste it where visitors can find it, such as the footer of any page that loads the embed. The API also returns `install.preferences_note`.

```html
<a href="#cookie-preferences" data-cookiebanner-preferences>Cookie preferences</a>
```

Clicking the link opens preferences. Loading a page with the `#cookie-preferences` hash also opens the panel, whether or not a choice is saved. Visitors with a saved choice can select **Withdraw optional consent**. Integrations can call `window.CookieBanner.openPreferences()` and `window.CookieBanner.withdrawConsent()` after the embed loads.

Withdrawal clears the consent cookie, closes the banner, dispatches `cookiebanner:consent`, and sends the `withdraw` action to `POST /api/consent/{publicKey}` with only required categories accepted. Already-loaded optional scripts may require a page reload to stop. The embed treats the visitor as having no saved choice on the next load.

## Banner snapshots

Creating a site and saving its banner settings each capture an immutable copy of the published embed configuration. The **Snapshots** tab shows the active site's latest 50 versions, newest first, and marks the current live version. Use **Export banner config JSON** to download the stored configuration from `GET /sites/{site}/snapshots/{snapshot}/export`. Exports follow the same access rules as the live banner export.

Consent events link to a snapshot by site and `consent_version`. The embed sends the version it rendered, including when a visitor responds after a newer version goes live. Older clients that omit the version use the live version at submission time.

The migration captures only the configuration live at migration time for each existing site. It treats site version 0 as version 1. Legacy events without a matching version have no snapshot recorded. Exports preserve their original `consent_version` and show a null `snapshot_created_at` in JSON or an empty field in CSV.

Workspace tokens can list an owned site's snapshots at `GET /api/v1/sites/{public_key}/snapshots` and retrieve a stored snapshot at `GET /api/v1/sites/{public_key}/snapshots/{snapshot}`. The list is paginated and the detail endpoint takes a snapshot ID.

## Export consent events

Call `GET /api/v1/sites/{public_key}/events` with a workspace bearer token to export events for a site you own. The API returns JSON by default. In the browser, `GET /sites/{id}/events/export` downloads JSON and is available for demo sites and sites you own. Add `?format=csv` to either URL to download CSV.

Each export contains up to 5,000 events, newest first. The `days` filter defaults to 90 and is clamped to 1–365. Optionally filter by `action` (`accept_all`, `reject_all`, `custom`, `dismiss`, `gpc_auto`, or `withdraw`) and integer `consent_version`. Invalid filters fall back to their defaults. JSON uses schema `cookiebanner/v1` and reports the effective values in `metadata.filters`.

Exports include `created_at`, `consent_version`, `action`, `accepted_categories`, `rejected_categories`, `compliance_mode`, `device_type`, `country_code`, `page_path`, and `snapshot_created_at` (ISO 8601). CSV represents category arrays as JSON and prefixes spreadsheet formula characters with an apostrophe. Visitor hashes are excluded from both formats.

## Testing

Run `./vendor/bin/pest` for PHP tests and `npm run typecheck` for Vue and TypeScript. With Studio running on port 8080, install Chromium with `npx playwright install chromium` and run `npx playwright test`. Set `CHROME_PATH` to use a system browser or `APP_URL` to use a different Studio URL.

Validate the Docker Compose configuration and run the PHP suite with coverage in the test container.

```bash
docker compose config --quiet
docker compose run --build --rm test php -d pcov.enabled=1 vendor/bin/pest --coverage --min=80 --coverage-text
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for contributor setup and pull request guidance.

## Self-hosting

Copy `.env.example` to `.env`. Set `APP_KEY` to a generated Laravel application key, `APP_URL` to the public Studio URL, and `DATABASE_URL` to the PostgreSQL runtime connection. The default PostgreSQL schema is `app`. Give the runtime role access to that schema and its tables and sequences.

Set `MIGRATION_DATABASE_URL` to a separate connection with permission to migrate the same schema. The container entrypoint runs migrations with that connection before starting the server.

Run `docker compose up --build -d` to start Studio. The [Dockerfile](Dockerfile) builds the frontend assets. Hosted Untasked instances receive connection settings from the platform using [untasked.yaml](untasked.yaml). Image rollbacks leave database migrations, rows, and uploads in place.

## License

CookieBanner Studio is released under the [MIT license](LICENSE).
