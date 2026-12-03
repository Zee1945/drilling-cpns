/* Halaman peserta. */
'use strict';
const P = {};

/* ---------- akun ---------- */
P.login = () => {
  $('#app').innerHTML = `<div class="login"><form class="card" id="f"><div class="brand" style="padding:0 0 8px">Drilling CPNS</div><h1>Masuk</h1><p class="help">Prototipe. Data hanya tersimpan di browser ini.</p><div id="er" role="alert"></div>
  <label class="f"><span>Email</span><input name="email" type="email" autocomplete="username" required value="peserta@demo.id"></label>
  <label class="f"><span>Password</span><input name="pass" type="password" autocomplete="current-password" required value="demo1234"></label>
  <button class="pri" style="width:100%">Masuk</button>
  <h3>Akun contoh</h3><p class="help">Password semua akun: demo1234</p><div class="row">${[['peserta@demo.id', 'Peserta'], ['admin@demo.id', 'Admin'], ['baru@demo.id', 'Akun baru']].map(a => `<button type="button" data-e="${a[0]}">${a[1]}</button>`).join('')}</div></form></div>`;
  const f = $('#f'); $$('[data-e]').forEach(b => b.onclick = () => { f.email.value = b.dataset.e; f.pass.value = 'demo1234'; });
  f.onsubmit = e => {
    e.preventDefault(); const em = f.email.value.trim().toLowerCase(), now = Date.now(); const fails = (db.fails[em] || []).filter(t => now - t < 60000);
    const er = m => { $('#er').innerHTML = `<div class="err">${m}</div>`; };
    if (fails.length >= 5) return er('Terlalu banyak percobaan. Coba lagi dalam satu menit.');
    const u = db.users.find(u => u.email === em && u.pass === f.pass.value);
    if (!u) { db.fails[em] = [...fails, now]; save(); return er('Email atau password salah.'); }
    if (!u.active) return er('Akun ini dinonaktifkan. Hubungi admin.');
    delete db.fails[em]; db.me = u.id; save(); location.hash = u.must ? '#/akun' : '#/dashboard';
  };
};
P.akun = () => {
  const u = me();
  shell(head('Akun saya', u.email) + `${u.must ? '<div class="note">Ganti password dulu sebelum memakai aplikasi.</div>' : ''}<form class="card" id="f" style="max-width:480px"><h2>Ganti password</h2><div id="er" role="alert"></div>
  <label class="f"><span>Password lama</span><input type="password" name="o" required autocomplete="current-password"></label><label class="f"><span>Password baru (minimal 8 huruf atau angka)</span><input type="password" name="n" required minlength="8" autocomplete="new-password"></label>
  <label class="f"><span>Ulangi password baru</span><input type="password" name="r" required autocomplete="new-password"></label><button class="pri">Simpan password</button></form>
  <div class="card" style="max-width:480px;margin-top:16px"><h2>Data prototipe</h2><p class="help">Mengembalikan semua data contoh seperti awal.</p><button class="danger" id="reset">Reset data contoh</button></div>`, 'akun');
  $('#f').onsubmit = e => {
    e.preventDefault(); const f = e.target, er = f.o.value !== u.pass ? 'Password lama salah.' : f.n.value !== f.r.value ? 'Password baru tidak sama.' : f.n.value === f.o.value ? 'Password baru harus berbeda.' : '';
    if (er) { $('#er').innerHTML = `<div class="err">${er}</div>`; return; }
    u.pass = f.n.value; u.must = false; save(); toast('Password diganti'); location.hash = '#/dashboard';
  };
  $('#reset').onclick = () => confirmBox('Reset data?', 'Semua latihan, soal, dan akun tambahan di browser ini akan hilang.', 'Reset', () => {
    Object.keys(localStorage).filter(k => k.startsWith('cpns-')).forEach(k => localStorage.removeItem(k)); load(); location.hash = '#/login'; route();
  });
};

