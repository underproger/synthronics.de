// Minimal static build: assembles src/pages/*.html with src/layout.html,
// partials, inline icons, the catalogue data (src/data/catalog.json)
// and the before/after pairs (src/data/renovations.json)
// into ready-to-open HTML files in the repo root.
// Usage: node build.mjs   (no dependencies)
import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { join, basename } from 'node:path';

const root = new URL('.', import.meta.url).pathname;
const src = join(root, 'src');
const read = (p) => readFileSync(p, 'utf8');
const data = JSON.parse(read(join(src, 'data', 'catalog.json')));
const renovationsData = JSON.parse(read(join(src, 'data', 'renovations.json')));

const iconCache = new Map();
function icon(name, extraClass = '') {
  if (!iconCache.has(name)) {
    const file = join(src, 'icons', `${name}.svg`);
    if (!existsSync(file)) throw new Error(`Icon not found: ${name}`);
    const svg = read(file)
      .replace(/<!--[\s\S]*?-->/g, '')
      .replace(/\s*class="[^"]*"/, '')
      .replace(/\s*width="24"\s*height="24"/, '')
      .replace(/\n\s*/g, ' ')
      .replace(/\s+>/g, '>')
      .replace(/>\s+</g, '><')
      .trim();
    iconCache.set(name, svg);
  }
  return iconCache.get(name).replace('<svg', `<svg class="icon${extraClass ? ' ' + extraClass : ''}" aria-hidden="true" focusable="false"`);
}

/* ---------------------------------------------------------------- catalogue */
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const slug = (s) => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;
const brandModels = (b) => (b.series ? b.series.flatMap((s) => s.models) : b.models);
const typeModels = (t) => t.brands.flatMap(brandModels);
const findType = (id) => {
  const t = data.types.find((x) => x.id === id);
  if (!t) throw new Error(`Unknown instrument type: ${id}`);
  return t;
};
const splitName = (m) => {
  const i = m.indexOf(' (');
  return i > 0 ? { name: m.slice(0, i), alias: m.slice(i + 2, -1) } : { name: m, alias: '' };
};

function modelCard(type, brand, model) {
  const { name, alias } = splitName(model);
  return `<a class="model-card" href="model.html" data-set-link="model" data-brand="${brand.id}" data-model="${slug(model)}">`
    + `<span class="model-card__photo">${icon(type.icon, 'model-card__placeholder')}<span class="visually-hidden">Photo of the ${esc(brand.name)} ${esc(name)} to follow</span></span>`
    + `<span class="model-card__name">${esc(name)}${alias ? `<small>${esc(alias)}</small>` : ''}</span></a>`;
}
const modelGrid = (type, brand, models) => `<div class="model-grid">${models.map((m) => modelCard(type, brand, m)).join('')}</div>`;

function seriesBlocks(type, brand, idPrefix) {
  return brand.series.map((s) => `
          <div class="series" id="${idPrefix}-${slug(s.name)}">
            <h3 class="series__title">${esc(s.name)}<span class="series__count">${s.models.length}</span></h3>
            ${modelGrid(type, brand, s.models)}
          </div>`).join('');
}

function brandSection(type, brand) {
  const id = `${type.id}-${brand.id}`;
  const n = brandModels(brand).length;
  const more = brand.series ? `<a class="text-link" href="brand.html" data-set-keep>Roland ${type.name.toLowerCase()} by series${icon('chevron-right')}</a>` : '';
  const body = brand.series ? seriesBlocks(type, brand, id) : `\n          ${modelGrid(type, brand, brand.models)}`;
  return `
        <section class="brand-section" id="${id}" aria-labelledby="h-${id}">
          <header class="brand-section__head">
            <h2 class="brand-section__name" id="h-${id}">${esc(brand.name)}</h2>
            <span class="brand-section__count">${plural(n, 'model', 'models')}</span>
            ${more}
          </header>${body}
        </section>`;
}

function jumpNav(label, items) {
  return `
        <nav class="jump-nav" aria-label="${label}">
          <div class="jump-nav__inner">${items.map((i) => `<a class="filter-chip" href="#${i.id}">${esc(i.name)} <span class="filter-chip__count">${i.n}</span></a>`).join('')}</div>
        </nav>`;
}

