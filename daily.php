<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

// Daily life for the current pet: bathroom, walks, grooming (brief §C).
$owner = rrp_require_owner();
$pets = rrp_pets_by_owner((int) $owner['id']);
if (!$pets) {
    rrp_redirect('care.php');
}
$pet = rrp_pet_by_id(rrp_page_pet_id($owner, $pets), (int) $owner['id']) ?: $pets[0];
$vm = rrp_vm_daily($owner, $pet);
$nav = rrp_owner_nav_context((int) $owner['id']);
$csrf = rrp_csrf_token();
$b = $vm['bath'];
$name = $vm['pet']['name'];

rrp_layout_head('Daily — SIPAW', [
    'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />'
        . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />',
    'body_class' => 'page-care page-daily has-pg-head',
]);
rrp_app_start(['nav' => 'health']);
?>
<div class="topbar care-top"><span></span><span></span><?php rrp_coin_badge($owner); ?></div>

<div class="pad stack care-page page-has-fab">
  <?php rrp_ui_head('Daily', $pet, ['layout' => 'center']); ?>
  <nav class="daily-tabs" aria-label="Health sections">
    <a href="care.php">Health</a><a href="daily.php" aria-current="page">Daily</a>
  </nav>

  <?php
  // Today so far: food, water, medicine, walk and weight next to bathroom (logged from Today's quick log or SIPO).
  $qt = rrp_quick_today($owner, $pet);
  $fd = rrp_food_today($owner, $pet);
  $wk = null;
  try { $wk = rrp_walk_summary($owner, $pet); } catch (Throwable $e) { }
  $medsDue = [];
  try {
      $ms = rrp_db()->prepare('SELECT name, schedule_time FROM medication_schedules WHERE pet_id = ? AND active = 1 AND schedule_time IS NOT NULL AND (ends_on IS NULL OR ends_on >= ?) ORDER BY schedule_time');
      $ms->execute([(int) $pet['id'], rrp_sipo_local_now($owner)->format('Y-m-d')]);
      foreach ($ms->fetchAll() as $m) { $medsDue[] = $m['name'] . ' ' . date('g:i A', strtotime((string) $m['schedule_time'])); }
  } catch (Throwable $e) { }
  $foodTxt = $fd['meals'] ? $fd['meals'] . ($fd['meals'] === 1 ? ' meal' : ' meals') . (!empty($fd['target_kcal']) ? ' · ' . (int) $fd['eaten_kcal'] . ' of ' . (int) $fd['target_kcal'] . ' kcal' : '') : 'No meals logged yet';
  $medTxt = $qt['meds'] ? 'Given ×' . $qt['meds'] : ($medsDue ? 'Due: ' . implode(', ', $medsDue) : 'None scheduled');
  ?>
  <section class="ui-card dl" aria-labelledby="dlToday">
    <h2 id="dlToday">Today so far</h2>
    <?= rrp_ui_row('plate', 'Food', $foodTxt, 'orange') ?>
    <?= rrp_ui_row('drop', 'Water', $qt['water_ml'] ? $qt['water_ml'] . ' ml' : ($qt['water'] ? 'Given ×' . $qt['water'] : 'Not logged yet'), 'blue') ?>
    <?= rrp_ui_row('pill', 'Medicine', $medTxt, 'green') ?>
    <?php if (($pet['type'] ?? '') === 'dog' || !empty($wk['today_minutes'])): ?>
      <?= rrp_ui_row('walk', 'Walk', (int) ($wk['today_minutes'] ?? 0) . ' min' . (!empty($wk['goal']) ? ' of ' . (int) $wk['goal'] : ''), 'blue') ?>
    <?php endif; ?>
    <?= rrp_ui_row('scale', 'Weight', !empty($pet['weight_kg']) ? rrp_fmt_weight((float) $pet['weight_kg']) . ($qt['weighed'] ? ' · today' : '') : 'Not recorded yet', 'blue') ?>
    <p style="margin:12px 0 0"><a class="ui-link" href="dashboard.php?pet=<?= (int) $pet['id'] ?>#quickTitle">Log on Today</a></p>
  </section>

  <section class="ui-card dl">
    <h2>Bathroom today</h2>
    <div class="dl-log" role="group" aria-label="Log for <?= rrp_h($name) ?>">
      <?php foreach ([['pee', null, 'pee', 'blue', 'Pee'], ['poop', null, 'poop', 'orange', 'Poop'], ['poop', 'diarrhea', 'drop', 'red', 'Runny'], ['accident', null, 'alert', 'red', 'Accident'], ['vomit', null, 'sick', 'green', 'Vomit']] as [$what, $stool, $ic, $col, $lab]): ?>
        <button type="button" class="dl-tile" data-log="<?= $what ?>"<?= $stool ? ' data-stool="' . $stool . '"' : '' ?>><span class="ui-tile t-<?= $col ?>"><?= rrp_ui_icon($ic, $col, 24) ?></span><span><?= $lab ?></span></button>
      <?php endforeach; ?>
    </div>
    <p class="ui-note" id="dailyNote" aria-live="polite"><?= rrp_ui_icon('info', 'orange', 16) ?> Tap after it happens, or just tell SIPO.</p>

    <div class="dl-stats">
      <div><?= rrp_ui_icon('pee', 'blue', 22) ?><b><?= (int) $b['today']['pee'] ?></b><small>Pee<?= $b['learning'] ? '' : ' · usual ' . rrp_h((string) $b['usual']['pee']) ?></small></div>
      <div><?= rrp_ui_icon('poop', 'orange', 22) ?><b><?= (int) $b['today']['poop'] ?></b><small>Poop<?= $b['learning'] ? '' : ' · usual ' . rrp_h((string) $b['usual']['poop']) ?></small></div>
      <div><?= rrp_ui_icon('alert', 'red', 22) ?><b><?= (int) $b['today']['accident'] ?></b><small>Accidents</small></div>
    </div>
    <?php if ($b['learning']): ?>
      <p class="ui-note"><?= rrp_ui_icon('bulb', 'orange', 16) ?> SIPO is still learning <?= rrp_h($name) ?>’s usual pattern (<?= (int) $b['usual']['logging_days'] ?> of 4 days logged).</p>
    <?php endif; ?>
    <?php foreach ($b['signals'] as $s): ?>
      <p class="ui-banner<?= $s['level'] === 'vet' ? '' : ' is-blue' ?>" style="margin-top:10px"><?= rrp_ui_icon($s['level'] === 'vet' ? 'alert' : 'info', 'orange', 20) ?><span><?= rrp_h($s['text']) ?></span></p>
    <?php endforeach; ?>

    <?php $max = max(1, max(array_map(static fn($d) => $d['pee'] + $d['poop'], $b['days']))); ?>
    <div class="dl-chart" role="img" aria-label="Last 15 days: pee and poop per day">
      <?php foreach ($b['days'] as $i => $d): $tot = $d['pee'] + $d['poop']; ?>
        <span class="dl-bar<?= $i === count($b['days']) - 1 ? ' is-today' : '' ?>" title="<?= rrp_h($d['date'] . ': ' . $d['pee'] . ' pee, ' . $d['poop'] . ' poop') ?>">
          <span class="dl-stack" style="height:<?= $tot ? max(8, round(100 * $tot / $max)) : 4 ?>%"><?php if ($tot): ?><i class="b-poop" style="flex:<?= (int) $d['poop'] ?>"></i><i class="b-pee" style="flex:<?= (int) $d['pee'] ?>"></i><?php endif; ?></span>
        </span>
      <?php endforeach; ?>
    </div>
    <div class="dl-axis"><span>15 days ago</span><span>Today</span></div>
    <p class="dl-legend"><span><i class="b-pee"></i>Pee</span><span><i class="b-poop"></i>Poop</span></p>
  </section>

  <?php if ($vm['is_dog']): $w = $vm['walks']; ?>
  <section class="ui-card dl">
    <h2>Walks</h2>
    <?php if ($vm['window']): ?><p class="ui-banner is-blue" style="margin:2px 0 10px"><?= rrp_ui_icon('bulb', 'blue', 20) ?><span><?= rrp_h($vm['window']['text']) ?></span></p><?php endif; ?>
    <div class="dl-walk">
      <?= rrp_ui_icon('walk', 'blue', 34) ?>
      <span class="ui-row-txt"><b style="color:var(--blue)"><?= (int) $w['today_minutes'] ?> min today<?= $w['goal'] ? ' of ' . (int) $w['goal'] : '' ?></b><small><?= rrp_h(rrp_units_num(rrp_distance_show((float) $w['today_km']))) ?> <?= rrp_h(rrp_units()['distance']) ?> walked</small></span>
      <a class="ui-btn sm" href="walk.php">Start a walk</a>
    </div>
    <?php if ($w['goal']): ?>
      <div class="dl-meter"><span style="width:<?= min(100, (int) round(100 * $w['today_minutes'] / max(1, $w['goal']))) ?>%"></span></div>
    <?php else: ?>
      <p class="ui-note"><?= rrp_ui_icon('info', 'orange', 16) ?> No daily goal yet. Ask your vet what suits <?= rrp_h($name) ?>, then tell SIPO.</p>
    <?php endif; ?>
    <?php $wm = max(1, $w['goal'] ?? 0, max(array_column($w['week'], 'minutes'))); ?>
    <div class="dl-week" role="img" aria-label="Walk minutes this week">
      <?php foreach ($w['week'] as $d): ?>
        <span><i style="height:<?= $d['minutes'] ? max(6, round(100 * $d['minutes'] / $wm)) : 3 ?>%" class="<?= $w['goal'] && $d['minutes'] >= $w['goal'] ? 'is-goal' : '' ?>"></i><small><?= rrp_h(substr($d['dow'], 0, 2)) ?></small></span>
      <?php endforeach; ?>
    </div>
    <p class="ui-note"><?= rrp_ui_icon('calendar', 'orange', 16) ?> This week <?= (int) $w['week_minutes'] ?> min · <?= rrp_h(rrp_fmt_distance((float) $w['week_km'])) ?><?= $w['streak'] ? ' · ' . (int) $w['streak'] . '-day streak' : '' ?></p>
    <form class="dl-manual" id="walkManual">
      <label>Minutes<input type="number" name="minutes" min="1" max="600" placeholder="30" inputmode="numeric" required /></label>
      <label><?= rrp_units()['imperial'] ? 'Miles' : 'Km' ?> <small>(optional)</small><input type="number" name="km" min="0" max="60" step="0.1" placeholder="2.5" inputmode="decimal" /></label>
      <button class="ui-btn" type="submit">Log walk</button>
    </form>
    <?php if (!empty($w['last']['route'])): ?>
      <div id="lastRoute" class="daily-map" data-route="<?= rrp_h(json_encode($w['last']['route'])) ?>" aria-label="Last walk route"></div>
      <p class="ui-note">Last walk: <?= (int) $w['last']['minutes'] ?> min<?= $w['last']['distance_m'] ? ', ' . rrp_fmt_distance($w['last']['distance_m'] / 1000, null, 2) : '' ?></p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="ui-card dl">
    <h2>Grooming, teeth and baths</h2>
    <?php foreach ($vm['grooming'] as $r):
        $ic = preg_match('/teeth|tooth/i', $r['title']) ? 'brush' : (preg_match('/bath/i', $r['title']) ? 'bath' : (preg_match('/nail/i', $r['title']) ? 'scissors' : (preg_match('/ear/i', $r['title']) ? 'drop' : 'brush')));
        $st = ['ok' => ['On track', 'green'], 'due_soon' => ['Soon', 'orange'], 'overdue' => ['Overdue', 'red'], 'unknown' => ['Not set up', 'orange']][$r['state']] ?? ['', 'orange'];
        echo rrp_ui_row($ic, (string) $r['title'], ($r['last_done'] ? 'Last ' . $r['last_done'] . ' · ' : '') . ($r['next_due'] ? 'Next ' . $r['next_due'] : $r['when']), $st[1], '<span class="dl-pill is-' . $st[1] . '">' . rrp_h($st[0]) . '</span>');
    endforeach; ?>
    <p class="ui-note"><?= rrp_ui_icon('bulb', 'orange', 16) ?> Tell SIPO your rhythm (“brush teeth every 2 days”) and it will remind you.</p>
  </section>
