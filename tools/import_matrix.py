#!/usr/bin/env python3
"""Import the client's product matrix (SF-PROD-MATRIX.xlsx) into the site data.

Usage:  python3 tools/import_matrix.py [data-src/SF-PROD-MATRIX.xlsx]

Reads the three tabs and rewrites
  src/data/catalog.json   instrument types, brands, (Roland) series, models with
                          their parts, repair (REP) and restoration (RENO) flags
  src/data/products.json  one entry per SKU plus "on request" entries for
                          categories marked x that have no SKU yet

Rules (from the client):
  tab 1  overview: categories PCB PSU KNOB DUST.COV EL.PART KBD HARN ENCL, REP, RENO.
         A SKU in a cell is a product, x = several products or no SKU yet.
         Red model = remove from the site, green = new model.
  tab 2  knobs and electronic parts: the column headers are the SKUs, a number or x
         in a row means the part fits that model (the number is the quantity, unused).
  tab 3  PCBs and harnesses per model ("HARN: ..." cells are harnesses).
Models that only appear on tabs 2 and 3 are added as well.
Models that are not in the matrix at all stay on the site unchanged.
"""
import json
import re
import sys
from pathlib import Path

import openpyxl

ROOT = Path(__file__).resolve().parent.parent
XLSX = Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / 'data-src' / 'SF-PROD-MATRIX.xlsx'
CATALOG = ROOT / 'src' / 'data' / 'catalog.json'
PRODUCTS = ROOT / 'src' / 'data' / 'products.json'

RED = 'FFFDE9D9'
GREEN = 'FFEAF1DD'

CAT_BY_CODE = {
    'PCB': 'pcbs', 'PSU': 'psus', 'KNOB': 'knobs', 'DUST.COV': 'dust-covers',
    'EL.PART': 'electronic-parts', 'KBD': 'keyboards', 'HARN': 'harnesses', 'ENCL': 'enclosures',
}
SECTIONS = {'SYNTHS': 'synthesizers', 'EFFECTS': 'effects-units', 'DRUMS': 'drum-machines', 'SEQUENCER': 'sequencers'}
BRANDS = {
    'roland': ('roland', 'Roland'), 'korg': ('korg', 'KORG'), 'oberheim': ('oberheim', 'Oberheim'),
    'sci sequential': ('sequential', 'Sequential Circuits (SCI)'), 'yamaha': ('yamaha', 'Yamaha'),
    'moog': ('moog', 'Moog'), 'kawai/teisco': ('kawai', 'Kawai / Teisco'), 'arp': ('arp', 'ARP'),
    'elka': ('elka', 'Elka'), 'rhodes': ('rhodes', 'Rhodes'), 'other brands': ('other', 'Other brands'),
    'ams': ('ams', 'AMS'), 'eventide': ('eventide', 'Eventide'), 'e-mu': ('e-mu', 'E-mu'),
    'linn electronics': ('linn', 'Linn Electronics'), 'pearl': ('pearl', 'Pearl'),
}
# names in the matrix that mean a model already on the site, or a cleaner spelling
RENAME = {
    '770.0': '770', '2600.0': '2600', 'Godwin_StringConcert': 'Godwin String Concert',
    'Saturn 09': 'Saturn 09 (SA-09)', 'VP-330 MK-2': 'VP-330', 'Juno-1': 'Juno-1 (JU-1)', 'Juno-2': 'Juno-2 (JU-2)',
}
# one row on tab 1 that tab 2 lists as two models
SPLIT = {'Trident (all revs)': ['Trident Mk-1', 'Trident Mk-2']}
# brand-level marks on tab 1 go to these models
BRAND_ROW_TARGET = {'linn': ['Linndrum']}
# the sequencer section has no brand row
SECTION_DEFAULT_BRAND = {'sequencers': 'other'}

ROLAND_SERIES = [
    ('Juno series', lambda n: n.startswith('Juno')),
    ('Jupiter series', lambda n: n.startswith('Jupiter')),
    ('MKS series', lambda n: n.startswith('MKS')),
    ('Programmers', lambda n: n.startswith(('MPG', 'PG-'))),
    ('RS series', lambda n: n.startswith('RS-')),
    ('SH series', lambda n: n.startswith('SH-')),
]
MORE_ROLAND = 'More Roland synthesizers'

NEW_TYPES = {
    'sequencers': {'id': 'sequencers', 'page': 'sequencers.html', 'name': 'Sequencers', 'icon': 'sliders-vertical',
                   'lead': 'Replacement parts for vintage sequencers.', 'brands': []},
}


