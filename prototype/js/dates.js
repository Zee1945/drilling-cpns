/* Tanggal soal: soal mana yang dipakai untuk latihan baru, diatur per TWK, TIU, dan TKP. */
'use strict';
ICON.cal = 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4';
const today = () => dayKey(Date.now());
const dayText = d => new Date(d + 'T00:00:00Z').toLocaleDateString('id-ID', { timeZone: 'UTC', day: 'numeric', month: 'short', year: 'numeric' });
function monthsAgo(n) { // tanggal akhir bulan disesuaikan, misalnya 31 Agustus mundur 6 bulan menjadi 28 Februari
  const [y, m, d] = today().split('-').map(Number), last = new Date(Date.UTC(y, m - n, 0)).getUTCDate();
  return new Date(Date.UTC(y, m - 1 - n, Math.min(d, last))).toISOString().slice(0, 10);
}
const NO_RULE = { mode: 'semua', from: '', to: '', months: 6 };
function prepareDates() { // melengkapi data lama di browser
  db.dateRules ??= Object.fromEntries(Object.keys(SUBJECTS).map(s => [s, { ...NO_RULE }]));
  const ago = [5, 45, 120, 260];
  db.questions.forEach((q, i) => { q.date ??= dayKey(Date.now() - ago[i % ago.length] * 864e5); });
  save();
}
function ruleRange(r) {
  if (r.mode === 'bulan') return { from: monthsAgo(+r.months), to: '' };
  if (r.mode === 'sejak') return { from: r.from, to: '' };
  if (r.mode === 'rentang') return { from: r.from, to: r.to };
  return { from: '', to: '' };
}
const inRange = (date, r) => (!r.from || date >= r.from) && (!r.to || date <= r.to);
const inUse = q => inRange(q.date, ruleRange(db.dateRules[subjOf(q.topic)]));
function ruleText(r) {
  const { from, to } = ruleRange(r);
  return r.mode === 'semua' ? 'Semua tanggal' : r.mode === 'rentang' ? `${dayText(from)} – ${dayText(to)}` : `Sejak ${dayText(from)}`;
}
function ruleError(r) {
  if (r.mode === 'sejak' && !r.from) return 'Isi tanggal mulai.';
  if (r.mode === 'rentang' && (!r.from || !r.to)) return 'Isi kedua tanggal.';
  if (r.mode === 'rentang' && r.from > r.to) return 'Tanggal akhir harus setelah tanggal mulai.';
  return '';
}

