<template>
  <div v-if="rows.length" class="rp-bd">
    <div class="rp-bd-chart">
      <SimpleChart type="doughnut" :labels="rows.map((r) => r.label)" :values="rows.map((r) => r.value)" :colors="colors" :format="fmt" :height="size" />
      <div class="rp-bd-center"><div class="rp-bd-total">{{ fmt(total) }}</div><div class="rp-bd-cap">{{ centerLabel }}</div></div>
    </div>
    <div class="rp-bd-list">
      <div v-for="(r, i) in rows" :key="r.label" class="rp-bd-row">
        <span class="rp-bd-dot" :style="{ background: colors[i % colors.length] }"></span>
        <span class="rp-bd-label">{{ r.label }}<span v-if="r.sub" class="rp-bd-sub"> · {{ r.sub }}</span></span>
        <span class="rp-bd-pct">{{ pct(r.value) }}</span>
        <b class="rp-bd-val">{{ fmt(r.value) }}</b>
      </div>
    </div>
  </div>
  <div v-else class="rp-bd-empty">{{ emptyText }}</div>
</template>

<script setup lang="ts">
/** Doughnut with a legend list (label, %, amount). Negative or zero values are left out. */
import { computed } from 'vue';
import SimpleChart from './SimpleChart.vue';
import { CHART_COLORS } from '@/utils/reportInsights';

const props = withDefaults(defineProps<{
  items: { label: string; value: number; sub?: string }[];
  fmt: (v: any) => string;
  centerLabel?: string;
  colors?: string[];
  size?: number;
  emptyText?: string;
}>(), { centerLabel: 'Total', colors: () => CHART_COLORS, size: 170, emptyText: 'Nothing in this period' });

const rows = computed(() => props.items.filter((i) => Number(i.value) > 0).map((i) => ({ ...i, value: Number(i.value) })));
const total = computed(() => rows.value.reduce((t, r) => t + r.value, 0));
const pct = (v: number) => (total.value > 0 ? Math.round((v / total.value) * 100) + '%' : '');
</script>
