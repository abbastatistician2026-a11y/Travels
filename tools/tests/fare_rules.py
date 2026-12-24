#!/usr/bin/env python3
"""Fare, coupon and refund rules on a throwaway local copy (SQLite).   python3 tools/tests/fare_rules.py"""
import os, shutil, subprocess, sys, tempfile

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
site = tempfile.mkdtemp() + '/site'
shutil.copytree(ROOT, site, ignore=shutil.ignore_patterns('.git', 'mobile', 'docs', 'config.php', '*.sqlite', '*.log'))
subprocess.run(['php', 'tools/local-setup.php', '8099'], cwd=site, check=True, capture_output=True)
CHECKS = r'''<?php
define("I", 1); putenv("UNIGO_MIGRATE=1"); require "inc/bootstrap.php"; migrate_db(); seed_defaults(); setting_set("schema_version", SCHEMA_VERSION);
if (($argv[1] ?? "") === "load") { load_standard_fares(); exit; }
$bad = 0;
function ok($name, $got, $want) { global $bad; if ($got === $want) { echo "ok   $name\n"; return; } $bad++; echo "FAIL $name: got " . var_export($got, true) . ", wanted " . var_export($want, true) . "\n"; }

ok("price ends in 9", end9(3000), 2999);
ok("already ends in 9", end9(3149), 3149);
ok("never goes up", end9(3155), 3149);
ok("crossed-out price rounds up", strike_price(3150), 3200);
ok("PIN code is ignored in a place name", place_key("Lalpet - 608303"), place_key("Lalpet"));
ok("short name is understood", place_key("Pondy"), place_key("Puducherry"));
$r = route_fare("Chidambaram", "Chennai Airport (MAA)");
ok("airport route exists", $r !== null, true);
ok("route works in both directions", route_fare("Chennai Airport", "Chidambaram")["id"] ?? null, $r["id"]);
ok("regular seat price = Pilot fare + commission", route_full_seat($r), 3150);
ok("launch price is the Pilot fare ending in 9", route_price($r, "shared")["pay"], 2999);
ok("full cab has no guessed price", route_price($r, "full", "sedan"), null);

$c = ["kind" => "percent", "value" => 10, "max_discount" => 100, "min_amount" => 300];
ok("coupon below the minimum gives nothing", coupon_discount($c, 299), 0);
ok("percent coupon", coupon_discount($c, 500), 50);
ok("percent coupon stops at its maximum", coupon_discount($c, 5000), 100);
ok("coupon never exceeds the price", coupon_discount(["kind" => "flat", "value" => 500, "max_discount" => null, "min_amount" => 0], 200), 200);

// Refund table: a Pilot has accepted and the booking is old.
function trip(float $hours) { $t = time() + (int) round($hours * 3600);
    return ["id" => 0, "pilot_id" => 1, "reminded" => 0, "created_at" => date("Y-m-d H:i:s", time() - 86400), "travel_date" => date("Y-m-d", $t), "travel_time" => date("H:i:s", $t)]; }
foreach ([[30, 100], [24.1, 100], [23.9, 75], [6.1, 75], [5.9, 50], [2.1, 50], [1.9, 0], [-3, 0]] as [$h, $p]) ok("$h hours before pickup", cancel_percent(trip($h)), $p);
ok("free before any Pilot accepts", cancel_percent(["pilot_id" => null] + trip(1)), 100);
ok("free in the first minutes", cancel_percent(["created_at" => date("Y-m-d H:i:s")] + trip(5)), 100);
ok("no free minutes close to pickup", cancel_percent(["created_at" => date("Y-m-d H:i:s")] + trip(1)), 0);

// Every page that states the refund table must show the same numbers as the rule.
$pages = ["terms.php" => file_get_contents("terms.php"), "policy.php" => file_get_contents("policy.php")];
ok("terms page uses the rule itself", str_contains($pages["terms.php"], "CANCEL_TIERS"), true);
foreach (CANCEL_TIERS as [$h, $p]) ok("policy page shows $p%", str_contains($pages["policy.php"], "<strong>$p%</strong>"), true);
exit($bad ? 1 : 0);
'''
open(site + '/_checks.php', 'w').write(CHECKS)
subprocess.run(['php', '_checks.php', 'load'], cwd=site, check=True)     # separate run: the route list is cached
sys.exit(subprocess.run(['php', '_checks.php'], cwd=site).returncode)
