<template>
  <div v-if="show" class="modal-overlay" @click.self="close">
    <div class="modal-content modal-lg">
      <!-- Header -->
      <div class="modal-header">
        <div>
          <h4>📍 Stock Distribution</h4>
          <p class="product-name">{{ product?.name || 'Product' }}</p>
        </div>
        <button class="modal-close" @click="close">×</button>
      </div>

      <!-- Summary Stats -->
      <div class="summary-stats">
        <div class="stat-item">
          <span class="stat-label">Total Stock</span>
          <span class="stat-value">{{ formatNumber(totalStock) }} units</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Average Cost</span>
          <span class="stat-value">Rs {{ formatPrice(averageCost) }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Total Value</span>
          <span class="stat-value">Rs {{ formatPrice(totalValue) }}</span>
        </div>
      </div>

      <!-- Locations Summary -->
      <div class="locations-summary">
        <h5>Locations Summary</h5>
        <table class="locations-table">
          <thead>
            <tr>
              <th class="text-center" style="width: 50px;">#</th>
              <th class="text-left">Location</th>
              <th class="text-center" style="width: 80px;">Qty</th>
              <th class="text-center" style="width: 80px;">% of Total</th>
              <th class="text-center" style="width: 130px;">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(loc, index) in allLocations" :key="loc.id">
              <td class="text-center">{{ index + 1 }}</td>
              <td class="text-left">
                <span class="location-name-clickable" @click="viewBatchesForLocation(loc.id)">
                  {{ loc.name }}
                  <span class="view-batches-hint">(view batches)</span>
                </span>
              </td>
              <td class="text-center">
                <span class="qty-badge" :class="{ 'zero-stock': getStock(loc.id) === 0 }">
                  {{ formatNumber(getStock(loc.id)) }}
                </span>
              </td>
              <td class="text-center">
                <span class="percentage-badge">
                  {{ getPercentage(loc.id) }}%
                </span>
              </td>
              <td class="text-center">
                <button
                  class="btn-transfer-action"
                  :class="{ 
                    'btn-source': selectedFrom === loc.id, 
                    'btn-destination': selectedTo === loc.id 
                  }"
                  @click="toggleLocationSelection(loc.id)"
                  :disabled="getStock(loc.id) <= 0 && !selectedFrom"
                >
                  {{ getSelectionLabel(loc.id) }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <!-- Detailed Batches Section -->
      <div v-if="selectedLocationForBatches" class="batches-section">
        <div class="batch-header">
          <span>📦 Detailed Batches - {{ getLocationName(selectedLocationForBatches) }}</span>
          <button class="btn-close-batch" @click="selectedLocationForBatches = null">×</button>
        </div>
        <table class="batches-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Quantity</th>
              <th>Cost Price</th>
              <th>Total Value</th>
              <th>Purchase #</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(batch, idx) in getBatchesForLocation(selectedLocationForBatches)" :key="batch.batch_id || idx">
              <td>{{ idx + 1 }}</td>
              <td>{{ formatNumber(batch.quantity) }}</td>
              <td>Rs {{ formatPrice(batch.cost_price) }}</td>
              <td>Rs {{ formatPrice(batch.quantity * batch.cost_price) }}</td>
              <td>{{ batch.purchase_reference || 'N/A' }}</td>
              <td>{{ batch.purchase_date || '-' }}</td>
            </tr>
            <tr v-if="getBatchesForLocation(selectedLocationForBatches).length === 0">
              <td colspan="6" class="text-center text-muted">No batches found for this location</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Transfer Form -->
      <div v-if="selectedFrom && selectedTo" class="transfer-section">
        <div class="transfer-info">
          <span class="transfer-label">Transfer:</span>
          <span class="transfer-path">
            {{ getLocationName(selectedFrom) }}
            <span class="arrow">→</span>
            {{ getLocationName(selectedTo) }}
          </span>
        </div>

        <div class="transfer-form">
          <div class="form-group">
            <label>Quantity</label>
            <input
              type="number"
              v-model.number="transferQty"
              class="form-control"
              :max="maxTransferQty"
              min="1"
              placeholder="Enter quantity"
            />
            <span class="form-hint">Available: {{ formatNumber(maxTransferQty) }} units</span>
          </div>

          <div class="form-group">
            <label>Reason</label>
            <input
              type="text"
              v-model="transferReason"
              class="form-control"
              placeholder="e.g., Stock transfer for sales floor"
            />
          </div>

<button
  class="btn-transfer"
  @click="executeTransfer"
  :disabled="!canTransfer"
>
  Transfer Stock
</button>
        </div>

        <button class="btn-clear" @click="clearSelection">Clear Selection</button>
      </div>

      <div v-else class="transfer-hint">
        <p>Click <strong>From</strong> on a location with stock, then click <strong>To</strong> on the destination location.</p>
        <p class="text-muted">Click on a location name to view detailed batches with cost prices.</p>
      </div>

      <div class="modal-actions">
        <button class="btn-close-modal" @click="close">Close</button>
      </div>
    </div>

    <!-- Confirmation Modal -->
    <ConfirmModal
      v-model="showConfirmModal"
      title="Confirm Stock Transfer"
      :message="confirmMessage"
      confirm-text="Transfer"
      cancel-text="Cancel"
      variant="primary"
      @confirm="executeTransfer"
      @cancel="cancelTransfer"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import { useProductStore } from '@/stores/product';
import { useLocationStore } from '@/stores/location';
import { useToastStore } from '@/stores/toast';

// ============================================================
// PROPS & EMITS
// ============================================================
const props = defineProps<{
  show: boolean;
  product: any;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'transferred'): void;
}>();

