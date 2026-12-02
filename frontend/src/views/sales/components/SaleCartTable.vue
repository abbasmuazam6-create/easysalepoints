<template>
  <div class="cart-table-container">
    <div class="table-wrapper" :class="{ 'empty-state': items.length === 0 }">
      <table class="cart-table">
        <thead>
          <tr>
            <th class="col-product">Product</th>
            <th class="col-category">Category</th>
            <th v-if="shopType === 'auto-parts'" class="col-brand">Brand</th>
            
            <!-- ✅ Auto Parts: Qty Column -->
            <th v-if="shopType === 'auto-parts'" class="col-qty">Qty</th>
            
            <!-- For Fodder: Show Unit 1 (dynamic per product) -->
            <th v-if="shopType !== 'auto-parts'" class="col-unit1">Unit 1</th>
            
            <!-- For Fodder: Show Unit 2 (always KG) -->
            <th v-if="shopType !== 'auto-parts'" class="col-unit2">KG</th>
            
            <!-- For Fodder: Unit Selector (per product) -->
            <th v-if="shopType !== 'auto-parts'" class="col-unit-selector">Unit</th>
            
            <th class="col-price">{{ shopType === 'auto-parts' ? 'Price' : 'Price' }}</th>
<th v-if="showLocations" class="col-location">Location</th>
            <th class="col-total">Total</th>
            <th class="col-actions"></th>
          </tr>
        </thead>

        <tbody>
          <tr v-if="items.length === 0" class="empty-row">
            <td :colspan="getColspan()" class="empty-cell">
              Cart is empty
            </td>
          </tr>

          <tr
            v-else
            v-for="(item, index) in items"
            :key="item.product_id || index"
            class="cart-row"
          >
            <td class="col-product">
              <span class="product-name">{{ getProductName(item) }}</span>
              <span v-if="item.product?.vehicle" class="product-vehicle">{{ item.product.vehicle }}</span>
            </td>

            <td class="col-category">
              {{ getProductCategory(item) }}
            </td>

            <td v-if="shopType === 'auto-parts'" class="col-brand">
              {{ getProductBrand(item) }}
            </td>

            <!-- ✅ Auto Parts: Qty Input -->
            <td v-if="shopType === 'auto-parts'" class="col-qty input-cell">
              <input
                :value="item.quantity || 0"
                type="number"
                class="cart-input"
                min="0"
                step="1"
                @input="updateAutoQty(item, $event, index)"
                @blur="validateAutoQty(item, index)"
              />
              <span class="unit-label unit-label-spacer">&nbsp;</span>
            </td>

            <!-- Fodder: Unit 1 - Dynamic (Bags, Bales, etc.) -->
            <td v-if="shopType !== 'auto-parts'" class="col-unit1 input-cell">
              <input
                :value="item.quantity_1 || 0"
                type="number"
                class="cart-input cart-input-small"
                min="0"
                step="1"
                @input="updateUnit1(item, $event, index)"
                @blur="validateUnit1(item, index)"
              />
              <span class="unit-label">{{ getItemUnit1Label(item) }}</span>
            </td>

            <!-- Fodder: Unit 2 - Always KG -->
            <td v-if="shopType !== 'auto-parts'" class="col-unit2 input-cell">
              <input
                :value="item.quantity_2 || 0"
                type="number"
                class="cart-input cart-input-small"
                min="0"
                step="1"
                @input="updateUnit2(item, $event, index)"
                @blur="validateUnit2(item, index)"
              />
              <span class="unit-label">KG</span>
            </td>

            <!-- Fodder: Unit Selector - Per Product -->
            <td v-if="shopType !== 'auto-parts'" class="col-unit-selector input-cell">
              <div class="unit-selector-wrapper">
                <select 
                  :value="getItemSelectedUnit(item)" 
                  class="unit-selector"
                  @change="onItemUnitChange(item, index, $event)"
                >
                  <option value="kg">Per KG</option>
                  <option value="unit1">Per {{ getItemUnit1Label(item) }}</option>
                </select>
              </div>
            </td>

            <!-- Price -->
            <td class="col-price input-cell">
              <input
                :value="item.unit_price || 0"
                type="number"
                class="cart-input"
                min="0"
                step="0.01"
                @input="updatePrice(item, $event, index)"
              />
              <span class="unit-label unit-label-spacer">&nbsp;</span>
            </td>

            <!-- Location (Auto Parts only) -->
