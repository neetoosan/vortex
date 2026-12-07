/* =========================================================
   VORTEX WRAPS: site script
   ---------------------------------------------------------
   ✏️  EDIT CONTACT DETAILS HERE, every phone / WhatsApp /
   email / social link on the page is filled from this block.
   ========================================================= */
const CONTACT = {
  phoneDisplay: '+234 806 655 5086',   // shown on the page
  phoneIntl:    '2348066555086',       // digits only, with country code (used for tel: and WhatsApp)
  email:        'vortexwraps02@gmail.com',             // (empty = hidden)
  location:     'Abijo, Ajah, Lagos',
  address:      '16 Peaceland Estate, Abijo, Eti-Osa, Ajah, Lagos 106104',
  instagram:    'https://www.instagram.com/vortexwraps_/', // (empty = hidden)
  tiktok:       'https://www.tiktok.com/@vortexwraps__',   // (empty = hidden)
};

(() => {
  'use strict';
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const waLink = (text = '') =>
    `https://wa.me/${CONTACT.phoneIntl}${text ? `?text=${encodeURIComponent(text)}` : ''}`;

  /* ---------- Every visit and every refresh starts at the top ----------
     Browsers normally jump back to where you were, and a "#colours" left in
     the address (from tapping a menu link) sends a refresh straight there.
     A link from another page to a section (e.g. index.html#colours) still works. */
  // ScrollTrigger (loaded before this file) keeps its own copy of this setting
  // and of the last scroll position, and puts both back whenever it recalculates,
  // so the setting has to go through it.
  if (window.ScrollTrigger) window.ScrollTrigger.clearScrollMemory('manual');
  else if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  const nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
  const reloaded = nav ? nav.type === 'reload' : false;
  if (reloaded || !location.hash) {
    if (location.hash) history.replaceState(null, '', location.pathname + location.search);
    const toTop = () => {
      window.scrollTo(0, 0);
      if (window.vortexLenis) window.vortexLenis.scrollTo(0, { immediate: true });
    };
    toTop();
    // after everything (and ScrollTrigger's own refresh on load) has settled
    window.addEventListener('load', () => setTimeout(toTop, 0));
  }
  // in-page links scroll there without writing "#section" into the address
  // (on computers the smooth scroller in motion.js handles these instead)
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || window.vortexLenis || e.defaultPrevented) return;
    const id = a.getAttribute('href');
    const target = id.length > 1 && document.querySelector(id);
    if (!target) return;
    e.preventDefault();
    const top = id === '#top' ? 0 : target.getBoundingClientRect().top + window.scrollY - 70;
    window.scrollTo({ top, behavior: reduceMotion ? 'auto' : 'smooth' });
  });

  /* ---------- Fill contact details ---------- */
  $$('[data-contact]').forEach(el => {
    const kind = el.dataset.contact;
    switch (kind) {
      case 'phone':
        el.textContent = CONTACT.phoneDisplay;
        el.href = `tel:+${CONTACT.phoneIntl}`;
        break;
      case 'email':
        if (!CONTACT.email) { el.hidden = true; break; }
        el.textContent = CONTACT.email;
        el.href = `mailto:${CONTACT.email}`;
        break;
      case 'location':
        el.textContent = CONTACT.location;
        break;
      case 'whatsapp':
        el.href = waLink("Hi Vortex Wraps! I'd like to ask about wrapping my car.");
        break;
      case 'instagram':
      case 'tiktok':
        if (CONTACT[kind]) el.href = CONTACT[kind];
        else el.hidden = true;
        break;
    }
  });
  const year = $('#year');
  if (year) year.textContent = new Date().getFullYear();

  /* ---------- Floating WhatsApp button (every page) ---------- */
  const wa = document.createElement('a');
  wa.className = 'wa-float';
  wa.href = waLink("Hi Vortex Wraps! I'd like to ask about wrapping my car.");
  wa.target = '_blank';
  wa.rel = 'noopener';
  wa.setAttribute('aria-label', 'Chat with Vortex Wraps on WhatsApp');
  wa.innerHTML = `
    <span class="wa-float__tip">Chat with us</span>
    <span class="wa-float__btn">
      <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path fill="currentColor" d="M16.04 3C9.4 3 4 8.36 4 14.97c0 2.1.55 4.16 1.6 5.97L4 27l6.24-1.63a12.1 12.1 0 0 0 5.8 1.47h.01C22.68 26.84 28 21.48 28 14.87 28 8.3 22.68 3 16.04 3Zm0 21.8h-.01a10 10 0 0 1-5.13-1.4l-.37-.22-3.7.97.99-3.6-.24-.37a9.86 9.86 0 0 1-1.52-5.21c0-5.48 4.48-9.94 10-9.94 2.67 0 5.18 1.04 7.07 2.92a9.84 9.84 0 0 1 2.92 7.03c0 5.48-4.49 9.82-10.01 9.82Zm5.49-7.38c-.3-.15-1.78-.87-2.05-.97-.28-.1-.48-.15-.68.15-.2.3-.78.97-.96 1.17-.18.2-.35.22-.65.08-.3-.15-1.27-.47-2.42-1.49a9.04 9.04 0 0 1-1.67-2.07c-.18-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.68-.51h-.58c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.47 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.48.71.31 1.27.5 1.7.63.72.22 1.37.19 1.88.12.57-.09 1.78-.73 2.03-1.43.25-.7.25-1.3.18-1.43-.08-.13-.28-.2-.58-.35Z"/></svg>
    </span>`;
  document.body.appendChild(wa);

  /* ---------- Quick bar on phones: Get a quote + WhatsApp (not on the booking page) ----------
     On the homepage js/home.js shows it once the hero's own buttons are gone. */
  if (!document.body.classList.contains('page-book')) {
    const qbar = document.createElement('div');
    qbar.className = 'qbar';
    qbar.innerHTML = `
      <a class="qbar__quote" href="book.html">Get a free quote</a>
      <a class="qbar__wa" href="${waLink("Hi Vortex Wraps! I'd like to ask about wrapping my car.")}" target="_blank" rel="noopener">WhatsApp</a>`;
    document.body.appendChild(qbar);
    document.body.classList.add('has-qbar');
    if (!document.body.classList.contains('page-home')) requestAnimationFrame(() => qbar.classList.add('is-on'));
  }

  /* ---------- Finish configurator (home) ---------- */
  const config = $('#finish');
  if (config) {
    const car = $('#configCar');
    const nameEl = $('#configName'), finishEl = $('#configFinish'), book = $('#configBook');
    const seg = $('.seg', config), pill = $('.seg__pill', config);
    let finish = 'satin', colour = 'Satin Grey';
    const movePill = btn => { pill.style.width = `${btn.offsetWidth}px`; pill.style.transform = `translateX(${btn.offsetLeft - 4}px)`; };
    const sync = () => {
      const label = finish[0].toUpperCase() + finish.slice(1);
      finishEl.textContent = label;
      nameEl.textContent = colour;
      book.href = `book.html?service=colour-change&finish=${encodeURIComponent(label)}&colour=${encodeURIComponent(colour)}`;
      car.classList.remove('is-changing'); void car.offsetWidth; car.classList.add('is-changing');
    };
    $$('.seg__btn', seg).forEach(b => b.addEventListener('click', () => {
      $$('.seg__btn', seg).forEach(x => { x.classList.toggle('is-active', x === b); x.setAttribute('aria-checked', x === b); });
      finish = b.dataset.finish;
      car.dataset.finish = finish;
      movePill(b); sync();
    }));
    $$('.swatch', config).forEach(s => s.addEventListener('click', () => {
      $$('.swatch', config).forEach(x => { x.classList.toggle('is-active', x === s); x.setAttribute('aria-checked', x === s); });
      car.style.setProperty('--car', s.style.getPropertyValue('--sw'));
      colour = s.dataset.name;
      sync();
    }));
    const activeSeg = $('.seg__btn.is-active', seg);
    requestAnimationFrame(() => movePill(activeSeg));
    window.addEventListener('resize', () => movePill($('.seg__btn.is-active', seg)));
    book.href = 'book.html?service=colour-change&finish=Satin&colour=Satin%20Grey';

    /* "Pick your finish" cards drive the same finish as the 3D car */
    const cards = $$('.fcard', config);
    const markCard = f => cards.forEach(c => c.classList.toggle('is-active', c.dataset.finish === f));
    $$('.seg__btn', seg).forEach(b => b.addEventListener('click', () => markCard(b.dataset.finish)));
    markCard(finish);
    $$('.fcard__try', config).forEach(btn => btn.addEventListener('click', () => {
      const target = $(`.seg__btn[data-finish="${btn.dataset.finish}"]`, seg);
      if (target) target.click();
      const y = car.getBoundingClientRect().top + window.scrollY - 110;
      if (window.vortexLenis) window.vortexLenis.scrollTo(y, { duration: 1.1 });
      else window.scrollTo({ top: y, behavior: reduceMotion ? 'auto' : 'smooth' });
    }));
    // light follows the pointer across each swatch
    cards.forEach(c => {
      const sw = $('.fcard__swatch', c);
      sw.addEventListener('pointermove', e => {
        const r = sw.getBoundingClientRect();
        sw.style.setProperty('--sx', `${((e.clientX - r.left) / r.width) * 100}%`);
        sw.style.setProperty('--sy', `${((e.clientY - r.top) / r.height) * 100}%`);
        sw.classList.add('is-lit');
      });
      sw.addEventListener('pointerleave', () => sw.classList.remove('is-lit'));
    });
    // carousel arrows
    const track = $('#finishTrack');
    const stepBy = dir => track.scrollBy({ left: dir * (cards[0].offsetWidth + 16), behavior: reduceMotion ? 'auto' : 'smooth' });
    $('#finPrev')?.addEventListener('click', () => stepBy(-1));
    $('#finNext')?.addEventListener('click', () => stepBy(1));
  }

  /* ---------- The Vortex collection: one panel open at a time ---------- */
  const coll = $('#coll');
  if (coll) {
    const items = $$('.coll__item', coll);
    const open = item => items.forEach(it => {
      const on = it === item;
      it.classList.toggle('is-open', on);
      $('.coll__hit', it).setAttribute('aria-expanded', on);
    });
    const hover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    items.forEach(it => {
      $('.coll__hit', it).addEventListener('click', () => open(it));
      it.addEventListener('focusin', () => open(it));
      if (hover) it.addEventListener('pointerenter', () => open(it));
    });
  }

  /* ---------- Step closer: steps + matching clip ----------
     motion.js pins this section on desktop and drives it with the scroll;
     everywhere else it steps through by itself while on screen. */
  const closer = $('#closer');
  if (closer) {
    const steps = $$('.closer__steps li', closer);
    const shots = $$('.closer__shot', closer);
    const count = $('.closer__count b', closer);
    let at = 0, auto = null;
    const set = i => {
      if (i === at) return;
      at = i;
      steps.forEach((s, k) => s.classList.toggle('is-active', k === i));
      shots.forEach((s, k) => s.classList.toggle('is-active', k === i));
      count.textContent = String(i + 1).padStart(2, '0');
    };
    const stopAuto = () => { clearInterval(auto); auto = null; };
    window.vortexCloser = { set, stopAuto, get pinned() { return closer.classList.contains('is-pinned'); } };
    steps.forEach((s, k) => s.addEventListener('click', () => { if (!window.vortexCloser.pinned) { stopAuto(); set(k); } }));
    if (!reduceMotion && 'IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => {
        if (window.vortexCloser.pinned) return;
        if (en.isIntersecting && !auto) auto = setInterval(() => set((at + 1) % steps.length), 3200);
        else if (!en.isIntersecting) stopAuto();
      }, { threshold: 0.4 }).observe(closer);
    }
    // background film: only loaded when the section is near
    const bg = $('video[data-bg]', closer);
    if (bg && !reduceMotion && !(navigator.connection && navigator.connection.saveData) && 'IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => {
        if (en.isIntersecting) {
          if (!bg.getAttribute('src')) bg.src = bg.dataset.src;
          bg.play().catch(() => {});
        } else bg.pause();
      }, { rootMargin: '300px 0px' }).observe(closer);
    }
  }

  /* ---------- Header state ---------- */
  const header = $('#header');
  const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 40);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Menu ---------- */
  const menuBtn = $('#menuBtn');
  const menu = $('#menu');
  const setMenu = open => {
    document.body.classList.toggle('menu-open', open);
    menuBtn.setAttribute('aria-expanded', open);
    menu.setAttribute('aria-hidden', !open);
    $('.menu-btn__label').textContent = open ? 'Close' : 'Menu';
  };
  menuBtn.addEventListener('click', () => setMenu(!document.body.classList.contains('menu-open')));
  $$('a', menu).forEach(a => a.addEventListener('click', () => setMenu(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });

  /* ---------- Reveal on scroll ---------- */
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
    });
  }, { threshold: 0.15 });
  $$('.reveal, [data-pop]').forEach(el => io.observe(el));

  /* ---------- Count-up stats ---------- */
  const countIO = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      const el = en.target;
      const end = +el.dataset.count;
      const dur = 1600;
      const t0 = performance.now();
      const tick = now => {
        const p = Math.min((now - t0) / dur, 1);
        el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(tick);
      };
      reduceMotion ? (el.textContent = end) : requestAnimationFrame(tick);
      countIO.unobserve(el);
    });
  }, { threshold: 0.6 });
  $$('[data-count]').forEach(el => countIO.observe(el));

  /* ---------- Statement: words light up on scroll ---------- */
  const statement = $('#statement');
  if (statement) {
    const words = [];
    [...statement.childNodes].forEach(node => {
      if (node.nodeType === Node.TEXT_NODE) {
        const frag = document.createDocumentFragment();
        node.textContent.split(/(\s+)/).forEach(part => {
          if (!part) return;
          if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
          const s = document.createElement('span');
          s.className = 'w';
          s.textContent = part;
          words.push(s);
          frag.appendChild(s);
        });
        node.replaceWith(frag);
      } else if (node.nodeName === 'EM') {
        node.classList.add('w');
        words.push(node);
      }
    });
    const update = () => {
      const r = statement.getBoundingClientRect();
      const vh = window.innerHeight;
      const p = Math.min(Math.max((vh * 0.85 - r.top) / (r.height + vh * 0.35), 0), 1);
      const n = Math.round(p * words.length);
      words.forEach((w, i) => w.classList.toggle('on', i < n));
    };
    if (reduceMotion) words.forEach(w => w.classList.add('on'));
    else { update(); window.addEventListener('scroll', update, { passive: true }); window.addEventListener('resize', update); }
  }

  /* ---------- Clips: short MP4 loops (these replaced multi-MB GIFs) ----------
     <span class="clip"><img src="poster.jpg" alt="…"><video data-clip data-src="clip.mp4" muted loop playsinline></span>
     The <img> is the real, indexable image (alt text for search engines and screen
     readers). The video is only downloaded when it nears the screen, fades in over
     the poster once it plays, and pauses off-screen. Reduced motion / Data Saver:
     the poster only. */
  const saveData = !!(navigator.connection && navigator.connection.saveData);
  const clips = $$('video[data-clip]');
  if (clips.length && !reduceMotion && !saveData && 'IntersectionObserver' in window) {
    const clipIO = new IntersectionObserver(entries => entries.forEach(({ target: v, isIntersecting }) => {
      if (isIntersecting) {
        if (!v.getAttribute('src')) v.src = v.dataset.src;
        v.play().catch(() => {});
      } else if (!v.paused) {
        v.pause();
      }
    }), { rootMargin: '200px 0px' });
    clips.forEach(v => {
      v.addEventListener('playing', () => v.parentElement.classList.add('is-playing'), { once: true });
      clipIO.observe(v);
    });
  }

  /* ---------- Accordions (one open at a time) ---------- */
  $$('.acc').forEach(acc => {
    $$('.acc__head', acc).forEach(head => {
      head.addEventListener('click', () => {
        const item = head.parentElement;
        const open = !item.classList.contains('is-open');
        $$('.acc__item', acc).forEach(it => {
          it.classList.remove('is-open');
          $('.acc__head', it).setAttribute('aria-expanded', 'false');
        });
        if (open) { item.classList.add('is-open'); head.setAttribute('aria-expanded', 'true'); }
      });
    });
  });

  /* ---------- "Book this" pre-selects the service ---------- */
  const select = $('#serviceSelect');
  $$('[data-service]').forEach(btn => btn.addEventListener('click', () => {
    if (select) select.value = btn.dataset.service;
  }));

  /* ---------- Show reel ---------- */
  const reelVideo = $('#reelVideo');
  const reelPlay = $('#reelPlay');
  const reel = $('#reel');
  if (reelVideo && reelPlay) {
    reelPlay.addEventListener('click', () => {
      reelVideo.controls = true;
      reelVideo.play();
      reel.classList.add('is-playing');
    });
    reelVideo.addEventListener('ended', () => {
      reel.classList.remove('is-playing');
      reelVideo.controls = false;
    });
  }

  /* ---------- Booking form → WhatsApp ---------- */
  const form = $('#bookingForm');
  const note = $('#formNote');
  if (form) form.addEventListener('submit', e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(form));
    const required = ['name', 'phone'];
    let ok = true;
    required.forEach(k => {
      const field = form.elements[k];
      const bad = !String(data[k] || '').trim();
      field.classList.toggle('is-invalid', bad);
      if (bad) ok = false;
    });
    if (!ok) { note.textContent = 'Please add your name and phone number.'; return; }

    const lines = [
      'Hi Vortex Wraps! I\'d like to book a wrap.',
      '',
      `Name: ${data.name}`,
      `Phone: ${data.phone}`,
      data.car && `Car: ${data.car}`,
      data.service && `Service: ${data.service}`,
      data.finish && `Finish: ${data.finish}`,
      data.message && `Details: ${data.message}`,
    ].filter(Boolean);
    track('quote_submit', { form: 'homepage' });
    window.open(waLink(lines.join('\n')), '_blank', 'noopener');
    note.textContent = 'Opening WhatsApp… If nothing happens, message us directly on ' + CONTACT.phoneDisplay + '.';
    form.reset();
  });

  /* ---------- Lead tracking ----------
     Records WhatsApp, phone, email and directions taps and quote sends as
     Google Analytics (GA4) events. Nothing leaves the page until GA4 is added:
     until then track() only writes to window.dataLayer, which nothing reads. */
  function track(name, params = {}) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: name, page: location.pathname, ...params });
    if (typeof window.gtag === 'function') window.gtag('event', name, params);
  }
  window.vortexTrack = track;
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a) return;
    const href = a.getAttribute('href');
    if (href.includes('wa.me/')) track('whatsapp_click', { link_text: a.textContent.trim().slice(0, 60) });
    else if (href.startsWith('tel:')) track('phone_click');
    else if (href.startsWith('mailto:')) track('email_click');
    else if (href.includes('google.com/maps')) track('directions_click');
    else if (href.includes('share.google')) track('reviews_click');
  });
})();
