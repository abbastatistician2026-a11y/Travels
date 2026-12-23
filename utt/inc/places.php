<?php
/*
 * Places: every Indian PIN code / post office, Indian towns, Indian railway stations and the
 * world's airports, for the bus, train and flight forms. The data ships in data/places-*.tsv.gz
 * and is copied into the utt_places table bit by bit (a few seconds per call), so it never
 * hits the hosting time limit. A new data version is loaded beside the old one, then swapped.
 */

function places_info(): array {
    static $i = null;
    return $i ??= json_decode((string) @file_get_contents(ROOT . '/data/places.json'), true) ?: ['version' => '', 'parts' => 0];
}

function places_create(string $t): void {
    $lite = cfg('db.driver') === 'sqlite';
    db()->exec("DROP TABLE IF EXISTS $t");
    db()->exec("CREATE TABLE $t (
        id " . ($lite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY') . ",
        kind CHAR(1) NOT NULL, code VARCHAR(8) NOT NULL, name VARCHAR(90) NOT NULL, sub VARCHAR(120) NOT NULL,
        search VARCHAR(190) NOT NULL, weight INT NOT NULL, lat DECIMAL(8,4) NULL, lng DECIMAL(8,4) NULL"
        . ($lite ? ')' : ', KEY k_search (kind, search(40)), KEY k_code (code), KEY k_weight (kind, weight)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'));
}

/** Loads the next bits for up to $seconds. Returns percent done (100 = ready). Safe to call at any time. */
function places_load(float $seconds = 6): int {
    $info = places_info();
    if (!$info['parts'] || setting('places_version') === $info['version']) return 100;
    $lock = @fopen(ROOT . '/storage/places.lock', 'c') ?: fopen(sys_get_temp_dir() . '/utt-places.lock', 'c');
    $next = function () use ($info): int {   // progress is kept as "version:next part"
        [$v, $n] = explode(':', (string) (val("SELECT svalue FROM utt_settings WHERE skey = 'places_load'") ?? '')) + ['', '0'];
        return $v === $info['version'] ? (int) $n : -1;
    };
    if (!flock($lock, LOCK_EX | LOCK_NB)) return (int) min(99, max(0, $next()) * 100 / $info['parts']);   // someone else is loading
    $start = microtime(true);
    if (settings_all(true) && setting('places_version') === $info['version']) return 100;
    $n = $next();
    if ($n < 0) { places_create('utt_places_new'); setting_set('places_load', $info['version'] . ':0'); $n = 0; }
    while ($n < $info['parts'] && microtime(true) - $start < $seconds) {
        $file = (string) @file_get_contents(sprintf('%s/data/places-%03d.tsv.gz', ROOT, $n));
        if (md5($file) !== ($info['md5'][$n] ?? '')) break;   // website upload still running: go on next time
        $lines = explode("\n", rtrim((string) gzdecode($file), "\n"));
        db()->beginTransaction();
        try {
            foreach (array_chunk($lines, 100) as $chunk) {
                $vals = [];
                foreach ($chunk as $l) {
                    $c = explode("\t", $l);
                    if (count($c) !== 8) throw new RuntimeException('Bad places line');
                    array_push($vals, $c[0], $c[1], $c[2], $c[3], $c[4], (int) $c[5], $c[6] === '' ? null : $c[6], $c[7] === '' ? null : $c[7]);
                }
                q('INSERT INTO utt_places_new (kind, code, name, sub, search, weight, lat, lng) VALUES ' . implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?,?,?)')), $vals);
            }
            setting_set('places_load', $info['version'] . ':' . (++$n));
            db()->commit();
        } catch (Throwable $e) { db()->rollBack(); throw $e; }
    }
    if ($n >= $info['parts']) {
        db()->exec('DROP TABLE IF EXISTS utt_places');
        db()->exec('ALTER TABLE utt_places_new RENAME TO utt_places');
        setting_set('places_version', $info['version']);
        setting_set('places_load', '');
        $n = $info['parts'];
    }
    settings_all(true);
    flock($lock, LOCK_UN);
    return (int) floor($n * 100 / $info['parts']);
}

/** Lower-case plain letters, digits and single spaces (same as the search column). */
function places_fold(string $s): string {
    $a = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    return trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower($a === false ? $s : str_replace(["'", '`', '^', '~', '"'], '', $a))));
}

