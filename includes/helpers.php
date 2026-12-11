<?php
function nav_links()
{
    return [['index.php', 'Home', 'home'], ['about.php', 'About', 'about'], ['services.php', 'Services', 'services'], ['index.php#process', 'Process', 'process'], ['updates.php', 'Board Updates', 'updates'], ['contact.php', 'Contact', 'contact']];
}
function cur($k) { global $PAGE; return isset($PAGE['key']) && $PAGE['key'] === $k ? ' active' : ''; }
function site_list($k)
{
    global $SCHOOL;
    $raw = setting('list_' . $k);
    if ($raw !== '') return parse_list($k, $raw);
    return isset($SCHOOL[$k]) && is_array($SCHOOL[$k]) ? $SCHOOL[$k] : [];
}
function split_words($text, $cls = 'w')
{
    // wraps every word for staggered reveal; *word* = highlighted
    $out = [];
    foreach (preg_split('/\s+/', trim($text)) as $w) {
        $hl = preg_match('/^\*(.+)\*$/', $w, $m);
        $word = e($hl ? $m[1] : $w);
        $out[] = '<span class="' . $cls . '"><span class="' . $cls . '-i' . ($hl ? ' hl' : '') . '">' . $word . '</span></span>';
    }
    return implode(' ', $out);
}
function page_hero($title, $sub, $crumb)
{
    echo '<section class="p-hero"><div class="p-hero-deco" aria-hidden="true"></div><div class="container position-relative">'
        . '<nav class="crumb reveal-up"><a href="' . e(base_url('index.php')) . '">Home</a><span>/</span>' . e($crumb) . '</nav>'
        . '<h1 class="split">' . split_words($title) . '</h1>'
        . ($sub ? '<p class="lead reveal-up">' . e($sub) . '</p>' : '') . '</div></section>';
}

/* ---------- admin-editable lists (stored in settings as one item per line) ---------- */
function list_formats()
{
    return [
        'hero_words' => ['Rotating words in hero', 'One word/phrase per line', 1],
        'tracker'    => ['Hero "application tracker" steps', 'One step per line (last one shows as in-progress)', 1],
        'boards'     => ['Scrolling boards / keywords strip', 'One per line', 1],
        'process'    => ['How-it-works steps', 'icon | title | description   (one step per line)', 3],
        'why'        => ['"Why us" points', 'icon | title | description', 3],
        'readiness'  => ['Readiness checker items', 'item text | weight (number — higher = more important)', 2],
    ];
}
function parse_list($k, $raw)
{
    $f = list_formats();
    $n = isset($f[$k]) ? $f[$k][2] : 1;
    $out = [];
    foreach (preg_split('/\r?\n/', (string)$raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if ($n === 1) { $out[] = $line; continue; }
        $parts = array_map('trim', explode('|', $line));
        $parts = array_pad($parts, $n, '');
        if ($k === 'readiness') $parts[1] = max(1, (int)$parts[1] ?: 5);
        if (($k === 'process' || $k === 'why') && !preg_match('/^bi-[a-z0-9-]+$/', $parts[0])) $parts[0] = 'bi-check2-circle';
        $out[] = array_slice($parts, 0, $n);
    }
    return $out;
}
function list_to_lines($k)
{
    $rows = site_list($k);
    return implode("\n", array_map(function ($r) { return is_array($r) ? implode(' | ', $r) : $r; }, $rows));
}