<td v-if="showLocations" class="col-location">
              <select
                v-model="item.location_id"
                class="location-select"
                @change="updateLocation(item, index)"
              >
                <option :value="null">Select Location</option>
                <option
                  v-for="loc in getLocationOptions(item.product_id)"
                  :key="loc.id"
                  :value="loc.id"
                >
                  {{ loc.name }} ({{ formatNumber(loc.available_qty) }} available)
                </option>
              </select>
            </td>

            <!-- Total -->
            <td class="col-total">
              Rs {{ formatNumber(item.line_total || 0) }}
            </td>

            <td class="col-actions">
              <button class="btn-remove" @click="removeItem(index)">×</button>
            </td>
          </tr>
        </tbody>

        <tfoot v-if="items.length > 0">
          <tr class="total-row">
            <td class="total-label"><strong>Total</strong></td>
            <td class="total-category"></td>
            <td v-if="shopType === 'auto-parts'" class="total-brand"></td>
            <td v-if="shopType === 'auto-parts'" class="total-qty">
              <strong>{{ totalAutoQty }}</strong>
            </td>
            <td v-if="shopType !== 'auto-parts'" class="total-unit1">
              <strong>{{ totalQuantity1 }}</strong>
            </td>
            <td v-if="shopType !== 'auto-parts'" class="total-unit2">
              <strong>{{ totalQuantity2 }}</strong>
            </td>
            <td v-if="shopType !== 'auto-parts'" class="total-unit-selector"></td>
            <td class="total-price"></td>
            <td v-if="showLocations" class="total-location"></td>
            <td class="total-grand"><strong>Rs {{ formatNumber(totalLineTotal) }}</strong></td>
            <td class="total-actions"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';

import api from '@/api';

interface CartItem {
  product_id: number;
  product?: any;
  quantity: number;
  quantity_1?: number;
  quantity_2?: number;
  unit_1?: string;
  unit_2?: string;
  unit_price: number;
  cost_price: number;
  line_total: number;
  location_id?: number | null;
  allocations?: any[];
  selectedUnit?: 'kg' | 'unit1';
}

const props = defineProps<{
  items: CartItem[];
  shopType?: string;
}>();

const emit = defineEmits<{
  (e: 'update', item: CartItem, index: number): void;
  (e: 'remove', index: number): void;
}>();

const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const shopType = ref(props.shopType || shopStore.currentShopType || 'auto-parts');
const showLocations = computed(() =>
    shopStore.useLocations && shopType.value !== 'feed-fodder'
);
const locations = ref<any[]>([]);
const isLoadingLocations = ref(false);
const locationStock = ref<Map<number, any>>(new Map());

// ============================================================
// UNIT HELPERS
// ============================================================

// Get Unit 1 label for a specific item
const getItemUnit1Label = (item: CartItem) => {
  return item.unit_1 || item.product?.unit_1 || 'Bags';
};

// Get item's selected unit (with localStorage fallback)
const getItemSelectedUnit = (item: CartItem): 'kg' | 'unit1' => {
  if (item.selectedUnit) {
    return item.selectedUnit;
  }
  const saved = localStorage.getItem(`product_unit_${item.product_id}`);
  if (saved === 'kg' || saved === 'unit1') {
    return saved;
  }
  return 'kg';
};

// Get quantity based on item's selected unit
const getItemDisplayQuantity = (item: CartItem) => {
  if (shopType.value === 'auto-parts') {
    return item.quantity || 0;
  }
  const unit = getItemSelectedUnit(item);
  return unit === 'kg' 
    ? (item.quantity_2 || 0) 
    : (item.quantity_1 || 0);
};

const getAvailableStockForUnit = (item: CartItem, unit: 'kg' | 'unit1'): number => {
  if (shopType.value === 'auto-parts') {
    return item.product?.stock_quantity || 0;
  }
  
  if (unit === 'kg') {
    return item.product?.stock_quantity_2 || 0;
  } else {
    return item.product?.stock_quantity_1 || 0;
  }
};
// Get quantity label for toast messages
const getQtyLabel = (item: CartItem) => {
  if (shopType.value === 'auto-parts') return 'units';
  const unit = getItemSelectedUnit(item);
  return unit === 'kg' ? 'KG' : getItemUnit1Label(item);
};

