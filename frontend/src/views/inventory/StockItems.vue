<template>
  <div class="mp-page">
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="load"
      @add="openItem()"
      @delete="bulkDelete"
    />

    <div v-if="meta?.is_empty" class="mp-hint" style="display: flex; justify-content: space-between; align-items: center; gap: 8px">
      <span><b>No stock items yet.</b> Add your raw materials (meat, rice, oil, spices, packaging…) or start from a ready list and edit it.</span>
      <button v-if="meta.has_starter_items" class="mp-btn mp-btn-primary" :disabled="busy" @click="loadStarter"><font-awesome-icon icon="fa-solid fa-wand-magic-sparkles" /> Load starter list</button>
    </div>

    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button class="mp-tab" :class="{ active: !lowOnly }" @click="lowOnly = false">All ({{ items.length }})</button>
        <button class="mp-tab" :class="{ active: lowOnly }" @click="lowOnly = true">
          <font-awesome-icon v-if="lowCount" icon="fa-solid fa-triangle-exclamation" style="color: #dc2626" /> Low stock ({{ lowCount }})
        </button>
      </div>
      <select v-model="group" class="mp-select">
        <option value="">All groups</option>
        <option v-for="g in meta?.groups || []" :key="g" :value="g">{{ g }}</option>
      </select>
      <input v-model="search" class="mp-input" style="min-width: 200px" placeholder="Search stock…" />
    </div>

    <div class="mp-grow">
      <DataTable
        :data="pageRows"
        :columns="columns"
        :selectable="true"
        :selected-ids="selectedIds"
        :loading="loading"
        :show-total="false"
        empty-message="No stock items"
        @update:selected-ids="selectedIds = $event"
      >
        <template #col-name="{ item }">
          <b>{{ item.name }}</b>
          <span v-if="item.is_low" class="mp-badge mp-badge-red" style="margin-left: 4px">Low</span>
        </template>
        <template #col-group="{ item }">{{ item.group || '—' }}</template>
        <template #col-stock="{ item }">
          <b :style="{ color: item.stock < 0 ? '#dc2626' : '' }">{{ qtyFmt(item.stock) }}</b> {{ item.unit }}
        </template>
        <template #col-min_stock="{ item }">{{ item.min_stock ? qtyFmt(item.min_stock) + ' ' + item.unit : '—' }}</template>
        <template #col-avg_cost="{ item }">{{ money(item.avg_cost) }}/{{ item.unit }}</template>
        <template #col-stock_value="{ item }">{{ money(item.stock_value) }}</template>
        <template #actions="{ item }">
          <button class="mp-act mp-act-view" @click="openAdjust(item, 'usage')">Use</button>
          <button class="mp-act mp-act-warn" @click="openAdjust(item, 'wastage')">Wastage</button>
          <button class="mp-act mp-act-view" title="Opening stock / correction" @click="openAdjust(item, 'opening')">±</button>
          <button class="mp-act mp-act-edit" @click="openItem(item)">Edit</button>
        </template>
      </DataTable>
    </div>

    <StickyTotalRow
      :columns="totalColumns"
      :totals="totals"
      :row-count="pageRows.length"
      :total-items="shown.length"
      :formatters="{ value: (v: any) => 'Stock value ' + money(v), low: (v: any) => v + ' low' }"
      :per-page="perPage"
      :current-page="page"
      :total-pages="totalPages"
      @update:perPage="setPerPage"
      @pageChange="goToPage"
    />

    <!-- Item modal -->
    <AppModal v-model="showItem" :title="itemForm.id ? 'Edit stock item' : 'Add stock item'" size="md">
      <form id="stock-item-form" class="mp-grid-2" @submit.prevent="saveItem">
        <div class="mp-field mp-span-2"><label class="mp-label">Name *</label><input v-model="itemForm.name" required class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Group</label><input v-model="itemForm.group" list="inv-groups" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Unit *</label><input v-model="itemForm.unit" list="inv-units" required class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Low-stock alert at</label><input v-model.number="itemForm.min_stock" type="number" min="0" step="any" class="mp-input" /></div>
        <label v-if="itemForm.id" class="mp-muted" style="align-self: end"><input v-model="itemForm.is_active" type="checkbox" /> Active</label>
        <template v-if="!itemForm.id">
          <div class="mp-field"><label class="mp-label">Opening stock</label><input v-model.number="itemForm.opening_stock" type="number" min="0" step="any" class="mp-input" /></div>
          <div class="mp-field"><label class="mp-label">Cost per {{ itemForm.unit || 'unit' }}</label><input v-model.number="itemForm.opening_cost" type="number" min="0" step="any" class="mp-input" /></div>
        </template>
        <datalist id="inv-groups"><option v-for="g in meta?.groups || []" :key="g" :value="g" /></datalist>
        <datalist id="inv-units"><option v-for="u in meta?.units || []" :key="u" :value="u" /></datalist>
      </form>
      <template #footer>
        <div style="display: flex; justify-content: space-between; gap: 8px">
          <button v-if="itemForm.id" class="mp-btn mp-btn-danger" @click="removeItems([{ id: itemForm.id } as any])">Delete</button>
          <span v-else></span>
          <div style="display: flex; gap: 8px">
            <button class="mp-btn mp-btn-ghost" @click="showItem = false">Cancel</button>
            <button class="mp-btn mp-btn-primary" type="submit" form="stock-item-form" :disabled="busy">Save</button>
          </div>
        </div>
      </template>
    </AppModal>

    <!-- Adjust modal -->
    <AppModal :model-value="!!adj" :title="adj ? `${adjTitle} · ${adj.item.name}` : ''" size="sm" @update:model-value="adj = null">
      <template v-if="adj">
        <p class="mp-muted" style="margin-bottom: 8px">In stock: <b>{{ qtyFmt(adj.item.stock) }} {{ adj.item.unit }}</b></p>
        <div v-if="adj.type === 'adjustment' || adj.type === 'opening'" class="mp-tabs" style="margin-bottom: 8px">
          <button class="mp-tab" :class="{ active: adj.type === 'opening' }" @click="adj.type = 'opening'">Add opening stock</button>
          <button class="mp-tab" :class="{ active: adj.type === 'adjustment' }" @click="adj.type = 'adjustment'">Correction (±)</button>
        </div>
        <div class="mp-field" style="margin-bottom: 8px">
          <label class="mp-label">Quantity ({{ adj.item.unit }}){{ adj.type === 'adjustment' ? ' — minus for missing stock' : '' }}</label>
          <input v-model.number="adj.quantity" type="number" step="any" class="mp-input" />
        </div>
        <div v-if="adj.type === 'opening'" class="mp-field" style="margin-bottom: 8px">
          <label class="mp-label">Cost per {{ adj.item.unit }}</label><input v-model.number="adj.unit_cost" type="number" min="0" step="any" class="mp-input" />
        </div>
        <div v-if="adj.type === 'wastage'" class="mp-field" style="margin-bottom: 8px">
          <label class="mp-label">Reason *</label>
          <select v-model="adj.reason" class="mp-select">
            <option value="">— Select —</option>
            <option v-for="r in meta?.wastage_reasons || []" :key="r" :value="r">{{ r }}</option>
          </select>
        </div>
        <div class="mp-field"><label class="mp-label">Note</label><input v-model="adj.notes" class="mp-input" /></div>
        <p v-if="adj.type === 'wastage' && adj.quantity" style="color: #c2410c; margin-top: 6px">Loss ≈ {{ money(Math.abs(adj.quantity) * adj.item.avg_cost) }}</p>
      </template>
      <template #footer>
        <button class="mp-btn mp-btn-primary mp-btn-block" :disabled="busy || !adj?.quantity" @click="saveAdjust">Save</button>
      </template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AppModal from '@/components/common/AppModal.vue';
