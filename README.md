<p align="center">
  <img src="public/images/logo.png" alt="Belleza Rosa Salon logo" width="180">
</p>

<h1 align="center">Belleza Rosa Salon</h1>

<p align="center">
  A Laravel 12 salon management system for bookings, staff, payments, inventory, and reports.
  <br>
  <strong>Live URL:</strong> &nbsp;
</p>

<p align="center">
  <a href="https://github.com/Mirposhka/BellezaRosa-Salon"><img src="https://img.shields.io/badge/status-local%20development-yellow" alt="Status: local development"></a>
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 3">
  <img src="https://img.shields.io/badge/SQLite-default-003B57?logo=sqlite&logoColor=white" alt="SQLite">
</p>

## Contents

- [Purpose](#purpose)
- [Goal](#goal)
- [What's in the app](#whats-in-the-app)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Run the project](#run-the-project)
- [Database and Auth](#database-and-auth)
- [Contributing and Deploy](#contributing-and-deploy)
- [Scripts and Pipeline](#scripts-and-pipeline)
- [Repository layout](#repository-layout)
- [Brand](#brand)

## Purpose

Running a salon means coordinating bookings, staff schedules, payments, commissions, inventory, and reporting. This repository implements that workflow as one Laravel application: a public-facing site for Belleza Rosa Salon in Davao City, plus role-specific dashboards for customers, staff, and admins.

**Who it's for**

- **Salon clients** — browse the live service menu, book regular or premium services with add-ons, cancel appointments, message staff, and receive notifications.
- **Salon staff** — view and update assigned appointments, manage weekly availability, and track commission reports.
- **Salon admins/owners** — manage bookings, services, staff accounts, payments, commission payouts, inventory, reports, and salon hours.

**What makes it different**

1. The public salon site and the internal back office live in one Laravel codebase, not separate products.
2. Customer, staff, and admin routes share the same data but are separated by role middleware (`app/Http/Middleware/CheckRole.php`, registered in `bootstrap/app.php`).
3. The workflow covers salon-specific operations beyond booking: service levels and add-ons, payment tracking, commissions, inventory logs, and downloadable reports.

## Goal

**Stage:** local development — `.env.example` uses `APP_ENV=local`; the repository has no release tags, CI workflow, deployment configuration, or deployed platform.

**Product goal:** To give people quality services.

| Functional objective (inferred) | Success signal |
| --- | --- |
| Give clients a self-service booking flow | Not defined |
| Give staff one place to manage appointments, schedules, and commissions | Not defined |
| Give admins control of services, staff, payments, commissions, inventory, and reports | Not defined |

> No strategy, roadmap, or analytics documents were found. The functional objectives above are inferred from the implemented workflows; success metrics are not defined.

## What's in the app

- **Public landing page** — live service menu with prices and durations, hours, location, contact details, and a Facebook link (`resources/views/landing.blade.php`).
- **Username/password auth** — customer self-registration, active-account checks, and role-based redirects after login (`app/Http/Controllers/AuthController.php`).
- **Customer portal** — dashboard, staff directory, appointment booking and cancellation, profile management, messages, and notifications.
- **Staff portal** — assigned appointments, status updates, weekly schedule management, statistics, and commission reports.
- **Admin dashboard** — date-range statistics, appointment lists and status updates, service management, and user/staff-account management.
- **Payments** — cash, GCash, and bank transfer; pending, paid, failed, and refunded statuses; reference numbers and cash-change fields.
- **Commissions** — rate settings, report generation, and single or bulk payouts.
- **Inventory** — items, stock updates, daily update logs, and low-stock reporting.
- **Reports** — appointment, revenue, and inventory views; report history; `.txt` downloads for each report type.
- **Admin tools** — user role/activation management and salon settings (hours, slot interval, booking window, and cancellation cutoff).

## How it works

Belleza Rosa is a server-rendered Laravel monolith. Blade templates render the public site and the role-specific dashboards; Alpine.js handles small client-side interactions, and Vite bundles Tailwind CSS and JavaScript. SQLite stores application data and, by default, also backs sessions, cache, and queued jobs; mail is written to the log unless a transport is configured.

```mermaid
flowchart LR
    C[Browser / mobile client] -->|HTTP| L[Laravel 12 app]
    L -->|Blade + Alpine| C
    L --> D[(SQLite)]
    L --> Q[(Database queue)]
    L --> M[Log mail driver]
    L -. SMTP when configured .-> P[Email provider]
    V[Vite + Tailwind build] -->|CSS + JS| C
```

## Requirements

### Local runtime

| Requirement | Verified version | Notes |
| --- | --- | --- |
| PHP | 8.2+ (tested 8.5.12) | `composer.json` requires `^8.2` |
| Composer | 2.x (tested 2.10.2) | Installs PHP dependencies |
| Node.js | tested 24.19.0 | No `engines` constraint in `package.json` |
| npm | tested 12.2.3 | Installs frontend dependencies |
| SQLite | default | `database/database.sqlite`; `pdo_sqlite` |
| Git | — | To clone the repository |

### Full-feature / deploy

| Requirement | Why |
| --- | --- |
| Writable `storage/` and `bootstrap/cache/` | Laravel runtime |
| Queue worker | Required for queued jobs (`QUEUE_CONNECTION=database`); `composer run dev` starts `queue:listen` |
| Mail transport | Default is `log`; configure SMTP or a provider for real email |
| Web server + HTTPS | No deploy config found; deployed platform: none |
| MySQL/MariaDB/PostgreSQL | Optional; connection blocks exist in `config/database.php` |

### Main packages

| Package | Declared version | Role |
| --- | --- | --- |
| `laravel/framework` | `^12.0` | Application framework |
| `tailwindcss` | `^3.1.0` | Styling |
| `alpinejs` | `^3.15.2` | Frontend interactions |
| `vite` | `^7.0.7` | Asset bundling |
| `concurrently` | `^9.0.1` | Runs server, queue, and Vite together |
| `phpunit/phpunit` | `^11.5.3` | Test suite |
| `laravel/pint` | `^1.24` | PHP formatting |

## Run the project

```bash
composer install
npm install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
composer run dev
```

Open the URL printed by `artisan serve` (default `http://127.0.0.1:8000`). `composer run dev` starts the PHP server, the database queue listener, and Vite together.

| Command | Purpose |
| --- | --- |
| `composer run dev` | Server + queue listener + Vite |
| `php artisan serve` | PHP server only |
| `npm run dev` | Vite only |
| `npm run build` | Production asset build |
| `php artisan migrate --seed` | Run migrations and seed demo data |

### Environment variables

| Variable | Purpose | Where to get it |
| --- | --- | --- |
| `APP_NAME` | Application name | Local value |
| `APP_ENV` | `local` / `production` | Local value |
| `APP_KEY` | Encryption key | `php artisan key:generate` |
| `APP_DEBUG` | Detailed error output | Local value |
| `APP_URL` | Base URL | Local server URL |
| `APP_TIMEZONE` | Application timezone | `Asia/Manila` in `.env.example` |
| `DB_CONNECTION` | Database driver | `sqlite` by default |
| `DB_DATABASE` | Database path or name | Defaults to `database/database.sqlite` |
| `SESSION_DRIVER` | Session store | `database` in `.env.example` |
| `CACHE_STORE` | Cache store | `database` in `.env.example` |
| `QUEUE_CONNECTION` | Queue driver | `database` in `.env.example` |
| `MAIL_MAILER` | Mail transport | `log` locally; SMTP/provider for real mail |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` | SMTP credentials | Mail provider |
| `MAIL_FROM_ADDRESS` | Sender address | Your domain or provider |
| `VITE_APP_NAME` | Frontend app name | Mirror `APP_NAME` |
| `AWS_*` | Optional S3/SES credentials | AWS console |

**Seeded accounts** (development only; all passwords are `password`):

| Role | Username |
| --- | --- |
| Admin | `nina` |
| Staff | `annacruz`, `mariasantos`, `lizareyes` |
| Customer | `johnsmith`, `maryjohnson`, `davidwilliams` |

## Database and Auth

1. **Use SQLite locally (default).** Ensure `database/database.sqlite` exists; `DB_CONNECTION=sqlite` and the default `DB_DATABASE` point at it.
2. **Create the schema and demo data.** Run `php artisan migrate --seed`. This creates the tables and seeds the admin, staff, customer, service, and inventory records.
3. **Optional MySQL/MariaDB/PostgreSQL.** Set `DB_CONNECTION` plus `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`, create the database, then rerun `php artisan migrate --seed`. Connection blocks exist in `config/database.php`.
4. **Authenticate.** Login is username/password. Users have one of three roles — `admin`, `staff`, or `customer` — and inactive accounts are rejected. Registration creates a `customer`.
5. **Run queued work.** Keep `php artisan queue:listen` running, or use `composer run dev`. Mail uses the `log` driver until `MAIL_*` is configured.
6. **No external auth or payment gateway is configured.** Payments are recorded in the app; there are no OAuth, Stripe, or PayPal integrations in the codebase.

## Contributing and Deploy

```mermaid
flowchart LR
    F[Fork] --> B[Feature branch]
    B --> P[Pull request to main]
    P --> T[Run focused tests + npm run build]
    T --> M[Merge to main]
    M --> D[Deploy target: none]
    D --> G[php artisan migrate --force]
```

1. Fork the repository and branch from `main`.
2. Install dependencies with `composer install` and `npm install`.
3. Make the change; update or add tests where behavior changes.
4. Run `php artisan test --filter=CoreWorkflowsTest` and `npm run build`. The full `composer test` suite still contains inherited Breeze tests that are not green.
5. Open a pull request against `main`.

**Deploy:** no CI/CD workflow, Dockerfile, or deployment configuration exists in the repository, and there is no deployed platform. A production deploy needs a configured `.env`, `composer install --no-dev`, `npm run build`, `php artisan migrate --force`, writable `storage/` and `bootstrap/cache/`, and a queue worker. Add the real target and link to deploy or architecture docs here when available.

## Scripts and Pipeline

No CI pipeline is configured; these are the project's local automation commands.

| Command | What it does |
| --- | --- |
| `composer run setup` | Installs PHP deps, creates `.env` if missing, generates a key, migrates, installs npm deps, and builds assets. Does not seed. |
| `composer run dev` | Runs `php artisan serve`, `php artisan queue:listen`, and `npm run dev` concurrently. |
| `composer test` | Clears config cache and runs `php artisan test`. |
| `php artisan test --filter=CoreWorkflowsTest` | Runs the focused RBAC, payment, commission, messaging, and schedule tests. |
| `npm run dev` | Starts the Vite dev server. |
| `npm run build` | Builds production CSS/JS into `public/build`. |
| `php artisan migrate --seed` | Runs migrations and the `DatabaseSeeder`. |
| `./vendor/bin/pint` | Formats PHP with Laravel Pint. |

> Known gap: the full `composer test` suite is not green — inherited Breeze auth tests still assume email login (the app uses username login), and the example feature test expects a migrated test database. The focused `CoreWorkflowsTest` suite passes (with PHP 8.5 deprecation warnings).

## Repository layout

```text
BellezaRosa-Salon/
├─ app/
│  ├─ Helpers/
│  ├─ Http/
│  │  ├─ Controllers/        # Admin, auth, booking, payments, reports, staff
│  │  ├─ Middleware/         # CheckRole
│  │  └─ Requests/
│  ├─ Models/
│  ├─ Notifications/
│  ├─ Observers/
│  └─ Providers/
├─ bootstrap/                # App bootstrap, middleware aliases, cache
├─ config/                   # Laravel configuration
├─ database/
│  ├─ migrations/
│  ├─ seeders/
│  └─ database.sqlite        # Created locally
├─ public/
│  ├─ build/                 # Generated by Vite
│  ├─ images/                # logo.png, logo.jpg, aa.png
│  └─ index.php
├─ resources/
│  ├─ css/app.css
│  ├─ js/
│  └─ views/                 # Landing, auth, dashboards, reports
├─ routes/
│  ├─ auth.php
│  ├─ console.php
│  └─ web.php
├─ storage/                  # Logs, framework cache, compiled views
├─ tests/
│  ├─ Feature/
│  └─ Unit/
├─ artisan
├─ composer.json
├─ package.json
├─ vite.config.js
└─ tailwind.config.js
```

## Brand

| Asset | Path |
| --- | --- |
| Primary logo | `public/images/logo.png` |
| JPG logo variant | `public/images/logo.jpg` |
| Landing hero photo | `public/images/aa.png` |
| Favicon | `public/favicon.ico` |

| Token | Hex | Use |
| --- | --- | --- |
| `--primary` | `#18181B` | Primary ink |
| `--primary-dark` | `#09090B` | Dark text |
| `--accent` | `#9F1239` | Rose accent |
| `--accent-soft` | `#FFF1F2` | Soft accent surface |
| `--surface` / `--light` | `#F7F7F5` | Page background |
| `--border-subtle` | `#E4E4E7` | Borders |

**Typography:** Playfair Display for display headings; Plus Jakarta Sans for body copy (`resources/css/app.css`, landing `<head>`).

<p align="center">
  <sub>Belleza Rosa Salon · Davao City, Philippines · Built with Laravel 12, Tailwind CSS, and Alpine.js</sub>
</p>
