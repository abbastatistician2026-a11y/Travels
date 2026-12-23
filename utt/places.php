<?php
/* Place suggestions for the bus, train and flight forms (JSON). ?for=bus|area|rail|air&q=chen&near=13.08,80.27 */
require __DIR__ . '/inc/bootstrap.php';
session_write_close();   // don't make the page wait for the search
@set_time_limit(60);
try { $done = places_load(get('load') === '1' ? 8 : 2); }
catch (Throwable $e) { error_log('UTT places load: ' . $e->getMessage()); $done = 0; }
if (get('load') === '1') json_out(['ready' => $done]);
$for = get('for');
if (!in_array($for, ['bus', 'area', 'rail', 'air'], true)) json_out(['items' => []], 400);
if (rate_limited('places:' . client_ip(), 900, 600)) json_out(['items' => [], 'busy' => true], 429);
$near = preg_match('/^(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)$/', get('near'), $m) ? [(float) $m[1], (float) $m[2]] : null;
try { $rows = places_search($for, mb_substr(get('q'), 0, 80), $near); }
catch (PDOException $e) { error_log('UTT places: ' . $e->getMessage()); json_out(['items' => [], 'loading' => $done]); }
if ($done === 100) { header('Cache-Control: public, max-age=86400'); header_remove('Pragma'); header_remove('Expires'); }
json_out(['items' => array_map(fn($p) => ['k' => $p['kind'], 'c' => $p['code'], 'n' => $p['name'], 's' => $p['sub'], 'v' => places_label($p),
    'at' => $p['lat'] === null ? '' : $p['lat'] . ',' . $p['lng']], $rows)] + ($done < 100 ? ['loading' => $done] : []));
