#!/usr/bin/env python3
"""Booking and cancellation, end to end, on a throwaway local copy (SQLite, test mode).   python3 tools/tests/booking_flow.py"""
import datetime, json, os, shutil, socket, sqlite3, subprocess, sys, tempfile, time, urllib.request, urllib.error

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
IST = datetime.timezone(datetime.timedelta(hours=5, minutes=30))
tmp = tempfile.mkdtemp()
site = tmp + '/site'
shutil.copytree(ROOT, site, ignore=shutil.ignore_patterns('.git', 'mobile', 'docs', 'config.php', '*.sqlite', '*.log'))
s = socket.socket(); s.bind(('127.0.0.1', 0)); port = s.getsockname()[1]; s.close()
subprocess.run(['php', 'tools/local-setup.php', str(port)], cwd=site, check=True, capture_output=True)
install = 'define("I",1); putenv("UNIGO_MIGRATE=1"); require "inc/bootstrap.php"; migrate_db(); seed_defaults(); setting_set("schema_version", SCHEMA_VERSION); load_standard_fares();'
subprocess.run(['php', '-r', install], cwd=site, check=True, env={**os.environ, 'UNIGO_MIGRATE': '1'})
server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}'], cwd=site, stdout=subprocess.DEVNULL, stderr=open(tmp + '/server.log', 'w'))
bad = 0


def ok(name, value, detail=''):
    global bad
    bad += not value
    print('ok  ' if value else 'FAIL', name, '' if value else detail)


def api(action, body=None, token=''):
    req = urllib.request.Request(f'http://127.0.0.1:{port}/api/app.php?a={action}', data=json.dumps(body or {}).encode(),
                                 headers={'Content-Type': 'application/json', 'X-UniGo-Token': token})
    try:
        r = urllib.request.urlopen(req, timeout=20)
    except urllib.error.HTTPError as e:
        r = e
    text = r.read().decode()
    try:
        return r.status if hasattr(r, 'status') else r.code, json.loads(text)
    except ValueError:
        return r.code, {'raw': text[:600]}