/* ---------- dashboard ---------- */
let dashF = { days: 30, sub: '' };
function streak(list) {
  const days = new Set(list.map(s => dayKey(s.end))); let n = 0, t = Date.now();
  if (!days.has(dayKey(t))) t -= 864e5;
  while (days.has(dayKey(t))) { n++; t -= 864e5; } return n;
}
function trendSvg(points) {
  if (!points.length) return '<p>Belum ada data.</p>';
  const W = 560, H = 220, x = i => 44 + (points.length === 1 ? 250 : i * 496 / (points.length - 1)), y = v => 180 - v * 1.6;
  const step = Math.ceil(points.length / 7);
  return `<svg class="chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="Tren pemahaman: ${points.map(p => p.k + ' ' + p.v + '%').join(', ')}">${[0, 50, 100].map(v => `<line x1="44" x2="540" y1="${y(v)}" y2="${y(v)}" stroke="var(--line)"/><text x="38" y="${y(v) + 4}" text-anchor="end">${v}%</text>`).join('')}
  <polyline points="${points.map((p, i) => x(i) + ',' + y(p.v)).join(' ')}" fill="none" stroke="var(--pri)" stroke-width="3"/>${points.map((p, i) => `<circle cx="${x(i)}" cy="${y(p.v)}" r="5" fill="var(--pri)"><title>${p.k}: ${p.v}%</title></circle>${i % step ? '' : `<text x="${x(i)}" y="205" text-anchor="middle">${p.k.slice(8)}/${p.k.slice(5, 7)}</text>`}<text x="${x(i)}" y="${y(p.v) - 10}" text-anchor="middle">${p.v}%</text>`).join('')}</svg>`;
}
P.dashboard = () => {
  const all = mine(), since = dashF.days ? Date.now() - dashF.days * 864e5 : 0;
  const done = all.filter(s => s.status === 'done' && s.end >= since), items = done.flatMap(s => s.items.map(i => ({ ...i, end: s.end }))).filter(i => !dashF.sub || subjOf(i.q.topic) === dashF.sub);
  const used = done.filter(s => !dashF.sub || s.items.some(i => subjOf(i.q.topic) === dashF.sub)), st = stat(items), active = all.filter(s => s.status === 'active');
  const subs = Object.keys(SUBJECTS).filter(s => !dashF.sub || s === dashF.sub), topics = TOPICS.filter(t => subs.includes(t.subject)).map(t => ({ t, s: stat(items.filter(i => i.q.topic === t.id)) }));
  const cur = currentByTopic(), byLow = (a, b) => cur[a.t.id].pct - cur[b.t.id].pct;
  const tried = topics.filter(x => cur[x.t.id].n && cur[x.t.id].pct < 100).sort(byLow), weak = [...tried.filter(x => cur[x.t.id].n >= 5), ...tried.filter(x => cur[x.t.id].n < 5)].slice(0, 3);
  const dualNote = `<p class="help"><b>Batang dan angka tebal</b>: pemahaman saat ini, dari jawaban pertama pada maksimal 20 soal berbeda terbaru tiap sub-materi. Tidak terpengaruh filter periode. <b>Garis tegak</b>: rata-rata semua jawaban pada periode yang dipilih.</p>`;
  const days = {}; items.forEach(i => (days[dayKey(i.end)] ??= []).push(i));
  const trend = Object.keys(days).sort().map(k => ({ k, v: stat(days[k]).pct })), sim = used.filter(s => s.kind === 'Simulasi').sort((a, b) => b.end - a.end)[0];
  const filter = `<select id="fd" aria-label="Periode">${[[7, '7 hari'], [30, '30 hari'], [0, 'Semua']].map(o => `<option value="${o[0]}" ${dashF.days === o[0] ? 'selected' : ''}>${o[1]}</option>`).join('')}</select><select id="fs" aria-label="Tes"><option value="">Semua tes</option>${Object.keys(SUBJECTS).map(s => `<option ${dashF.sub === s ? 'selected' : ''}>${s}</option>`).join('')}</select><a class="btn pri" href="#/latihan">${icon('play')}Mulai latihan</a>`;
  const cont = active.map(s => `<div class="card row" style="margin-bottom:16px"><div style="flex:1"><b>Lanjutkan: ${esc(sessTitle(s))}</b><div class="help">${s.items.filter(i => i.a !== null).length} dari ${s.items.length} soal terjawab</div></div><a class="btn pri" href="#/kerjakan/${s.id}">Lanjutkan</a></div>`).join('');
  shell(head('Dashboard', `Halo, ${me().name}. Ini perkembangan latihanmu.`, filter) + cont + (items.length ? `
  <div class="grid g4">${[[used.length, 'latihan selesai'], [st.n, 'soal dikerjakan'], [dur(st.sec), 'total waktu'], [streak(all.filter(s => s.status === 'done')) + ' hari', 'latihan beruntun']].map(a => `<div class="card stat"><b>${a[0]}</b><span>${a[1]}</span></div>`).join('')}</div>
  <div class="grid g2"><div class="card"><h2>Pemahaman per tes</h2>${subs.map(s => { const x = stat(items.filter(i => subjOf(i.q.topic) === s)); return dual(s, colorOf(s), '', currentBySubject(cur, s), x); }).join('')}${dualNote}<h3>Tren rata-rata per hari</h3>${trendSvg(trend)}</div>
  <div class="card"><h2>Paling perlu dilatih</h2>${weak.length ? weak.map(x => `<div class="row" style="margin-bottom:12px"><div style="flex:1"><b>${esc(x.t.name)}</b><div class="help">${x.t.subject} · saat ini ${cur[x.t.id].pct}%${cur[x.t.id].n < 5 ? ' · data masih sedikit' : ''}</div></div><a class="btn" href="#/latihan/${x.t.id}">Latih sekarang</a></div>`).join('') : '<p class="help">Belum ada kelemahan yang tercatat.</p>'}
  <h3>Simulasi terakhir</h3>${sim ? subs.map(s => { const v = sim.items.filter(i => subjOf(i.q.topic) === s).reduce((t, i) => t + i.score, 0), m = SUBJECTS[s]; return `<div class="row" style="margin-bottom:6px"><span style="flex:1">${s}: <b>${v}</b> (batas ${m.min})</span>${tag(v >= m.min ? 'Lewat batas' : 'Di bawah batas', v >= m.min ? 'ok' : 'bad')}</div>`; }).join('') : '<p class="help">Belum ada simulasi.</p>'}
  <h3>Kecepatan per soal</h3><div class="tw"><table><tr><th>Tes</th><th class="n">Rata-rata</th><th class="n">Target</th></tr>${subs.map(s => { const x = stat(items.filter(i => subjOf(i.q.topic) === s)); return `<tr><td>${s}</td><td class="n">${x.n ? Math.round(x.sec / x.n) + ' dtk' : '–'}</td><td class="n">${SUBJECTS[s].target} dtk</td></tr>`; }).join('')}</table></div></div></div>
  <div class="card"><h2>Pemahaman per sub-materi</h2>${dualNote}<div class="dual-grid">${subs.map(s => `<div><h3>${s}</h3>${topics.filter(x => x.t.subject === s).map(x => dual(x.t.name, colorOf(s), cur[x.t.id].n && cur[x.t.id].n < 5 ? 'data sedikit' : '', cur[x.t.id], x.s)).join('')}</div>`).join('')}</div></div>` : `<div class="card"><h2>Belum ada data</h2><p>Kerjakan latihan pertama. Hasilnya akan muncul di sini.</p><a class="btn pri" href="#/latihan">Mulai latihan pertama</a></div>`), 'dashboard');
  $('#fd').onchange = e => { dashF.days = +e.target.value; P.dashboard(); }; $('#fs').onchange = e => { dashF.sub = e.target.value; P.dashboard(); };
};

