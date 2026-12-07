# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.5.0] - 2026-12-07

### Removed
- **Laravel 11 support.** The `illuminate/*` constraints are now `^12.0|^13.0`
  (was `^11.0|^12.0|^13.0`). The security advisories published 2026-12-03/04
  (e.g. PKSA-7567-ypy7-f3yn, PKSA-sr9t-nhyt-2gqs, PKSA-c3qv-pyjx-rn63) cover
  every 11.x release with no 11.x fix, so Composer refuses to install it.
  Apps still on Laravel 11 should stay on 1.4.x or upgrade to 12.74+ / 13.44.1+.

### Changed
- CI now tests Laravel 12 (PHP 8.2 and 8.3) and Laravel 13 (PHP 8.3); Laravel 13
  was claimed before but never tested. The matrix no longer fails fast, so one
  broken entry no longer cancels the others.
- Dev dependencies: `orchestra/testbench` is `^10.0|^11.0`, and Pest 4
  (`pestphp/pest ^4.0`, `pestphp/pest-plugin-laravel ^4.1`) is allowed alongside
  Pest 3, since the Pest 3 Laravel plugin cannot install with Laravel 13.

## [1.4.1] - 2026-12-07

### Fixed
- Widgets no longer throw "Undefined array key" when Netatmo leaves a field out
  of `dashboard_data`. Just after local midnight the daily `min_temp` /
  `max_temp` are missing for a few minutes while the extremes reset, which
  turned the whole public station page into a 500. Every reading now falls
  back to `--` (bars to 0, status labels to blank), and the `@datetime` /
  `@time` directives print `--` / `--:--` for a missing timestamp (Carbon 2
  would otherwise read null as 1970) and catch `\Throwable`.
- The wind widget's "max wind" read `max_wind_str` without a guard; it now
  uses the already-guarded `$maxWindSpeed`.

## [1.4.0] - 2026-07-30

### Changed
- **All frontend assets are now self-hosted** so the pages work on hosts with a
  strict Content-Security-Policy (`script-src 'self'` + nonce, no
  `'unsafe-eval'`). The Tailwind Play CDN, jsDelivr (Chart.js, Alpine.js) and
  cdnjs (Font Awesome) tags are gone; Tailwind is compiled ahead of time into
  `src/assets/css/netatmo-weather.css` (rebuild with `npm run build:css`), and
  Chart.js 4.4.1 + Font Awesome 6.7.1 are vendored under `src/assets/vendor/`.
- Alpine.js removed entirely — its expression evaluator requires
  `'unsafe-eval'`. All behaviours (mini charts, sidebar, tabs, toggle switches,
  API-token flow, modals, expanders, flash dismiss) are rewritten as vanilla JS
  data-attribute hooks in `src/assets/js/netatmo-charts.js` and
  `src/assets/js/netatmo-admin.js`.
- All inline `<script>` blocks and inline event handlers (`onclick`,
  `onsubmit`) removed from the Blade views; the station uuid reaches the chart
  script via a `data-station-uuid` body attribute.
- The `public` publish tag now publishes the whole `src/assets` directory
  (css, js, vendor, images) to `public/netatmo-weather`. **Upgrading apps must
  re-run** `php artisan vendor:publish --tag=public --provider="Ekstremedia\NetatmoWeather\NetatmoWeatherServiceProvider" --force`.
- The API-token "Generate" button now uses `crypto.getRandomValues()` instead
  of `Math.random()`.

### Removed
- Dead `netatmo/partials/form.blade.php` (unreferenced legacy copy of the
  station form) and the dead `weatherCharts()` block in `show.blade.php`.

