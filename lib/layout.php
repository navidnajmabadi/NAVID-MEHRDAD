<?php
declare(strict_types=1);

const RRP_UI_SKINS = ['friendly' => 'Friendly', 'clean' => 'Clean'];
const RRP_UI_DEFAULT_SKIN = 'friendly';
require_once __DIR__ . '/ui.php';

/**
 * Appearance. The choice belongs to the account (owners.ui_skin), so every device shows the same look;
 * the cookie is only a copy for pages before sign-in and for accounts without the column yet.
 * First time (nothing chosen anywhere): Friendly. A look picked earlier on this device is moved to the account.
 */
function rrp_ui_skin(): string
{
    return 'friendly'; // one look for the whole app (assets/css/sipaw-ui.css); the Appearance choice is retired
    static $skin = null;
    if ($skin !== null) {
        return $skin;
    }
    $cookie = (string) ($_COOKIE['sipaw_skin'] ?? '');
    $cookie = isset(RRP_UI_SKINS[$cookie]) ? $cookie : '';
    $ownerId = 0;
    try {
        rrp_start_session();
        $ownerId = (int) ($_SESSION['owner_id'] ?? 0);
    } catch (Throwable $e) {
    }
    $saved = '';
    if ($ownerId > 0) {
        try {
            $st = rrp_db()->prepare('SELECT ui_skin FROM owners WHERE id = ?');
            $st->execute([$ownerId]);
            $v = (string) $st->fetchColumn();
            $saved = isset(RRP_UI_SKINS[$v]) ? $v : '';
            if ($saved === '' && $cookie !== '') {
                // Picked on this device before accounts remembered it: keep it for every device.
                rrp_db()->prepare('UPDATE owners SET ui_skin = ? WHERE id = ? AND ui_skin IS NULL')->execute([$cookie, $ownerId]);
            }
        } catch (Throwable $e) {
            // column not there yet (migration 026): the cookie decides
        }
    }
    $skin = $saved !== '' ? $saved : ($cookie !== '' ? $cookie : RRP_UI_DEFAULT_SKIN);
    // Copy the account's look to this device's cookie; the default is never written down as if it were a choice.
    if ($saved !== '' && $saved !== $cookie && !headers_sent()) {
        rrp_ui_write_cookie($saved);
    }
    return $skin;
}

function rrp_ui_write_cookie(string $skin): void
{
    setcookie('sipaw_skin', $skin, ['expires' => time() + 365 * 86400, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => false, 'samesite' => 'Lax']);
    $_COOKIE['sipaw_skin'] = $skin;
}

/** Save the look for this account (all devices) and this device. */
function rrp_ui_set_skin(string $skin, ?int $ownerId = null): void
{
    if (!isset(RRP_UI_SKINS[$skin])) {
        return;
    }
    if ($ownerId) {
        try {
            rrp_db()->prepare('UPDATE owners SET ui_skin = ? WHERE id = ?')->execute([$skin, $ownerId]);
        } catch (Throwable $e) {
            error_log('rrp_ui_set_skin: ' . $e->getMessage());
        }
    }
    rrp_ui_write_cookie($skin);
}

