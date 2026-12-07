<template>
  <section :id="anchor" class="rs" :class="'rs-' + color">
    <header class="rs-head">
      <span class="rs-icon"><i :class="icon"></i></span>
      <div class="rs-titles">
        <h3 class="rs-title"><span v-if="number" class="rs-num">{{ number }}.</span> {{ title }}</h3>
        <p v-if="subtitle" class="rs-sub">{{ subtitle }}</p>
      </div>
      <div v-if="figure !== undefined && figure !== null && figure !== ''" class="rs-figure">
        <div class="rs-figure-v">{{ figure }}</div>
        <div v-if="figureLabel" class="rs-figure-l">{{ figureLabel }}</div>
      </div>
    </header>
    <div class="rs-body"><slot /></div>
  </section>
</template>

<script setup lang="ts">
/**
 * One report section: coloured icon, title, short explanation, key figure on the right.
 * Colours: green, blue, amber, indigo, rose, violet, orange, teal, slate.
 * Styles live in module-pages.css so they also apply when printing.
 */
withDefaults(defineProps<{
  title: string;
  subtitle?: string;
  icon: string;
  color?: string;
  number?: string | number;
  figure?: string | number | null;
  figureLabel?: string;
  anchor?: string;
}>(), { color: 'green', subtitle: '', number: undefined, figure: undefined, figureLabel: '', anchor: undefined });
</script>
