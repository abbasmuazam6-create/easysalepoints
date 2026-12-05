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
      @categories="showCategories = true"
      @sold-out="bulkAvailability(false)"
      @available="bulkAvailability(true)"
      @delete="bulkDelete"
    />

    <div v-if="!loading && !categories.length" class="mp-hint" style="display: flex; justify-content: space-between; align-items: center; gap: 8px">
      <span><b>Your menu is empty.</b> Start from a sample BBQ &amp; karahi menu (every item and price is editable), or add categories and items.</span>
      <button class="mp-btn mp-btn-primary" :disabled="busy" @click="loadStarter"><font-awesome-icon icon="fa-solid fa-wand-magic-sparkles" /> Load starter menu</button>
    </div>

    <div class="mp-toolbar">
      <div class="mp-tabs" style="flex-wrap: wrap">
        <button class="mp-tab" :class="{ active: filterCat === null }" @click="filterCat = null">All ({{ items.length }})</button>
        <button v-for="c in categories" :key="c.id" class="mp-tab" :class="{ active: filterCat === c.id }" @click="filterCat = c.id">
          <span class="dot" :style="{ background: c.color || '#9ca3af' }"></span>{{ c.name }} ({{ c.items_count || 0 }})
        </button>
      </div>
      <input v-model="search" class="mp-input" style="min-width: 200px" placeholder="Search items…" />
      <label class="mp-muted"><input v-model="soldOutOnly" type="checkbox" /> Sold out only</label>
    </div>

    <div class="mp-grow">
      <DataTable
        :data="pageRows"
        :columns="columns"
        :selectable="true"
        :selected-ids="selectedIds"
        :loading="loading"
        :show-total="false"
        empty-message="No menu items"
        @update:selected-ids="selectedIds = $event"
      >
        <template #col-name="{ item }">
          <div style="display: flex; align-items: center; gap: 8px">
            <span class="mp-thumb">
              <img v-if="item.image_url" :src="mediaUrl(item.image_url) || ''" style="width: 100%; height: 100%; object-fit: cover" />
              <font-awesome-icon v-else icon="fa-solid fa-utensils" />
            </span>
            <div>
              <div style="font-weight: 600">{{ item.name }}</div>
              <div class="mp-muted" style="font-size: 10px"><span v-if="item.name_ur" dir="rtl">{{ item.name_ur }} · </span>per {{ item.unit }}<span v-if="item.allow_decimal_qty"> (by weight)</span></div>
            </div>
          </div>
        </template>
        <template #col-category="{ item }">{{ item.category?.name || '—' }}</template>
        <template #col-price="{ item }"><b>{{ fmt(item.price) }}</b></template>
        <template #col-cost_price="{ item }">{{ item.cost_price != null ? fmt(item.cost_price) : '—' }}</template>
        <template #col-margin="{ item }">
          <span v-if="item.cost_price != null" :style="{ color: marginPct(item) < 30 ? '#dc2626' : '#047857', fontWeight: 600 }">{{ marginPct(item) }}%</span>
          <span v-else class="mp-muted">—</span>
        </template>
        <template #col-is_available="{ item }">
          <button class="mp-badge" :class="item.is_available ? 'mp-badge-green' : 'mp-badge-gray'" style="border: none; cursor: pointer" @click="toggle(item)">
            {{ item.is_available ? 'Available' : 'Sold out' }}
          </button>
        </template>
        <template #actions="{ item }">
          <button class="mp-act mp-act-warn" title="Recipe (ingredients from stock)" @click="openRecipe(item)">Recipe</button>
          <button class="mp-act mp-act-edit" @click="openItem(item)">Edit</button>
          <button class="mp-act mp-act-delete" @click="deleteItems([item])">Delete</button>
        </template>
      </DataTable>
    </div>

    <StickyTotalRow
      :columns="totalColumns"
      :totals="totals"
      :row-count="pageRows.length"
      :total-items="shownItems.length"
      :formatters="{ available: (v: any) => v + ' available', soldOut: (v: any) => v + ' sold out', margin: (v: any) => 'Avg margin ' + v + '%' }"
      :per-page="perPage"
      :current-page="page"
      :total-pages="totalPages"
      @update:perPage="setPerPage"
      @pageChange="goToPage"
    />

    <!-- ============ ITEM MODAL ============ -->
    <AppModal v-model="showItem" :title="itemForm.id ? 'Edit menu item' : 'Add menu item'" size="lg">
      <form id="menu-item-form" class="mp-grid-2" @submit.prevent="saveItem">
        <div class="mp-span-2 mp-field">
          <label class="mp-label">Photo</label>
          <ImageUpload v-model="photo" :current-url="itemForm.image_url" @error="(m: string) => showToast(m, 'warning')" />
        </div>
        <div class="mp-field"><label class="mp-label">Name *</label><input v-model="itemForm.name" required class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Urdu name</label><input v-model="itemForm.name_ur" dir="rtl" class="mp-input" /></div>
        <div class="mp-field">
          <label class="mp-label">Category</label>
          <select v-model="itemForm.category_id" class="mp-select">
            <option :value="null">— None —</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <div class="mp-field">
          <label class="mp-label">Sold per (unit)</label>
          <input v-model="itemForm.unit" list="menu-units" placeholder="plate" class="mp-input" />
          <datalist id="menu-units"><option v-for="u in units" :key="u" :value="u" /></datalist>
        </div>
        <div class="mp-field"><label class="mp-label">Sale price *</label><input v-model.number="itemForm.price" type="number" min="0" step="any" required class="mp-input" /></div>
        <div class="mp-field">
          <label class="mp-label">Cost price <span class="mp-muted">(auto from recipe if set)</span></label>
          <input v-model.number="itemForm.cost_price" type="number" min="0" step="any" class="mp-input" />
        </div>
        <label class="mp-span-2 mp-muted"><input v-model="itemForm.allow_decimal_qty" type="checkbox" /> Sold by weight (allows 0.5, 1.25 … e.g. fish per kg)</label>
        <label class="mp-span-2 mp-muted"><input v-model="itemForm.is_available" type="checkbox" /> Available for sale</label>
      </form>
      <template #footer>
        <div style="display: flex; justify-content: flex-end; gap: 8px">
          <button class="mp-btn mp-btn-ghost" @click="showItem = false">Cancel</button>
          <button class="mp-btn mp-btn-primary" type="submit" form="menu-item-form" :disabled="busy">Save item</button>
        </div>
      </template>
    </AppModal>

    <!-- ============ CATEGORIES MODAL ============ -->
    <AppModal v-model="showCategories" title="Menu categories" size="md">
      <form class="mp-toolbar" style="margin-bottom: 10px" @submit.prevent="saveCategory">
        <input v-model="catForm.color" type="color" style="width: 34px; height: 28px; border: 1px solid #d1d5db; border-radius: 4px" title="Tile colour" />
        <input v-model="catForm.name" required class="mp-input" style="flex: 1" placeholder="Category name (e.g. BBQ)" />
        <input v-model="catForm.name_ur" dir="rtl" class="mp-input" style="width: 120px" placeholder="اردو" />
        <button class="mp-btn mp-btn-primary" :disabled="busy">{{ catForm.id ? 'Update' : 'Add' }}</button>
        <button v-if="catForm.id" type="button" class="mp-btn mp-btn-ghost" @click="resetCat">Cancel</button>
      </form>
      <div v-if="!categories.length" class="mp-empty">No categories yet</div>
      <div v-for="c in categories" :key="c.id" class="mp-line">
        <span><span class="dot" :style="{ background: c.color || '#9ca3af' }"></span>{{ c.name }} <span v-if="c.name_ur" class="mp-muted" dir="rtl">{{ c.name_ur }}</span> <span class="mp-muted">· {{ c.items_count || 0 }} items</span></span>
        <span>
          <button class="mp-act mp-act-edit" @click="editCat(c)">Edit</button>
          <button class="mp-act mp-act-delete" @click="deleteCat(c)">Delete</button>
        </span>
      </div>
    </AppModal>

    <!-- ============ RECIPE MODAL ============ -->
    <AppModal :model-value="!!recipeFor" :title="recipeFor ? `Recipe · ${recipeFor.name} (per 1 ${recipeFor.unit})` : ''" size="lg" @update:model-value="recipeFor = null">
      <p class="mp-muted" style="margin-bottom: 8px">Ingredients are taken from stock when a bill is paid. The item's cost price follows this recipe.</p>
      <div v-if="!stockItems.length" class="mp-hint">Add stock items first in Inventory › Stock Items.</div>
      <div v-for="(l, i) in recipeLines" :key="i" class="mp-toolbar" style="margin-bottom: 6px">
        <select v-model="l.product_id" class="mp-select" style="flex: 1">
          <option :value="0">— Stock item —</option>
          <option v-for="s in stockItems" :key="s.id" :value="s.id">{{ s.name }} ({{ s.unit }})</option>
        </select>
        <input v-model.number="l.quantity" type="number" min="0" step="any" class="mp-input" style="width: 90px; text-align: right" />
        <span class="mp-muted" style="width: 40px">{{ stockUnit(l.product_id) }}</span>
        <span style="width: 90px; text-align: right">{{ fmt(lineCost(l)) }}</span>
        <button class="mp-act mp-act-delete" @click="recipeLines.splice(i, 1)">✕</button>
      </div>
      <button class="mp-btn mp-btn-light" @click="recipeLines.push({ product_id: 0, quantity: 0 })"><font-awesome-icon icon="fa-solid fa-plus" /> Add ingredient</button>
      <template #footer>
        <div style="display: flex; justify-content: space-between; align-items: center">
          <span>Food cost <b>{{ fmt(recipeCost) }}</b> · <span :style="{ color: recipeMargin < 30 ? '#dc2626' : '#047857' }">margin {{ recipeMargin }}%</span></span>
          <button class="mp-btn mp-btn-primary" :disabled="busy" @click="saveRecipe">Save recipe</button>
        </div>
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
import ImageUpload from '@/components/common/ImageUpload.vue';
import { restaurantApi, mediaUrl, money, apiError, type MenuCategory, type MenuItem } from '@/api/restaurant';
import { inventoryApi, type StockItem } from '@/api/inventory';
import { useRestaurant } from '@/composables/useRestaurant';
import { useClientTable } from '@/composables/useClientTable';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const actions = [
  { key: 'add', label: '+ Add item', event: 'add' },
  { key: 'edit', label: 'Categories', event: 'categories' },
  { key: 'pay', label: 'Mark available', event: 'available', requiresSelection: true },
  { key: 'revert', label: 'Mark sold out', event: 'sold-out', requiresSelection: true },
  { key: 'delete', label: 'Delete', event: 'delete', requiresSelection: true },
];
const columns = [
  { key: 'name', label: 'Item' },
  { key: 'category', label: 'Category' },
  { key: 'price', label: 'Price', align: 'right' },
  { key: 'cost_price', label: 'Cost', align: 'right' },
  { key: 'margin', label: 'Margin', align: 'right' },
  { key: 'is_available', label: 'Status', align: 'center' },
];
const totalColumns = [
  { key: 'available', label: 'Available' },
  { key: 'soldOut', label: 'Sold out' },
  { key: 'margin', label: 'Avg margin' },
];
const units = ['plate', 'half', 'full', 'piece', 'kg', 'bottle', 'cup', 'glass', 'serving'];

