<template>
  <div class="cart-table-container">
    <div class="table-wrapper" :class="{ 'empty-state': items.length === 0 }">
      <table class="cart-table">
        <!-- Header - Fixed -->
        <thead>
          <tr>
            <th class="col-product">Product</th>
            <th class="col-category">Category</th>
            <th v-if="shopType === 'auto-parts'" class="col-brand">Brand</th>
            
            <!-- For Fodder: Unit 1 (dynamic per product) -->
            <th v-if="shopType !== 'auto-parts'" class="col-unit1">Unit 1</th>
            
            <!-- For Fodder: Unit 2 (always KG) -->
            <th v-if="shopType !== 'auto-parts'" class="col-unit2">KG</th>
            
            <!-- For Fodder: Unit Selector (per product) -->
            <th v-if="shopType !== 'auto-parts'" class="col-unit-selector">Unit</th>
            
            <!-- Qty column -->
            <th class="col-qty">Qty</th>
            <th class="col-cost">Cost</th>
            <th class="col-total">Total</th>
            <th class="col-sale">Sale</th>
            <th v-if="shopType === 'auto-parts'" class="col-location">Location</th>
            <th class="col-actions"></th>
          </tr>
        </thead>

        <!-- Body -->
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

            <!-- Unit 1 - Dynamic per product -->
            <td v-if="shopType !== 'auto-parts'" class="col-unit1 input-cell">
              <input
                :value="item.quantity_1 || ''"
                type="number"
                class="cart-input cart-input-medium"
                min="0"
                step="1"
                @input="updateUnit1(item, $event, index)"
                placeholder="0"
              />
              <span class="unit-label">{{ getItemUnit1Label(item) }}</span>
            </td>

            <!-- Unit 2 - Always KG -->
            <td v-if="shopType !== 'auto-parts'" class="col-unit2 input-cell">
              <input
                :value="item.quantity_2 || ''"
                type="number"
                class="cart-input cart-input-medium"
                min="0"
                step="1"
                @input="updateUnit2(item, $event, index)"
                placeholder="0"
              />
              <span class="unit-label">KG</span>
            </td>

            <!-- Unit Selector - Per Product -->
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

            <!-- Qty based on selected unit -->
            <td class="col-qty input-cell">
              <input
                :value="getDisplayQuantity(item) || ''"
                type="number"
                class="cart-input"
                min="0"
                step="1"
                @input="updateQuantity(item, $event, index)"
                placeholder="0"
              />
            </td>

            <!-- Cost Price (per unit/kg) -->
            <td class="col-cost input-cell">
              <input
                :value="item.cost_price || 0"
                type="number"
                class="cart-input"
                min="0"
                step="0.01"
                @input="updateCost(item, $event, index)"
              />
            </td>

            <!-- Total - FIXED: Shows correct total based on selected unit -->
            <td class="col-total input-cell">
              <input
                :value="calculateItemTotal(item)"
                type="number"
                class="cart-input"
                min="0"
                step="0.01"
                readonly
              />
            </td>

            <!-- Sale Price -->
            <td class="col-sale input-cell">
              <input
                :value="item.sale_price || 0"
                type="number"
                class="cart-input"
                min="0"
                step="0.01"
                @input="updateSale(item, $event, index)"
              />
            </td>

            <!-- Location (Auto Parts only) -->
            <td v-if="shopType === 'auto-parts'" class="col-location">
              <button
                class="btn-location"
                :class="{ 'has-location': hasLocationAllocation(item) }"
                @click="openLocationModal(item, index)"
              >
                {{ getLocationLabel(item) }}
              </button>
            </td>

            <!-- Actions -->
            <td class="col-actions">
              <button class="btn-remove" @click="removeItem(index)">×</button>
            </td>
          </tr>
        </tbody>

        <!-- Footer -->
        <tfoot v-if="items.length > 0">
          <tr class="total-row">
            <td class="total-label"><strong>Total</strong></td>
            <td class="total-category"></td>
            <td v-if="shopType === 'auto-parts'" class="total-brand"></td>
            <td v-if="shopType !== 'auto-parts'" class="total-unit1">
              <strong>{{ formatNumber(totalQuantity1) }}</strong>
            </td>
            <td v-if="shopType !== 'auto-parts'" class="total-unit2">
              <strong>{{ formatNumber(totalQuantity2) }}</strong>
            </td>
            <td v-if="shopType !== 'auto-parts'" class="total-unit-selector"></td>
            <td class="total-qty"><strong>{{ formatNumber(totalDisplayQuantity) }}</strong></td>
            <td class="total-cost"></td>
            <td class="total-total"><strong>Rs {{ formatNumber(totalLineTotal) }}</strong></td>
            <td class="total-sale"></td>
            <td v-if="shopType === 'auto-parts'" class="total-location"></td>
            <td class="total-actions"></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Location Modal (Auto Parts only) - FIXED -->
    <AppModal
      v-if="shopType === 'auto-parts'"
      v-model="showLocationModal"
      title="Assign Locations"
      size="md"
      @close="closeLocationModal"
    >
      <template #body>
        <div class="location-modal-body">
          <div class="location-product-info">
            <span><strong>{{ locationProduct?.product?.name }}</strong></span>
            <span>Total: {{ locationProduct?.quantity || 0 }}</span>
          </div>

          <div class="location-table-wrapper">
            <table class="location-table">
              <thead>
                <tr>
                  <th>Location</th>
                  <th>Allocate</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="loc in locationAllocations" :key="loc.location_id">
                  <td>{{ loc.location_name }}</td>
                  <td>
                    <input
                      v-model.number="loc.allocated_quantity"
                      type="number"
                      class="location-input"
                      min="0"
                      :max="remainingQuantityForLocation(loc)"
                      step="1"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="location-summary">
            <span>Allocated: <strong>{{ totalAllocated }}</strong> / {{ locationProduct?.quantity || 0 }}</span>
            <span :class="{ 'text-green': totalAllocated === (locationProduct?.quantity || 0) }">
              {{ totalAllocated === (locationProduct?.quantity || 0) ? 'Complete' : 'Incomplete' }}
            </span>
          </div>
        </div>
      </template>

      <template #footer>
        <button class="btn-cancel" @click="closeLocationModal">Cancel</button>
        <button
          class="btn-save"
          :disabled="totalAllocated !== (locationProduct?.quantity || 0)"
          @click="saveLocationAllocations"
        >
          Apply
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import api from '@/api';

