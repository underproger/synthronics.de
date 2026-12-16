// Minimal static build (no dependencies): node build.mjs
//
// 1. src/pages/*.html + src/layout.html + partials → ready HTML files in the repo root.
// 2. Pages generated from the data files:
//      src/data/catalog.json   instrument types, brands, series, models (tools/import_matrix.py)
//      src/data/products.json  products by SKU and "on request" entries (tools/import_matrix.py)
//      src/data/content.json   texts, photos and before/after pairs added by hand
//    → models/, products/, categories/, repairs/, restorations/, gear/
// Pages in those folders get "../" in front of every relative link.
import { readFileSync, writeFileSync, readdirSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import { join, dirname } from 'node:path';

const root = new URL('.', import.meta.url).pathname;
const src = join(root, 'src');
const read = (p) => readFileSync(p, 'utf8');
const json = (name) => JSON.parse(read(join(src, 'data', name)));
const data = json('catalog.json');
const { products, requests } = json('products.json');
const content = json('content.json');

/* ---------------------------------------------------------------- helpers */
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
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const slug = (s) => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;
const splitName = (m) => {
  const i = m.indexOf(' (');
  return i > 0 && m.endsWith(')') ? { name: m.slice(0, i), alias: m.slice(i + 2, -1) } : { name: m, alias: '' };
};
const brandModels = (b) => (b.series ? b.series.flatMap((s) => s.models) : b.models);
const typeModels = (t) => t.brands.flatMap(brandModels);
const findType = (id) => {
  const t = data.types.find((x) => x.id === id);
  if (!t) throw new Error(`Unknown instrument type: ${id}`);
  return t;
};
const cats = new Map(data.categories.map((c) => [c.id, c]));
// small copy of a photo for cards, if tools/add_images.py made one
const smallImage = (path) => {
  const sm = path.replace(/(\.\w+)$/, '-sm$1');
  return existsSync(join(root, sm)) ? sm : path;
};

/* ---------------------------------------------------------------- indexes */
const models = new Map(); // id → { model, brand, type, series }
data.types.forEach((t) => t.brands.forEach((b) => {
  (b.series || [{ name: null, models: b.models }]).forEach((s) => s.models.forEach((m) => {
    models.set(m.id, { model: m, brand: b, type: t, series: s.name });
  }));
}));
const modelLabel = (id) => {
  const { model, brand } = models.get(id);
  const { name } = splitName(model.name);
  return brand.id === 'other' ? name : `${brand.name} ${name}`;
};
const productsByModel = new Map();
const requestsByModel = new Map();
const productHref = (p) => `products/${p.id}.html`;
products.forEach((p) => {
  p.models = p.models.filter((id) => models.has(id));
  p.content = content.products[p.sku] || null;
  if (p.content?.title) p.title = p.content.title;
  p.models.forEach((id) => {
    if (!productsByModel.has(id)) productsByModel.set(id, []);
    productsByModel.get(id).push(p);
  });
});
requests.forEach((r) => {
  if (!models.has(r.model)) return;
  if (!requestsByModel.has(r.model)) requestsByModel.set(r.model, []);
  requestsByModel.get(r.model).push(r);
});
const repairContent = content.repairs || {};
const gear = content.gear || [];

/* ---------------------------------------------------------------- shared markup */
const crumbs = (items) => `
      <nav class="crumbs" aria-label="Breadcrumb">
        <ol>
          ${items.map(([label, href], i) => (i === items.length - 1
    ? `<li><span aria-current="page">${esc(label)}</span></li>`
    : `<li><a href="${href}">${esc(label)}</a></li>`)).join('\n          ')}
        </ol>
      </nav>`;

const modelHref = (id) => `models/${id}.html`;
const brandAnchor = (id) => {
  const { type, brand } = models.get(id);
  return `${type.page}#${type.id}-${brand.id}`;
};

function inquiryItem(id, brand, title, sku, img, url) {
  return esc(JSON.stringify({ id, brand, title, sku, img, url }));
}

function fitText(ids) {
  if (ids.length === 1) return modelLabel(ids[0]);
  if (ids.length === 2) return `${modelLabel(ids[0])}, ${modelLabel(ids[1])}`;
  return `${modelLabel(ids[0])} and ${ids.length - 1} more`;
}

function productMedia(p, cls = 'product-card__media') {
  const img = p.content?.images?.[0];
  if (img) {
    const contain = img.contain ? ` ${cls}--contain` : '';
    return `<span class="${cls}${contain}"><img src="${smallImage(img.src)}" alt="" width="${img.w}" height="${img.h}" loading="lazy"></span>`;
  }
  return `<span class="${cls} ${cls}--icon">${icon(cats.get(p.category).icon)}</span>`;
}

const facetAttrs = (ids) => {
  const uniq = (xs) => [...new Set(xs)].join(' ');
  return ` data-type="${uniq(ids.map((id) => models.get(id).type.id))}" data-brand="${uniq(ids.map((id) => models.get(id).brand.id))}" data-model="${uniq(ids)}"`;
};

function productCard(p, { facets = true, showFit = true } = {}) {
  return `
          <a class="product-card" href="${productHref(p)}" data-cat="${p.category}"${facets ? facetAttrs(p.models) : ''}>
            ${productMedia(p)}
            <span class="product-card__body">${showFit ? `
              <span class="product-card__fit">${esc(fitText(p.models))}</span>` : ''}
              <span class="product-card__title">${esc(p.title)}</span>
              <span class="product-card__sku">${esc(p.sku)}</span>
            </span>
          </a>`;
}

function requestCard(r, { facets = true, showFit = true } = {}) {
  const c = cats.get(r.category);
  const label = modelLabel(r.model);
  const title = `${c.name} for ${label}`;
  const item = inquiryItem(`request-${r.id}`, models.get(r.model).brand.name, title, 'on request', `assets/img/placeholders/${c.id}.svg`, modelHref(r.model));
  return `
          <div class="product-card product-card--request" data-cat="${r.category}"${facets ? facetAttrs([r.model]) : ''}>
            <span class="product-card__media product-card__media--icon">${icon(c.icon)}</span>
            <span class="product-card__body">${showFit ? `
              <span class="product-card__fit">${esc(label)}</span>` : ''}
              <span class="product-card__title">${esc(c.name)}</span>
              <span class="product-card__note">${esc(r.note || 'Several parts available. Ask us for details.')}</span>
              <form class="js-add-to-inquiry" action="inquiry.html" data-item="${item}">
                <button class="btn btn--small btn--ghost" type="submit">${icon('shopping-cart')}Add to inquiry</button>
              </form>
            </span>
          </div>`;
}

function emptyNote(text) {
  return `
          <div class="empty-note filter-empty js-filter-empty" hidden>
            ${icon('info')}
            <p>${text} <button type="button" class="js-filter-reset">Reset filters</button></p>
          </div>`;
}

function chips(key, options, labelId, label) {
  return `
            <div class="filter-group" role="group" aria-labelledby="${labelId}">
              <span class="filter-label" id="${labelId}">${label}</span>
              <div class="filter-chips">
                <button class="filter-chip" type="button" data-filter="${key}" data-value="" aria-pressed="true">All</button>
                ${options.map(([v, n]) => `<button class="filter-chip" type="button" data-filter="${key}" data-value="${v}" aria-pressed="false">${esc(n)}</button>`).join('\n                ')}
              </div>
            </div>`;
}

/* ---------------------------------------------------------------- before / after */
function baFigure(pair, { labels = ['Before', 'After'], name = '', caption = '', hint = false } = {}) {
  const r = (pair.w / pair.h).toFixed(4);
  const [lb, la] = labels;
  const n = esc(name);
  return `<figure class="ba js-ba${hint ? ' js-ba-hint' : ''}" style="--pos: 50%; --r: ${r}">
          <div class="ba__frame">
            <img class="ba__img" src="${pair.after}" alt="${n}, ${esc(la.toLowerCase())}" width="${pair.w}" height="${pair.h}" loading="lazy">
            <div class="ba__before"><img class="ba__img" src="${pair.before}" alt="${n}, ${esc(lb.toLowerCase())}" width="${pair.w}" height="${pair.h}" loading="lazy"></div>
            <span class="ba__label ba__label--before" aria-hidden="true">${esc(lb)}</span>
            <span class="ba__label ba__label--after" aria-hidden="true">${esc(la)}</span>
            <span class="ba__handle" aria-hidden="true"><span class="ba__knob">${icon('chevrons-left-right')}</span></span>
            <input class="ba__range" type="range" min="0" max="100" step="1" value="50" aria-label="${n}: move the divider between ${esc(lb.toLowerCase())} and ${esc(la.toLowerCase())}">
            <button class="icon-btn ba__expand js-ba-open" type="button" aria-label="Enlarge ${n}">${icon('maximize-2')}</button>
          </div>${caption ? `
          <figcaption class="ba__caption">${esc(caption)}</figcaption>` : ''}
        </figure>`;
}

/* ---------------------------------------------------------------- catalogue blocks */
function modelCard(type, brand, model, { href = modelHref(model.id), meta = null } = {}) {
  const { name, alias } = splitName(model.name);
  let info = meta;
  if (info === null) {
    const n = (productsByModel.get(model.id) || []).length;
    const req = (requestsByModel.get(model.id) || []).length;
    info = n ? plural(n, 'part', 'parts') : (req ? 'On request' : '');
  }
  return `<a class="model-card" href="${href}">`
    + `<span class="model-card__photo">${icon(type.icon, 'model-card__placeholder')}<span class="visually-hidden">Photo of the ${esc(brand.name)} ${esc(name)} to follow</span></span>`
    + `<span class="model-card__name">${esc(name)}${alias ? `<small>${esc(alias)}</small>` : ''}${info ? `<span class="model-card__meta">${esc(info)}</span>` : ''}</span></a>`;
}
const modelGrid = (type, brand, list, opts) => `<div class="model-grid">${list.map((m) => modelCard(type, brand, m, opts?.(m))).join('')}</div>`;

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
  const more = brand.series ? `<a class="text-link" href="brand.html">Roland ${type.name.toLowerCase()} by series${icon('chevron-right')}</a>` : '';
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

// models that have a repair (rep) or restoration (reno) page, by type and brand
function serviceSections(kind) {
  const dir = kind === 'rep' ? 'repairs' : 'restorations';
  const groups = data.types.map((t) => ({
    t,
    brands: t.brands.map((b) => ({ b, list: brandModels(b).filter((m) => m[kind]) })).filter((x) => x.list.length),
  })).filter((g) => g.brands.length);
  const nav = jumpNav('Instruments', groups.map((g) => ({ id: `${dir}-${g.t.id}`, name: g.t.name, n: g.brands.reduce((s, x) => s + x.list.length, 0) })));
  return nav + groups.map((g) => `
        <section class="service-group" id="${dir}-${g.t.id}" aria-labelledby="h-${dir}-${g.t.id}">
          <h2 class="service-group__title" id="h-${dir}-${g.t.id}">${icon(g.t.icon)}${esc(g.t.name)}</h2>
          ${g.brands.map(({ b, list }) => `
          <div class="series">
            <h3 class="series__title">${esc(b.name)}<span class="series__count">${list.length}</span></h3>
            ${modelGrid(g.t, b, list, (m) => ({ href: `${dir}/${m.id}.html`, meta: kind === 'rep' && repairContent[m.id] ? 'PDF report' : '' }))}
          </div>`).join('')}
        </section>`).join('');
}

const categoryHref = (id) => `categories/${id}.html`;

const tokens = {
  typeCards() {
    return `<div class="type-grid">${data.types.map((t) => {
      const brands = t.brands.filter((b) => b.id !== 'other').map((b) => b.name);
      const names = brands.length ? brands.slice(0, 4).join(', ') + (brands.length > 4 ? ' and more' : '') : 'Other brands';
      return `
          <a class="type-card" href="${t.page}">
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
  serviceSections,
  serviceCount: (kind) => String(data.types.reduce((s, t) => s + typeModels(t).filter((m) => m[kind]).length, 0)),
  categoryCards() {
    return `<div class="category-grid">${data.categories.map((c) => `
          <a class="category-card" href="${categoryHref(c.id)}"><span class="category-card__icon">${icon(c.icon)}</span><span class="category-card__text"><span class="category-card__name">${esc(c.name)}</span><span class="category-card__note">${esc(c.note)}</span></span>${icon('chevron-right', 'category-card__chevron')}</a>`).join('')}
        </div>`;
  },
  categoryLinks: () => data.categories.map((c) => `<a href="${categoryHref(c.id)}">${icon(c.icon)}${esc(c.name)}</a>`).join('\n'),
  categoryAside(activeId) {
    return data.categories.map((c) => `<a href="${categoryHref(c.id)}"${c.id === activeId ? ' aria-current="page"' : ''}>${icon(c.icon)}${esc(c.name)}${icon('chevron-right')}</a>`).join('\n');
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
  gearCards() {
    return `<div class="product-grid">${gear.map((g) => `
          <a class="product-card" href="gear/${g.id}.html">
            <span class="product-card__media"><img src="${smallImage(g.images[0].src)}" alt="" width="${g.images[0].w}" height="${g.images[0].h}" loading="lazy"></span>
            <span class="product-card__body">
              <span class="product-card__fit">${esc(modelLabel(g.model))}</span>
              <span class="product-card__title">${esc(g.headline || g.title)}</span>
              ${g.serial ? `<span class="product-card__sku">S/N ${esc(g.serial)}</span>` : ''}
            </span>
          </a>`).join('')}
        </div>`;
  },
};

function catalog(token) {
  const [name, ...args] = token.split(':');
  if (!tokens[name]) throw new Error(`Unknown catalogue token: ${token}`);
  return tokens[name](...args);
}

/* ---------------------------------------------------------------- templates */
function render(tpl, vars, depth = 0) {
  if (depth > 10) throw new Error('Include depth exceeded');
  tpl = tpl.replace(/\{\{>\s*([\w-]+)\s*\}\}/g, (_, name) => render(read(join(src, 'partials', `${name}.html`)), vars, depth + 1));
  tpl = tpl.replace(/\{\{#if (\w+)\}\}([\s\S]*?)\{\{\/if\}\}/g, (_, k, body) => (vars[k] ? body : ''));
  tpl = tpl.replace(/\{\{#unless (\w+)\}\}([\s\S]*?)\{\{\/unless\}\}/g, (_, k, body) => (vars[k] ? '' : body));
  tpl = tpl.replace(/\{\{catalog:([\w:-]+)\}\}/g, (_, t) => catalog(t));
  tpl = tpl.replace(/\{\{icon ([\w-]+)(?: ([\w-]+))?\}\}/g, (_, n, c) => icon(n, c));
  tpl = tpl.replace(/\{\{(\w+)\}\}/g, (m, k) => (k in vars ? vars[k] : m));
  return tpl;
}

// pages one folder down: put "../" in front of relative links
function relink(html, prefix) {
  return html.replace(/\b(href|src|action|data-full)="([^"]*)"/g, (m, attr, url) => {
    if (!url || /^(?:[a-z][a-z0-9+.-]*:|\/|#)/i.test(url)) return m;
    return `${attr}="${prefix}${url}"`;
  });
}

const layout = read(join(src, 'layout.html'));
const written = [];
function writePage(path, body, meta = {}) {
  const depth = path.split('/').length - 1;
  const prefix = '../'.repeat(depth);
  const vars = {
    title: 'Synthfix', description: '', bodyClass: '', nav: '', bodyAttrs: '', root: prefix,
    year: String(new Date().getFullYear()), ...meta,
  };
  vars.content = render(body, vars);
  let html = render(layout, vars);
  if (vars.nav) html = html.replace(new RegExp(`data-nav="${vars.nav}"`, 'g'), `data-nav="${vars.nav}" aria-current="page"`);
  const left = html.match(/\{\{[^}]+\}\}/);
  if (left) throw new Error(`${path}: unresolved placeholder ${left[0]}`);
  if (depth) html = relink(html, prefix);
  const out = join(root, path);
  mkdirSync(dirname(out), { recursive: true });
  writeFileSync(out, html);
  written.push(path);
}

/* ---------------------------------------------------------------- generated pages */
function modelPage(id) {
  const { model, brand, type } = models.get(id);
  const { name, alias } = splitName(model.name);
  const list = productsByModel.get(id) || [];
  const reqs = requestsByModel.get(id) || [];
  const present = data.categories.filter((c) => list.some((p) => p.category === c.id) || reqs.some((r) => r.category === c.id));
  const total = list.length + reqs.length;
  const links = [
    model.rep ? `<a href="repairs/${id}.html">${icon('wrench')}Repair${icon('chevron-right')}</a>` : '',
    model.reno ? `<a href="restorations/${id}.html">${icon('paintbrush')}Full restoration${icon('chevron-right')}</a>` : '',
    `<a href="repair-service.html">${icon('send')}Send an inquiry${icon('chevron-right')}</a>`,
  ].filter(Boolean).join('\n              ');
  const grid = total ? `
        <div class="js-catalog-filter">
          <div class="filter-bar">
            ${chips('cat', present.map((c) => [c.id, c.name]), 'f-cat', 'Category')}
            <p class="filter-count" aria-live="polite"><strong class="js-filter-count">${total}</strong> <span class="js-filter-noun">${total === 1 ? 'product' : 'products'}</span></p>
          </div>
          <div class="product-grid">${list.map((p) => productCard(p, { facets: false, showFit: p.models.length > 1 })).join('')}${reqs.map((r) => requestCard(r, { facets: false, showFit: false })).join('')}
          </div>${emptyNote('No spare parts for this selection yet.')}
        </div>` : `
        <div class="empty-note">
          ${icon('info')}
          <p>No spare parts listed for this model yet. <a href="repair-service.html">Send us an inquiry</a> and we will check what we can do.</p>
        </div>`;
  const body = `
    <div class="wrap pb-section">${crumbs([['Home', 'index.html'], ['Spare parts', 'brands.html'], [type.name, type.page], [brand.name, brandAnchor(id)], [name, '']])}

      <header class="page-head">
        <span class="page-head__context">${esc(brand.name)}</span>
        <h1 class="display">${esc(name)}${alias ? ` <span class="display__alias">${esc(alias)}</span>` : ''}</h1>
      </header>

      <div class="with-aside">
        <aside class="aside-card" aria-label="About this model">
          <div class="aside-card__media model-photo">${icon(type.icon, 'model-card__placeholder')}<span class="model-photo__label">Model photo</span></div>
          <div class="aside-card__body">
            <p class="aside-card__title">${esc(name)}</p>
            <nav class="aside-links" aria-label="More for this model">
              ${links}
            </nav>
          </div>
        </aside>
${grid}
      </div>
    </div>`;
  writePage(`models/${id}.html`, body, { title: `${modelLabel(id)} – spare parts`, nav: 'spare-parts', bodyClass: 'page-catalogue' });
}

function galleryBlock(title, images, fallbackIcon) {
  if (!images?.length) {
    return `
        <div class="gallery">
          <figure class="gallery__main gallery__main--icon">${icon(fallbackIcon)}<figcaption class="visually-hidden">Photos to follow</figcaption></figure>
        </div>`;
  }
  const alt = (im) => esc(im.alt || im.caption || title);
  const first = images[0];
  return `
        <div class="gallery js-gallery">
          <figure class="gallery__main${first.contain ? ' is-contain' : ''}">
            <button type="button" aria-label="Enlarge image"><img src="${first.src}" alt="${alt(first)}" width="${first.w}" height="${first.h}"></button>
            ${images.some((im) => im.caption) ? `<figcaption class="gallery__caption js-gallery-caption">${esc(first.caption || '')}</figcaption>` : ''}
          </figure>${images.length > 1 ? `
          <ul class="gallery__thumbs" aria-label="Images">
            ${images.map((im, i) => `<li><button type="button"${i === 0 ? ' aria-current="true"' : ''} data-full="${im.src}" data-caption="${esc(im.caption || '')}"${im.contain ? ' data-contain' : ''}><img src="${smallImage(im.src)}" alt="${alt(im)}" width="${im.w}" height="${im.h}" loading="lazy"></button></li>`).join('\n            ')}
          </ul>` : ''}
          <div class="js-gallery-source" hidden>
            ${images.map((im) => `<a href="${im.src}" data-lightbox="gallery" data-caption="${esc(im.caption || title)}"></a>`).join('\n            ')}
          </div>
        </div>`;
}

function infoTabs(tabs) {
  if (tabs.length === 1) {
    return `
      <section class="product-info" aria-labelledby="h-desc">
        <h2 class="h3 product-info__title" id="h-desc">${esc(tabs[0].title)}</h2>
        <div class="prose">
${tabs[0].html}
        </div>
      </section>`;
  }
  return `
      <div class="tabs js-tabs">
        <div class="tabs__list" role="tablist" aria-label="Product information">
          ${tabs.map((t, i) => `<button type="button" role="tab" id="tab-${i}" aria-controls="panel-${i}" aria-selected="${i === 0}"${i ? ' tabindex="-1"' : ''}>${esc(t.title)}</button>`).join('\n          ')}
        </div>
        ${tabs.map((t, i) => `<div class="tabs__panel prose" role="tabpanel" id="panel-${i}" aria-labelledby="tab-${i}" tabindex="0"${i ? ' hidden' : ''}>
${t.html}
        </div>`).join('\n        ')}
      </div>`;
}

function compareBlock(cmp, name) {
  if (!cmp?.pairs?.length) return '';
  const labels = cmp.labels || ['Before', 'After'];
  return `
      <section class="compare" aria-labelledby="h-compare">
        <div class="section-head compare__head">
          <div>
            <h2 class="h3" id="h-compare">${esc(labels[0])} and ${esc(labels[1].toLowerCase())}</h2>
            <p class="ba-hint">${icon('chevrons-left-right')}Drag the divider to compare</p>
          </div>
        </div>
        <div class="ba-grid">
        ${cmp.pairs.map((pair, i) => baFigure(pair, { labels, name: `${name}, photo ${i + 1}`, caption: pair.caption || '', hint: i === 0 })).join('\n        ')}
        </div>
      </section>
{{> ba-dialog}}`;
}

function productPage(p) {
  const c = cats.get(p.category);
  const ct = p.content || {};
  const single = p.models.length === 1 ? p.models[0] : null;
  const context = single ? `For ${modelLabel(single)}` : `For ${plural(p.models.length, 'model', 'models')}`;
  const img = ct.images?.[0]?.src ? smallImage(ct.images[0].src) : `assets/img/placeholders/${c.id}.svg`;
  const brandName = single ? models.get(single).brand.name : (new Set(p.models.map((id) => models.get(id).brand.name)).size === 1 ? models.get(p.models[0]).brand.name : 'Synthfix');
  const item = inquiryItem(p.id, brandName, p.title, p.sku, img, productHref(p));
  const fits = p.models.map((id) => `<a href="${modelHref(id)}">${esc(modelLabel(id))}</a>`).join(', ');
  const tabs = ct.tabs?.length ? infoTabs(ct.tabs) : `
      <section class="product-info" aria-labelledby="h-desc">
        <h2 class="h3 product-info__title" id="h-desc">Description</h2>
        <div class="text-slot" role="note">${icon('info')}<p>Description and photos to follow.</p></div>
      </section>`;
  const more = single ? (productsByModel.get(single) || []).filter((x) => x !== p).slice(0, 4) : [];
  const related = more.length ? `
      <section class="related" aria-labelledby="h-related">
        <div class="section-head">
          <h2 class="h3" id="h-related">More for the ${esc(modelLabel(single))}</h2>
          <a class="text-link" href="${modelHref(single)}">All parts${icon('chevron-right')}</a>
        </div>
        <div class="product-grid">${more.map((x) => productCard(x, { facets: false, showFit: false })).join('')}
        </div>
      </section>` : '';
  const body = `
    <div class="wrap pb-section">${crumbs([['Home', 'index.html'], ['Spare parts', 'brands.html'], [c.name, categoryHref(c.id)], [p.title, '']])}

      <div class="product">
${galleryBlock(p.title, ct.images, c.icon)}

        <div class="summary">
          <span class="page-head__context">${esc(context)}</span>
          <h1 class="display summary__title">${esc(p.title)}</h1>${ct.intro ? `
          <p class="summary__intro">${ct.intro}</p>` : ''}

          <form class="js-add-to-inquiry" action="inquiry.html" data-item="${item}">
            <div class="buy">
              <div class="qty">
                <button type="button" data-step="-1" aria-label="Decrease quantity">${icon('minus')}</button>
                <input type="number" name="quantity" value="1" min="1" inputmode="numeric" aria-label="Quantity">
                <button type="button" data-step="1" aria-label="Increase quantity">${icon('plus')}</button>
              </div>
              <button class="btn" type="submit">${icon('shopping-cart')}Add to inquiry</button>
            </div>
            <p class="buy-note">No online checkout: send us an inquiry and we will reply with price, availability and shipping.</p>
          </form>

          <div class="product-meta">
            <p>SKU: ${esc(p.sku)}</p>
            <p>Category: <a href="${categoryHref(c.id)}">${esc(c.name)}</a></p>
            <p>Fits: ${fits}</p>
          </div>
        </div>
      </div>
${tabs}
${compareBlock(ct.compare, p.title)}
${related}
    </div>`;
  writePage(productHref(p), body, { title: p.title, nav: 'spare-parts', bodyClass: 'page-product' });
}

function categoryPage(c) {
  const list = products.filter((p) => p.category === c.id && p.models.length);
  const reqs = requests.filter((r) => r.category === c.id && models.has(r.model));
  const ids = [...new Set([...list.flatMap((p) => p.models), ...reqs.map((r) => r.model)])];
  const typesPresent = data.types.filter((t) => ids.some((id) => models.get(id).type.id === t.id)).map((t) => [t.id, t.name]);
  const brandsPresent = [...new Map(ids.map((id) => [models.get(id).brand.id, models.get(id).brand.name])).entries()]
    .sort((a, b) => (a[0] === 'other') - (b[0] === 'other') || a[1].localeCompare(b[1]));
  const modelOptions = ids.map((id) => [id, modelLabel(id)]).sort((a, b) => a[1].localeCompare(b[1]));
  const total = list.length + reqs.length;
  const body = `
    <div class="wrap pb-section">${crumbs([['Home', 'index.html'], ['Spare parts', 'brands.html#categories'], [c.name, '']])}

      <header class="page-head">
        <span class="page-head__context">Category</span>
        <h1 class="display">${esc(c.name)}</h1>
        <p class="lead">${esc(c.note)}</p>
      </header>

      <div class="with-aside">
        <aside class="aside-card" aria-labelledby="aside-cat">
          <div class="aside-card__body">
            <p class="aside-card__title" id="aside-cat">Categories</p>
            <nav class="aside-links" aria-label="Categories">
${tokens.categoryAside(c.id)}
            </nav>
          </div>
        </aside>

        <div class="js-catalog-filter">
          <div class="filter-bar filter-bar--stack">${typesPresent.length > 1 ? chips('type', typesPresent, 'f-type', 'Instrument') : ''}${brandsPresent.length > 1 ? chips('brand', brandsPresent, 'f-brand', 'Brand') : ''}
            <div class="filter-row">
              <div class="filter-group">
                <label class="filter-label" for="f-model">Model</label>
                <select class="filter-select" id="f-model" data-filter="model">
                  <option value="">All models</option>
                  ${modelOptions.map(([v, n]) => `<option value="${v}" data-brand="${models.get(v).brand.id}" data-type="${models.get(v).type.id}">${esc(n)}</option>`).join('\n                  ')}
                </select>
              </div>
              <p class="filter-count" aria-live="polite"><strong class="js-filter-count">${total}</strong> <span class="js-filter-noun">${total === 1 ? 'product' : 'products'}</span></p>
            </div>
          </div>

          <div class="product-grid">${list.map((p) => productCard(p)).join('')}${reqs.map((r) => requestCard(r)).join('')}
          </div>${emptyNote(`No ${esc(c.name.toLowerCase())} for this selection yet.`)}
        </div>
      </div>
    </div>`;
  writePage(categoryHref(c.id), body, { title: c.name, nav: 'spare-parts', bodyClass: 'page-catalogue' });
}

function servicePage(id, kind) {
  const { model, brand, type } = models.get(id);
  const { name, alias } = splitName(model.name);
  const label = modelLabel(id);
  const isRep = kind === 'rep';
  const section = isRep ? ['Repairs', 'repairs.html'] : ['Full restorations', 'restorations.html'];
  const doc = isRep ? repairContent[id] : null;
  const partsLink = `<a class="text-link" href="${modelHref(id)}">Spare parts for the ${esc(label)}${icon('chevron-right')}</a>`;
  const main = doc ? `
      <div class="repair-doc">
        <figure class="repair-doc__cover"><img src="${doc.cover.src}" alt="First page of the repair report" width="${doc.cover.w}" height="${doc.cover.h}" loading="lazy"></figure>
        <div class="repair-doc__body">
          <h2 class="h3">${esc(doc.title)}</h2>
          <dl class="repair-doc__facts">
            <div><dt>Format</dt><dd>PDF</dd></div>
            <div><dt>Pages</dt><dd>${doc.pages}</dd></div>
            <div><dt>Language</dt><dd>${esc(doc.language)}</dd></div>
          </dl>
          <form class="repair-doc__form js-demo-form" novalidate data-success="Thank you. The download starts once the code is checked.">
            <div class="field">
              <label for="code">One-time code</label>
              <input id="code" name="code" type="text" autocomplete="one-time-code" spellcheck="false" required>
            </div>
            <button class="btn" type="submit">${icon('download')}Download PDF</button>
            <p class="form-response" role="status"></p>
          </form>
          <p class="repair-doc__note">No code yet? <a href="repair-service.html">Send us an inquiry</a>.</p>
          ${partsLink}
        </div>
      </div>` : `
      <div class="service-empty">
        <div class="text-slot" role="note">${icon('info')}<p>${isRep ? 'Repair information' : 'Restoration information'} for the ${esc(label)} to follow.</p></div>
        <div class="service-empty__actions">
          <a class="btn" href="repair-service.html">${icon('send')}Send an inquiry</a>
          ${partsLink}
        </div>
      </div>`;
  const body = `
    <div class="wrap pb-section">${crumbs([['Home', 'index.html'], section, [type.name, `${section[1]}#${isRep ? 'repairs' : 'restorations'}-${type.id}`], [name, '']])}

      <header class="page-head">
        <span class="page-head__context">${esc(brand.name)} · ${isRep ? 'Repair' : 'Full restoration'}</span>
        <h1 class="display">${esc(name)}${alias ? ` <span class="display__alias">${esc(alias)}</span>` : ''}</h1>
      </header>
${main}
    </div>`;
  writePage(`${isRep ? 'repairs' : 'restorations'}/${id}.html`, body, {
    title: `${label} – ${isRep ? 'repair' : 'full restoration'}`, nav: isRep ? 'repair-guides' : 'restoration', bodyClass: 'page-service',
  });
}

function gearPage(g) {
  const label = modelLabel(g.model);
  const item = inquiryItem(`gear-${g.id}`, models.get(g.model).brand.name, g.headline || g.title, g.serial ? `S/N ${g.serial}` : g.id, smallImage(g.images[0].src), `gear/${g.id}.html`);
  const body = `
    <div class="wrap pb-section">${crumbs([['Home', 'index.html'], ['Gear for sale', 'used-gear.html'], [g.title, '']])}

      <div class="product">
${galleryBlock(g.title, g.images.map((im, i) => ({ ...im, alt: `${g.title}, photo ${i + 1}` })), 'piano')}

        <div class="summary">
          <span class="page-head__context">Gear for sale</span>
          <h1 class="display summary__title">${esc(g.title)}</h1>
          ${g.headline ? `<p class="summary__intro"><strong>${esc(g.headline)}</strong></p>` : ''}
          <form class="js-add-to-inquiry" action="inquiry.html" data-item="${item}">
            <div class="buy">
              <button class="btn" type="submit">${icon('shopping-cart')}Ask about this instrument</button>
            </div>
            <p class="buy-note">No online checkout: send us an inquiry and we will reply with price and shipping.</p>
          </form>
          <div class="product-meta">
            ${g.serial ? `<p>S/N: ${esc(g.serial)}</p>` : ''}
            <p>Model: <a href="${modelHref(g.model)}">${esc(label)}</a></p>
          </div>
        </div>
      </div>
${infoTabs([{ title: 'Description', html: g.html }])}
    </div>`;
  writePage(`gear/${g.id}.html`, body, { title: g.title, nav: 'used-gear', bodyClass: 'page-product' });
}

/* ---------------------------------------------------------------- build */
for (const dir of ['models', 'products', 'categories', 'repairs', 'restorations', 'gear']) rmSync(join(root, dir), { recursive: true, force: true });

for (const file of readdirSync(join(src, 'pages')).filter((f) => f.endsWith('.html'))) {
  let body = read(join(src, 'pages', file));
  const fm = body.match(/^<!--\s*(\{[\s\S]*?\})\s*-->\s*/);
  const meta = fm ? JSON.parse(fm[1]) : {};
  if (fm) body = body.slice(fm[0].length);
  writePage(file, body, meta);
}
models.forEach((_, id) => modelPage(id));
products.filter((p) => p.models.length).forEach(productPage);
data.categories.forEach(categoryPage);
models.forEach(({ model }, id) => {
  if (model.rep) servicePage(id, 'rep');
  if (model.reno) servicePage(id, 'reno');
});
gear.forEach(gearPage);

// placeholder pictures for products without photos (inquiry list thumbnails)
mkdirSync(join(root, 'assets/img/placeholders'), { recursive: true });
data.categories.forEach((c) => {
  const svg = icon(c.icon).replace(/<svg[^>]*>/, '').replace('</svg>', '');
  writeFileSync(join(root, `assets/img/placeholders/${c.id}.svg`),
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" width="96" height="96"><rect width="96" height="96" fill="#eff1ef"/><g transform="translate(30 30) scale(1.5)" fill="none" stroke="#9aa29a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${svg.replace(/fill="currentColor"/g, 'fill="#9aa29a"')}</g></svg>\n`);
});

// a list of every generated file, for the link check and the README
writeFileSync(join(root, 'pages.txt'), written.sort().join('\n') + '\n');
console.log(`built ${written.length} pages`);
