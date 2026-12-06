/* =========================================================
   VORTEX WRAPS: homepage "See it in a new colour"
   ---------------------------------------------------------
   Images live in assets/cars/<car>-<wrap>.webp (cut-outs with a
   transparent background). The car plays by itself: it goes
   through the colours (factory, satin black, gloss black, red),
   then the next brand slides in. Tap a brand or a colour dot to
   pick one; the loop waits a few seconds, then carries on.
   ========================================================= */
(() => {
  'use strict';
  const cz = document.getElementById('colours');
  const car = document.getElementById('hxCar');
  if (!cz || !car) return;
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const CARS = {
    g63:                { name: 'Mercedes-Benz G 63',           make: 'Mercedes-Benz', model: 'G 63',           factory: ['Factory white', '#f1f1ee'] },
    'range-rover':      { name: 'Range Rover Sport',           make: 'Land Rover',    model: 'Range Rover Sport',  factory: ['Factory white', '#e2e2e0'] },
    lx600:              { name: 'Lexus LX 600',                make: 'Lexus',         model: 'LX 600',             factory: ['Factory white', '#efeee9'] },
    urus:               { name: 'Lamborghini Urus',            make: 'Lamborghini',   model: 'Urus',               factory: ['Giallo yellow', '#f3c300'] },
    cullinan:           { name: 'Rolls-Royce Cullinan',        make: 'Rolls-Royce',   model: 'Cullinan',           factory: ['Tempest grey',  '#cfd2d8'] },
    corvette:           { name: 'Chevrolet Corvette Z06',      make: 'Chevrolet',     model: 'Corvette Z06',       factory: ['Arctic white',  '#f0f1f2'] },
    granturismo:        { name: 'Maserati GranTurismo',        make: 'Maserati',      model: 'GranTurismo',        factory: ['Bianco white',  '#f1f1ef'] },
    'land-cruiser':     { name: 'Toyota Land Cruiser',         make: 'Toyota',        model: 'Land Cruiser',       factory: ['Factory white', '#ecece8'] },
    tesla:              { name: 'Tesla Model 3',               make: 'Tesla',         model: 'Model 3',            factory: ['Stealth grey',  '#43464b'] },
    k5:                 { name: 'Kia K5',                      make: 'Kia',           model: 'K5',                 factory: ['Sapphire blue', '#234492'] },
  };
  // the wrap colours every car goes through (booking form values in book.html)
  const WRAPS = [
    { id: 'factory' },
    { id: 'satin-black', name: 'Satin black', sw: '#2b2b2e', finish: 'Satin', colour: 'Stealth Black' },
    { id: 'gloss-black', name: 'Gloss black', sw: '#0b0b0c', finish: 'Gloss', colour: 'Stealth Black' },
    { id: 'red', name: 'Vortex red', sw: '#e3141b', finish: 'Gloss', colour: 'Vortex Red' },
  ];
  const ORDER = Object.keys(CARS);

  const picker = $('.cz__picker', cz);
  const picks = $$('[data-pick]', cz);
  const dots = $$('[data-wrap]', cz);
  const chip = $('#hxChip'), chipName = $('span', chip), chipDot = $('i', chip);
  const modelTag = $('#hxModel'), modelName = $('b', modelTag);
  const bar = $('#hxBar');
  const out = { car: $('#hxCarName'), finish: $('#hxFinish') };
  let carId = car.dataset.model || ORDER[0];
  let wrap = 0, busy = false, shownModel = carId;

  const src = (c, w) => `assets/cars/${c}-${WRAPS[w].id}.webp?v=20261123b`;
  const wrapInfo = (c, w) => (w === 0
    ? { name: CARS[c].factory[0], sw: CARS[c].factory[1], finish: 'Factory paint' }
    : WRAPS[w]);
  const altText = (c, w) => `${CARS[c].name} in ${wrapInfo(c, w).name.toLowerCase()}${w ? `, a ${WRAPS[w].finish.toLowerCase()} wrap preview` : ''}`;

  /* ---------- image cache ---------- */
  const cache = new Map();
  const load = url => {
    if (!cache.has(url)) {
      const img = new Image();
      img.decoding = 'async';
      img.src = url;
      cache.set(url, (img.decode ? img.decode() : Promise.resolve()).catch(() => {}).then(() => url));
    }
    return cache.get(url);
  };
  const warm = () => WRAPS.forEach((_, w) => load(src(carId, w)));

  /* ---------- labels, dots, booking link ---------- */
  const pop = el => { el.classList.remove('is-pop'); void el.offsetWidth; el.classList.add('is-pop'); };
  function syncUI(animate = true) {
    const info = wrapInfo(carId, wrap);
    picks.forEach(b => {
      const on = b.dataset.pick === carId;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-checked', on);
      if (on && picker && picker.scrollWidth > picker.clientWidth + 4) {
        const left = b.offsetLeft - (picker.clientWidth - b.offsetWidth) / 2;
        picker.scrollTo({ left: Math.max(0, left), behavior: reduce ? 'auto' : 'smooth' });
      }
    });
    dots.forEach((d, i) => {
      const on = i === wrap;
      d.classList.toggle('is-active', on);
      d.setAttribute('aria-checked', on);
      d.setAttribute('aria-label', wrapInfo(carId, i).name);
      d.style.setProperty('--sw', wrapInfo(carId, i).sw);
    });
    if (animate) pop(chip);
    if (shownModel !== carId) { if (animate) pop(modelTag); shownModel = carId; }
    modelName.textContent = CARS[carId].model;
    chipName.textContent = info.name;
    chipDot.style.background = info.sw;
    out.car.textContent = CARS[carId].name;
    out.finish.textContent = info.name;
    const q = new URLSearchParams({ service: 'colour-change', make: CARS[carId].make, model: CARS[carId].model });
    if (wrap) { q.set('finish', WRAPS[wrap].finish); q.set('colour', WRAPS[wrap].colour); }
    bar.href = `book.html?${q}`;
    cz.style.setProperty('--wrap', info.sw);
  }

  /* ---------- transitions ---------- */
  const ease = t => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
  const current = () => $('.hx__img:not(.is-leaving):not(.is-leaving-rev)', car);
  function makeImg(url, alt) {
    const img = document.createElement('img');
    img.className = 'hx__img';
    img.src = url;
    img.alt = alt;
    img.decoding = 'async';
    img.draggable = false;
    return img;
  }

  // colour change: the new paint is wiped on behind a sweep of light (masked to the car)
  async function wipeTo(w) {
    const url = src(carId, w);
    await load(url);
    const old = current();
    const next = makeImg(url, altText(carId, w));
    if (reduce || !old) { car.replaceChildren(next); return; }
    const sweep = document.createElement('span');
    sweep.className = 'hx__sweep';
    // absolute URL: a url() inside a custom property resolves against the stylesheet
    sweep.style.setProperty('--mask', `url("${new URL(url, document.baseURI).href}")`);
    next.style.clipPath = 'polygon(0 0, 0 0, 0 100%, 0 100%)';
    car.append(next, sweep);
    const dur = 900, t0 = performance.now(), slant = 14;
    await new Promise(done => {
      const frame = now => {
        const p = ease(Math.min((now - t0) / dur, 1));
        const x = -slant + p * (100 + slant * 2);
        next.style.clipPath = `polygon(0 0, ${x + slant}% 0, ${x}% 100%, 0 100%)`;
        sweep.style.setProperty('--x', `${x + slant / 2}%`);
        if (p < 1) requestAnimationFrame(frame); else done();
      };
      requestAnimationFrame(frame);
    });
    next.style.clipPath = '';
    old.remove();
    sweep.classList.add('is-done');
    setTimeout(() => sweep.remove(), 400);
  }

  // car change: old car blurs out, new one slides in (dir: 1 = next, -1 = previous)
  async function slideTo(id, w, dir = 1) {
    const url = src(id, w);
    await load(url);
    const old = current();
    const next = makeImg(url, altText(id, w));
    if (reduce || !old) { car.replaceChildren(next); return; }
    next.classList.add(dir < 0 ? 'is-entering-rev' : 'is-entering');
    old.classList.add(dir < 0 ? 'is-leaving-rev' : 'is-leaving');
    car.appendChild(next);
    void next.offsetWidth;
    next.classList.remove('is-entering', 'is-entering-rev');
    await new Promise(r => setTimeout(r, 750));
    old.remove();
  }

  let queued = null;          // a change asked for mid-transition runs right after it
  async function show(id, w, dir = 1) {
    if (busy) { queued = [id, w, dir]; return; }
    if (id === carId && w === wrap) return;
    busy = true;
    const changeCar = id !== carId;
    carId = id; wrap = w;
    car.dataset.model = id;
    syncUI();
    try { await (changeCar ? slideTo(id, w, dir) : wipeTo(w)); } finally { busy = false; }
    warm();
    if (queued) { const q = queued; queued = null; show(...q); }
  }

  /* ---------- taps ---------- */
  picks.forEach(b => b.addEventListener('click', () => {
    const id = b.dataset.pick;
    if (id !== carId) show(id, wrap, ORDER.indexOf(id) >= ORDER.indexOf(carId) ? 1 : -1);
  }));
  dots.forEach((d, i) => d.addEventListener('click', () => show(carId, i)));
  chip.addEventListener('click', () => show(carId, (wrap + 1) % WRAPS.length));
  // arrow keys inside each radio group
  [picks, dots].forEach(group => group.forEach((b, i) => b.addEventListener('keydown', e => {
    const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (!d) return;
    e.preventDefault();
    const n = group[(i + d + group.length) % group.length];
    n.focus(); n.click();
  })));

  /* ---------- plays by itself, like a GIF ----------
     Every few seconds the next colour sweeps on; after the last colour the
     next brand slides in. It never holds the page: it only runs while the
     section is on screen, and waits a while after someone taps or swipes
     the brand strip so they can look at what they picked. */
  if (!reduce) {
    const STEP = 2600, AFTER_TAP = 9000;
    let onScreen = false, timer = 0, holdUntil = 0;
    const nextCar = () => ORDER[(ORDER.indexOf(carId) + 1) % ORDER.length];
    const tick = () => {
      timer = 0;
      if (!onScreen || document.hidden) return;
      const wait = holdUntil - Date.now();
      if (wait > 0 || busy) { schedule(Math.max(wait, 400)); return; }
      if (wrap < WRAPS.length - 1) {
        show(carId, wrap + 1);
        if (wrap === WRAPS.length - 2) load(src(nextCar(), 0));   // get the next car ready
      } else show(nextCar(), 0, 1);
      schedule(STEP);
    };
    const schedule = ms => { clearTimeout(timer); timer = setTimeout(tick, ms); };
    const hold = () => { holdUntil = Date.now() + AFTER_TAP; };
    [...picks, ...dots, chip].forEach(b => b.addEventListener('click', hold));
    // someone swiping or wheeling the brand strip is choosing: wait for them
    if (picker) ['pointerdown', 'touchstart', 'wheel'].forEach(t => picker.addEventListener(t, hold, { passive: true }));
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => {
        onScreen = en.isIntersecting;
        if (onScreen && !timer) schedule(1400);
      }, { threshold: 0.35 }).observe(cz);
    }
    document.addEventListener('visibilitychange', () => { if (!document.hidden && onScreen && !timer) schedule(STEP); });
  }

  // load the four colours of the first car just before the section comes into view
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(([en]) => { if (en.isIntersecting) { warm(); io.disconnect(); } }, { rootMargin: '800px 0px' });
    io.observe(cz);
  } else warm();

  syncUI(false);
})();
