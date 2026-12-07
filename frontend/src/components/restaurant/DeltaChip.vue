<template>
  <span v-if="pct !== null" class="rp-delta" :class="good ? 'rp-delta-up' : 'rp-delta-down'" :title="title">
    <i :class="pct >= 0 ? 'fa-solid fa-arrow-up' : 'fa-solid fa-arrow-down'"></i> {{ Math.abs(pct) }}%
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { change } from '@/utils/reportInsights';

// now/before: current and previous value. lowerIsBetter: for costs, a drop is good news.
const props = withDefaults(defineProps<{ now: any; before?: any; lowerIsBetter?: boolean; title?: string }>(), { before: null, lowerIsBetter: false, title: 'Compared with the previous period' });
const pct = computed(() => (props.before === null || props.before === undefined ? null : change(props.now, props.before)));
const good = computed(() => (pct.value ?? 0) === 0 || ((pct.value ?? 0) > 0) !== props.lowerIsBetter);
</script>