const tokens = {
  typeCards() {
    return `<div class="type-grid">${data.types.map((t) => {
      const brands = t.brands.filter((b) => b.id !== 'other').map((b) => b.name);
      const names = brands.slice(0, 4).join(', ') + (brands.length > 4 ? ' and more' : '');
      return `
          <a class="type-card" href="${t.page}" data-set-keep>
            <span class="type-card__icon">${icon(t.icon)}</span>
            <span class="type-card__body">
              <span class="type-card__name">${esc(t.name)}</span>
              <span class="type-card__lead">${esc(t.lead)}</span>
              <span class="type-card__meta">${plural(typeModels(t).length, 'model', 'models')}: ${esc(names)}</span>
            </span>
            ${icon('chevron-right', 'type-card__chevron')}
          </a>`;
    }).join('')}
        </div>`;
  },
  typeSections(typeId) {
    const t = findType(typeId);
    return jumpNav('Brands', t.brands.map((b) => ({ id: `${t.id}-${b.id}`, name: b.name, n: brandModels(b).length })))
      + `\n        <div class="brand-sections">${t.brands.map((b) => brandSection(t, b)).join('')}\n        </div>`;
  },
  brandSeries(typeId, brandId) {
    const t = findType(typeId);
    const b = t.brands.find((x) => x.id === brandId);
    const id = `${t.id}-${b.id}`;
    return jumpNav('Series', b.series.map((s) => ({ id: `${id}-${slug(s.name)}`, name: s.name, n: s.models.length })))
      + `\n        <div class="brand-sections brand-sections--series">${seriesBlocks(t, b, id)}\n        </div>`;
  },
  typeLead: (typeId) => esc(findType(typeId).lead),
  typeCount: (typeId) => String(typeModels(findType(typeId)).length),
  typeName: (typeId) => esc(findType(typeId).name),
  categoryCards() {
    return `<div class="category-grid">${data.categories.map((c) => `
          <a class="category-card" href="category.html"><span class="category-card__icon">${icon(c.icon)}</span><span class="category-card__text"><span class="category-card__name">${esc(c.name)}</span><span class="category-card__note">${esc(c.note)}</span></span>${icon('chevron-right', 'category-card__chevron')}</a>`).join('')}
        </div>`;
  },
  categoryLinks: () => data.categories.map((c) => `<a href="category.html">${icon(c.icon)}${esc(c.name)}</a>`).join('\n'),
  categoryAside(activeId) {
    return data.categories.map((c) => `<a href="category.html"${c.id === activeId ? ' aria-current="page"' : ''}>${icon(c.icon)}${esc(c.name)}${icon('chevron-right')}</a>`).join('\n');
  },
  instrumentLinks: () => data.types.map((t) => `<a href="${t.page}">${icon(t.icon)}${esc(t.name)}</a>`).join('\n'),
  manufacturers() {
    const seen = new Map();
    data.types.forEach((t) => t.brands.forEach((b) => {
      if (b.id === 'other') return;
      const key = b.name.toLowerCase();
      if (!seen.has(key)) seen.set(key, { name: b.name, href: `${t.page}#${t.id}-${b.id}`, n: 0 });
      seen.get(key).n += brandModels(b).length;
    }));
    return `<div class="manufacturers">${[...seen.values()].map((b) => `<a class="filter-chip" href="${b.href}">${esc(b.name)} <span class="filter-chip__count">${b.n}</span></a>`).join('')}</div>`;
  },
};

function catalog(token) {
  const [name, ...args] = token.split(':');
  if (!tokens[name]) throw new Error(`Unknown catalogue token: ${token}`);
  return tokens[name](...args);
}