const getColspan = () => {
  let count = 5;                                       // Product, Category, Price, Total, Actions
  if (shopType.value === 'auto-parts') count += 2;     // Brand, Qty
  else count += 3;                                      // Unit1, Unit2, Unit-Selector
  if (showLocations.value) count += 1;                 // Location
  return count;
};

// ============================================================
// COMPUTED TOTALS
// ============================================================

const totalAutoQty = computed(() => {
  if (shopType.value === 'auto-parts') {
    return props.items.reduce((sum, item) => sum + (item.quantity || 0), 0);
  }
  return 0;
});

const totalQuantity1 = computed(() => {
  return props.items.reduce((sum, item) => sum + (item.quantity_1 || 0), 0);
});

const totalQuantity2 = computed(() => {
  return props.items.reduce((sum, item) => sum + (item.quantity_2 || 0), 0);
});

const totalLineTotal = computed(() => {
  return props.items.reduce((sum, item) => sum + (item.line_total || 0), 0);
});

// ============================================================
// ✅ FIXED: VALIDATION FUNCTIONS (Independent stock checks)
// ============================================================

// ✅ FIXED: Validate Unit 1 (Bags) - uses stock_quantity_1 directly
function validateUnit1(item: CartItem, index: number) {
  const value = item.quantity_1 || 0;
  const availableBags = getAvailableStockForUnit(item, 'unit1');
  
  if (value > availableBags && availableBags > 0) {
    showToast(`⚠️ Only ${availableBags} ${getItemUnit1Label(item)} available. Quantity reset.`, 'warning');
    const updatedItem = { ...item, quantity_1: availableBags };
    if (getItemSelectedUnit(item) === 'unit1') {
      const price = updatedItem.unit_price || 0;
      updatedItem.line_total = Number((availableBags * price).toFixed(2));
    }
    emit('update', updatedItem, index);
  }
}

// ✅ FIXED: Validate Unit 2 (KG) - uses stock_quantity_2 directly
function validateUnit2(item: CartItem, index: number) {
  const value = item.quantity_2 || 0;
  const availableKG = getAvailableStockForUnit(item, 'kg');
  
  if (value > availableKG && availableKG > 0) {
    showToast(`⚠️ Only ${Math.round(availableKG)} KG available. Quantity reset.`, 'warning');
    const updatedItem = { ...item, quantity_2: availableKG };
    if (getItemSelectedUnit(item) === 'kg') {
      const price = updatedItem.unit_price || 0;
      updatedItem.line_total = Number((availableKG * price).toFixed(2));
    }
    emit('update', updatedItem, index);
  }
}

function validateAutoQty(item: CartItem, index: number) {
  const value = item.quantity || 0;
  const availableStock = getAvailableStockForUnit(item, 'kg');
  
  if (value > availableStock && availableStock > 0) {
    showToast(`⚠️ Only ${Math.round(availableStock)} units available. Quantity reset.`, 'warning');
    const updatedItem = { ...item, quantity: availableStock };
    const price = updatedItem.unit_price || 0;
    updatedItem.line_total = Number((availableStock * price).toFixed(2));
    emit('update', updatedItem, index);
  }
}

// ============================================================
// ✅ FIXED: UPDATE FUNCTIONS (Independent stock checks)
// ============================================================

// ✅ FIXED: Update Unit 1 (Bags) - uses stock_quantity_1 directly
function updateUnit1(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  
  const availableBags = getAvailableStockForUnit(item, 'unit1');
  if (value > availableBags && availableBags > 0) {
    showToast(`⚠️ Only ${availableBags} ${getItemUnit1Label(item)} available in stock`, 'warning');
    return;
  }
  
  const updatedItem = { ...item, quantity_1: value };
  if (getItemSelectedUnit(item) === 'unit1') {
    const price = updatedItem.unit_price || 0;
    updatedItem.line_total = Number((value * price).toFixed(2));
  }
  emit('update', updatedItem, index);
}

