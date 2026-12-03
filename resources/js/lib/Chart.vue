<script setup lang="ts">
import { BarChart, LineChart } from 'echarts/charts';
import { GridComponent, LegendComponent, MarkLineComponent, TooltipComponent } from 'echarts/components';
import { init, use, type EChartsType } from 'echarts/core';
import { SVGRenderer } from 'echarts/renderers';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { chartColors, type ChartColors } from '@/lib/chart';

use([BarChart, LineChart, GridComponent, LegendComponent, MarkLineComponent, TooltipComponent, SVGRenderer]);

const props = defineProps<{ label: string; height: number; option: (c: ChartColors) => Record<string, any> }>();
const emit = defineEmits<{ pick: [index: number] }>();

const el = ref<HTMLElement>();
let chart: EChartsType | undefined;
let size: ResizeObserver | undefined;
let theme: MutationObserver | undefined;

function draw() {
    const c = chartColors();
    chart?.setOption({
        animationDuration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 350,
        textStyle: { fontFamily: getComputedStyle(document.body).fontFamily, color: c.muted },
        ...props.option(c),
    }, true);
}

onMounted(() => {
    chart = init(el.value!, undefined, { renderer: 'svg' });
    chart.on('click', (e) => emit('pick', e.dataIndex));
    draw();
    size = new ResizeObserver(() => chart?.resize());
    size.observe(el.value!);
    // Warna ikut berubah saat mode gelap diganti.
    theme = new MutationObserver(draw);
    theme.observe(document.documentElement, { attributeFilter: ['class'] });
});
watch(() => props.option, draw);
onBeforeUnmount(() => { size?.disconnect(); theme?.disconnect(); chart?.dispose(); });
</script>

<template><div ref="el" role="img" :aria-label="label" :style="{ height: `${height}px` }" class="w-full" /></template>
