<template>
  <AppModal
    :model-value="show"
    :title="'Purchase Order #' + (purchaseData?.purchase_order_number || purchaseData?.invoice_number || '')"
    size="xl"
    @update:model-value="close"
  >
    <template #body>
      <div v-if="purchaseData" class="purchase-view">
        <!-- Header Details Grid -->
        <div class="view-grid">
          <div class="view-field">
            <label>Purchase #</label>
            <span class="field-value">{{ purchaseData.purchase_order_number || purchaseData.invoice_number }}</span>
          </div>
          <div class="view-field">
            <label>Date</label>
            <span class="field-value">{{ formatDate(purchaseData.purchase_date || purchaseData.created_at) }}</span>
          </div>
          <div class="view-field">
            <label>Supplier</label>
            <span class="field-value">{{ purchaseData.supplier?.name || '-' }}</span>
          </div>
          <div class="view-field">
            <label>Status</label>
            <span class="status-badge" :class="getStatusClass(purchaseData)">
              {{ getStatusLabel(purchaseData) }}
            </span>
          </div>
          <div class="view-field">
            <label>Payment Method</label>
            <span class="field-value">{{ purchaseData.payment_method || '-' }}</span>
          </div>
          <div class="view-field">
            <label>Created By</label>
            <span class="field-value">{{ purchaseData.created_by?.name || purchaseData.user?.name || '-' }}</span>
          </div>
        </div>

        <!-- Location Summary Table -->
        <div class="location-summary">
          <h5>📍 Location Summary</h5>
          <table class="location-table bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Location</th>
                <th class="text-center">Total Qty</th>
                <th class="text-right">Total Value</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(loc, index) in locationSummary" :key="loc.location_id">
                <td>{{ index + 1 }}</td>
                <td>{{ loc.location_name }}</td>
                <td class="text-center">{{ loc.total_qty }}</td>
                <td class="text-right">Rs {{ formatPrice(loc.total_value) }}</td>
              </tr>
              <tr v-if="locationSummary.length === 0">
                <td colspan="4" class="text-center text-muted">No locations found</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Items Table -->
        <div class="items-section">
          <h5>Items</h5>
          <table class="items-table bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Product</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Cost Price</th>
                <th class="text-right">Sale Price</th>
                <th class="text-right">Line Total</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in purchaseData.items" :key="item.id">
                <td>{{ index + 1 }}</td>
                <td>{{ item.product?.name || '-' }}</td>
                <td class="text-center">{{ item.quantity }}</td>
                <td class="text-right">Rs {{ formatPrice(item.cost_price) }}</td>
                <td class="text-right">Rs {{ formatPrice(item.unit_price) }}</td>
                <td class="text-right">Rs {{ formatPrice(item.total || item.line_total) }}</td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="4"></td>
                <td class="text-right"><strong>Subtotal</strong></td>
                <td class="text-right">Rs {{ formatPrice(purchaseData.subtotal) }}</td>
              </tr>
              <tr v-if="purchaseData.expense_total > 0">
                <td colspan="4"></td>
                <td class="text-right"><strong>Expenses</strong></td>
                <td class="text-right">Rs {{ formatPrice(purchaseData.expense_total) }}</td>
              </tr>
              <tr v-if="purchaseData.discount_value > 0">
                <td colspan="4"></td>
                <td class="text-right"><strong>Discount</strong></td>
                <td class="text-right">- Rs {{ formatPrice(purchaseData.discount_value) }}</td>
              </tr>
              <tr class="total-row">
                <td colspan="4"></td>
                <td class="text-right"><strong>Grand Total</strong></td>
                <td class="text-right"><strong>Rs {{ formatPrice(purchaseData.total || purchaseData.grand_total) }}</strong></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Payment Summary -->
        <div class="payment-summary">
          <div class="payment-field">
            <label>Total</label>
            <span class="field-value">Rs {{ formatPrice(purchaseData.total || purchaseData.grand_total) }}</span>
          </div>
          <div class="payment-field">
            <label>Paid</label>
            <span class="field-value">Rs {{ formatPrice(purchaseData.paid || purchaseData.amount_paid) }}</span>
          </div>
          <div class="payment-field">
            <label>Balance</label>
            <span class="field-value">Rs {{ formatPrice(purchaseData.balance) }}</span>
          </div>
        </div>

        <!-- Notes -->
        <div v-if="purchaseData.notes" class="notes-section">
          <h5>Notes</h5>
          <p>{{ purchaseData.notes }}</p>
        </div>
      </div>
    </template>

    <template #footer>
      <button class="btn-close" @click="close">Close</button>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import dayjs from 'dayjs';

