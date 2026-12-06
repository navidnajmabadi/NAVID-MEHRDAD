<?php
declare(strict_types=1);

/**
 * One look for every page: big orange title, the pet's name and photo (a "+" to add one when empty), white cards, line icons.
 * Used by Today, Health, Routines, Expenses and Lost pet; other pages pick up the same colours from assets/css/sipaw-ui.css.
 */

/** Line icons (24x24, 1.9 stroke, currentColor). Colour comes from the class: .ic-orange .ic-blue .ic-green .ic-red .ic-ink. */
const RRP_UI_ICONS = [
    'scale' => '<rect x="4" y="3.5" width="16" height="17" rx="4.5"/><path d="M8.2 9.2a5 4.2 0 0 1 7.6 0"/><path d="M12 9.4l1.5 1.8"/>',
    'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="3.5"/><path d="M8 3v4M16 3v4M3.5 10.2h17"/><circle cx="12" cy="15.4" r="1.7" fill="currentColor" stroke="none"/><circle cx="9.3" cy="13.4" r=".8" fill="currentColor" stroke="none"/><circle cx="14.7" cy="13.4" r=".8" fill="currentColor" stroke="none"/>',
    'syringe' => '<g transform="rotate(45 12 12)"><path d="M9 2.5h6M12 2.5v3.5M7.8 6h8.4"/><rect x="9.5" y="6" width="5" height="10" rx="1.2" fill="currentColor" fill-opacity=".16"/><path d="M9.5 9.2h2M9.5 11.6h2M9.5 14h2M12 16v5.5"/></g>',
    'stethoscope' => '<path d="M6 3.5v5.5a4 4 0 0 0 8 0V3.5"/><path d="M10 13v2.5a4.5 4.5 0 0 0 9 0v-1.7"/><circle cx="19" cy="12" r="2"/>',
    'receipt' => '<path d="M6 3.5h12v17l-2.2-1.5L13.6 20.5 12 19l-1.6 1.5L8.2 19 6 20.5z"/><path d="M9.2 8.5h5.6M9.2 12h5.6M9.2 15.3h3"/>',
    'sunbowl' => '<path d="M12 3v1.8M6 5.5l1.2 1.2M18 5.5l-1.2 1.2M3.5 10.5h1.8M18.7 10.5h1.8"/><path d="M4.5 13h15a7.5 6 0 0 1-15 0z"/><path d="M8.5 13a3.5 3.5 0 0 1 7 0"/>',
    'plate' => '<circle cx="12" cy="12" r="5.6"/><circle cx="12" cy="12" r="2.8"/><path d="M3.8 4.5v5.2a1.6 1.6 0 0 0 3.2 0V4.5M5.4 9.7v9.8M20.2 4.5c-1.8 1.4-2.4 4-1.8 6.2h1.8v8.8"/>',
    'moon' => '<path d="M20 14.6A8.2 8.2 0 1 1 9.4 4a6.6 6.6 0 0 0 10.6 10.6z"/><path d="M17 4v3M15.5 5.5h3"/>',
    'walk' => '<circle cx="13.2" cy="4.4" r="1.9"/><path d="M12.4 8.2l-3.1 3 1.1 4.1-2.6 5M12.4 8.2l2.9 3 2.3 1M10.4 15.3l3.4 1.6.6 4.4"/>',
    'shield' => '<path d="M12 3.2l7.5 2.6v6.2c0 4.4-3.1 7.4-7.5 8.9-4.4-1.5-7.5-4.5-7.5-8.9V5.8z"/><ellipse cx="12" cy="14" rx="2.3" ry="1.8" fill="currentColor" stroke="none"/><circle cx="9.3" cy="11.2" r=".95" fill="currentColor" stroke="none"/><circle cx="11.2" cy="9.7" r=".95" fill="currentColor" stroke="none"/><circle cx="13.1" cy="9.7" r=".95" fill="currentColor" stroke="none"/><circle cx="14.9" cy="11.2" r=".95" fill="currentColor" stroke="none"/>',
    'drop' => '<path d="M12 3.4c3.6 4.2 5.6 7 5.6 10a5.6 5.6 0 0 1-11.2 0c0-3 2-5.8 5.6-10z"/><path d="M9.6 14.2a2.4 2.4 0 0 0 2.2 2.2"/>',
    'pee' => '<path d="M8.6 3.8c1.8 2.1 2.8 3.6 2.8 5.2a2.8 2.8 0 0 1-5.6 0c0-1.6 1-3.1 2.8-5.2z"/><circle cx="16.2" cy="8.4" r="1.1"/><circle cx="14" cy="14.4" r="1.1"/><circle cx="18.4" cy="14" r="1.1"/><circle cx="9.6" cy="17.6" r="1.1"/>',
    'poop' => '<path d="M6.8 19.5h10.4a3.2 3.2 0 0 0 .6-6.3 3 3 0 0 0-2.7-4.6 3.2 3.2 0 0 0-3.6-5 3 3 0 0 0-1.4 4.2 3.4 3.4 0 0 0-3.6 4.2 3.7 3.7 0 0 0 .3 7.5z"/><circle cx="10.2" cy="14.2" r=".8" fill="currentColor" stroke="none"/><circle cx="13.8" cy="14.2" r=".8" fill="currentColor" stroke="none"/>',
    'pill' => '<rect x="2.8" y="8.8" width="18.4" height="6.4" rx="3.2" transform="rotate(-45 12 12)"/><path d="M9.6 9.6l4.8 4.8"/>',
    'bowl' => '<path d="M3.5 12.5h17a8.5 6.5 0 0 1-17 0z"/><path d="M6.5 12.5c.6-3 3-4.8 5.5-4.8s4.9 1.8 5.5 4.8M9 5.5h.01M12.2 4.4h.01M15 5.6h.01"/>',
    'wallet' => '<path d="M4 7.8A2.8 2.8 0 0 1 6.8 5H18v3"/><path d="M4 7.8V17a2.2 2.2 0 0 0 2.2 2.2h12.6a1.2 1.2 0 0 0 1.2-1.2V9H6.8A2.8 2.8 0 0 1 4 7.8z"/><circle cx="16.2" cy="14" r="1.3" fill="currentColor" stroke="none"/>',
    'scissors' => '<circle cx="6" cy="7" r="2.6"/><circle cx="6" cy="17" r="2.6"/><path d="M8.2 8.5l11.8 8.6M8.2 15.5L20 6.9"/>',
    'pin' => '<path d="M12 21s6.5-5.6 6.5-11a6.5 6.5 0 0 0-13 0c0 5.4 6.5 11 6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
    'doc' => '<path d="M6.5 3.5h7.8l4.2 4.2v12.8h-12z"/><path d="M14 3.8v4.4h4.4M9 12.4h6M9 15.6h6"/>',
    'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.2M12 7.6h.01"/>',
    'bulb' => '<path d="M9.2 17.6h5.6M10.2 20.5h3.6M12 3.5a6 6 0 0 0-3.6 10.8c.7.5 1.2 1.3 1.2 2.2h4.8c0-.9.5-1.7 1.2-2.2A6 6 0 0 0 12 3.5z"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="M8.2 12.4l2.7 2.7 5-5.6"/>',
    'camera' => '<path d="M4 8.2h3.2l1.6-2.4h6.4l1.6 2.4H20v11H4z"/><circle cx="12" cy="13.4" r="3.5"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'back' => '<path d="M15 5l-7 7 7 7"/>',
    'chat' => '<path d="M4 5.5h16v10.5H10l-4.5 3.5V16H4z"/>',
    'paw' => '<ellipse cx="12" cy="15.2" rx="4.2" ry="3.4"/><circle cx="6.4" cy="10.4" r="1.7"/><circle cx="10.2" cy="6.6" r="1.7"/><circle cx="13.8" cy="6.6" r="1.7"/><circle cx="17.6" cy="10.4" r="1.7"/>',
    'brush' => '<path d="M14.5 4.5l5 5-7.6 7.6-5-5z"/><path d="M6.9 12.1L4 20l7.9-2.9"/>',
    'bell' => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15z"/><path d="M10 20.5h4"/>',
    'alert' => '<path d="M12 4.2l8.6 15.3H3.4z"/><path d="M12 10.2v4.4M12 17.3h.01"/>',
    'sick' => '<circle cx="12" cy="12" r="8.6"/><path d="M8.4 9.6l2.2 1.2-2.2 1.2M15.6 9.6l-2.2 1.2 2.2 1.2M8.8 16.4c1.8-1.6 4.6-1.6 6.4 0"/>',
    'bath' => '<path d="M3.8 11.8h16.4v2.6a4.6 4.6 0 0 1-4.6 4.6H8.4a4.6 4.6 0 0 1-4.6-4.6z"/><path d="M6.4 11.8V6.6a2.4 2.4 0 0 1 4.5-1.2M7.2 19l-1 2M16.8 19l1 2"/>',
    'heart' => '<path d="M12 20s-7.5-4.5-7.5-10A4.3 4.3 0 0 1 12 7.6 4.3 4.3 0 0 1 19.5 10c0 5.5-7.5 10-7.5 10z"/>',
];

