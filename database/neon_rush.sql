-- ============================================================
-- NEON RUSH - Database schema (Stage 1 skeleton)
-- Target: MySQL 8.x / MariaDB 10.4+ (WAMP), utf8mb4
-- Import via phpMyAdmin or: mysql -u root -p < neon_rush.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS neon_rush
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE neon_rush;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts, player_tracks, saved_customizations, player_achievements, player_settings,
  player_statistics, race_results, races, player_vehicles, vehicles, tracks,
  achievements, player_profiles, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Rate limiting ----------
CREATE TABLE login_attempts (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket          VARCHAR(32)  NOT NULL,            -- 'login' | 'register'
  ip              VARCHAR(45)  NOT NULL,
  attempted_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts_lookup (bucket, ip, attempted_at)
) ENGINE=InnoDB;

-- ---------- Accounts ----------
CREATE TABLE users (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username        VARCHAR(32)  NOT NULL,
  email           VARCHAR(190) NOT NULL,
  full_name       VARCHAR(120) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,           -- password_hash() output only
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at   TIMESTAMP    NULL,
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE player_profiles (
  user_id         INT UNSIGNED PRIMARY KEY,
  level           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  xp              INT UNSIGNED NOT NULL DEFAULT 0,
  rewards         INT UNSIGNED NOT NULL DEFAULT 0,
  avatar          VARCHAR(255) NULL,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Catalogue ----------
CREATE TABLE vehicles (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(40)  NOT NULL,
  name            VARCHAR(80)  NOT NULL,
  category        VARCHAR(30)  NOT NULL,
  speed           TINYINT UNSIGNED NOT NULL DEFAULT 50,
  acceleration    TINYINT UNSIGNED NOT NULL DEFAULT 50,
  handling        TINYINT UNSIGNED NOT NULL DEFAULT 50,
  braking         TINYINT UNSIGNED NOT NULL DEFAULT 50,
  unlock_cost     INT UNSIGNED NOT NULL DEFAULT 0,
  is_default      TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_vehicles_code (code),
  INDEX idx_vehicles_category (category)
) ENGINE=InnoDB;

CREATE TABLE player_vehicles (
  user_id         INT UNSIGNED NOT NULL,
  vehicle_id      INT UNSIGNED NOT NULL,
  unlocked_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, vehicle_id),
  CONSTRAINT fk_pv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pv_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE saved_customizations (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  vehicle_id      INT UNSIGNED NOT NULL,
  paint_color     CHAR(7)      NOT NULL DEFAULT '#00e5ff',
  underglow_color CHAR(7)      NOT NULL DEFAULT '#ff00aa',
  wheel_style     VARCHAR(30)  NOT NULL DEFAULT 'standard',
  spoiler         VARCHAR(30)  NOT NULL DEFAULT 'none',
  body_kit        VARCHAR(30)  NOT NULL DEFAULT 'stock',
  decal           VARCHAR(30)  NOT NULL DEFAULT 'none',
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_custom_user_vehicle (user_id, vehicle_id),
  CONSTRAINT fk_custom_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_custom_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tracks (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(40)  NOT NULL,
  name            VARCHAR(80)  NOT NULL,
  environment     VARCHAR(40)  NOT NULL,
  laps            TINYINT UNSIGNED NOT NULL DEFAULT 2,
  lap_length_m    INT UNSIGNED NOT NULL,           -- centreline estimate, used by server validation
  min_lap_ms      INT UNSIGNED NOT NULL,           -- fastest believable lap for this track
  unlock_cost     INT UNSIGNED NOT NULL DEFAULT 0, -- 0 = free from the start
  UNIQUE KEY uq_tracks_code (code)
) ENGINE=InnoDB;

CREATE TABLE player_tracks (
  user_id         INT UNSIGNED NOT NULL,
  track_id        INT UNSIGNED NOT NULL,
  unlocked_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, track_id),
  CONSTRAINT fk_pt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_track FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE achievements (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(40)  NOT NULL,
  title           VARCHAR(80)  NOT NULL,
  description     VARCHAR(255) NOT NULL,
  xp_reward       INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_ach_code (code)
) ENGINE=InnoDB;

CREATE TABLE player_achievements (
  user_id         INT UNSIGNED NOT NULL,
  achievement_id  INT UNSIGNED NOT NULL,
  earned_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, achievement_id),
  CONSTRAINT fk_pa_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pa_ach FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Races ----------
CREATE TABLE races (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  track_id        INT UNSIGNED NOT NULL,
  vehicle_id      INT UNSIGNED NOT NULL,
  mode            ENUM('quick','career','time_trial','practice') NOT NULL,
  ai_difficulty   ENUM('easy','medium','hard') NULL,
  started_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at     TIMESTAMP NULL,
  INDEX idx_races_user (user_id),
  INDEX idx_races_track (track_id),
  CONSTRAINT fk_races_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_races_track FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE CASCADE,
  CONSTRAINT fk_races_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE race_results (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  race_id         INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  position        TINYINT UNSIGNED NOT NULL,
  total_time_ms   INT UNSIGNED NOT NULL,
  best_lap_ms     INT UNSIGNED NULL,
  distance_m      INT UNSIGNED NOT NULL DEFAULT 0,
  xp_earned       INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_result_race_user (race_id, user_id),
  INDEX idx_result_best_lap (best_lap_ms),
  CONSTRAINT fk_result_race FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE,
  CONSTRAINT fk_result_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_statistics (
  user_id         INT UNSIGNED PRIMARY KEY,
  total_races     INT UNSIGNED NOT NULL DEFAULT 0,
  wins            INT UNSIGNED NOT NULL DEFAULT 0,
  losses          INT UNSIGNED NOT NULL DEFAULT 0,
  best_lap_ms     INT UNSIGNED NULL,
  total_distance_m BIGINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_stats_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_settings (
  user_id         INT UNSIGNED PRIMARY KEY,
  music_volume    TINYINT UNSIGNED NOT NULL DEFAULT 70,
  sfx_volume      TINYINT UNSIGNED NOT NULL DEFAULT 80,
  graphics_quality ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  control_scheme  ENUM('keyboard','touch','auto') NOT NULL DEFAULT 'auto',
  CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Seed data ----------
INSERT INTO vehicles (code, name, category, speed, acceleration, handling, braking, unlock_cost, is_default) VALUES
  ('volt_gt',   'Volt GT',    'Street',  78, 70, 72, 74, 0,    1),
  ('nova_r',    'Nova R',     'Sport',   88, 82, 68, 76, 2500, 0),
  ('drift_x',   'Drift X',    'Drift',   70, 78, 92, 65, 4000, 0);

-- lap_length_m = polyline length of each track's control points (see game/scenes/trackDefs.js)
-- min_lap_ms = lap length / 80 m/s, the fastest any car can plausibly go with nitro
INSERT INTO tracks (code, name, environment, laps, lap_length_m, min_lap_ms, unlock_cost) VALUES
  ('neon_city',      'Neon City',      'city',     2,  522,  6525,     0),
  ('mountain_drift', 'Mountain Drift', 'mountain', 2,  703,  8787,  3000),
  ('desert_storm',   'Desert Storm',   'desert',   2, 1424, 17800,  6000),
  ('cyber_highway',  'Cyber Highway',  'highway',  2,  898, 11225,  4500);

INSERT INTO achievements (code, title, description, xp_reward) VALUES
  ('first_win',   'First Victory', 'Win your first race.', 200),
  ('drift_king',  'Drift King',    'Drift for 60 seconds in one race.', 300);
