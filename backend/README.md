# Singalong Laravel application

This directory contains the Laravel web application and REST API. The web
interface uses Blade templates and `public/css/app.css`. The Expo app in
`../mobile` uses this same API and database.

## Run locally

1. Install PHP dependencies with `composer install`.
2. Configure `.env` for PostgreSQL and create the database.
3. Run `php artisan key:generate` only if `APP_KEY` is empty.
4. Run `php artisan migrate --seed`.
5. Start Laravel with `php artisan serve`.

Open `http://127.0.0.1:8000` to use the web app. See
`../RUNNING-THIS-PROJECT.txt` for Expo setup, administrator access, and
additional development notes.
