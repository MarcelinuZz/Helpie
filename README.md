# Helpie

Helpie helps people in Indonesia find places that need supplies, arrange in-person donations, and give money through a place’s payment QR. Listing owners can register one place and manage incoming messages. Helpie admins review requests and approve listings before they appear in the directory.

## Run locally on Windows

Use PHP 8.2 or newer with PDO MySQL, Composer, Node.js 22, and a running MySQL server. XAMPP’s MySQL-compatible MariaDB server also works. For photo uploads, allow at least 4 MB per file and 25 MB per request in PHP.

1. Create a MySQL database named `helpie` in phpMyAdmin or your MySQL client.

   ```sql
   CREATE DATABASE helpie CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Install dependencies and prepare the app. On an existing installation, keep its `.env` and app key. Set `DB_HOST`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` as needed before running migrations.

   ```powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   npm.cmd ci
   npm.cmd run build
   php artisan migrate --seed
   php artisan storage:link
   ```

3. Start the app and the WebSocket server in separate terminals.

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   ```powershell
   php artisan reverb:start
   ```

Open [Helpie](http://127.0.0.1:8000). Rebuild with `npm.cmd run build` after changing CSS or JavaScript, or run `npm.cmd run dev` during development.

## Demo accounts

| Use | Email | Password |
| --- | --- | --- |
| Admin | `admin@gmail.com` | `admin` |
| Donor with friends and a sample appointment | `demo@helpie.example` | `helpie123` |
| Published place with a donor conversation | `place@helpie.example` | `helpie123` |
| Place owner waiting for approval | `applicant@helpie.example` | `helpie123` |

Use two browser profiles or a normal and private window to test messaging and calling. Open the Sunrise conversation as the donor and the Nadia conversation as its owner. For calls, both participants need to open the dedicated Chat page. A place marked **Demo** is fictional and its sample QR cannot accept payment.

## Email, maps, and calling

- For the localhost demo, keep `APP_ENV=local`, `MAIL_MAILER=log`, and `HELPIE_LOCAL_OTP_PREVIEW=true`. The verification page displays the six-digit test code in the browser that requested it. To deliver the code to an inbox, set `HELPIE_LOCAL_OTP_PREVIEW=false` and `MAIL_MAILER=smtp`, then configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and the provider's verified `MAIL_FROM_ADDRESS` in `.env`. Run `php artisan config:clear` after changing these settings.
- The map uses Leaflet with [OpenStreetMap](https://www.openstreetmap.org/copyright) tiles. Address suggestions use [Photon](https://github.com/komoot/photon). The classroom configuration falls back to locality results from [Open-Meteo](https://open-meteo.com/en/docs/geocoding-api) and [GeoNames](https://www.geonames.org/) when Photon is unavailable. The map can also accept a manual pin. The configurable settings are `HELPIE_GEOCODER`, `HELPIE_MAP_TILES`, and `HELPIE_LOCALITY_FALLBACK`.
- Voice and video calls use WebRTC with signaling through Reverb. Browsers need permission to access the microphone and camera. Use localhost for a same-computer demo. For separate devices, serve the app through HTTPS and Reverb through WSS, set the allowed origins, and configure a TURN server via `HELPIE_ICE_SERVERS` for networks that block peer-to-peer media.
- For a hosted copy, set `APP_ENV=production` and `APP_DEBUG=false`. Set a strong admin password and new Reverb credentials, disable demo seeding, and configure SMTP. In production, the seeder skips demo accounts and refuses short admin passwords.

## Connection to the course

The app follows the examples from all 13 lecture decks. `routes/web.php` uses named controller routes and route groups. Controllers hand data to views built with Blade `@extends`, `@section`, `@include`, and `@forelse`. The project uses Laravel UI for email/password login, `$request->validate()` and `@csrf` for form processing, Eloquent relationships and migrations for MySQL, and middleware to restrict role-specific routes. Laravel’s web locale is English. Bootstrap provides the responsive grid and simple layout utilities. Navigation and interface components have their own styles.

## Assets

- The original logo is in `assets/Helpie_logo.png`; the compact WebP is in `public/media/logo.webp`.
- The four photos in `public/media/` were generated with the built-in ImageGen tool for the fictional demo. The contact sheet prompt specified four borderless editorial photographs with warm natural light and a green/cream grade: Indonesian neighbors filling a grocery box, a teal Jakarta community porch, shelves and school supplies in a learning room, and pantry groceries on a table. Each image was exported as a separate WebP.
- Province and city names in `public/data/regions.json` came from [Wilayah.id](https://wilayah.id/) and [Cahya DSN’s wilayah data](https://github.com/cahyadsn/wilayah).