// ✅ FIXED: Update Unit 2 (KG) - uses stock_quantity_2 directly
function updateUnit2(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  
  const availableKG = getAvailableStockForUnit(item, 'kg');
  if (value > availableKG && availableKG > 0) {
    showToast(`⚠️ Only ${Math.round(availableKG)} KG available in stock`, 'warning');
    return;
  }
  
  const updatedItem = { ...item, quantity_2: value };
  if (getItemSelectedUnit(item) === 'kg') {
    const price = updatedItem.unit_price || 0;
    updatedItem.line_total = Number((value * price).toFixed(2));
  }
  emit('update', updatedItem, index);
}

function updateAutoQty(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  
  const availableStock = getAvailableStockForUnit(item, 'kg');
  if (value > availableStock && availableStock > 0) {
    showToast(`⚠️ Only ${Math.round(availableStock)} units available in stock`, 'warning');
    return;
  }
  
  const updatedItem = { ...item, quantity: value };
  const price = updatedItem.unit_price || 0;
  updatedItem.line_total = Number((value * price).toFixed(2));
  emit('update', updatedItem, index);
}

function updatePrice(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const qty = getItemDisplayQuantity(item);
  const lineTotal = value * qty;

  const updatedItem = {
    ...item,
    unit_price: Number(value.toFixed(2)),
    line_total: Number(lineTotal.toFixed(2)),
  };
  emit('update', updatedItem, index);
}

// ============================================================
// UNIT CHANGE WITH LOCALSTORAGE PERSISTENCE
// ============================================================

function onItemUnitChange(item: CartItem, index: number, event: Event) {
  const target = event.target as HTMLSelectElement;
  const value = target.value as 'kg' | 'unit1';
  
  localStorage.setItem(`product_unit_${item.product_id}`, value);
  
  const updatedItem = { ...item, selectedUnit: value };
  const qty = getItemDisplayQuantity(updatedItem);
  const price = updatedItem.unit_price || 0;
  updatedItem.line_total = Number((qty * price).toFixed(2));
  emit('update', updatedItem, index);
}

// ============================================================
// OTHER FUNCTIONS
// ============================================================

function getProductName(item: CartItem): string {
  return item.product?.name || `Product #${item.product_id}`;
}

function getProductCategory(item: CartItem): string {
  return item.product?.category?.name || '-';
}

function getProductBrand(item: CartItem): string {
  return item.product?.brand?.name || '-';
}

function formatNumber(value: number): string {
  return Math.round(value || 0).toString();
}

function getLocationOptions(productId: number) {
  const stockData = locationStock.value.get(productId) || [];
  return stockData.filter((loc: any) => loc.available_qty > 0);
}

function updateLocation(item: CartItem, index: number) {
  emit('update', item, index);
}

function removeItem(index: number) {
  emit('remove', index);
}

// ============================================================
// LOCATION LOADING
// ============================================================

async function loadLocationsWithStock() {
   if (!showLocations.value) return;
  if (isLoadingLocations.value) return;
  isLoadingLocations.value = true;

  try {
    const locResponse = await api.get('/locations', {
      params: { active_only: true, limit: 100 },
    });

    if (locResponse.data.success) {
      const locData = locResponse.data.data?.data || locResponse.data.data || [];
      locations.value = locData;

      const productIds = props.items.map(item => item.product_id);
      const stockMap = new Map();

      productIds.forEach(id => {
        stockMap.set(id, []);
      });

      for (const productId of productIds) {
        try {
          const productResponse = await api.get(`/products/${productId}`);
          if (productResponse.data.success) {
            const product = productResponse.data.data;
            if (product.stock_by_location && product.stock_by_location.length > 0) {
              const productStock = stockMap.get(productId) || [];
              product.stock_by_location.forEach((stock: any) => {
                const location = locations.value.find((l: any) => l.id === stock.location_id);
                productStock.push({
                  id: stock.location_id,
                  name: location?.name || stock.location_name || 'Unknown',
                  available_qty: stock.quantity || 0,
                });
              });
              stockMap.set(productId, productStock);
            }
          }
        } catch (error) {
          console.warn(`Failed to load stock for product ${productId}:`, error);
        }
      }

      locationStock.value = stockMap;
    }
  } catch (error) {
    console.error('Failed to load locations:', error);
  } finally {
    isLoadingLocations.value = false;
  }
}