P['admin-tanggal'] = () => {
  const draft = structuredClone(db.dateRules), codes = Object.keys(SUBJECTS);
  const MODES = [['semua', 'Semua tanggal', 'Tidak dibatasi'], ['bulan', 'Beberapa bulan terakhir', 'Batasnya maju sendiri setiap hari'], ['sejak', 'Sejak tanggal', 'Soal baru otomatis ikut'], ['rentang', 'Dari tanggal sampai tanggal', 'Hanya soal di antara dua tanggal']];
  shell(head('Tanggal soal', 'Pilih soal yang dipakai untuk latihan dan simulasi baru') +
    `<div class="note">Soal di luar tanggal tidak dihapus. Riwayat, latihan yang sedang berjalan, soal salah, soal ditandai, dan contoh di materi tidak berubah.</div>
    <div class="grid g3 dates">${codes.map(s => `<section class="card" style="border-top:4px solid ${colorOf(s)}"><h2>${s}</h2><p class="help">${SUBJECTS[s].name}. Berlaku untuk semua sub-materi.</p>
      <div role="radiogroup" aria-label="Tanggal soal ${s}">${MODES.map(m => `<label class="choice"><input type="radio" name="m${s}" data-mode="${s}" value="${m[0]}" ${draft[s].mode === m[0] ? 'checked' : ''}><span>${m[1]}<small>${m[2]}</small></span></label>`).join('')}</div>
      <div id="in${s}" style="margin-top:12px"></div><div id="out${s}" role="status"></div></section>`).join('')}</div>
    <div class="card row"><span id="state" class="help" style="flex:1;min-width:200px"></span><button id="undo">Batalkan perubahan</button><button class="pri" id="sv">Simpan</button></div>`, 'admin-tanggal');

  const drawInputs = s => {
    const r = draft[s], date = (k, label) => `<label class="f"><span>${label}</span><input type="date" data-k="${k}" value="${r[k]}"></label>`;
    $('#in' + s).innerHTML = r.mode === 'bulan' ? `<label class="f"><span>Lama</span><select data-k="months">${[1, 3, 6, 12].map(n => `<option value="${n}" ${+r.months === n ? 'selected' : ''}>${n} bulan terakhir</option>`).join('')}</select></label>` : r.mode === 'sejak' ? date('from', 'Mulai tanggal') : r.mode === 'rentang' ? date('from', 'Dari tanggal') + date('to', 'Sampai tanggal') : '';
    $$('[data-k]', $('#in' + s)).forEach(x => x.oninput = () => { r[x.dataset.k] = x.value; drawResult(s); });
  };
  const result = s => {
    const all = db.questions.filter(q => subjOf(q.topic) === s), range = ruleRange(draft[s]), used = ruleError(draft[s]) ? [] : all.filter(q => inRange(q.date, range));
    return { all, used, empty: TOPICS.filter(t => t.subject === s && !used.some(q => q.topic === t.id)) };
  };
  const drawResult = s => {
    const er = ruleError(draft[s]), { all, used, empty } = result(s), need = SUBJECTS[s].n;
    $('#out' + s).innerHTML = er ? `<div class="err">${er}</div>` : `<p style="margin-bottom:4px"><b style="font-size:1.6rem">${used.length}</b> dari ${all.length} soal dipakai</p><p class="help">${ruleText(draft[s])}</p>
      ${used.length < need ? `<div class="note">Simulasi butuh ${need} soal. Kurang ${need - used.length}.</div>` : ''}
      ${empty.length ? `<div class="err">${empty.length} sub-materi tanpa soal: ${empty.map(t => esc(t.name)).join(', ')}.</div>` : ''}
      <details><summary>Jumlah per sub-materi</summary><div>${TOPICS.filter(t => t.subject === s).map(t => `<div class="row" style="justify-content:space-between;padding:4px 0"><span>${esc(t.name)}</span><b>${used.filter(q => q.topic === t.id).length} dari ${all.filter(q => q.topic === t.id).length}</b></div>`).join('')}</div></details>`;
    const changed = JSON.stringify(draft) !== JSON.stringify(db.dateRules), bad = codes.some(c => ruleError(draft[c]));
    $('#state').textContent = bad ? 'Lengkapi tanggal sebelum menyimpan.' : changed ? 'Ada perubahan yang belum disimpan.' : 'Semua perubahan sudah disimpan.';
    $('#sv').disabled = bad || !changed; $('#undo').disabled = !changed;
  };
  codes.forEach(s => { drawInputs(s); drawResult(s); });
  $$('[data-mode]').forEach(x => x.onchange = () => { draft[x.dataset.mode].mode = x.value; drawInputs(x.dataset.mode); drawResult(x.dataset.mode); });
  $('#undo').onclick = () => P['admin-tanggal']();
  $('#sv').onclick = () => {
    const store = () => { db.dateRules = draft; save(); toast('Tanggal soal disimpan'); P['admin-tanggal'](); };
    const none = codes.filter(s => !result(s).used.length);
    none.length ? confirmBox('Tidak ada soal yang cocok', `${none.join(' dan ')} tidak punya soal untuk latihan dan simulasi baru. Soal lama tidak akan dipakai sebagai pengganti.`, 'Tetap simpan', store) : store();
  };
};

