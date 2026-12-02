# Sala — private gym tracker (Laravel + Filament + Claude AI)

A small, private workout journal for **two people** (Stefan & Nicoleta), with an
AI coach powered by Claude. The entire UI is a single [Filament](https://filamentphp.com)
panel mounted at `/`, mobile-first (built to be used on a phone in the gym),
dark mode, Romanian throughout. It installs as a PWA on the home screen.

- **Stack:** Laravel 13 (PHP 8.3+), Filament 5, Livewire, MySQL, Pest.
- **Locale:** `ro` (fallback `en`), timezone `Europe/Chisinau`, units kg, dates `d.m.Y`.
- **AI:** Anthropic Messages API called directly via Laravel's HTTP client (no SDK).
  Runs fine **without** a key — the AI sections show a friendly Romanian message.

---

## 1. Requirements

- PHP **8.3+** with extensions: `pdo_mysql`, `mbstring`, `bcmath`, `intl`, `gd`, `zip`, `curl`, `openssl`, `dom`.
- **MySQL 8** (database name `gym` by default).
- Composer 2 and **Node 20+** (the app uses a custom Filament theme built with Vite).

## 2. Install

```bash
# 1. Dependencies
composer install
npm install && npm run build      # builds the custom Filament theme (required)

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Point .env at your MySQL database (see keys below), then:
php artisan migrate --seed      # creates muscle groups, exercises, and the 2 users
php artisan storage:link
```

> Filament's compiled CSS/JS are published automatically by `composer install`
> (a `post-autoload-dump` hook runs `php artisan filament:assets`). If the UI
> ever looks unstyled, run `php artisan filament:assets` manually.

`migrate --seed` runs:
- `MuscleGroupSeeder` — 10 muscle groups (Romanian).
- `ExerciseSeeder` — ~50 exercises (~5 per group).
- `UserSeeder` — the two users, from the `.env` credentials below.

Open the app at `http://localhost:8000` (`php artisan serve`) and log in.

### Optional demo history

To fill charts / PRs / AI context with ~6 weeks of gradually progressing
sessions for both users (do **not** run this in production):

```bash
php artisan db:seed --class=DemoWorkoutSeeder
```

## 3. `.env` keys

| Key | Purpose | Default |
| --- | --- | --- |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | MySQL connection | `gym` / `root` / — |
| `STEFAN_EMAIL`, `STEFAN_PASSWORD` | Stefan's login (seeded) | — |
| `NICOLETA_EMAIL`, `NICOLETA_PASSWORD` | Nicoleta's login (seeded) | — |
| `ANTHROPIC_API_KEY` | Claude API key — **leave empty to disable AI** | empty |
| `ANTHROPIC_MODEL` | Model id | `claude-sonnet-5-5` |
| `ANTHROPIC_MAX_TOKENS` | Max output tokens per call | `2000` |
| `ANTHROPIC_TIMEOUT` | HTTP timeout (seconds) | `60` |

There is **no public registration** — users exist only via the seeder. Re-run
`php artisan db:seed --class=UserSeeder` after changing the credentials (it
updates the existing rows by email).

## 4. Background work

AI calls run in **queued jobs** (`database` driver). Run a worker:

```bash
php artisan queue:work
```

The **weekly AI report** (Sunday 19:00, Europe/Chisinau) and any other
scheduled work need the Laravel scheduler. Add this cron entry:

```cron
* * * * * cd /path/to/sala && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Changing the Claude model

Set `ANTHROPIC_MODEL` in `.env` (e.g. `claude-opus-4-8`) and run
`php artisan config:clear`. The model, token usage and an estimated cost are
recorded per call and shown in **Antrenor AI → Istoric AI**. Adjust the price
estimate under `config/anthropic.php` (`pricing`) to match your plan.

The coach's persona lives in `resources/views/ai/system-prompt.blade.php`.

## 6. Tests & code style

```bash
./vendor/bin/pest     # Pest test suite (runs against a MySQL "gym_test" DB)
./vendor/bin/pint     # Laravel Pint code style
```

The test suite uses a separate database. Create it once and set the credentials
in `phpunit.xml` (defaults to `gym_test` on `127.0.0.1`):

```sql
CREATE DATABASE gym_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 7. Deployment (nginx + PHP-FPM)

```nginx
server {
    listen 80;
    server_name sala.example.com;
    root /var/www/sala/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Production checklist:

```bash
composer install --no-dev --optimize-autoloader   # also publishes Filament assets
npm ci && npm run build                            # build the custom Filament theme
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan filament:optimize
# Run `php artisan queue:work` under a supervisor (systemd / supervisord),
# and add the scheduler cron from section 4.
```

Serve over **HTTPS** so the PWA / service worker and `navigator.vibrate` work on
phones.

## 8. What's inside

- **Antrenament** — the live *Antrenament activ* logging screen (supersets,
  per-round reps/kg with numeric keyboards, autosave, rest timer with vibration
  + beep, PR confetti), the *Antrenamente* history, and *Șabloane* (templates).
- **Progres** — per-exercise progress chart, body-weight chart, PR table.
- **Antrenor AI** — next-workout plan (structured tool call, validated against
  the catalog), progression suggestions, free chat, and the recommendation
  history with token/cost. Post-workout reviews and the weekly report arrive as
  database notifications.
- **Catalog** — muscle groups and exercises (CRUD, filters, soft-deletes).
- **Setări** — *Profilul meu* (profile + password).

> All code, DB columns and comments are in English; every user-facing string is
> in Romanian.
