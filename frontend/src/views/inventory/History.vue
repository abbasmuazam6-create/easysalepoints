<template>
  <div class="p-4 space-y-4">
    <div class="flex flex-wrap items-end gap-3 bg-white p-3 rounded-xl border border-gray-200 text-sm">
      <label>From<input v-model="from" type="date" class="block mt-1 px-3 py-2 border border-gray-200 rounded-lg" @change="load" /></label>
      <label>To<input v-model="to" type="date" class="block mt-1 px-3 py-2 border border-gray-200 rounded-lg" @change="load" /></label>
      <label>Type
        <select v-model="type" class="block mt-1 px-3 py-2 border border-gray-200 rounded-lg" @change="load">
          <option value="">All</option>
          <option v-for="(l, k) in MOVEMENT_LABELS" :key="k" :value="k">{{ l }}</option>
        </select>
      </label>
      <button class="px-4 py-2 rounded-lg bg-gray-900 text-white" @click="load"><i class="fa-solid fa-rotate mr-1"></i>Refresh</button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
      <div class="bg-white rounded-xl border border-orange-200 p-4">
        <div class="text-xs text-gray-500">Wastage & spoilage (this period)</div>
        <div class="text-2xl font-extrabold text-orange-600">{{ money(data?.wastage_total || 0) }}</div>
      </div>
      <div class="md:col-span-2 bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Wastage by reason</div>
        <div v-if="!data?.wastage_by_reason?.length" class="text-sm text-gray-400">No wastage recorded</div>
        <div class="flex flex-wrap gap-2">
          <span v-for="w in data?.wastage_by_reason || []" :key="w.reason" class="px-3 py-1 rounded-full bg-orange-50 text-orange-800 text-sm">{{ w.reason }}: <b>{{ money(w.value) }}</b></span>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr><th class="text-left px-3 py-2">Date</th><th class="text-left px-3 py-2">Item</th><th class="text-left px-3 py-2">Type</th><th class="text-right px-3 py-2">Qty</th><th class="text-right px-3 py-2">Value</th><th class="text-right px-3 py-2">Stock after</th><th class="text-left px-3 py-2">Details</th><th class="text-left px-3 py-2">By</th></tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center py-10 text-gray-400">Loading...</td></tr>
          <tr v-else-if="!data?.rows?.length"><td colspan="8" class="text-center py-10 text-gray-400">No stock movements</td></tr>
          <tr v-for="r in data?.rows || []" :key="r.id" class="border-t border-gray-100">
            <td class="px-3 py-2">{{ String(r.date).substring(0, 10) }}</td>
            <td class="px-3 py-2 font-medium">{{ r.item }}</td>
            <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full" :class="Number(r.quantity) >= 0 ? 'bg-green-100 text-green-700' : r.type === 'wastage' ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-700'">{{ MOVEMENT_LABELS[r.type] || r.type }}</span></td>
            <td class="px-3 py-2 text-right font-semibold" :class="Number(r.quantity) >= 0 ? 'text-green-700' : 'text-red-600'">{{ Number(r.quantity) > 0 ? '+' : '' }}{{ qtyFmt(r.quantity) }} {{ r.unit }}</td>
            <td class="px-3 py-2 text-right">{{ money(r.value) }}</td>
            <td class="px-3 py-2 text-right text-gray-500">{{ qtyFmt(r.stock_after) }}</td>
            <td class="px-3 py-2 text-xs text-gray-600">
              <span v-if="r.purchase_order_number">{{ r.purchase_order_number }}</span>
              <span v-if="r.reference_type === 'restaurant_order'">Bill #{{ r.reference_id }}</span>
              <span v-if="r.reason"> {{ r.reason }}</span>
              <span v-if="r.notes" class="text-gray-400"> {{ r.notes }}</span>
            </td>
            <td class="px-3 py-2 text-xs text-gray-500">{{ r.user || '' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { inventoryApi, MOVEMENT_LABELS, qtyFmt } from '@/api/inventory';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const today = todayIso();
const from = ref(today.substring(0, 8) + '01');
const to = ref(today);
const type = ref('');
const data = ref<any>(null);
const loading = ref(false);
const money = (v: any) => fmtMoney(v);

async function load() {
  loading.value = true;
  try {
    data.value = (await inventoryApi.movements({ from: from.value, to: to.value, type: type.value || undefined })).data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load history'), 'error');
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>