watch(() => props.items, () => {
  if (showLocations.value && props.items.length > 0) {   // was shopType === 'auto-parts'
    loadLocationsWithStock();
  }
}, { deep: true });

onMounted(() => {
  if (showLocations.value && props.items.length > 0) {   // was shopType === 'auto-parts'
    loadLocationsWithStock();
  }
});

defineExpose({ refresh: loadLocationsWithStock });
</script>

<style scoped>
.cart-table-container {
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  background: white;
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 150px;
}

.table-wrapper {
  overflow: auto;
  flex: 1;
  max-height: 400px;
}

.cart-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  font-size: 13px;
  min-width: 850px;
}

.cart-table thead {
  position: sticky;
  top: 0;
  z-index: 10;
}

.cart-table thead tr {
  background: #f9fafb;
  border-bottom: 2px solid #e5e7eb;
}

.cart-table thead th {
  padding: 8px 12px;
  text-align: left;
  font-size: 11px;
  font-weight: 600;
  color: #4b5563;
  text-transform: uppercase;
  white-space: nowrap;
  background: #f9fafb;
  overflow: hidden;
  text-overflow: ellipsis;
}

.col-product { width: 16%; }
.col-category { width: 10%; }
.col-brand { width: 9%; }
.col-unit1 { width: 9%; }
.col-unit2 { width: 9%; }
.col-unit-selector { width: 10%; }
.col-price { width: 12%; }
.col-location { width: 18%; }
.col-total { width: 12%; text-align: right; }
.col-actions { width: 5%; text-align: center; }

.unit-selector-wrapper {
  display: flex;
  align-items: center;
  justify-content: center;
}

.unit-selector {
  padding: 3px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  background: white;
  height: 28px;
  min-width: 100px;
  cursor: pointer;
  transition: all 0.2s;
  color: #1f2937;
  font-weight: 500;
}

.unit-selector:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.cart-row {
  border-bottom: 1px solid #f3f4f6;
}

.cart-row td {
  padding: 6px 10px;
  vertical-align: middle;
  overflow: hidden;
  text-overflow: ellipsis;
}

.input-cell {
  vertical-align: top !important;
}

.cart-row:hover {
  background: #fafafa;
}

.empty-row td {
  padding: 30px 20px;
  text-align: center;
  color: #9ca3af;
  font-size: 14px;
}

.product-name {
  font-weight: 500;
  color: #1f2937;
  font-size: 13px;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.product-vehicle {
  font-size: 11px;
  color: #6b7280;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cart-input {
  width: 100%;
  box-sizing: border-box;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  text-align: center;
  background: white;
  height: 32px;
}

.cart-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.cart-input-small {
  width: 100%;
}

.unit-label {
  display: block;
  font-size: 10px;
  color: #6b7280;
  text-align: center;
  margin-top: 1px;
  height: 12px;
  line-height: 12px;
}

.unit-label-spacer {
  visibility: hidden;
}

.location-select {
  width: 100%;
  box-sizing: border-box;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  background: white;
  height: 32px;
}

.location-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.btn-remove {
  padding: 0 8px;
  background: #fee2e2;
  border: none;
  border-radius: 4px;
  color: #dc2626;
  cursor: pointer;
  font-size: 16px;
  height: 28px;
  width: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
}

.btn-remove:hover {
  background: #fecaca;
}

.cart-table tfoot {
  position: sticky;
  bottom: 0;
  z-index: 10;
}

.total-row {
  background: #f0fdf4;
  border-top: 2px solid #d1fae5;
}

.total-row td {
  padding: 8px 12px;
  font-size: 13px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.total-qty,
.total-grand {
  text-align: center;
}

@media (max-width: 600px) {
  .cart-table {
    font-size: 11px;
    min-width: 650px;
  }

  .cart-input {
    font-size: 11px;
    padding: 2px 4px;
    height: 28px;
  }

  .location-select {
    font-size: 11px;
    padding: 2px 4px;
    height: 28px;
  }

  .unit-selector {
    font-size: 10px;
    min-width: 80px;
    height: 24px;
  }
}
</style>