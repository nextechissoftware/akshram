<?php
/**
 * Generic CRUD screen for every content module defined in _modules.php
 * manage.php?m=notices                 → list
 * manage.php?m=notices&action=edit     → add
 * manage.php?m=notices&action=edit&id=5→ edit
 */
require_once __DIR__ . '/_init.php';
require_login();

$m = get('m');
if (!isset($MODULES[$m])) redirect(base_url('admin/index.php'));
list($label, $icon, $order, $listCols, $fields) = $MODULES[$m];
$table = $m;
$action = get('action', 'list');
$id = (int)get('id');
$self = 'manage.php?m=' . $m;

/* ---------- delete ---------- */
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $row = db_one("SELECT * FROM `$table` WHERE id=?", [$id]);
    if ($row) {
        db_exec("DELETE FROM `$table` WHERE id=?", [$id]);
        foreach ($fields as $k => $f) {
            if (in_array($f[1], ['image', 'file'], true) && !empty($row[$k]) && strpos($row[$k], 'uploads/') === 0) @unlink(ROOT . '/' . $row[$k]);
        }
        log_action("Deleted $label #$id");
        flash('success', 'Item deleted.');
    }
    redirect($self);
}

/* ---------- bulk delete ---------- */
if ($action === 'bulk' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $ids = array_filter(array_map('intval', isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : []));
    if ($ids) {
        db_exec("DELETE FROM `$table` WHERE id IN (" . implode(',', $ids) . ')');
        log_action('Bulk deleted ' . count($ids) . " $label");
        flash('success', count($ids) . ' items deleted.');
    }
    redirect($self);
}

/* ---------- save ---------- */
$errors = [];
$row = $id ? db_one("SELECT * FROM `$table` WHERE id=?", [$id]) : null;
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_csrf_or_die();
    $data = [];
    foreach ($fields as $k => $f) {
        $type = $f[1];
        $opt = isset($f[2]) ? $f[2] : [];
        if ($type === 'checkbox') {
            $data[$k] = isset($_POST[$k]) ? 1 : 0;
        } elseif ($type === 'image' || $type === 'file') {
            try {
                $up = upload_file($k, $table, $type === 'image' ? 'image' : 'doc', $type === 'image' ? 6 : 15);
                if ($up) {
                    $data[$k] = $up;
                    if ($row && !empty($row[$k]) && strpos($row[$k], 'uploads/') === 0) @unlink(ROOT . '/' . $row[$k]);
                } elseif (!empty($_POST[$k . '__remove'])) {
                    $data[$k] = null;
                } elseif (!empty($opt['required']) && empty($row[$k])) {
                    $errors[] = $f[0] . ' is required.';
                }
            } catch (RuntimeException $ex) {
                $errors[] = $f[0] . ': ' . $ex->getMessage();
            }
        } else {
            $v = post($k);
            if (!empty($opt['required']) && $v === '') $errors[] = $f[0] . ' is required.';
            if ($type === 'number') $v = $v === '' ? 0 : (float)$v;
            if ($type === 'date') $v = $v === '' ? null : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null);
            if ($type === 'select' && !empty($opt['options']) && $v !== '' && !in_array($v, $opt['options'], true)) $v = $opt['options'][0];
            $data[$k] = $v;
        }
    }
    if (!$errors) {
        try {
            if ($row) {
                db_update($table, $data, $id);
                log_action("Updated $label #$id");
            } else {
                $id = db_insert($table, $data);
                log_action("Added $label #$id");
            }
            flash('success', 'Saved successfully.');
            redirect(isset($_POST['save_new']) ? $self . '&action=edit' : $self);
        } catch (PDOException $ex) {
            $errors[] = $ex->getCode() == 23000 ? 'A record with the same unique value already exists.' : 'Database error: ' . $ex->getMessage();
        }
    }
    $row = array_merge($row ?: [], $_POST);
}

function cell($k, $v, $f)
{
    $t = $f[1];
    if ($t === 'image') return $v ? '<img class="thumb" src="' . e(img_url($v)) . '" alt="">' : '<span class="thumb d-inline-block"></span>';
    if ($t === 'file') return $v ? '<a href="' . e(img_url($v)) . '" target="_blank"><i class="bi bi-paperclip"></i> File</a>' : '<span class="text-muted">—</span>';
    if ($t === 'checkbox') return $v ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-light">No</span>';
    if ($t === 'date') return e(fmt_date($v));
    if ($t === 'number') return e(is_numeric($v) && floor($v) == $v ? number_format($v) : $v);
    return e(excerpt($v, 60));
}