</div>
<script>
(function(){
  var csrf = <?= json_encode($csrf) ?>, petId = <?= (int) $pet['id'] ?>;
  var note = document.getElementById('dailyNote');
  function post(body){
    body.csrf = csrf; body.pet_id = petId;
    return fetch(<?= json_encode(rrp_asset('api/daily/log.php')) ?>, {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body)}).then(function(r){ return r.json(); });
  }
  document.querySelectorAll('[data-log]').forEach(function(btn){
    btn.addEventListener('click', function(){
      btn.disabled = true;
      post({what: btn.getAttribute('data-log'), stool: btn.getAttribute('data-stool')}).then(function(j){
        note.lastChild.textContent = j.ok ? ' Logged ✓' : ' ' + (j.error || 'Could not save.');
        if (j.ok) setTimeout(function(){ location.reload(); }, 500);
      }).catch(function(){ note.textContent = 'No connection.'; }).then(function(){ btn.disabled = false; });
    });
  });
  var f = document.getElementById('walkManual');
  f && f.addEventListener('submit', function(e){
    e.preventDefault();
    post({what:'walk', minutes: Number(f.minutes.value), km: f.km.value === '' ? null : Number(f.km.value) / <?= rrp_units()['imperial'] ? '0.621371192' : '1' ?>}).then(function(j){
      if (j.ok) location.reload(); else alert(j.error || 'Could not save.');
    });
  });
  var map = document.getElementById('lastRoute');
  // Leaflet loads at the end of the page.
  map && window.addEventListener('load', function(){
    if (!window.L) return;
    var pts = JSON.parse(map.getAttribute('data-route') || '[]');
    var m = L.map(map, {zoomControl:false, attributionControl:true});
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:18}).addTo(m);
    var line = L.polyline(pts, {color:'#2E6AFF', weight:4}).addTo(m);
    m.fitBounds(line.getBounds(), {padding:[16,16]});
  });
})();
</script>
<?php
rrp_app_end([
    'nav' => 'health', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active'],
    'scripts' => !empty($vm['walks']['last']['route']) ? ['https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', 'assets/js/map-tiles.js'] : [],
]);