/** Inline line icon. $color: orange | blue | green | red | ink (default orange). */
function rrp_ui_icon(string $name, string $color = 'orange', int $size = 28): string
{
    $body = RRP_UI_ICONS[$name] ?? RRP_UI_ICONS['paw'];
    return '<svg class="ui-ic ic-' . rrp_h($color) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/**
 * The pet's round photo. With no photo: a dashed circle with a "+" that opens the photo sheet on Today.
 * @param array<string,mixed> $pet
 */
function rrp_ui_avatar(array $pet, string $size = 'lg', ?string $extraAttrs = null): string
{
    $name = (string) ($pet['name'] ?? 'your pet');
    $cls = 'ui-avatar is-' . $size;
    if (!empty($pet['image_path'])) {
        $inner = '<img src="' . rrp_h((string) $pet['image_path']) . '" alt="" onerror="this.onerror=null;this.src=\'' . rrp_h(rrp_asset('assets/mascot/sipo-head.webp', true)) . '\'" />';
        $label = 'Change ' . $name . '’s photo';
    } else {
        $cls .= ' is-empty';
        $inner = '<span class="ui-avatar-plus">' . rrp_ui_icon('plus', 'orange', 30) . '</span><span class="ui-avatar-add">Add photo</span>';
        $label = 'Add a photo of ' . $name;
    }
    if ($extraAttrs !== null) { // Today: a button that opens the photo sheet
        return '<button type="button" class="' . $cls . '" ' . $extraAttrs . ' aria-label="' . rrp_h($label) . '">' . $inner . '</button>';
    }
    return '<a class="' . $cls . '" href="dashboard.php?pet=' . (int) ($pet['id'] ?? 0) . '&amp;photo=1" aria-label="' . rrp_h($label) . '">' . $inner . '</a>';
}

/**
 * Page title block: optional round back button, big orange title, the pet's name, the pet's photo.
 * @param array<string,mixed>|null $pet
 */
function rrp_ui_head(string $title, ?array $pet, array $opts = []): void
{
    // layout: center (Health: title, name, big photo under), center-plain (Lost: no photo), inline (Routines: small photo beside the name),
    // left (Expenses: photo left, title and name right), today (Today: date, then the name with a small photo after it)
    $layout = (string) ($opts['layout'] ?? 'center');
    $sub = (string) ($opts['sub'] ?? ($pet['name'] ?? ''));
    $attrs = $opts['avatar_attrs'] ?? null;
    echo '<header class="pg-head is-' . rrp_h($layout) . '">';
    if ($layout === 'left' && $pet) {
        echo rrp_ui_avatar($pet, 'md', $attrs);
    }
    echo '<div class="pg-head-txt"><h1 class="pg-title">' . rrp_h($title) . '</h1>';
    if (!empty($opts['date'])) {
        echo '<p class="pg-date">' . rrp_h((string) $opts['date']) . '</p>';
    }
    if ($layout === 'inline' || $layout === 'today') {
        echo '<div class="pg-pet-row">' . ($layout === 'inline' && $pet ? rrp_ui_avatar($pet, 'sm', $attrs) : '') . '<p class="pg-pet">' . rrp_h($sub) . '</p>' . ($layout === 'today' && $pet ? rrp_ui_avatar($pet, 'sm', $attrs) : '') . '</div>';
    } elseif ($sub !== '') {
        echo '<p class="pg-pet">' . rrp_h($sub) . '</p>';
    }
    echo '</div>';
    if ($layout === 'center' && $pet) {
        echo rrp_ui_avatar($pet, 'lg', $attrs);
    }
    echo '</header>' . "\n";
}

/** A card row: tinted icon tile, bold title, grey detail, optional right side (HTML, already escaped). */
function rrp_ui_row(string $icon, string $title, string $detail = '', string $color = 'orange', string $right = '', ?string $href = null): string
{
    $tag = $href !== null ? 'a' : 'div';
    $attr = $href !== null ? ' href="' . rrp_h($href) . '"' : '';
    return '<' . $tag . $attr . ' class="ui-row"><span class="ui-tile t-' . rrp_h($color) . '">' . rrp_ui_icon($icon, $color, 26) . '</span>'
        . '<span class="ui-row-txt"><b>' . rrp_h($title) . '</b>' . ($detail !== '' ? '<small>' . rrp_h($detail) . '</small>' : '') . '</span>'
        . ($right !== '' ? '<span class="ui-row-end">' . $right . '</span>' : '') . '</' . $tag . '>';
}

/** Pick a line icon for a reminder or routine title. */
function rrp_ui_icon_for_title(string $title): string
{
    $t = mb_strtolower($title);
    foreach (['vaccin' => 'syringe', 'rabies' => 'syringe', 'nail' => 'scissors', 'groom' => 'scissors', 'teeth' => 'brush', 'brush' => 'brush', 'flea' => 'shield', 'tick' => 'shield',
        'worm' => 'shield', 'vet' => 'stethoscope', 'check' => 'stethoscope', 'walk' => 'walk', 'food' => 'plate', 'meal' => 'plate', 'med' => 'pill', 'pill' => 'pill', 'water' => 'drop', 'weigh' => 'scale'] as $k => $i) {
        if (str_contains($t, $k)) { return $i; }
    }
    return 'bell';
}

/**
 * A quick-log chip. With nothing logged today a tap logs one. Once something is logged, a tap turns the
 * chip into a tiny "− N +" editor in place (the count can go back to 0). Both buttons post the same form;
 * "−" adds undo=1, "+" adds stay=1 (the page reopens the editor after saving). $hidden carries the form's own fields (csrf, action, pet, kind).
 */
function rrp_ui_quick_chip(string $hidden, string $kind, string $icon, string $label, int $n): string
{
    static $js = false;
    $id = 'q-' . preg_replace('/[^a-z]/', '', $kind);
    $ico = rrp_ui_icon($icon, $n ? 'blue' : 'ink', 19);
    $out = '<form method="post" class="qchip" id="' . $id . '">' . $hidden;
    if ($n <= 0) {
        $out .= '<button type="submit" class="ui-chip">' . $ico . rrp_h($label) . '</button>';
    } else {
        $out .= '<button type="button" class="ui-chip is-done" data-qedit aria-label="' . rrp_h($label) . ' ' . $n . ', change">' . $ico . rrp_h($label) . ' ×' . $n . '</button>'
            . '<span class="ui-chip is-done qedit" hidden>'
            . '<button type="submit" name="undo" value="1" aria-label="One less ' . rrp_h($label) . '">−</button>'
            . '<b>' . $ico . $n . '</b>'
            . '<button type="submit" name="stay" value="1" aria-label="One more ' . rrp_h($label) . '">+</button></span>';
    }
    $out .= '</form>';
    if (!$js) {
        $js = true;
        $out .= '<script>(function(){function shut(){document.querySelectorAll(".qchip .qedit:not([hidden])").forEach(function(e){e.hidden=true;e.previousElementSibling.hidden=false;});}'
            . 'function open(f){var b=f&&f.querySelector("[data-qedit]");if(!b)return;shut();b.hidden=true;b.nextElementSibling.hidden=false;}'
            . 'document.addEventListener("click",function(e){var b=e.target.closest("[data-qedit]");if(b){open(b.form);return;}if(!e.target.closest(".qedit"))shut();});'
            . 'if(/^#q-[a-z]+$/.test(location.hash))open(document.querySelector(location.hash));})();</script>';
    }
    return $out;
}
