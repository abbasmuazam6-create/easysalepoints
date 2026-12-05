<template>
  <div class="mp-page">
    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button v-for="t in typeTabs" :key="t.key" class="mp-tab" :class="{ active: type === t.key }" @click="type = t.key; load()">{{ t.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="load" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="load" />
      <input v-model="search" class="mp-input" style="min-width: 180px" placeholder="Item…" />
      <button class="mp-btn mp-btn-light" @click="load"><font-awesome-icon icon="fa-solid fa-rotate" /> Refresh</button>
    </div>

    <div v-if="type === 'wastage'" class="mp-stats">
      <div class="mp-stat mp-stat-amber"><div class="mp-stat-label">Wastage &amp; spoilage</div><div class="mp-stat-value">{{ money(data?.wastage_total || 0) }}</div></div>
      <div v-for="w in data?.wastage_by_reason || []" :key="w.reason" class="mp-stat"><div class="mp-stat-label">{{ w.reason }}</div><div class="mp-stat-value" style="font-size: 16px">{{ money(w.value) }}</div></div>
    </div>

    <div class="mp-grow">
      <DataTable :data="pageRows" :columns="columns" :loading="loading" :show-total="false" empty-message="No stock movements in this period">
        <template #col-date="{ item }">{{ String(item.date).substring(0, 10) }}</template>
        <template #col-item="{ item }"><b>{{ item.item }}</b></template>
        <template #col-type="{ item }">
          <span class="mp-badge" :class="Number(item.quantity) >= 0 ? 'mp-badge-green' : item.type === 'wastage' ? 'mp-badge-amber' : 'mp-badge-gray'">{{ MOVEMENT_LABELS[item.type] || item.type }}</span>
        </template>
        <template #col-quantity="{ item }">
          <b :style="{ color: Number(item.quantity) >= 0 ? '#047857' : '#dc2626' }">{{ Number(item.quantity) > 0 ? '+' : '' }}{{ qtyFmt(item.quantity) }}</b> {{ item.unit }}
        </template>
        <template #col-value="{ item }">{{ money(item.value) }}</template>
        <template #col-stock_after="{ item }">{{ qtyFmt(item.stock_after) }}</template>
        <template #col-details="{ item }">
          <span style="font-size: 11px">
            <span v-if="item.purchase_order_number">{{ item.purchase_order_number }} </span>
            <span v-if="item.reference_type === 'restaurant_order'">Bill #{{ item.reference_id }} </span>
            <span v-if="item.reason">{{ item.reason }} </span>
            <span v-if="item.notes" class="mp-muted">{{ item.notes }}</span>
          </span>
        </template>
        <template #col-user="{ item }"><span class="mp-muted">{{ item.user || '' }}</span></template>
        <template #actions><span></span></template>
      </DataTable>
    </div>

    <StickyTotalRow
      :columns="[{ key: 'in', label: 'In' }, { key: 'out', label: 'Out' }]"
      :totals="totals"
      :row-count="pageRows.length"
      :total-items="shown.length"
      :formatters="{ in: (v: any) => 'Value in ' + money(v), out: (v: any) => 'Value out ' + money(v) }"
      :per-page="perPage"
      :current-page="page"
      :total-pages="totalPages"
      @update:perPage="setPerPage"
      @pageChange="goToPage"
    />
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import DataTable from '@/components/common/DataTable.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import { inventoryApi, MOVEMENT_LABELS, qtyFmt } from '@/api/inventory';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { todayIso } from '@/api/staff';
import { useClientTable } from '@/composables/useClientTable';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const typeTabs = [
  { key: '', label: 'All' },
  { key: 'stock_in,opening', label: 'Stock in' },
  { key: 'recipe,usage', label: 'Used / sold' },
  { key: 'wastage', label: 'Wastage' },
  { key: 'adjustment,stock_in_reversal,recipe_reversal', label: 'Corrections' },
];
const columns = [
  { key: 'date', label: 'Date', width: '90px' },
  { key: 'item', label: 'Item' },
  { key: 'type', label: 'Type' },
  { key: 'quantity', label: 'Qty', align: 'right' },
  { key: 'value', label: 'Value', align: 'right' },
  { key: 'stock_after', label: 'Stock after', align: 'right' },
  { key: 'details', label: 'Details' },
  { key: 'user', label: 'By' },
];

const today = todayIso();
const from = ref(today.substring(0, 8) + '01');
const to = ref(today);
const type = ref('');
const search = ref('');
const data = ref<any>(null);
const loading = ref(false);
const money = (v: any) => fmtMoney(v);

const rows = computed<any[]>(() => data.value?.rows || []);
const shown = computed(() => {
  const s = search.value.trim().toLowerCase();
  return rows.value.filter((r) => !s || (r.item || '').toLowerCase().includes(s));
});
const { perPage, page, totalPages, pageRows, setPerPage, goToPage, sum } = useClientTable(shown, 100);
const totals = computed(() => ({
  in: sum((r: any) => (Number(r.quantity) > 0 ? Number(r.value) : 0), shown.value),
  out: sum((r: any) => (Number(r.quantity) < 0 ? Number(r.value) : 0), shown.value),
}));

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