/** What is written into the form when this place is picked. */
function places_label(array $p): string {
    if ($p['kind'] === 'a' || $p['kind'] === 'r') return "{$p['name']} ({$p['code']})";
    if ($p['kind'] === 'c') return $p['name'] . ($p['sub'] !== '' ? ', ' . $p['sub'] : '');
    $full = $p['name'] . ' ' . $p['code'] . ($p['sub'] !== '' ? ', ' . $p['sub'] : '');   // PIN early: long names are cut on small phones
    return mb_strlen($full) <= 80 ? $full : mb_substr($p['name'], 0, 40) . ' ' . $p['code'] . ', ' . mb_substr(explode(',', $p['sub'])[0], 0, 30);
}

/**
 * Search. $for: bus (towns + PIN codes), area (pickup/drop: areas + PIN codes), rail, air.
 * $near = [lat, lng] puts the closest places first (used for pickup points near the chosen town).
 */
function places_search(string $for, string $q, ?array $near = null, int $limit = 12): array {
    $t = setting('places_version') !== '' ? 'utt_places' : 'utt_places_new';
    $kinds = ['bus' => ['c', 'p'], 'area' => ['p', 'c'], 'rail' => ['r'], 'air' => ['a']][$for] ?? ['c'];
    $f = mb_substr(places_fold($q), 0, 60);
    $pin = preg_replace('/\D/', '', $q);
    if (in_array('p', $kinds, true) && strlen($pin) >= 3 && strlen($pin) <= 6 && preg_match('/^[\d\s-]+$/', trim($q))) {
        $out = strlen($pin) === 6 ? rows("SELECT * FROM $t WHERE code = ? AND kind = 'p' ORDER BY weight DESC, name LIMIT 60", [$pin])
            : rows("SELECT * FROM $t WHERE code LIKE ? AND kind = 'p' ORDER BY weight DESC, code LIMIT $limit", [$pin . '%']);
        return $out;
    }
    if ($f === '') {   // nothing typed yet: the biggest places, closest to our customers first
        if (trim($q) !== '') return [];
        $top = rows("SELECT * FROM $t WHERE kind = ? ORDER BY weight DESC, name LIMIT 150", [$kinds[0] === 'p' ? 'c' : $kinds[0]]);
        [$y, $x] = $near ?? [11.4, 79.7];
        usort($top, fn($a, $b) => hypot($a['lat'] - $y, $a['lng'] - $x) <=> hypot($b['lat'] - $y, $b['lng'] - $x));
        return array_slice($top, 0, $limit);
    }
    // "koyambedu 600107" / "chidambaram cuddalore": the first word finds, the others narrow it down.
    $words = explode(' ', $f);
    $found = [];
    foreach ($kinds as $k) {
        $big = $k === 'p';                       // 165,000 post offices: use the index first
        $w = ''; $args = [];
        foreach (array_slice($words, 1) as $x) { $w .= " AND (search LIKE ? OR search LIKE ? OR LOWER(sub) LIKE ? OR code LIKE ?)"; array_push($args, "$x%", "% $x%", "%$x%", "$x%"); }
        $sql = fn(string $cond) => "SELECT * FROM $t WHERE kind = ? AND $cond$w ORDER BY weight DESC, name LIMIT 150";
        $got = rows($sql('search LIKE ?'), [$k, $words[0] . '%', ...$args]);
        if (!$big || (count($got) < 5 && strlen($words[0]) >= 4)) $got = array_merge($got, rows($sql('search LIKE ?'), [$k, '% ' . $words[0] . '%', ...$args]));
        foreach ($got as $p) $found[$p['id']] = $p;
    }
    $score = function (array $p) use ($f, $near, $kinds, $for): float {
        $n = places_fold($p['name']);
        $s = (float) $p['weight'];
        if ($p['kind'] !== 'p' && strtolower($p['code']) === $f && $p['code'] !== '') $s += 1000;   // station / airport code typed
        if ($n === $f) $s += 60; elseif (str_starts_with($n, $f)) $s += 30; elseif (str_starts_with($p['search'], $f)) $s += 15;
        if ($near && $p['lat'] !== null) {
            $km = 111 * hypot($p['lat'] - $near[0], ($p['lng'] - $near[1]) * cos(deg2rad($near[0])));
            $s += $km < 60 ? 200 - $km : -min(100, $km / 10);
        }
        return $s;
    };
    $rank = [];
    foreach ($found as $id => $p) $rank[$id] = $score($p);
    arsort($rank);
    return array_map(fn($id) => $found[$id], array_slice(array_keys($rank), 0, $limit));
}
