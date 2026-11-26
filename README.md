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
mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs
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
php artisan serve --port=8080
```

Open <http://localhost:8080> to explore the demo or create a workspace, add your site, and copy its embed tag.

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