def key(name):
    """Compare model names without the alias in brackets, case, spaces or dashes."""
    base = re.sub(r'\(.*?\)', '', str(name))
    return re.sub(r'[^a-z0-9]', '', base.lower())


def slug(s):
    return re.sub(r'-+', '-', re.sub(r'[^a-z0-9]+', '-', str(s).lower())).strip('-')


def clean(v):
    if v is None:
        return None
    if isinstance(v, float):
        v = int(v) if v.is_integer() else v
    v = str(v).strip()
    return v or None


def fill(c):
    f = c.fill
    return f.fgColor.rgb if f is not None and f.fill_type and f.fgColor.type == 'rgb' else None


# ------------------------------------------------------------------ titles for SKUs
COLORS = {'RD': 'red', 'OR': 'orange', 'YE': 'yellow', 'WH': 'white', 'GN': 'green', 'TQ': 'turquoise',
          'VL': 'violet', 'GY': 'grey', 'BL': 'blue', 'BK': 'black', 'BR': 'brown'}
MAKERS = {'Rol': 'Roland', 'Korg': 'KORG', 'Kawai': 'Kawai', 'ARP': 'ARP', 'Oberheim': 'Oberheim'}
TITLE_OVERRIDES = {
    'Rol-bend-mod-cap 12479703 KT3-2': 'Roland bender modulation button cap (12479703 KT3-2)',
    'Rol-bend-lever': 'Roland bender lever',
    'Korg-lever-1': 'KORG lever',
    'PS-extension': 'PCB extension for KORG PS series',
    'PS-3100-jack-kit': 'Jack kit for KORG PS-3100',
    'PS-3100-pot-kit': 'Potentiometer kit for KORG PS-3100',
    'SF.MM5824': 'MM5824',
    'ARP-slide-newer': 'ARP slider knob, newer type',
    'Chroma-slide': 'Chroma slider knob',
    'SY-1-slide-pot-10KA': 'Slide potentiometer 10K A for Pearl Syncussion SY-1',
    'SY-1-slide-pot-100KA': 'Slide potentiometer 100K A for Pearl Syncussion SY-1',
    'SF.P61.18-pole-FFC': '18-pole FFC cable for KORG Poly 61',
    'SF.P61.6-pole-FFC': '6-pole FFC cable for KORG Poly 61',
    'SF.PS.pcb-ext': 'PCB extension cables for KORG PS series',
    'SF.JP-4.pcb-ext': 'PCB extension for Roland Jupiter 4',
}
PART_WORDS = [
    ('push-sel-cap', 'select button cap'), ('push-cap', 'push button cap'), ('rot-knob', 'rotary knob'),
    ('slide-knob', 'slider knob'), ('push-knob', 'push knob'),
]


def part_title(sku):
    """Readable name for a knob or electronic part from its SKU."""
    if sku in TITLE_OVERRIDES:
        return TITLE_OVERRIDES[sku]
    name, _, number = sku.partition(' ')
    tail = ''
    if number:
        bits = number.split(' ')
        size = [b for b in bits if b in ('big', 'small', 'biggest')]
        code = [b for b in bits if b not in ('big', 'small', 'biggest')]
        tail = (f', {size[0]}' if size else '') + (f' ({" ".join(code)})' if code else '')
    parts = name.split('-')
    maker = MAKERS.get(parts[0], parts[0])
    rest = '-'.join(parts[1:])
    m = re.match(r'SW-(toggle|slide)-(\d)-pos', rest)
    if m:
        return f'{maker} {m.group(1)} switch, {m.group(2)} positions'
    for raw, words in PART_WORDS:
        if rest.startswith(raw):
            extra = rest[len(raw):].strip('-')
            out = f'{maker} {words}'
            if extra:
                bits = extra.split('-')
                if bits[0] in COLORS:
                    out += f', {COLORS[bits[0]]}'
                elif bits[0] == 'alu':
                    out += ', aluminium' + (f' {bits[1].replace("mm", " mm")}' if len(bits) > 1 else '')
                elif bits[0] in ('big', 'small', 'biggest'):
                    out = f'{maker} {words}, {bits[0]}'
                else:
                    out += ' ' + extra.replace('No.', 'No. ')
            return out + tail
    return f'{maker} {rest.replace("-", " ")}{tail}'.strip()