function rrp_layout_head(string $title, array $opts = []): void
{
    $desc = $opts['description'] ?? 'siPaw by NAKILAB — AI pet care companion and community for pet owners.';
    $extra = $opts['extra_head'] ?? '';
    $canonical = $opts['canonical'] ?? (rrp_config_ready() ? rrp_app_url() : 'https://sipaw.nakilab.com/');
    $bodyClass = trim((string) ($opts['body_class'] ?? '') . (isset($_GET['embed']) ? ' is-embed' : '')); // opened from the app's More list
    if (!headers_sent()) {
        header_remove('X-Powered-By');
        // Only the app's own clean-URL check asks for this (QA B17: don't leak file names to everyone).
        if (($_SERVER['HTTP_X_SIPAW_CHECK'] ?? '') === '1') {
            header('X-SIPAW-Page: ' . basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
        }
    }
    $skin = rrp_ui_skin();
    $theme = $opts['theme'] ?? ($skin === 'studio' ? 'dark' : 'light');
    $skinFonts = ['friendly' => 'Nunito:wght@400;500;600;700;800', 'clean' => 'Figtree:wght@400;500;600;700'][$skin] ?? null;
    ?>
<!doctype html>
<html lang="en" data-theme="<?= rrp_h((string) $theme) ?>"<?= $skin !== 'studio' ? ' data-skin="' . rrp_h($skin) . '"' : '' ?>>
<head>
<meta charset="utf-8" />
<?php if (empty($opts['index'])): ?><meta name="robots" content="noindex,nofollow" />
<?php endif; ?>
<style>html{background:<?= ['friendly' => '#FFF8EF', 'clean' => '#F4F6FA'][$skin] ?? '#000000' ?>;color-scheme:<?= $skin === 'studio' ? 'dark' : 'light' ?>}@view-transition{navigation:auto}</style>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="description" content="<?= rrp_h($desc) ?>" />
<meta name="theme-color" content="<?= ['friendly' => '#FFF8EF', 'clean' => '#F4F6FA'][$skin] ?? '#000000' ?>" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
<meta name="apple-mobile-web-app-title" content="SIPAW" />
<link rel="canonical" href="<?= rrp_h($canonical) ?>" />
<link rel="manifest" href="<?= rrp_h(rrp_asset('manifest.webmanifest')) ?>" />
<link rel="icon" type="image/png" href="<?= rrp_h(rrp_asset('assets/icons/icon-192.png', true)) ?>" />
<link rel="apple-touch-icon" href="<?= rrp_h(rrp_asset('assets/icons/apple-touch-icon.png', true)) ?>" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<?php if ($skin === 'studio'): ?><link href="https://fonts.googleapis.com/css2?family=Barlow:wght@500;600&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" media="print" onload="this.media='all'" /><?php endif; ?>
<link rel="stylesheet" href="<?= rrp_h(rrp_asset('assets/css/sipaw.css', true)) ?>" />
<link rel="stylesheet" href="<?= rrp_h(rrp_asset('assets/css/sipo-app.css', true)) ?>" />
<?php if ($skinFonts): ?><link href="https://fonts.googleapis.com/css2?family=<?= rrp_h($skinFonts) ?>&display=swap" rel="stylesheet" media="print" onload="this.media='all'" /><?php endif; ?>
<script type="speculationrules">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/logout.php*","/dev-tools.php*","/account-delete.php*","/api/*","/cron/*","/admin/*"]}}]},"eagerness":"conservative"}]}</script>
<link rel="stylesheet" href="<?= rrp_h(rrp_asset('assets/css/skins.css', true)) ?>" />
<link rel="stylesheet" href="<?= rrp_h(rrp_asset('assets/css/pet-theme.css', true)) ?>" />
<link rel="stylesheet" href="<?= rrp_h(rrp_asset('assets/css/sipaw-ui.css', true)) ?>" />
<meta name="rrp-sw" content="<?= rrp_h(rrp_asset('sw.js')) ?>" />
<meta name="rrp-push-vapid" content="<?= rrp_h(rrp_asset('api/push-vapid.php')) ?>" />
<meta name="rrp-push-subscribe" content="<?= rrp_h(rrp_asset('api/push-subscribe.php')) ?>" />
<title><?= rrp_h($title) ?></title>
<meta property="og:title" content="<?= rrp_h($title) ?>" />
<meta property="og:site_name" content="SIPAW" />
<?= $extra ?>
</head>
<body class="<?= rrp_h($bodyClass) ?>">
<?php
    rrp_svg_sprite();
}

/**
 * Inline SVG icon + pet sprite from the exact siPaw prototype.
 */
function rrp_svg_sprite(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $path = dirname(__DIR__) . '/assets/img/sipaw-sprite.svg';
    if (!is_readable($path)) {
        return;
    }
    $svg = file_get_contents($path);
    if ($svg === false) {
        return;
    }
    // Keep hidden; symbols referenced via <use href="#…">
    echo $svg . "\n";
}

/**
 * @param array{nav?:string|false,unread?:int,lost_active?:bool,class?:string} $opts
 */
function rrp_app_start(array $opts = []): void
{
    $nav = $opts['nav'] ?? false;
    $class = trim('app ' . (string) ($opts['class'] ?? ''));
    $mainClass = 'app-main' . ($nav ? ' has-tab' : '');
    echo '<div class="' . rrp_h($class) . '">' . "\n";
    if (!empty($opts['auth'])) {
        rrp_auth_aside();
    }
    echo '<div class="' . rrp_h($mainClass) . '">' . "\n";
}

/** Brand panel beside the sign-in card on computers (hidden on phones). */
function rrp_auth_aside(): void
{
    ?>
<aside class="auth-aside" aria-hidden="true">
  <img class="auth-logo" src="<?= rrp_h(rrp_asset('assets/img/logos/sipaw-wordmark-transparent-white.svg', true)) ?>" alt="" width="120" height="71" style="filter:brightness(0) invert(1)" />
  <img class="auth-mascot" src="<?= rrp_h(rrp_asset('assets/mascot/v2/happy-l.webp')) ?>" alt="" width="300" height="300" />
  <div>
    <h2>Your pet's<br />SI companion.</h2>
    <p>SIPO remembers the vaccines, meals, walks and vet notes, so you can just enjoy your pet.</p>
    <ul><li>🩺 Health and routines in one place</li><li>⏰ Reminders before you forget</li><li>🧭 Lost mode that alerts neighbours</li></ul>
  </div>
</aside>
<?php
}

/**
 * @param array{nav?:string|false,unread?:int,lost_active?:bool,scripts?:array,push?:bool} $opts
 */
function rrp_app_end(array $opts = []): void
{
    echo "</div>\n"; // .app-main
    $nav = $opts['nav'] ?? false;
    if ($nav) {
        rrp_sipo_fab((string) $nav);
        rrp_side_menu((string) $nav, (int) ($opts['unread'] ?? 0), !empty($opts['lost_active']));
        rrp_install_sheet();
    }
    echo "</div>\n"; // .app
    rrp_layout_foot($opts);
}

/** Add to Home Screen ask (assets/js/install.js decides when/if it shows). */
function rrp_install_sheet(): void
{
    if (function_exists('rrp_is_ios_app') && rrp_is_ios_app()) {
        return; // they already installed the app
    }
    ?>
<div class="a2hs" id="a2hs" role="dialog" aria-labelledby="a2hsText" hidden>
  <img src="<?= rrp_h(rrp_asset('assets/icons/icon-192.png', true)) ?>" alt="" width="44" height="44" />
  <div>
    <p id="a2hsText">Add SIPAW to your Home Screen so SIPO can reach you.</p>
    <p class="a2hs-steps" hidden>Tap <svg class="a2hs-share" viewBox="0 0 24 24" aria-label="Share"><path d="M12 3v12M7 8l5-5 5 5M5 12v8h14v-8" fill="none" stroke="currentColor" stroke-width="1.8"/></svg> Share, then <b>Add to Home Screen</b>.</p>
    <div class="a2hs-actions">
      <button type="button" class="btn primary" data-a2hs-add>Add</button>
      <button type="button" class="btn outline" data-a2hs-later>Not now</button>
    </div>
  </div>
</div>
<?php
}

/** Floating SIPO button on every app page except the chat itself: one tap to ask SIPO. */
/** Page → what "Ask SIPO" should explain (si-chat.php?ask=…). */
const RRP_SIPO_ASK_TOPICS = [
    'home' => 'Give me a quick summary of today for my pet: anything due, anything to watch.',
    'health' => 'Explain my pet’s Health page: the status, anything out of range, and what I should do next.',
    'daily' => 'Explain my pet’s Daily page: bathroom pattern, walks and anything unusual.',
    'routines' => 'Walk me through my pet’s routines: what is overdue or due soon, and what to do first.',
    'finance' => 'Explain my pet spending: this month vs usual, the biggest costs, and ways to plan.',
    'lost' => 'Explain how Lost mode works and what I should do right now.',
    'social' => 'What can I do on the Pack board, and what would be a nice post for my pet?',
];

function rrp_sipo_ask_topic_for_page(): ?string
{
    $map = ['dashboard.php' => 'home', 'care.php' => 'health', 'daily.php' => 'daily', 'routines.php' => 'routines',
        'finance.php' => 'finance', 'lost.php' => 'lost', 'forum.php' => 'social'];
    return $map[basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''))] ?? null;
}

