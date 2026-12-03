/* Halaman admin. */
'use strict';
/* Satu pemeriksaan untuk form, Excel, dan seeder. */
function validateQuestion(q, codes = new Set(db.questions.map(x => x.code))) {
  const e = [];
  if (!q.code) e.push('Kode wajib diisi.'); else if (codes.has(q.code)) e.push(`Kode ${q.code} sudah ada.`);
  if (!topicOf(q.topic)) { e.push('Sub-materi tidak dikenal.'); return e; }
  if (!q.text) e.push('Soal wajib diisi.');
  if (q.options.length !== 5 || q.options.some(o => !o.text && !o.img && !o.fig)) e.push('Lima pilihan harus terisi teks atau gambar.');
  const sc = q.options.map(o => o.score);
  if (subjOf(q.topic) === 'TKP') { if ([...sc].sort().join() !== '1,2,3,4,5') e.push('Skor TKP harus 1 sampai 5 dan tidak boleh kembar.'); }
  else if (sc.filter(v => v === 5).length !== 1 || sc.some(v => v !== 5 && v !== 0)) e.push('Pilih tepat satu kunci jawaban.');
  if (!q.why) e.push('Pembahasan wajib diisi.');
  if ((q.img || q.fig) && !q.alt) e.push('Gambar soal wajib punya deskripsi.');
  q.options.forEach((o, i) => { if ((o.img || o.fig) && !o.alt) e.push(`Gambar pilihan ${L[i]} wajib punya deskripsi.`); });
  if (q.whyImg && !q.whyAlt) e.push('Gambar pembahasan wajib punya deskripsi.');
  return e;
}
let bankTab = 'daftar', bankF = '';
P['admin-soal'] = () => {
  const tabs = [['daftar', 'Daftar soal'], ['form', 'Form manual'], ['excel', 'Excel'], ['seeder', 'Seeder']];
  shell(head('Bank soal', `${db.questions.length} soal`) + `<div class="row" style="margin-bottom:16px">${tabs.map(t => `<button data-tab="${t[0]}" aria-pressed="${bankTab === t[0]}" class="${bankTab === t[0] ? 'pri' : ''}">${t[1]}</button>`).join('')}</div><div id="tab"></div>`, 'admin-soal');
  $$('[data-tab]').forEach(b => b.onclick = () => { bankTab = b.dataset.tab; P['admin-soal'](); });
  ({ daftar: bankList, form: bankForm, excel: bankExcel, seeder: bankSeeder })[bankTab]();
};
function bankList() {
  const list = db.questions.filter(q => !bankF || q.topic === bankF);
  $('#tab').innerHTML = `<div class="card"><div class="row"><select id="bf" aria-label="Sub-materi"><option value="">Semua sub-materi</option>${TOPICS.map(t => `<option value="${t.id}" ${bankF === t.id ? 'selected' : ''}>${t.subject} · ${t.name}</option>`).join('')}</select></div><div class="tw"><table><tr><th>Kode</th><th>Sub-materi</th><th>Soal</th><th>Kesulitan</th><th></th></tr>${list.map(q => `<tr><td>${esc(q.code)}</td><td>${topicOf(q.topic).name}</td><td>${esc(q.text)}</td><td>${q.level}</td><td><button data-v="${esc(q.id)}">Lihat</button></td></tr>`).join('')}</table></div></div>`;
  $('#bf').onchange = e => { bankF = e.target.value; bankList(); };
  $$('[data-v]').forEach(b => b.onclick = () => { const q = db.questions.find(x => x.id === b.dataset.v); dialog(q.code, `<p>${esc(q.text)}</p>${review({ q, a: null, score: 0 })}`); });
}
/* Kolom gambar: pilih file, seret, atau tempel (Ctrl+V). */
function imgField(key, label) { return `<div class="drop" data-img="${key}" tabindex="0" aria-label="${label}. Tempel gambar di sini dengan Ctrl+V"><b>${label}</b> <span class="help">pilih, seret, atau klik di sini lalu Ctrl+V</span><input type="file" accept="image/png,image/jpeg,image/webp" aria-label="${label}"><div class="pv"></div><label class="f" style="margin:8px 0 0"><span>Deskripsi gambar</span><input data-alt="${key}"></label></div>`; }
function bindImages(store, changed) {
  $$('[data-img]').forEach(d => {
    const set = f => {
      if (!f) return; const pv = $('.pv', d), fail = m => { pv.innerHTML = `<div class="err">${m}</div>`; };
      if (!['image/png', 'image/jpeg', 'image/webp'].includes(f.type)) return fail('Pakai PNG, JPG, atau WebP.');
      if (f.size > 2 * 1024 * 1024) return fail('Ukuran gambar maksimal 2 MB.');
      const r = new FileReader(); r.onload = () => { store[d.dataset.img] = r.result; pv.innerHTML = `<img src="${r.result}" alt="Pratinjau"><button type="button" class="danger">Hapus gambar</button>`; $('button', pv).onclick = () => { delete store[d.dataset.img]; pv.innerHTML = ''; changed(); }; changed(); }; r.readAsDataURL(f);
    };
    $('input[type=file]', d).onchange = e => { set(e.target.files[0]); e.target.value = ''; };
    d.ondragover = e => { e.preventDefault(); d.classList.add('over'); }; d.ondragleave = () => d.classList.remove('over');
    d.ondrop = e => { e.preventDefault(); d.classList.remove('over'); set(e.dataTransfer.files[0]); };
    d.onpaste = e => { const f = [...e.clipboardData.files][0]; if (f) { e.preventDefault(); set(f); } };
  });
}
function bankForm() {
  const img = {};
  $('#tab').innerHTML = `<div class="grid g2"><form class="card" id="qf"><div id="er" role="alert"></div><label class="f"><span>Kode unik</span><input name="code"></label><label class="f"><span>Sub-materi</span><select name="topic">${TOPICS.map(t => `<option value="${t.id}">${t.subject} · ${t.name}</option>`).join('')}</select></label><label class="f"><span>Kesulitan</span><select name="level"><option>mudah</option><option selected>sedang</option><option>sulit</option></select></label><label class="f"><span>Soal</span><textarea name="text" rows="3"></textarea></label>${imgField('q', 'Gambar soal (boleh kosong)')}
  <h3 id="oh"></h3>${[...L].map((c, i) => `<div class="row" style="margin-bottom:8px"><b>${c}</b><input data-ot="${i}" aria-label="Pilihan ${c}" style="flex:1;min-width:120px;width:auto"><span class="sc${i}"></span></div><details><summary>Gambar pilihan ${c}</summary><div>${imgField('o' + i, 'Gambar pilihan ' + c)}</div></details>`).join('')}
  <label class="f" style="margin-top:14px"><span>Pembahasan</span><textarea name="why" rows="3"></textarea></label>${imgField('w', 'Gambar pembahasan (boleh kosong)')}<label class="f"><span>Sumber</span><input name="source"></label><button class="pri">Simpan soal</button></form><div class="card" style="align-self:start"><h2>Pratinjau</h2><div id="pv"></div></div></div>`;
  const f = $('#qf'), tkp = () => subjOf(f.topic.value) === 'TKP';
  const scores = () => { $('#oh').textContent = tkp() ? 'Pilihan dan skor (1–5, tidak boleh kembar)' : 'Pilihan (pilih satu kunci)'; [...L].forEach((c, i) => { $('.sc' + i).innerHTML = tkp() ? `<select data-s="${i}" aria-label="Skor ${c}">${[1, 2, 3, 4, 5].map(n => `<option ${n === 5 - i ? 'selected' : ''}>${n}</option>`).join('')}</select>` : `<label class="row"><input type="radio" name="key" value="${i}">Kunci</label>`; }); };
  const alt = k => $(`[data-alt="${k}"]`).value.trim();
  const read = () => ({ id: uid(), code: f.code.value.trim(), topic: f.topic.value, level: f.level.value, text: f.text.value.trim(), why: f.why.value.trim(), source: f.source.value.trim(), fig: '', img: img.q || '', alt: img.q ? alt('q') : '', whyImg: img.w || '', whyAlt: img.w ? alt('w') : '', options: [...L].map((c, i) => ({ text: $(`[data-ot="${i}"]`).value.trim(), fig: '', img: img['o' + i] || '', alt: img['o' + i] ? alt('o' + i) : '', score: tkp() ? +$(`[data-s="${i}"]`).value : $(`[name=key][value="${i}"]`).checked ? 5 : 0 })) });
  const pv = () => { const q = read(); $('#pv').innerHTML = q.text || q.img ? `<p class="qtext">${esc(q.text)}</p>${review({ q, a: null, score: 0 })}` : '<p class="help">Isi form untuk melihat soal.</p>'; };
  scores(); pv(); bindImages(img, pv); f.topic.addEventListener('change', scores); f.addEventListener('input', pv); f.addEventListener('change', pv);
  f.onsubmit = e => {
    e.preventDefault(); const q = read(), er = validateQuestion(q);
    if (er.length) { $('#er').innerHTML = `<div class="err"><ul>${er.map(x => `<li>${esc(x)}</li>`).join('')}</ul></div>`; $('#er').scrollIntoView({ block: 'center' }); return; }
    db.questions.push(q); if (!save()) { db.questions.pop(); $('#er').innerHTML = '<div class="err">Penyimpanan browser penuh. Pakai gambar yang lebih kecil.</div>'; return; }
    toast('Soal disimpan'); bankTab = 'daftar'; bankF = q.topic; P['admin-soal']();
  };
}
function bankExcel() {
  const cols = ['kode', 'sub_materi', 'kesulitan', 'soal', 'gambar_soal', 'deskripsi_soal', ...[...'abcde'].flatMap(c => ['opsi_' + c, 'gambar_' + c, 'deskripsi_' + c]), 'kunci', ...[...'abcde'].map(c => 'skor_' + c), 'pembahasan', 'gambar_pembahasan', 'deskripsi_pembahasan', 'sumber'];
  $('#tab').innerHTML = `<div class="note">Di prototipe, isi file belum dibaca. Tombol contoh menunjukkan cara kerja pratinjau dan pemeriksaan.</div><div class="card"><ol><li><button id="tpl">${icon('down')}Unduh template (CSV)</button></li><li style="margin:12px 0"><label>Pilih .xlsx, atau .zip jika ada gambar <input type="file" id="xf" accept=".xlsx,.zip"></label></li><li>Periksa pratinjau, lalu simpan.</li></ol><div class="row"><button data-x="ok">Contoh file benar</button><button data-x="bad">Contoh file salah</button></div><div id="xp" style="margin-top:16px" role="status"></div></div>`;
  $('#tpl').onclick = () => download('template-soal.csv', cols.join(',') + '\n', 'text/csv');
  $('#xf').onchange = e => { const x = e.target.files[0]; if (!x) return; const ok = /\.(xlsx|zip)$/i.test(x.name) && x.size <= 50 * 1024 * 1024; $('#xp').innerHTML = ok ? `<div class="note">File <b>${esc(x.name)}</b> dipilih, tetapi belum dibaca di prototipe.</div>` : '<div class="err">Pakai .xlsx atau .zip, maksimal 50 MB.</div>'; };
  $$('[data-x]').forEach(b => b.onclick = () => {
    const n = uid().slice(-5).toUpperCase(), rows = [['hit', '12,5% × 160 = …', ['20', '16', '18', '22', '24'], '1/8 × 160 = 20.', 'mudah'], ['der', '4, 9, 16, 25, …', ['36', '30', '34', '35', '49'], 'Bilangan kuadrat berurutan.', 'mudah']].map((r, i) => ({ ...buildQuestion(r, 900 + i), id: uid() + i, code: `XLS-${n}-${i + 1}`, source: 'Contoh Excel' }));
    if (b.dataset.x === 'bad') { rows[1].why = ''; rows[1].options.forEach(o => { o.score = 0; }); }
    const codes = new Set(db.questions.map(q => q.code)), res = rows.map(q => { const e = validateQuestion(q, codes); codes.add(q.code); return e; }), bad = res.some(e => e.length);
    $('#xp').innerHTML = `<div class="tw"><table><tr><th>Baris</th><th>Kode</th><th>Soal</th><th>Hasil</th></tr>${rows.map((q, i) => `<tr><td>${i + 2}</td><td>${q.code}</td><td>${esc(q.text)}</td><td>${res[i].length ? esc(res[i].join(' ')) : tag('Benar', 'ok')}</td></tr>`).join('')}</table></div>${bad ? '<div class="err" style="margin-top:12px">Ada baris yang salah. Tidak ada soal yang disimpan.</div>' : '<button class="pri" id="xs" style="margin-top:12px">Simpan 2 soal</button>'}`;
    if (!bad) $('#xs').onclick = () => { db.questions.push(...rows); save(); toast('2 soal disimpan'); bankTab = 'daftar'; bankF = ''; P['admin-soal'](); };
  });
}
function bankSeeder(msg = '') {
  $('#tab').innerHTML = `${msg}<div class="card"><h2>Paket soal</h2><p class="help">Paket yang sudah tercatat akan dilewati. Di aplikasi asli: <code>php artisan soal:seed</code></p><div class="tw"><table><tr><th>Paket</th><th>Isi</th><th>Status</th><th>Dijalankan</th></tr>${SEED_BATCHES.map(b => { const r = db.batches.find(x => x.name === b.name); return `<tr><td>${b.name}</td><td>${b.note}</td><td>${r.done ? tag('Tercatat', 'ok') : tag('Belum jalan', 'warn')} ${b.changed ? tag('Isi berubah', 'bad') : ''}</td><td>${r.at ? dateText(r.at) : '–'}</td></tr>`; }).join('')}</table></div><button class="pri" id="run" style="margin-top:12px">Jalankan seeder</button></div>`;
  $('#run').onclick = () => {
    const todo = SEED_BATCHES.filter(b => !db.batches.find(x => x.name === b.name).done); let n = 0, er = '';
    for (const b of todo) {
      const rows = b.rows.map((r, i) => ({ ...buildQuestion(r, 800 + i), id: b.name + i, code: `SEED-${b.name.slice(0, 14)}-${i + 1}` })), errs = rows.flatMap(q => validateQuestion(q));
      if (errs.length) { er = errs.join(' '); break; } // paket gagal: tidak ada soal dan tidak tercatat
      db.questions.push(...rows); Object.assign(db.batches.find(x => x.name === b.name), { done: true, at: Date.now() }); n += rows.length;
    }
    save(); bankSeeder((er ? `<div class="err">${esc(er)}</div>` : `<div class="okbox" role="status">${n ? `${n} soal baru ditambahkan.` : 'Tidak ada paket baru. Tidak ada soal yang ditambahkan.'}</div>`) + '<div class="note">Isi paket 2026_12_02_001_deret berubah setelah dijalankan. Buat paket baru untuk perubahan ini.</div>');
  };
}