def sku_title(sku, cat, models):
    if sku in TITLE_OVERRIDES:
        return TITLE_OVERRIDES[sku]
    fit = models[0] if len(models) == 1 else None
    if cat == 'psus':
        return f'Power supply unit for {fit}'
    if cat == 'dust-covers':
        return f'Dust cover set for {fit}'
    if cat == 'keyboards':
        return f'Keybed for {fit}'
    if cat == 'pcbs':
        code = re.sub(r'^SF\.', '', sku).replace('_', ' ').replace('.', ' ')
        head, _, rest = code.partition(' ')
        code = f"{PCB_PREFIX.get(head, head)} {rest}".strip()
        return f'PCB {code}'
    if cat == 'harnesses':
        code = re.sub(r'^SF\.', '', sku).replace('.', ' ')
        return f'Harness {code}'
    return part_title(sku)


PCB_PREFIX = {'Ody': 'Odyssey', 'P5': 'Prophet 5', 'M6': 'Matrix 6', 'JP-8': 'Jupiter 8'}


def is_electronic_part(sku):
    return bool(re.search(r'SW-|pot|jack|extension|MM5824', sku))


# ------------------------------------------------------------------ read the workbook
wb = openpyxl.load_workbook(XLSX)
ws1, ws2, ws3 = wb.worksheets[:3]

catalog = json.loads(CATALOG.read_text())
types = {t['id']: t for t in catalog['types']}
for tid, t in NEW_TYPES.items():
    types.setdefault(tid, json.loads(json.dumps(t)))

# matrix rows: one entry per (type, brand, model)
rows = []          # dicts: type, brand, name, removed, added, cells{cat: value}, rep, reno
removed_names = set()


def model_rows_tab1():
    cols = {}
    section = brand = None
    for r in ws1.iter_rows(min_row=1, max_row=ws1.max_row):
        a = r[0]
        name = clean(a.value)
        vals = {c.column_letter: clean(c.value) for c in r[1:11]}
        if any(v in CAT_BY_CODE or v in ('REP', 'SER', 'RENO') for v in vals.values() if v):
            cols = {k: v for k, v in vals.items() if v}
            continue
        if not name:
            continue
        up = name.upper().replace("'", '')
        if up.rstrip('S') + 'S' in SECTIONS or up in SECTIONS:
            section = SECTIONS.get(up) or SECTIONS.get(up.rstrip('S') + 'S')
            brand = SECTION_DEFAULT_BRAND.get(section)
            continue
        if name.lower() in BRANDS:
            brand = BRANDS[name.lower()][0]
            marks = {cols[k]: v for k, v in vals.items() if v and k in cols}
            if marks:
                yield {'brand_marks': marks, 'type': section, 'brand': brand}
            if fill(a) == GREEN:
                yield {'new_brand': brand, 'type': section}
            continue
        cells = {}
        rep = reno = None
        for k, v in vals.items():
            if not v or k not in cols:
                continue
            code = cols[k]
            if code in ('REP', 'SER'):
                rep = v
            elif code == 'RENO':
                reno = v
            else:
                cells[CAT_BY_CODE[code]] = v
        yield {'type': section, 'brand': brand, 'name': RENAME.get(name, name), 'raw': name,
               'removed': fill(a) == RED, 'added': fill(a) == GREEN, 'cells': cells, 'rep': rep, 'reno': reno}


brand_marks = []
for row in model_rows_tab1():
    if 'brand_marks' in row:
        brand_marks.append(row)
        continue
    if 'new_brand' in row:
        continue
    if row['name'] in SPLIT:
        for n in SPLIT[row['name']]:
            rows.append({**row, 'name': n})
        continue
    rows.append(row)

for bm in brand_marks:
    for r in rows:
        if r['brand'] == bm['brand'] and r['type'] == bm['type'] and r['name'] in BRAND_ROW_TARGET.get(bm['brand'], []):
            for code, v in bm['brand_marks'].items():
                if code in ('REP', 'SER'):
                    r['rep'] = r['rep'] or v
                elif code == 'RENO':
                    r['reno'] = r['reno'] or v

by_key = {}
for r in rows:
    by_key.setdefault(key(r['name']), []).append(r)


def find_row(name, type_hint=None):
    name = RENAME.get(name, name)
    cands = by_key.get(key(name), [])
    if type_hint:
        typed = [c for c in cands if c['type'] == type_hint]
        cands = typed or cands
    return cands[0] if cands else None


# tab 2: knobs and electronic parts -----------------------------------------
fits = {}   # sku -> {'cat':..., 'models': [row,...]}
extra_rows = []