import { inventoryApi, qtyFmt, type InventoryMeta, type StockItem } from '@/api/inventory';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { useClientTable } from '@/composables/useClientTable';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();

const actions = [
  { key: 'add', label: '+ Add stock item', event: 'add' },
  { key: 'delete', label: 'Delete', event: 'delete', requiresSelection: true },
];
const columns = [
  { key: 'name', label: 'Item' },
  { key: 'group', label: 'Group' },
  { key: 'stock', label: 'In stock', align: 'right' },
  { key: 'min_stock', label: 'Alert at', align: 'right' },
  { key: 'avg_cost', label: 'Avg cost', align: 'right' },
  { key: 'stock_value', label: 'Value', align: 'right' },
];
const totalColumns = [
  { key: 'value', label: 'Value', align: 'right' as const },
  { key: 'low', label: 'Low' },
];

const meta = ref<InventoryMeta | null>(null);
const items = ref<StockItem[]>([]);
const loading = ref(false);
const busy = ref(false);
const search = ref('');
const group = ref('');
const lowOnly = ref(false);
const showItem = ref(false);
const blank = () => ({ id: undefined as number | undefined, name: '', group: '', unit: 'kg', min_stock: 0, is_active: true, opening_stock: 0, opening_cost: 0 });
const itemForm = ref(blank());
const adj = ref<null | { item: StockItem; type: string; quantity: number; unit_cost: number; reason: string; notes: string }>(null);