// ============================================================
// STORES
// ============================================================
const productStore = useProductStore();
const locationStore = useLocationStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const selectedFrom = ref<number | null>(null);
const selectedTo = ref<number | null>(null);
const selectedLocationForBatches = ref<number | null>(null);
const transferQty = ref<number>(1);
const transferReason = ref<string>('');
const showConfirmModal = ref(false);
const loading = ref(false);

// ============================================================
// COMPUTED - Locations
// ============================================================
const allLocations = computed(() => {
  return locationStore.locations || [];
});

// ============================================================
// METHODS - Stock Data (with null safety)
// ============================================================
function getStock(locationId: number): number {
  // ✅ Check if product and stock_by_location exist
  if (!props.product || !props.product.stock_by_location) return 0;
  const loc = props.product.stock_by_location.find((l: any) => l.location_id === locationId);
  return loc?.quantity || 0;
}

function getBatchesForLocation(locationId: number): any[] {
  // ✅ Check if product and stock_batches exist
  if (!props.product || !props.product.stock_batches) return [];
  return props.product.stock_batches.filter((b: any) => b.location_id === locationId);
}

function getAverageCostForLocation(locationId: number): number {
  const batches = getBatchesForLocation(locationId);
  if (batches.length === 0) return 0;
  const totalCost = batches.reduce((sum, b) => sum + (b.quantity * b.cost_price), 0);
  const totalQty = batches.reduce((sum, b) => sum + b.quantity, 0);
  return totalQty > 0 ? totalCost / totalQty : 0;
}

function getTotalValueForLocation(locationId: number): number {
  const batches = getBatchesForLocation(locationId);
  return batches.reduce((sum, b) => sum + (b.quantity * b.cost_price), 0);
}

function getPercentage(locationId: number): number {
  const stock = getStock(locationId);
  if (totalStock.value === 0) return 0;
  return Math.round((stock / totalStock.value) * 100);
}

function getLocationName(locationId: number | null): string {
  if (!locationId) return '';
  const loc = allLocations.value.find((l: any) => l.id === locationId);
  return loc?.name || 'Unknown';
}

// ============================================================
// COMPUTED - Summary
// ============================================================
const totalStock = computed(() => {
  // ✅ Check if product and stock_by_location exist
  if (!props.product || !props.product.stock_by_location) return 0;
  return props.product.stock_by_location.reduce((sum: number, loc: any) => sum + (loc.quantity || 0), 0);
});

