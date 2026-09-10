<template>
  <AppModal
    :model-value="show"
    :title="title"
    size="lg"
    @update:model-value="close"
  >
    <template #body>
      <div class="partial-pay-modal">
        <!-- Summary -->
        <div class="pay-summary">
          <div class="summary-item">
            <span class="label">Selected {{ itemLabelPlural }}</span>
            <span class="value">{{ selectedItems.length }}</span>
          </div>
          <div class="summary-item">
            <span class="label">Total Balance</span>
            <span class="value">Rs {{ formatPrice(totalBalance) }}</span>
          </div>
        </div>

        <!-- Items Table with Amount Input -->
        <div class="items-table-wrapper">
          <table class="items-table">
            <thead>
              <tr>
                <th>#</th>
                <th>{{ itemLabel }} #</th>
                <th>{{ partyLabel }}</th>
                <th class="text-right">Total</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Balance</th>
                <th class="text-right">Amount to Pay</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in selectedItems" :key="item.id">
                <td>{{ index + 1 }}</td>
                <td>{{ getItemNumber(item) }}</td>
                <td>{{ getPartyName(item) }}</td>
                <td class="text-right">Rs {{ formatPrice(item.total || item.grand_total) }}</td>
                <td class="text-right">Rs {{ formatPrice(item.paid || item.amount_paid) }}</td>
                <td class="text-right">Rs {{ formatPrice(getBalance(item)) }}</td>
                <td class="text-right">
                  <input
                    type="number"
                    v-model.number="amounts[item.id]"
                    class="amount-input"
                    :max="getBalance(item)"
                    min="0"
                    step="100"
                    placeholder="Enter amount"
                    @input="validateAmount(item.id)"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Payment Method & Payment Date Grid -->
        <div class="form-grid">
          <div class="payment-method">
            <label>Payment Method</label>
            <select v-model="paymentMethod" class="form-control">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="mobile">Mobile Payment</option>
              <option value="cheque">Cheque</option>
            </select>
          </div>

          <!-- Payment Date Field -->
          <div class="payment-date">
            <label>Payment Date</label>
            <input 
              type="date" 
              v-model="paymentDate" 
              class="form-control" 
              required
            />
          </div>
        </div>

        <!-- Notes -->
        <div class="payment-notes">
          <label>Notes (Optional)</label>
          <input v-model="notes" class="form-control" placeholder="Payment notes..." />
        </div>

        <!-- Total to Pay -->
        <div class="payment-total">
          <span class="total-label">Total to Pay:</span>
          <span class="total-value">Rs {{ formatPrice(totalToPay) }}</span>
        </div>

        <!-- Confirmation -->
        <div v-if="totalToPay > 0" class="payment-confirm">
          <p class="confirm-text">
            You are about to pay <strong>Rs {{ formatPrice(totalToPay) }}</strong> for 
            <strong>{{ selectedItems.length }}</strong> {{ itemLabelPlural.toLowerCase() }}.
          </p>
        </div>
      </div>
    </template>

    <template #footer>
      <button class="btn-cancel" @click="close">Cancel</button>
      <button class="btn-confirm" @click="confirmPay" :disabled="loading || totalToPay <= 0">
        {{ loading ? 'Processing...' : 'Pay Now' }}
      </button>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import AppModal from './AppModal.vue';

const props = defineProps<{
  show: boolean;
  selectedItems?: any[];
  selectedBills?: any[]; // Backward compatibility for purchases
  loading?: boolean;
  title?: string;
  itemLabel?: string;
  itemLabelPlural?: string;
  partyLabel?: string;
  getItemNumber?: (item: any) => string;
  getPartyName?: (item: any) => string;
}>();

const emit = defineEmits<{
  (e: 'update:show', value: boolean): void;
  (
    e: 'pay', 
    data: { 
      itemPayments: { itemId: number; amount: number }[]; 
      paymentMethod: string; 
      paymentDate: string; 
      payment_date: string; 
      notes: string 
    }
  ): void;
  (
    e: 'pay', 
    data: { 
      billPayments: { billId: number; amount: number }[]; 
      paymentMethod: string; 
      paymentDate: string; 
      payment_date: string; 
      notes: string 
    }
  ): void;
}>();

