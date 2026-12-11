<?php
/**
 * ==================================================================
 *  ONE-CLICK SETUP — Akshram Educare
 *  Open http://localhost/<site-folder>/setup.php in the browser.
 *  It creates the database (if missing), every table, demo content
 *  and the default admin account. Safe to re-run: existing data is
 *  never overwritten. After install a lock file is written; delete
 *  config/installed.lock to run it again.
 * ==================================================================
 */
define('SKIP_INSTALL_CHECK', true);
require_once __DIR__ . '/includes/bootstrap.php';

$lock   = ROOT . '/config/installed.lock';
$log    = [];
$errors = [];
$admin  = null;
$already = is_file($lock) && !isset($_GET['repair']);

function step($ok, $msg)
{
    global $log;
    $log[] = [$ok, $msg];
}

/** "@+12" => today + 12 days, "@-3" => 3 days ago */
function seed_value($v)
{
    if (is_string($v) && preg_match('/^@([+-]\d+)$/', $v, $m)) return date('Y-m-d', strtotime($m[1] . ' days'));
    if (is_bool($v)) return $v ? 1 : 0;
    return $v;
}

if (!$already) {
    // 1. Database
    try {
        $server = db(false);
        step(true, 'Connected to MySQL server at <b>' . e(DB_HOST) . '</b> as <b>' . e(DB_USER) . '</b>');
        try {
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            step(true, 'Database <b>' . e(DB_NAME) . '</b> is ready');
        } catch (Throwable $e) {
            step(true, 'Could not create the database automatically (shared hosting?) — using the existing <b>' . e(DB_NAME) . '</b>');
        }
    } catch (Throwable $e) {
        $errors[] = 'Cannot connect to MySQL: ' . e($e->getMessage()) . '. Start MySQL in the XAMPP Control Panel and check <code>config/config.php</code>.';
    }

    if (!$errors && !db()) {
        $errors[] = 'Database <b>' . e(DB_NAME) . '</b> does not exist and could not be created. Create it in phpMyAdmin / hPanel and re-run setup.';
    }

    // 2. Tables
    if (!$errors) {
        $schema = require ROOT . '/includes/schema.php';
        foreach ($schema as $table => $sql) {
            try {
                db()->exec($sql);
                step(true, 'Table <code>' . $table . '</code> created');
            } catch (Throwable $e) {
                $errors[] = 'Table ' . e($table) . ': ' . e($e->getMessage());
            }
        }
    }

    // 3. Settings + demo content
    if (!$errors) {
        $settingKeys = ['name', 'short_name', 'tagline', 'about_short', 'phone', 'whatsapp', 'email', 'address', 'city', 'state', 'pincode', 'timings', 'map_query',
            'facebook', 'instagram', 'youtube', 'linkedin', 'established', 'stat_schools', 'stat_success', 'stat_states', 'stat_years', 'hero_title', 'hero_sub', 'vision', 'mission', 'story'];
        $ins = db()->prepare('INSERT IGNORE INTO settings (skey, svalue) VALUES (?, ?)');
        $n = 0;
        foreach ($settingKeys as $k) {
            if (isset($SCHOOL[$k]) && !is_array($SCHOOL[$k])) {
                $ins->execute([$k, (string)$SCHOOL[$k]]);
                $n++;
            }
        }
        step(true, "$n site settings saved");

        $seed = json_decode((string)@file_get_contents(ROOT . '/config/seed.json'), true) ?: [];
        foreach ($seed as $table => $rows) {
            if (!is_array($rows) || !$rows) continue;
            try {
                if ((int)db_val("SELECT COUNT(*) FROM `$table`") > 0) {
                    step(true, "Table <code>$table</code> already has data — skipped demo rows");
                    continue;
                }
                foreach ($rows as $row) {
                    db_insert($table, array_map('seed_value', $row));
                }
                step(true, count($rows) . " demo rows added to <code>$table</code>");
            } catch (Throwable $e) {
                $errors[] = 'Seeding ' . e($table) . ': ' . e($e->getMessage());
            }
        }

        // 4. Admin user
        if ((int)db_val('SELECT COUNT(*) FROM admins') === 0) {
            $admin = ['admin', 'Admin@123'];
            db_insert('admins', [
                'name' => 'Administrator',
                'username' => $admin[0],
                'email' => school('email'),
                'password_hash' => password_hash($admin[1], PASSWORD_DEFAULT),
                'role' => 'superadmin',
            ]);
            step(true, 'Default super-admin account created');
        } else {
            step(true, 'Admin account already exists — not changed');
        }
    }

    if (!$errors) {
        @file_put_contents($lock, 'Installed on ' . date('c') . PHP_EOL);
    }
}
$primary = theme('primary', '#1d4ed8');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup · <?= e(school('name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{--p:<?= e($primary) ?>}
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,sans-serif;background:radial-gradient(1200px 600px at 10% -10%,color-mix(in srgb,var(--p) 25%,transparent),transparent),#0b1020;color:#e5e7eb;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px 16px}
.card{width:100%;max-width:760px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:24px;backdrop-filter:blur(12px);box-shadow:0 30px 80px rgba(0,0,0,.45);overflow:hidden}
.head{padding:28px 32px;background:linear-gradient(135deg,var(--p),color-mix(in srgb,var(--p) 40%,#000));display:flex;gap:16px;align-items:center}
.logo{width:56px;height:56px;border-radius:16px;background:rgba(255,255,255,.18);display:grid;place-items:center;font-weight:800;font-size:20px}
h1{margin:0;font-size:22px}.sub{opacity:.85;font-size:14px;margin-top:4px}
.body{padding:28px 32px}
ul{list-style:none;padding:0;margin:0 0 20px;max-height:340px;overflow:auto;border:1px solid rgba(255,255,255,.08);border-radius:14px}
li{padding:9px 14px;border-bottom:1px solid rgba(255,255,255,.06);font-size:14px;display:flex;gap:10px;align-items:center}
li:last-child{border:0}.ok{color:#34d399}.bad{color:#f87171}
code{background:rgba(255,255,255,.08);padding:1px 6px;border-radius:6px;font-size:13px}
.box{border-radius:14px;padding:16px 18px;margin-bottom:18px;font-size:14px;line-height:1.6}
.err{background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.35)}
.win{background:rgba(52,211,153,.1);border:1px solid rgba(52,211,153,.35)}
.cred{display:grid;grid-template-columns:auto 1fr;gap:6px 16px;margin-top:8px}
.btns{display:flex;gap:12px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 20px;border-radius:12px;background:var(--p);color:#fff;text-decoration:none;font-weight:600}
.btn.ghost{background:transparent;border:1px solid rgba(255,255,255,.25)}
.warn{font-size:13px;opacity:.75;margin-top:18px}
</style>
</head>
<body>
<div class="card">
  <div class="head">
    <div class="logo"><?= e(initials(school('name'))) ?></div>
    <div><h1><?= e(school('name')) ?> — Setup</h1><div class="sub">Database: <?= e(DB_NAME) ?> · Host: <?= e(DB_HOST) ?></div></div>
  </div>
  <div class="body">
    <?php if ($already): ?>
      <div class="box win"><i class="bi bi-check-circle-fill ok"></i> This website is already installed. All tables exist.<br>
      To check / create any missing tables again open <a style="color:#fff" href="setup.php?repair=1"><code>setup.php?repair=1</code></a> (existing data is never deleted).</div>
    <?php else: ?>
      <?php if ($errors): ?>
        <div class="box err"><b><i class="bi bi-x-octagon-fill bad"></i> Setup could not finish</b><br><?= implode('<br>', $errors) ?></div>
      <?php else: ?>
        <div class="box win"><b><i class="bi bi-check-circle-fill ok"></i> Installation complete!</b> All <?= count(require ROOT . '/includes/schema.php') ?> tables are ready.
          <?php if ($admin): ?>
            <div class="cred"><span>Admin URL</span><code>/admin/</code><span>Username</span><code><?= e($admin[0]) ?></code><span>Password</span><code><?= e($admin[1]) ?></code></div>
            <div style="margin-top:6px;opacity:.8">Please change the password after first login (Admin → My Profile).</div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <ul>
        <?php foreach ($log as $l): ?><li><i class="bi <?= $l[0] ? 'bi-check2-circle ok' : 'bi-x-circle bad' ?>"></i><span><?= $l[1] ?></span></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="btns">
      <a class="btn" href="index.php"><i class="bi bi-globe2"></i> Open Website</a>
      <a class="btn ghost" href="admin/"><i class="bi bi-speedometer2"></i> Admin Panel</a>
    </div>
    <p class="warn"><i class="bi bi-shield-lock"></i> On a live server, delete or rename <code>setup.php</code> after installation.</p>
  </div>
</div>
</body>
</html>