const averageCost = computed(() => {
  // ✅ Check if product and stock_batches exist
  if (!props.product || !props.product.stock_batches) return 0;
  const batches = props.product.stock_batches;
  if (batches.length === 0) return 0;
  const totalCost = batches.reduce((sum: number, b: any) => sum + (b.quantity * b.cost_price), 0);
  const totalQty = batches.reduce((sum: number, b: any) => sum + b.quantity, 0);
  return totalQty > 0 ? totalCost / totalQty : 0;
});

const totalValue = computed(() => {
  // ✅ Check if product and stock_batches exist
  if (!props.product || !props.product.stock_batches) return 0;
  return props.product.stock_batches.reduce((sum: number, b: any) => sum + (b.quantity * b.cost_price), 0);
});

// ============================================================
// COMPUTED - Transfer
// ============================================================
const maxTransferQty = computed(() => {
  if (!selectedFrom.value) return 0;
  return getStock(selectedFrom.value);
});

const canTransfer = computed(() => {
  return (
    selectedFrom.value !== null &&
    selectedTo.value !== null &&
    selectedFrom.value !== selectedTo.value &&
    transferQty.value > 0 &&
    transferQty.value <= maxTransferQty.value &&
    transferReason.value.trim().length > 0
  );
});

const confirmMessage = computed(() => {
  return `Are you sure you want to transfer ${transferQty.value} unit(s) from "${getLocationName(selectedFrom.value)}" to "${getLocationName(selectedTo.value)}"?\n\nReason: ${transferReason.value}`;
});

// ============================================================
// METHODS - Selection
// ============================================================
function getSelectionLabel(locationId: number): string {
  if (selectedFrom.value === locationId) return '✓ From';
  if (selectedTo.value === locationId) return '✓ To';
  if (getStock(locationId) <= 0 && !selectedFrom.value) return '—';
  if (getStock(locationId) <= 0 && selectedFrom.value) return 'To';
  if (!selectedFrom.value || selectedFrom.value === locationId) return 'From';
  return 'To';
}

function toggleLocationSelection(locationId: number) {
  // If location has no stock and no "From" is selected, do nothing
  if (getStock(locationId) <= 0 && !selectedFrom.value) return;
  
  // If clicking the currently selected "From"
  if (selectedFrom.value === locationId) {
    selectedFrom.value = null;
    resetForm();
    return;
  }
  
  // If clicking the currently selected "To"
  if (selectedTo.value === locationId) {
    selectedTo.value = null;
    resetForm();
    return;
  }
  
  // If no "From" selected, select this as "From" (must have stock)
  if (!selectedFrom.value && getStock(locationId) > 0) {
    selectedFrom.value = locationId;
    resetForm();
    return;
  }
  
  // If "From" is selected and this is a different location, select as "To" (allow zero stock)
  if (selectedFrom.value && selectedFrom.value !== locationId) {
    selectedTo.value = locationId;
    resetForm();
    return;
  }
}

function viewBatchesForLocation(locationId: number) {
  if (selectedLocationForBatches.value === locationId) {
    selectedLocationForBatches.value = null;
  } else {
    selectedLocationForBatches.value = locationId;
  }
}

// ============================================================
// METHODS - Form
// ============================================================
function resetForm() {
  transferQty.value = 1;
  transferReason.value = '';
}

function clearSelection() {
  selectedFrom.value = null;
  selectedTo.value = null;
  resetForm();
}

// ============================================================
// METHODS - Transfer
// ============================================================
function confirmTransfer() {
  if (!canTransfer.value) return;
  showConfirmModal.value = true;
}

function cancelTransfer() {
  showConfirmModal.value = false;
}

