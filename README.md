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
npm run build            # resources/css/app.css -> public/css/app.css (Tailwind) and public/js/app.min.js (esbuild)
docker compose up -d     # PostgreSQL and pgAdmin
php artisan key:generate
php artisan db:seed      # runs database/schema.sql, populate.sql and demo.sql in DB_SCHEMA
php artisan serve
```

In another terminal, run `php artisan schedule:work` so expired auctions are closed every minute locally (the production image already runs `schedule:run` via cron).

The `.env` file is not tracked by Git.

## Accounts

All seeded accounts use the password `1234`. Use any of them in the local setup or in the production image. New, changed and reset passwords must have at least 8 characters, including letters, numbers and symbols; the seeded `1234` still works for login.

| Role | E-mail | Password | Notes |
|---|---|---|---|
| Administrator | `d@d.d` | `1234` | all admin permissions |
| Administrator | `pedro@d.d` | `1234` | all admin permissions |
| Member | `artur@d.d` | `1234` | owns auction 1 (with bids) and auction 2 |
| Member | `adan@d.d` | `1234` | owns auction 3 (with bids) and auction 4 (no bids, can be edited or deleted); leads auction 1 |
| Member | `sara@d.d` | `1234` | owns auctions 5 and 6 |
| Member | `sandra@d.d` | `1234` | owns the ended auctions 7 and 8 |
| Member | `catia@d.d` | `1234` | owns the draft auction 9 and the stopped auction 10 |
| Member | `mariana@d.d` | `1234` | owns auction 11 (Buy Now) and the ended auction 12 |
| Member | `ines@d.d` | `1234` | bidder (no credit without `demo.sql`) |

`database/demo.sql` adds 38 demo auctions (13–50) with photos, reserve and Buy Now prices and some bids, and 3000 € of credit to every member. They start when the file is loaded and end on 6–7 January 2027. The production database already has them.

The e-mails (password recovery) go to a Mailtrap sandbox inbox: sign in at https://mailtrap.io with `2006davidferreira@gmail.com` / `Yabe12345678@` and open **Email Testing → Inboxes**.

## Tests

Tests run against the isolated database `lbaw26162_test` (the suite refuses any other database and loads `schema.sql` and `populate.sql` into it once per run):

```bash
docker exec lbaw26162-postgres-1 psql -U postgres -d postgres -c "CREATE DATABASE lbaw26162_test;"
php artisan test   # phpunit.xml points it to lbaw26162_test
```

## Production image

The final version is the release [PA](https://gitlab.up.pt/lbaw/lbaw2627/lbaw26162/-/releases/PA). Its image is in the group's GitLab Container Registry and uses the production database (`db.fe.up.pt`):

```bash
docker login gitlab.up.pt:5050
docker run -d --name lbaw26162 -p 8001:80 gitlab.up.pt:5050/lbaw/lbaw2627/lbaw26162
```

The application is then available at http://localhost:8001, with the accounts above. Outside the FEUP network (VPN), if the container cannot resolve `db.fe.up.pt`, add `--dns 10.227.244.110 --dns 10.227.244.111` to `docker run`.

To publish a new image: `./upload_image.sh` (builds the CSS and JavaScript, then pushes amd64 and arm64 images). `.env.production` points to `db.fe.up.pt`, must have `APP_DEBUG=false` and is not tracked by Git.

Never run `php artisan db:seed` against production: `schema.sql` starts with `DROP SCHEMA … CASCADE`. To add the demo auctions to an existing database, load `database/demo.sql` alone.
