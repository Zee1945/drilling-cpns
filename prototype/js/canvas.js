/* Kertas coret-coret: satu kertas per soal. */
'use strict';
class Scratchpad {
  constructor(host, key) {
    this.host = host; this.key = key;
    this.color = '#1e293b'; this.width = 3; this.tool = 'pen';
    this.v = { x: 0, y: 0, s: 1 }; this.ops = []; this.redoOps = [];
    this.ptr = new Map(); this.cur = null; this.mode = null; this.lastTap = null; this.pending = null;
    this.c = document.createElement('canvas');
    this.c.setAttribute('aria-label', 'Kertas coret-coret'); this.c.tabIndex = 0;
    host.append(this.c); this.g = this.c.getContext('2d');
    try { this.ops = JSON.parse(localStorage.getItem(key)) || []; } catch { this.ops = []; }
    const c = this.c;
    c.addEventListener('pointerdown', e => this.down(e));
    c.addEventListener('pointermove', e => this.move(e));
    ['pointerup', 'pointercancel'].forEach(n => c.addEventListener(n, e => this.up(e)));
    c.addEventListener('wheel', e => {
      e.preventDefault();
      if (e.ctrlKey) this.zoom(e.deltaY < 0 ? 1.1 : 1 / 1.1, this.at(e)); else this.pan(-e.deltaX, -e.deltaY);
    }, { passive: false });
    this.ro = new ResizeObserver(() => this.resize()); this.ro.observe(host); this.resize();
  }
  save() { try { localStorage.setItem(this.key, JSON.stringify(this.ops)); } catch { /* penyimpanan penuh: coretan tetap ada di layar */ } }
  destroy() { this.flush(); this.ro.disconnect(); this.host.replaceChildren(); }
  resize() {
    const d = devicePixelRatio || 1;
    this.c.width = this.host.clientWidth * d; this.c.height = this.host.clientHeight * d; this.draw();
  }
  at(e) { const r = this.c.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
  world(p) { return [(p.x - this.v.x) / this.v.s, (p.y - this.v.y) / this.v.s]; }
  commit(op) { this.ops.push(op); this.redoOps = []; this.save(); this.draw(); }
  flush() { if (this.pending) { clearTimeout(this.pending.t); const o = this.pending.op; this.pending = null; this.commit(o); } }
  span() { const [a, b] = [...this.ptr.values()]; return { d: Math.hypot(a.x - b.x, a.y - b.y) || 1, x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 }; }
  down(e) {
    e.preventDefault(); this.c.focus({ preventScroll: true });
    try { this.c.setPointerCapture(e.pointerId); } catch { /* pointer sudah lepas */ }
    const p = this.at(e); this.ptr.set(e.pointerId, p);
    if (this.ptr.size === 2) { this.cur = null; this.mode = 'pinch'; this.pinch = this.span(); this.draw(); return; }
    if (this.ptr.size > 2) return;
    const l = this.lastTap;
    if (l && performance.now() - l.t < 250 && Math.hypot(p.x - l.x, p.y - l.y) < 24) {
      if (this.pending) { clearTimeout(this.pending.t); this.pending = null; }
      this.lastTap = null; this.mode = 'pan'; this.c.classList.add('panning'); return;
    }
    this.flush(); this.moved = 0; this.start = p;
    if (this.tool === 'hand' || e.button === 1) { this.mode = 'pan'; this.c.classList.add('panning'); return; }
    this.mode = 'draw';
    const er = this.tool === 'erase';
    this.cur = { c: this.color, w: this.width * (er ? 6 : 1), e: er ? 1 : 0, p: [this.world(p)] };
  }
  move(e) {
    if (!this.ptr.has(e.pointerId)) return;
    const o = this.ptr.get(e.pointerId), p = this.at(e); this.ptr.set(e.pointerId, p);
    if (this.mode === 'pinch' && this.ptr.size >= 2) {
      const n = this.span(); this.pan(n.x - this.pinch.x, n.y - this.pinch.y); this.zoom(n.d / this.pinch.d, n); this.pinch = n;
    } else if (this.mode === 'pan') this.pan(p.x - o.x, p.y - o.y);
    else if (this.mode === 'draw' && this.cur) {
      this.moved = Math.max(this.moved, Math.hypot(p.x - this.start.x, p.y - this.start.y));
      this.cur.p.push(this.world(p)); this.draw();
    }
  }
  up(e) {
    if (!this.ptr.delete(e.pointerId)) return;
    if (this.mode === 'draw' && this.cur) {
      const op = this.cur; this.cur = null;
      if (this.moved < 4) { // titik ditunda 250 ms agar klik dua kali tidak meninggalkan coretan
        this.lastTap = { t: performance.now(), x: this.start.x, y: this.start.y };
        op.p = [op.p[0]]; this.pending = { op, t: setTimeout(() => this.flush(), 250) };
      } else { this.lastTap = null; this.commit(op); }
    }
    if (!this.ptr.size) { this.mode = null; this.c.classList.remove('panning'); }
    else if (this.mode === 'pinch') this.mode = 'wait';
    this.draw();
  }
  pan(x, y) { this.v.x += x; this.v.y += y; this.draw(); }
  zoom(f, p) {
    p = p || { x: this.host.clientWidth / 2, y: this.host.clientHeight / 2 };
    const s = Math.min(4, Math.max(.3, this.v.s * f)), k = s / this.v.s;
    this.v.x = p.x - (p.x - this.v.x) * k; this.v.y = p.y - (p.y - this.v.y) * k; this.v.s = s; this.draw();
  }
  center() { this.v = { x: 0, y: 0, s: 1 }; this.draw(); }
  undo() { this.flush(); if (this.ops.length) { this.redoOps.push(this.ops.pop()); this.save(); this.draw(); } }
  redo() { if (this.redoOps.length) { this.ops.push(this.redoOps.pop()); this.save(); this.draw(); } }
  clear() { this.flush(); if (this.ops.length) this.commit({ clear: 1 }); }
  draw() {
    const g = this.g, d = devicePixelRatio || 1, { x, y, s } = this.v;
    g.setTransform(1, 0, 0, 1, 0, 0); g.clearRect(0, 0, this.c.width, this.c.height);
    g.setTransform(d * s, 0, 0, d * s, d * x, d * y); g.lineCap = g.lineJoin = 'round';
    const last = this.ops.map(o => !!o.clear).lastIndexOf(true);
    for (const o of [...this.ops.slice(last + 1), ...(this.cur ? [this.cur] : [])]) {
      g.globalCompositeOperation = o.e ? 'destination-out' : 'source-over';
      g.strokeStyle = g.fillStyle = o.c; g.lineWidth = o.w; g.beginPath();
      if (o.p.length === 1) { g.arc(o.p[0][0], o.p[0][1], o.w / 2, 0, 7); g.fill(); }
      else { o.p.forEach((q, i) => i ? g.lineTo(q[0], q[1]) : g.moveTo(q[0], q[1])); g.stroke(); }
    }
    this.host.style.backgroundPosition = x + 'px ' + y + 'px';
    this.host.style.backgroundSize = 24 * s + 'px ' + 24 * s + 'px';
  }
}