let lessonT = 'nas';
P['admin-materi'] = () => {
  const t = topicOf(lessonT), l = lessonOf(t);
  shell(head('Kelola materi', 'Ubah isi materi setiap sub-materi') + `<form class="card" id="f"><label class="f"><span>Sub-materi</span><select name="t">${TOPICS.map(x => `<option value="${x.id}" ${x.id === lessonT ? 'selected' : ''}>${x.subject} · ${x.name}</option>`).join('')}</select></label>${[['penjelasan', 'Penjelasan'], ['inti', 'Poin inti (satu poin per baris)'], ['langkah', 'Cara menjawab (satu langkah per baris)'], ['kata', 'Kata kunci (pisahkan dengan koma)'], ['jebakan', 'Waspada jebakan (boleh kosong)'], ['trik', 'Trik cepat']].map(([k, n]) => `<label class="f"><span>${n}</span><textarea name="${k}" rows="3" ${k === 'jebakan' ? '' : 'required'}>${esc(Array.isArray(l[k]) ? l[k].join('\n') : l[k])}</textarea></label>`).join('')}<p class="help">Contoh soal diambil dari bank soal.</p><div class="row"><button class="pri">Simpan materi</button><a class="btn" href="#/materi/${t.id}">Lihat halaman</a></div></form>`, 'admin-materi');
  $('#f').t.onchange = e => { lessonT = e.target.value; P['admin-materi'](); };
  $('#f').onsubmit = e => { e.preventDefault(); const f = e.target; db.lessons[t.id] = { penjelasan: f.penjelasan.value.trim(), inti: f.inti.value.split('\n').map(x => x.trim()).filter(Boolean), langkah: f.langkah.value.split('\n').map(x => x.trim()).filter(Boolean), kata: f.kata.value, jebakan: f.jebakan.value.trim(), trik: f.trik.value.trim() }; save(); toast('Materi disimpan'); };
};

