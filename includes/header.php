<?php
/**
 * NEON RUSH - Shared header. Pages set $pageTitle and optionally $bodyClass before including.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/security.php';

$pageTitle = $pageTitle ?? 'NEON RUSH';
$bodyClass = $bodyClass ?? '';
$csrf = nr_csrf_token();
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="csrf-token" content="<?= nr_e($csrf) ?>">
  <meta name="app-base" content="<?= nr_e($base) ?>">
  <title><?= nr_e($pageTitle) ?> | NEON RUSH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Rajdhani:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= nr_e($base) ?>/assets/css/main.css">
  <script src="https://unpkg.com/gsap@3.12.5/dist/gsap.min.js"></script>
  <script type="importmap">
  {
    "imports": {
      "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
      "rapier": "https://unpkg.com/@dimforge/rapier3d-compat@0.12.0/rapier.es.js"
    }
  }
  </script>
</head>
<body class="<?= nr_e($bodyClass) ?>">