/* ---------- pilih latihan ---------- */
let W;
P.latihan = tid => {
  const t = tid && topicOf(tid);
  W = { step: t ? 3 : 1, sub: t ? t.subject : '', topics: t ? [t.id] : [], n: 10, source: 'acak', level: 'campur', timer: 'down', basis: 'resmi', min: '', feedback: 'end' }; wizard();
};
function wizard() {
  const simEmpty = Object.keys(SUBJECTS).filter(s => !db.questions.some(q => subjOf(q.topic) === s && inUse(q)));
  const names = ['Pilih tes', 'Pilih sub-materi', 'Atur latihan'];
  let b = `<div class="steps">${names.map((n, i) => `<span ${W.step === i + 1 ? 'aria-current="step"' : ''}>${i + 1}. ${n}</span>`).join('')}</div>`;
  if (W.step === 1) b += `<div class="grid g3">${Object.entries(SUBJECTS).map(([k, s]) => `<button class="card" data-sub="${k}" style="display:block;text-align:left;border-top:4px solid ${colorOf(k)}"><h2>${k}</h2><p>${s.name}</p><span class="help">${TOPICS.filter(t => t.subject === k).length} sub-materi · ${db.questions.filter(q => subjOf(q.topic) === k && inUse(q)).length} soal</span><p class="help" style="margin:8px 0 0">${ruleText(db.dateRules[k])}</p></button>`).join('')}</div>
  <div class="card row"><div style="flex:1;min-width:220px"><h2 style="margin:0">Simulasi penuh</h2><span class="help">110 soal, 100 menit, pembahasan di akhir. Di prototipe ini soal contoh diulang karena soalnya sedikit.${simEmpty.length ? ` <b>Belum bisa dimulai: tidak ada soal ${simEmpty.join(' dan ')} pada tanggal yang dipilih admin.</b>` : ''}</span></div><button class="pri" id="sim" ${simEmpty.length ? 'disabled' : ''}>Mulai simulasi</button></div>`;
  if (W.step === 2) {
    const ts = TOPICS.filter(t => t.subject === W.sub), gs = [...new Set(ts.map(t => t.group))];
    b += `<div class="card">${gs.map(g => `${g ? `<h3>${g}</h3>` : ''}<div class="grid g2">${ts.filter(t => t.group === g).map(t => `<label class="choice"><input type="checkbox" value="${t.id}" ${W.topics.includes(t.id) ? 'checked' : ''}><span>${t.name}<small>${db.questions.filter(q => q.topic === t.id && inUse(q)).length} soal</small></span></label>`).join('')}</div>`).join('')}<div class="row"><button id="back">Kembali</button><button id="all">Pilih semua</button><button class="pri" id="next" ${W.topics.length ? '' : 'disabled'}>Lanjut</button></div></div>`;
  }
  if (W.step === 3) {
    const rad = (n, list) => `<div class="grid g2">${list.map(o => `<label class="choice"><input type="radio" name="${n}" value="${o[0]}" ${W[n] === o[0] ? 'checked' : ''}><span>${o[1]}<small>${o[2] || ''}</small></span></label>`).join('')}</div>`;
    b += `<div class="card"><p><b>${W.topics.map(i => topicOf(i).name).join(', ')}</b></p>
    <h3>Jumlah soal</h3><div class="row">${[5, 10, 20, 30].map(n => `<button data-n="${n}" aria-pressed="${W.n === n}" class="${W.n === n ? 'pri' : ''}">${n}</button>`).join('')}<label class="row">Angka sendiri <input id="n" type="number" min="1" max="110" value="${W.n}" style="width:90px"></label></div>
    <h3>Sumber soal</h3>${rad('source', [['acak', 'Acak'], ['baru', 'Belum pernah dikerjakan'], ['salah', 'Pernah salah', 'Termasuk TKP dengan skor di bawah 5. Tidak dibatasi tanggal'], ['tanda', 'Ditandai', 'Tidak dibatasi tanggal']])}
    <h3>Kesulitan</h3>${rad('level', [['campur', 'Campur'], ['mudah', 'Mudah'], ['sedang', 'Sedang'], ['sulit', 'Sulit']])}
    <h3>Timer</h3>${rad('timer', [['down', 'Timer mundur', 'Waktu habis, jawaban langsung dikumpulkan'], ['none', 'Tanpa timer mundur', 'Lama pengerjaan tetap dicatat']])}
    ${W.timer === 'down' ? rad('basis', [['resmi', 'Rata-rata ujian', '100 menit untuk 110 soal'], ['strategi', 'Target strategi', 'TWK 40, TIU 85, TKP 40 detik']]) + `<label class="f"><span>Ubah total waktu dalam menit (boleh kosong)</span><input id="min" type="number" min="1" max="300" value="${esc(W.min)}" style="max-width:180px"></label>` : ''}
    <h3>Pembahasan</h3>${rad('feedback', [['end', 'Di akhir'], ['now', 'Setelah tiap soal']])}<div id="sum" class="okbox" role="status"></div><div class="row"><button id="back">Kembali</button><button class="pri" id="go">Mulai latihan</button></div></div>`;
  }
  shell(head('Latihan', 'Mau latihan apa hari ini?') + b, 'latihan');
  $$('[data-sub]').forEach(x => x.onclick = () => { W.sub = x.dataset.sub; W.topics = []; W.step = 2; wizard(); });
  if ($('#sim')) $('#sim').onclick = () => confirmBox('Mulai simulasi?', 'Waktu 100 menit langsung berjalan.', 'Mulai', () => startSession(simulationQuestions(db.questions.filter(inUse)), { kind: 'Simulasi', countdown: true, limit: 6000 }));
  if ($('#back')) $('#back').onclick = () => { W.step--; wizard(); };
  if (W.step === 2) {
    $$('main input[type=checkbox]').forEach(c => c.onchange = () => { W.topics = $$('main input:checked').map(x => x.value); $('#next').disabled = !W.topics.length; });
    $('#all').onclick = () => { W.topics = TOPICS.filter(t => t.subject === W.sub).map(t => t.id); wizard(); }; $('#next').onclick = () => { W.step = 3; wizard(); };
  }
  if (W.step === 3) {
    const limit = n => W.min ? Math.round(+W.min * 60) : W.basis === 'strategi' ? n * SUBJECTS[W.sub].target : timeFor(n);
    const sum = () => { const p = pickPool(W).length, n = Math.min(p, W.n); $('#sum').className = p >= W.n ? 'okbox' : 'note'; $('#sum').textContent = (p >= W.n ? `${n} soal siap.` : p ? `Hanya tersedia ${p} soal. Kamu bisa lanjut dengan ${p} soal.` : 'Tidak ada soal yang cocok. Ubah pilihanmu.') + (n && W.timer === 'down' ? ` Waktu: ${dur(limit(n))}.` : ''); $('#go').disabled = !n; $('#go').textContent = n && n < W.n ? `Mulai dengan ${n} soal` : 'Mulai latihan'; };
    $$('[data-n]').forEach(x => x.onclick = () => { W.n = +x.dataset.n; wizard(); });
    $('#n').oninput = e => { W.n = Math.min(110, Math.max(1, Math.floor(+e.target.value) || 1)); sum(); };
    $$('main input[type=radio]').forEach(r => r.onchange = () => { W[r.name] = r.value; r.name === 'timer' ? wizard() : sum(); });
    if ($('#min')) $('#min').oninput = e => { const v = +e.target.value; W.min = v > 0 ? Math.min(300, v) : ''; sum(); };
    $('#go').onclick = () => { const qs = shuffle(pickPool(W)).slice(0, W.n); startSession(qs, { countdown: W.timer === 'down', limit: limit(qs.length), feedback: W.feedback }); }; sum();
  }
}