async function executeTransfer() {
  showConfirmModal.value = false;
  loading.value = true;

  try {
    await productStore.transferStock(props.product.id, {
      from_location_id: selectedFrom.value,
      to_location_id: selectedTo.value,
      quantity: transferQty.value,
      notes: transferReason.value,
    });

    showToast('Stock transferred successfully!', 'success');
    
    // ✅ Refresh product data using your store method
    try {
      // Use whatever fetch method your product store has
      // If you have fetchProduct, use that, otherwise use fetchPurchase
      const response = await productStore.fetchProduct(props.product.id);
      if (response) {
        Object.assign(props.product, response);
      }
    } catch (refreshError) {
      console.warn('Could not refresh product:', refreshError);
    }
    
    emit('transferred');
    resetForm();
    clearSelection();
    
  } catch (error: any) {
    showToast(error.message || 'Failed to transfer stock', 'error');
  } finally {
    loading.value = false;
  }
}
// ============================================================
// METHODS - Modal
// ============================================================
function close() {
  if (loading.value) return;
  clearSelection();
  resetForm();
  selectedLocationForBatches.value = null;
  emit('close');
}

// ============================================================
// HELPERS
// ============================================================
function formatNumber(value: any): string {
  const num = Number(value);
  if (isNaN(num)) return '0';
  return Math.round(num).toString();
}

function formatPrice(value: any): string {
  const num = Number(value);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

// ============================================================
// WATCHERS
// ============================================================
watch(() => props.show, (val) => {
  if (val) {
    clearSelection();
    resetForm();
    selectedLocationForBatches.value = null;
    if (locationStore.locations.length === 0) {
      locationStore.fetchLocations({ active_only: true });
    }
  }
});
</script>

<style scoped>
/* Modal Overlay */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.4);
  z-index: 99999;
  display: flex;
  justify-content: center;
  align-items: center;
}

.modal-content.modal-lg {
  background: white;
  border-radius: 12px;
  padding: 24px;
  max-width: 900px;
  width: 95%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

/* Header */
.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  border-bottom: 1px solid #e5e7eb;
  padding-bottom: 16px;
  margin-bottom: 16px;
}

.modal-header h4 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
}

.modal-header .product-name {
  margin: 4px 0 0 0;
  font-size: 14px;
  color: #6b7280;
}

.modal-close {
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
  color: #9ca3af;
  padding: 0 4px;
  line-height: 1;
}

.modal-close:hover {
  color: #ef4444;
}

/* Summary Stats */
.summary-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  padding: 12px 16px;
  background: #f0fdf4;
  border-radius: 8px;
  border: 1px solid #bbf7d0;
  margin-bottom: 16px;
}

.stat-item {
  text-align: center;
}

.stat-label {
  display: block;
  font-size: 11px;
  font-weight: 500;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-value {
  display: block;
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
}

/* Locations Summary */
.locations-summary {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
  margin-bottom: 12px;
}

.locations-summary h5 {
  margin: 0;
  padding: 10px 16px;
  background: #f9fafb;
  font-size: 13px;
  font-weight: 600;
  border-bottom: 1px solid #e5e7eb;
}

.locations-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.locations-table th {
  padding: 8px 12px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
}

.locations-table td {
  padding: 8px 12px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: middle;
}

.text-center {
  text-align: center;
}

.location-name-clickable {
  cursor: pointer;
  color: #2563eb;
  font-weight: 500;
}

.location-name-clickable:hover {
  text-decoration: underline;
}

.view-batches-hint {
  font-size: 10px;
  color: #9ca3af;
  font-weight: normal;
}

.qty-badge {
  display: inline-block;
  padding: 2px 12px;
  background: #f3f4f6;
  border-radius: 12px;
  font-weight: 600;
  color: #1f2937;
}

.qty-badge.zero-stock {
  color: #9ca3af;
  background: #f9fafb;
}

.cost-badge {
  font-size: 12px;
  color: #4b5563;
}

.percentage-badge {
  display: inline-block;
  padding: 2px 8px;
  background: #e0f2fe;
  border-radius: 10px;
  font-size: 11px;
  color: #0369a1;
  font-weight: 500;
}

/* Transfer Action Buttons */
.btn-transfer-action {
  padding: 4px 12px;
  border: 2px solid #e5e7eb;
  border-radius: 6px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  background: white;
  transition: all 0.2s;
  min-width: 50px;
}

.btn-transfer-action.btn-source {
  border-color: #2563eb;
  background: #2563eb;
  color: white;
}

.btn-transfer-action.btn-destination {
  border-color: #059669;
  background: #059669;
  color: white;
}

.btn-transfer-action:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.btn-transfer-action:not(:disabled):hover {
  opacity: 0.8;
}

/* Batches Section */
.batches-section {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
  margin-bottom: 12px;
}

.batch-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 16px;
  background: #f9fafb;
  font-size: 13px;
  font-weight: 600;
  border-bottom: 1px solid #e5e7eb;
}