// ============================================================
// TYPES
// ============================================================
interface CartItem {
  product_id: number;
  product?: any;
  quantity: number;
  quantity_1?: number;
  quantity_2?: number;
  unit_1?: string;
  unit_2?: string;
  cost_price: number;
  sale_price: number;
  line_total: number;
  allocations?: LocationAllocation[];
  location_id?: number | null;
  selectedUnit?: 'kg' | 'unit1';
}

interface LocationAllocation {
  location_id: number;
  location_name: string;
  allocated_quantity: number;
}

// ============================================================
// PROPS
// ============================================================
const props = defineProps<{
  items: CartItem[];
  shopType?: string;
}>();

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'update', item: CartItem, index: number): void;
  (e: 'remove', index: number): void;
}>();

// ============================================================
// STORES
// ============================================================
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const shopType = ref(props.shopType || shopStore.currentShopType || 'auto-parts');
const locations = ref<any[]>([]);

const showLocationModal = ref(false);
const locationProduct = ref<CartItem | null>(null);
const locationProductIndex = ref(-1);
const locationAllocations = ref<LocationAllocation[]>([]);

// ============================================================
// COMPUTED - UNIT HELPERS (Per Product)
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
  const saved = localStorage.getItem(`purchase_product_unit_${item.product_id}`);
  if (saved === 'kg' || saved === 'unit1') {
    return saved;
  }
  return 'kg';
};

// Get quantity based on item's selected unit
const getDisplayQuantity = (item: CartItem) => {
  if (shopType.value === 'auto-parts') {
    return item.quantity || 0;
  }
  const unit = getItemSelectedUnit(item);
  return unit === 'kg' 
    ? (item.quantity_2 || 0) 
    : (item.quantity_1 || 0);
};

// ============================================================
// COMPUTED - TOTALS
// ============================================================

const getColspan = () => {
  let count = 9;
  if (shopType.value === 'auto-parts') count += 2;
  else count += 3;
  return count;
};

const totalQuantity1 = computed(() => {
  return props.items.reduce((sum, item) => sum + (item.quantity_1 || 0), 0);
});

const totalQuantity2 = computed(() => {
  return props.items.reduce((sum, item) => sum + (item.quantity_2 || 0), 0);
});