// Get today's local date in YYYY-MM-DD format
function getTodayDateString(): string {
  const today = new Date();
  const year = today.getFullYear();
  const month = String(today.getMonth() + 1).padStart(2, '0');
  const day = String(today.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

const paymentMethod = ref('cash');
const paymentDate = ref(getTodayDateString());
const notes = ref('');
const amounts = ref<Record<number, number>>({});

// Get items from either selectedItems or selectedBills
const selectedItems = computed(() => {
  return props.selectedItems || props.selectedBills || [];
});

// Default functions
const defaultGetItemNumber = (item: any) => item.purchase_order_number || item.invoice_number || '-';
const defaultGetPartyName = (item: any) => item.supplier?.name || '-';

const getItemNumber = props.getItemNumber || defaultGetItemNumber;
const getPartyName = props.getPartyName || defaultGetPartyName;
const itemLabel = props.itemLabel || 'Purchase';
const itemLabelPlural = props.itemLabelPlural || 'Purchases';
const partyLabel = props.partyLabel || 'Supplier';
const title = props.title || `💰 Partial Payment - ${itemLabelPlural}`;

// Re-initialize state when modal opens or selected items change
watch(
  () => [props.show, selectedItems.value],
  ([isShown]) => {
    if (isShown) {
      if (!paymentDate.value) {
        paymentDate.value = getTodayDateString();
      }
      amounts.value = {};
      selectedItems.value.forEach(item => {
        amounts.value[item.id] = 0;
      });
    }
  },
  { immediate: true }
);

function getBalance(item: any): number {
  return (item.total || item.grand_total || 0) - (item.paid || item.amount_paid || 0);
}

function formatPrice(price: any): string {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function validateAmount(itemId: number) {
  const item = selectedItems.value.find(b => b.id === itemId);
  if (!item) return;
  const balance = getBalance(item);
  if (amounts.value[itemId] > balance) {
    amounts.value[itemId] = balance;
  }
  if (amounts.value[itemId] < 0) {
    amounts.value[itemId] = 0;
  }
}

const totalBalance = computed(() => {
  return selectedItems.value.reduce((sum, item) => sum + getBalance(item), 0);
});

const totalToPay = computed(() => {
  return Object.values(amounts.value).reduce((sum, val) => sum + (Number(val) || 0), 0);
});

function close() {
  emit('update:show', false);
  paymentMethod.value = 'cash';
  paymentDate.value = getTodayDateString();
  notes.value = '';
  amounts.value = {};
}

function confirmPay() {
  const itemPayments = selectedItems.value
    .filter(item => amounts.value[item.id] > 0)
    .map(item => ({
      itemId: item.id,
      amount: amounts.value[item.id],
    }));

  if (itemPayments.length === 0) {
    return;
  }

  const selectedDate = paymentDate.value || getTodayDateString();

emit('pay', {
    itemPayments,
    paymentMethod: paymentMethod.value,
    date: selectedDate,
    paymentDate: selectedDate,
    payment_date: selectedDate,
    notes: notes.value,
  });
}
</script>
<style scoped>
.partial-pay-modal {
  padding: 4px 0;
}

.pay-summary {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  padding: 12px 16px;
  background: #f0fdf4;
  border-radius: 8px;
  border: 1px solid #bbf7d0;
  margin-bottom: 16px;
}

.summary-item {
  text-align: center;
}

.summary-item .label {
  display: block;
  font-size: 11px;
  font-weight: 500;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.summary-item .value {
  display: block;
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
}

.items-table-wrapper {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
  margin-bottom: 16px;
  max-height: 300px;
  overflow-y: auto;
}

.items-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.items-table th {
  padding: 8px 12px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
  position: sticky;
  top: 0;
  z-index: 1;
}

.items-table td {
  padding: 8px 12px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: middle;
}

.items-table .text-right {
  text-align: right;
}

.amount-input {
  width: 120px;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  text-align: right;
}

.amount-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  margin-bottom: 12px;
}

.payment-method label,
.payment-date label,
.payment-notes label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #6b7280;
  margin-bottom: 4px;
}

.payment-notes {
  margin-bottom: 12px;
}

.form-control {
  width: 100%;
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
}

.form-control:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.payment-total {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  background: #f0fdf4;
  border-radius: 8px;
  border: 1px solid #bbf7d0;
  margin-bottom: 12px;
}

.total-label {
  font-size: 14px;
  font-weight: 500;
  color: #4b5563;
}

.total-value {
  font-size: 18px;
  font-weight: 700;
  color: #059669;
}

.payment-confirm {
  padding: 12px 16px;
  background: #fef3c7;
  border-radius: 8px;
  border: 1px solid #fcd34d;
}

.confirm-text {
  margin: 0;
  font-size: 14px;
  color: #78350f;
  text-align: center;
}

.btn-cancel {
  padding: 8px 20px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  color: #4b5563;
}

.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-confirm {
  padding: 8px 24px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}

.btn-confirm:hover:not(:disabled) {
  background: #047857;
}

.btn-confirm:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 768px) {
  .pay-summary,
  .form-grid {
    grid-template-columns: 1fr;
  }

  .items-table {
    font-size: 11px;
  }

  .items-table th,
  .items-table td {
    padding: 4px 6px;
  }

  .amount-input {
    width: 80px;
    font-size: 11px;
  }
}
</style>