def tab_rows(ws, header_check):
    section = None
    brand = None
    header = {}
    for r in ws.iter_rows(min_row=1, max_row=ws.max_row):
        name = clean(r[0].value)
        vals = {c.column_letter: clean(c.value) for c in r[1:]}
        vals = {k: v for k, v in vals.items() if v}
        if header_check(name, vals):
            header = vals
            continue
        if not name:
            continue
        up = name.upper()
        if up in SECTIONS or up.rstrip('S') + 'S' in SECTIONS:
            section = SECTIONS.get(up) or SECTIONS.get(up.rstrip('S') + 'S')
            brand = SECTION_DEFAULT_BRAND.get(section)
            continue
        if name.lower() in BRANDS:
            brand = BRANDS[name.lower()][0]
            continue
        yield section, brand, name, r[0], vals, header


def ensure_row(section, brand, name, cell):
    row = find_row(name, section)
    if row is None:
        row = {'type': section or 'synthesizers', 'brand': brand, 'name': RENAME.get(name, name), 'raw': name,
               'removed': fill(cell) == RED and False, 'added': True, 'cells': {}, 'rep': None, 'reno': None,
               'source': 'tab2/3'}
        rows.append(row)
        by_key.setdefault(key(row['name']), []).append(row)
        extra_rows.append(row)
    return row


for section, brand, name, cell, vals, header in tab_rows(ws2, lambda n, v: not n and len(v) >= 1 and all(not re.fullmatch(r'[\d.x]+', x) for x in v.values())):
    if fill(cell) == RED and find_row(name, section) is None:
        continue
    row = ensure_row(section, brand, name, cell)
    for col, v in vals.items():
        sku = header.get(col)
        if not sku:
            continue
        cat = 'electronic-parts' if is_electronic_part(sku) else 'knobs'
        entry = fits.setdefault(sku, {'cat': cat, 'rows': []})
        if row not in entry['rows']:
            entry['rows'].append(row)

# tab 3: PCBs and harnesses ---------------------------------------------------
harness_all = []
for section, brand, name, cell, vals, header in tab_rows(ws3, lambda n, v: not n and list(v.values()) == ['PCB']):
    row = ensure_row(section, brand, name, cell)
    for col, v in vals.items():
        if v.upper().startswith('HARN:'):
            rest = v.split(':', 1)[1].strip()
            if rest.lower() == 'all available':
                harness_all.append(row)
            else:
                for sku in [s.strip() for s in rest.split(',') if s.strip()]:
                    entry = fits.setdefault(sku, {'cat': 'harnesses', 'rows': []})
                    if row not in entry['rows']:
                        entry['rows'].append(row)
        else:
            sku = v.strip()
            entry = fits.setdefault(sku, {'cat': 'pcbs', 'rows': []})
            if row not in entry['rows']:
                entry['rows'].append(row)

# tab 1 cells that are SKUs or part names -------------------------------------
NOTE_CELLS = {'inquire dims': 'Dimensions on request'}
requests = []   # (row, cat, note)
for row in rows:
    if row['removed']:
        continue
    for cat, v in row['cells'].items():
        if v.lower() == 'x' or v.lower() in NOTE_CELLS or v == 'slide pots':
            continue
        entry = fits.setdefault(v, {'cat': cat, 'rows': []})
        if row not in entry['rows']:
            entry['rows'].append(row)

# x without a SKU anywhere -> "on request"
row_cats = {}
for sku, e in fits.items():
    for r in e['rows']:
        row_cats.setdefault(id(r), set()).add(e['cat'])
for row in rows:
    if row['removed']:
        continue
    have = row_cats.get(id(row), set())
    for cat, v in row['cells'].items():
        if cat in have:
            continue
        if v.lower() == 'x' or v.lower() in NOTE_CELLS:
            requests.append((row, cat, NOTE_CELLS.get(v.lower())))
    if row in harness_all and 'harnesses' not in have and not any(q[0] is row and q[1] == 'harnesses' for q in requests):
        requests.append((row, 'harnesses', None))

# ------------------------------------------------------------------ write catalog.json
def split_name(n):
    m = re.match(r'^(.*?)\s*\((.+)\)\s*$', n)
    return (m.group(1), m.group(2)) if m else (n, None)


used_ids = set()


def model_id(brand, name):
    base = slug(f'{brand}-{split_name(name)[0]}')
    mid = base
    i = 2
    while mid in used_ids:
        mid = f'{base}-{i}'
        i += 1
    used_ids.add(mid)
    return mid


def existing_models(t):
    """(brand_id, brand_name, [names]) from the current catalogue, series flattened."""
    out = []
    for b in t['brands']:
        names = []
        if 'series' in b:
            for s in b['series']:
                names += [m['name'] if isinstance(m, dict) else m for m in s['models']]
        else:
            names = [m['name'] if isinstance(m, dict) else m for m in b['models']]
        out.append((b['id'], b['name'], names))
    return out


