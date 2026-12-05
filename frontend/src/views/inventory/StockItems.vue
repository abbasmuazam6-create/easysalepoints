<template>
  <div class="p-4 space-y-4">
    <div v-if="meta?.is_empty" class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="font-semibold text-amber-900">No stock items yet</div>
        <div class="text-sm text-amber-800">Add your raw materials (meat, rice, oil, spices, packaging…), or start from a ready list and edit it.</div>
      </div>
      <button v-if="meta.has_starter_items" class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold" :disabled="busy" @click="loadStarter">
        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Load starter list
      </button>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
      <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Stock items</div><div class="text-xl font-bold">{{ totals.items }}</div></div>
      <button class="text-left bg-white rounded-xl border p-3" :class="totals.low ? 'border-red-300 bg-red-50' : 'border-gray-200'" @click="lowOnly = !lowOnly">
        <div class="text-xs text-gray-500">Low stock {{ lowOnly ? '(showing)' : '' }}</div>
        <div class="text-xl font-bold" :class="totals.low ? 'text-red-600' : ''"><i v-if="totals.low" class="fa-solid fa-triangle-exclamation mr-1"></i>{{ totals.low }}</div>
      </button>
      <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Stock value (avg cost)</div><div class="text-xl font-bold">{{ money(totals.value) }}</div></div>
    </div>

    <div class="flex flex-wrap items-center gap-2 bg-white p-3 rounded-xl border border-gray-200">
      <input v-model="search" placeholder="Search stock..." class="flex-1 min-w-[180px] px-3 py-2 border border-gray-200 rounded-lg text-sm" />
      <select v-model="group" class="px-3 py-2 border border-gray-200 rounded-lg text-sm">
        <option value="">All groups</option>
        <option v-for="g in meta?.groups || []" :key="g" :value="g">{{ g }}</option>
      </select>
      <button class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold" @click="openItem()"><i class="fa-solid fa-plus mr-1"></i>Add stock item</button>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr>
            <th class="text-left px-3 py-2">Item</th><th class="text-left px-3 py-2">Group</th>
            <th class="text-right px-3 py-2">In stock</th><th class="text-right px-3 py-2">Min</th>
            <th class="text-right px-3 py-2">Avg cost</th><th class="text-right px-3 py-2">Value</th><th class="px-3 py-2"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="7" class="text-center py-10 text-gray-400">Loading...</td></tr>
          <tr v-else-if="!shown.length"><td colspan="7" class="text-center py-10 text-gray-400">No items</td></tr>
          <tr v-for="it in shown" :key="it.id" class="border-t border-gray-100" :class="it.is_low ? 'bg-red-50/60' : ''">
            <td class="px-3 py-2 font-medium">{{ it.name }} <span v-if="it.is_low" class="ml-1 text-[10px] font-bold text-red-600">LOW</span></td>
            <td class="px-3 py-2 text-gray-600">{{ it.group || '-' }}</td>
            <td class="px-3 py-2 text-right font-semibold" :class="it.stock < 0 ? 'text-red-600' : ''">{{ qtyFmt(it.stock) }} {{ it.unit }}</td>
            <td class="px-3 py-2 text-right text-gray-500">{{ it.min_stock ? qtyFmt(it.min_stock) : '-' }}</td>
            <td class="px-3 py-2 text-right text-gray-600">{{ money(it.avg_cost) }}/{{ it.unit }}</td>
            <td class="px-3 py-2 text-right">{{ money(it.stock_value) }}</td>
            <td class="px-3 py-2 text-right whitespace-nowrap">
              <button class="px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" @click="openAdjust(it, 'usage')">Use</button>
              <button class="ml-1 px-2 py-1 text-xs rounded border border-orange-200 text-orange-700 hover:bg-orange-50" @click="openAdjust(it, 'wastage')">Wastage</button>
              <button class="ml-1 px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" title="Opening stock / correction" @click="openAdjust(it, 'adjustment')"><i class="fa-solid fa-scale-balanced"></i></button>
              <button class="ml-1 px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" @click="openItem(it)"><i class="fa-solid fa-pen"></i></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Item modal -->
    <div v-if="showItem" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="showItem = false">
      <form class="bg-white rounded-2xl w-full max-w-md p-5 space-y-3 text-sm" @submit.prevent="saveItem">
        <h3 class="text-lg font-bold">{{ itemForm.id ? 'Edit stock item' : 'Add stock item' }}</h3>
        <label class="block">Name *<input v-model="itemForm.name" required class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
        <div class="grid grid-cols-2 gap-3">
          <label>Group<input v-model="itemForm.group" list="inv-groups" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>Unit *<input v-model="itemForm.unit" list="inv-units" required class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>Low-stock alert at<input v-model.number="itemForm.min_stock" type="number" min="0" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label v-if="itemForm.id" class="flex items-end gap-2 pb-2"><input v-model="itemForm.is_active" type="checkbox" /> Active</label>
          <template v-if="!itemForm.id">
            <label>Opening stock<input v-model.number="itemForm.opening_stock" type="number" min="0" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
            <label>Cost per {{ itemForm.unit || 'unit' }}<input v-model.number="itemForm.opening_cost" type="number" min="0" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          </template>
        </div>
        <datalist id="inv-groups"><option v-for="g in meta?.groups || []" :key="g" :value="g" /></datalist>
        <datalist id="inv-units"><option v-for="u in meta?.units || []" :key="u" :value="u" /></datalist>
        <div class="flex gap-2">
          <button class="flex-1 py-2.5 rounded-xl bg-red-600 text-white font-bold" :disabled="busy">Save</button>
          <button v-if="itemForm.id" type="button" class="px-4 rounded-xl border border-red-200 text-red-600" @click="removeItem">Delete</button>
        </div>
      </form>
    </div>

    <!-- Adjust modal -->
    <div v-if="adj" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="adj = null">
      <div class="bg-white rounded-2xl w-full max-w-sm p-5 space-y-3 text-sm">
        <h3 class="text-lg font-bold">{{ adjTitle }} – {{ adj.item.name }}</h3>
        <div class="text-gray-500">In stock: {{ qtyFmt(adj.item.stock) }} {{ adj.item.unit }}</div>
        <div v-if="adj.type === 'adjustment' || adj.type === 'opening'" class="flex gap-1 p-1 bg-gray-100 rounded-lg">
          <button class="flex-1 py-1 rounded-md" :class="adj.type === 'opening' ? 'bg-white shadow font-semibold' : ''" @click="adj.type = 'opening'">Add opening stock</button>
          <button class="flex-1 py-1 rounded-md" :class="adj.type === 'adjustment' ? 'bg-white shadow font-semibold' : ''" @click="adj.type = 'adjustment'">Correction (±)</button>
        </div>
        <label class="block">Quantity ({{ adj.item.unit }}){{ adj.type === 'adjustment' ? ' — use minus for missing stock' : '' }}
          <input v-model.number="adj.quantity" type="number" step="any" class="mt-1 w-full px-3 py-2 border rounded-lg text-lg font-bold" />
        </label>
        <label v-if="adj.type === 'opening'" class="block">Cost per {{ adj.item.unit }}<input v-model.number="adj.unit_cost" type="number" min="0" step="any" class="mt-1 w-full px-3 py-2 border rounded-lg" /></label>
        <label v-if="adj.type === 'wastage'" class="block">Reason *
          <select v-model="adj.reason" class="mt-1 w-full px-3 py-2 border rounded-lg">
            <option value="">— Select —</option>
            <option v-for="r in meta?.wastage_reasons || []" :key="r" :value="r">{{ r }}</option>
          </select>
        </label>
        <label class="block">Note<input v-model="adj.notes" class="mt-1 w-full px-3 py-2 border rounded-lg" /></label>
        <div v-if="adj.type === 'wastage' && adj.quantity" class="text-orange-700">Loss ≈ {{ money(Math.abs(adj.quantity) * adj.item.avg_cost) }}</div>
        <button class="w-full py-2.5 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="busy || !adj.quantity" @click="saveAdjust">Save</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { inventoryApi, qtyFmt, type InventoryMeta, type StockItem } from '@/api/inventory';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();