const categories = ref<MenuCategory[]>([]);
const items = ref<MenuItem[]>([]);
const loading = ref(false);
const busy = ref(false);
const filterCat = ref<number | null>(null);
const search = ref('');
const soldOutOnly = ref(false);
const showCategories = ref(false);
const catForm = ref<{ id?: number; name: string; name_ur: string; color: string }>({ name: '', name_ur: '', color: '#059669' });

const showItem = ref(false);
const photo = ref<File | null>(null);
const emptyItem = () => ({
  id: undefined as number | undefined,
  name: '', name_ur: '', category_id: filterCat.value as number | null, unit: 'plate',
  price: null as number | null, cost_price: null as number | null,
  allow_decimal_qty: false, is_available: true, image_url: null as string | null,
});
const itemForm = ref(emptyItem());

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const marginPct = (it: MenuItem) => {
  const p = Number(it.price) || 0;
  const c = Number(it.cost_price) || 0;
  return p > 0 ? Math.round(((p - c) / p) * 100) : 0;
};

const shownItems = computed(() => {
  const s = search.value.trim().toLowerCase();
  return items.value.filter((it) =>
    (filterCat.value === null || it.category_id === filterCat.value) &&
    (!soldOutOnly.value || !it.is_available) &&
    (!s || it.name.toLowerCase().includes(s) || (it.name_ur || '').includes(search.value.trim()))
  );
});
const { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage } = useClientTable(shownItems, 50);
const totals = computed(() => {
  const withCost = shownItems.value.filter((i) => i.cost_price != null && Number(i.price) > 0);
  return {
    available: shownItems.value.filter((i) => i.is_available).length,
    soldOut: shownItems.value.filter((i) => !i.is_available).length,
    margin: withCost.length ? Math.round(withCost.reduce((s, i) => s + marginPct(i), 0) / withCost.length) : '—',
  };
});

