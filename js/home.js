/* =========================================================
   VORTEX WRAPS: homepage video hero
   ---------------------------------------------------------
   The hero is a tall section with a pinned screen inside. As you
   scroll through it, one film fades into the next and a short
   caption explains what you are looking at. Only the first film
   loads straight away; each next one loads just before you reach it.
   Reduced motion or Data Saver: still pictures only.
   ========================================================= */
(() => {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const saveData = !!(navigator.connection && navigator.connection.saveData);
  const still = reduce || saveData;

  /* ---------- video hero ---------- */
  const vh = $('.vh');
  if (vh) {
    const films = $$('.vh__film', vh);
    const ticks = $$('.vh__ticks i', vh);
    const qbar = () => $('.qbar');
    let at = -1, onScreen = true;

    const load = v => { if (!still && !v.getAttribute('src') && v.dataset.src) v.src = v.dataset.src; };
    const play = v => {
      if (still || !onScreen) return;
      load(v);
      const p = v.play();
      if (p && p.catch) p.catch(() => {});
    };
    if (still) { films[0].removeAttribute('autoplay'); films[0].pause(); }

    const set = i => {
      if (i === at) return;
      at = i;
      vh.dataset.film = String(i);
      films.forEach((v, k) => {
        const on = k === i;
        v.classList.toggle('is-on', on);
        if (on) play(v);
        // let the old film finish fading out before it stops
        else if (!v.paused) setTimeout(() => { if (!v.classList.contains('is-on')) v.pause(); }, 1200);
      });
      ticks.forEach((t, k) => t.classList.toggle('is-on', k === i));
      if (films[i + 1]) load(films[i + 1]);
    };

    let raf = 0;
    const update = () => {
      raf = 0;
      const r = vh.getBoundingClientRect();
      const span = vh.offsetHeight - window.innerHeight;
      const p = span > 0 ? Math.min(Math.max(-r.top / span, 0), 1) : 0;
      set(Math.min(films.length - 1, Math.floor(p * films.length)));
      // the bottom bar shows up once the hero's own buttons have gone
      const bar = qbar();
      if (bar) bar.classList.toggle('is-on', at > 0 || r.bottom < window.innerHeight * 0.9);
    };
    const queue = () => { if (!raf) raf = requestAnimationFrame(update); };
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    update();

    // stop the film when the hero is off screen
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => {
        onScreen = en.isIntersecting;
        const v = films[at];
        if (!v) return;
        if (onScreen) play(v); else v.pause();
      }).observe(vh);
    }
  }

})();
