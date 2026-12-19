# Velox

PHP 8.2 + MySQL audit / company-secretarial portal for **velox.coditium.com**.

## Routes

| URL | Purpose |
|-----|---------|
| `/` | Public firm home page |
| `/login` | Staff login |
| `/dashboard` | Management overview (auth required) |
| `/companies` | Company list + search |
| `/companies/{id}` | Company detail, directors, charges |
| `/logout` | End session |

## Staff login

```
Email:    admin@velox.coditium.com
Password: Coditium@786
```

Seed / reset admin:

```bash
php scripts/seed_admin.php
```

## Local run

Document root must be `public/`:

```bash
php -S localhost:8000 -t public
```

Then open http://localhost:8000

## Hostinger deploy

Pushes to `main` run `.github/workflows/deploy.yml` and publish the app to https://velox.coditium.com/.

The workflow installs Composer dependencies, syncs application files to the Hostinger site folder, copies `public/` into `public_html`, and writes the production `.env` from GitHub Actions variables and secrets.

Manual checklist if you deploy by hand:

1. Point the subdomain document root to the `public` folder, or copy `public/` into `public_html` when the app files live one level above it.
2. Copy `.env` (or `.env.hostinger`) with production DB settings.
3. Ensure Remote MySQL allows the server (usually `localhost` on Hostinger — set `DB_HOST=localhost` when the app runs on the same server).

## Structure

```
Velox/
├── config/          # App & database settings
├── public/          # Web root
├── sql/             # Schema + CSV import data
├── src/             # Application code (PSR-4: Velox\)
├── views/           # PHP templates
├── scripts/         # Seed / import helpers
├── .env             # Local secrets (not committed)
└── bootstrap.php
```
# Velox