/**
 * SIPO dressed for each part of SIPAW (full body, assets/mascot/roles/<role>.webp): the menu icons and the floating
 * button of that page. SIPO chat keeps the moving SIPO.
 */
const RRP_SIPO_ROLES = [
    'dashboard.php' => 'home', 'care.php' => 'doctor', 'health-care.php' => 'doctor', 'health.php' => 'doctor',
    'routines.php' => 'plain', 'daily.php' => 'plain', 'walk.php' => 'plain', 'wellness.php' => 'doctor',
    'lost.php' => 'police', 'lost-alert.php' => 'police', 'finance.php' => 'accountant',
    'billing.php' => 'coin', 'plus.php' => 'coin', 'invoice.php' => 'coin', 'rewards.php' => 'coin',
    'settings.php' => 'helmet', 'account.php' => 'helmet', 'area.php' => 'helmet', 'alerts.php' => 'helmet', 'support.php' => 'helmet',
    'tour.php' => 'waiter', 'forum.php' => 'plain',
];

function rrp_sipo_role(?string $page = null): ?string
{
    $page = basename(strtok((string) ($page ?? ($_SERVER['SCRIPT_NAME'] ?? '')), '?') ?: '');
    return RRP_SIPO_ROLES[$page] ?? null;
}

function rrp_sipo_role_url(string $role): string
{
    return rrp_asset('assets/mascot/roles/' . $role . '.webp', true);
}