/* Daftar soal di Bank soal, dengan filter dan ubah tanggal sekaligus. */
let dateF = { from: '', to: '', use: '' };
function bankList() {
  const list = db.questions.filter(q => (!bankF || q.topic === bankF) && inRange(q.date, dateF) && (!dateF.use || inUse(q) === (dateF.use === 'ya')));
  $('#tab').innerHTML = `<div class="card"><div class="row filters"><label>Sub-materi<select id="bf"><option value="">Semua sub-materi</option>${TOPICS.map(t => `<option value="${t.id}" ${bankF === t.id ? 'selected' : ''}>${t.subject} · ${t.name}</option>`).join('')}</select></label>
    <label>Dari tanggal<input type="date" id="df" value="${dateF.from}"></label><label>Sampai tanggal<input type="date" id="dt" value="${dateF.to}"></label>
    <label>Status<select id="du">${[['', 'Semua'], ['ya', 'Dipakai'], ['tidak', 'Di luar tanggal']].map(o => `<option value="${o[0]}" ${dateF.use === o[0] ? 'selected' : ''}>${o[1]}</option>`).join('')}</select></label><button id="dr">Hapus filter</button></div>
    <p class="help" style="margin-top:12px" role="status">${list.length} soal ditampilkan. Pilih soal untuk mengubah tanggalnya.</p>
    <div class="okbox row" id="bulk" hidden><b id="bn" style="flex:1"></b><label class="row">Tanggal baru <input type="date" id="bd" value="${today()}"></label><button class="pri" id="bs">Ubah tanggal</button></div>
    ${list.length ? `<div class="tw"><table><tr><th><input type="checkbox" id="ca" aria-label="Pilih semua soal yang tampil"></th><th>Kode</th><th>Sub-materi</th><th>Soal</th><th>Kesulitan</th><th>Tanggal soal</th><th>Status</th><th></th></tr>${list.map(q => `<tr><td><input type="checkbox" data-c="${esc(q.id)}" aria-label="Pilih ${esc(q.code)}"></td><td>${esc(q.code)}</td><td>${topicOf(q.topic).name}</td><td>${esc(q.text)}</td><td>${q.level}</td><td style="white-space:nowrap">${dayText(q.date)}</td><td>${inUse(q) ? tag('Dipakai', 'ok') : tag('Di luar tanggal', 'warn')}</td><td><button data-v="${esc(q.id)}">Lihat</button></td></tr>`).join('')}</table></div>` : '<p>Tidak ada soal yang cocok dengan filter.</p>'}</div>`;
  $('#bf').onchange = e => { bankF = e.target.value; bankList(); };
  [['df', 'from'], ['dt', 'to'], ['du', 'use']].forEach(([id, k]) => $('#' + id).onchange = e => { dateF[k] = e.target.value; bankList(); });
  $('#dr').onclick = () => { bankF = ''; dateF = { from: '', to: '', use: '' }; bankList(); };
  $$('[data-v]').forEach(b => b.onclick = () => { const q = db.questions.find(x => x.id === b.dataset.v); dialog(q.code, `<p>${esc(q.text)}</p><p class="help">Tanggal soal: ${dayText(q.date)}</p>${review({ q, a: null, score: 0 })}`); });
  const picked = () => $$('[data-c]:checked').map(c => c.dataset.c);
  const count = () => { const n = picked().length; $('#bulk').hidden = !n; $('#bn').textContent = `${n} soal dipilih`; if ($('#ca')) $('#ca').checked = n > 0 && n === list.length; };
  $$('[data-c]').forEach(c => c.onchange = count);
  if ($('#ca')) $('#ca').onchange = e => { $$('[data-c]').forEach(c => { c.checked = e.target.checked; }); count(); };
  $('#bs').onclick = () => {
    const ids = new Set(picked()), d = $('#bd').value; if (!d) return toast('Isi tanggal baru dulu');
    confirmBox('Ubah tanggal soal?', `${ids.size} soal akan memakai tanggal ${dayText(d)}.`, 'Ubah tanggal', () => { db.questions.forEach(q => { if (ids.has(q.id)) q.date = d; }); save(); toast(`Tanggal ${ids.size} soal diubah`); bankList(); });
  };
}