/* ---------- LIST ---------- */
if ($action === 'list') {
    $q = get('q');
    $where = '1';
    $p = [];
    if ($q !== '') {
        $textCols = array_keys(array_filter($fields, function ($f) { return in_array($f[1], ['text', 'textarea', 'select'], true); }));
        if ($textCols) {
            $where = '(' . implode(' OR ', array_map(function ($c) { return "`$c` LIKE ?"; }, $textCols)) . ')';
            $p = array_fill(0, count($textCols), "%$q%");
        }
    }
    $per = 20;
    $page = max(1, (int)get('page', 1));
    $total = (int)db_val("SELECT COUNT(*) FROM `$table` WHERE $where", $p);
    $rows = db_all("SELECT * FROM `$table` WHERE $where ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $p);
    $pages = max(1, (int)ceil($total / $per));
    admin_header($label, $m);
    ?>
    <div class="toolbar">
      <form class="d-flex gap-2" method="get"><input type="hidden" name="m" value="<?= e($m) ?>"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($label)) ?>…"><button class="btn btn-light border"><i class="bi bi-search"></i></button></form>
      <span class="text-muted small"><?= $total ?> item<?= $total == 1 ? '' : 's' ?></span>
      <a class="btn btn-primary ms-auto" href="<?= $self ?>&action=edit"><i class="bi bi-plus-lg"></i> Add new</a>
    </div>
    <form method="post" action="<?= $self ?>&action=bulk" id="bulkForm">
      <?= csrf_field() ?>
      <div class="card-x">
        <div class="table-responsive">
          <table class="table table-x table-hover mb-0">
            <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.rowchk').forEach(c=>c.checked=this.checked)"></th>
              <?php foreach ($listCols as $c): ?><th><?= e($fields[$c][0]) ?></th><?php endforeach; ?><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><input type="checkbox" class="form-check-input rowchk" name="ids[]" value="<?= $r['id'] ?>"></td>
                <?php foreach ($listCols as $c): ?><td><?= cell($c, $r[$c], $fields[$c]) ?></td><?php endforeach; ?>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-light border" href="<?= $self ?>&action=edit&id=<?= $r['id'] ?>"><i class="bi bi-pencil"></i></a>
                  <button class="btn btn-sm btn-light border text-danger" form="del<?= $r['id'] ?>" data-confirm="Delete this item permanently?"><i class="bi bi-trash"></i></button>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php if (!$rows): ?><div class="empty"><i class="bi <?= e($icon) ?>"></i>Nothing here yet. <a href="<?= $self ?>&action=edit">Add the first one</a>.</div><?php endif; ?>
        </div>
      </div>
      <?php if ($rows): ?><div class="d-flex justify-content-between align-items-center mt-3">
        <button class="btn btn-sm btn-outline-danger" data-confirm="Delete all selected items?"><i class="bi bi-trash"></i> Delete selected</button>
        <?php if ($pages > 1): ?><nav><ul class="pagination pagination-sm mb-0"><?php for ($i = 1; $i <= $pages; $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $self ?>&q=<?= urlencode($q) ?>&page=<?= $i ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
      </div><?php endif; ?>
    </form>
    <?php foreach ($rows as $r): ?><form id="del<?= $r['id'] ?>" method="post" action="<?= $self ?>&action=delete&id=<?= $r['id'] ?>"><?= csrf_field() ?></form><?php endforeach; ?>
    <?php
    admin_footer();
    exit;
}

/* ---------- FORM ---------- */
admin_header(($row && $id ? 'Edit ' : 'Add ') . rtrim($label, 's'), $m);
?>
<div class="mb-3"><a href="<?= $self ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Back to <?= e($label) ?></a></div>
<?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card-x"><div class="card-b"><div class="row g-3">
      <?php foreach ($fields as $k => $f):
          $t = $f[1];
          $opt = isset($f[2]) ? $f[2] : [];
          if (in_array($t, ['image', 'file', 'checkbox'], true)) continue;
          $val = isset($row[$k]) ? $row[$k] : (isset($opt['default']) ? ($opt['default'] === 'today' ? date('Y-m-d') : $opt['default']) : '');
          $req = !empty($opt['required']) ? 'required' : '';
          $col = in_array($t, ['textarea'], true) ? 'col-12' : 'col-md-6'; ?>
        <div class="<?= $col ?>">
          <label class="form-label"><?= e($f[0]) ?><?= $req ? ' *' : '' ?></label>
          <?php if ($t === 'textarea'): ?>
            <textarea class="form-control" name="<?= $k ?>" rows="<?= $k === 'description' || $k === 'message' || $k === 'body' ? 6 : 4 ?>" <?= $req ?>><?= e($val) ?></textarea>
          <?php elseif ($t === 'select'): ?>
            <select class="form-select" name="<?= $k ?>"><?php foreach ($opt['options'] as $o): ?><option <?= (string)$val === (string)$o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
          <?php elseif ($t === 'icon'): ?>
            <div class="input-group"><span class="input-group-text"><i id="ip_<?= $k ?>" class="bi <?= e($val) ?>"></i></span><input class="form-control" name="<?= $k ?>" value="<?= e($val) ?>" data-icon-input="ip_<?= $k ?>"></div>
          <?php else:
              $dl = '';
              if (!empty($opt['datalist'])) {
                  list($dt, $dc) = explode('.', $opt['datalist']);
                  $dl = 'dl_' . $k;
                  echo '<datalist id="' . $dl . '">';
                  foreach (db_all("SELECT DISTINCT `$dc` v FROM `$dt` WHERE `$dc`<>'' ORDER BY v") as $o) echo '<option value="' . e($o['v']) . '">';
                  echo '</datalist>';
              } ?>
            <input class="form-control" type="<?= $t === 'number' ? 'number' : ($t === 'date' ? 'date' : 'text') ?>" <?= $t === 'number' ? 'step="any"' : '' ?> name="<?= $k ?>" value="<?= e($val) ?>" <?= $req ?> <?= $dl ? 'list="' . $dl . '"' : '' ?>>
          <?php endif; ?>
          <?php if (!empty($opt['hint'])): ?><div class="form-text"><?= e($opt['hint']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div></div></div>
    </div>
    <div class="col-lg-4">
      <?php foreach ($fields as $k => $f): if (!in_array($f[1], ['image', 'file'], true)) continue; $val = isset($row[$k]) ? $row[$k] : ''; ?>
      <div class="card-x mb-3"><div class="card-b">
        <label class="form-label"><?= e($f[0]) ?><?= !empty($f[2]['required']) ? ' *' : '' ?></label>
        <?php if ($f[1] === 'image'): ?>
          <img id="pv_<?= $k ?>" src="<?= $val ? e(img_url($val)) : '' ?>" class="img-fluid rounded mb-2 w-100 <?= $val ? '' : 'd-none' ?>" style="max-height:220px;object-fit:cover" alt="">
          <input type="file" class="form-control" name="<?= $k ?>" accept="image/*" data-preview="pv_<?= $k ?>">
        <?php else: ?>
          <?php if ($val): ?><a href="<?= e(img_url($val)) ?>" target="_blank" class="d-block mb-2"><i class="bi bi-paperclip"></i> Current file</a><?php endif; ?>
          <input type="file" class="form-control" name="<?= $k ?>" accept=".pdf,.doc,.docx,image/*">
        <?php endif; ?>
        <?php if ($val): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="<?= $k ?>__remove" id="rm_<?= $k ?>"><label class="form-check-label small" for="rm_<?= $k ?>">Remove current</label></div><?php endif; ?>
      </div></div>
      <?php endforeach; ?>
      <?php $checks = array_filter($fields, function ($f) { return $f[1] === 'checkbox'; }); if ($checks): ?>
      <div class="card-x mb-3"><div class="card-b">
        <?php foreach ($checks as $k => $f): $opt = isset($f[2]) ? $f[2] : []; $val = $row ? !empty($row[$k]) : !empty($opt['default']); ?>
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" name="<?= $k ?>" id="cb_<?= $k ?>" <?= $val ? 'checked' : '' ?>><label class="form-check-label" for="cb_<?= $k ?>"><?= e($f[0]) ?></label></div>
        <?php endforeach; ?>
      </div></div>
      <?php endif; ?>
      <div class="d-grid gap-2">
        <button class="btn btn-primary btn-lg"><i class="bi bi-check2"></i> Save</button>
        <?php if (!$id): ?><button class="btn btn-light border" name="save_new" value="1">Save &amp; add another</button><?php endif; ?>
      </div>
    </div>
  </div>
</form>
<?php admin_footer();