const props = defineProps<{
  show: boolean;
  purchaseData: any;
}>();

const emit = defineEmits<{
  (e: 'update:show', value: boolean): void;
  (e: 'close'): void;
}>();

function formatDate(date: string): string {
  if (!date) return '-';
  return dayjs(date).format('DD MMM YYYY');
}

function formatPrice(price: any): string {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function getStatusLabel(item: any): string {
  if (item.deleted_at) return 'Deleted';
  const paid = Number(item.paid || item.amount_paid || 0);
  const total = Number(item.total || item.grand_total || 0);
  if (paid <= 0) return 'Unpaid';
  if (paid >= total) return 'Paid';
  return 'Partial';
}

function getStatusClass(item: any): string {
  if (item.deleted_at) return 'deleted';
  const paid = Number(item.paid || item.amount_paid || 0);
  const total = Number(item.total || item.grand_total || 0);
  if (paid <= 0) return 'unpaid';
  if (paid >= total) return 'paid';
  return 'partial';
}

const locationSummary = computed(() => {
  if (!props.purchaseData?.items) return [];
  
  const locationMap = new Map();
  
  props.purchaseData.items.forEach((item: any) => {
    const locId = item.location_id;
    const locName = item.location?.name || 'Unknown';
    
    if (!locationMap.has(locId)) {
      locationMap.set(locId, {
        location_id: locId,
        location_name: locName,
        total_qty: 0,
        total_value: 0,
      });
    }
    
    const loc = locationMap.get(locId);
    loc.total_qty += Number(item.quantity || 0);
    loc.total_value += Number(item.total || item.line_total || 0);
  });
  
  return Array.from(locationMap.values());
});

function close() {
  emit('update:show', false);
  emit('close');
}
</script>

<style scoped>
.purchase-view {
  padding: 4px 0;
}

/* Header Grid */
.view-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px 24px;
  padding: 16px 20px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-bottom: 20px;
  background: #fafbfc;
}

.view-field {
  display: flex;
  flex-direction: column;
}

.view-field label {
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.view-field .field-value {
  font-size: 14px;
  font-weight: 500;
  color: #1f2937;
  margin-top: 2px;
}

/* Status Badge */
.status-badge {
  padding: 2px 12px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 500;
  display: inline-block;
  width: fit-content;
}

.status-badge.paid {
  background: #dcfce7;
  color: #166534;
}

.status-badge.unpaid {
  background: #fee2e2;
  color: #991b1b;
}

.status-badge.partial {
  background: #fef3c7;
  color: #92400e;
}

.status-badge.deleted {
  background: #f3f4f6;
  color: #6b7280;
}

/* Section Headers */
h5 {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 8px 0;
}

/* Location Summary */
.location-summary {
  margin-bottom: 20px;
}

/* Tables */
.bordered {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  overflow: hidden;
}

.bordered th {
  padding: 8px 12px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
}

.bordered td {
  padding: 8px 12px;
  border-bottom: 1px solid #f3f4f6;
}

.bordered tr:last-child td {
  border-bottom: none;
}

.text-center {
  text-align: center;
}

.text-right {
  text-align: right;
}

.text-muted {
  color: #9ca3af;
}

/* Items Table */
.items-section {
  margin-bottom: 20px;
}

.items-table tfoot td {
  padding: 6px 12px;
  border-top: 1px solid #e5e7eb;
}

.items-table .total-row td {
  font-weight: 700;
  font-size: 14px;
  border-top: 2px solid #1f2937;
}

/* Payment Summary */
.payment-summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px 24px;
  padding: 12px 20px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-bottom: 16px;
  background: #f0fdf4;
}

.payment-field {
  display: flex;
  flex-direction: column;
}

.payment-field label {
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.payment-field .field-value {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
  margin-top: 2px;
}

/* Notes */
.notes-section {
  padding: 12px 16px;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
}

.notes-section h5 {
  margin: 0 0 4px 0;
  font-size: 12px;
  color: #6b7280;
}

.notes-section p {
  margin: 0;
  font-size: 13px;
  color: #1f2937;
}

/* Footer */
.btn-close {
  padding: 8px 24px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  color: #4b5563;
  transition: all 0.2s;
}

.btn-close:hover {
  background: #e5e7eb;
}

@media (max-width: 768px) {
  .view-grid {
    grid-template-columns: 1fr 1fr;
    gap: 8px 16px;
    padding: 12px 16px;
  }

  .payment-summary {
    grid-template-columns: 1fr;
  }
}
</style>