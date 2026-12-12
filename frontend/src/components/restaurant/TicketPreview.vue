<template>
  <div class="tp">
    <div class="tp-paper">
      <iframe ref="frame" :srcdoc="html" :style="{ width: widthMm + 'mm', height: heightPx + 'px' }" title="Print preview" scrolling="no" @load="measure"></iframe>
      <!-- the strip the printer can actually print (72 mm of 80, 48 mm of 58) -->
      <div class="tp-area" :style="{ left: `calc(4px + ${margin}mm)`, right: `calc(4px + ${margin}mm)` }"></div>
    </div>
    <div class="tp-size"><i class="fa-solid fa-ruler-vertical"></i> Paper used: about {{ widthMm }} × {{ lengthMm }} mm · <span class="tp-key"></span> printer's print area</div>
  </div>
</template>

<script setup lang="ts">
/** Shows a bill / KOT exactly as it will print (real width), and how much paper it uses. */
import { ref, watch, nextTick, computed } from 'vue';

const props = defineProps<{ html: string; widthMm: number }>();
const frame = ref<HTMLIFrameElement | null>(null);
const heightPx = ref(300);
const lengthMm = ref(0);
const margin = computed(() => (props.widthMm === 58 ? 5 : 4));

function measure() {
  const doc = frame.value?.contentDocument;
  const ticket = doc?.querySelector('.ticket') as HTMLElement | null;
  if (!doc || !ticket) return;
  const h = ticket.getBoundingClientRect().height;
  heightPx.value = Math.ceil(h) + 4;
  lengthMm.value = Math.max(40, Math.ceil((h * 25.4) / 96) + 2); // same rule as printing
}

watch(() => props.html, () => nextTick(() => setTimeout(measure, 50)));
</script>

<style scoped>
.tp { display: flex; flex-direction: column; align-items: center; gap: 6px; }
.tp-paper { position: relative; background: #fff; padding: 6px 4px; border-radius: 4px; box-shadow: 0 2px 10px rgba(15, 23, 42, .15), 0 0 0 1px #e5e7eb; }
.tp-paper iframe { display: block; border: 0; background: #fff; }
.tp-size { font-size: 11px; color: #64748b; }
.tp-area { position: absolute; top: 0; bottom: 0; border-left: 1px dashed #ef4444; border-right: 1px dashed #ef4444; pointer-events: none; }
.tp-key { display: inline-block; width: 14px; border-top: 1px dashed #ef4444; vertical-align: middle; margin-left: 2px; }
</style>
