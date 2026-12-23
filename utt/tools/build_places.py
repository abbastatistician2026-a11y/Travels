#!/usr/bin/env python3
"""Builds utt/data/places-NN.tsv.gz (loaded into the utt_places table by inc/places.php).
python3 build_places.py <source folder>   Sources (see README in data/):
  airports.csv, countries.csv  OurAirports (public domain)      stations.json  DataMeet railways
  pincodes.json.gz             India Post directory, data.gov.in cities_in.json GeoNames towns (CC BY 4.0)
Columns: kind (a airport, r railway station, c city/town, p post office), code, name, sub, search text, weight, lat, lng"""
import csv, gzip, json, math, os, re, sys, unicodedata, glob
from collections import Counter, defaultdict
S = sys.argv[1]; OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'data'); PART = 4000
def fold(x): return re.sub(r'[^a-z0-9]+', ' ', unicodedata.normalize('NFKD', x.replace('ı', 'i').replace('ø', 'o').replace('ł', 'l')).encode('ascii', 'ignore').decode().lower()).strip()
def clean(x): return re.sub(r'\s+', ' ', x.replace('\t', ' ')).strip()
SMALL = {'of', 'and', 'the', 'ka', 'ki', 'ke'}
def title(x):
    x = clean(x)
    if x != x.upper() and x != x.lower(): return x
    return re.sub(r"[A-Za-z']+", lambda m: m[0].lower() if m[0].lower() in SMALL and m.start() else m[0].capitalize(), x)
STATE = {'orissa': 'Odisha', 'delhi nct': 'Delhi', 'jammu kashmir': 'Jammu & Kashmir', 'jammu and kashmir': 'Jammu & Kashmir', 'andaman and nicobar islands': 'Andaman & Nicobar', 'the dadra and nagar haveli and daman and diu': 'Dadra & Nagar Haveli, Daman & Diu', 'dadra and nagar haveli and daman and diu': 'Dadra & Nagar Haveli, Daman & Diu', 'pondicherry': 'Puducherry'}
def state(x): return STATE.get(fold(x), title(x)) if fold(x) not in ('', 'na') else ''
rows = []
def add(k, code, name, sub, alias=(), w=0, lat=None, lng=None, first=None):
    s = [fold(first)] if first else []; s.append(fold(name))
    for a in alias:
        a = fold(a)
        if a and a not in s: s.append(a)
    ok = lat is not None and lng is not None and (lat or lng)
    rows.append([k, code, clean(name)[:90], clean(sub)[:120], ' '.join(dict.fromkeys(s))[:190], w, f'{lat:.4f}' if ok else '', f'{lng:.4f}' if ok else ''])

# ---- Post offices (every PIN code) ----
P = json.load(gzip.open(f'{S}/pincodes.json.gz')); cen = defaultdict(list)
inside = lambda a, n: 6 < a < 37.5 and 68 < n < 98
for p in P:
    if inside(p['a'], p['n']): cen[p['p']].append((p['a'], p['n']))
