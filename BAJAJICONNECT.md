# BajajiConnect (Dodoma)

BajajiConnect is a ride-request and route-matching platform concept connecting bajaji drivers and passengers in Dodoma, Tanzania.

## Current stage

The root index.php is the first responsive interface prototype. It includes:
- Driver and passenger dashboard previews
- Dodoma map powered by Leaflet and OpenStreetMap
- Browser geolocation permission flow
- Sample driver and passenger markers
- Sample route requests and booking interactions

IMPORTANT: The visible map markers and ride requests are demo data. The current homepage does not yet create real accounts, save bookings, or send live requests to drivers. Those require backend and database integration.

## Hosting target

The existing GitHub Actions deployment workflow targets the InfinityFree directory:
 /aicah.kesug.com/htdocs/

It expects these GitHub Actions repository secrets:
- INFINITYFREE_FTP_USERNAME
- INFINITYFREE_FTP_PASSWORD
- OPENAI_API_KEY (used by the existing Ramani Majengo API workflow; BajajiConnect itself does not need this key)

Never commit .env, database passwords, FTP credentials, or API keys.

## Database foundation

database/bajajiconnect.sql contains the initial MySQL schema for users, driver profiles, ride requests, driver location history, bookings, and notifications. Import it into the InfinityFree database through phpMyAdmin when backend integration is ready.

## Laravel and InfinityFree note

The selected long-term backend is Laravel. InfinityFree does not provide SSH, Composer, or Artisan on its free shared hosting. A Laravel deployment therefore needs dependencies built in GitHub Actions and a carefully prepared shared-hosting layout. This repository currently contains the UI prototype and SQL foundation; it is not yet a complete Laravel application.

## Privacy and safety

- Ask users for browser location permission.
- Do not expose a passenger's exact pickup location publicly.
- Share precise pickup details only with the driver after an appropriate booking step.
- Expire old requests and stale driver locations.
- Verify driver identity and bajaji details before enabling public driver accounts.
