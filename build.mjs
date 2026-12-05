// Minimal static build: assembles src/pages/*.html with src/layout.html,
// partials and inline icons into ready-to-open HTML files in the repo root.
// Usage: node build.mjs   (no dependencies)
import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { join, basename } from 'node:path';

const root = new URL('.', import.meta.url).pathname;
const src = join(root, 'src');
const read = (p) => readFileSync(p, 'utf8');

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

function render(tpl, vars, depth = 0) {
  if (depth > 10) throw new Error('Include depth exceeded');
  // partials: {{> name}}
  tpl = tpl.replace(/\{\{>\s*([\w-]+)\s*\}\}/g, (_, name) =>
    render(read(join(src, 'partials', `${name}.html`)), vars, depth + 1));
  // conditionals: {{#if key}}...{{/if}}  /  {{#unless key}}...{{/unless}}
  tpl = tpl.replace(/\{\{#if (\w+)\}\}([\s\S]*?)\{\{\/if\}\}/g, (_, k, body) => (vars[k] ? body : ''));
  tpl = tpl.replace(/\{\{#unless (\w+)\}\}([\s\S]*?)\{\{\/unless\}\}/g, (_, k, body) => (vars[k] ? '' : body));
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
    title: 'Synthronics',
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
