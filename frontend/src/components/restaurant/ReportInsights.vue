<template>
  <div class="rp-section rp-insights">
    <div class="rp-h">
      <span class="rp-no"><i class="fa-solid fa-lightbulb"></i></span> What this means for your business
      <span v-if="prevLabel" class="rp-h-sub">compared with {{ prevLabel }}</span>
    </div>
    <div class="rp-ins-grid">
      <div v-for="(x, i) in shown" :key="i" class="rp-ins" :class="'rp-ins-' + x.tone">
        <i :class="x.icon" class="rp-ins-ic"></i>
        <div>
          <div class="rp-ins-t">{{ x.title }}</div>
          <div class="rp-ins-x">{{ x.text }}</div>
        </div>
      </div>
    </div>
    <button v-if="insights.length > limit" class="rp-more" @click="all = !all">
      {{ all ? 'Show fewer' : `Show all ${insights.length} findings` }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { buildInsights } from '@/utils/reportInsights';

const props = withDefaults(defineProps<{ summary: any; fmt: (v: any) => string; extra?: any; limit?: number }>(), { extra: null, limit: 6 });
const all = ref(false);

const insights = computed(() => buildInsights(props.summary, props.fmt, props.extra));
const shown = computed(() => (all.value ? insights.value : insights.value.slice(0, props.limit)));
const prevLabel = computed(() => {
  const p = props.summary?.previous;
  if (!p) return '';
  const d = (s: string) => new Date(s + 'T00:00:00').toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });
  return p.from === p.to ? d(p.from) : `${d(p.from)} – ${d(p.to)}`;
});
</script>