/* ---------- bank soal salah ---------- */
P.salah = () => {
  const w = wrongIds(), list = [...latestResult().values()].filter(i => w.has(i.q.id));
  shell(head('Bank soal salah', 'Soal yang hasil terakhirnya belum maksimal. Untuk TKP: skor di bawah 5.', list.length ? `<button class="pri" id="go">${icon('play')}Latih semua (${list.length})</button>` : '') +
    (list.length ? list.map(i => `<details><summary><span class="grow">${esc(i.q.text)}</span>${tag(topicOf(i.q.topic).name)}</summary><div>${review(i)}</div></details>`).join('') : '<div class="card"><p>Tidak ada soal salah. Kerjakan latihan dulu.</p><a class="btn pri" href="#/latihan">Mulai latihan</a></div>'), 'salah');
  if ($('#go')) $('#go').onclick = () => startSession(shuffle(list.map(i => i.q)), {});
};

/* ---------- materi ---------- */
const lessonOf = t => ({ ...t.lesson, ...(db.lessons[t.id] || {}) });
let matF = { sub: 'TWK', q: '' };
P.materi = tid => (tid && topicOf(tid) ? lessonPage(topicOf(tid)) : lessonList());
function lessonList() {
  shell(head('Materi', 'Pilih tes, lalu buka sub-materi yang ingin dipelajari') + `<div class="mat-tabs" role="group" aria-label="Pilih tes">${Object.entries(SUBJECTS).map(([k, s]) => `<button data-ms="${k}" style="--c:${colorOf(k)}"><b>${k}</b><span>${s.name}</span><small>${TOPICS.filter(t => t.subject === k).length} sub-materi</small></button>`).join('')}</div>
  <label class="mat-search">${icon('search')}<input id="mq" type="search" placeholder="Cari di semua materi" aria-label="Cari materi" value="${esc(matF.q)}"></label><div id="ml" aria-live="polite"></div>`, 'materi');
  const cur = currentByTopic();
  const draw = () => {
    const q = matF.q.trim().toLowerCase(), list = TOPICS.filter(t => q ? (t.name + ' ' + t.group + ' ' + lessonOf(t).kata).toLowerCase().includes(q) : t.subject === matF.sub);
    $$('[data-ms]').forEach(b => b.setAttribute('aria-pressed', !q && b.dataset.ms === matF.sub));
    const groups = [...new Set(list.map(t => t.subject + '|' + t.group))];
    $('#ml').innerHTML = groups.map(g => { const [s, n] = g.split('|'), rows = list.filter(t => t.subject === s && t.group === n);
      return `<section class="mat-group" style="--c:${colorOf(s)}"><h2>${n ? 'Kemampuan ' + n.toLowerCase() : SUBJECTS[s].name}</h2><div class="mat-list">${rows.map(t => { const c = cur[t.id], no = TOPICS.filter(x => x.subject === s).indexOf(t) + 1;
        return `<a class="mat-row" href="#/materi/${t.id}"><span class="mat-no">${no}</span><span class="mat-name"><b>${t.name}</b><small>${esc(lessonOf(t).penjelasan)}</small></span><span class="mat-prog"><small>${c.n ? 'Pemahaman ' + c.pct + '%' : 'Belum dilatih'}</small><i style="--v:${c.pct}"></i></span>${icon('right')}</a>`; }).join('')}</div></section>`; }).join('') || '<div class="card">Materi tidak ditemukan. Coba kata lain.</div>';
  };
  $$('[data-ms]').forEach(b => b.onclick = () => { matF = { sub: b.dataset.ms, q: '' }; $('#mq').value = ''; draw(); });
  $('#mq').oninput = e => { matF.q = e.target.value; draw(); }; draw();
}
function lessonPage(t) {
  matF = { sub: t.subject, q: '' };
  const l = lessonOf(t), q = db.questions.find(x => x.topic === t.id), best = q.options.findIndex(o => o.score === 5), c = currentByTopic()[t.id], tkp = t.subject === 'TKP';
  const sib = TOPICS.filter(x => x.subject === t.subject), at = sib.indexOf(t), prev = sib[at - 1], next = sib[at + 1];
  const secs = [['inti', 'Penjelasan'], ['contoh', 'Contoh soal'], ['cara', 'Cara menjawab'], ['kata', 'Kata kunci'], ...(l.jebakan ? [['jebak', 'Waspada jebakan']] : []), ['trik', 'Trik cepat']];
  const body = {
    inti: `<p class="lead">${esc(l.penjelasan)}</p><ul class="points">${l.inti.map(x => `<li>${esc(x)}</li>`).join('')}</ul>`,
    contoh: `<p class="help">Coba jawab dulu. Pembahasan muncul setelah kamu memilih.</p>${q.fig || q.img ? `<div class="figure" style="display:inline-block">${picture(q)}</div>` : ''}<p class="qtext">${esc(q.text)}</p><div class="opts">${q.options.map((o, i) => `<button class="opt" data-ex="${i}" aria-pressed="false"><b>${L[i]}</b><span>${optionHtml(o)}</span><span class="sc"></span></button>`).join('')}</div><div id="exr" role="status"></div>`,
    cara: `<ol class="flow">${l.langkah.map(x => `<li>${esc(x)}</li>`).join('')}</ol>`,
    kata: `<p class="help">Jika kata ini muncul di soal, ingat materi ini.</p><div class="row">${l.kata.split(',').map(x => x.trim()).filter(Boolean).map(x => tag(x)).join('')}</div>`,
    jebak: `<div class="call warn">${icon('alert')}<p>${esc(l.jebakan)}</p></div>`,
    trik: `<div class="call good">${icon('bulb')}<p>${esc(l.trik)}</p></div>`,
  };
  shell(`<div class="lesson" style="--c:${colorOf(t.subject)}"><nav class="crumb" aria-label="Lokasi"><a href="#/materi">Materi</a><span aria-hidden="true">/</span><span>${t.subject}</span>${t.group ? `<span aria-hidden="true">/</span><span>${t.group}</span>` : ''}</nav>
  <header class="les-head"><div><h1>${t.name}</h1><p>Sub-materi ${at + 1} dari ${sib.length} · ${c.n ? `pemahaman saat ini ${c.pct}%${c.n < 5 ? ' (data masih sedikit)' : ''}` : 'belum dilatih'}</p></div><a class="btn pri" href="#/latihan/${t.id}">${icon('play')}Latih materi ini</a></header>
  <div class="les-grid"><nav class="les-nav" aria-label="Isi materi">${secs.map(([id, n], i) => `<button data-go="${id}" ${i ? '' : 'aria-current="true"'}><span>${i + 1}</span>${n}</button>`).join('')}</nav>
  <div class="les-body">${secs.map(([id, n], i) => `<section id="sec-${id}" tabindex="-1" aria-labelledby="h-${id}"><h2 id="h-${id}"><span>${i + 1}</span>${n}</h2>${body[id]}</section>`).join('')}
  <nav class="les-foot" aria-label="Sub-materi lain">${prev ? `<a class="btn" href="#/materi/${prev.id}">${icon('left')}${prev.name}</a>` : '<span></span>'}${next ? `<a class="btn" href="#/materi/${next.id}">${next.name}${icon('right')}</a>` : ''}</nav></div></div></div>`, 'materi');
  const cur = id => $$('.les-nav [data-go]').forEach(b => b.dataset.go === id ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current'));
  let hold = 0;
  $$('.les-nav [data-go]').forEach(b => b.onclick = () => { const s = $('#sec-' + b.dataset.go); hold = Date.now() + 900; cur(b.dataset.go); s.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); s.focus({ preventScroll: true }); });
  const io = new IntersectionObserver(es => { if (!document.querySelector('.lesson')) return io.disconnect(); if (Date.now() < hold) return; const e = es.find(x => x.isIntersecting); if (e) cur(e.target.id.slice(4)); }, { rootMargin: '-20% 0px -70% 0px' });
  $$('.les-body section').forEach(s => io.observe(s));
  $$('[data-ex]').forEach(b => b.onclick = () => {
    const k = +b.dataset.ex, sc = q.options[k].score;
    $$('[data-ex]').forEach((x, i) => { x.disabled = true; x.setAttribute('aria-pressed', i === k); $('.sc', x).innerHTML = tkp ? tag('Skor ' + q.options[i].score, i === best ? 'ok' : '') : i === best ? tag('Kunci', 'ok') : i === k ? tag('Salah', 'bad') : ''; });
    $('#exr').innerHTML = `<div class="call ${sc === 5 ? 'good' : 'warn'}">${icon(sc === 5 ? 'bulb' : 'alert')}<p><b>${tkp ? 'Skormu ' + sc + '. Jawaban terbaik: ' + L[best] : sc === 5 ? 'Benar' : 'Belum tepat. Kunci: ' + L[best]}.</b> ${esc(q.why)}</p></div>`;
  });
}