async function load() {
  loading.value = true;
  try {
    const [c, i] = await Promise.all([restaurantApi.getCategories(), restaurantApi.getItems()]);
    categories.value = c.data.data;
    items.value = i.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load menu'), 'error');
  } finally {
    loading.value = false;
  }
}

async function loadStarter() {
  busy.value = true;
  try {
    showToast((await restaurantApi.addStarterMenu()).data.message, 'success');
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

// ---------------- Categories
function resetCat() {
  catForm.value = { name: '', name_ur: '', color: '#059669' };
}
function editCat(c: MenuCategory) {
  catForm.value = { id: c.id, name: c.name, name_ur: c.name_ur || '', color: c.color || '#059669' };
}
async function saveCategory() {
  busy.value = true;
  try {
    const { id, ...data } = catForm.value;
    if (id) await restaurantApi.updateCategory(id, data);
    else await restaurantApi.createCategory({ ...data, sort_order: categories.value.length });
    resetCat();
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}
async function deleteCat(c: MenuCategory) {
  if (!window.confirm(`Delete category "${c.name}"?`)) return;
  try {
    await restaurantApi.deleteCategory(c.id);
    if (filterCat.value === c.id) filterCat.value = null;
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

// ---------------- Items
function openItem(it?: MenuItem) {
  photo.value = null;
  itemForm.value = it
    ? {
        id: it.id, name: it.name, name_ur: it.name_ur || '', category_id: it.category_id, unit: it.unit,
        price: Number(it.price), cost_price: it.cost_price != null ? Number(it.cost_price) : null,
        allow_decimal_qty: it.allow_decimal_qty, is_available: it.is_available, image_url: mediaUrl(it.image_url),
      }
    : emptyItem();
  showItem.value = true;
}

async function saveItem() {
  busy.value = true;
  try {
    const { id, image_url, ...data } = itemForm.value;
    const payload: any = { ...data, unit: data.unit || 'plate', cost_price: data.cost_price === null || (data.cost_price as any) === '' ? null : data.cost_price };
    const saved: MenuItem = (id ? await restaurantApi.updateItem(id, payload) : await restaurantApi.createItem(payload)).data.data;
    if (photo.value) {
      await restaurantApi.uploadItemImage(saved.id, photo.value).catch((e) => showToast(apiError(e, 'Item saved, but the photo upload failed'), 'warning'));
    }
    showToast('Item saved', 'success');
    showItem.value = false;
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function toggle(it: MenuItem) {
  try {
    it.is_available = (await restaurantApi.toggleItem(it.id)).data.data.is_available;
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function bulkAvailability(available: boolean) {
  const list = selectedRows.value.filter((i) => i.is_available !== available);
  try {
    for (const it of list) it.is_available = (await restaurantApi.toggleItem(it.id)).data.data.is_available;
    showToast(`${list.length} item(s) marked ${available ? 'available' : 'sold out'}`, 'success');
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function deleteItems(list: MenuItem[]) {
  if (!list.length || !window.confirm(`Delete ${list.length} item(s)? Old bills keep their own copy of the name and price.`)) return;
  try {
    for (const it of list) await restaurantApi.deleteItem(it.id);
    selectedIds.value = [];
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}
function bulkDelete() {
  deleteItems(selectedRows.value);
}

// ---------------- Recipes (Inventory module)
const recipeFor = ref<MenuItem | null>(null);
const recipeLines = ref<Array<{ product_id: number; quantity: number }>>([]);
const stockItems = ref<StockItem[]>([]);
const stockUnit = (id: number) => stockItems.value.find((s) => s.id === id)?.unit || '';
const lineCost = (l: { product_id: number; quantity: number }) =>
  (Number(l.quantity) || 0) * (stockItems.value.find((s) => s.id === l.product_id)?.avg_cost || 0);
const recipeCost = computed(() => Math.round(recipeLines.value.reduce((sum, l) => sum + lineCost(l), 0) * 100) / 100);
const recipeMargin = computed(() => {
  const p = Number(recipeFor.value?.price) || 0;
  return p > 0 ? Math.round(((p - recipeCost.value) / p) * 100) : 0;
});

async function openRecipe(it: MenuItem) {
  recipeFor.value = it;
  recipeLines.value = [];
  try {
    const [s, r] = await Promise.all([inventoryApi.items(), inventoryApi.recipe('restaurant_menu_item', it.id)]);
    stockItems.value = s.data.data.items;
    recipeLines.value = r.data.data.lines.map((l: any) => ({ product_id: l.product_id, quantity: Number(l.quantity) }));
    if (!recipeLines.value.length) recipeLines.value.push({ product_id: 0, quantity: 0 });
  } catch (e) {
    showToast(apiError(e, 'Could not load recipe'), 'error');
  }
}

async function saveRecipe() {
  if (!recipeFor.value) return;
  busy.value = true;
  try {
    const lines = recipeLines.value.filter((l) => l.product_id && Number(l.quantity) > 0);
    await inventoryApi.saveRecipe('restaurant_menu_item', recipeFor.value.id, lines);
    showToast('Recipe saved', 'success');
    recipeFor.value = null;
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>

<style scoped>
.dot { display: inline-block; width: 8px; height: 8px; border-radius: 999px; margin-right: 5px; vertical-align: middle; }
</style>
