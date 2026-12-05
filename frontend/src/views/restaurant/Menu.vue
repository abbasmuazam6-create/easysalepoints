<template>
  <div class="p-4 space-y-4">
    <!-- Empty-menu helper -->
    <div v-if="!loading && !categories.length" class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="font-semibold text-amber-900">Your menu is empty</div>
        <div class="text-sm text-amber-800">Start from a sample BBQ &amp; karahi menu (every item and price is editable), or add your own categories below.</div>
      </div>
      <button class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 disabled:opacity-50" :disabled="busy" @click="loadStarter">
        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Load starter menu
      </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-4">
      <!-- ============ CATEGORIES ============ -->
      <div class="bg-white rounded-xl border border-gray-200 p-3 space-y-3 h-fit">
        <div class="font-semibold text-gray-800">Categories</div>
        <form class="space-y-2" @submit.prevent="saveCategory">
          <input v-model="catForm.name" placeholder="Name (e.g. BBQ)" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" required />
          <input v-model="catForm.name_ur" placeholder="Urdu name (optional)" dir="rtl" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" />
          <div class="flex gap-2">
            <input v-model="catForm.color" type="color" class="h-9 w-12 rounded border border-gray-200" title="Tile colour" />
            <button class="flex-1 py-2 rounded-lg bg-gray-900 text-white text-sm" :disabled="busy">{{ catForm.id ? 'Update' : 'Add category' }}</button>
            <button v-if="catForm.id" type="button" class="px-3 rounded-lg border border-gray-200 text-sm" @click="resetCat">Cancel</button>
          </div>
        </form>
        <div class="divide-y divide-gray-100">
          <div
            class="flex items-center justify-between py-2 px-2 rounded cursor-pointer"
            :class="filterCat === null ? 'bg-gray-100' : 'hover:bg-gray-50'"
            @click="filterCat = null"
          >
            <span class="text-sm font-medium">All items</span><span class="text-xs text-gray-500">{{ items.length }}</span>
          </div>
          <div
            v-for="c in categories"
            :key="c.id"
            class="flex items-center gap-2 py-2 px-2 rounded cursor-pointer group"
            :class="filterCat === c.id ? 'bg-gray-100' : 'hover:bg-gray-50'"
            @click="filterCat = c.id"
          >
            <span class="w-3 h-3 rounded-full shrink-0" :style="{ background: c.color || '#9CA3AF' }"></span>
            <span class="flex-1 text-sm">{{ c.name }} <span v-if="c.name_ur" class="text-gray-400" dir="rtl">{{ c.name_ur }}</span></span>
            <span class="text-xs text-gray-500">{{ c.items_count }}</span>
            <button class="text-xs text-gray-400 hover:text-gray-800 opacity-0 group-hover:opacity-100" @click.stop="editCat(c)"><i class="fa-solid fa-pen"></i></button>
            <button class="text-xs text-gray-400 hover:text-red-600 opacity-0 group-hover:opacity-100" @click.stop="deleteCat(c)"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
      </div>

      <!-- ============ ITEMS ============ -->
      <div class="bg-white rounded-xl border border-gray-200">
        <div class="p-3 flex flex-wrap items-center gap-2 border-b border-gray-100">
          <input v-model="search" placeholder="Search items..." class="flex-1 min-w-[180px] px-3 py-2 border border-gray-200 rounded-lg text-sm" />
          <button class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700" @click="openItem()">
            <i class="fa-solid fa-plus mr-1"></i>Add item
          </button>
        </div>
        <table class="w-full text-sm">
          <thead class="bg-gray-50 text-xs uppercase text-gray-500">
            <tr>
              <th class="text-left px-3 py-2">Item</th>
              <th class="text-left px-3 py-2">Category</th>
              <th class="text-right px-3 py-2">Price</th>
              <th class="text-right px-3 py-2">Cost</th>
              <th class="text-right px-3 py-2">Margin</th>
              <th class="text-center px-3 py-2">Available</th>
              <th class="text-right px-3 py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="text-center py-10 text-gray-400">Loading...</td></tr>
            <tr v-else-if="!shownItems.length"><td colspan="7" class="text-center py-10 text-gray-400">No items</td></tr>
            <tr v-for="it in shownItems" :key="it.id" class="border-t border-gray-100 hover:bg-gray-50">
              <td class="px-3 py-2">
                <div class="flex items-center gap-2">
                  <div class="w-10 h-10 rounded-lg overflow-hidden bg-gray-100 shrink-0 flex items-center justify-center text-xs text-gray-400">
                    <img v-if="it.image_url" :src="mediaUrl(it.image_url) || ''" class="w-full h-full object-cover" />
                    <i v-else class="fa-solid fa-image"></i>
                  </div>
                  <div>
                    <div class="font-medium">{{ it.name }}</div>
                    <div class="text-xs text-gray-500"><span v-if="it.name_ur" dir="rtl">{{ it.name_ur }} · </span>per {{ it.unit }}<span v-if="it.allow_decimal_qty"> (by weight)</span></div>
                  </div>
                </div>
              </td>
              <td class="px-3 py-2 text-gray-600">{{ it.category?.name || '-' }}</td>
              <td class="px-3 py-2 text-right font-semibold">{{ fmt(it.price) }}</td>
              <td class="px-3 py-2 text-right text-gray-500">{{ it.cost_price != null ? fmt(it.cost_price) : '-' }}</td>
              <td class="px-3 py-2 text-right" :class="marginPct(it) < 30 ? 'text-red-600' : 'text-green-700'">{{ it.cost_price != null ? marginPct(it) + '%' : '-' }}</td>
              <td class="px-3 py-2 text-center">
                <button class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="it.is_available ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'" @click="toggle(it)">
                  {{ it.is_available ? 'Yes' : 'Sold out' }}
                </button>
              </td>
              <td class="px-3 py-2 text-right whitespace-nowrap">
                <button class="px-2 py-1 text-xs rounded border border-amber-200 text-amber-700 hover:bg-amber-50" title="Recipe (ingredients from stock)" @click="openRecipe(it)"><i class="fa-solid fa-mortar-pestle"></i></button>
                <button class="ml-1 px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" @click="openItem(it)"><i class="fa-solid fa-pen"></i></button>
                <button class="ml-1 px-2 py-1 text-xs rounded border border-red-200 text-red-600 hover:bg-red-50" @click="deleteItem(it)"><i class="fa-solid fa-trash"></i></button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ============ RECIPE MODAL ============ -->
    <div v-if="recipeFor" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="recipeFor = null">
      <div class="bg-white rounded-2xl w-full max-w-xl p-5 space-y-3 text-sm">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-bold">Recipe – {{ recipeFor.name }} <span class="text-sm font-normal text-gray-500">(per 1 {{ recipeFor.unit }})</span></h3>
          <button class="text-gray-400 hover:text-gray-700" @click="recipeFor = null"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p class="text-xs text-gray-500">Ingredients are deducted from stock when a bill is paid. The item's cost price is updated from this recipe.</p>
        <div v-if="!stockItems.length" class="p-3 rounded-lg bg-amber-50 text-amber-800">Add stock items first in Inventory › Stock Items.</div>
        <div v-for="(l, i) in recipeLines" :key="i" class="flex items-center gap-2">
          <select v-model="l.product_id" class="flex-1 px-2 py-1.5 border border-gray-200 rounded">
            <option :value="0">— Stock item —</option>
            <option v-for="s in stockItems" :key="s.id" :value="s.id">{{ s.name }} ({{ s.unit }})</option>
          </select>
          <input v-model.number="l.quantity" type="number" min="0" step="any" class="w-24 text-right px-2 py-1.5 border border-gray-200 rounded" />
          <span class="w-10 text-xs text-gray-500">{{ stockUnit(l.product_id) }}</span>
          <span class="w-24 text-right text-gray-600">{{ fmt(lineCost(l)) }}</span>
          <button class="text-gray-400 hover:text-red-600" @click="recipeLines.splice(i, 1)"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <button class="text-red-600 font-semibold" @click="recipeLines.push({ product_id: 0, quantity: 0 })"><i class="fa-solid fa-plus mr-1"></i>Add ingredient</button>
        <div class="flex justify-between items-center border-t border-gray-100 pt-3">
          <div>Food cost per {{ recipeFor.unit }}: <b>{{ fmt(recipeCost) }}</b>
            <span class="ml-2" :class="recipeMargin < 30 ? 'text-red-600' : 'text-green-700'">margin {{ recipeMargin }}%</span>
          </div>
          <button class="px-5 py-2 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="busy" @click="saveRecipe">Save recipe</button>
        </div>
      </div>
    </div>

    <!-- ============ ITEM MODAL ============ -->
    <div v-if="showItem" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="showItem = false">
      <form class="bg-white rounded-2xl w-full max-w-lg p-5 space-y-3" @submit.prevent="saveItem">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-bold">{{ itemForm.id ? 'Edit item' : 'Add item' }}</h3>
          <button type="button" class="text-gray-400 hover:text-gray-700" @click="showItem = false"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <label class="col-span-2 text-sm">Name *
            <input v-model="itemForm.name" required class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
          </label>
          <label class="col-span-2 text-sm">Urdu name
            <input v-model="itemForm.name_ur" dir="rtl" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
          </label>
          <label class="text-sm">Category
            <select v-model="itemForm.category_id" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg">
              <option :value="null">— None —</option>
              <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </label>
          <label class="text-sm">Sold per (unit)
            <input v-model="itemForm.unit" list="units" placeholder="plate" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            <datalist id="units"><option v-for="u in units" :key="u" :value="u" /></datalist>
          </label>
          <label class="text-sm">Sale price *
            <input v-model.number="itemForm.price" type="number" min="0" step="any" required class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
          </label>
          <label class="text-sm">Cost price (for profit)
            <input v-model.number="itemForm.cost_price" type="number" min="0" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
          </label>
          <label class="col-span-2 flex items-center gap-2 text-sm">
            <input v-model="itemForm.allow_decimal_qty" type="checkbox" /> Sold by weight (allow 0.5, 1.25 ... e.g. fish per kg)
          </label>
          <label class="col-span-2 flex items-center gap-2 text-sm">
            <input v-model="itemForm.is_available" type="checkbox" /> Available for sale
          </label>
          <label class="col-span-2 text-sm">Photo (JPG / PNG / WebP, up to 3 MB)
            <input type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="mt-1 w-full text-sm" @change="pickPhoto" />
          </label>
        </div>
        <button class="w-full py-2.5 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="busy">Save</button>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { restaurantApi, mediaUrl, money, apiError, type MenuCategory, type MenuItem } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { inventoryApi, type StockItem } from '@/api/inventory';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const categories = ref<MenuCategory[]>([]);
