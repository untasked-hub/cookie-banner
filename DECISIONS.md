# Project decisions

## Blueprint and rationale
- Blueprint: `laravel-inertia-vue`
- Rationale: This is a SaaS-style consent platform that needs durable site configurations and consent analytics, so Laravel/Inertia/Vue with Postgres is the closest available hosted business blueprint.

## Runtimes and versions
- laravel: 13.0.0
- php: 8.4.0
- vue: 3.5.0
- inertia: 3.0.0
- tailwind: 4.0.0

## Data, storage and deploy
- Data: Managed Postgres for tenant sites/settings and consent event summaries; avoid storing unnecessary personal identifiers. Managed storage reserved as platform-compatible resource.
- Deploy: Hosted app with migrations executed at startup via MIGRATION_DATABASE_URL; build candidate, smoke-test, promote, then publish type=app.

## UI kit, icons and tokens
- UI kit: shadcn-vue
- Icon family: lucide
- Tokens: follow the starter design tokens; adapt identity to the product.

## Capabilities and licenses
- Laravel backend
- Vue/Inertia custom dashboard
- Consent banner and preference controls
- Aggregate analytics

## Contracts and exceptions
- (none)

## Validation and known limitations
- Validation: docker compose -f compose.yaml config; docker compose run --rm test php -d pcov.enabled=1 vendor/bin/pest --coverage --min=80 --coverage-text
- Limitations: MVP is not a legal-compliance guarantee and does not yet integrate with third-party CMP/analytics providers.
- Guides in use:
- laravel-core
- laravel-validation
- laravel-eloquent
- laravel-migrations
- laravel-frontend
- laravel-testing
- vue-core
- inertia-core
- tailwind-core
- shadcn-vue-core
- lucide-core
- untasked-deploy-contract

## Next delivery
Ship the first useful vertical slice and verify the full user flow.