const money = (v: any) => fmtMoney(v);
const adjTitle = computed(() => ({ usage: 'Use stock', wastage: 'Record wastage', adjustment: 'Correct stock', opening: 'Opening stock' } as Record<string, string>)[adj.value?.type || ''] || '');
const lowCount = computed(() => items.value.filter((i) => i.is_low).length);
const shown = computed(() => {
  const s = search.value.trim().toLowerCase();
  return items.value.filter((i) => (!s || i.name.toLowerCase().includes(s)) && (!group.value || i.group === group.value) && (!lowOnly.value || i.is_low));
});
const { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage, sum } = useClientTable(shown, 50);
const totals = computed(() => ({ value: sum('stock_value', shown.value), low: shown.value.filter((i) => i.is_low).length }));

async function load() {
  loading.value = true;
  try {
    const [m, i] = await Promise.all([inventoryApi.meta(), inventoryApi.items()]);
    meta.value = m.data.data;
    items.value = i.data.data.items;
  } catch (e) {
    showToast(apiError(e, 'Could not load stock'), 'error');
  } finally {
    loading.value = false;
  }
}

async function loadStarter() {
  busy.value = true;
  try {
    showToast((await inventoryApi.starter()).data.message, 'success');
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

function openItem(it?: StockItem) {
  itemForm.value = it
    ? { id: it.id, name: it.name, group: it.group || '', unit: it.unit, min_stock: it.min_stock, is_active: it.is_active, opening_stock: 0, opening_cost: 0 }
    : blank();
  showItem.value = true;
}

async function saveItem() {
  busy.value = true;
  try {
    const { id, ...data } = itemForm.value;
    if (id) await inventoryApi.updateItem(id, { name: data.name, group: data.group || null, unit: data.unit, min_stock: data.min_stock || 0, is_active: data.is_active });
    else await inventoryApi.createItem({ ...data, group: data.group || null });
    showItem.value = false;
    showToast('Saved', 'success');
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function removeItems(list: Array<{ id: number }>) {
  if (!list.length || !window.confirm(`Remove ${list.length} stock item(s)? History is kept.`)) return;
  try {
    for (const it of list) await inventoryApi.deleteItem(it.id);
    showItem.value = false;
    selectedIds.value = [];
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}
function bulkDelete() {
  removeItems(selectedRows.value);
}

function openAdjust(item: StockItem, type: string) {
  adj.value = { item, type, quantity: 0, unit_cost: item.avg_cost, reason: '', notes: '' };
}

async function saveAdjust() {
  if (!adj.value) return;
  busy.value = true;
  try {
    const a = adj.value;
    await inventoryApi.adjust(a.item.id, {
      type: a.type, quantity: a.quantity,
      unit_cost: a.type === 'opening' ? a.unit_cost : null,
      reason: a.reason || null, notes: a.notes || null,
    });
    showToast('Stock updated', 'success');
    adj.value = null;
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

onMounted(load);
</script>