const totalDisplayQuantity = computed(() => {
  return props.items.reduce((sum, item) => sum + getDisplayQuantity(item), 0);
});

// ✅ FIXED: Total calculation based on selected unit
const totalLineTotal = computed(() => {
  return props.items.reduce((sum, item) => {
    const qty = getDisplayQuantity(item);
    const cost = item.cost_price || 0;
    return sum + (qty * cost);
  }, 0);
});

const totalAllocated = computed(() => {
  return locationAllocations.value.reduce((sum, loc) => sum + (loc.allocated_quantity || 0), 0);
});

// ============================================================
// METHODS - PRODUCT HELPERS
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
  return Math.round(value || 0).toLocaleString();
}

// ✅ FIXED: Calculate item total based on selected unit
function calculateItemTotal(item: CartItem): number {
  const qty = getDisplayQuantity(item);
  const cost = item.cost_price || 0;
  return Number((qty * cost).toFixed(2));
}

// ============================================================
// METHODS - UNIT CHANGE (Per Product)
// ============================================================

function onItemUnitChange(item: CartItem, index: number, event: Event) {
  const target = event.target as HTMLSelectElement;
  const value = target.value as 'kg' | 'unit1';
  
  // Save preference to localStorage
  localStorage.setItem(`purchase_product_unit_${item.product_id}`, value);
  
  // ✅ Update item with new selected unit
  const updatedItem = { ...item, selectedUnit: value };
  
  // ✅ Recalculate total immediately
  const qty = getDisplayQuantity(updatedItem);
  const costPrice = updatedItem.cost_price || 0;
  updatedItem.line_total = Number((qty * costPrice).toFixed(2));
  
  emit('update', updatedItem, index);
}

// ============================================================
// METHODS - UPDATE FUNCTIONS
// ============================================================

// Update Unit 1
function updateUnit1(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const updatedItem = { ...item, quantity_1: value };
  
  // ✅ Only update total if Unit 1 is selected
  if (getItemSelectedUnit(item) === 'unit1') {
    const costPrice = updatedItem.cost_price || 0;
    updatedItem.line_total = Number((value * costPrice).toFixed(2));
  }
  
  emit('update', updatedItem, index);
}

// Update Unit 2
function updateUnit2(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const updatedItem = { ...item, quantity_2: value };
  
  // ✅ Only update total if KG is selected
  if (getItemSelectedUnit(item) === 'kg') {
    const costPrice = updatedItem.cost_price || 0;
    updatedItem.line_total = Number((value * costPrice).toFixed(2));
  }
  
  emit('update', updatedItem, index);
}

// Update Quantity
function updateQuantity(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const updatedItem = { ...item };

  if (shopType.value === 'auto-parts') {
    updatedItem.quantity = value;
  } else {
    const unit = getItemSelectedUnit(item);
    if (unit === 'kg') {
      updatedItem.quantity_2 = value;
    } else {
      updatedItem.quantity_1 = value;
    }
  }

  const qty = getDisplayQuantity(updatedItem);
  const costPrice = updatedItem.cost_price || 0;
  updatedItem.line_total = Number((qty * costPrice).toFixed(2));
  emit('update', updatedItem, index);
}

function updateCost(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const qty = getDisplayQuantity(item);
  const lineTotal = value * qty;

  const updatedItem = {
    ...item,
    cost_price: Number(value.toFixed(2)),
    line_total: Number(lineTotal.toFixed(2)),
  };
  emit('update', updatedItem, index);
}

function updateTotal(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const qty = getDisplayQuantity(item);
  const costPrice = qty > 0 ? value / qty : 0;

  const updatedItem = {
    ...item,
    cost_price: Number(costPrice.toFixed(2)),
    line_total: Number(value.toFixed(2)),
  };
  emit('update', updatedItem, index);
}

function updateSale(item: CartItem, event: Event, index: number) {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value) || 0;
  const updatedItem = { ...item, sale_price: Number(value.toFixed(2)) };
  emit('update', updatedItem, index);
}

function removeItem(index: number) {
  emit('remove', index);
}

// ============================================================
// METHODS - LOCATION (FIXED)
// ============================================================

function hasLocationAllocation(item: CartItem): boolean {
  return !!(item.allocations && item.allocations.length > 0) || !!item.location_id;
}