.btn-close-batch {
  background: none;
  border: none;
  font-size: 18px;
  cursor: pointer;
  color: #9ca3af;
}

.btn-close-batch:hover {
  color: #ef4444;
}

.batches-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.batches-table th {
  padding: 6px 12px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
}

.batches-table td {
  padding: 6px 12px;
  border-bottom: 1px solid #f3f4f6;
}

.text-muted {
  color: #9ca3af;
}

/* Transfer Section */
.transfer-section {
  padding: 16px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #fafbfc;
  margin-bottom: 12px;
}

.transfer-info {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
  padding-bottom: 12px;
  border-bottom: 1px dashed #d1d5db;
}

.transfer-label {
  font-weight: 600;
  color: #4b5563;
}

.transfer-path {
  font-weight: 500;
  color: #1f2937;
}

.transfer-path .arrow {
  margin: 0 8px;
  color: #9ca3af;
}

.transfer-form {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: flex-end;
}

.transfer-form .form-group {
  flex: 1;
  min-width: 120px;
}

.transfer-form .form-group label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #6b7280;
  margin-bottom: 2px;
}

.transfer-form .form-control {
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
}

.transfer-form .form-control:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.transfer-form .form-hint {
  display: block;
  font-size: 11px;
  color: #6b7280;
  margin-top: 2px;
}

.btn-transfer {
  padding: 8px 24px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: 500;
  cursor: pointer;
  font-size: 13px;
  white-space: nowrap;
  transition: all 0.2s;
}

.btn-transfer:hover:not(:disabled) {
  background: #047857;
}

.btn-transfer:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-clear {
  margin-top: 8px;
  padding: 4px 12px;
  background: transparent;
  border: none;
  color: #6b7280;
  font-size: 12px;
  cursor: pointer;
  text-decoration: underline;
}

.btn-clear:hover {
  color: #ef4444;
}

.transfer-hint {
  padding: 16px;
  text-align: center;
  color: #6b7280;
  border: 1px dashed #d1d5db;
  border-radius: 8px;
  margin-bottom: 12px;
}

.transfer-hint p {
  margin: 4px 0;
  font-size: 13px;
}

.transfer-hint .text-muted {
  font-size: 12px;
}

/* Modal Actions */
.modal-actions {
  display: flex;
  justify-content: flex-end;
  padding-top: 16px;
  border-top: 1px solid #e5e7eb;
  margin-top: 16px;
}

.btn-close-modal {
  padding: 8px 24px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  color: #4b5563;
  transition: all 0.2s;
}

.btn-close-modal:hover {
  background: #e5e7eb;
}

/* Responsive */
@media (max-width: 768px) {
  .modal-content.modal-lg {
    padding: 16px;
    width: 98%;
  }

  .summary-stats {
    grid-template-columns: repeat(2, 1fr);
  }

  .transfer-form {
    flex-direction: column;
  }

  .transfer-form .form-group {
    min-width: 100%;
  }

  .locations-table {
    font-size: 11px;
  }

  .locations-table th,
  .locations-table td {
    padding: 4px 6px;
  }

  .btn-transfer-action {
    padding: 2px 8px;
    font-size: 10px;
    min-width: 40px;
  }
}
</style>