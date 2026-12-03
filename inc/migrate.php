<?php
/*
 * Automatic database upgrades.
 * After you upload a new version, the first page visit adds any new tables/columns
 * from sql/schema.sql (existing data is never removed). No need to run install.php again.
 */
const SCHEMA_VERSION = '5';

/** schema.sql as statements for the current database (MySQL or SQLite). */
function schema_statements(): array {
    $sql = preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/sql/schema.sql'));
    if (cfg('db.driver') === 'sqlite') {
        $sql = str_replace(['INT AUTO_INCREMENT PRIMARY KEY', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'], ['INTEGER PRIMARY KEY AUTOINCREMENT', ''], $sql);
        $sql = preg_replace('/CREATE (UNIQUE )?INDEX (\w+)/', 'CREATE $1INDEX IF NOT EXISTS $2', $sql);
    }
    return array_values(array_filter(array_map('trim', explode(';', $sql))));
}

function table_columns(string $table): array {
    $st = db()->query("SELECT * FROM $table LIMIT 0");
    $cols = [];
    for ($i = 0; $i < $st->columnCount(); $i++) $cols[] = strtolower($st->getColumnMeta($i)['name']);
    return $cols;
}

/** Create missing tables/indexes and add missing columns. Safe to run many times. */
function migrate_db(): void {
    foreach (schema_statements() as $stmt) {
        try { db()->exec($stmt); }
        catch (PDOException $ex) {
            // Index already exists (MySQL) / duplicate unique values — not fatal.
            if (!preg_match('/Duplicate key name|already exists|Duplicate entry/i', $ex->getMessage())) throw $ex;
        }
        if (!preg_match('/^CREATE TABLE IF NOT EXISTS (\w+)\s*\((.*)\)/s', $stmt, $m)) continue;
        $existing = table_columns($m[1]);
        foreach (preg_split('/\R/', $m[2]) as $line) {
            $line = rtrim(trim($line), ',');
            if (!preg_match('/^([a-z_]+)\s+[A-Z]/', $line, $c) || in_array($c[1], ['PRIMARY', 'UNIQUE', 'KEY'], true)) continue;
            if (in_array(strtolower($c[1]), $existing, true)) continue;
            // New columns are added without inline UNIQUE (unique indexes are created separately).
            db()->exec('ALTER TABLE ' . $m[1] . ' ADD COLUMN ' . preg_replace('/\s+UNIQUE\b/', '', $line));
        }
    }
    if (cfg('db.driver') !== 'sqlite') {
        // Pilot phone and name became optional (admin can leave them empty).
        foreach (["ALTER TABLE pilots MODIFY phone VARCHAR(15) NULL", "ALTER TABLE pilots MODIFY name VARCHAR(100) NOT NULL DEFAULT ''"] as $alter) {
            try { db()->exec($alter); } catch (PDOException $ex) { error_log('UniGo migrate: ' . $ex->getMessage()); }
        }
    }
}

/** Run upgrades once per new version (only when the site is installed). */
function maybe_migrate(): void {
    if (setting('schema_version') === SCHEMA_VERSION) return;
    try { val('SELECT COUNT(*) FROM admins'); } catch (Throwable $e) { return; }   // not installed yet
    migrate_db();
    setting_set('schema_version', SCHEMA_VERSION);
    settings_all(true);
}
