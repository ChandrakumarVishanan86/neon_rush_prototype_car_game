# NEON RUSH — Testing report

**Honesty note:** only the checks in the first table were actually run, inside the build sandbox. Every other item is a manual checklist to run on WAMP. Nothing below is marked "passed" unless it was run.

## Run in the build sandbox

| Check | Result |
|---|---|
| PHP syntax (`php -l`) on every `.php` file | Passed |
| JavaScript syntax (`node --check`) on every `.js` module | Passed |
| All local `href` / `src` / asset references resolve to a file | Passed (dynamic PHP-generated links excluded) |
| MySQL schema import | **Not run** (no MySQL server in the sandbox) |
| Any page in a browser / WebGL scene | **Not run** |
| Rapier physics behaviour | **Not run** |

## Manual checklist for WAMP

### Database
- [ ] Import `database/neon_rush.sql` in phpMyAdmin without errors.
- [ ] Tables present: users, player_profiles, vehicles, player_vehicles, tracks, races, race_results, player_statistics, achievements, player_achievements, player_settings, saved_customizations, login_attempts.
- [ ] Seed rows: 3 vehicles, 4 tracks, 2 achievements.
- [ ] Deleting a user removes their profile, statistics, settings and race rows (cascade).

### Registration and login
- [ ] Register with valid data → success message; row in `users` has a `$2y$` hash, not the plain password.
- [ ] Register with a duplicate username or email → 409 with the field highlighted.
- [ ] Register with mismatched passwords, bad email, short username → field errors, nothing saved.
- [ ] Login with username and with email → success, redirect to the menu.
- [ ] Wrong password → same message as for an unknown user (no account enumeration).
- [ ] 6th failed login within 15 minutes → "Too many failed attempts".
- [ ] Remember me ticked → session cookie persists after closing the browser.
- [ ] Show/hide password works on both forms.
- [ ] Logout (menu button and `logout.php`) → back on login; menu URL redirects to login.
- [ ] Posting to an API without the CSRF token → 419.

### Menu, garage, tracks, pages
- [ ] Every menu button opens its page: Play, Garage, Track Select, Leaderboard, Achievements, Player Profile, Settings, Logout.
- [ ] Garage: selecting the car updates specs and the 3D preview; drag rotates; wheel zooms.
- [ ] Garage: saving paint/underglow shows "Saved." and survives a reload.
- [ ] Settings: saving volumes, quality and controls survives a reload.
- [ ] Track select: Neon City has a Race button; others show as locked.

### Race
- [ ] Countdown 3-2-1-GO plays beeps; car cannot move before GO.
- [ ] W/Up accelerates, S/Down brakes, A/D steer, Space handbrake, Shift nitro, Esc pauses.
- [ ] Car stays on the road; leaving the road slows and pushes back.
- [ ] Two laps counted; lap timers recorded; finish shows Victory or position.
- [ ] Results save: XP shown, Profile and Leaderboard update.
- [ ] Pause → Resume and Restart work; Restart resets the grid.
- [ ] Touch controls appear on a phone and do not block the road centre.
- [ ] Race on a phone in landscape at Low quality is playable.

### Modes and unlocks (added in build 2)
- [ ] Time Trial from the menu: no rivals on track, lap times recorded, result saved with mode `time_trial`.
- [ ] Practice from the menu: no rivals, laps never end the race, nothing is saved (no rows in `races`).
- [ ] Race result adds credits to the Garage balance (XP / 2).
- [ ] Garage: a locked car with too few credits shows a disabled "Need N cr" button.
- [ ] Garage: unlocking with enough credits deducts the cost, shows the car as Owned, and survives a reload.
- [ ] Unlocking the same car twice returns "already own", and no second deduction happens.

### Tracks and music (added in build 3)
- [ ] Track Select: Neon City is free; the other three show "Unlock · N cr" and are disabled until you have enough credits.
- [ ] Unlocking a track deducts credits, shows Race, and survives a reload.
- [ ] Each track loads its own road, scenery and fog (Mountain = rocks, Desert = pillars and sand, Highway = glowing edges).
- [ ] Opening `game.php?track=<locked track>` redirects to Track Select.
- [ ] Race result stores the real track; Leaderboard per-track tabs show the right laps.
- [ ] Music plays after the first click on the menu or race page, and stops/starts with the volume in Settings.
- [ ] Laps shorter than the track's minimum lap are rejected by the server (values in the `tracks` table).

### Security spot-checks
- [ ] Submitting a race with a lap under 9 s is rejected.
- [ ] Submitting a race with a vehicle the player does not own is rejected.
- [ ] Submitting a race for a locked track is rejected.
- [ ] Submitting a total time that does not match the lap sum is rejected.

## Fixed during the build

- Octal literal bug in password length check (`072` → `72`). Found on review.
- Missing `login_attempts` table referenced by the rate limiter. Added to the SQL.
- Duplicate `require` in login API. Removed.
- Dashboard links to pages that did not exist. Removed until the pages were built.
- Forgot-password placeholder link (`href="#"`). Replaced with a plain message.
- Race physics: boundary push was calculated but then discarded. Fixed.
- Result title in Time Trial was overwritten by the position title. Fixed.
- Race results always reported `neon_city` as the track. Fixed to send the real track.
- Lap-length rule was a guess (600 m); replaced with the layout's real length (522 m for Neon City).
- Intro camera start position used an unsynced mesh. Changed to the physics body.

## Remaining limitations

See README.md "What is not built" and "Known technical limits".
