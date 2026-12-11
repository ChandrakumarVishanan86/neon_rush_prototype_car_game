<div align="center">

# 🏎️ NEON RUSH

**Browser-based 3D futuristic street racing prototype**  
Built with **Three.js (WebGL)**, **Rapier.js**, **PHP 8**, and **MySQL** for **WAMP** (`http://localhost/neon_rush/`)

</div>

> **Prototype Notice:** This repository is a **working prototype**, not the full brief. Review **What is Built**, **What is Not Built**, and **Known Technical Limits** before relying on any feature.

---

## 📋 Table of Contents

- [What is Built](#-what-is-built)
- [What is Not Built](#-what-is-not-built)
- [Known Technical Limits](#-known-technical-limits)
- [Folder Layout](#-folder-layout)
- [WAMP Installation](#-wamp-installation)
- [Troubleshooting](#-troubleshooting)
- [Verification Status](#-verification-status)

---

## ✅ What is Built

| Feature / Area | Status | Notes |
|---|---|---|
| **Registration** | ✅ Built | Server-side validation, duplicate prevention, `password_hash` |
| **Login & Session Security** | ✅ Built | `password_verify`, remember me, show/hide password, rate limiting, session regeneration, CSRF tokens, logout |
| **3D Animated Backdrop** | ✅ Built | Three.js animated scene on login & main menu |
| **Main Menu & Navigation** | ✅ Built | Working links only (unbuilt menu items are hidden) |
| **Quick Race (Neon City)** | ✅ Built | Rapier physics, 2 laps, 3 AI rivals, countdown, pause/restart, results screen |
| **Camera & Controls** | ✅ Built | Chase camera with GSAP intro swoop; keyboard & touch controls |
| **Server-Validated Results** | ✅ Built | Validates laps, totals, distance, car ownership, and track lock state |
| **Garage** | ✅ Built | Owned cars, specs, drag-to-rotate 3D preview, paint & underglow saved |
| **Tracks & Unlocks** | ✅ Built | 4 procedural tracks (*Neon City*, *Mountain Drift*, *Desert Storm*, *Cyber Highway*), credit unlocks, per-track leaderboards |
| **Progression & Economy** | ✅ Built | Credits earned from races (half of XP), server-side car unlocks with row locks, achievements (*First Victory*) |
| **Leaderboard & Profile** | ✅ Built | Fastest lap & most wins boards, player profile, dashboard stats |
| **Game Modes** | ✅ Built | **Quick Race**, **Time Trial** (no rivals, timed, saved), **Practice** (no rivals, endless laps, not saved) |
| **Settings** | ✅ Built | Music/SFX volume, graphics quality, controls saved to DB *(see limits)* |
| **Audio** | ✅ Built | Procedural Web Audio SFX (engine, beeps, victory) + code-generated background music |

---

## 🚧 What is Not Built

These items are part of the full brief but are **not** present or faked in this build:

* **Career Mode** *(only Quick Race, Time Trial, and Practice exist — planned next)*
* **Visual Garage Upgrades:** Wheel, spoiler, body-kit, and decal options save to the database but are not rendered on the 3D car yet
* **Gameplay & Visual Effects:** Drift scoring, drift camera, cockpit camera, nitro flames, exhaust, rain, dust, and moving traffic
* **AI Difficulty Picker:** Quick Race uses `"medium"` AI in the UI *(the server accepts `easy` / `medium` / `hard`)*
* **Graphics Quality Scaling:** Currently adjusts antialiasing and pixel ratio only—no model swaps, LOD, or culling changes
* **Email Password Reset:** Not implemented *(the Forgot password button explains this)*
* **Admin Role**
* **Online Multiplayer** *(intentionally not faked)*

---

## ⚠️ Known Technical Limits

* **Physics Model:** Rapier.js handles gravity, ground collider, and car-to-car collisions; steering and grip use an arcade model in `game/core/race.js` rather than a full tyre simulation.
* **Track Boundaries:** Soft push-back when leaving the road instead of solid walls.
* **Flat Tracks:** Tracks have no elevation changes yet (*Mountain Drift* is flat despite the name).
* **Lap Lengths & Checkpoints:** Lap lengths are polyline estimates used with a margin by the server's minimum-lap check. Lap progress relies on passing fixed centreline checkpoints in order.
* **Server Trust:** The backend checks lap count, minimum lap time, total time vs. lap sum, distance vs. top speed, and ownership—it does **not** replay the race, so a determined cheater could still submit a plausible fake time.
* **Procedural Assets:** All 3D models and audio are generated in code; no external `.glb`/`.obj` models, textures, or audio files are bundled.
* **CDN Dependency:** Three.js, Rapier, GSAP, and Google Fonts (*Orbitron* & *Rajdhani*) load from public CDNs (`unpkg.com`, Google Fonts). An offline WAMP setup will lack 3D visuals or custom fonts.

---

## 📁 Folder Layout

```text
neon_rush/
├── index.php              # Redirects to login or dashboard
├── login.php              # Sign in / register (3D animated backdrop)
├── dashboard.php          # Main menu + quick stats
├── game.php               # Race screen (Quick Race, Neon City)
├── garage.php             # Vehicles, specs, 3D preview & customization
├── tracks.php             # Track selection & unlocks
├── leaderboard.php        # Fastest laps & most wins
├── achievements.php       # Achievement list
├── profile.php            # Player profile
├── settings.php           # Audio, quality, controls
├── logout.php             # Ends user session
├── config/                # database.php (PDO), app.php
├── includes/              # Auth, security (CSRF, rate limit), header, nav, footer
├── api/
│   ├── auth/              # register.php, login.php, logout.php
│   ├── races/             # submit.php (server-validated results)
│   ├── tracks/            # unlock.php
│   ├── vehicles/          # save_customization.php
│   └── players/           # settings.php
├── game/
│   ├── core/race.js       # Race controller (Rapier world, laps, camera, HUD)
│   ├── vehicles/          # carMesh.js, garageViewer.js
│   ├── scenes/            # track.js + trackDefs.js (4 tracks), backdrop.js
│   ├── ai/ai.js           # AI driver
│   ├── controls/input.js  # Keyboard + touch input
│   └── audio/sfx.js       # Web Audio sound effects
├── assets/
│   ├── css/main.css
│   └── js/                # auth.js, game-main.js, garage.js, settings.js
├── database/neon_rush.sql # Schema + seed data
└── tests/                 # Manual test checklist (see TESTING.md)


## Author
   ChandrakumarVishanan ( SLIATE )