const meta = ref<InventoryMeta | null>(null);
const items = ref<StockItem[]>([]);
const totals = ref({ items: 0, low: 0, value: 0 });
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
const shown = computed(() => {
  const s = search.value.trim().toLowerCase();
  return items.value.filter((i) => (!s || i.name.toLowerCase().includes(s)) && (!group.value || i.group === group.value) && (!lowOnly.value || i.is_low));
});

async function load() {
  loading.value = true;
  try {
    const [m, i] = await Promise.all([inventoryApi.meta(), inventoryApi.items()]);
    meta.value = m.data.data;
    items.value = i.data.data.items;
    totals.value = i.data.data.totals;
  } catch (e) {
    showToast(apiError(e, 'Could not load stock'), 'error');
  } finally {
    loading.value = false;
  }
}

async function loadStarter() {
  busy.value = true;
  try {
    const res = await inventoryApi.starter();
    showToast(res.data.message, 'success');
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

async function removeItem() {
  if (!itemForm.value.id || !window.confirm('Remove this stock item? Its history is kept.')) return;
  try {
    await inventoryApi.deleteItem(itemForm.value.id);
    showItem.value = false;
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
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
      type: a.type,
      quantity: a.quantity,
      unit_cost: a.type === 'opening' ? a.unit_cost : null,
      reason: a.reason || null,
      notes: a.notes || null,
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
