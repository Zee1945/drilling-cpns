/* Inti: penyimpanan, skor, pemilihan soal, dan bantuan tampilan. */
'use strict';
const KEY = 'cpns-proto-v1', L = 'ABCDE';
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const topicOf = id => TOPICS.find(t => t.id === id), subjOf = id => topicOf(id).subject;
const uid = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
const pct = (a, b) => b ? Math.round(a / b * 100) : 0;
const clock = s => { s = Math.max(0, Math.round(s)); const h = Math.floor(s / 3600), p = n => String(n).padStart(2, '0'); return (h ? h + ':' : '') + p(Math.floor(s / 60) % 60) + ':' + p(s % 60); };
const dur = s => { s = Math.round(s); const h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60; return h ? `${h} jam ${m} mnt` : m ? `${m} mnt ${s % 60} dtk` : `${s} dtk`; };
const dayKey = t => new Date(t).toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
const dateText = t => new Date(t).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const colorOf = s => `var(--${s.toLowerCase()})`;
const STATUS = { done: ['Selesai', 'ok'], active: ['Belum selesai', 'warn'], cancel: ['Dibatalkan', 'bad'] };

const ICON = {
  home: 'M3 11l9-8 9 8v10h-6v-6H9v6H3z', play: 'M6 4l14 8-14 8z', book: 'M4 5a2 2 0 012-2h14v16H6a2 2 0 00-2 2zM4 19V5', clock: 'M12 7v5l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0',
  x: 'M6 6l12 12M18 6L6 18', list: 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01', users: 'M16 21v-2a4 4 0 00-8 0v2M16 7a4 4 0 11-8 0 4 4 0 018 0', moon: 'M21 13A9 9 0 1111 3a7 7 0 0010 10z',
  out: 'M9 21H4V3h5M16 17l5-5-5-5M21 12H9', menu: 'M4 6h16M4 12h16M4 18h16', pen: 'M4 20l4-1L20 7l-3-3L5 16z', erase: 'M4 15l9-9 6 6-8 8H8zM8 20h12', hand: 'M12 3v18M3 12h18M9 6l3-3 3 3M9 18l3 3 3-3M6 9l-3 3 3 3M18 9l3 3-3 3',
  undo: 'M8 5L4 9l4 4M4 9h10a6 6 0 010 12h-3', redo: 'M16 5l4 4-4 4M20 9H10a6 6 0 000 12h3', trash: 'M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14', plus: 'M12 5v14M5 12h14', minus: 'M5 12h14', center: 'M12 8v8M8 12h8M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5',
  flag: 'M5 21V4h13l-3 4 3 4H5', mark: 'M6 3h12v18l-6-5-6 5z', down: 'M12 4v12M7 11l5 5 5-5M4 20h16', left: 'M15 5l-7 7 7 7', right: 'M9 5l7 7-7 7', up: 'M5 15l7-7 7 7', dn: 'M5 9l7 7 7-7', zoom: 'M10 7v6M7 10h6M17 10a7 7 0 11-14 0 7 7 0 0114 0M21 21l-6-6', bulb: 'M9 18h6M10 21h4M8 14a6 6 0 118 0c-1 1-1 2-1 4H9c0-2 0-3-1-4', alert: 'M12 4l9 16H3zM12 10v4M12 17h.01', search: 'M17 10a7 7 0 11-14 0 7 7 0 0114 0M21 21l-6-6', target: 'M21 12a9 9 0 11-18 0 9 9 0 0118 0M16 12a4 4 0 11-8 0 4 4 0 018 0', key: 'M14 10a5 5 0 11-3-4.6L21 5v4h-3v3h-4z',
};
const icon = n => `<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="${ICON[n]}"/></svg>`;