function rrp_sipo_fab(string $active): void
{
    if ($active === 'chat') {
        return;
    }
    $topic = rrp_sipo_ask_topic_for_page();
    $href = 'si-chat.php' . ($topic ? '?ask=' . $topic : '');
    $me = rrp_current_owner();
    if ($me && rrp_access_expired($me)) {
        $href = 'billing.php?trial=ended'; // after the trial, Ask SIPO only opens the Billing page
    }
    $mascot = rrp_asset('assets/mascot/sipo-head.webp', true); // always SIPO's face
    echo '<a class="sipo-fab is-head" href="' . rrp_h($href) . '" aria-label="Ask SIPO about this page"><img src="' . rrp_h($mascot) . '" alt="" width="40" height="40" /><span>Ask SIPO</span></a>' . "\n";
}

/**
 * Left hamburger menu: SIPO first, then every area of the app; admin tools for super owners.
 */
function rrp_side_menu(string $active, int $unread, bool $lostActive): void
{
    $owner = rrp_current_owner();
    $isSuper = $owner && rrp_is_super_owner($owner);
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $items = [
        ['dashboard.php', 'Dashboard', 'Today at a glance', 'i-home'],
        ['si-chat.php', 'SIPO', 'Ask or tell SIPO anything', null],
        ['care.php', 'Health', 'Dashboard, charts, labs, food', 'i-heart'],
        ['routines.php', 'Routines', 'What is scheduled and due', 'i-routine'],
        ['lost.php', $lostActive ? 'Lost mode is on' : 'Lost pet', $lostActive ? 'Open the search' : 'How it works, one tap to start', 'i-lost'],
        ['finance.php', 'Expenses', 'What you spend on your pets', 'i-doc'],
        ['billing.php', 'Billing', 'Plan, card, payments and receipts', 'i-card'],
        ['settings.php', 'Settings', 'Profile, password, account', 'i-gear'],
        ['tour.php', 'Take the tour', 'See what SIPAW can do. Nothing is changed.', 'i-play'],
    ];
    if (rrp_social_enabled()) {
        array_splice($items, 4, 0, [['forum.php', 'Pack', 'Posts from pets near and far', 'i-social']]);
    }
    // Trial ended and no Plus: parts that need Plus open the Billing page instead (and say so); Billing shows the state.
    $acc = $owner ? rrp_access($owner) : null;
    if ($acc && $acc['state'] === 'expired') {
        foreach ($items as &$it) {
            if ($it[0] === 'billing.php') {
                $it[2] = 'Trial ended: subscribe here';
            } elseif (!rrp_access_href_allowed($it[0])) {
                $it[0] = 'billing.php?trial=ended';
                $it[2] = 'Subscribe to Plus to unlock';
            }
        }
        unset($it);
    } elseif ($acc && $acc['state'] === 'trial') {
        foreach ($items as &$it) {
            if ($it[0] === 'billing.php') {
                $it[2] = 'Trial: ' . (int) $acc['days_left'] . ($acc['days_left'] === 1 ? ' day left' : ' days left');
            }
        }
        unset($it);
    }
    $mascot = rrp_asset('assets/mascot/v2/idle-s.webp');
    ?>
<button type="button" class="menu-btn" id="menuBtn" aria-label="Menu" aria-controls="sideMenu" aria-expanded="false">
  <span></span><span></span><span></span>
</button>
<div class="side-backdrop" id="sideBackdrop" hidden></div>
<nav class="side-menu" id="sideMenu" aria-label="Menu" data-csrf="<?= rrp_h(rrp_csrf_token()) ?>" hidden>
  <div class="side-head"><?php rrp_logo_endorsed(); ?><button type="button" class="iconbtn" data-menu-close aria-label="Close menu">×</button></div>
  <?php if ($acc && $acc['state'] === 'trial' && $acc['days_left'] !== null): $tl = max(0, (int) $acc['days_left']); $tt = max(1, rrp_trial_days_default()); ?>
    <a class="side-trial" href="billing.php"><b>🎁 Free trial: <?= $tl ?> <?= $tl === 1 ? 'day' : 'days' ?> left</b><small>Everything is on. Plus keeps it going after.</small><i aria-hidden="true"><span style="width:<?= (int) round(100 * min($tt, max(0, $tt - $tl)) / $tt) ?>%"></span></i></a>
  <?php elseif ($acc && $acc['state'] === 'expired'): ?>
    <a class="side-trial is-ended" href="billing.php?trial=ended"><b>Your free trial has ended</b><small>Subscribe to keep SIPO and your pet’s care going</small></a>
  <?php endif; ?>
  <?php if ($owner): $sw = rrp_vm_pet_switcher($owner); ?>
    <div class="side-pets" id="sidePets">
      <p class="label">My pet</p>
      <?php $curId = (int) ($sw['current']['id'] ?? 0);
      $curPet = null;
      $others = [];
      foreach ($sw['pets'] as $p) {
          if ((int) $p['id'] === $curId) {
              $curPet = $p;
          } else {
              $others[] = $p;
          }
      } ?>
      <?php if ($curPet): ?>
        <details class="side-pet-drop">
          <summary class="side-pet" aria-current="true">
            <?php rrp_pet_avatar($curPet); ?><span><b data-pet-name="<?= (int) $curPet['id'] ?>"><?= rrp_h($curPet['name']) ?></b><small>Showing now · tap to change</small></span>
            <svg class="side-pet-chev" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
          </summary>
          <div class="side-pet-list">
            <?php foreach ($others as $p): ?>
              <button type="button" class="side-pet" data-menu-pet="<?= (int) $p['id'] ?>">
                <?php rrp_pet_avatar($p); ?><span><b data-pet-name="<?= (int) $p['id'] ?>"><?= rrp_h($p['name']) ?></b><small><?= rrp_h($p['kind']) ?></small></span>
              </button>
            <?php endforeach; ?>
            <?php if ($sw['can_add']): ?>
              <a class="side-pet is-add" href="si-chat.php?new=1"><span class="pet-avatar is-add" aria-hidden="true">+</span><span><b>Add a pet</b><small>SIPO sets it up with you</small></span></a>
            <?php endif; ?>
          </div>
        </details>
      <?php else: ?>
        <a class="side-pet is-add" href="si-chat.php?new=1"><span class="pet-avatar is-add" aria-hidden="true">+</span><span><b>Add your pet</b><small>SIPO sets it up with you</small></span></a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <ul role="list">
    <?php foreach ($items as [$href, $label, $sub, $icon]): $cur = $page === $href; ?>
      <li><a href="<?= rrp_h($href) ?>" class="<?= $href === 'si-chat.php' ? 'is-sipo ' : '' ?><?= $href === 'lost.php' ? 'is-lost ' : '' ?>"<?= $cur ? ' aria-current="page"' : '' ?>>
        <?php $role = rrp_sipo_role($href); if ($icon === null): ?><img src="<?= rrp_h($mascot) ?>" alt="" width="36" height="36" /><?php elseif ($role): ?><img class="side-role" src="<?= rrp_h(rrp_sipo_role_url($role)) ?>" alt="" width="40" height="40" loading="lazy" /><?php else: ?><svg aria-hidden="true"><use href="#<?= rrp_h($icon) ?>"/></svg><?php endif; ?>
        <span><b><?= rrp_h($label) ?></b><small><?= rrp_h($sub) ?></small></span>
      </a></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($isSuper): ?>
    <div class="side-admin">
      <p class="label">Admin</p>
      <a href="<?= rrp_h(rrp_asset('admin/')) ?>">Admin panel</a>
      <form method="post" action="dev-tools.php" data-confirm="Add sample pets, routines, labs, walks, spending and posts to YOUR account?">
        <input type="hidden" name="csrf" value="<?= rrp_h(rrp_csrf_token()) ?>" /><input type="hidden" name="act" value="sample" />
        <button type="submit">🧪 Fill sample data</button></form>
      <form method="post" action="dev-tools.php" data-confirm="Remove all sample pets (Rocky, Mochi) and their data? Your real pets stay.">
        <input type="hidden" name="csrf" value="<?= rrp_h(rrp_csrf_token()) ?>" /><input type="hidden" name="act" value="remove_samples" />
        <button type="submit">🧽 Remove sample pets</button></form>
      <details class="side-danger">
        <summary>⚠ Delete this account's data</summary>
        <form method="post" action="dev-tools.php">
          <p class="meta">Testing only. This removes ALL pets, chats, SIPO memory, reminders and expenses on THIS account and cannot be undone. It is not the tour (Take the tour changes nothing).</p>
          <input type="hidden" name="csrf" value="<?= rrp_h(rrp_csrf_token()) ?>" /><input type="hidden" name="act" value="reset" />
          <input type="text" name="confirm_text" placeholder="Type DELETE to confirm" autocomplete="off" autocapitalize="characters" required pattern="DELETE" aria-label="Type DELETE to confirm" />
          <button type="submit">Delete everything</button>
        </form>
      </details>
    </div>
  <?php endif; ?>
</nav>
<?php
}