brand_names = {v[0]: v[1] for v in BRANDS.values()}
report = {'removed': [], 'added': [], 'kept_not_in_matrix': [], 'renamed': []}
new_types = []
for tid in ['synthesizers', 'effects-units', 'drum-machines', 'sequencers']:
    t = types[tid]
    old = existing_models(t)
    old_brand_names = {bid: bname for bid, bname, _ in old}
    order = []          # brand ids in output order
    models = {}         # brand id -> list of model names
    matrix_rows = [r for r in rows if r['type'] == tid]
    for r in matrix_rows:
        if r['brand'] not in order:
            order.append(r['brand'])
        if r['removed']:
            report['removed'].append(f"{tid}: {brand_names.get(r['brand'], r['brand'])} {r['name']}")
            continue
        models.setdefault(r['brand'], []).append(r['name'])
    for bid, bname, names in old:
        if bid not in order:
            order.append(bid)
        known = {key(n) for n in models.get(bid, [])} | {key(r['name']) for r in matrix_rows if r['brand'] == bid}
        for n in names:
            if key(n) in {key(x) for x in sum(SPLIT.values(), [])} or n in SPLIT:
                continue
            if key(n) not in known:
                models.setdefault(bid, []).append(n)
                report['kept_not_in_matrix'].append(f'{tid}: {bname} {n}')
    for r in matrix_rows:
        if r['added'] and not r['removed']:
            report['added'].append(f"{tid}: {brand_names.get(r['brand'], r['brand'])} {r['name']}")
    out_brands = []
    for bid in order:
        names = models.get(bid, [])
        if not names:
            continue
        bname = old_brand_names.get(bid) or brand_names.get(bid, bid)
        entries = []
        for n in names:
            r = next((x for x in matrix_rows if x['brand'] == bid and x['name'] == n and not x['removed']), None)
            mid = model_id(bid, n)
            m = {'id': mid, 'name': n}
            if r:
                r['id'] = mid
                r['brand_name'] = bname
                r['type_id'] = tid
                if r['rep']:
                    m['rep'] = r['rep'] if r['rep'].lower() != 'x' else True
                if r['reno']:
                    m['reno'] = True
                if r['added']:
                    m['new'] = True
            entries.append(m)
        b = {'id': bid, 'name': bname}
        if tid == 'synthesizers' and bid == 'roland':
            series = [{'name': s, 'models': []} for s, _ in ROLAND_SERIES] + [{'name': MORE_ROLAND, 'models': []}]
            for m in entries:
                idx = next((i for i, (_, test) in enumerate(ROLAND_SERIES) if test(m['name'])), len(ROLAND_SERIES))
                series[idx]['models'].append(m)
            b['series'] = [s for s in series if s['models']]
        else:
            b['models'] = entries
        out_brands.append(b)
    t = {k: v for k, v in t.items() if k != 'brands'}
    t['brands'] = out_brands
    new_types.append(t)

for c in catalog['categories']:
    c['code'] = next(k for k, v in CAT_BY_CODE.items() if v == c['id'])
catalog['types'] = [t for t in new_types if t['brands']]
CATALOG.write_text(json.dumps(catalog, indent=2, ensure_ascii=False) + '\n')

# ------------------------------------------------------------------ write products.json
def label(r):
    name = split_name(r['name'])[0]
    return name if r['brand'] == 'other' else f"{r['brand_name']} {name}"


products = []
for sku, e in fits.items():
    rs = [r for r in e['rows'] if not r['removed'] and r.get('id')]
    if not rs:
        continue
    products.append({
        'sku': sku,
        'id': slug(sku),
        'category': e['cat'],
        'title': sku_title(sku, e['cat'], [label(r) for r in rs]),
        'models': [r['id'] for r in rs],
    })
cat_order = [c['id'] for c in catalog['categories']]
products.sort(key=lambda p: (cat_order.index(p['category']), p['title'].lower()))
req = [{'id': f"{r['id']}--{cat}", 'model': r['id'], 'category': cat, **({'note': note} if note else {})}
       for r, cat, note in requests if r.get('id')]
PRODUCTS.write_text(json.dumps({'products': products, 'requests': req}, indent=2, ensure_ascii=False) + '\n')

# ------------------------------------------------------------------ report
print(f'models: {sum(1 for r in rows if not r["removed"] and r.get("id"))} from the matrix')
print(f'products: {len(products)}, on request: {len(req)}')
for k, v in report.items():
    print(f'\n{k} ({len(v)}):')
    for x in v:
        print('  ', x)
missing = [r['raw'] for r in rows if not r['removed'] and not r.get('id')]
if missing:
    print('\nnot placed:', missing)
