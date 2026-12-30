# Contributing

## Development setup

1. Install Docker Engine with the Compose plugin (or Docker Desktop).
2. Clone the repository and enter its directory.
3. Copy `.env.example` to `.env`.
4. Start the stack with `docker compose up -d --build`.
5. Generate the application key and run migrations:

   ```bash
   docker compose exec -u root app php artisan key:generate
   docker compose exec app php artisan migrate --force
   ```

## Quality checks

Run the following before opening a pull request:

```bash
composer validate --no-check-publish
composer lint
composer analyze
composer test
docker compose config --quiet
```

For a running Docker stack, run the integration smoke checks:

```bash
bash scripts/smoke-test.sh
```

## Change expectations

- Keep application code formatted with Laravel Pint.
- Add or update automated tests for behaviour changes.
- Keep metric labels bounded; never label metrics with raw URLs, user IDs, SQL text, or exception messages.
- Keep secrets and local environment files out of version control.
- Update operational documentation when changing services, metrics, dashboards, alert rules, or recovery procedures.
- Keep commits focused and use descriptive commit messages.