/**
 * Pages no longer show a pet picker: the pet is chosen once, in the side menu under
 * Settings (My pets), and every page follows it. Kept as a no-op so old callers stay valid.
 */
function rrp_pet_switcher(array $switcher, ?array $showing = null): void
{
}

function rrp_pet_avatar(?array $pet): void
{
    if ($pet && !empty($pet['avatar'])) {
        echo '<img class="pet-avatar" src="' . rrp_h($pet['avatar']) . '" alt="" width="36" height="36" loading="lazy" />';
        return;
    }
    $initial = $pet['initial'] ?? '+';
    echo '<span class="pet-avatar" aria-hidden="true">' . rrp_h($initial) . '</span>';
}

function rrp_logo_endorsed(string $class = ''): void
{
    $cls = trim('logo-endorsed ' . $class);
    $dark = rrp_asset('assets/img/logos/sipaw-wordmark-endorsed-on-black.svg', true);
    $light = rrp_asset('assets/img/logos/sipaw-wordmark-endorsed-transparent-black.svg', true);
    echo '<img class="' . rrp_h($cls . ' on-dark') . '" src="' . rrp_h($dark) . '" alt="SI^PAW by NAKILAB" width="210" height="154" />';
    echo '<img class="' . rrp_h($cls . ' on-light') . '" src="' . rrp_h($light) . '" alt="SI^PAW by NAKILAB" width="210" height="154" />';
}

