# BajajiConnect — project brief

BajajiConnect is a Dodoma-first platform connecting bajaji (three-wheeler taxi) drivers and passengers.

## Product decisions

- Two-way matching: drivers can discover passenger requests and passengers can discover available drivers.
- Initial service area: Dodoma, Tanzania.
- Booking flow: passenger submits a request; a driver accepts or rejects it.
- Driver sets availability (online/offline), current GPS position, intended destination and available passenger seats.
- Passenger shares pickup location and destination.
- Matching considers pickup distance, route direction/overlap and destination proximity. A destination-only match is not sufficient.
- Exact passenger location is disclosed only as needed for a confirmed/accepted booking; public views use approximate locations.
- Location sharing is opt-in and stops when the user goes offline or the location session expires.

## Technology

- Laravel (PHP) backend and Blade views
- MySQL database
- Bootstrap 5 for responsive UI
- JavaScript + AJAX polling for the first version
- Leaflet + OpenStreetMap for maps
- GitHub for source control
- GitHub Codespaces for cloud development (no local XAMPP required)
- InfinityFree for the initial free hosting experiment

## Initial modules

1. Authentication and roles: passenger, driver, administrator
2. Driver profile and vehicle details
3. Passenger ride requests
4. Driver availability and location updates
5. Route-aware matching
6. Booking acceptance/rejection and trip status
7. Admin verification and basic monitoring

## Important InfinityFree constraints

The first hosting deployment is a prototype/performance experiment, not a production guarantee. The deployment must be built in GitHub Actions because the shared host does not provide a normal SSH/Composer/Artisan workflow. Use AJAX polling rather than persistent workers or WebSockets in the first version. Keep secrets in GitHub Actions secrets and production environment configuration; never commit credentials or a real `.env` file.

## Development approach

Create and test the Laravel application in GitHub Codespaces. Commit the working application to this `bajaji-connect` branch. Build a deployment artifact in GitHub Actions and upload it to InfinityFree only after the hosting layout and PHP version are verified. Keep the existing Ramani Majengo application on the `main` branch unchanged.
