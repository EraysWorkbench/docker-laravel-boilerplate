# Laravel 12 Docker Boilerplate  
PHP 8.2 • MariaDB • Redis • Mailpit • Optional Horizon

This repository is a **Docker-based development stack** for Laravel 12 projects.

- PHP-FPM 8.2 (with GD, EXIF, Redis, pcntl, posix)
- Nginx (serving `/app/public`)
- MariaDB (database: `homestead_db`)
- Redis (for cache/queue)
- Mailpit (SMTP sink + web UI)
- Optional: Laravel Horizon (Redis queue dashboard) – wiring is present but commented out in `docker-compose.yml`

Use it as a **template/boilerplate**: clone/copy it for new projects and bootstrap a fresh Laravel 12 app quickly.

---

## 1. Requirements

Make sure you have:

- **Git**
- **Docker** (Desktop or engine)
- **Docker Compose** (v2+, usually included in Docker Desktop)
- A terminal (Linux, macOS, or WSL2 on Windows)

No PHP or Composer is required on the host; everything runs inside Docker.

---

## 2. Stack Overview

**Containers (services):**

- `nginx`  
  - Serves the Laravel app from `/var/www/html/app/public`
  - Maps HTTP port `80:80`

- `php`  
  - Based on `php:8.2-fpm`
  - Installed extensions:
    - `pdo_mysql`, `mbstring`, `dom`, `xml`, `exif`, `gd`, `pcntl`, `posix`
    - `redis` via PECL
  - Runs Artisan, Composer, etc. via `docker compose run`

- `mysql`  
  - Image: `mariadb:11`
  - Database: `homestead_db`
  - User: `homestead` / `secret`
  - Data volume: `sql-datavolume`

- `redis`  
  - Image: `redis:alpine`
  - Used for queues and optional Horizon dashboard

- `mailpit`  
  - Image: `axllent/mailpit`
  - SMTP sink for dev emails (host: `mailpit`, port: `1025`)
  - Web UI: `http://localhost:8025`

- `horizon` (optional)  
  - **Commented out** in `docker-compose.yml` by default
  - Runs `php artisan horizon` when enabled

---

## 3. Folder Layout

At the root of the project:

- `docker/`
  - `Dockerfile` (PHP 8.2 + extensions + Composer)
  - `nginx/default.conf` (Nginx vhost pointing to `/app/public`)
  - `mysql/init/01-databases.sql` (creates `homestead_db` and grants privileges)
  - `redis/redis.conf` (optional Redis config)
- `docker-compose.yml`
- `app/`  
  - Will contain the Laravel 12 application code (created via Composer)

When you first clone the template, `app/` will likely not exist. It will be created by Composer inside the PHP container.

---

## 4. Bootstrapping a New Project (from this template)

These steps assume you are starting from **this repository** as a template.

### 4.1. Clone the repository

```bash
git clone <your-github-url> my-new-app
cd my-new-app
```

(Replace `<your-github-url>` with the actual repository URL.)

### 4.2. Check database configuration

By default, the stack uses:

- Database name: `homestead_db`
- Database user: `homestead`
- Password: `secret`

They are defined in:

**`docker-compose.yml` (mysql service):**

```yaml
environment:
  MYSQL_DATABASE: homestead_db
  MYSQL_USER: homestead
  MYSQL_PASSWORD: secret
  MYSQL_ROOT_PASSWORD: secret
```

**`docker/mysql/init/01-databases.sql`:**

```sql
CREATE DATABASE IF NOT EXISTS `homestead_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON `homestead_db`.* TO 'homestead'@'%';

FLUSH PRIVILEGES;
```

If you want a different DB name, update it **in both places** and also later in `.env` (`DB_DATABASE`).

For now, we keep `homestead_db`.

### 4.3. Build the PHP image

```bash
docker compose build php
```

This step:

- Installs system packages (curl, git, unzip, image libs)
- Compiles PHP extensions (pdo_mysql, mbstring, dom, xml, exif, gd, pcntl, posix)
- Installs the `redis` extension via PECL
- Installs Composer globally

### 4.4. Create a fresh Laravel 12 project in `/app`

Run Composer inside the PHP container:

```bash
docker compose run --rm -w /var/www/html php composer create-project laravel/laravel app "12.*"
```

This will:

- Create a new Laravel 12 app inside `./app`
- Set up `composer.json` and all Laravel core files

After this, the directory structure will look like:

- `app/`
  - `artisan`
  - `config/`
  - `routes/`
  - `public/`
  - etc.

### 4.5. Create `.env` file

Inside the `app` folder:

```bash
cd app
cp .env.example .env
```

Now open `app/.env` and set the following values to match the Docker stack:

#### Application

```env
APP_NAME="My Dockerized Laravel App"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost
```

#### Database

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=homestead_db
DB_USERNAME=homestead
DB_PASSWORD=secret
```

#### Redis

```env
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379
```

#### Queue (Redis)

```env
QUEUE_CONNECTION=redis
```

#### Cache

For Laravel 12, the default cache key is `CACHE_STORE` (not `CACHE_DRIVER`):

```env
CACHE_STORE=database
CACHE_PREFIX=
```

You can also use `redis` or `file` later:

```env
# Example alternatives:
# CACHE_STORE=redis
# CACHE_STORE=file
```

#### Mail (Mailpit)

```env
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="no-reply@example.test"
MAIL_FROM_NAME="${APP_NAME}"
```

---

## 5. Start Core Services (MySQL, Redis, Mailpit)

From the **project root** (where `docker-compose.yml` lives):

```bash
cd ..
docker compose up -d mysql redis mailpit
```

Check the status:

