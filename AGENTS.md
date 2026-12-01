# AGENTS.md

Guidelines for AI coding agents working on **Weekly Top 20** (`weeklytop20`).

## Project Overview

Weekly Top 20 is a Laravel web application that authenticates users with Spotify (OAuth 2.0 with PKCE), tracks each user's weekly top 20 Spotify tracks (`short_term` time range), renders historical chart runs and yearly Rewind charts, and creates Spotify playlists from Rewind results.

## Tech Stack & Versions

- **PHP**: `^8.3` (installed dependencies require PHP `>= 8.4.1`)
- **Laravel**: `v13` (`laravel/framework: ^13.0`)
- **Spotify Integration**: `laravel/socialite` (`^5.9`), `socialiteproviders/spotify` (`^4.1`), `jwilsson/spotify-web-api-php` (`^6.0`)
- **API / Auth**: `laravel/sanctum` (`^4.0`)
- **Testing**: `pestphp/pest` (`^4.0`), `pestphp/pest-plugin-laravel` (`^4.0`)
- **Code Formatting**: `laravel/pint` (`^1.0`)
- **AI Tooling**: `laravel/boost` (`^2.0`)
- **Frontend**: Blade templates, Tailwind CSS `v3` (`^3.3.3`), Vite `v4` (`^4.0.0`), PostCSS
  - *Note:* `resources/views/layout.blade.php` still loads legacy Bulma 0.7, FontAwesome 5, jQuery 3.3, `public/css/old.app.css`, and `public/js/site.js` alongside `@vite('resources/css/app.css')`.
- **Local Serving**: Laravel Herd (`weeklytop20.test`). Do not start manual PHP/HTTP servers when Herd is serving the site.

## Architecture & Key Files

### Classic Laravel Directory Structure
Although upgraded to Laravel 13, this application intentionally retains the classic Laravel 10 bootstrap structure (`bootstrap/app.php` binds the kernels directly):
- HTTP middleware & groups: `app/Http/Kernel.php` and `app/Http/Middleware/`
- Console commands & schedule: `app/Console/Kernel.php`
- Exception handling: `app/Exceptions/Handler.php`
- Service providers & route binding: `app/Providers/` (including `RouteServiceProvider` and `SpotifyServiceProvider`)

Do not assume the Laravel 11+ `Application::configure()` style in `bootstrap/app.php` unless explicitly migrating the skeleton.

### Core Domain Structure
- **Models (`app/Models/`)**:
  - `User`: Stores Spotify credentials (`spotify_id`, `spotify_access_token`, `spotify_refresh_token`) and defines `charts()`, `latest_chart()`, and `latest_chart_top_tracks()` relationships.
  - `Chart`: Stores weekly chart rows (`period`, `position`, `last_position`, `peak_position`, `periods_on_chart`, `is_reentry`, `track_spotify_id`, `track_name`, `track_artist`, `track_data`). Includes `scopeWithChartRuns()` using MySQL `JSON_ARRAYAGG`/`JSON_OBJECT`.
- **Services (`app/Services/`)**:
  - `Spotify`: Wraps `SpotifyWebAPI\SpotifyWebAPI` (registered as a singleton in `SpotifyServiceProvider`). Handles `getChart()`, `generateChart()` (skips generation if latest chart is `< 2` days old; refreshes expired access tokens automatically), and `createPlaylist()`.
  - `ChartService`: Builds yearly Rewind aggregates (`peak`, `weeks_on_no_1`, `chart_runs`, `total_periods_on_chart`, `score = SUM(21 - position)`).
- **Console & Jobs**:
  - `app/Console/Commands/GenerateCharts.php` (`chart:generate`): Scheduled in `app/Console/Kernel.php` weekly on Mondays at 12:00 `Asia/Jakarta` (`withoutOverlapping`). Currently invokes `$this->spotify->generateChart($user)` synchronously per user (`App\Jobs\GenerateChart` exists for queued execution).
- **Helpers**:
  - `app/helpers.php` (autoloaded via `composer.json`): Contains `assets_url`, `uploads_url`, `uploads_path`, `currentRouteName`, `getArrowIcon`, and `annotateRuns`.
