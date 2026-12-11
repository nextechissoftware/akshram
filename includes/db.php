<?php
/**
 * Tiny PDO wrapper. All queries use prepared statements.
 */
function db($withDb = true)
{
    static $pdo = null, $failed = false;
    if (!$withDb) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
        return new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    if ($pdo || $failed) return $pdo;
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $e) {
        $failed = true;
        $pdo = null;
    }
    return $pdo;
}

function db_all($sql, array $p = [])
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function db_one($sql, array $p = [])
{
    $st = db()->prepare($sql);
    $st->execute($p);
    $r = $st->fetch();
    return $r === false ? null : $r;
}

function db_val($sql, array $p = [])
{
    $st = db()->prepare($sql);
    $st->execute($p);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function db_exec($sql, array $p = [])
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->rowCount();
}

function db_insert($table, array $data)
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    db()->prepare($sql)->execute(array_values($data));
    return (int)db()->lastInsertId();
}

function db_update($table, array $data, $id)
{
    $set = implode(',', array_map(function ($c) { return "`$c`=?"; }, array_keys($data)));
    $vals = array_values($data);
    $vals[] = $id;
    return db_exec("UPDATE `$table` SET $set WHERE id=?", $vals);
}

function is_installed()
{
    static $ok = null;
    if ($ok !== null) return $ok;
    if (!db()) return $ok = false;
    try {
        db()->query('SELECT 1 FROM `settings` LIMIT 1');
        return $ok = true;
    } catch (Throwable $e) {
        return $ok = false;
    }
}