```bash
docker compose ps
```

You should see `mysql`, `redis`, and `mailpit` in `Up` state.

---

## 6. Generate App Key and Run Migrations

### 6.1. Generate `APP_KEY`

```bash
docker compose run --rm -w /var/www/html/app php php artisan key:generate
```

Expected output:

```text
Application key set successfully.
```

### 6.2. Run database migrations

```bash
docker compose run --rm -w /var/www/html/app php php artisan migrate
```

This will create the default Laravel tables in `homestead_db`.

You can confirm with:

```bash
docker compose run --rm -w /var/www/html/app php php artisan migrate:status
```

---

## 7. Create Storage Symlink

To serve files stored in `storage/app/public` via `/storage` URLs:

```bash
docker compose run --rm -w /var/www/html/app php php artisan storage:link
```

You should see:

```text
The [public/storage] directory has been linked.
```

On the host, inside `app/public` you will now have:

```bash
ls -l app/public
# ...
# storage -> ../storage/app/public
```

---

## 8. Start the Full Stack and Access the App

Start all key services (nginx, php, mysql, redis, mailpit):

```bash
docker compose up -d
```

Check:

```bash
docker compose ps
```

You should see:

- `nginx` (Up)
- `php` (Up)
- `mysql` (Up)
- `redis` (Up)
- `mailpit` (Up)

### Access the application

Open:

- App: `http://localhost`  
  → Laravel welcome page should appear.

- Mailpit UI: `http://localhost:8025`  
  → Here you can inspect emails sent from the app.

---

## 9. Running Artisan and Composer Commands

You typically run Artisan/Composer from the host via `docker compose run`.

Examples:

### 9.1. Artisan commands

```bash
# From project root
docker compose run --rm -w /var/www/html/app php php artisan route:list
docker compose run --rm -w /var/www/html/app php php artisan tinker
docker compose run --rm -w /var/www/html/app php php artisan migrate
```

### 9.2. Composer

```bash
docker compose run --rm -w /var/www/html/app php composer require some/package
docker compose run --rm -w /var/www/html/app php composer update
```

---

## 10. Optional: Enable Laravel Horizon

> The Docker wiring for Horizon exists in `docker-compose.yml` but is **commented out by default**.  
> Use the steps below to enable it in a specific project.

### 10.1. Install the Horizon package

From project root:

```bash
docker compose run --rm -w /var/www/html/app php composer require laravel/horizon
```

This will add `laravel/horizon` to `composer.json` and install it.

### 10.2. Install Horizon resources

```bash
docker compose run --rm -w /var/www/html/app php php artisan horizon:install
```

This will:

- Publish `config/horizon.php`
- Register `App\Providers\HorizonServiceProvider`

If needed, re-run migrations (usually already up-to-date):

```bash
docker compose run --rm -w /var/www/html/app php php artisan migrate
```

### 10.3. Configure Horizon access gate (optional but recommended)

Open `app/Providers/HorizonServiceProvider.php` and adjust the `gate()` method as desired.  
For local development, you can allow all access when `APP_ENV=local`:

```php
protected function gate()
{
    Gate::define('viewHorizon', function ($user = null) {
        return app()->environment('local');
    });
}
```

### 10.4. Enable the Horizon service in `docker-compose.yml`

In `docker-compose.yml`, locate the **commented** `horizon` service block and uncomment it:

```yaml
  horizon:
    build:
      context: .
      dockerfile: ./docker/Dockerfile
    container_name: horizon
    depends_on:
      - mysql
      - redis
    volumes:
      - ./:/var/www/html
    working_dir: /var/www/html/app
    command: php artisan horizon
    restart: unless-stopped
    networks:
      - laravel
```

### 10.5. Start the Horizon service

```bash
docker compose up -d horizon
docker compose ps
```

You should see `horizon` in `Up` state.

### 10.6. Access the Horizon dashboard

Open:

> `http://localhost/horizon`

You should see the Horizon dashboard, with:

- Current supervisors and workers
- Recent jobs
- Failed jobs
- Metrics

---

## 11. Customizing the Database Name (Optional)

If you do **not** want to use `homestead_db`, change it in three places:

1. `docker-compose.yml` (mysql environment):

   ```yaml
   MYSQL_DATABASE: your_db_name
   ```

2. `docker/mysql/init/01-databases.sql`:

   ```sql
   CREATE DATABASE IF NOT EXISTS `your_db_name` ...
   GRANT ALL PRIVILEGES ON `your_db_name`.* TO 'homestead'@'%';
   ```

3. `app/.env`:

   ```env
   DB_DATABASE=your_db_name
   ```

After changing the DB name, you will likely want to reset the database volume:

```bash
docker compose down -v
docker compose up -d mysql
docker compose run --rm -w /var/www/html/app php php artisan migrate
```

---

## 12. Cleaning Up / Resetting the Environment

To stop all containers:

```bash
docker compose down
```

To stop containers and remove volumes (including the database):

```bash
docker compose down -v
```

To rebuild everything after changing Dockerfile or nginx config:

```bash
docker compose build
docker compose up -d
```

---

## 13. Summary

With this boilerplate you get:

- A ready-to-use Docker stack for Laravel 12 (PHP 8.2)
- MariaDB with a pre-created `homestead_db` schema
- Redis integration for queues and caching
- Mailpit for local mail testing
- Optional Horizon with minimal extra steps

For a new project you just:

1. Clone this repo  
2. Build PHP image  
3. Create Laravel 12 app in `app/`  
4. Configure `.env`  
5. Run `key:generate`, `migrate`, `storage:link`  
6. `docker compose up -d` and start coding

Happy hacking 🚀