/* ---------- gambar contoh ---------- */
function figCell(d) {
  if (d === '?') return '<text x="40" y="52" font-size="34" text-anchor="middle" fill="currentColor">?</text>';
  const [k, v] = d.split(':'), n = +v;
  if (k === 'arrow') return `<g transform="rotate(${n} 40 40)" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M40 64V16M26 30l14-14 14 14"/></g>`;
  if (k === 'dots') return Array.from({ length: n }, (_, i) => `<circle cx="${20 + i % 3 * 20}" cy="${28 + Math.floor(i / 3) * 24}" r="7" fill="currentColor"/>`).join('');
  const pts = Array.from({ length: n }, (_, i) => { const a = -Math.PI / 2 + i * 2 * Math.PI / n; return (40 + 28 * Math.cos(a)).toFixed(1) + ',' + (40 + 28 * Math.sin(a)).toFixed(1); }).join(' ');
  return `<polygon points="${pts}" fill="${k === 'fill' ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="4"/>`;
}
function figure(f, alt) {
  const parts = f.split('|'), kind = parts.length > 1 ? parts.shift() : 'one';
  const cols = kind === 'grid' ? 3 : parts.length, rows = Math.ceil(parts.length / cols), box = kind !== 'one';
  return `<svg viewBox="0 0 ${cols * 84} ${rows * 84}" width="${cols * 84}" role="img" aria-label="${esc(alt)}">${parts.map((p, i) => `<g transform="translate(${i % cols * 84 + 2} ${Math.floor(i / cols) * 84 + 2})">${box ? '<rect width="80" height="80" fill="none" stroke="#94a3b8"/>' : ''}${figCell(p)}</g>`).join('')}</svg>`;
}
const picture = (o, cls = '') => o.fig ? figure(o.fig, o.alt) : o.img ? `<img class="${cls}" src="${esc(o.img)}" alt="${esc(o.alt)}">` : '';
const optionHtml = o => `${esc(o.text)}${o.fig || o.img ? `<span class="optfig">${picture(o)}</span>` : ''}`;
const optionText = o => o.text || `[Gambar: ${o.alt}]`;

/* ---------- penyimpanan ---------- */
let db;
function freshDb() {
  const d = { me: null, theme: 'light', users: [
    { id: 'u1', name: 'Admin Demo', email: 'admin@demo.id', pass: 'demo1234', role: 'admin', active: true, must: false },
    { id: 'u2', name: 'Peserta Demo', email: 'peserta@demo.id', pass: 'demo1234', role: 'peserta', active: true, must: false },
    { id: 'u3', name: 'Akun Baru', email: 'baru@demo.id', pass: 'demo1234', role: 'peserta', active: true, must: true },
  ], questions: BASE_QUESTIONS, sessions: [], bookmarks: {}, batches: SEED_BATCHES.map(b => ({ name: b.name, done: b.done, at: b.done ? Date.now() - 864e5 : null })), lessons: {}, fails: {} };
  d.sessions = demoSessions(d.questions);
  return d;
}
function load() { try { db = JSON.parse(localStorage.getItem(KEY)); } catch { db = null; } if (!db) { db = freshDb(); save(); } }
function save() {
  try { localStorage.setItem(KEY, JSON.stringify(db)); return true; }
  catch { toast('Penyimpanan browser penuh. Perubahan terakhir belum tersimpan.'); return false; }
}
const me = () => db.users.find(u => u.id === db.me && u.active);
const mine = () => db.sessions.filter(s => s.user === db.me);
const getSession = id => mine().find(s => s.id === id);

function demoSessions(qs) {
  let seed = 7; const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
  const plan = [['TWK', 6, 10], ['TIU', 5, 12], ['TKP', 4, 10], ['TIU', 3, 14], ['TWK', 2, 10], ['SIM', 1, 110], ['TIU', 0, 10]];
  return plan.map(([s, ago, n], k) => {
    const pool = s === 'SIM' ? null : qs.filter(q => subjOf(q.topic) === s);
    const list = pool ? pool.slice(0, n) : simulationQuestions(qs);
    const start = Date.now() - ago * 864e5 - 36e5; let total = 0;
    const items = list.map(q => {
      const good = rnd() < .5 + k * .05 - (['ana', 'mat', 'cer'].includes(q.topic) ? .3 : 0), blank = rnd() < .04;
      const target = SUBJECTS[subjOf(q.topic)].target, sec = Math.round(target * (.5 + rnd() * .9) * (list.length > 100 ? .9 : 1)); total += sec;
      const best = q.options.findIndex(o => o.score === 5), other = q.options.findIndex((o, i) => i !== best && o.score !== 1);
      return { q, a: blank ? null : good ? best : other, sec, flag: rnd() < .1, locked: false };
    });
    if (list.length > 100) { const r = Math.min(1, 5800 / total); total = 0; items.forEach(i => { i.sec = Math.round(i.sec * r); total += i.sec; }); }
    const sess = { id: 'demo' + k, user: 'u2', kind: s === 'SIM' ? 'Simulasi' : 'Latihan', topics: [...new Set(list.map(q => q.topic))], status: 'done', countdown: true, limit: s === 'SIM' ? 6000 : timeFor(list.length), feedback: 'end', start, end: start + total * 1000, pos: 0, items };
    items.forEach(scoreItem); return sess;
  });
}