- **Routes (`routes/web.php`)**:
  - Public: `/` (`home`), `/login/spotify` (`login.spotify`), `/auth/spotify`, `/logout` (`logout`), `/chart/{user}/{chartId?}` (`chart`).
  - Authenticated (`auth` middleware): `/dashboard` (`dashboard`), `GET /rewind/{year}` (`rewind`), `POST /rewind/{year}` (`rewind.create-playlist`).

## Common Commands

- **Run all tests**: `php artisan test`
- **Run a specific test file**: `php artisan test tests/Feature/HomeControllerTest.php`
- **Filter tests by name**: `php artisan test --filter=testName`
- **Format modified PHP files**: `vendor/bin/pint --dirty`
- **Build frontend assets**: `npm run build` (or `npm run dev` for watch mode)
- **Generate weekly charts**: `php artisan chart:generate`
- **Scaffold Laravel files**: `php artisan make:<type> --no-interaction`

## Coding Conventions

### General
- Stick to the existing directory structure; do not add new top-level directories or change dependencies without approval.
- Check sibling files for conventions before creating or editing code.
- Only create standalone documentation files when explicitly requested.
- Be concise and focused in explanations.

### PHP
- Always use curly braces for control structures, even single-line bodies.
- Use PHP 8 constructor property promotion and avoid empty zero-parameter `__construct()` methods.
- Add explicit parameter type hints and return type declarations on new and updated methods.
- Prefer PHPDoc blocks (including array shape annotations where helpful) over inline comments.
- Use `TitleCase` for Enum keys (e.g., `ShortTerm`, `MediumTerm`).
- Run `vendor/bin/pint --dirty` before finalizing PHP changes.

### Laravel
- Use `php artisan make:` with `--no-interaction` when creating classes, models, migrations, controllers, jobs, or tests.
- Prefer Eloquent relationships and `Model::query()` over raw `DB::` queries, and eager load relationships to prevent N+1 queries.
  - *Database note:* Existing analytics queries in `Chart::scopeWithChartRuns()` and `ChartService` use MySQL-specific functions (`JSON_ARRAYAGG`, `JSON_OBJECT`, `GROUP_CONCAT`). Keep database compatibility in mind when modifying or testing them.
- Use Form Request classes for controller validation rather than inline validation.
- Use named routes with `route()` when generating URLs.
- Never call `env()` outside `config/` files; always read via `config(...)`.
- Use queued jobs (`ShouldQueue`) for slow external or batch work when appropriate.

### Frontend & Tailwind CSS v3
- Use Tailwind CSS v3 utility classes (verify utilities are supported in v3—do not use v4-only syntax).
- Use `gap-*` utilities for flex/grid list spacing rather than child margins.
- Reuse existing Blade partials (`resources/views/_partials/`) and extract repeated UI patterns where helpful.
- If frontend changes are not reflected or a `ViteException` occurs, run `npm run build` (or ask the user to run `npm run dev`).

## Testing Guidelines (Pest v4)

- Every functional change should be covered by a Pest test in `tests/Feature/` or `tests/Unit/` (`php artisan make:test --pest <name>`).
- `tests/Pest.php` binds `Tests\TestCase` and `RefreshDatabase` to both `Feature` and `Unit`.
- Use model factories (`UserFactory`, `ChartFactory`) rather than manual inserts where practical.
- Use specific HTTP response assertions (`assertSuccessful()`, `assertNotFound()`, `assertForbidden()`) over generic `assertStatus(...)`.
- Use Pest datasets for repetitive validation or edge-case matrices.
- Mock external Spotify API calls (`SpotifyWebAPI`, `Socialite`) in tests—never hit the live Spotify API.
- Do not delete existing tests without explicit approval.
- Run targeted tests (`php artisan test --filter=...` or a specific file) during iteration, and run the relevant suite before finishing.

## Laravel Boost MCP Tools

When Laravel Boost MCP tools are available in the session:
- Use `search-docs` first for version-specific Laravel, Pest, Tailwind, and ecosystem documentation (use broad topic queries without package version numbers).
- Use `list-artisan-commands` to verify Artisan command signatures and options.
- Use `tinker` or `database-query` for ad-hoc debugging/inspection rather than creating temporary scripts.
- Use `browser-logs` to inspect recent frontend errors and `get-absolute-url` when sharing local Herd URLs.
