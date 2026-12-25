<?php
/*
 * Automatic database upgrades.
 * After you upload a new version, the first page visit adds any new tables/columns
 * from sql/schema.sql (existing data is never removed). No need to run install.php again.
 */
const SCHEMA_VERSION = '19';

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
        // Codes table: early installs had a 15-character key column (too short for some code keys).
        foreach (["ALTER TABLE pilots MODIFY phone VARCHAR(15) NULL", "ALTER TABLE pilots MODIFY name VARCHAR(100) NOT NULL DEFAULT ''",
                  "ALTER TABLE otps MODIFY phone VARCHAR(40) NOT NULL",
                  // App accounts (email / Google login) get their mobile number at the first booking.
                  "ALTER TABLE customers MODIFY phone VARCHAR(15) NULL"] as $alter) {
            try { db()->exec($alter); } catch (PDOException $ex) { error_log('UniGo migrate: ' . $ex->getMessage()); }
        }
    }
}

/** Run upgrades once per new version (only when the site is installed). */
function maybe_migrate(): void {
    if (setting('schema_version') === SCHEMA_VERSION) return;
    try { val('SELECT COUNT(*) FROM admins'); } catch (Throwable $e) { return; }   // not installed yet
    migrate_db();
    seed_defaults();
    setting_set('schema_version', SCHEMA_VERSION);
    settings_all(true);
}

/** Default content added by updates (only when missing — never overwrites your edits). */
function seed_defaults(): void {
    // v7: the old single full-cab price becomes the Sedan one-way price.
    try { q('UPDATE routes SET sedan_fare = full_cab_fare WHERE sedan_fare IS NULL AND full_cab_fare IS NOT NULL'); } catch (Throwable $e) {}
    if ((int) val('SELECT COUNT(*) FROM packages') === 0) {
        foreach (DEFAULT_PACKAGES as $i => [$name, $desc, $dur, $icon]) {
            insert('packages', ['name' => $name, 'description' => $desc, 'duration' => $dur, 'icon' => $icon, 'price' => null, 'sort' => ($i + 1) * 10, 'active' => 1]);
        }
    }
    // v19: office address and map link (the old PIN 608301 was wrong; Lalpet is 608303).
    if ((int) val('SELECT COUNT(*) FROM contacts') > 0 || setting('contacts_managed') === '1') {
        $office = 'Office No. 3, Chidambaram Main Road, Lalpet – 608303, Cuddalore District, Tamil Nadu | https://maps.app.goo.gl/JLDq3cTwjpsMPdGt6';
        $loc = row("SELECT id FROM contacts WHERE kind = 'location' ORDER BY sort, id LIMIT 1");
        if (!$loc) insert('contacts', ['kind' => 'location', 'label' => 'Our office / அலுவலகம்', 'value' => $office, 'sort' => 90, 'active' => 1]);
        elseif (val("SELECT 1 FROM contacts WHERE id = ? AND (value LIKE '%608301%' OR value LIKE 'Main Road%' OR value LIKE 'Kollimai%' OR value LIKE 'Chidambaram Main Road%')", [$loc['id']])) update('contacts', (int) $loc['id'], ['value' => $office]);
    }
    // Office landline (9 AM – 7 PM) as a contact card.
    if (!val("SELECT 1 FROM contacts WHERE kind = 'phone' AND value LIKE ?", ['%4144454653%'])) {
        if (setting('contacts_managed') !== '1') {
            $i = 0;
            foreach (contacts() as $c) insert('contacts', ['kind' => $c['kind'], 'label' => $c['label'], 'value' => $c['value'], 'sort' => ($i += 10), 'active' => 1]);
            setting_set('contacts_managed', '1');
        }
        insert('contacts', ['kind' => 'phone', 'label' => 'Landline (9 AM – 7 PM)', 'value' => '04144454653', 'sort' => 1, 'active' => 1]);
    }
}