/* ---------- aturan ---------- */
const timeFor = n => Math.ceil(n * 6000 / 110);
const strategyTime = qs => qs.reduce((t, q) => t + SUBJECTS[subjOf(q.topic)].target, 0);
function scoreItem(i) { i.score = i.a === null ? 0 : i.q.options[i.a].score; }
const isTkp = i => subjOf(i.q.topic) === 'TKP';
function stat(items) {
  const x = { n: items.length, ok: 0, bad: 0, blank: 0, score: 0, sec: 0, tkp: 0 };
  for (const i of items) { x.score += i.score; x.sec += i.sec; if (isTkp(i)) x.tkp++; if (i.a === null) x.blank++; else if (!isTkp(i)) i.score === 5 ? x.ok++ : x.bad++; }
  x.max = x.n * 5; x.pct = pct(x.score, x.max); return x;
}
function simulationQuestions(all) { // dibagi rata per sub-materi; soal contoh diulang jika kurang
  const out = [];
  for (const s of Object.keys(SUBJECTS)) {
    const ts = TOPICS.filter(t => t.subject === s), n = SUBJECTS[s].n;
    for (let k = 0; k < n; k++) { const t = ts[k % ts.length], own = all.filter(q => q.topic === t.id), pool = own.length ? own : all.filter(q => subjOf(q.topic) === s); out.push(pool[Math.floor(k / ts.length) % pool.length]); }
  }
  return out;
}
const doneItems = () => mine().filter(s => s.status === 'done').sort((a, b) => a.end - b.end).flatMap(s => s.items);
function latestResult() { const m = new Map(); doneItems().forEach(i => m.set(i.q.id, i)); return m; }
const CURRENT_LIMIT = 20;
/* Pemahaman saat ini: jawaban pertama dari 20 soal berbeda terbaru per sub-materi. */
function firstAnswers() { const m = new Map(); doneItems().forEach(i => { if (!m.has(i.q.id)) m.set(i.q.id, i); }); return [...m.values()]; }
function currentByTopic() {
  const first = firstAnswers(), out = {};
  for (const t of TOPICS) out[t.id] = stat(first.filter(i => i.q.topic === t.id).slice(-CURRENT_LIMIT));
  return out;
}
function currentBySubject(cur, s) {
  const list = TOPICS.filter(t => t.subject === s).map(t => cur[t.id]), score = list.reduce((a, x) => a + x.score, 0), max = list.reduce((a, x) => a + x.max, 0);
  return { n: max / 5, score, max, pct: pct(score, max) };
}
const wrongIds = () => new Set([...latestResult()].filter(([, i]) => i.score < 5).map(([id]) => id));
function pickPool(o) {
  let p = db.questions.filter(q => o.topics.includes(q.topic));
  if (['acak', 'baru'].includes(o.source)) p = p.filter(inUse); // soal salah dan ditandai tidak dibatasi tanggal
  if (o.level !== 'campur') p = p.filter(q => q.level === o.level);
  const seen = latestResult();
  if (o.source === 'baru') p = p.filter(q => !seen.has(q.id));
  if (o.source === 'salah') { const w = wrongIds(); p = p.filter(q => w.has(q.id)); }
  if (o.source === 'tanda') { const b = db.bookmarks[db.me] || []; p = p.filter(q => b.includes(q.id)); }
  return p;
}
function shuffle(a) { a = [...a]; for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }
function startSession(qs, o) {
  const now = Date.now(), s = { id: uid(), user: db.me, kind: o.kind || 'Latihan', topics: [...new Set(qs.map(q => q.topic))], status: 'active', countdown: !!o.countdown, limit: o.countdown ? o.limit : null, deadline: o.countdown ? now + o.limit * 1000 : null, feedback: o.feedback || 'end', parent: o.parent || null, start: now, end: null, pos: 0,
    items: qs.map(q => ({ q: structuredClone(q), a: null, sec: 0, flag: false, locked: false, score: 0 })) };
  db.sessions.push(s); if (save()) location.hash = '#/kerjakan/' + s.id; else db.sessions.pop();
}
function finishSession(s, at = Date.now()) {
  if (s.status !== 'active') return;
  s.items.forEach(scoreItem); s.status = 'done'; s.end = s.deadline ? Math.min(at, s.deadline) : at; clearPads(s); save();
}
function clearPads(s) { s.items.forEach((_, i) => localStorage.removeItem(`cpns-pad-${s.id}-${i}`)); }
function sweepExpired() { db.sessions.filter(s => s.status === 'active' && s.deadline && Date.now() >= s.deadline).forEach(s => finishSession(s, s.deadline)); }
const sessTime = s => s.items.reduce((t, i) => t + i.sec, 0);
const sessTitle = s => s.kind === 'Simulasi' ? 'Simulasi penuh' : s.topics.length === 1 ? topicOf(s.topics[0]).name : [...new Set(s.topics.map(subjOf))].join(' + ') + ` (${s.topics.length} sub-materi)`;