/* ---------------------------------------------------------------- renovations (before / after) */
function baFigure(it, { featured = false, lazy = true } = {}) {
  const r = (it.w / it.h).toFixed(4);
  const ld = lazy ? ' loading="lazy"' : '';
  const name = esc(it.name);
  const img = (side) => `<img class="ba__img" src="assets/img/renovations/${it.slug}-${side}.jpg" alt="${name} ${side} renovation" width="${it.w}" height="${it.h}"${ld}>`;
  return `<figure class="ba js-ba${featured ? ' ba--featured js-ba-hint' : ''}" style="--pos: 50%; --r: ${r}">
          <div class="ba__frame">
            ${img('after')}
            <div class="ba__before">${img('before')}</div>
            <span class="ba__label ba__label--before" aria-hidden="true">Before</span>
            <span class="ba__label ba__label--after" aria-hidden="true">After</span>
            <span class="ba__handle" aria-hidden="true"><span class="ba__knob">{{icon chevrons-left-right}}</span></span>
            <input class="ba__range" type="range" min="0" max="100" step="1" value="50" aria-label="${name}: move the divider between before and after">
            <button class="icon-btn ba__expand js-ba-open" type="button" aria-label="Enlarge ${name}">{{icon maximize-2}}</button>
          </div>
          <figcaption class="ba__caption">${name}</figcaption>
        </figure>`;
}
function renovations(token) {
  const [name, arg] = token.split(':');
  const featured = renovationsData.items.find((it) => it.featured);
  const rest = renovationsData.items.filter((it) => !it.featured);
  if (name === 'featured') return featured ? baFigure(featured, { featured: true, lazy: false }) : '';
  if (name === 'grid') return `<div class="ba-grid">\n${rest.slice(0, arg ? Number(arg) : undefined).map((it) => baFigure(it)).join('\n')}\n</div>`;
  throw new Error(`Unknown renovations token: ${token}`);
}

/* ---------------------------------------------------------------- templates */
function render(tpl, vars, depth = 0) {
  if (depth > 10) throw new Error('Include depth exceeded');
  // partials: {{> name}}
  tpl = tpl.replace(/\{\{>\s*([\w-]+)\s*\}\}/g, (_, name) =>
    render(read(join(src, 'partials', `${name}.html`)), vars, depth + 1));
  // conditionals: {{#if key}}...{{/if}}  /  {{#unless key}}...{{/unless}}
  tpl = tpl.replace(/\{\{#if (\w+)\}\}([\s\S]*?)\{\{\/if\}\}/g, (_, k, body) => (vars[k] ? body : ''));
  tpl = tpl.replace(/\{\{#unless (\w+)\}\}([\s\S]*?)\{\{\/unless\}\}/g, (_, k, body) => (vars[k] ? '' : body));
  // catalogue data: {{catalog:token:arg}}
  tpl = tpl.replace(/\{\{catalog:([\w:-]+)\}\}/g, (_, t) => catalog(t));
  // before/after pairs: {{renovations:featured}}, {{renovations:grid}}, {{renovations:grid:2}}
  tpl = tpl.replace(/\{\{renovations:([\w:-]+)\}\}/g, (_, t) => renovations(t));
  // icons: {{icon name}} or {{icon name extra-class}}
  tpl = tpl.replace(/\{\{icon ([\w-]+)(?: ([\w-]+))?\}\}/g, (_, n, c) => icon(n, c));
  // variables: {{key}}
  tpl = tpl.replace(/\{\{(\w+)\}\}/g, (m, k) => (k in vars ? vars[k] : m));
  return tpl;
}

const layout = read(join(src, 'layout.html'));
const pages = readdirSync(join(src, 'pages')).filter((f) => f.endsWith('.html'));

for (const file of pages) {
  let body = read(join(src, 'pages', file));
  const fm = body.match(/^<!--\s*(\{[\s\S]*?\})\s*-->\s*/);
  const meta = fm ? JSON.parse(fm[1]) : {};
  if (meta.setBase) meta.bodyAttrs = ` data-set-base="${meta.setBase}"`;
  if (fm) body = body.slice(fm[0].length);
  const vars = {
    title: 'Synthfix',
    description: '',
    bodyClass: '',
    nav: '',
    bodyAttrs: '',
    year: String(new Date().getFullYear()),
    ...meta,
  };
  vars.content = render(body, vars);
  let html = render(layout, vars);
  // mark the active navigation item
  if (vars.nav) {
    html = html.replace(new RegExp(`data-nav="${vars.nav}"`, 'g'), `data-nav="${vars.nav}" aria-current="page"`);
  }
  const left = html.match(/\{\{[^}]+\}\}/);
  if (left) throw new Error(`${file}: unresolved placeholder ${left[0]}`);
  writeFileSync(join(root, basename(file)), html);
  console.log('built', file);
}
