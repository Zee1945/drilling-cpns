export type Tool = 'pen' | 'erase' | 'hand';
export interface Pen { tool: Tool; color: string; width: number }
/** clear: semua coretan sebelumnya dihapus, tetapi masih bisa diurungkan. */
export interface Stroke { color: string; width: number; erase: boolean; points: [number, number][]; clear?: boolean }
interface Point { x: number; y: number }

const TAP_MS = 250;
const TAP_PX = 24;

/** Papan gambar untuk satu kertas. Tampilan dan alatnya ada di ScratchPad.vue. */
export class Scratchpad {
    private strokes: Stroke[] = [];
    private undone: Stroke[] = [];
    private view = { x: 0, y: 0, scale: 1 };
    private pointers = new Map<number, Point>();
    private mode: 'draw' | 'pan' | 'pinch' | 'wait' | null = null;
    private current: Stroke | null = null;
    private start: Point = { x: 0, y: 0 };
    private moved = 0;
    private pinch = { d: 1, x: 0, y: 0 };
    private lastTap: (Point & { t: number }) | null = null;
    private pending: { stroke: Stroke; timer: ReturnType<typeof setTimeout> } | null = null;
    private frame = 0;
    private observer: ResizeObserver;
    private g: CanvasRenderingContext2D;

    constructor(private canvas: HTMLCanvasElement, private host: HTMLElement, private pen: Pen, private onChange: (strokes: Stroke[]) => void, private onState: (canUndo: boolean, canRedo: boolean) => void) {
        this.g = canvas.getContext('2d')!;
        canvas.addEventListener('pointerdown', this.down);
        canvas.addEventListener('pointermove', this.move);
        canvas.addEventListener('pointerup', this.up);
        canvas.addEventListener('pointercancel', this.up);
        canvas.addEventListener('wheel', this.wheel, { passive: false });
        canvas.addEventListener('contextmenu', this.block);
        this.observer = new ResizeObserver(() => this.resize());
        this.observer.observe(host);
        this.resize();
    }

    /** Coretan lama. Yang sudah telanjur digambar sebelum selesai dimuat tetap ada. */
    load(strokes: Stroke[]) {
        const early = this.strokes.length > 0;
        this.strokes = [...strokes, ...this.strokes];
        if (early) this.changed();
        else { this.report(); this.draw(); }
    }

    destroy() {
        if (this.mode === 'draw' && this.current) { const s = this.current; this.current = null; this.commit(s); }
        this.flush();
        this.observer.disconnect();
        cancelAnimationFrame(this.frame);
        for (const [name, fn] of [['pointerdown', this.down], ['pointermove', this.move], ['pointerup', this.up], ['pointercancel', this.up], ['wheel', this.wheel], ['contextmenu', this.block]] as const) this.canvas.removeEventListener(name, fn as EventListener);
    }

    undo() { this.flush(); const s = this.strokes.pop(); if (s) { this.undone.push(s); this.changed(); } }
    redo() { this.flush(); const s = this.undone.pop(); if (s) { this.strokes.push(s); this.changed(); } }
    clear() { this.flush(); if (this.visible().length) this.commit({ color: '', width: 0, erase: false, points: [], clear: true }); }
    center() { this.view = { x: 0, y: 0, scale: 1 }; this.draw(); }
    pan(x: number, y: number) { this.view.x += x; this.view.y += y; this.draw(); }

    zoom(factor: number, at: Point = { x: this.host.clientWidth / 2, y: this.host.clientHeight / 2 }) {
        const scale = Math.min(4, Math.max(0.3, this.view.scale * factor));
        const k = scale / this.view.scale;
        this.view = { x: at.x - (at.x - this.view.x) * k, y: at.y - (at.y - this.view.y) * k, scale };
        this.draw();
    }

    private at(e: MouseEvent): Point { const r = this.canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }

    private onPaper(p: Point): [number, number] {
        const round = (n: number) => Math.round(n * 10) / 10;
        return [round((p.x - this.view.x) / this.view.scale), round((p.y - this.view.y) / this.view.scale)];
    }