/* ---------- tampilan bersama ---------- */
let toastT;
function toast(m) { const t = $('#toast'); t.textContent = m; t.classList.add('on'); clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove('on'), 2800); }
function dialog(title, body, actions = [['Tutup', null]], wide) {
  const d = $('#dlg'); d.className = wide ? 'wide' : '';
  d.innerHTML = `<h2 id="dlg-title">${esc(title)}</h2>${body}<div class="row">${actions.map((a, i) => `<button class="${a[2] || ''}" data-i="${i}">${esc(a[0])}</button>`).join('')}</div>`;
  $$('[data-i]', d).forEach(b => b.onclick = () => { const f = actions[+b.dataset.i][1]; d.close(); if (f) f(); });
  if (!d.open) d.showModal();
}
const confirmBox = (title, text, yes, fn) => dialog(title, `<p>${esc(text)}</p>`, [['Batal', null], [yes, fn, 'danger']]);
const bar = (name, v, color, sub = '', right = v + '%') => `<div class="bar"><span>${esc(name)}${sub ? `<small>${esc(sub)}</small>` : ''}</span><i style="--v:${v};--c:${color}"></i><span>${right}</span></div>`;
const dual = (name, color, sub, cur, all) => `<div class="dual"><div class="dual-h"><span><b>${esc(name)}</b>${sub ? ` <small>${esc(sub)}</small>` : ''}</span><span class="dual-v"><b>${cur.n ? cur.pct + '%' : '–'}</b> <small>rata-rata ${all.n ? all.pct + '%' : '–'}</small></span></div><div class="dual-b" role="img" aria-label="${esc(name)}: saat ini ${cur.n ? cur.pct + ' persen' : 'belum ada'}, rata-rata ${all.n ? all.pct + ' persen' : 'belum ada'}"><i style="--v:${cur.pct};--c:${color}"></i>${all.n ? `<em style="--v:${all.pct}"></em>` : ''}</div></div>`;
const tag = (t, c = '') => `<span class="tag ${c}">${esc(t)}</span>`;
function download(name, text, type) { const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([text], { type })); a.download = name; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000); }
const head = (t, p, right = '') => `<div class="head screen"><div><h1>${esc(t)}</h1><p>${esc(p)}</p></div><div class="row">${right}</div></div>`;
function shell(body, active) {
  const u = me(), nav = [['dashboard', 'home', 'Dashboard'], ['latihan', 'play', 'Latihan'], ['salah', 'x', 'Bank soal salah'], ['materi', 'book', 'Materi'], ['riwayat', 'clock', 'Riwayat']];
  const adm = [['admin-soal', 'list', 'Bank soal'], ['admin-tanggal', 'cal', 'Tanggal soal'], ['admin-materi', 'book', 'Kelola materi'], ['admin-pengguna', 'users', 'Pengguna']];
  const link = ([id, ic, n]) => `<a href="#/${id}" ${active === id ? 'aria-current="page"' : ''}>${icon(ic)}${n}</a>`;
  $('#app').innerHTML = `<div class="shell"><div class="top"><span class="brand">Drilling CPNS</span><button id="menu" aria-expanded="false">${icon('menu')}Menu</button></div>
  <nav class="side" id="side" aria-label="Menu utama"><div class="brand">Drilling CPNS</div>${nav.map(link).join('')}${u.role === 'admin' ? '<small>Admin</small>' + adm.map(link).join('') : ''}
  <div class="end"><a href="#/akun" ${active === 'akun' ? 'aria-current="page"' : ''}>${icon('key')}${esc(u.name)}</a><button id="theme">${icon('moon')}${db.theme === 'dark' ? 'Mode terang' : 'Mode gelap'}</button><button id="logout">${icon('out')}Keluar</button></div></nav><main>${body}</main></div>`;
  $('#menu').onclick = e => { const o = $('#side').classList.toggle('open'); e.currentTarget.setAttribute('aria-expanded', o); };
  $('#theme').onclick = () => { db.theme = db.theme === 'dark' ? 'light' : 'dark'; save(); route(); };
  $('#logout').onclick = () => { db.me = null; save(); location.hash = '#/login'; };
}