P['admin-pengguna'] = () => {
  shell(head('Pengguna', 'Akun hanya dibuat oleh admin') + `<div class="grid g2"><div class="card"><h2>Daftar akun</h2>${db.users.map(u => `<div style="padding:12px 0;border-bottom:1px solid var(--line)"><div class="row"><div style="flex:1"><b>${esc(u.name)}</b><div class="help">${esc(u.email)} · ${u.role}</div></div>${tag(u.active ? 'Aktif' : 'Nonaktif', u.active ? 'ok' : 'bad')}${u.must ? tag('Wajib ganti password', 'warn') : ''}</div>${u.id === db.me ? '' : `<div class="row" style="margin-top:8px"><button data-tg="${u.id}">${u.active ? 'Nonaktifkan' : 'Aktifkan'}</button><button data-rs="${u.id}">Reset password</button></div>`}</div>`).join('')}</div><form class="card" id="f" style="align-self:start"><h2>Buat akun</h2><div id="er" role="alert"></div><label class="f"><span>Nama</span><input name="name" required></label><label class="f"><span>Email</span><input name="email" type="email" required></label><label class="f"><span>Peran</span><select name="role"><option value="peserta">Peserta</option><option value="admin">Admin</option></select></label><label class="f"><span>Password awal (minimal 8)</span><input name="pass" required minlength="8"></label><button class="pri">Buat akun</button></form></div>`, 'admin-pengguna');
  $$('[data-tg]').forEach(b => b.onclick = () => { const u = db.users.find(x => x.id === b.dataset.tg); u.active = !u.active; save(); P['admin-pengguna'](); });
  $$('[data-rs]').forEach(b => b.onclick = () => { const u = db.users.find(x => x.id === b.dataset.rs); confirmBox('Reset password?', `Password ${u.name} menjadi demo1234 dan wajib diganti saat masuk.`, 'Reset', () => { u.pass = 'demo1234'; u.must = true; save(); P['admin-pengguna'](); }); });
  $('#f').onsubmit = e => { e.preventDefault(); const f = e.target, email = f.email.value.trim().toLowerCase(); if (db.users.some(u => u.email === email)) { $('#er').innerHTML = '<div class="err">Email sudah dipakai.</div>'; return; } db.users.push({ id: uid(), name: f.name.value.trim(), email, pass: f.pass.value, role: f.role.value, active: true, must: true }); save(); toast('Akun dibuat'); P['admin-pengguna'](); };
};
