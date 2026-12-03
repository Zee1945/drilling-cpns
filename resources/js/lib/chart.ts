/** Warna grafik. Pasangan main dan alert sudah dicek aman untuk buta warna, di mode terang dan gelap. */
export function chartColors() {
    const css = getComputedStyle(document.documentElement);
    const v = (name: string) => css.getPropertyValue(name).trim();
    const dark = document.documentElement.classList.contains('dark');
    return { ink: v('--ink'), muted: v('--muted'), line: v('--line'), card: v('--card'), main: dark ? '#14a596' : '#0d9488', alert: '#d97706' };
}
export type ChartColors = ReturnType<typeof chartColors>;

export const tooltip = (c: ChartColors) => ({ backgroundColor: c.card, borderColor: c.line, textStyle: { color: c.ink }, confine: true });

/** Persen dengan koma: 66.7 → "66,7%" */
export const percent = (n: number) => `${n.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`;