### Added
- Public sharing feature with per-station access control
- `is_public` boolean field to NetatmoStation model
- Public route `/netatmo/public/{uuid}` for unauthenticated access
- Toggle switch UI for enabling/disabling public access
- Dedicated public layout without admin controls
- Copy-to-clipboard functionality for public URLs
- Database migration for `is_public` column
- Device selection feature for accounts with multiple Netatmo weather stations (owned or shared)
- Support for Netatmo account sharing - display weather stations shared with your account
- `device_id` field to NetatmoStation model for device identification
- Device selection UI showing station name, module count, and device ID
- Routes for manual device selection and reassignment (`/netatmo/{station}/select-device`, `/netatmo/{station}/set-device`)
- `getAvailableDevices()` method in NetatmoService to fetch all devices from API
- Database migration for `device_id` column
- Documentation for two approaches: shared access vs. separate credentials
- Module lifecycle management with `is_active` status tracking
- Automatic archiving of modules no longer detected by Netatmo API
- Archived Modules section in station view showing inactive modules with full details (battery, RF status, data types, last seen)
- Delete functionality for archived/inactive modules
- **Reactivate button** for archived modules - restore them to active status
- Enhanced module display showing proper names for module types (e.g., "Outdoor Module" for NAModule1)
- Improved "No Dashboard Data" widget showing available module information even when measurements are unavailable
- Display of supported data types (Temperature, Humidity, etc.) for all modules
- "Change Device" button on station detail page
- Database migration for `is_active` column on netatmo_modules table

### Changed
- Enhanced widget spacing and sizing for better readability
- Improved background gradient to prevent stretching on long pages
- Fixed SVG icon colors by removing CSS filter classes
- Updated policy to use loose comparison for user ID checks
- All views now filter to show only active modules by default
- Module counts now reflect only active modules
- Service automatically marks modules not in API response as inactive during data sync
- Added "API Configuration" section on station detail page showing Client ID, Device ID, Token status, and Last data fetch
- Added Client ID and Device ID indicators on station index page
- Clarified documentation for two setup approaches: shared access vs. separate credentials
- Made it visually clear which Netatmo account each station is using
- **Automatic token refresh now works seamlessly across all endpoints** - users only need to authenticate once when adding a station
- Controller methods now attempt automatic token refresh before redirecting to authentication
- Public API endpoints automatically refresh tokens in the background without user intervention

### Fixed
- Fixed duplicate module constraint when adding multiple stations with shared modules
- Changed module_id unique constraint to composite (station_id + module_id) to allow same modules across different stations
- Fixed data mixing between multiple stations by implementing device_id matching
- API now correctly identifies and stores data for the correct physical device when multiple stations share the same Netatmo account
- Service now properly matches devices by device_id instead of always selecting the first device from API response
- Added automatic redirect to device selection page when device_id is not set and multiple devices exist
- Missing `use Illuminate\Http\Request;` import in NetatmoStationController

## [1.0.0] - 2025-11-07

First stable release with comprehensive security fixes, testing, and code quality improvements.

### Added
- OAuth2 authentication with Netatmo API
- Automatic token refresh mechanism via dedicated TokenRefreshService
- Weather station data fetching and storage
- Support for multiple weather stations per user
- Database models and migrations (stations, modules, tokens, module readings)
- Encrypted storage of sensitive credentials (client_id, client_secret, access_token, refresh_token)
- Configurable data caching (default 10 minutes, configurable via config)
- Full UI scaffolding with Blade templates
- Support for all Netatmo module types (NAMain, NAModule1-4)
- Comprehensive test suite (67 tests, 146 assertions)
- Custom exception classes (TokenRefreshException, InvalidApiResponseException)
- Authorization policies (NetatmoStationPolicy) for secure resource access
- Codecov integration for automated coverage tracking
- Database transactions for data integrity
- Comprehensive documentation and README

### Security
- Fixed OAuth CSRF vulnerability with proper state token validation
- Added encryption for access_token and refresh_token in database
- Fixed mass assignment vulnerability in NetatmoModule model
- Added authorization checks to all controller methods
- Added input validation to OAuth callback
- Implemented policy-based authorization for all station operations

### Changed
- Refactored business logic from models to dedicated service classes
- Eliminated 50+ lines of duplicate code in NetatmoService
- Made User model configurable via config file
- Made cache duration configurable via environment variable
- Enhanced error handling with custom exceptions
- Improved code organization following SOLID principles
- Removed all debug statements and commented code for production readiness

### Fixed
- Fixed N+1 query problems with eager loading
- Fixed inconsistent return formats in NetatmoService
- Fixed missing return type hints throughout codebase
- Fixed duplicate relationships in models
- Fixed OAuth state validation (was using csrf_token incorrectly)
- Enhanced Encryptable trait with null safety and error handling