/* ---------- riwayat ---------- */
let histF = { from: '', to: '', sub: '', topic: '', st: '' };
P.riwayat = () => {
  const opt = (list, v, all) => `<option value="">${all}</option>` + list.map(o => `<option value="${o[0]}" ${v === o[0] ? 'selected' : ''}>${o[1]}</option>`).join('');
  const list = mine().filter(s => (!histF.st || s.status === histF.st) && (!histF.sub || s.topics.some(t => subjOf(t) === histF.sub)) && (!histF.topic || s.topics.includes(histF.topic)) && (!histF.from || dayKey(s.start) >= histF.from) && (!histF.to || dayKey(s.start) <= histF.to)).sort((a, b) => b.start - a.start);
  shell(head('Riwayat latihan', `${list.length} latihan`) + `<div class="card row" style="margin-bottom:16px"><label>Dari <input type="date" data-k="from" value="${histF.from}"></label><label>Sampai <input type="date" data-k="to" value="${histF.to}"></label><select data-k="sub" aria-label="Tes">${opt(Object.keys(SUBJECTS).map(s => [s, s]), histF.sub, 'Semua tes')}</select><select data-k="topic" aria-label="Sub-materi">${opt(TOPICS.map(t => [t.id, t.name]), histF.topic, 'Semua sub-materi')}</select><select data-k="st" aria-label="Status">${opt(Object.entries(STATUS).map(([k, v]) => [k, v[0]]), histF.st, 'Semua status')}</select></div>` +
    (list.length ? list.map(s => { const x = stat(s.items), done = s.status === 'done';
      return `<div class="card" style="margin-bottom:12px"><div class="row"><div style="flex:1;min-width:200px"><b>${esc(sessTitle(s))}</b><div class="help">${dateText(s.start)} · ${s.kind}${s.parent ? ' ulang' : ''}</div></div>${tag(...STATUS[s.status])}</div><p style="margin:8px 0">${s.items.length} soal · ${dur(sessTime(s))}${done ? ` · nilai <b>${x.score}/${x.max}</b> · pemahaman <b>${x.pct}%</b>` : ''}</p><div class="row">${done ? `<a class="btn" href="#/laporan/${s.id}">Buka laporan</a><button data-a="pdf" data-id="${s.id}">${icon('down')}PDF</button><button data-a="again" data-id="${s.id}">Ulangi soal</button>${x.score < x.max ? `<button data-a="wrong" data-id="${s.id}">Latih yang salah</button>` : ''}` : s.status === 'active' ? `<a class="btn pri" href="#/kerjakan/${s.id}">Lanjutkan</a>` : `<button data-a="again" data-id="${s.id}">Ulangi soal</button>`}<button class="danger" data-a="del" data-id="${s.id}">${icon('trash')}Hapus</button></div></div>`; }).join('') : '<div class="card">Tidak ada riwayat yang cocok.</div>'), 'riwayat');
  $$('[data-k]').forEach(e => e.onchange = () => { histF[e.dataset.k] = e.value; P.riwayat(); });
  $$('[data-a]').forEach(b => b.onclick = () => { const s = getSession(b.dataset.id); ({
    pdf: () => { printNext = true; location.hash = '#/laporan/' + s.id; }, again: () => repeat(s, s.items), wrong: () => repeat(s, s.items.filter(i => i.score < 5)),
    del: () => confirmBox('Hapus riwayat?', 'Data tidak bisa dikembalikan. Angka dashboard ikut berubah.', 'Hapus', () => { clearPads(s); db.sessions = db.sessions.filter(x => x.id !== s.id); save(); toast('Riwayat dihapus'); P.riwayat(); }) })[b.dataset.a](); });
};
function repeat(s, items) { startSession(items.map(i => i.q), { kind: s.kind === 'Simulasi' && items.length === s.items.length ? 'Simulasi' : 'Latihan', countdown: s.countdown, limit: items.length === s.items.length ? s.limit : timeFor(items.length), feedback: s.feedback, parent: s.id }); }

