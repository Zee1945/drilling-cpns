/* Halaman mengerjakan soal. */
'use strict';
let X = null; // { s, pad, split, timer, last }
function leaveExam() {
  if (!X) return;
  clearInterval(X.timer); tickExam(); if (X.pad) X.pad.destroy();
  document.removeEventListener('keydown', examKeys); document.removeEventListener('visibilitychange', examVisibility);
  if (X.s.status === 'active') save(); X = null;
}
P.kerjakan = id => {
  const s = getSession(id);
  if (!s) return shell('<div class="card"><h1>Latihan tidak ditemukan</h1><a class="btn" href="#/latihan">Ke latihan</a></div>', 'latihan');
  if (s.status === 'done') { location.replace('#/laporan/' + id); return; }
  if (s.status === 'cancel') { location.replace('#/riwayat'); return; }
  X = { s, pad: null, split: false, last: Date.now(), n: 0, hidden: document.hidden };
  $('#app').innerHTML = `<div class="exam"><header class="exbar"><b>${esc(sessTitle(s))}</b><span id="sv" class="help" role="status">Tersimpan</span><span class="grow"></span><span class="timer" id="tm" role="timer"></span><button id="bp" aria-pressed="false">${icon('pen')}Coret-coret</button><button id="bx">Jeda / batal</button><button class="pri" id="bf">Kumpulkan</button></header><div class="exbody" id="eb"><section class="qpane" id="qp" aria-label="Soal"></section></div></div>`;
  $('#bp').onclick = togglePad; $('#bf').onclick = askFinish;
  $('#bx').onclick = () => dialog('Keluar dari latihan?', `<p>${s.countdown ? 'Timer mundur tetap berjalan walaupun kamu keluar.' : 'Kamu bisa melanjutkan nanti.'} Latihan yang dibatalkan tidak dihitung di dashboard.</p>`, [['Tetap di sini', null], ['Simpan dan keluar', () => { location.hash = '#/dashboard'; }], ['Batalkan latihan', () => { tickExam(); if (s.status === 'active') { s.status = 'cancel'; s.end = Date.now(); clearPads(s); save(); } location.hash = '#/riwayat'; }, 'danger']]);
  document.addEventListener('keydown', examKeys); document.addEventListener('visibilitychange', examVisibility);
  X.timer = setInterval(() => { tickExam(); if (X && ++X.n % 5 === 0) save(); }, 1000); drawQuestion(); tickExam();
};
function examVisibility() { tickExam(); if (X) { X.hidden = document.hidden; X.last = Date.now(); save(); } }
function tickExam() {
  if (!X) return; const { s } = X, now = Date.now(), i = s.items[s.pos];
  if (s.status !== 'active') return;
  const until = s.deadline ? Math.min(now, s.deadline) : now;
  if ((s.countdown || !X.hidden) && !i.locked) i.sec = Math.round((i.sec + Math.max(0, until - X.last) / 1000) * 1000) / 1000;
  X.last = now;
  if (s.deadline && now >= s.deadline) { roundTimes(s); finishSession(s, s.deadline); if ($('#dlg').open) $('#dlg').close(); toast('Waktu habis. Jawaban dikumpulkan.'); location.hash = '#/laporan/' + s.id; return; }
  const t = $('#tm'); if (!t) return;
  if (s.deadline) { const r = Math.ceil((s.deadline - now) / 1000); t.textContent = clock(r); t.classList.toggle('low', r <= Math.max(30, s.limit * .1)); t.setAttribute('aria-label', 'Sisa waktu ' + dur(r)); } else t.textContent = clock(sessTime(s));
  const q = $('#qsec'); if (q) { const tg = SUBJECTS[subjOf(i.q.topic)].target; q.textContent = `Lama soal ini: ${clock(i.sec)} (target ${clock(tg)})`; q.style.color = i.sec > tg ? 'var(--bad)' : ''; }
}
function roundTimes(s) { s.items.forEach(i => { i.sec = Math.round(i.sec); }); }
function goTo(n) { const { s } = X; if (n < 0 || n >= s.items.length) return; tickExam(); if (!X || s.status !== 'active') return; s.pos = n; save(); drawQuestion(); if (X.split) openPad(); $('#qp').scrollTop = 0; }
function mark() { const e = $('#sv'); if (!e) return; e.textContent = 'Menyimpan…'; const ok = save(); setTimeout(() => { if ($('#sv')) $('#sv').textContent = ok ? 'Tersimpan' : 'Belum tersimpan'; }, 250); }
function choose(k) { const i = X.s.items[X.s.pos]; if (i.locked || !i.q.options[k]) return; i.a = k; mark(); drawQuestion(); }
function drawQuestion() {
  const { s } = X, i = s.items[s.pos], q = i.q, t = topicOf(q.topic), bk = (db.bookmarks[db.me] || []).includes(q.id);
  const focus = document.activeElement?.dataset?.fk;
  $('#qp').innerHTML = `<div class="qwrap"><div class="qmeta"><b>Soal ${s.pos + 1} dari ${s.items.length}</b>${tag(t.subject + ' · ' + t.name)}<span id="qsec"></span></div>
  ${q.fig || q.img ? `<p class="qtext">${esc(q.text)}</p><button class="figure" id="zoom" data-fk="zoom" aria-label="Perbesar gambar">${picture(q)}</button>` : `<p class="qtext">${esc(q.text)}</p>`}
  <div class="opts" role="group" aria-label="Pilihan jawaban">${q.options.map((o, k) => `<button class="opt" data-o="${k}" data-fk="o${k}" aria-pressed="${i.a === k}" ${i.locked ? 'disabled' : ''}><b>${L[k]}</b><span>${optionHtml(o)}</span>${i.locked ? `<span class="sc">${t.subject === 'TKP' ? tag('Skor ' + o.score, o.score === 5 ? 'ok' : '') : o.score === 5 ? tag('Kunci', 'ok') : k === i.a ? tag('Salah', 'bad') : ''}</span>` : ''}</button>`).join('')}</div>
  ${i.locked ? `<div class="okbox"><b>Pembahasan:</b> ${esc(q.why)}${q.whyImg ? `<div class="figure"><img src="${esc(q.whyImg)}" alt="${esc(q.whyAlt)}"></div>` : ''}</div>` : s.feedback === 'now' ? `<button id="chk" data-fk="chk" ${i.a === null ? 'disabled' : ''}>Periksa dan lihat pembahasan</button>` : ''}
  <div class="row" style="margin-top:16px"><button id="pv" data-fk="pv" ${s.pos ? '' : 'disabled'}>${icon('left')}Sebelumnya</button><button id="nx" data-fk="nx" class="pri" ${s.pos < s.items.length - 1 ? '' : 'disabled'}>Berikutnya${icon('right')}</button><button id="fl" data-fk="fl" aria-pressed="${i.flag}">${icon('flag')}${i.flag ? 'Batal ragu' : 'Ragu-ragu'}</button><button id="bk" data-fk="bk" aria-pressed="${bk}">${icon('mark')}${bk ? 'Ditandai' : 'Tandai'}</button></div>
  <div class="nums" role="group" aria-label="Nomor soal">${s.items.map((x, n) => `<button data-n="${n}" data-fk="n${n}" class="${x.a !== null ? 'ans' : ''} ${x.flag ? 'flag' : ''}" ${n === s.pos ? 'aria-current="true"' : ''} aria-label="Soal ${n + 1}${x.a !== null ? ', terjawab' : ''}${x.flag ? ', ragu' : ''}">${n + 1}</button>`).join('')}</div><p class="help" style="margin-top:12px">Pintasan: A–E menjawab, panah kiri/kanan pindah soal, R ragu-ragu.</p></div>`;
  $$('[data-o]').forEach(b => b.onclick = () => choose(+b.dataset.o)); $$('.nums [data-n]').forEach(b => b.onclick = () => goTo(+b.dataset.n));
  $('#pv').onclick = () => goTo(s.pos - 1); $('#nx').onclick = () => goTo(s.pos + 1); $('#fl').onclick = toggleFlag;
  $('#bk').onclick = () => { const b = db.bookmarks[db.me] || []; db.bookmarks[db.me] = bk ? b.filter(x => x !== q.id) : [...b, q.id]; mark(); drawQuestion(); };
  if ($('#chk')) $('#chk').onclick = () => { tickExam(); if (!X) return; i.locked = true; mark(); drawQuestion(); };
  if ($('#zoom')) $('#zoom').onclick = () => dialog('Gambar soal', `<div class="figure" style="width:min(86vw,900px)">${picture(q).replace(/width="\d+"/, 'style="width:100%;max-height:70vh"')}</div>`, [['Tutup', null]], true);
  if (focus) $(`[data-fk="${focus}"]`)?.focus({ preventScroll: true });
  tickExam();
}
function toggleFlag() { const i = X.s.items[X.s.pos]; i.flag = !i.flag; mark(); drawQuestion(); }
function examKeys(e) {
  if (!X || $('#dlg').open || e.ctrlKey || e.metaKey || e.altKey || e.target.closest('input,select,textarea,canvas')) return;
  const k = e.key.toUpperCase(), n = L.indexOf(k);
  if (k.length === 1 && n >= 0) choose(n); else if (k === 'R') toggleFlag(); else if (k === 'ARROWLEFT') goTo(X.s.pos - 1); else if (k === 'ARROWRIGHT') goTo(X.s.pos + 1); else return;
  e.preventDefault();
}
function askFinish() {
  const { s } = X, e = s.items.filter(i => i.a === null).length, f = s.items.filter(i => i.flag).length;
  dialog('Kumpulkan jawaban?', `<p>${e ? `${e} soal belum dijawab.` : 'Semua soal sudah dijawab.'} ${f ? `${f} soal ditandai ragu.` : ''}</p>`, [['Periksa lagi', null], ['Kumpulkan', () => { tickExam(); if (s.status !== 'active') return; roundTimes(s); finishSession(s); location.hash = '#/laporan/' + s.id; }, 'pri']]);
}

