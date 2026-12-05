/* Synthronics.de — kleine Interaktionen ohne Abhängigkeiten */
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));

  /* ---------- Header: Mobilmenü & Suche ---------- */
  const toggle = (btn, panel, labels) => {
    if (!btn || !panel) return;
    btn.addEventListener('click', () => {
      const open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', String(open));
      panel.hidden = !open;
      if (labels) btn.setAttribute('aria-label', open ? labels[1] : labels[0]);
      if (open) $('input', panel)?.focus();
    });
  };
  const menuBtn = $('.js-menu-toggle');
  const searchBtn = $('.js-search-toggle');
  toggle(menuBtn, $('#mobile-nav'), ['Menü öffnen', 'Menü schließen']);
  toggle(searchBtn, $('#header-search'), ['Suche öffnen', 'Suche schließen']);
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    [[menuBtn, '#mobile-nav'], [searchBtn, '#header-search']].forEach(([btn, id]) => {
      if (btn && btn.getAttribute('aria-expanded') === 'true') { btn.click(); btn.focus(); }
    });
  });

  /* ---------- Katalog: Bereich (?set=) ---------- */
  const SETS = {
    ersatzteile: { label: 'Ersatzteile', device: 'geraet.html' },
    reparaturanleitung: { label: 'Reparaturanleitungen', device: 'reparaturanleitungen.html' },
    renovieranleitung: { label: 'Renovierung', device: 'renovierung.html' },
    synthiefotos: { label: 'Synthie-Fotos', device: 'galerie.html' },
    chipsfotos: { label: 'Chips-Fotos', device: 'galerie.html' },
  };
  if (document.body.classList.contains('js-set-page')) {
    const param = new URLSearchParams(location.search).get('set');
    const set = SETS[param] ? param : 'ersatzteile';
    const query = set === 'ersatzteile' ? '' : `?set=${set}`;

    $$('.set-switch a').forEach((a) => {
      const active = a.dataset.set === set;
      a.toggleAttribute('aria-current', active);
      if (active) a.setAttribute('aria-current', 'page');
      if (a.dataset.set !== 'ersatzteile' && document.body.dataset.setBase) {
        a.href = `${document.body.dataset.setBase}?set=${a.dataset.set}`;
      } else if (document.body.dataset.setBase) {
        a.href = document.body.dataset.setBase;
      }
    });
    $$('[data-nav][aria-current]').forEach((a) => a.removeAttribute('aria-current'));
    $$(`[data-nav="${set}"]`).forEach((a) => a.setAttribute('aria-current', 'page'));
    $$('[data-set-link="brand"]').forEach((a) => { a.href = `marke.html${query}`; });
    $$('[data-set-link="device"]').forEach((a) => { a.href = SETS[set].device; });
    $$('.js-set-crumb').forEach((a) => { a.textContent = SETS[set].label; a.href = `marken.html${query}`; });
  }

  /* ---------- Schnellfilter für Listen ---------- */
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

  /* ---------- Lightbox ---------- */
  const box = $('#lightbox');
  let group = [];
  let index = 0;
  const show = (i) => {
    index = (i + group.length) % group.length;
    const a = group[index];
    const img = $('img', box);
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
    const a = e.target.closest('[data-lightbox]');
    if (a && a.tagName === 'A') { e.preventDefault(); openBox(a); }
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

  /* ---------- Produktgalerie ---------- */
  $$('.js-gallery').forEach((g) => {
    const main = $('.gallery__main img', g);
    const mainBtn = $('.gallery__main button', g);
    const thumbs = $$('.gallery__thumbs button', g);
    let current = 0;
    thumbs.forEach((t, i) => t.addEventListener('click', () => {
      thumbs.forEach((x) => x.removeAttribute('aria-current'));
      t.setAttribute('aria-current', 'true');
      main.src = t.dataset.full;
      main.alt = $('img', t).alt;
      current = i;
    }));
    mainBtn?.addEventListener('click', () => {
      const links = $$('.js-gallery-source a', g);
      if (links[current]) openBox(links[current]);
    });
  });

  /* ---------- Tabs ---------- */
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

  /* ---------- Variationen ---------- */
  $$('.js-variations').forEach((form) => {
    const price = $('.js-variation-price', form);
    const sku = $('.js-variation-sku', form);
    const update = () => {
      const r = $('input[type="radio"]:checked', form);
      if (!r) return;
      if (price) price.textContent = r.dataset.price;
      if (sku) sku.textContent = r.dataset.sku;
    };
    form.addEventListener('change', update);
    update();
  });

  /* ---------- Mengenfeld ---------- */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-step]');
    if (!b) return;
    const input = $('input', b.closest('.qty'));
    const min = Number(input.min || 1);
    input.value = Math.max(min, Number(input.value || min) + Number(b.dataset.step));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---------- Formulare (Vorschau ohne Versand) ---------- */
  $$('.js-demo-form').forEach((form) => {
    form.noValidate = true;
    const out = $('.form-response', form);
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      let firstInvalid = null;
      $$('[required]', form).forEach((f) => {
        const bad = f.type === 'checkbox' ? !f.checked : !f.value.trim() || (f.type === 'email' && !/^\S+@\S+\.\S+$/.test(f.value));
        f.setAttribute('aria-invalid', String(bad));
        if (bad && !firstInvalid) firstInvalid = f;
      });
      if (firstInvalid) {
        firstInvalid.focus();
        if (out) out.innerHTML = '';
        return;
      }
      if (out) out.textContent = form.dataset.success || 'Gesendet.';
      form.reset();
    });
  });
})();
