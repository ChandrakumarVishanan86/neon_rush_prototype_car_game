# NEON RUSH

Browser-based 3D futuristic street racing game. Three.js (WebGL) and Rapier.js on the front end, PHP 8 + MySQL on the back end, designed to run under WAMP at `http://localhost/neon_rush/`.

This build is a **working prototype**, not the full brief. See "What is built" and "What is not built" below before relying on it.

## What is built

| Area | Status |
|---|---|
| Registration (server-side validation, duplicate prevention, `password_hash`) | Built |
| Login (`password_verify`, remember me, show/hide password, rate limiting) | Built |
| Logout, session regeneration after login, CSRF tokens | Built |
| Animated 3D login and main-menu background (Three.js) | Built |
| Main menu with working links | Built (menu items that are not built are not shown) |
| Quick Race on Neon City (Rapier physics, 2 laps, 3 AI rivals, countdown, pause/restart, results) | Built |
| Chase camera with GSAP intro swoop | Built |
| Keyboard + touch controls | Built |
| Server-validated race results (laps, totals, distance, ownership, track lock) | Built |
| Garage: owned cars, specs, drag-to-rotate 3D preview, paint + underglow saved | Built |
| Track select (Neon City raceable; others listed as locked) | Built |
| Leaderboard (fastest lap, most wins) | Built |
| Achievements (First Victory awarded) | Built |
| Player profile and dashboard stats | Built |
| Settings (music/SFX volume, graphics quality, controls) saved to DB | Built (see limits) |
| Time Trial (no rivals, timed, saved) and Practice (no rivals, endless laps, not saved) | Built |
| Four tracks: Neon City, Mountain Drift, Desert Storm, Cyber Highway (each with its own layout and look) | Built (layouts and scenery are procedural) |
| Track unlocks with credits, Track Select and per-track leaderboards | Built |
| Background music (generated in code, original) | Built |
| Car unlocks: race results earn credits (half of XP); unlock spends them on the server with row locks | Built |
| Procedural sound effects (engine, beeps, victory) via Web Audio | Built |

## What is not built

These are in the brief but are not in this build. Nothing here is faked in the UI.

- Career mode (only Quick Race, Time Trial and Practice exist). This is the next item to build.
- Garage wheel, spoiler, body-kit and decal options are saved to the database but not drawn on the car.
- Drift scoring, drift camera, cockpit camera, nitro flames, exhaust, rain, dust, moving traffic.
- Difficulty selection in the UI (Quick Race always uses "medium" AI; the server accepts easy/medium/hard).
- Graphics quality levels affect only antialiasing and pixel ratio, not models, LOD or culling.
- Password reset by email (the Forgot password button explains this).
- Admin role.
- Online multiplayer (intentionally not faked).

## Known technical limits

- **Physics:** Rapier.js handles gravity, the ground collider and car-to-car collisions. The steering and grip model is an arcade model written in `game/core/race.js`, not a full tyre simulation.
- **Track boundaries:** a soft push-back when a car leaves the road, not walls.
- **Tracks are flat.** Mountain Drift is a mountain in name only: no elevation changes yet.
- **Lap lengths** are polyline estimates of each layout. The server's minimum-lap rule uses them with a margin.
- **Lap detection:** checkpoints are placed on the centreline at fixed positions. Lap counting depends on passing them in order.
- **Server trust:** the server checks lap count, minimum lap time, total time vs. lap sum, distance vs. top speed and ownership. It does not replay the race, so a determined cheater can still submit a plausible fake time.
- **Assets:** all 3D models are procedural (built in code). No external model, texture or audio files are included.
- **CDN dependency:** Three.js, Rapier, GSAP and the Orbitron/Rajdhani fonts load from public CDNs (unpkg.com, Google Fonts). An offline WAMP machine will show the UI without 3D or fonts.

## Folder layout

```
neon_rush/
├── index.php          redirects to login or dashboard
├── login.php          sign in / register (animated 3D backdrop)
├── dashboard.php      main menu + quick stats
├── game.php           race screen (Quick Race, Neon City)
├── garage.php         vehicles, specs, customization
├── tracks.php         track select
├── leaderboard.php    fastest laps and most wins
├── achievements.php   achievement list
├── profile.php        player profile
├── settings.php       audio, quality, controls
├── logout.php         ends the session
├── config/            database.php (PDO), app.php
├── includes/          auth, security (CSRF, rate limit), header, nav, footer
├── api/
│   ├── auth/          register.php, login.php, logout.php
│   ├── races/         submit.php (server-validated results)
│   ├── tracks/        unlock.php
│   ├── vehicles/      save_customization.php
│   └── players/       settings.php
├── game/
│   ├── core/race.js          race controller (Rapier world, laps, camera, HUD)
│   ├── vehicles/             carMesh.js, garageViewer.js
│   ├── scenes/               track.js + trackDefs.js (4 tracks), backdrop.js (menu)
│   ├── ai/ai.js              AI driver
│   ├── controls/input.js     keyboard + touch
│   └── audio/sfx.js          Web Audio sound effects
├── assets/
│   ├── css/main.css
│   └── js/                   auth.js, game-main.js, garage.js, settings.js
├── database/neon_rush.sql    schema + seed data
└── tests/                    manual test checklist (see TESTING.md)
```

## WAMP installation

1. Install WAMP Server (64-bit) and start it. Wait for the green icon.
2. Extract this folder to `C:/wamp64/www/neon_rush/`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/neon_rush.sql`. It creates the `neon_rush` database, tables and seed data.
5. If your MySQL `root` user has a password, set environment variables `NR_DB_USER` and `NR_DB_PASS`, or edit the defaults in `config/database.php`. The default is `root` with an empty password, which matches a fresh WAMP install.
6. Open `http://localhost/neon_rush/` and register a player.
7. Requires PHP 8.0 or newer. Select it in WAMP's PHP version menu if the default is older.

## Troubleshooting

| Problem | Fix |
|---|---|
| Apache will not start | Port 80 is in use (Skype, IIS, another web server). Stop that service or change Apache's port. |
| MySQL will not start | Port 3306 is in use. Stop the other MySQL service. |
| "Database connection is unavailable" | MySQL is not running, the database is not imported, or the credentials in `config/database.php` are wrong. |
| "Too many attempts" | Login is rate limited to 5 failures per 15 minutes per IP. Wait, or clear the `login_attempts` table in phpMyAdmin. |
| Blank page or PHP error | Check `C:/wamp64/logs/php_error.log`. |
| "Session expired" on submit | Reload the page to get a fresh CSRF token. |
| No 3D scene, only a grid | WebGL is unavailable or the CDN is blocked. Update the GPU driver, enable hardware acceleration, check internet access. |
| Race will not start / blank canvas | Open the browser console (F12). Rapier or Three.js failed to load (usually no internet), or WebGL is off. |
| Controls do nothing | Click the canvas once to focus the page. Keyboard keys: W/A/S/D or arrows, Space = handbrake, Shift = nitro, Esc = pause. |
| Fonts look plain | Google Fonts did not load. The game still works. |

## Status of verification

See `tests/TESTING.md`. Summary: PHP syntax and JavaScript syntax were checked. The database schema, the PHP APIs and the 3D game were **not run against a live MySQL server or in a browser** while this was built. Run through the checklist after installing.
