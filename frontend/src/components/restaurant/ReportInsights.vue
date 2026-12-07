<template>
  <ReportSection
    title="What this means for your business"
    :subtitle="prevLabel ? `Worked out from the numbers in this report · compared with ${prevLabel}` : 'Worked out from the numbers in this report'"
    icon="fa-solid fa-lightbulb"
    color="slate"
  >
    <div class="fi-cols">
      <div>
        <div class="fi-col-h att"><i class="fa-solid fa-triangle-exclamation"></i> Needs your attention <span class="cnt">{{ attention.length }}</span></div>
        <div class="fi-list">
          <Finding v-for="(x, i) in cut(attention)" :key="'a' + i" :x="x" />
          <div v-if="!attention.length" class="fi-none"><i class="fa-solid fa-circle-check" style="color: #059669"></i> Nothing to worry about in this period.</div>
        </div>
      </div>
      <div>
        <div class="fi-col-h ok"><i class="fa-solid fa-star"></i> Good news &amp; highlights <span class="cnt">{{ highlights.length }}</span></div>
        <div class="fi-list">
          <Finding v-for="(x, i) in cut(highlights)" :key="'h' + i" :x="x" />
          <div v-if="!highlights.length" class="fi-none">No highlights for this period yet.</div>
        </div>
      </div>
    </div>
    <button v-if="hidden > 0 || all" class="rp-more" @click="all = !all">
      {{ all ? 'Show fewer' : `Show ${hidden} more finding(s)` }}
    </button>
  </ReportSection>
</template>

<script setup lang="ts">
import { ref, computed, h } from 'vue';
import ReportSection from './ReportSection.vue';
import { buildInsights, type Insight } from '@/utils/reportInsights';

const props = withDefaults(defineProps<{ summary: any; fmt: (v: any) => string; extra?: any; limit?: number }>(), { extra: null, limit: 4 });
const all = ref(false);

const insights = computed(() => buildInsights(props.summary, props.fmt, props.extra));
const attention = computed(() => insights.value.filter((x) => x.tone === 'bad' || x.tone === 'warn'));
const highlights = computed(() => insights.value.filter((x) => x.tone === 'good' || x.tone === 'info'));
const cut = (list: Insight[]) => (all.value ? list : list.slice(0, props.limit));
const hidden = computed(() => Math.max(0, attention.value.length - props.limit) + Math.max(0, highlights.value.length - props.limit));

const prevLabel = computed(() => {
  const p = props.summary?.previous;
  if (!p) return '';
  const d = (s: string) => new Date(s + 'T00:00:00').toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });
  return p.from === p.to ? d(p.from) : `${d(p.from)} – ${d(p.to)}`;
});

// One finding card (plain markup with global classes so it prints the same)
const Finding = (p: { x: Insight }) =>
  h('div', { class: ['rp-ins', 'rp-ins-' + p.x.tone] }, [
    h('i', { class: ['rp-ins-ic', p.x.icon] }),
    h('div', [h('div', { class: 'rp-ins-t' }, p.x.title), h('div', { class: 'rp-ins-x' }, p.x.text)]),
  ]);
Finding.props = ['x'];
</script>
