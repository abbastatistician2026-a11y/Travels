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
    b = book()
    set_trip(b['id'], 20, arrived_after=-5)
    ok('trip started: cannot cancel', not can(b['id']))
    code, r = api('booking.cancel', {'id': b['id']}, token)
    ok('the server refuses the cancel', code == 409, (code, r))
    code, r = api('account.delete', {'role': 'customer'}, token)
    ok('account cannot be deleted during a trip', code == 409, (code, r))
    ok('booking is still there', db.execute('SELECT status FROM bookings WHERE id = ?', (b['id'],)).fetchone()[0] != 'cancelled')
finally:
    server.terminate()
    shutil.rmtree(tmp, ignore_errors=True)
sys.exit(1 if bad else 0)
