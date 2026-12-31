// Semua interaksi ada di file ini (tanpa inline script) agar sesuai Content-Security-Policy.
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const COLORS = ['#7c5cff', '#06b6d4', '#f43f5e', '#f59e0b', '#22c55e', '#ec4899', '#3b82f6', '#14b8a6'];

  /* ---------- Modal ---------- */
  const openModal = (id) => { const m = document.getElementById(id); if (m) m.classList.add('open'); };
  const closeAll = () => $$('.modal.open').forEach((m) => m.classList.remove('open'));
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) { e.preventDefault(); closeAll(); openModal(opener.dataset.modalOpen); return; }
    if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal')) closeAll();
    if (e.target.closest('[data-print]')) window.print();
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });

  /* ---------- Konfirmasi memilih ---------- */
  let pendingForm = null;
  $$('form.js-vote-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.dataset.confirmed) return;
      e.preventDefault();
      closeAll();
      pendingForm = form;
      const d = form.dataset;
      const box = $('#confirmCard');
      box.style.setProperty('--c', COLORS.includes(d.color) ? d.color : COLORS[0]);
      $('#confirmNo').textContent = 'PASLON NO. ' + d.number;
      $('#confirmChair').textContent = d.chair;
      $('#confirmVice').textContent = '& ' + d.vice;
      $('#confirmInitial').textContent = d.initials;
      openModal('mConfirm');
    });
  });
  const confirmBtn = $('#confirmBtn');
  if (confirmBtn) {
    confirmBtn.addEventListener('click', () => {
      if (!pendingForm) return;
      confirmBtn.disabled = true;
      confirmBtn.textContent = 'Mengirim…';
      pendingForm.dataset.confirmed = '1';
      pendingForm.submit();
    });
  }

  /* ---------- Konfirmasi umum (hapus, dll) ---------- */
  $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => {
    if (!window.confirm(f.dataset.confirm)) e.preventDefault();
  }));

  /* ---------- Cegah submit ganda ---------- */
  $$('form:not(.js-vote-form)').forEach((f) => f.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    setTimeout(() => $$('button[type=submit]', f).forEach((b) => { b.disabled = true; }), 0);
  }));

  /* ---------- Input token: huruf besar ---------- */
  const tokenInput = $('#token');
  if (tokenInput) tokenInput.addEventListener('input', () => {
    tokenInput.value = tokenInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
  });

  /* ---------- Timer sesi surat suara ---------- */
  const timer = $('[data-expires]');
  if (timer) {
    let left = parseInt(timer.dataset.expires, 10);
    const tick = () => {
      if (left <= 0) { window.location.href = timer.dataset.redirect; return; }
      timer.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
      left--;
    };
    tick(); setInterval(tick, 1000);
  }

  /* ---------- Halaman sukses ---------- */
  const cd = $('[data-countdown]');
  if (cd) {
    for (let i = 0; i < 80; i++) {
      const d = document.createElement('div');
      d.className = 'confetti';
      d.style.left = Math.random() * 100 + 'vw';
      d.style.background = COLORS[i % COLORS.length];
      d.style.animationDuration = 2 + Math.random() * 2.5 + 's';
      d.style.animationDelay = Math.random() * 0.6 + 's';
      d.style.borderRadius = Math.random() > 0.5 ? '50%' : '2px';
      document.body.appendChild(d);
      setTimeout(() => d.remove(), 5500);
    }
    let n = parseInt(cd.dataset.countdown, 10);
    const t = setInterval(() => {
      n--; cd.textContent = n;
      if (n <= 0) { clearInterval(t); window.location.href = cd.dataset.redirect; }
    }, 1000);
  }

  /* ---------- Grafik hasil + pembaruan real-time ---------- */
  const animateBars = () => requestAnimationFrame(() => $$('.bar i[data-w]').forEach((i) => { i.style.width = i.dataset.w + '%'; }));
  animateBars();
  const results = $('[data-results-url]');
  if (results) {
    const poll = async () => {
      try {
        const res = await fetch(results.dataset.resultsUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (res.redirected || !res.ok) return;
        const d = await res.json();
        $('#kTotal').textContent = d.total;
        $('#kTokens').textContent = d.tokens;
        $('#kPart').textContent = d.participation + '%';
        const integ = $('#integrity');
        integ.className = 'integrity ' + (d.integrity ? 'ok' : 'bad');
        integ.textContent = d.integrity ? '✔ Data konsisten' : '⚠ Jumlah suara ≠ token terpakai';
        const max = Math.max(0, ...d.candidates.map((c) => c.votes));
        d.candidates.forEach((c) => {
          const row = document.getElementById('res-' + c.id);
          if (!row) return;
          $('.bar i', row).dataset.w = c.pct;
          $('[data-pct]', row).textContent = c.pct.toFixed(1) + '%';
          $('[data-votes]', row).textContent = c.votes + ' suara';
          $('.leader', row).hidden = !(c.votes > 0 && c.votes === max);
        });
        animateBars();
      } catch (_) { /* abaikan error jaringan sementara */ }
    };
    setInterval(poll, 5000);
  }

  /* ---------- Pratinjau foto kandidat ---------- */
  const photo = $('#photo');
  if (photo) photo.addEventListener('change', () => {
    const f = photo.files[0];
    const prev = $('#photoPreview');
    if (!f) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { alert('Format harus JPG, PNG, atau WEBP'); photo.value = ''; return; }
    if (f.size > 3 * 1024 * 1024) { alert('Ukuran maksimal 3 MB'); photo.value = ''; return; }
    const img = document.createElement('img');
    img.src = URL.createObjectURL(f);
    prev.replaceChildren(img);
  });
})();