/* ---------- coret-coret ---------- */
let penState = { color: '#1e293b', width: 3, tool: 'pen' };
function togglePad() { X.split = !X.split; $('#bp').setAttribute('aria-pressed', X.split); $('#eb').classList.toggle('split', X.split); if (X.split) openPad(); else { X.pad.destroy(); X.pad = null; $('#pad').remove(); } }
function openPad() {
  if (X.pad) X.pad.destroy();
  if (!$('#pad')) {
    const b = (id, ic, n) => `<button data-t="${id}" title="${n}" aria-label="${n}">${icon(ic)}</button>`;
    $('#eb').insertAdjacentHTML('beforeend', `<section class="pad" id="pad" aria-label="Kertas coret-coret"><div class="tools" role="toolbar" aria-label="Alat gambar">${b('pen', 'pen', 'Pena')}${b('erase', 'erase', 'Penghapus')}${b('hand', 'hand', 'Geser kertas')}<input type="color" id="pc" aria-label="Warna pena"><input type="range" id="pw" min="1" max="14" aria-label="Ketebalan">${b('undo', 'undo', 'Urungkan')}${b('redo', 'redo', 'Ulangi')}${b('in', 'plus', 'Perbesar')}${b('outz', 'minus', 'Perkecil')}${b('center', 'center', 'Kembali ke tengah')}${b('l', 'left', 'Geser ke kiri')}${b('r', 'right', 'Geser ke kanan')}${b('u', 'up', 'Geser ke atas')}${b('d', 'dn', 'Geser ke bawah')}${b('clear', 'trash', 'Hapus semua')}</div><div class="paper" id="paper"></div></section>`);
    $('#pc').value = penState.color; $('#pw').value = penState.width;
    $('#pc').oninput = e => { penState.color = e.target.value; applyPen(); }; $('#pw').oninput = e => { penState.width = +e.target.value; applyPen(); };
    $$('[data-t]').forEach(x => x.onclick = () => { const p = X.pad, t = x.dataset.t;
      if (['pen', 'erase', 'hand'].includes(t)) { penState.tool = t; applyPen(); return; }
      ({ undo: () => p.undo(), redo: () => p.redo(), in: () => p.zoom(1.2), outz: () => p.zoom(1 / 1.2), center: () => p.center(), l: () => p.pan(-60, 0), r: () => p.pan(60, 0), u: () => p.pan(0, -60), d: () => p.pan(0, 60), clear: () => p.clear() })[t](); });
  }
  X.pad = new Scratchpad($('#paper'), `cpns-pad-${X.s.id}-${X.s.pos}`); applyPen();
}
function applyPen() { Object.assign(X.pad, penState); ['pen', 'erase', 'hand'].forEach(t => $(`[data-t=${t}]`).setAttribute('aria-pressed', penState.tool === t)); }
