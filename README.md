# yabe²

Online auction platform built with Laravel 12 and PostgreSQL (LBAW 2026/27, group lbaw26162).

## Requirements

* PHP 8.3 or higher
* Composer 2.2 or higher
* Docker
* Node.js with npm (only to build the CSS)

See [INSTALL.md](INSTALL.md) for the installation guide.

## Local setup

```bash
cp .env.example .env
composer install
npm install
npm run build            # Tailwind CLI: resources/css/app.css -> public/css/app.css
docker compose up -d     # PostgreSQL and pgAdmin
php artisan key:generate
php artisan db:seed      # runs database/schema.sql and database/populate.sql in DB_SCHEMA
php artisan serve
```

In another terminal, run `php artisan schedule:work` so expired auctions are closed every minute locally (the production image already runs `schedule:run` via cron).

The `.env` file is not tracked by Git.

## Accounts

All seeded accounts use the password `1234`. Use any of them in the local setup or in the production image. New, changed and reset passwords must have at least 8 characters, including letters, numbers and symbols; the seeded `1234` still works for login.

| Role | E-mail | Notes |
|---|---|---|
| Administrator | `d@d.d` | David Ferreira |
| Administrator | `pedro@d.d` | Pedro Ferreira |
| Member | `artur@d.d` | owns auction 1 (with bids) and auction 2 |
| Member | `adan@d.d` | owns auction 3 (with bids) and auction 4 (no bids, can be edited or deleted) |
| Member | `catia@d.d` | owns the draft auction 9 and the stopped auction 10 |
| Member | `sara@d.d`, `sandra@d.d`, `mariana@d.d` | bidders with credit |
| Member | `ines@d.d` | no credit (to see the credit rules) |

## Tests

Tests run against the isolated database `lbaw26162_test` (the suite refuses any other database and loads `schema.sql` and `populate.sql` into it once per run):

```bash
docker exec lbaw26162-postgres-1 psql -U postgres -d postgres -c "CREATE DATABASE lbaw26162_test;"
php artisan test   # phpunit.xml points it to lbaw26162_test
```

## Production image

`.env.production` points to `db.fe.up.pt` and is not tracked by Git.

```bash
docker login gitlab.up.pt:5050
./upload_image.sh
docker run -d --name lbaw26162 -p 8001:80 gitlab.up.pt:5050/lbaw/lbaw2627/lbaw26162
```