/* ---------- laporan ---------- */
let printNext = false;
function review(i) {
  return `${i.q.fig || i.q.img ? `<div class="figure">${picture(i.q)}</div>` : ''}${i.q.options.map((o, k) => `<div class="row" style="padding:5px 0"><b>${L[k]}.</b>${optionHtml(o)} ${k === i.a ? tag('Jawabanmu') : ''}${o.score === 5 ? tag(isTkp(i) ? 'Skor 5' : 'Kunci', 'ok') : isTkp(i) ? tag('Skor ' + o.score) : ''}</div>`).join('')}<h3>Pembahasan</h3><p>${esc(i.q.why)}</p>${i.q.whyImg ? `<div class="figure"><img src="${esc(i.q.whyImg)}" alt="${esc(i.q.whyAlt)}"></div>` : ''}`;
}
const itemState = i => i.a === null ? ['Kosong', 'warn'] : isTkp(i) ? ['Skor ' + i.score, i.score === 5 ? 'ok' : ''] : i.score === 5 ? ['Benar', 'ok'] : ['Salah', 'bad'];
function donut(parts) {
  const n = parts.reduce((t, p) => t + p[1], 0); let a = 0;
  return `<div class="row"><svg viewBox="0 0 120 120" width="140" role="img" aria-label="${parts.map(p => p[0] + ' ' + p[1]).join(', ')}">${parts.filter(p => p[1]).map(p => { const f = p[1] / n * 289.03, s = `<circle cx="60" cy="60" r="46" fill="none" stroke="${p[2]}" stroke-width="18" stroke-dasharray="${f} 289.03" stroke-dashoffset="${-a}" transform="rotate(-90 60 60)"/>`; a += f; return s; }).join('')}<text x="60" y="67" text-anchor="middle" font-size="22" fill="currentColor">${n}</text></svg><div class="legend" style="flex-direction:column;gap:6px">${parts.map(p => `<span><i style="background:${p[2]}"></i>${p[0]}: ${p[1]}</span>`).join('')}</div></div>`;
}
function timeSvg(items) {
  const max = Math.max(60, ...items.map(i => i.sec)), w = Math.max(6, Math.min(34, 900 / items.length)), W = 50 + w * items.length;
  return `<div class="tw"><svg class="chart" style="min-width:${Math.min(W, 900)}px;max-width:${Math.max(W, 320)}px" viewBox="0 0 ${W} 190" role="img" aria-label="Waktu per soal">${[0, .5, 1].map(f => `<line x1="40" x2="${W}" y1="${160 - f * 140}" y2="${160 - f * 140}" stroke="var(--line)"/><text x="34" y="${164 - f * 140}" text-anchor="end">${Math.round(max * f)}</text>`).join('')}${items.map((i, k) => `<rect class="hit" data-go="${k}" x="${42 + k * w}" y="${160 - i.sec / max * 140}" width="${w - 2}" height="${Math.max(2, i.sec / max * 140)}" fill="${i.sec > SUBJECTS[subjOf(i.q.topic)].target ? 'var(--bad)' : 'var(--pri)'}"><title>Soal ${k + 1}: ${i.sec} detik</title></rect>${items.length <= 30 ? `<text x="${41 + k * w + w / 2}" y="178" text-anchor="middle">${k + 1}</text>` : ''}`).join('')}</svg></div>`;
}
P.laporan = id => {
  const s = getSession(id);
  if (!s || s.status !== 'done') return shell('<div class="card"><h1>Laporan tidak ditemukan</h1><p>Laporan ini tidak ada atau bukan milikmu.</p><a class="btn" href="#/riwayat">Ke riwayat</a></div>', 'riwayat');
  const x = stat(s.items), subs = Object.keys(SUBJECTS).filter(k => s.topics.some(t => subjOf(t) === k)), ts = s.topics.map(t => ({ t: topicOf(t), s: stat(s.items.filter(i => i.q.topic === t)) }));
  const tk = s.items.filter(i => isTkp(i) && i.a !== null).length, blank = x.blank;
  const parts = [['Benar', x.ok, 'var(--pri)'], ['Salah', x.bad, 'var(--bad)'], ...(x.tkp ? [['TKP terjawab', tk, 'var(--tkp)']] : []), ['Kosong', blank, 'var(--muted)']];
  const sim = s.kind === 'Simulasi', limits = subs.map(k => { const z = stat(s.items.filter(i => subjOf(i.q.topic) === k)); return { k, v: z.score, pass: z.score >= SUBJECTS[k].min, pct: z.pct, n: z.n, sec: z.sec, ok: z.ok, bad: z.bad, blank: z.blank, max: z.max }; });
  const passAll = limits.every(l => l.pass);
  shell(head('Laporan hasil', `${sessTitle(s)} · ${dateText(s.start)}`, `<button id="pdf" class="pri">${icon('down')}Unduh PDF</button><button id="json">JSON</button><button id="again">Ulangi soal</button>${x.score < x.max ? '<button id="wrong">Latih yang salah</button>' : ''}`) + `<div class="screen">
  ${sim ? `<div class="${passAll ? 'okbox' : 'err'}"><b>${passAll ? 'Lewat semua nilai minimal' : 'Belum lewat semua nilai minimal'}</b> (${limits.map(l => `${l.k} ${l.v}/${SUBJECTS[l.k].min}`).join(', ')})</div>` : ''}
  <div class="grid g4">${[[x.score + ' / ' + x.max, 'nilai'], [x.pct + '%', 'pemahaman'], [dur(x.sec), 'waktu pengerjaan'], [Math.round(x.sec / x.n) + ' dtk', 'rata-rata per soal']].map(a => `<div class="card stat"><b>${a[0]}</b><span>${a[1]}</span></div>`).join('')}</div>
  <div class="grid g2"><div class="card"><h2>Hasil jawaban</h2>${donut(parts)}</div><div class="card"><h2>Pemahaman per sub-materi</h2>${ts.map(r => bar(r.t.name, r.s.pct, colorOf(r.t.subject), r.s.n < 5 ? 'data masih sedikit' : r.s.n + ' soal')).join('')}</div></div>
  <div class="card" style="margin-bottom:16px"><h2>Waktu per soal (detik)</h2><p class="help">Merah berarti melewati target. Klik batang untuk membuka soalnya.</p>${timeSvg(s.items)}</div>
  <div class="card"><div class="row" style="margin-bottom:12px"><h2 style="margin:0;flex:1">Detail setiap soal</h2><select id="flt" aria-label="Saring soal"><option value="">Semua</option><option value="b">Benar / skor 5</option><option value="s">Salah / skor di bawah 5</option><option value="k">Kosong</option><option value="r">Ragu-ragu</option></select></div><div id="list">${s.items.map((i, k) => `<details id="it${k}" data-f="${i.a === null ? 'k' : i.score === 5 ? 'b' : 's'}${i.flag ? 'r' : ''}"><summary><b>${k + 1}</b><span class="grow">${esc(i.q.text)}</span>${i.flag ? tag('Ragu', 'warn') : ''}${tag(...itemState(i))}<span>${i.sec} dtk</span></summary><div><p class="help">${topicOf(i.q.topic).name} · ${i.q.level} · target ${SUBJECTS[subjOf(i.q.topic)].target} dtk</p>${review(i)}${i.score < 5 ? `<label class="f"><span>Penyebab belum tepat</span><select data-cause="${k}" style="max-width:260px"><option value="">Belum dipilih</option>${['Konsep', 'Kurang teliti', 'Kurang waktu', 'Menebak'].map(c => `<option ${i.cause === c ? 'selected' : ''}>${c}</option>`).join('')}</select></label>` : ''}</div></details>`).join('')}</div></div></div><div class="print" id="print"></div>`, 'riwayat');
  const printHtml = () => `<h1>Laporan Latihan SKD CPNS</h1><p>Judul: ${esc(sessTitle(s))}<br>Jenis: ${s.kind}<br>Peserta: ${esc(me().name)}<br>Mulai: ${dateText(s.start)}<br>Jumlah soal: ${x.n}<br>Timer: ${s.countdown ? 'mundur ' + dur(s.limit) : 'tanpa timer mundur'}<br>Waktu pengerjaan: ${dur(x.sec)}<br>Nilai: ${x.score} dari ${x.max} (${x.pct}%)<br>Benar ${x.ok}, salah ${x.bad}, TKP terjawab ${tk}, kosong ${x.blank}</p>
  <h2>Ringkasan per tes</h2><table><tr><th>Tes</th><th>Soal</th><th>Nilai</th><th>Pemahaman</th><th>Waktu</th>${sim ? '<th>Batas</th><th>Hasil</th>' : ''}</tr>${limits.map(l => `<tr><td>${l.k}</td><td>${l.n}</td><td>${l.v}/${l.max}</td><td>${l.pct}%</td><td>${l.sec} dtk</td>${sim ? `<td>${SUBJECTS[l.k].min}</td><td>${l.pass ? 'Lewat batas' : 'Di bawah batas'}</td>` : ''}</tr>`).join('')}</table>
  <h2>Per sub-materi</h2><table><tr><th>Sub-materi</th><th>Soal</th><th>Nilai</th><th>Pemahaman</th><th>Rata-rata waktu</th><th>Catatan</th></tr>${ts.map(r => `<tr><td>${r.t.subject} - ${r.t.name}</td><td>${r.s.n}</td><td>${r.s.score}/${r.s.max}</td><td>${r.s.pct}%</td><td>${Math.round(r.s.sec / r.s.n)} dtk</td><td>${r.s.n < 5 ? 'Data masih sedikit' : ''}</td></tr>`).join('')}</table>
  <h2>Rincian soal</h2>${s.items.map((i, k) => { const b = i.q.options.findIndex(o => o.score === 5); return `<div class="q"><b>${k + 1}. [${topicOf(i.q.topic).subject} - ${topicOf(i.q.topic).name}] ${esc(i.q.text)}</b>${i.q.fig || i.q.img ? `<div>${picture(i.q)}</div><div>Deskripsi gambar: ${esc(i.q.alt)}</div>` : ''}${i.q.options.map((o, n) => `<div>${L[n]}. ${esc(optionText(o))}${isTkp(i) ? ` (skor ${o.score})` : ''}</div>`).join('')}<div>Jawaban: ${i.a === null ? 'kosong' : L[i.a]} | ${isTkp(i) ? 'Jawaban terbaik' : 'Kunci'}: ${L[b]} | Hasil: ${itemState(i)[0]} | Skor: ${i.score}/5 | Waktu: ${i.sec} dtk (target ${SUBJECTS[subjOf(i.q.topic)].target} dtk) | Ragu: ${i.flag ? 'ya' : 'tidak'}${i.cause ? ' | Penyebab: ' + esc(i.cause) : ''}</div><div>Pembahasan: ${esc(i.q.why)}${i.q.whyImg ? ' Deskripsi gambar pembahasan: ' + esc(i.q.whyAlt) : ''}</div></div>`; }).join('')}`;
  $('#print').innerHTML = printHtml();
  const open = k => { $('#flt').value = ''; filt(); const d = $('#it' + k); d.open = true; d.scrollIntoView({ block: 'center' }); $('summary', d).focus(); };
  const filt = () => $$('#list details').forEach(d => { d.hidden = !!$('#flt').value && !d.dataset.f.includes($('#flt').value); });
  $('#flt').onchange = filt; $$('[data-go]').forEach(r => r.onclick = () => open(+r.dataset.go));
  $$('[data-cause]').forEach(c => c.onchange = () => { s.items[+c.dataset.cause].cause = c.value; save(); $('#print').innerHTML = printHtml(); toast('Penyebab disimpan'); });
  $('#pdf').onclick = () => window.print(); $('#again').onclick = () => repeat(s, s.items); if ($('#wrong')) $('#wrong').onclick = () => repeat(s, s.items.filter(i => i.score < 5));
  $('#json').onclick = () => download('laporan-cpns.json', JSON.stringify({ judul: sessTitle(s), mulai: new Date(s.start).toISOString(), nilai: x.score, maksimal: x.max, pemahaman: x.pct, detik: x.sec, subMateri: ts.map(r => ({ nama: r.t.name, tes: r.t.subject, ...r.s })), soal: s.items.map((i, k) => ({ nomor: k + 1, subMateri: topicOf(i.q.topic).name, soal: i.q.text, deskripsiGambar: i.q.alt, pilihan: i.q.options.map((o, n) => ({ label: L[n], isi: optionText(o), skor: o.score })), jawaban: i.a === null ? null : L[i.a], skor: i.score, detik: i.sec, ragu: i.flag, penyebab: i.cause || null, pembahasan: i.q.why })) }, null, 2), 'application/json');
  if (printNext) { printNext = false; setTimeout(() => window.print(), 300); }
};
