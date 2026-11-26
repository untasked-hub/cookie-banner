# Contributing to CookieBanner Studio

## Local setup

Use PHP 8.4 or later, Composer, and Node.js 22. Enable PDO SQLite if you use SQLite.

```bash
mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set `DB_CONNECTION=sqlite` in `.env`. For PostgreSQL, set `DB_CONNECTION=pgsql` and configure the connection with `DB_*` settings or `DATABASE_URL`.

```bash
php artisan migrate
npm run build
php artisan serve --port=8080
```

Use `npm run dev` in a separate terminal for live frontend updates. Studio creates demo data on the first visit. Use `php artisan migrate --seed` if your checkout includes a Laravel database seeder.

## Tests and pull requests

- Run `./vendor/bin/pest` for PHP tests and `npm run typecheck` for Vue and TypeScript. Keep PHP coverage at 80% or higher.
- Run `npx playwright install chromium` once, then run `npx playwright test` with Studio running on port 8080.
- Use Laravel Pint for PHP (`./vendor/bin/pint` when installed) or follow PSR-12. Use Prettier and ESLint for JavaScript and Vue.
- Use Conventional Commits and open pull requests against `main`.
