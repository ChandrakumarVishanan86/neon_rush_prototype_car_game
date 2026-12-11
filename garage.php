<?php
/** NEON RUSH - Garage: owned vehicles, specs, 3D preview and saved customization. */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = nr_require_login();
$pdo = nr_db();

$vehicles = $pdo->query('SELECT id, code, name, category, speed, acceleration, handling, braking, unlock_cost, is_default FROM vehicles ORDER BY id')->fetchAll();
$owned = $pdo->prepare('SELECT vehicle_id FROM player_vehicles WHERE user_id = :u');
$owned->execute([':u' => $user['id']]);
$ownedIds = array_map('intval', array_column($owned->fetchAll(), 'vehicle_id'));

$custStmt = $pdo->prepare(
    'SELECT v.code, c.paint_color, c.underglow_color, c.wheel_style, c.spoiler, c.body_kit, c.decal
     FROM saved_customizations c JOIN vehicles v ON v.id = c.vehicle_id WHERE c.user_id = :u'
);
$custStmt->execute([':u' => $user['id']]);
$customs = [];
foreach ($custStmt->fetchAll() as $c) {
    $customs[$c['code']] = $c;
}

$walletStmt = $pdo->prepare('SELECT rewards FROM player_profiles WHERE user_id = :u');
$walletStmt->execute([':u' => $user['id']]);
$credits = (int) $walletStmt->fetchColumn();

$garageData = ['vehicles' => [], 'customs' => $customs, 'credits' => $credits];
foreach ($vehicles as $v) {
    $garageData['vehicles'][] = [
        'code' => $v['code'], 'name' => $v['name'], 'owned' => in_array((int) $v['id'], $ownedIds, true),
        'speed' => (int) $v['speed'], 'acceleration' => (int) $v['acceleration'],
        'handling' => (int) $v['handling'], 'braking' => (int) $v['braking'],
        'category' => $v['category'], 'unlock_cost' => (int) $v['unlock_cost'],
    ];
}

$pageTitle = 'Garage';
$bodyClass = 'page-garage';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container">
  <div class="grid-2">
    <section class="glass panel">
      <h2>Vehicles <span class="badge" style="float:right">Credits: <span id="credits">0</span></span></h2>
      <div class="card-list" id="car-list"></div>
      <h2 style="margin-top:22px">Specifications</h2>
      <div id="car-specs" class="note"></div>
    </section>

    <section class="glass panel">
      <h2>Preview</h2>
      <div class="viewer" id="viewer" aria-label="3D car preview: drag to rotate, scroll to zoom"></div>
      <p class="note">Drag to rotate · scroll to zoom</p>

      <h2 style="margin-top:14px">Customize</h2>
      <form id="custom-form" novalidate>
        <div class="form-row"><label for="paint_color">Paint colour</label><input id="paint_color" name="paint_color" type="color" value="#00e5ff"></div>
        <div class="form-row"><label for="underglow_color">Neon underglow</label><input id="underglow_color" name="underglow_color" type="color" value="#ff00aa"></div>
        <div class="form-row"><label for="wheel_style">Wheels</label>
          <select id="wheel_style" name="wheel_style"><option value="standard">Standard</option><option value="sport">Sport</option><option value="turbo">Turbo</option><option value="mesh">Mesh</option></select></div>
        <div class="form-row"><label for="spoiler">Spoiler</label>
          <select id="spoiler" name="spoiler"><option value="none">None</option><option value="lip">Lip</option><option value="wing">Wing</option></select></div>
        <div class="form-row"><label for="body_kit">Body kit</label>
          <select id="body_kit" name="body_kit"><option value="stock">Stock</option><option value="street">Street</option><option value="track">Track</option></select></div>
        <div class="form-row"><label for="decal">Decal</label>
          <select id="decal" name="decal"><option value="none">None</option><option value="stripes">Stripes</option><option value="bolt">Bolt</option><option value="lightning">Lightning</option></select></div>
        <button type="submit" class="btn btn--block" id="save-custom">Save customization</button>
        <div class="status" id="custom-status" role="status"></div>
      </form>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>window.NR_GARAGE = <?= json_encode($garageData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/js/auth.js"></script>
<script type="module" src="assets/js/garage.js"></script>
