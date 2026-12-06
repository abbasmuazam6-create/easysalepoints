<template>
  <div :style="{ position: 'relative', height: height + 'px' }"><canvas ref="canvas"></canvas></div>
</template>

<script setup lang="ts">
/** Small bar / line chart (Chart.js is already registered in main.ts). */
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { Chart } from 'chart.js';

const props = withDefaults(defineProps<{
  labels: string[];
  values: number[];
  type?: 'bar' | 'line';
  height?: number;
  color?: string;
  format?: (v: number) => string;
}>(), { type: 'bar', height: 180, color: '#059669' });

const canvas = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

function draw() {
  if (!canvas.value) return;
  chart?.destroy();
  chart = new Chart(canvas.value, {
    type: props.type,
    data: {
      labels: props.labels,
      datasets: [{
        data: props.values,
        backgroundColor: props.type === 'bar' ? props.color + 'cc' : props.color + '22',
        borderColor: props.color,
        borderWidth: props.type === 'line' ? 2 : 0,
        borderRadius: 4,
        fill: props.type === 'line',
        tension: 0.3,
        pointRadius: 3,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        datalabels: { display: false },
        tooltip: { callbacks: { label: (c: any) => (props.format ? props.format(c.parsed.y) : String(c.parsed.y)) } },
      } as any,
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
        y: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: '#f3f4f6' } },
      },
    },
  });
}

onMounted(draw);
watch(() => [props.labels, props.values], draw, { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>
