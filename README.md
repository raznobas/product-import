# Symfony + Doctrine ORM + Angular Test Assignment

XLSX import and product catalog demo project. Backend is Symfony + Doctrine + PostgreSQL, frontend is Angular + Vite.

## Prerequisites

- Docker Desktop with `docker compose`
- GNU Make
- (Optional) local Node.js 20+ for frontend commands outside containers
- Frontend/e2e runs in the official Playwright container image, so browser binaries work on Windows hosts through Docker.

## Quick Start (Clean Clone)

```bash
make bootstrap
```

This runs:

1. `make up`
2. `make composer-install`
3. `make migrate`
4. `make seed`
5. `make frontend-install`
6. `make test-bootstrap`

## Service URLs

- Backend API: `http://localhost:8080/api`
- Swagger UI: `http://localhost:8080/api/doc`
- OpenAPI JSON: `http://localhost:8080/api/doc.json`

## Run Manually

Start backend, database, install dependencies, apply migrations, and load fixtures:

```bash
make bootstrap
```

Start Angular dev server in the foreground:

```bash
make frontend-dev
```

Open:

- Catalog: `http://localhost:5173/products`
- Import page: `http://localhost:5173/import`

## Checks

Run focused checks:

```bash
make api-doc-check
make test-backend
make frontend-build
```

Run e2e tests:

```bash
make e2e
```

`make e2e` installs frontend dependencies, installs Playwright Chromium, and starts its own Vite server through Playwright. Do not run `make frontend-dev` for e2e unless you want a separate manual browser session.

Run the full release check:

```bash
make release-check
```

`make release-check` installs backend dependencies, applies migrations, loads fixtures, runs backend tests, builds frontend, installs Playwright Chromium, and runs e2e.

If Playwright browser download fails because of a temporary network error, rerun `make e2e-install` and then `make e2e`.

## Common Commands

```bash
make up
make down
make logs
make composer-install
make migrate
make seed
make frontend-install
make e2e-install
```

## Import API Example

```bash
curl -X POST "http://localhost:8080/api/import" \
  -F "file=@valid-import.xlsx"
```

Expected success payload shape:

- `inserted` (int)
- `updated` (int)
- `skipped` (int)
- `issues[]` (`row`, `code`, `message`, `severity`)

Validation and parse failures return envelope:

- `code`
- `message`
- `details`
