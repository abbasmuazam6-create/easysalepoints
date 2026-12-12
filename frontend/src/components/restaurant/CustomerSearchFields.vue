<template>
  <div class="relative">
    <div class="grid grid-cols-2 gap-2">
      <input
        :value="phone"
        :placeholder="phoneRequired ? 'Customer phone *' : 'Customer phone'"
        inputmode="tel"
        autocomplete="off"
        class="px-3 rounded-lg border bg-white"
        :class="[inputClass, large ? 'py-3 text-base border-2 rounded-xl' : compact ? 'h-[30px] py-0 text-xs rounded-md' : 'py-2 text-sm']"
        @input="onType('phone', ($event.target as HTMLInputElement).value)"
        @focus="focused = true"
        @blur="onBlur"
        @keydown="onKey"
      />
      <input
        :value="name"
        placeholder="Customer name"
        autocomplete="off"
        class="px-3 rounded-lg border bg-white"
        :class="[inputClass, large ? 'py-3 text-base border-2 rounded-xl' : compact ? 'h-[30px] py-0 text-xs rounded-md' : 'py-2 text-sm']"
        @input="onType('name', ($event.target as HTMLInputElement).value)"
        @focus="focused = true"
        @blur="onBlur"
        @keydown="onKey"
      />
    </div>

    <!-- Matches -->
    <div v-if="focused && (results.length || searching)" class="absolute z-30 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg overflow-hidden">
      <div v-if="searching && !results.length" class="px-3 py-2 text-xs text-gray-500">Searching…</div>
      <button
        v-for="(c, i) in results"
        :key="c.id"
        type="button"
        class="w-full text-left px-3 py-2 text-sm flex justify-between gap-2 border-b border-gray-50 last:border-0"
        :class="i === active ? 'bg-emerald-50' : 'hover:bg-gray-50'"
        @mousedown.prevent="pick(c)"
      >
        <span class="min-w-0">
          <span class="font-medium text-gray-900">{{ c.name }}</span>
          <span class="text-gray-500 text-xs ml-1">{{ c.phone || 'no phone' }}</span>
        </span>
        <span v-if="Number(c.balance) > 0" class="text-xs text-amber-700 whitespace-nowrap">khata {{ fmt(c.balance) }}</span>
      </button>
    </div>

    <div class="mt-1 text-[11px]" :class="picked ? 'text-emerald-700' : 'text-gray-500'">
      <template v-if="picked">
        <i class="fa-solid fa-user-check"></i> Saved customer {{ picked.name }}<template v-if="Number(picked.balance) > 0"> · current khata {{ fmt(picked.balance) }}</template>
        <button type="button" class="ml-2 underline text-gray-500" @mousedown.prevent="clear">change</button>
      </template>
      <template v-else-if="hint">{{ hint }}</template>
    </div>
  </div>
</template>

<script setup lang="ts">
/**
 * Customer phone + name boxes that search saved customers as you type (either box).
 * Pick a match to fill both. A new phone number is saved as a customer by the server
 * when the order or payment is saved.
 */
import { ref, watch } from 'vue';
import { restaurantApi } from '@/api/restaurant';

export interface FoundCustomer { id: number; name: string; phone?: string | null; address?: string | null; balance?: number | string }

const props = withDefaults(defineProps<{
  phone: string;
  name: string;
  phoneRequired?: boolean;
  hint?: string;
  inputClass?: string;
  fmt?: (v: any) => string;
  large?: boolean;
  compact?: boolean;
}>(), {
  large: false,
  compact: false,
  phoneRequired: false,
  hint: 'Type a name or phone to find a saved customer. New numbers are saved automatically.',
  inputClass: 'border-gray-200',
  fmt: (v: any) => 'Rs ' + Math.round(Number(v || 0)).toLocaleString(),
});
const emit = defineEmits<{
  (e: 'update:phone', v: string): void;
  (e: 'update:name', v: string): void;
  (e: 'picked', c: FoundCustomer | null): void;
}>();

const results = ref<FoundCustomer[]>([]);
const searching = ref(false);
const focused = ref(false);
const active = ref(-1);
const picked = ref<FoundCustomer | null>(null);
let timer: ReturnType<typeof setTimeout> | null = null;
let seq = 0;

const digitsOf = (s: string) => String(s || '').replace(/\D+/g, '');

function onType(field: 'phone' | 'name', value: string) {
  emit(field === 'phone' ? 'update:phone' : 'update:name', value);
  if (picked.value) {
    picked.value = null; // changed after picking: no longer that customer
    emit('picked', null);
  }
  const term = field === 'phone' ? digitsOf(value) : value.trim();
  if (timer) clearTimeout(timer);
  if ((field === 'phone' && term.length < 3) || (field === 'name' && term.length < 2)) {
    results.value = [];
    return;
  }
  timer = setTimeout(() => search(term, field === 'phone' ? digitsOf(value) : ''), 300);
}

async function search(term: string, exactDigits: string) {
  const my = ++seq;
  searching.value = true;
  try {
    const d = (await restaurantApi.searchRestaurantCustomers(term)).data?.data;
    if (my !== seq) return;
    results.value = Array.isArray(d) ? d : [];
    active.value = results.value.length ? 0 : -1;
    // the whole number typed matches a saved customer's number: pick it straight away
    if (exactDigits.length >= 7) {
      const hit = results.value.find((c) => digitsOf(c.phone || '').slice(-10) === exactDigits.slice(-10));
      if (hit) pick(hit, true);
    }
  } catch {
    if (my === seq) results.value = [];
  } finally {
    if (my === seq) searching.value = false;
  }
}

function pick(c: FoundCustomer, keepOpen = false) {
  picked.value = c;
  emit('update:phone', c.phone || props.phone);
  emit('update:name', c.name);
  emit('picked', c);
  if (!keepOpen) {
    results.value = [];
    focused.value = false;
  }
}

function clear() {
  picked.value = null;
  emit('picked', null);
  emit('update:phone', '');
  emit('update:name', '');
}

function onBlur() {
  setTimeout(() => (focused.value = false), 150);
}

function onKey(e: KeyboardEvent) {
  if (!results.value.length) return;
  if (e.key === 'ArrowDown') { active.value = (active.value + 1) % results.value.length; e.preventDefault(); }
  else if (e.key === 'ArrowUp') { active.value = (active.value - 1 + results.value.length) % results.value.length; e.preventDefault(); }
  else if (e.key === 'Enter' && active.value >= 0) { pick(results.value[active.value]); e.preventDefault(); }
  else if (e.key === 'Escape') { results.value = []; }
}

// A phone handed in from outside (e.g. the order already has one): look it up once
watch(() => props.phone, (p, old) => {
  if (old === undefined && digitsOf(p).length >= 7) search(digitsOf(p), digitsOf(p));
}, { immediate: true });

defineExpose({ picked });
</script>
