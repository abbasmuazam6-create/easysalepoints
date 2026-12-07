<template>
  <div :style="{ position: 'relative', height: height + 'px' }"><canvas ref="canvas"></canvas></div>
</template>

<script setup lang="ts">
/**
 * Small chart (Chart.js is registered in main.ts).
 * - bar / line with one series: labels + values (+ color)
 * - several series: labels + series [{ label, values, color }] (legend shown)
 * - doughnut: labels + values + colors
 * - horizontal: bars from the left, good for long names (menu items, cashiers)
 */
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { Chart } from 'chart.js';
import { CHART_COLORS } from '@/utils/reportInsights';

const props = withDefaults(defineProps<{
  labels: string[];
  values?: number[];
  series?: { label: string; values: number[]; color?: string }[];
  type?: 'bar' | 'line' | 'doughnut';
  horizontal?: boolean;
  height?: number;
  color?: string;
  colors?: string[];
  format?: (v: number) => string;
}>(), { values: () => [], series: undefined, type: 'bar', horizontal: false, height: 180, color: '#059669', colors: () => CHART_COLORS });

const canvas = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;
const fmt = (v: number) => (props.format ? props.format(v) : String(v));

function datasets() {
  if (props.type === 'doughnut') {
    return [{ data: props.values, backgroundColor: props.labels.map((_, i) => props.colors[i % props.colors.length]), borderColor: '#fff', borderWidth: 2 }];
  }
  const list = props.series?.length ? props.series : [{ label: '', values: props.values, color: props.color }];
  return list.map((s, i) => {
    const c = s.color || props.colors[i % props.colors.length];
    return {
      label: s.label,
      data: s.values,
      backgroundColor: props.type === 'bar' ? c + 'cc' : c + '22',
      borderColor: c,
      borderWidth: props.type === 'line' ? 2 : 0,
      borderRadius: 4,
      fill: props.type === 'line' && list.length === 1,
      tension: 0.3,
      pointRadius: 3,
      maxBarThickness: 34,
    };
  });
}

function draw() {
  if (!canvas.value) return;
  chart?.destroy();
  const doughnut = props.type === 'doughnut';
  const multi = !!props.series && props.series.length > 1;
  const valueAxis = props.horizontal ? 'x' : 'y';
  chart = new Chart(canvas.value, {
    type: props.type,
    data: { labels: props.labels, datasets: datasets() as any },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 300 },
      indexAxis: props.horizontal ? 'y' : 'x',
      cutout: doughnut ? '62%' : undefined,
      plugins: {
        legend: doughnut ? { display: false } : { display: multi, position: 'top', align: 'end', labels: { boxWidth: 10, font: { size: 11 } } },
        datalabels: { display: false },
        tooltip: {
          callbacks: {
            label: (c: any) => {
              const v = doughnut ? c.parsed : props.horizontal ? c.parsed.x : c.parsed.y;
              return `${c.dataset.label ? c.dataset.label + ': ' : doughnut ? c.label + ': ' : ''}${fmt(v)}`;
            },
          },
        },
      } as any,
      scales: doughnut ? {} : {
        [props.horizontal ? 'y' : 'x']: { grid: { display: false }, ticks: { font: { size: 10 }, autoSkip: !props.horizontal } },
        [valueAxis]: { beginAtZero: true, ticks: { font: { size: 10 }, callback: (v: any) => shortNum(Number(v)) }, grid: { color: '#f3f4f6' } },
      },
    } as any,
  });
}

// 12500 -> 12.5k, 1500000 -> 1.5M (axis labels only; tooltips show full amounts)
function shortNum(v: number) {
  const a = Math.abs(v);
  if (a >= 1e6) return (v / 1e6).toFixed(a >= 1e7 ? 0 : 1) + 'M';
  if (a >= 1e3) return (v / 1e3).toFixed(a >= 1e4 ? 0 : 1) + 'k';
  return String(v);
}

onMounted(draw);
watch(() => [props.labels, props.values, props.series, props.type], draw, { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>
