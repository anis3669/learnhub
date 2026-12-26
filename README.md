# LearnHub

LearnHub is a Laravel 12 e-learning platform with role-based dashboards, courses, lessons, quizzes, discussions, badges, and a leaderboard.

## Requirements

- PHP 8.2+
- Composer
- Node.js 20+
- A database configured in `.env`

## Setup

# 1. Copy environment file
cp .env.example .env

# 2. Install dependencies
composer install
npm install

# 3. Generate app key
php artisan key:generate

# 4. Run migrations
php artisan migrate

# 5. (Optional) Seed roles
php artisan db:seed:RoleSeeder

# 6. Start development
composer run dev  # Starts server + queue + vite
```

## Run

Use the built-in project scripts:

```bash
composer run dev
```

Or start the pieces manually:

```bash
php artisan serve
npm run dev
```

# LearnHub

LearnHub is a Laravel 12 e-learning platform with role-based dashboards, courses, lessons, quizzes, discussions, badges, and a leaderboard.

## Requirements

- PHP 8.3+ with PDO MySQL and SQLite extensions
- Composer
- Node.js 20+
- MySQL or another database supported by Laravel

## Local setup

```bash
cp .env.example .env
composer install
npm ci
php artisan key:generate
php artisan migrate
php artisan db:seed --class=RoleSeeder
npm run build
```

Configure the database and any required third-party credentials in `.env`. Never commit `.env` or production credentials.

Run the test suite and build assets with:

```bash
composer test
npm run build
```

Start the local development services with:

```bash
composer run dev
```

## Production deployment

1. Provision PHP 8.3+ with the required PHP extensions, Composer, Node.js 20+, and the production database.
2. Configure production environment variables securely outside the repository. Set `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, the production `APP_URL`, database credentials, and required payment/mail credentials. Use `KHALTI_SANDBOX=false` for live payments, set `SESSION_SECURE_COOKIE=true` when serving over HTTPS, and restrict `TRUSTED_PROXIES` to the actual reverse proxy addresses.
3. Install locked dependencies and build frontend assets:

   ```bash
   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   npm ci
   npm run build
   ```

4. Run database migrations and prepare Laravel's production caches:

   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

5. Configure the web server document root to `public/`, enable HTTPS, and run a supervised queue worker if queued jobs are used.
6. Back up the database and application storage before upgrades. After deployment, verify the health endpoint at `/up` and review application logs.

login credential:student@learnhub.com / password

Do not rewrite Git history or rotate a production `APP_KEY` without coordinating with maintainers; key rotation can invalidate sessions and previously encrypted data.