const items = ref<MenuItem[]>([]);
const loading = ref(false);
const busy = ref(false);
const filterCat = ref<number | null>(null);
const search = ref('');
const units = ['plate', 'half', 'full', 'piece', 'kg', 'bottle', 'cup', 'glass', 'serving'];

const catForm = ref<{ id?: number; name: string; name_ur: string; color: string }>({ name: '', name_ur: '', color: '#DC2626' });

const showItem = ref(false);
const photo = ref<File | null>(null);
const emptyItem = () => ({
  id: undefined as number | undefined,
  name: '',
  name_ur: '',
  category_id: filterCat.value as number | null,
  unit: 'plate',
  price: null as number | null,
  cost_price: null as number | null,
  allow_decimal_qty: false,
  is_available: true,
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
    (!s || it.name.toLowerCase().includes(s) || (it.name_ur || '').includes(search.value.trim()))
  );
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
    const res = await restaurantApi.addStarterMenu();
    showToast(res.data.message, 'success');
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

function resetCat() {
  catForm.value = { name: '', name_ur: '', color: '#DC2626' };
}
function editCat(c: MenuCategory) {
  catForm.value = { id: c.id, name: c.name, name_ur: c.name_ur || '', color: c.color || '#DC2626' };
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

function openItem(it?: MenuItem) {
  photo.value = null;
  itemForm.value = it
    ? {
        id: it.id,
        name: it.name,
        name_ur: it.name_ur || '',
        category_id: it.category_id,
        unit: it.unit,
        price: Number(it.price),
        cost_price: it.cost_price != null ? Number(it.cost_price) : null,
        allow_decimal_qty: it.allow_decimal_qty,
        is_available: it.is_available,
      }
    : emptyItem();
  showItem.value = true;
}

function pickPhoto(e: Event) {
  const f = (e.target as HTMLInputElement).files?.[0] || null;
  if (f && f.size > 3 * 1024 * 1024) {
    showToast('Photo is larger than 3 MB', 'warning');
    (e.target as HTMLInputElement).value = '';
    return;
  }
  photo.value = f;
}

async function saveItem() {
  busy.value = true;
  try {
    const { id, ...data } = itemForm.value;
    const payload: any = { ...data, unit: data.unit || 'plate', cost_price: data.cost_price === null || (data.cost_price as any) === '' ? null : data.cost_price };
    const res = id ? await restaurantApi.updateItem(id, payload) : await restaurantApi.createItem(payload);
    const saved: MenuItem = res.data.data;
    if (photo.value) {
      try {
        await restaurantApi.uploadItemImage(saved.id, photo.value);
      } catch (e) {
        showToast(apiError(e, 'Item saved, but the photo upload failed'), 'warning');
      }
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
    const res = await restaurantApi.toggleItem(it.id);
    it.is_available = res.data.data.is_available;
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function deleteItem(it: MenuItem) {
  if (!window.confirm(`Delete "${it.name}"? Old bills keep their own copy of the name and price.`)) return;
  try {
    await restaurantApi.deleteItem(it.id);
    await load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

// ------------------------------------------------------------
// Recipes (Inventory module)
// ------------------------------------------------------------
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