med = lambda v: sorted(v)[len(v)//2]
cen = {k: (med([a for a, _ in v]), med([n for _, n in v])) for k, v in cen.items()}
seen = set(); grid = defaultdict(list)
for p in P:
    if not re.fullmatch(r'[1-9]\d{5}', p['p']): continue
    name = clean(re.sub(r'\s+[BSH]\.?\s?O\b\.?', ' ', title(re.sub(r'\s*\b([BSHG]\.?\s?P?\.?O\.?|GPO)\s*$', '', p['o'], flags=re.I)))) or title(p['o']); name = clean(re.sub(r'\s+[BSH]o\b(?=\s*(?:[()]|$))', '', name)) or name; d, st = title(p['i']) if fold(p['i']) != 'na' else '', state(p['s'])
    c = cen.get(p['p']); a, n = p['a'], p['n']
    if c and (not inside(a, n) or abs(a-c[0])+abs(n-c[1]) > .6): a, n = c   # wrong coordinates → middle of the PIN code
    if not c: a = n = None
    if (key := (fold(name), p['p'])) in seen: continue
    seen.add(key); add('p', p['p'], name, ', '.join(x for x in (d, st) if x), w={'HO': 3, 'SO': 2, 'PO': 2}.get(p['t'], 1), lat=a, lng=n)
    if a and st: grid[int(a*4), int(n*4)].append((a, n, d, st))
def near(a, n):
    """District and state by vote of the 9 closest post offices (some have slightly wrong positions)."""
    for r in range(1, 6):
        c = [q for i in range(int(a*4)-r, int(a*4)+r+1) for j in range(int(n*4)-r, int(n*4)+r+1) for q in grid.get((i, j), ())]
        if len(c) >= 9: break
    if not c: return 0, 0, '', ''
    c = sorted(c, key=lambda q: (q[0]-a)**2+((q[1]-n)*math.cos(math.radians(a)))**2)[:9]
    top = lambda v: Counter(v).most_common(1)[0]
    st, _ = top([q[3] for q in c]); d, m = top([q[2] for q in c if q[3] == st])
    return 0, 0, d if m >= 6 else '', st
npo = len(rows)

# ---- Cities and towns, with the names people actually use ----
AL = {'Bengaluru': 'Bangalore', 'Tiruchirappalli': 'Trichy Tiruchi', 'Thiruvananthapuram': 'Trivandrum', 'Kochi': 'Cochin Ernakulam', 'Puducherry': 'Pondicherry Pondy', 'Vadodara': 'Baroda', 'Kolkata': 'Calcutta', 'Chennai': 'Madras', 'Mumbai': 'Bombay', 'Thanjavur': 'Tanjore Thanjai', 'Thoothukudi': 'Tuticorin', 'Visakhapatnam': 'Vizag Vishakhapatnam', 'Mangaluru': 'Mangalore', 'Mysuru': 'Mysore', 'Hubballi': 'Hubli', 'Belagavi': 'Belgaum', 'Kalaburagi': 'Gulbarga', 'Ballari': 'Bellary', 'Shivamogga': 'Shimoga', 'Kozhikode': 'Calicut', 'Kannur': 'Cannanore', 'Kollam': 'Quilon', 'Alappuzha': 'Alleppey', 'Thrissur': 'Trichur', 'Palakkad': 'Palghat', 'Udhagamandalam': 'Ooty Ootacamund', 'Gurugram': 'Gurgaon', 'Prayagraj': 'Allahabad', 'Varanasi': 'Banaras Benares Kashi', 'Nashik': 'Nasik', 'Pune': 'Poona', 'Coimbatore': 'Kovai', 'Tirunelveli': 'Nellai', 'Kanyakumari': 'Cape Comorin', 'Delhi': 'New Delhi', 'Panaji': 'Goa Panjim', 'Vijayawada': 'Bezawada', 'Mayiladuthurai': 'Mayavaram', 'Villupuram': 'Viluppuram', 'Nagapattinam': 'Nagai', 'Puri': 'Jagannath Puri', 'Shimla': 'Simla', 'Kanchipuram': 'Kancheepuram', 'Tiruvannamalai': 'Thiruvannamalai', 'Tiruppur': 'Tirupur', 'Chhatrapati Sambhajinagar': 'Aurangabad'}
REN = {'Bangalore': 'Bengaluru', 'Trichy': 'Tiruchirappalli', 'Tuticorin': 'Thoothukudi', 'Mangalore': 'Mangaluru', 'Mysore': 'Mysuru', 'Hubli': 'Hubballi', 'Belgaum': 'Belagavi', 'Gulbarga': 'Kalaburagi', 'Bellary': 'Ballari', 'Shimoga': 'Shivamogga', 'Calicut': 'Kozhikode', 'Cannanore': 'Kannur', 'Quilon': 'Kollam', 'Alleppey': 'Alappuzha', 'Trichur': 'Thrissur', 'Palghat': 'Palakkad', 'Gurgaon': 'Gurugram', 'Allahabad': 'Prayagraj', 'Ooty': 'Udhagamandalam', 'Cochin': 'Kochi', 'Pondicherry': 'Puducherry', 'Aurangabad': 'Aurangabad', 'Tirupur': 'Tiruppur', 'Viluppuram': 'Villupuram', 'Tiruchchirappalli': 'Tiruchirappalli', 'Kumbakonam': 'Kumbakonam'}
seen = set()
def city(name, lat, lng, pop):
    asc = unicodedata.normalize('NFKD', name).encode('ascii', 'ignore').decode(); name = REN.get(asc, asc); _, _, d, st = near(lat, lng)
    if (key := (fold(name), st)) in seen: return
    seen.add(key); add('c', '', name, st, AL.get(name, '').split(' ') if name in AL else (), 10+int(math.log10(max(pop, 1000))*10), lat, lng)
for c in sorted(json.load(open(f'{S}/cities_in.json')), key=lambda c: -c['population']): city(c['name'], c['loc']['coordinates'][1], c['loc']['coordinates'][0], c['population'])
for n, a, g in (('Lalpet', 11.3036, 79.5569), ('Kattumannarkoil', 11.2790, 79.5520), ('Velankanni', 10.6830, 79.8430), ('Koyambedu', 13.0694, 80.1948), ('Kilambakkam', 12.8740, 80.0830), ('Tambaram', 12.9249, 80.1000)): city(n, a, g, 60000)
ncity = len(rows)-npo

# ---- Railway stations ----
RN = {'ALD': ('PRYJ', 'Prayagraj Jn', 'Allahabad'), 'MGS': ('DDU', 'Pt. Deen Dayal Upadhyaya Jn', 'Mughalsarai Mughal Sarai'), 'FD': ('AYC', 'Ayodhya Cantt', 'Faizabad'), 'AY': ('AY', 'Ayodhya Dham Jn', ''), 'HBJ': ('RKMP', 'Rani Kamlapati', 'Habibganj Bhopal'), 'CSTM': ('CSMT', 'Mumbai CSMT', 'Chhatrapati Shivaji Maharaj Terminus CST VT Bombay'), 'BCT': ('MMCT', 'Mumbai Central', 'Bombay'), 'JHS': ('VGLJ', 'Virangana Lakshmibai Jhansi Jn', 'Jhansi'), 'MAS': ('MAS', 'MGR Chennai Central', 'Chennai Central Madras'), 'MS': ('MS', 'Chennai Egmore', 'Madras'), 'SBC': ('SBC', 'KSR Bengaluru City Jn', 'Bangalore City Majestic'), 'BNC': ('BNC', 'Bengaluru Cantt', 'Bangalore'), 'UBL': ('UBL', 'SSS Hubballi Jn', 'Hubli'), 'MYS': ('MYS', 'Mysuru Jn', 'Mysore'), 'TVC': ('TVC', 'Thiruvananthapuram Central', 'Trivandrum'), 'KCVL': ('KCVL', 'Thiruvananthapuram North', 'Kochuveli Trivandrum'), 'NEM': ('NEM', 'Thiruvananthapuram South', 'Nemom Trivandrum'), 'NDLS': ('NDLS', 'New Delhi', ''), 'NZM': ('NZM', 'Hazrat Nizamuddin', 'Delhi'), 'TPJ': ('TPJ', 'Tiruchirappalli Jn', 'Trichy'), 'CUPJ': ('CUPJ', 'Cuddalore Port Jn', ''), 'PDY': ('PDY', 'Puducherry', 'Pondicherry'), 'MV': ('MV', 'Mayiladuthurai Jn', 'Mayavaram'), 'ERS': ('ERS', 'Ernakulam Jn', 'Kochi Cochin'), 'ERN': ('ERN', 'Ernakulam Town', 'Kochi Cochin'), 'CLT': ('CLT', 'Kozhikode', 'Calicut'), 'MAQ': ('MAQ', 'Mangaluru Central', 'Mangalore'), 'MAJN': ('MAJN', 'Mangaluru Jn', 'Mangalore'), 'BRC': ('BRC', 'Vadodara Jn', 'Baroda'), 'VSKP': ('VSKP', 'Visakhapatnam Jn', 'Vizag'), 'TN': ('TN', 'Thoothukudi', 'Tuticorin'), 'BSB': ('BSB', 'Varanasi Jn', 'Banaras Kashi'), 'MUV': ('BSBS', 'Banaras', 'Manduadih Varanasi'), 'KOAA': ('KOAA', 'Kolkata', 'Chitpur Calcutta'), 'SDAH': ('SDAH', 'Sealdah', 'Kolkata Calcutta'), 'HWH': ('HWH', 'Howrah Jn', 'Kolkata Calcutta'), 'TPTY': ('TPTY', 'Tirupati', ''), 'NCJ': ('NCJ', 'Nagercoil Jn', ''), 'ANG': ('ANG', 'Ahilyanagar', 'Ahmednagar Ahmadnagar'), 'AWB': ('CPSN', 'Chhatrapati Sambhajinagar', 'Aurangabad'), 'LTT': ('LTT', 'Mumbai Lokmanya Tilak Terminus', 'Kurla'), 'BGM': ('BGM', 'Belagavi', 'Belgaum'), 'GR': ('KLBG', 'Kalaburagi Jn', 'Gulbarga'), 'BAY': ('BAY', 'Ballari Jn', 'Bellary')}
BIG = 'MAS MS TBM NDLS NZM ANVT DLI SBC SMVB YPR BNC CSMT MMCT LTT BDTS DR DDR PUNE HWH SDAH KOAA HYB SC KCG TPJ MDU CBE ED SA TEN NCJ TJ KMU CDM MV VM CUPJ TVC ERS ERN CLT TCR MAQ BZA VSKP GNT TPTY RU BBS PURI CTC PNBE GAYA RNC TATA LKO CNB PRYJ BSB DDU AGC JP JU AII UDZ ADI ST BRC RJT BPL RKMP INDB GWL JBP NGP R ASR LDH JUC CDG UMB JAT SVDK DDN HW GHY DBRG MYS UBL MAO GKP AYC AY BSBS'.split()
XJ = [('SMVB', 'SMVT Bengaluru', 'Bangalore Baiyappanahalli', 12.9995, 77.6510, 'Karnataka'), ('SANG', 'Sairang', 'Aizawl', 23.8100, 92.6560, 'Mizoram')]
F = {f['properties']['code']: f for f in json.load(open(f'{S}/stations.json'))['features']}; codes = set()
BAD = re.compile(r'\b(siding|sdg|cabine?|block hut|goods|yard|catch|boundary|bypass)\b', re.I)
def station(code, name, st, lat, lng, alias=''):
    if code in codes: return
    codes.add(code); d = ''
    if lat: _, _, d, s2 = near(lat, lng); st = s2 or st
    add('r', code, name, ', '.join(x for x in ((d+' dist.') if d and fold(d) not in fold(name) else '', st) if x) or 'India', [code]+alias.split(' '), 60 if code in BIG else 20 if re.search(r'\bJn\b|Central|Terminus', name) else 5 if 'alt' in name else 10, lat, lng)
for c, n, al, a, g, st in XJ: station(c, n, st, a, g, al)
for code, f in F.items():
    p = f['properties']; name = clean(p['name'] or ''); ll = (f['geometry'] or {}).get('coordinates') or [None, None]; st = state(p.get('state') or '')
    if st == 'Bangladesh' or not re.fullmatch(r'[A-Z]{1,5}', code) or len(name) < 2 or (fold(name).upper() == code and not (len(name) > 3 and code in BIG)) or BAD.search(name): continue
    if code in RN: c, n, al = RN[code]; station(c, n, st, ll[1], ll[0], al); continue
    n = re.sub(r'\bJn\b\.?', 'Jn', re.sub(r'\bCant\b', 'Cantt', title(name))); al = ''
    for new, old in AL.items():
        for o in old.split(' '):
            if len(o) > 3 and re.search(rf'\b{o}\b', n, re.I): al += ' '+new
        if re.search(rf'\b{new}\b', n, re.I): al += ' '+old
    station(code, n, st, ll[1], ll[0], al.strip())
nst = len(rows)-npo-ncity

# ---- Airports of the world (every one with an IATA ticket code) ----
CN = {c['code']: c['name'] for c in csv.DictReader(open(f'{S}/countries.csv', encoding='utf-8'))}
HUB = set('MAA TRZ BLR BOM DEL HYD COK CCJ TRV CJB IXM CCU AMD GOI GOX PNQ JAI LKO GAU VTZ VGA TIR TCR CNN IXE DXB AUH SHJ DOH MCT SLL BAH KWI RUH JED MED DMM SIN KUL BKK DMK CMB DAC KTM MLE HKG LHR LGW STN MAN CDG FRA MUC AMS ZRH VIE IST SAW FCO MXP MAD BCN JFK EWR IAD ORD LAX SFO BOS DFW ATL YYZ YVR YUL SYD MEL BNE PER AKL CHC WLG NRT HND KIX ICN PEK PVG CAN CGK DPS MNL SGN HAN CAI JNB NBO ADD CPT GRU'.split())
OLD = {'MAA': 'Madras', 'BLR': 'Bangalore', 'BOM': 'Bombay', 'TRZ': 'Trichy', 'COK': 'Cochin Ernakulam', 'TRV': 'Trivandrum', 'CCJ': 'Calicut', 'CCU': 'Calcutta', 'IXE': 'Mangalore', 'MYQ': 'Mysore', 'TCR': 'Tuticorin', 'VTZ': 'Vizag', 'BDQ': 'Baroda', 'PNY': 'Pondicherry', 'JED': 'Makkah Mecca Umrah Hajj', 'MED': 'Madinah Medina Umrah'}
CITY = {'BLR': 'Bengaluru', 'TRZ': 'Tiruchirappalli', 'IXE': 'Mangaluru', 'MYQ': 'Mysuru', 'COK': 'Kochi', 'CCJ': 'Kozhikode', 'DXB': 'Dubai', 'DWC': 'Dubai World Central', 'LHR': 'London Heathrow', 'LGW': 'London Gatwick', 'STN': 'London Stansted', 'LTN': 'London Luton', 'LCY': 'London City', 'JFK': 'New York JFK', 'EWR': 'New York Newark', 'LGA': 'New York LaGuardia', 'GOI': 'Goa Dabolim', 'GOX': 'Goa Mopa', 'DEL': 'Delhi', 'NRT': 'Tokyo Narita', 'HND': 'Tokyo Haneda', 'CDG': 'Paris Charles de Gaulle', 'ORY': 'Paris Orly', 'SIN': 'Singapore', 'KUL': 'Kuala Lumpur', 'BKK': 'Bangkok Suvarnabhumi', 'DMK': 'Bangkok Don Mueang', 'IST': 'Istanbul', 'SAW': 'Istanbul Sabiha Gokcen', 'MED': 'Madinah', 'HKG': 'Hong Kong', 'ICN': 'Seoul Incheon', 'DPS': 'Bali Denpasar', 'MLE': 'Male Maldives', 'ZNZ': 'Zanzibar'}
seen = set(); A = [a for a in csv.DictReader(open(f'{S}/airports.csv', encoding='utf-8')) if re.fullmatch('[A-Z]{3}', a['iata_code']) and a['type'] != 'closed']
A.sort(key=lambda a: (a['scheduled_service'] != 'yes', {'large_airport': 0, 'medium_airport': 1}.get(a['type'], 2)))
for a in A:
    k = a['iata_code']
    if k in seen: continue
    seen.add(k); full = clean(a['name']); town = CITY.get(k) or clean(re.sub(r'\s*[(/,].*$', '', a['municipality'])) or full; c = CN.get(a['iso_country'], a['iso_country'])
    w = {'large_airport': 30, 'medium_airport': 20}.get(a['type'], 10)+(15 if a['scheduled_service'] == 'yes' else 0)+(40 if k in HUB else 0)+(5 if a['iso_country'] == 'IN' else 0)+(3 if k in ('LHR', 'JFK', 'DXB', 'HND') else 0)
    add('a', k, town, f'{full}, {c}', [k, a['municipality'], OLD.get(k, ''), full, c], w, float(a['latitude_deg']), float(a['longitude_deg']))
nair = len(rows)-npo-ncity-nst
rows = rows[npo:]+rows[:npo]   # airports, stations and cities are loaded first
for f in glob.glob(f'{OUT}/places-*.tsv.gz'): os.remove(f)
import hashlib
sums = []
for i in range(0, len(rows), PART):
    with open(f'{OUT}/places-{i//PART:03d}.tsv.gz', 'wb') as f, gzip.GzipFile(fileobj=f, mode='wb', mtime=0, filename='') as z: z.write(''.join('\t'.join(map(str, r))+'\n' for r in rows[i:i+PART]).encode())
    sums.append(hashlib.md5(open(f'{OUT}/places-{i//PART:03d}.tsv.gz', 'rb').read()).hexdigest())
ver = hashlib.md5('\n'.join('\t'.join(map(str, r)) for r in rows).encode()).hexdigest()[:10]
json.dump({'version': ver, 'md5': sums, 'parts': math.ceil(len(rows)/PART), 'rows': len(rows), 'airports': nair, 'stations': nst, 'cities': ncity, 'post_offices': npo, 'pincodes': len({r[1] for r in rows if r[0] == 'p'})}, open(f'{OUT}/places.json', 'w'), indent=1)
print(ver, len(rows), 'rows:', nair, 'airports,', nst, 'stations,', ncity, 'towns,', npo, 'post offices')