function rrp_logo_wordmark(string $class = ''): void
{
    $cls = trim('logo-word wordmark ' . $class);
    $dark = rrp_asset('assets/img/logos/sipaw-wordmark-transparent-white.svg', true);
    $light = rrp_asset('assets/img/logos/sipaw-wordmark-transparent-black.svg', true);
    echo '<img class="' . rrp_h($cls . ' on-dark') . '" src="' . rrp_h($dark) . '" alt="SI^PAW" width="92" height="54" />';
    echo '<img class="' . rrp_h($cls . ' on-light') . '" src="' . rrp_h($light) . '" alt="SI^PAW" width="92" height="54" />';
}

function rrp_logo_tile(string $class = ''): void
{
    $cls = trim('logo-tile ' . $class);
    $src = rrp_asset('assets/img/logos/sipaw-symbol-on-black.svg', true);
    echo '<img class="' . rrp_h($cls) . '" src="' . rrp_h($src) . '" alt="SI element tile" width="104" height="104" />';
}

function rrp_owner_nav_context(int $ownerId): array
{
    $unread = 0;
    $lostActive = false;
    try {
        $unread = rrp_notifications_unread_count($ownerId);
        $open = rrp_lost_for_owner($ownerId);
        foreach ($open as $la) {
            if (($la['status'] ?? '') === 'open') {
                $lostActive = true;
                break;
            }
        }
    } catch (Throwable $e) {
        // layout should not crash pages if DB is mid-migrate
    }
    return ['unread' => $unread, 'lost_active' => $lostActive];
}