function getLocationLabel(item: CartItem): string {
  // Check location_id first
  if (item.location_id) {
    const loc = locations.value.find(l => l.id === item.location_id);
    return loc?.name || 'Location ' + item.location_id;
  }
  
  if (!item.allocations || item.allocations.length === 0) {
    return 'Assign';
  }
  
  // Show all locations with quantities
  return item.allocations
    .filter(loc => loc.allocated_quantity > 0)
    .map(loc => loc.location_name)
    .join(', ');
}

function remainingQuantityForLocation(loc: LocationAllocation): number {
  const productQty = locationProduct.value?.quantity || 0;
  const otherAllocated = locationAllocations.value
    .filter(l => l.location_id !== loc.location_id)
    .reduce((sum, l) => sum + (l.allocated_quantity || 0), 0);
  return Math.max(0, productQty - otherAllocated);
}

// ✅ FIXED: Opens modal with correct location data
async function openLocationModal(item: CartItem, index: number) {
  if (shopType.value !== 'auto-parts') return;

  locationProduct.value = item;
  locationProductIndex.value = index;

  if (locations.value.length === 0) {
    await loadLocations();
  }

  // ✅ Pre-fill from existing allocations (preserve user's choice)
  if (item.allocations && item.allocations.length > 0) {
    // ✅ Make a deep copy to avoid mutating original
    locationAllocations.value = JSON.parse(JSON.stringify(item.allocations));
    showLocationModal.value = true;
    return;
  }
  
  // ✅ If location_id exists but no allocations, create from location_id
  if (item.location_id) {
    const existingLoc = locations.value.find(l => l.id === item.location_id);
    if (existingLoc) {
      locationAllocations.value = locations.value.map(loc => ({
        location_id: loc.id,
        location_name: loc.name,
        allocated_quantity: loc.id === item.location_id ? item.quantity : 0,
      }));
      showLocationModal.value = true;
      return;
    }
  }

  // ✅ Default: assign to first location
  if (locations.value.length > 0) {
    locationAllocations.value = locations.value.map((loc, idx) => ({
      location_id: loc.id,
      location_name: loc.name,
      allocated_quantity: idx === 0 ? (item.quantity || 0) : 0,
    }));
  } else {
    locationAllocations.value = [];
  }

  showLocationModal.value = true;
}

function closeLocationModal() {
  showLocationModal.value = false;
  locationProduct.value = null;
  locationProductIndex.value = -1;
  locationAllocations.value = [];
}

// ✅ FIXED: Saves location correctly without resetting to first location
function saveLocationAllocations() {
  if (!locationProduct.value || locationProductIndex.value === -1) return;

  const total = totalAllocated.value;
  const required = locationProduct.value.quantity || 0;

  if (total !== required) {
    showToast(`Please allocate all ${required} units`, 'warning');
    return;
  }

  // ✅ Preserve the allocations as the user set them
  const allocations = locationAllocations.value
    .filter(loc => loc.allocated_quantity > 0)
    .map(loc => ({
      location_id: loc.location_id,
      location_name: loc.location_name,
      allocated_quantity: loc.allocated_quantity,
    }));

  const item = locationProduct.value;
  
  // ✅ Store allocations exactly as user configured
  item.allocations = allocations;
  
  // ✅ Set location_id to first allocation (for quick display)
  if (allocations.length > 0) {
    item.location_id = allocations[0].location_id;
  } else {
    item.location_id = null;
  }

  emit('update', item, locationProductIndex.value);
  closeLocationModal();
  showToast('Location assigned successfully', 'success');
}

async function loadLocations() {
  try {
    const response = await api.get('/locations', {
      params: { active_only: true, limit: 100 },
    });
    if (response.data.success) {
      locations.value = response.data.data?.data || response.data.data || [];
    }
  } catch (error) {
    console.error('Failed to load locations:', error);
  }
}

// ============================================================
// WATCHERS
// ============================================================

watch(() => props.items, () => {
  if (shopType.value === 'auto-parts' && props.items.length > 0) {
    loadLocations();
  }
}, { deep: true });

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  if (shopType.value === 'auto-parts') {
    loadLocations();
  }
});

defineExpose({ refresh: loadLocations });
</script>

<style scoped>

.cart-input-medium {
  width: 80px;
  min-width: 60px;
}