    private span() {
        const [a, b] = [...this.pointers.values()];
        return { d: Math.hypot(a.x - b.x, a.y - b.y) || 1, x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
    }

    private block = (e: Event) => e.preventDefault();

    private down = (e: PointerEvent) => {
        if (e.pointerType === 'mouse' && e.button === 2) return;
        e.preventDefault();
        this.canvas.focus({ preventScroll: true });
        try { this.canvas.setPointerCapture(e.pointerId); } catch { /* pointer sudah lepas */ }
        const p = this.at(e);
        this.pointers.set(e.pointerId, p);

        if (this.pointers.size === 2) {
            // Garis yang sudah panjang disimpan; sentuhan awal dua jari dibuang.
            if (this.current && this.moved > 40) { const s = this.current; this.current = null; this.commit(s); }
            this.current = null;
            this.lastTap = null;
            this.mode = 'pinch';
            this.pinch = this.span();
            return this.draw();
        }
        if (this.pointers.size > 2) return;

        const tap = this.lastTap;
        this.lastTap = null;
        if (tap && performance.now() - tap.t < TAP_MS && Math.hypot(p.x - tap.x, p.y - tap.y) < TAP_PX) {
            // Klik kedua: geser kertas, dan titik dari klik pertama dibatalkan.
            if (this.pending) { clearTimeout(this.pending.timer); this.pending = null; }
            this.mode = 'pan';
            return this.cursor();
        }
        this.flush();
        this.moved = 0;
        this.start = p;
        this.mode = this.pen.tool === 'hand' || e.button === 1 ? 'pan' : 'draw';
        if (this.mode === 'draw') {
            const erase = this.pen.tool === 'erase' || e.button === 5; // 5 = ujung penghapus stylus
            this.current = { color: this.pen.color, width: this.pen.width * (erase ? 6 : 1), erase, points: [this.onPaper(p)] };
        }
        this.cursor();
    };

    private move = (e: PointerEvent) => {
        const before = this.pointers.get(e.pointerId);
        if (!before) return;
        const p = this.at(e);
        this.pointers.set(e.pointerId, p);
        if (this.mode === 'pinch' && this.pointers.size >= 2) {
            const now = this.span();
            this.pan(now.x - this.pinch.x, now.y - this.pinch.y);
            this.zoom(now.d / this.pinch.d, now);
            this.pinch = now;
        } else if (this.mode === 'pan') this.pan(p.x - before.x, p.y - before.y);
        else if (this.mode === 'draw' && this.current) {
            this.moved = Math.max(this.moved, Math.hypot(p.x - this.start.x, p.y - this.start.y));
            const steps = e.getCoalescedEvents?.() ?? [];
            for (const step of steps.length ? steps : [e]) this.current.points.push(this.onPaper(this.at(step)));
            this.draw();
        }
    };

    private up = (e: PointerEvent) => {
        if (!this.pointers.delete(e.pointerId)) return;
        if (this.mode === 'draw' && this.current) {
            const stroke = this.current;
            this.current = null;
            if (this.moved < 4) {
                // Titik ditunda supaya klik dua kali tidak meninggalkan coretan.
                stroke.points.length = 1;
                this.lastTap = { t: performance.now(), ...this.start };
                this.pending = { stroke, timer: setTimeout(() => this.flush(), TAP_MS) };
            } else this.commit(stroke);
        }
        if (!this.pointers.size) this.mode = null;
        else if (this.mode === 'pinch' && this.pointers.size === 1) this.mode = 'wait';
        else if (this.mode === 'pinch') this.pinch = this.span();
        this.cursor();
        this.draw();
    };

    private wheel = (e: WheelEvent) => {
        e.preventDefault();
        if (e.ctrlKey) this.zoom(e.deltaY < 0 ? 1.1 : 1 / 1.1, this.at(e));
        else this.pan(-e.deltaX, -e.deltaY);
    };

    private cursor() { this.canvas.style.cursor = this.mode === 'pan' ? 'grabbing' : ''; }

    private flush() {
        if (!this.pending) return;
        clearTimeout(this.pending.timer);
        const { stroke } = this.pending;
        this.pending = null;
        this.commit(stroke);
    }

    private commit(stroke: Stroke) { this.strokes.push(stroke); this.undone = []; this.changed(); }
    private changed() { this.report(); this.draw(); this.onChange(this.strokes); }
    private report() { this.onState(this.strokes.length > 0, this.undone.length > 0); }
    private visible() { return this.strokes.slice(this.strokes.findLastIndex((s) => s.clear) + 1); }

    private resize() {
        const ratio = devicePixelRatio || 1;
        this.canvas.width = this.host.clientWidth * ratio;
        this.canvas.height = this.host.clientHeight * ratio;
        this.paint();
    }

    private draw() { this.frame ||= requestAnimationFrame(() => this.paint()); }

    private paint() {
        cancelAnimationFrame(this.frame);
        this.frame = 0;
        const { g, canvas, view } = this;
        const ratio = devicePixelRatio || 1;
        g.setTransform(1, 0, 0, 1, 0, 0);
        g.clearRect(0, 0, canvas.width, canvas.height);
        g.setTransform(ratio * view.scale, 0, 0, ratio * view.scale, ratio * view.x, ratio * view.y);
        g.lineCap = g.lineJoin = 'round';
        for (const s of this.current ? [...this.visible(), this.current] : this.visible()) {
            g.globalCompositeOperation = s.erase ? 'destination-out' : 'source-over';
            g.strokeStyle = g.fillStyle = s.color;
            g.lineWidth = s.width;
            g.beginPath();
            if (s.points.length === 1) { g.arc(s.points[0][0], s.points[0][1], s.width / 2, 0, 7); g.fill(); }
            else { s.points.forEach(([x, y], i) => (i ? g.lineTo(x, y) : g.moveTo(x, y))); g.stroke(); }
        }
        g.globalCompositeOperation = 'source-over';
        this.host.style.backgroundPosition = `${view.x}px ${view.y}px`;
        this.host.style.backgroundSize = `${24 * view.scale}px ${24 * view.scale}px`;
    }
}