try:
    for _ in range(50):
        try:
            urllib.request.urlopen(f'http://127.0.0.1:{port}/', timeout=5); break
        except Exception:
            time.sleep(0.2)
    code, r = api('auth.email_send', {'email': 'rider@example.com'})
    ok('sign-in code is sent', 'dev_code' in r, r)
    code, r = api('auth.email_verify', {'email': 'rider@example.com', 'code': r.get('dev_code', '')})
    token = r.get('token', '')
    ok('signed in', bool(token), r)
    import glob, re
    for page in sorted(os.path.basename(p) for p in glob.glob(site + '/*.php')) + ['utt/index.php']:
        if page == 'install.php' or page.startswith('utt/'):
            continue
        try:
            res = urllib.request.urlopen(f'http://127.0.0.1:{port}/{page}', timeout=20); code, text = res.status, res.read().decode()
        except urllib.error.HTTPError as e:
            code, text = e.code, e.read().decode()
        err = re.search(r'(Fatal error|Warning:|Notice:|Deprecated:|Parse error)[^\n]{0,200}', text)
        if err or code >= 500:
            ok('page ' + page, False, (code, err.group() if err else text[:200]))
    print('ok   public pages load without errors (failures, if any, are listed above)')
    day = (datetime.datetime.now(IST) + datetime.timedelta(days=3)).strftime('%Y-%m-%d')

    def book():
        clear = sqlite3.connect(site + '/storage/unigo.sqlite', timeout=10, isolation_level=None)
        clear.execute('DELETE FROM rate_limits')   # many bookings from one test phone
        clear.close()
        code, r = api('book', {'type': 'shared', 'share_kind': 'town', 'from': 'Vellore', 'to': 'Katpadi', 'date': day, 'time': '10:00',
                               'seats': '1', 'phone': '9876543210', 'name': 'Test Rider', 'address': '12 Test Street', 'agree': '1',
                               'price_choice': 'request', 'pay_choice': 'advance'}, token)
        assert r.get('ok'), r
        return r['booking']

    b = book()
    ok('new booking can be cancelled', b['can_cancel'])
    code, r = api('booking.cancel', {'id': b['id'], 'reason': 'Plan changed'}, token)
    ok('cancel works', r.get('ok') and r['booking']['status'] == 'cancelled', r)
    code, r = api('booking.cancel', {'id': b['id']}, token)
    ok('cannot cancel twice', code == 409, (code, r))

    db = sqlite3.connect(site + '/storage/unigo.sqlite', timeout=10, isolation_level=None)

    def set_trip(bid, minutes_ago, arrived_after=None):
        """Pickup `minutes_ago` minutes in the past; the Pilot arrived `arrived_after` minutes after it (None: never)."""
        pickup = datetime.datetime.now(IST) - datetime.timedelta(minutes=minutes_ago)
        db.execute('UPDATE bookings SET pilot_id = 1, travel_date = ?, travel_time = ?, reminded = ? WHERE id = ?',
                   (pickup.strftime('%Y-%m-%d'), pickup.strftime('%H:%M:%S'), 0 if arrived_after is None else 4, bid))
        db.execute('DELETE FROM booking_events WHERE booking_id = ? AND note = ?', (bid, 'Pilot arrived at the pickup point'))
        if arrived_after is not None:
            at = pickup + datetime.timedelta(minutes=arrived_after)
            db.execute('INSERT INTO booking_events (booking_id, status, note, actor, created_at) VALUES (?, ?, ?, ?, ?)',
                       (bid, 'matched', 'Pilot arrived at the pickup point', 'pilot', at.strftime('%Y-%m-%d %H:%M:%S')))

    def can(bid):
        return api('booking', {'id': bid}, token)[1]['booking']['can_cancel']

    b = book()
    set_trip(b['id'], -120, arrived_after=0)
    ok('before pickup time: can cancel', can(b['id']))
    set_trip(b['id'], 20, arrived_after=None)
    ok('Pilot has not come: can cancel', can(b['id']))
    set_trip(b['id'], 120, arrived_after=90)
    ok('Pilot came more than an hour late: can cancel', can(b['id']))
    db.execute("UPDATE bookings SET status = 'paid', total_amount = 500, pay_choice = 'online', payment_method = 'upi' WHERE id = ?", (b['id'],))
    set_trip(b['id'], 120, arrived_after=90)
    code, r = api('booking.cancel', {'id': b['id']}, token)
    row = db.execute('SELECT refund_percent, refund_amount, refund_status FROM bookings WHERE id = ?', (b['id'],)).fetchone()
    ok('very late Pilot: full refund, waiting for UniGo to check', row == (100, 500, 'pending'), (code, row))
    def run_php(code):
        r = subprocess.run(['php', '-r', 'const NO_SESSION = true; require "inc/bootstrap.php"; ' + code], cwd=site, capture_output=True, text=True)
        assert r.returncode == 0, r.stdout + r.stderr
        return r.stdout

    def row(bid, cols):
        return db.execute(f'SELECT {cols} FROM bookings WHERE id = ?', (bid,)).fetchone()

    def paid_booking():
        """Paid online, with a Pilot."""
        bid = book()['id']
        db.execute("UPDATE bookings SET status = 'paid', pilot_id = 1, fare_per_seat = 500, total_amount = 500, pay_choice = 'advance', "
                   "payment_method = 'upi', payment_ref = '123456789012', paid_at = created_at, reminded = 7 WHERE id = ?", (bid,))
        return bid

    release = 'booking_pilot_declined(booking_get(%d), ["id" => 1, "name" => "Old Pilot"], "test");'
    run_php('setting_set("pay_mode", "both");')

    bid = paid_booking()
    run_php(release % bid)
    ok('Pilot released: payment is kept, old arrival forgotten', row(bid, 'status, payment_ref, reminded, pilot_id') == ('confirmed', '123456789012', 0, None), row(bid, 'status, payment_ref, reminded, pilot_id'))
    code, r = api('booking.paychoice', {'id': bid, 'pay_choice': 'cash'}, token)
    ok('paid booking cannot switch to cash', code == 409, (code, r))
    code, r = api('booking.seats', {'id': bid, 'seats': 3}, token)
    ok('paid booking cannot add seats without paying', code == 409, (code, r))
    code, r = api('booking.cancel', {'id': bid}, token)
    ok('cancel after the Pilot dropped out refunds everything', row(bid, 'refund_amount, refund_status') == (500, 'pending'), (row(bid, 'refund_amount, refund_status'), r))

    bid = book()['id']
    db.execute("UPDATE bookings SET status = 'payment_review', pilot_id = 1, total_amount = 500, pay_choice = 'advance', payment_method = 'upi', payment_ref = '999999999999' WHERE id = ?", (bid,))
    run_php(release % bid)
    ok('Pilot released while UPI is being checked: transaction ID is kept', row(bid, 'payment_ref')[0] == '999999999999', row(bid, 'payment_ref'))
    run_php('update("bookings", %d, ["pilot_id" => 2, "status" => "matched"]); carry_payment(booking_get(%d));' % (bid, bid))
    ok('new Pilot: payment goes back to checking, not asked again', row(bid, 'status')[0] == 'payment_review', row(bid, 'status'))

    bid = book()['id']
    db.execute("UPDATE bookings SET total_amount = 500 WHERE id = ?", (bid,))
    api('booking.cancel', {'id': bid}, token)
    run_php('mark_paid(booking_get(%d), "razorpay", "pay_test", "webhook");' % bid)
    ok('money arriving after cancel is marked for refund', row(bid, 'status, refund_amount, refund_status') == ('cancelled', 500, 'pending'), row(bid, 'status, refund_amount, refund_status'))

    bid = book()['id']
    db.execute("UPDATE bookings SET total_amount = 500 WHERE id = ?", (bid,))
    run_php('mark_paid(booking_get(%d), "razorpay", "pay_test2", "webhook");' % bid)
    ok('payment with no Pilot keeps the trip open for Pilots', row(bid, 'status')[0] == 'requested' and row(bid, 'paid_at')[0], row(bid, 'status, paid_at'))

    def can_complete(bid):
        return run_php('echo pilot_can_complete(booking_get(%d)) ? 1 : 0;' % bid) == '1'

    bid = paid_booking()
    set_trip(bid, -45)
    ok('45 minutes before pickup, Pilot not there: trip cannot be completed', not can_complete(bid))
    set_trip(bid, -45, arrived_after=-50)
    ok('Pilot at the pickup point, under an hour early: can be completed', can_complete(bid))
    set_trip(bid, -90, arrived_after=-95)
    ok('more than an hour early: cannot be completed', not can_complete(bid))
    set_trip(bid, 10)
    ok('after pickup time: can be completed', can_complete(bid))

    bid = book()['id']
    set_trip(bid, 120)
    db.execute("UPDATE bookings SET pilot_id = NULL, total_amount = 500, fare_per_seat = 500 WHERE id = ?", (bid,))
    db.execute("INSERT INTO quotes (booking_id, pilot_id, fare_per_seat, note, created_at) VALUES (?, 1, 900, '', '2026-01-01 00:00:00')", (bid,))
    db.execute("INSERT OR IGNORE INTO pilots (id, name, phone, status) VALUES (1, 'Test Pilot', '9000000001', 'approved')")
    quote = db.execute('SELECT MAX(id) FROM quotes').fetchone()[0]
    code, r = api('booking.accept_offer', {'id': bid, 'offer_id': quote}, token)
    ok('a price for a trip whose time has passed cannot be accepted', code == 409, (code, r))
    ok('and the fare is left as it was', row(bid, 'fare_per_seat, total_amount') == (500, 500), row(bid, 'fare_per_seat, total_amount'))

    b = book()
    set_trip(b['id'], 20, arrived_after=-5)
    ok('trip started: cannot cancel', not can(b['id']))
    code, r = api('booking.cancel', {'id': b['id']}, token)
    ok('the server refuses the cancel', code == 409, (code, r))
    code, r = api('account.delete', {'role': 'customer'}, token)
    ok('account cannot be deleted during a trip', code == 409, (code, r))
    ok('booking is still there', db.execute('SELECT status FROM bookings WHERE id = ?', (b['id'],)).fetchone()[0] != 'cancelled')

    # A map pin must be within 10 km of the chosen town; on a Pilot's ride, within 10 km of the way.
    def pin_book(extra):
        c = sqlite3.connect(site + '/storage/unigo.sqlite', timeout=10, isolation_level=None); c.execute('DELETE FROM rate_limits'); c.close()
        body = {'type': 'shared', 'share_kind': 'town', 'from': 'Chidambaram', 'to': 'Cuddalore', 'date': day, 'time': '10:00', 'seats': '1',
                'phone': '9876543210', 'name': 'Test Rider', 'address': '12 Test Street', 'agree': '1', 'price_choice': 'request', 'pay_choice': 'advance'}
        return api('book', {**body, **extra}, token)
    code, r = pin_book({'addr_lat': '11.45', 'addr_lng': '79.69'})
    ok('pickup pin 6 km from the town is accepted', r.get('ok'), r)
    code, r = pin_book({'addr_lat': '11.9416', 'addr_lng': '79.8083'})
    ok('pickup pin 60 km from the town is refused', code == 422 and 'address' in r.get('fields', {}), (code, r))
    code, r = pin_book({'drop_address': 'Somewhere far', 'drop_lat': '13.08', 'drop_lng': '80.27'})
    ok('drop pin far from the destination is refused', code == 422 and 'drop_address' in r.get('fields', {}), (code, r))
    php = ('$r = ["from_place"=>"Chidambaram","to_place"=>"Chennai","seats_left"=>4,"pilot_fare"=>600,"fare_per_seat"=>700,"vehicle_type"=>"sedan","ride_km"=>0,"id"=>0];'
           '$q = fn($pts) => ride_quote($r, "Some Town", "Chennai", 1, $pts, "*");'
           'echo json_encode([$q([11.75,79.77,null,null])["ok"], $q([11.94,79.49,null,null])["ok"], $q([11.33,79.69,null,null])["ok"], $q([11.10,79.69,null,null])["ok"], PIN_RADIUS_KM]);')
    out = subprocess.run(['php', '-r', 'require "inc/bootstrap.php"; ' + php], cwd=site, capture_output=True, text=True)
    ok('ride: on the way yes, 30 km aside no, 8 km behind the start yes, 33 km behind no', out.stdout.endswith('[true,false,true,false,10]'), out.stdout + out.stderr)
    r = json.load(urllib.request.urlopen(f'http://127.0.0.1:{port}/api/app.php?a=geo.point&name=Cuddalore', timeout=20))
    ok('the map can ask where a town is', r.get('ok') and r['points'] and r['radius'] == 10, r)
finally:
    server.terminate()
    shutil.rmtree(tmp, ignore_errors=True)
sys.exit(1 if bad else 0)
