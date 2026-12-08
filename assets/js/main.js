/* Synthfix — small interactions, no dependencies */
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const icon = (name) => {
    const tpl = document.getElementById('icon-' + name);
    return tpl ? tpl.innerHTML : '';
  };
  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])';

  /* ---------- scroll lock shared by menu and drawer ---------- */
  const locks = new Set();
  const lock = (key, on) => {
    if (on) locks.add(key); else locks.delete(key);
    document.body.classList.toggle('is-locked', locks.size > 0);
  };

  /* ---------- header search (slides open) ---------- */
  const searchBtn = $('.js-search-toggle');
  const searchPanel = $('#header-search');
  const setSearch = (open) => {
    if (!searchBtn || !searchPanel) return;
    searchBtn.setAttribute('aria-expanded', String(open));
    searchBtn.setAttribute('aria-label', open ? 'Close search' : 'Open search');
    searchPanel.classList.toggle('is-open', open);
    searchPanel.inert = !open;
    if (open) setTimeout(() => $('input', searchPanel)?.focus(), reduceMotion ? 0 : 150);
  };
  if (searchPanel) searchPanel.inert = true;
  searchBtn?.addEventListener('click', () => setSearch(searchBtn.getAttribute('aria-expanded') !== 'true'));

  /* ---------- burger menu ---------- */
  const burger = $('.js-menu-toggle');
  const menu = $('#menu-panel');
  const backdrop = $('.js-menu-backdrop');
  const header = $('.site-header');
  const setMenu = (open) => {
    if (!burger || !menu) return;
    if (open) {
      const bottom = header.getBoundingClientRect().bottom;
      document.documentElement.style.setProperty('--menu-top', `${Math.max(0, bottom)}px`);
      setSearch(false);
    }
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    menu.classList.toggle('is-open', open);
    backdrop?.classList.toggle('is-open', open);
    menu.inert = !open;
    lock('menu', open);
  };
  backdrop?.addEventListener('click', () => setMenu(false));
  burger?.addEventListener('click', () => setMenu(burger.getAttribute('aria-expanded') !== 'true'));
  window.addEventListener('resize', () => { if (window.innerWidth > 1024 && menu?.classList.contains('is-open')) setMenu(false); });
  $$('.menu-group__toggle').forEach((btn) => {
    const body = document.getElementById(btn.getAttribute('aria-controls'));
    if (body) body.inert = true;
    btn.addEventListener('click', () => {
      const open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', String(open));
      body.classList.toggle('is-open', open);
      body.inert = !open;
    });
  });
  // links to an anchor on the current page close the menu
  $$('#menu-panel a').forEach((a) => a.addEventListener('click', () => setMenu(false)));

  /* ---------- mega menu (hover opens it with CSS; the arrow button opens it for keyboard and touch) ---------- */
  $$('.js-mega').forEach((item) => {
    const btn = $('.nav-item__toggle', item);
    const panel = $('.mega', item);
    const set = (open) => { btn.setAttribute('aria-expanded', String(open)); panel.classList.toggle('is-open', open); };
    btn.addEventListener('click', () => set(btn.getAttribute('aria-expanded') !== 'true'));
    item.addEventListener('keydown', (e) => { if (e.key === 'Escape' && panel.classList.contains('is-open')) { set(false); btn.focus(); } });
    document.addEventListener('click', (e) => { if (!item.contains(e.target)) set(false); });
  });

  /* ---------- active section on catalogue pages (?set=) ---------- */
  const SETS = {
    'spare-parts': { label: 'Spare parts', model: 'model.html' },
    'repair-guides': { label: 'Repairs', model: 'repair-guides.html' },
    restoration: { label: 'Full restorations', model: 'restoration-guides.html' },
  };
  if (document.body.classList.contains('js-set-page')) {
    const param = new URLSearchParams(location.search).get('set');
    const set = SETS[param] ? param : 'spare-parts';
    const query = set === 'spare-parts' ? '' : `?set=${set}`;
    const base = document.body.dataset.setBase;
    $$('.set-switch a').forEach((a) => {
      a.removeAttribute('aria-current');
      if (a.dataset.set === set) a.setAttribute('aria-current', 'page');
      if (base) a.href = a.dataset.set === 'spare-parts' ? base : `${base}?set=${a.dataset.set}`;
    });
    $$('[data-nav][aria-current]').forEach((a) => a.removeAttribute('aria-current'));
    $$(`[data-nav="${set}"]`).forEach((a) => a.setAttribute('aria-current', 'page'));
    $$('[data-set-keep]').forEach((a) => {
      const [path, hash] = a.getAttribute('href').split('#');
      a.href = path.split('?')[0] + query + (hash ? `#${hash}` : '');
    });
    $$('[data-set-link="model"]').forEach((a) => { a.href = SETS[set].model; });
    $$('.js-set-crumb').forEach((a) => { a.textContent = SETS[set].label; a.href = `brands.html${query}`; });
    $$('[data-set-only]').forEach((el) => { el.hidden = el.dataset.setOnly !== set; });
  }

  /* ---------- quick filter for lists ---------- */
  $$('.js-filter').forEach((input) => {
    const list = document.getElementById(input.dataset.target);
    if (!list) return;
    const items = $$('li:not(.row-list__empty)', list);
    const empty = $('.row-list__empty', list);
    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      let shown = 0;
      items.forEach((li) => {
        const hit = li.textContent.toLowerCase().includes(q);
        li.hidden = !hit;
        if (hit) shown += 1;
      });
      if (empty) empty.hidden = shown > 0;
    });
  });

  /* ---------- catalogue filter: instrument, brand, model, category (faceted counts) ---------- */
  $$('.js-catalog-filter').forEach((box) => {
    const KEYS = ['type', 'brand', 'model', 'cat'];
    const items = $$('.product-card', box);
    const chips = $$('.filter-chip[data-filter]', box);
    const select = $('select[data-filter]', box);
    const countEl = $('.js-filter-count', box);
    const nounEl = $('.js-filter-noun', box);
    const empty = $('.js-filter-empty', box);
    const state = { type: '', brand: '', model: '', cat: '' };
    const params = new URLSearchParams(location.search);
    KEYS.forEach((k) => { if (params.get(k)) state[k] = params.get(k); });
    const matches = (it, except) => KEYS.every((k) => k === except || !state[k] || it.dataset[k] === state[k]);

    chips.forEach((c) => {
      if (!c.dataset.value) return;
      const span = document.createElement('span');
      span.className = 'filter-chip__count';
      c.append(' ', span);
    });

    const apply = (animate) => {
      // counts per option take the other active filters into account
      chips.forEach((c) => {
        if (!c.dataset.value) return;
        const key = c.dataset.filter;
        const n = items.filter((it) => matches(it, key) && it.dataset[key] === c.dataset.value).length;
        $('.filter-chip__count', c).textContent = n;
        c.disabled = n === 0 && state[key] !== c.dataset.value;
      });
      if (select) {
        Array.from(select.options).forEach((o) => {
          o.hidden = !!o.value && !items.some((it) => matches(it, 'model') && it.dataset.model === o.value);
        });
        select.value = state.model;
      }
      chips.forEach((c) => c.setAttribute('aria-pressed', String(state[c.dataset.filter] === c.dataset.value)));
      let shown = 0;
      items.forEach((it) => {
        const ok = matches(it);
        const wasHidden = it.hidden;
        it.hidden = !ok;
        if (ok) {
          shown += 1;
          if (animate && wasHidden && !reduceMotion) { it.classList.remove('is-entering'); void it.offsetWidth; it.classList.add('is-entering'); }
        }
      });
      if (countEl) countEl.textContent = shown;
      if (nounEl) nounEl.textContent = shown === 1 ? 'product' : 'products';
      if (empty) empty.hidden = shown > 0;
    };
    chips.forEach((c) => c.addEventListener('click', () => {
      const key = c.dataset.filter;
      state[key] = c.dataset.value;
      if (key === 'type' || key === 'brand') state.model = '';
      if (key === 'type' && state.brand && !items.some((it) => matches(it) )) state.brand = '';
      apply(true);
    }));
    select?.addEventListener('change', () => {
      state.model = select.value;
      const it = items.find((x) => x.dataset.model === state.model);
      if (it) { state.brand = it.dataset.brand || state.brand; state.type = it.dataset.type || state.type; }
      apply(true);
    });
    $$('.js-filter-reset', box).forEach((b) => b.addEventListener('click', () => { KEYS.forEach((k) => { state[k] = ''; }); apply(true); }));
    items.forEach((it) => { it.hidden = false; });
    apply(false);
  });

  /* ---------- jump nav: highlight the brand or series in view ---------- */
  $$('.jump-nav').forEach((nav) => {
    const links = $$('a[href^="#"]', nav);
    const targets = links.map((a) => document.getElementById(a.getAttribute('href').slice(1))).filter(Boolean);
    if (!('IntersectionObserver' in window) || !targets.length) return;
    const io = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        if (!e.isIntersecting) return;
        links.forEach((a) => a.classList.toggle('is-current', a.getAttribute('href') === `#${e.target.id}`));
      });
    }, { rootMargin: '-35% 0px -60% 0px' });
    targets.forEach((t) => io.observe(t));
  });

  /* ---------- lightbox ---------- */
  const box = $('#lightbox');
  let group = [];
  let index = 0;
  const show = (i) => {
    index = (i + group.length) % group.length;
    const a = group[index];
    const img = $('img', box);
    img.classList.add('is-loading');
    img.onload = () => img.classList.remove('is-loading');
    img.src = a.getAttribute('href');
    img.alt = a.dataset.caption || $('img', a)?.alt || '';
    $('figcaption', box).textContent = a.dataset.caption || '';
    $$('.lightbox__nav', box).forEach((b) => { b.hidden = group.length < 2; });
  };
  const openBox = (a) => {
    if (!box || typeof box.showModal !== 'function') { location.href = a.getAttribute('href'); return; }
    group = $$(`[data-lightbox="${a.dataset.lightbox}"]`);
    show(group.indexOf(a));
    box.showModal();
  };
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[data-lightbox]');
    if (a) { e.preventDefault(); openBox(a); }
  });
  if (box) {
    $('.js-lightbox-close', box).addEventListener('click', () => box.close());
    $('.js-lightbox-prev', box).addEventListener('click', () => show(index - 1));
    $('.js-lightbox-next', box).addEventListener('click', () => show(index + 1));
    box.addEventListener('click', (e) => { if (e.target === box) box.close(); });
    box.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'ArrowRight') show(index + 1);
    });
  }

  /* ---------- product gallery ---------- */
  $$('.js-gallery').forEach((g) => {
    const main = $('.gallery__main img', g);
    const mainBtn = $('.gallery__main button', g);
    const thumbs = $$('.gallery__thumbs button', g);
    let current = 0;
    thumbs.forEach((t, i) => t.addEventListener('click', () => {
      thumbs.forEach((x) => x.removeAttribute('aria-current'));
      t.setAttribute('aria-current', 'true');
      main.classList.add('is-loading');
      main.onload = () => main.classList.remove('is-loading');
      main.src = t.dataset.full;
      main.alt = $('img', t).alt;
      current = i;
    }));
    mainBtn?.addEventListener('click', () => {
      const links = $$('.js-gallery-source a', g);
      if (links[current]) openBox(links[current]);
    });
  });

  /* ---------- tabs ---------- */
  $$('.js-tabs').forEach((tabs) => {
    const buttons = $$('[role="tab"]', tabs);
    const select = (btn, focus) => {
      buttons.forEach((b) => {
        const on = b === btn;
        b.setAttribute('aria-selected', String(on));
        b.tabIndex = on ? 0 : -1;
        document.getElementById(b.getAttribute('aria-controls')).hidden = !on;
      });
      if (focus) btn.focus();
    };
    buttons.forEach((b, i) => {
      b.addEventListener('click', () => select(b));
      b.addEventListener('keydown', (e) => {
        const dir = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
        if (dir) { e.preventDefault(); select(buttons[(i + dir + buttons.length) % buttons.length], true); }
        if (e.key === 'Home') { e.preventDefault(); select(buttons[0], true); }
        if (e.key === 'End') { e.preventDefault(); select(buttons[buttons.length - 1], true); }
      });
    });
  });

  /* ---------- product variations ---------- */
  $$('.js-variations').forEach((form) => {
    const sku = $('.js-variation-sku', form);
    const update = () => {
      const r = $('input[type="radio"]:checked', form);
      if (!r) return;
      if (sku) sku.textContent = r.dataset.sku;
    };
    form.addEventListener('change', update);
    update();
  });

  /* ---------- quantity fields ---------- */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-step]');
    if (!b || !b.closest('.qty')) return;
    const input = $('input', b.closest('.qty'));
    const min = Number(input.min || 1);
    input.value = Math.max(min, Number(input.value || min) + Number(b.dataset.step));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---------- simple forms (preview: they validate and confirm, nothing is sent) ---------- */
  const validate = (form) => {
    let first = null;
    $$('[required]', form).forEach((f) => {
      const v = f.value.trim();
      const bad = f.type === 'checkbox' ? !f.checked
        : !v || (f.type === 'email' && !/^\S+@\S+\.\S+$/.test(v)) || (f.pattern && !new RegExp(`^(?:${f.pattern})$`).test(v));
      f.setAttribute('aria-invalid', String(bad));
      if (bad && !first) first = f;
    });
    if (first) first.focus();
    return !first;
  };
  $$('.js-demo-form').forEach((form) => {
    form.noValidate = true;
    const out = $('.form-response', form);
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(form)) { if (out) out.textContent = ''; return; }
      if (out) out.textContent = form.dataset.success || 'Sent.';
      form.reset();
    });
  });

  /* ---------- before / after comparison ---------- */
  const setupBA = (ba) => {
    const frame = $('.ba__frame', ba);
    const range = $('.ba__range', ba);
    const set = (v) => {
      const pos = Math.max(0, Math.min(100, v));
      ba.style.setProperty('--pos', `${pos}%`);
      range.value = Math.round(pos);
      ba.classList.toggle('hide-before', pos < 14);
      ba.classList.toggle('hide-after', pos > 86);
    };
    ba.baSet = set;
    const fromX = (x) => { const r = frame.getBoundingClientRect(); set(((x - r.left) / r.width) * 100); };
    let drag = null;
    frame.addEventListener('pointerdown', (e) => {
      if (e.button !== 0 || e.target.closest('button')) return;
      ba.baTouched = true;
      drag = e.pointerId;
      ba.classList.add('is-dragging');
      // on touch the divider follows only sideways moves, so the page can still scroll
      if (e.pointerType !== 'touch') { frame.setPointerCapture(e.pointerId); fromX(e.clientX); }
    });
    frame.addEventListener('pointermove', (e) => { if (drag === e.pointerId) fromX(e.clientX); });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((ev) => frame.addEventListener(ev, () => { drag = null; ba.classList.remove('is-dragging'); }));
    range.addEventListener('input', () => { ba.baTouched = true; set(Number(range.value)); });
    set(Number(range.value));
  };
  $$('.js-ba').forEach(setupBA);

  // one short sweep on the first comparison, so it is clear the divider moves
  $$('.js-ba-hint').forEach((ba) => {
    if (reduceMotion || !('IntersectionObserver' in window)) return;
    const io = new IntersectionObserver((entries) => {
      if (!entries[0].isIntersecting) return;
      io.disconnect();
      const start = performance.now();
      const step = (t) => {
        if (ba.baTouched) return;
        const k = Math.min(1, (t - start) / 1400);
        ba.baSet(50 + Math.sin(k * Math.PI * 2) * 14 * (1 - k));
        if (k < 1) requestAnimationFrame(step);
      };
      setTimeout(() => requestAnimationFrame(step), 400);
    }, { threshold: 0.6 });
    io.observe(ba);
  });

  // enlarge in a dialog
  const baDialog = $('.js-ba-dialog');
  if (baDialog) {
    const big = $('.js-ba', baDialog);
    $$('.js-ba-open').forEach((btn) => btn.addEventListener('click', () => {
      const src = btn.closest('.js-ba');
      const [after, before] = $$('.ba__img', src);
      const a = $('.js-ba-after', big);
      const b = $('.js-ba-before', big);
      a.src = after.src; a.alt = after.alt;
      b.src = before.src; b.alt = before.alt;
      big.style.setProperty('--r', src.style.getPropertyValue('--r'));
      $('.js-ba-caption', big).textContent = $('.ba__caption', src).textContent;
      $('.ba__range', big).setAttribute('aria-label', `${$('.ba__caption', src).textContent}: move the divider between before and after`);
      big.baSet(50);
      baDialog.showModal();
      baDialog.baOpener = btn;
    }));
    $('.js-ba-close', baDialog).addEventListener('click', () => baDialog.close());
    baDialog.addEventListener('click', (e) => { if (e.target === baDialog) baDialog.close(); });
    baDialog.addEventListener('close', () => baDialog.baOpener?.focus());
  }

  /* ---------- file attachments: types, size and count come from data attributes ---------- */
  const kb = (b) => (b > 1024 * 1024 ? `${(b / 1024 / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`);
  const EXT = { 'image/jpeg': ['jpg', 'jpeg'], 'image/png': ['png'], 'application/pdf': ['pdf'] };
  $$('.js-attach').forEach((field) => {
    const types = (field.dataset.types || 'image/jpeg').split(',');
    const exts = types.flatMap((t) => EXT[t] || []);
    const typeLabel = field.dataset.typeLabel || 'JPEG';
    const maxMb = Number(field.dataset.maxMb || 1);
    const maxFiles = Number(field.dataset.maxFiles || 10);
    const zone = $('.js-dropzone', field);
    const input = $('input[type="file"]', zone);
    const list = $('.js-file-list', field);
    const err = $('.js-file-error', field);
    let files = [];
    const syncInput = () => {
      try { const dt = new DataTransfer(); files.forEach((f) => dt.items.add(f)); input.files = dt.files; } catch (e) { /* older browsers */ }
    };
    const render = () => {
      list.innerHTML = files.map((f, i) => `<li>${icon('file-text')}<span class="file-list__name">${esc(f.name)}</span><span class="file-list__size">${kb(f.size)}</span><button class="icon-btn" type="button" data-file="${i}" aria-label="Remove ${esc(f.name)}">${icon('x')}</button></li>`).join('');
    };
    const add = (incoming) => {
      const problems = [];
      Array.from(incoming).forEach((f) => {
        const ext = (f.name.split('.').pop() || '').toLowerCase();
        if (!types.includes(f.type) && !exts.includes(ext)) problems.push(`${f.name}: only ${typeLabel} files`);
        else if (f.size > maxMb * 1024 * 1024) problems.push(`${f.name}: larger than ${maxMb} MB`);
        else if (files.length >= maxFiles) problems.push(`${f.name}: ${maxFiles} files max`);
        else files.push(f);
      });
      err.textContent = problems.join(' · ');
      err.hidden = problems.length === 0;
      syncInput(); render();
    };
    input.addEventListener('change', () => add(input.files));
    ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.remove('is-over'); }));
    zone.addEventListener('drop', (e) => add(e.dataTransfer.files));
    list.addEventListener('click', (e) => {
      const b = e.target.closest('[data-file]');
      if (!b) return;
      files.splice(Number(b.dataset.file), 1);
      syncInput(); render();
    });
    field.closest('form')?.addEventListener('reset', () => { files = []; err.hidden = true; render(); });
  });

  /* =====================================================================
     Inquiry list (replaces cart and checkout)
     ===================================================================== */
  const KEY = 'synthfix-inquiry';
  const load = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return memory; } };
  let memory = [];
  const save = (list) => { memory = list; try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { /* private mode */ } };
  let items = load();

  const renderCount = (bump) => {
    const total = items.reduce((n, it) => n + it.qty, 0);
    $$('.js-inquiry-count').forEach((el) => {
      el.textContent = total;
      el.hidden = total === 0;
      if (bump && !reduceMotion) { el.classList.remove('is-bumped'); void el.offsetWidth; el.classList.add('is-bumped'); }
    });
    $$('.js-inquiry-open').forEach((a) => a.setAttribute('aria-label', `Cart (inquiry list), ${total} ${total === 1 ? 'item' : 'items'}`));
  };

  const renderList = () => {
    $$('.js-inquiry').forEach((root) => {
      const ul = $('.js-inquiry-items', root);
      const totalEl = $('.js-inquiry-total', root);
      const emptyEl = $('.js-inquiry-empty', root);
      const n = items.length;
      if (totalEl) totalEl.textContent = `${n} ${n === 1 ? 'item' : 'items'}`;
      if (emptyEl) emptyEl.hidden = n > 0;
      ul.innerHTML = items.map((it, i) => `
        <li class="inquiry-item" data-index="${i}">
          <img src="${esc(it.img)}" alt="">
          <div>
            <span class="inquiry-item__brand">${esc(it.brand)}</span>
            <a class="inquiry-item__title" href="${esc(it.url)}">${esc(it.title)}</a>
            <p class="inquiry-item__meta">SKU: ${esc(it.sku)}${it.variant ? `<br>${esc(it.option || 'Variant')}: ${esc(it.variant)}` : ''}</p>
            <div class="inquiry-item__qty">
              <span>Quantity</span>
              <div class="qty qty--small">
                <button type="button" data-step="-1" aria-label="Decrease quantity">${icon('minus')}</button>
                <input type="number" value="${it.qty}" min="1" inputmode="numeric" aria-label="Quantity of ${esc(it.title)}">
                <button type="button" data-step="1" aria-label="Increase quantity">${icon('plus')}</button>
              </div>
            </div>
          </div>
          <button class="icon-btn inquiry-item__remove" type="button" aria-label="Remove ${esc(it.title)}">${icon('trash-2')}</button>
        </li>`).join('');
    });
  };
  const refresh = (bump) => { save(items); renderList(); renderCount(bump); };

  document.addEventListener('change', (e) => {
    const input = e.target.closest('.inquiry-item input');
    if (!input) return;
    const i = Number(input.closest('.inquiry-item').dataset.index);
    items[i].qty = Math.max(1, parseInt(input.value, 10) || 1);
    save(items); renderCount(false);
  });
  document.addEventListener('click', (e) => {
    const rm = e.target.closest('.inquiry-item__remove');
    if (!rm) return;
    const li = rm.closest('.inquiry-item');
    const i = Number(li.dataset.index);
    const done = () => { items.splice(i, 1); refresh(false); };
    if (reduceMotion) done(); else { li.classList.add('is-leaving'); setTimeout(done, 200); }
  });

  // drawer
  const drawer = $('#inquiry-drawer');
  let lastFocus = null;
  const setDrawer = (open) => {
    if (!drawer) return;
    if (open) { lastFocus = document.activeElement; setMenu(false); }
    drawer.classList.toggle('is-open', open);
    drawer.inert = !open;
    lock('drawer', open);
    if (open) setTimeout(() => $('.drawer__close', drawer).focus(), reduceMotion ? 0 : 200);
    else if (lastFocus) lastFocus.focus();
  };
  $$('.js-inquiry-open').forEach((a) => a.addEventListener('click', (e) => { if (drawer) { e.preventDefault(); setDrawer(true); } }));
  $$('.js-drawer-close').forEach((b) => b.addEventListener('click', () => setDrawer(false)));
  $$('.js-inquiry-more').forEach((a) => a.addEventListener('click', (e) => {
    if (drawer && drawer.classList.contains('is-open') && /brands\.html$/.test(location.pathname)) { e.preventDefault(); setDrawer(false); }
  }));
  drawer?.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab') return;
    const f = $$(FOCUSABLE, $('.drawer__panel', drawer)).filter((el) => el.offsetParent !== null);
    if (!f.length) return;
    if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
  });

  // "Add to inquiry" on the product page
  $$('.js-add-to-inquiry').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const base = JSON.parse(form.dataset.item);
      const r = $('input[type="radio"]:checked', form);
      const qty = Math.max(1, parseInt($('input[name="quantity"]', form).value, 10) || 1);
      const variant = r ? r.value : '';
      const sku = r ? r.dataset.sku : base.sku || '';
      const existing = items.find((it) => it.id === base.id && it.variant === variant);
      if (existing) existing.qty += qty;
      else items.push({ ...base, variant, sku, qty });
      refresh(true);
      if (drawer) setDrawer(true); else location.href = 'inquiry.html';
    });
  });

  $$('.js-inquiry-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!validate(form)) return;
      const section = form.closest('.inquiry__form');
      $('.js-inquiry-form-wrap', section).hidden = true;
      const ok = $('.js-inquiry-success', section);
      ok.hidden = false;
      ok.focus();
      items = [];
      form.reset(); refresh(false);
    });
  });

  renderList();
  renderCount(false);

  /* ---------- Escape closes whatever is open ---------- */
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (drawer?.classList.contains('is-open')) { setDrawer(false); return; }
    if (menu?.classList.contains('is-open')) { setMenu(false); burger.focus(); return; }
    if (searchBtn?.getAttribute('aria-expanded') === 'true') { setSearch(false); searchBtn.focus(); }
  });
})();