function rrp_layout_foot(array $opts = []): void
{
    $scripts = $opts['scripts'] ?? [];
    $includePush = $opts['push'] ?? true;
    ?>
<?php if ($includePush): ?>
<script src="<?= rrp_h(rrp_asset('assets/js/push.js', true)) ?>" defer></script>
<?php endif; ?>
<script src="<?= rrp_h(rrp_asset('assets/js/app.js', true)) ?>" defer></script>
<script src="<?= rrp_h(rrp_asset('assets/js/pet-switcher.js', true)) ?>" defer></script>
<script src="<?= rrp_h(rrp_asset('assets/js/install.js', true)) ?>" defer></script>
<script src="<?= rrp_h(rrp_asset('assets/js/menu.js', true)) ?>" defer></script>
<script>(function(){var m=document.querySelector('.app-main');if(!m)return;function f(){document.body.classList.toggle('is-scrolled',m.scrollTop>24);}m.addEventListener('scroll',f,{passive:true});f();})();</script>
<script src="<?= rrp_h(rrp_asset('assets/js/photo-crop.js', true)) ?>" defer></script>
<script src="<?= rrp_h(rrp_asset('assets/js/bell.js', true)) ?>" defer></script>
<script src="<?= rrp_h(rrp_asset('assets/js/error-report.js', true)) ?>" defer></script>
<div class="paw-load" id="pawLoad" hidden role="status" aria-live="polite"><?php rrp_paw_trail(); ?><span>SIPO is fetching it…</span></div>
<script src="<?= rrp_h(rrp_asset('assets/js/paw-loader.js', true)) ?>" defer></script>
<?php foreach ($scripts as $src): ?>
<script src="<?= rrp_h(str_starts_with($src, 'http') || str_starts_with($src, '//') ? $src : rrp_asset($src, true)) ?>"<?= str_contains($src, 'cdn') && !str_contains($src, 'squarecdn') ? ' crossorigin="anonymous"' : '' ?>></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

function rrp_flash_get(): ?array
{
    rrp_start_session();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function rrp_flash_set(string $type, string $message): void
{
    rrp_start_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function rrp_render_flash(): void
{
    $flash = rrp_flash_get();
    if (!$flash) {
        return;
    }
    $cls = $flash['type'] === 'error' ? 'flash flash-error' : 'flash flash-ok';
    echo '<div class="' . $cls . '" role="status">' . rrp_h($flash['message']) . '</div>';
}

/** Six paw prints that appear one after another: the loading sign everywhere (still for reduced motion). */
function rrp_paw_trail(string $class = ''): void
{
    $paw = '<ellipse cx="0" cy="8" rx="11" ry="9"/><circle cx="-11" cy="-5" r="4.5"/><circle cx="-4" cy="-11" r="4.5"/><circle cx="5" cy="-11" r="4.5"/><circle cx="12" cy="-5" r="4.5"/>';
    $steps = [[30, 140, -30], [75, 110, -20], [115, 128, -5], [155, 90, 10], [195, 105, 20], [232, 60, 30]];
    echo '<svg class="paw-trail ' . rrp_h($class) . '" viewBox="0 0 260 170" aria-hidden="true"><g>';
    foreach ($steps as $i => [$x, $y, $r]) {
        echo '<g class="pw pw' . ($i + 1) . '" transform="translate(' . $x . ' ' . $y . ') rotate(' . $r . ')">' . $paw . '</g>';
    }
    echo '</g></svg>';
}