.btn-location {
  padding: 2px 8px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 11px;
  cursor: pointer;
  width: 100%;
  height: 26px;
  text-align: center;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.btn-location:hover {
  background: #ecfdf5;
  border-color: #059669;
}

.btn-location.has-location {
  background: #ecfdf5;
  border-color: #059669;
  color: #059669;
}

/* Total column readonly styling */
.col-total input[readonly] {
  background: #f9fafb;
  color: #1f2937;
  font-weight: 600;
}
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
  max-height: 350px;
}

.cart-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
  min-width: 750px;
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
  padding: 6px 8px;
  text-align: left;
  font-size: 11px;
  font-weight: 600;
  color: #4b5563;
  text-transform: uppercase;
  white-space: nowrap;
  background: #f9fafb;
}

.col-product { min-width: 140px; }
.col-category { min-width: 80px; }
.col-brand { min-width: 80px; }
.col-unit1 { min-width: 70px; }
.col-unit-selector { min-width: 80px; }
.col-qty { min-width: 50px; width: 60px; }
.col-cost { min-width: 80px; width: 90px; }
.col-total { min-width: 80px; width: 90px; }
.col-sale { min-width: 80px; width: 90px; }
.col-location { min-width: 100px; }
.col-actions { width: 30px; text-align: center; }

.cart-row {
  border-bottom: 1px solid #f3f4f6;
}

.cart-row:hover {
  background: #fafafa;
}

.cart-row td {
  padding: 4px 8px;
  vertical-align: middle;
}

.input-cell {
  vertical-align: top !important;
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
  font-size: 12px;
  display: block;
}

.product-vehicle {
  font-size: 10px;
  color: #6b7280;
  display: block;
}

.cart-input {
  width: 100%;
  padding: 2px 4px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 12px;
  text-align: center;
  background: white;
  height: 28px;
}

.cart-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.cart-input-small {
  width: 60px;
}

.unit-label {
  display: block;
  font-size: 9px;
  color: #6b7280;
  text-align: center;
  margin-top: 1px;
  height: 12px;
  line-height: 12px;
}

.unit-label-spacer {
  visibility: hidden;
}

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

.unit-selector-display {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4px 8px;
}

.selected-unit-label {
  font-size: 13px;
  font-weight: 600;
  color: #059669;
  background: #ecfdf5;
  padding: 2px 12px;
  border-radius: 4px;
  border: 1px solid #d1fae5;
}

.btn-location {
  padding: 2px 8px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 11px;
  cursor: pointer;
  width: 100%;
  height: 26px;
  text-align: center;
}

.btn-location:hover {
  background: #ecfdf5;
  border-color: #059669;
}

.btn-location.has-location {
  background: #ecfdf5;
  border-color: #059669;
  color: #059669;
}

.btn-remove {
  padding: 0 6px;
  background: #fee2e2;
  border: none;
  border-radius: 3px;
  color: #dc2626;
  cursor: pointer;
  font-size: 14px;
  height: 24px;
  width: 24px;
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
  padding: 6px 8px;
  font-size: 12px;
}

.total-qty,
.total-total {
  text-align: center;
}

/* Location Modal */
.location-modal-body {
  padding: 4px 0;
}

.location-product-info {
  display: flex;
  justify-content: space-between;
  padding: 6px 10px;
  background: #f0fdf4;
  border-radius: 4px;
  margin-bottom: 10px;
  font-size: 13px;
}

.location-table-wrapper {
  max-height: 200px;
  overflow: auto;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
}

.location-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.location-table thead {
  background: #f9fafb;
  position: sticky;
  top: 0;
}

.location-table th {
  padding: 4px 8px;
  text-align: left;
  font-size: 11px;
  font-weight: 600;
  color: #4b5563;
}

.location-table td {
  padding: 4px 8px;
  border-bottom: 1px solid #f3f4f6;
}

.location-input {
  width: 70px;
  padding: 2px 4px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 12px;
  text-align: center;
}

.location-input:focus {
  outline: none;
  border-color: #059669;
}

.location-summary {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  margin-top: 8px;
  border-top: 1px solid #e5e7eb;
  font-size: 13px;
}

.text-green {
  color: #059669;
}

.btn-cancel {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}

.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 6px 20px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}

.btn-save:hover:not(:disabled) {
  background: #047857;
}

.btn-save:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 600px) {
  .cart-table {
    font-size: 11px;
    min-width: 600px;
  }

  .col-product {
    min-width: 100px;
  }

  .col-location {
    min-width: 80px;
  }
}
</style>