/* VORTEX CRM — board drag & drop, confirm prompts, clickable rows, photo auto-upload, phone lookup */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* "are you sure?" on risky forms */
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
  }));

  /* whole table row opens the order / customer */
  $$('tr[data-href]').forEach(tr => tr.addEventListener('click', e => {
    if (e.target.closest('a, button, input, select')) return;
    location.href = tr.dataset.href;
  }));

  /* photos upload as soon as they're picked */
  $$('input[data-autosubmit]').forEach(inp => inp.addEventListener('change', () => {
    if (!inp.files.length) return;
    const f = inp.form;
    f.classList.add('is-busy');
    const pick = $('.upload__pick', f);
    if (pick) pick.firstChild.textContent = `Uploading ${inp.files.length}…`;
    f.submit();
  }));

  /* new order: say so if the phone number is already a customer */
  const phone = $('input[data-lookup]');
  if (phone) {
    const note = $('#lookupNote');
    const name = $('input[name="name"]', phone.form);
    const email = $('input[name="email"]', phone.form);
    let t;
    const look = async () => {
      const v = phone.value.replace(/\D/g, '');
      if (v.length < 7) { note.hidden = true; return; }
      try {
        const r = await fetch(`api/lookup.php?phone=${encodeURIComponent(phone.value)}`, { credentials: 'same-origin' });
        const d = await r.json();
        if (!d.found) { note.hidden = true; return; }
        note.textContent = `Existing customer: ${d.name} · ${d.orders} earlier order${d.orders === 1 ? '' : 's'}. This order will be added to their history.`;
        note.hidden = false;
        if (!name.value) name.value = d.name === 'Unknown' ? '' : d.name;
        if (!email.value && d.email) email.value = d.email;
      } catch { note.hidden = true; }
    };
    phone.addEventListener('input', () => { clearTimeout(t); t = setTimeout(look, 400); });
    if (phone.value) look();
  }

  /* board: drag a card to another column */
  const board = $('.board');
  if (!board) return;
  const csrf = board.dataset.csrf;
  let dragged = null;

  const recount = () => $$('.col', board).forEach(col => {
    const n = $$('.card', col).length;
    $('.col__count', col).textContent = n;
    let empty = $('.col__empty', col);
    if (!n && !empty) { empty = document.createElement('p'); empty.className = 'col__empty'; empty.textContent = 'Nothing here'; $('.col__cards', col).append(empty); }
    if (n && empty) empty.remove();
  });

  board.addEventListener('dragstart', e => {
    const card = e.target.closest('.card');
    if (!card) return;
    dragged = card;
    card.classList.add('is-dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', card.dataset.id);
  });
  board.addEventListener('dragend', () => {
    if (dragged) dragged.classList.remove('is-dragging');
    dragged = null;
    $$('.col.is-over', board).forEach(c => c.classList.remove('is-over'));
  });
  board.addEventListener('dragover', e => {
    const col = e.target.closest('.col');
    if (!col || !dragged) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    $$('.col.is-over', board).forEach(c => c !== col && c.classList.remove('is-over'));
    col.classList.add('is-over');
  });
  board.addEventListener('dragleave', e => {
    const col = e.target.closest('.col');
    if (col && !col.contains(e.relatedTarget)) col.classList.remove('is-over');
  });
  board.addEventListener('drop', async e => {
    const col = e.target.closest('.col');
    if (!col || !dragged) return;
    e.preventDefault();
    col.classList.remove('is-over');
    const card = dragged;
    const from = card.closest('.col');
    if (from === col) return;
    const list = $('.col__cards', col);
    list.prepend(card);
    recount();
    card.classList.add('is-saving');
    try {
      const body = new URLSearchParams({ id: card.dataset.id, status: col.dataset.status, csrf });
      const r = await fetch('api/move.php', { method: 'POST', body, credentials: 'same-origin', headers: { 'X-CSRF': csrf } });
      if (!r.ok) throw new Error(r.status);
    } catch {
      $('.col__cards', from).prepend(card);
      recount();
      alert('That move didn’t save. Check your connection and try again.');
    } finally {
      card.classList.remove('is-saving');
    }
  });
})();
