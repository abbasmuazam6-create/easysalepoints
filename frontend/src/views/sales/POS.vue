<template>
  <div class="sale-pos">
    <!-- Top Bar -->
    <div class="top-bar">
      <div class="top-bar-left">
        <h2>{{ isEdit ? '✏️ Edit Sale' : '🛒 POS' }}</h2>
        <span v-if="saleData?.invoice_number" class="invoice-number">
          #{{ saleData.invoice_number }}
        </span>
      </div>
      <div class="top-bar-right">
        <button class="btn-outline" @click="refresh">🔄</button>
        <button v-if="shopType === 'auto-parts' && !isEdit" class="btn-held" @click="openHeldSales">📋 Held</button>
      </div>
    </div>

    <!-- Loading state (edit mode only) -->
    <div v-if="isEdit && loadingData" class="loading-state">
      <span class="spinner spin">⟳</span> Loading sale data...
    </div>

    <!-- Main Content -->
    <div v-else class="sale-content">
      <!-- Left Column -->
      <div class="left-column">
        <!-- Customer & Date -->
        <div class="customer-date-row">
          <CustomerSelect
            v-model="sale.customer_id"
            @customer-added="handleCustomerAdded"
            @customer-selected="handleCustomerSelected"
          />
          <input
            v-model="sale.sale_date"
            type="date"
            class="form-input"
          />
        </div>

        <!-- Product Search -->
        <SaleProductSearch
          ref="productSearchRef"
          :selected-ids="cartItemIds"
          :shop-type="shopType"
          @add="addToCart"
          @remove="removeFromCart"
          @show-stock-info="showStockInfo"
        />

        <!-- Cart Table -->
        <SaleCartTable
          ref="cartTableRef"
          :items="cart"
          :shop-type="shopType"
          @update="handleCartUpdate"
          @remove="handleCartRemove"
        />
      </div>

      <!-- Right Column -->
      <div class="right-column">
        <!-- Expenses (Auto Parts only) -->
        <SaleExpenseList
          v-if="shopType === 'auto-parts'"
          v-model="expenses"
          :apply-to-price="applyExpenseToPrice"
          :cart-items="cart"
          @change="handleExpenseChange"
          @update:apply-to-price="handleApplyExpenseToggle"
        />

        <SalePaymentSummary
          :subtotal="subtotal"
          :total-expense="totalExpense"
          :apply-expense-to-price="applyExpenseToPrice"
          :discount-type="discountType"
          :discount-value="discountValue"
          :amount-paid="amountPaid"
          :payment-method="paymentMethod"
          :custom-payment-method="customPaymentMethod"
          :notes="notes"
          :is-walk-in="isWalkIn"
          @change="handlePaymentChange"
        />

        <!-- Action Buttons -->
        <div class="action-buttons">
          <button
            v-if="shopType === 'auto-parts' && !isEdit"
            class="btn-hold"
            @click="confirmHoldSale"
            :disabled="submitting || cart.length === 0"
          >
            📋 Hold
          </button>
          <button
            class="btn-primary"
            @click="submitSale(false)"
            :disabled="submitting || cart.length === 0"
          >
            {{ submitting ? '⏳ Processing...' : isEdit ? ' Update Sale' : 'Save' }}
          </button>
          <button
            v-if="!isEdit"
            class="btn-success"
            @click="submitSale(true)"
            :disabled="submitting || cart.length === 0"
          >
             Save & Print
          </button>
          <button class="btn-secondary" @click="cancelSale">✕</button>
        </div>
      </div>
    </div>

    <!-- Confirm Hold Modal -->
    <ConfirmModal
      v-model="showHoldConfirmModal"
      title="Hold Sale"
      :message="holdConfirmMessage"
      confirm-text="Hold Sale"
      cancel-text="Cancel"
      variant="primary"
      icon="📋"
      @confirm="executeHoldSale"
      @cancel="showHoldConfirmModal = false"
    />

    <!-- Held Sales Modal -->
    <AppModal
      v-model="showHeldSalesModal"
      title="📋 Held Sales"
      size="lg"
      @close="closeHeldSales"
    >
      <template #body>
        <div class="held-sales-list">
          <div v-if="heldSales.length === 0" class="no-held-sales">
            No held sales found
          </div>
          <table v-else class="held-sales-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Reference</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(heldSale, index) in heldSales" :key="heldSale.id">
                <td>{{ index + 1 }}</td>
                <td>{{ heldSale.notes?.replace('Held sale - ', '') || 'HOLD-' + heldSale.id }}</td>
                <td>{{ heldSale.customer?.name || 'Walk-in' }}</td>
                <td>{{ heldSale.items?.length || 0 }}</td>
                <td>Rs {{ formatPrice(heldSale.total) }}</td>
                <td>{{ formatDate(heldSale.created_at) }}</td>
                <td>
                  <button class="btn-resume" @click="resumeSale(heldSale)">▶</button>
                  <button class="btn-delete-held" @click="confirmDeleteHeldSale(heldSale)">✕</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
      <template #footer>
        <button class="btn-close-modal" @click="closeHeldSales">Close</button>
      </template>
    </AppModal>

    <!-- Confirm Delete Held Sale Modal -->
    <ConfirmModal
      v-model="showDeleteHeldConfirmModal"
      title="Delete Held Sale"
      :message="deleteHeldConfirmMessage"
      confirm-text="Delete"
      cancel-text="Cancel"
      variant="danger"
      icon="🗑️"
      @confirm="executeDeleteHeldSale"
      @cancel="showDeleteHeldConfirmModal = false"
    />

    <!-- Receipt Modal -->
    <ReceiptModal
      v-if="showReceipt"
      :sale="saleData"
      @close="closeReceipt"
      @print="handlePrint"
    />
        <SaleInvoiceModal
  v-if="showReceipt"
  :show="showReceipt"
  :sale="saleData"
  @close="closeReceipt"
/>

  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useSaleStore } from '@/stores/sale';
import { useCustomerReceiptStore } from '@/stores/customerReceipts';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import { useTabStore } from '@/stores/tabs';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import CustomerSelect from './components/CustomerSelect.vue';
import SaleProductSearch from './components/SaleProductSearch.vue';
import SaleCartTable from './components/SaleCartTable.vue';
import SaleExpenseList from './components/SaleExpenseList.vue';
import SalePaymentSummary from './components/SalePaymentSummary.vue';
import ReceiptModal from './components/ReceiptModal.vue';
import SaleInvoiceModal from './components/SaleInvoiceModal.vue';
import dayjs from 'dayjs';

// ============================================================
// PROPS (NEW: edit-mode / modal usage — same pattern as Purchase's
// Create.vue + EditPurchaseModal.vue)
// ============================================================
interface Props {
  // Explicit sale id for editing. When set, this component loads that
  // sale and submits an UPDATE instead of a CREATE. Never derived from
  // the route — passed as a plain prop so a modal can drive it safely.
  saleId?: number | null;
  // When true, this component is running inside a modal (or any
  // non-routed container). It must not navigate the router on its own —
  // it emits 'close'/'saved' and lets the parent decide what to do.
  embedded?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  saleId: null,
  embedded: false,
});

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'saved', data: any): void;
}>();

const isEdit = computed(() => props.saleId !== null && props.saleId !== undefined);

const router = useRouter();
const saleStore = useSaleStore();
const receiptStore = useCustomerReceiptStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;
const tabStore = useTabStore();

// ============================================================
// STATE
// ============================================================
const shopType = ref(shopStore.currentShopType || 'auto-parts');
const submitting = ref(false);
const loadingData = ref(false);
const productSearchRef = ref<any>(null);
const cartTableRef = ref<any>(null);

const sale = ref({
  customer_id: null as number | null,
  sale_date: dayjs().format('YYYY-MM-DD'),
});

const cart = ref<any[]>([]);
const expenses = ref<any[]>([]);
const applyExpenseToPrice = ref(false);
const discountType = ref<'fixed' | 'percentage'>('fixed');
const discountValue = ref<number | null>(null);
const amountPaid = ref<number | null>(null);
const paymentMethod = ref('');
const customPaymentMethod = ref('');
const notes = ref('');
const saleData = ref<any>(null);
const showReceipt = ref(false);
const showHeldSalesModal = ref(false);
const showHoldConfirmModal = ref(false);
const showDeleteHeldConfirmModal = ref(false);
const heldSales = ref<any[]>([]);
const deleteHeldTarget = ref<any>(null);
const customerBalance = ref(0);

const finalGrandTotal = ref(0);
const finalBalance = ref(0);

const baseCosts = ref<Map<number, number>>(new Map());
const isApplyingExpense = ref(false);

// ============================================================
// COMPUTED
// ============================================================
const cartItemIds = computed(() => cart.value.map(item => item.product_id));

const isWalkIn = computed(() => !sale.value?.customer_id);

const subtotal = computed(() => {
  return cart.value.reduce((sum, item) => sum + (item.line_total || 0), 0);
});

const totalExpense = computed(() => {
  return expenses.value.reduce((sum, e) => sum + (Number(e.amount) || 0), 0);
});

const preDiscountTotal = computed(() => {
  return subtotal.value + totalExpense.value;
});

const holdConfirmMessage = computed(() => {
  const itemCount = cart.value.length;
  const total = formatPrice(preDiscountTotal.value);
  return `Hold this sale?\n\nItems: ${itemCount}\nTotal: Rs ${total}`;
});

const deleteHeldConfirmMessage = computed(() => {
  const ref = deleteHeldTarget.value?.notes?.replace('Held sale - ', '') || 'HOLD-' + deleteHeldTarget.value?.id;
  return `Delete held sale #${ref}? This cannot be undone.`;
});

function formatPrice(price: any): string {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function formatDate(date: string): string {
  if (!date) return '-';
  return dayjs(date).format('DD MMM YYYY, h:mm A');
}

function showStockInfo(product: any) {
  const stock = Math.round(product.stock_quantity || 0);
  const cost = Math.round(product.purchase_price || 0);
  const message = `📦 ${product.name}\nAvailable: ${stock} units\nCost: Rs ${cost}`;
  showToast(message, 'info', 5000);
}

// ============================================================
// METHODS - CART
// ============================================================
function addToCart(product: any) {
  const existing = cart.value.find(item => item.product_id === product.id);
  if (existing) {
    showToast('Product already in cart', 'info');
    return;
  }

  const unitPrice = product.selling_price || 0;
  const isFodder = shopType.value !== 'auto-parts';

  // ✅ Get saved unit preference (which price/quantity field drives line_total)
  const savedUnit = localStorage.getItem(`product_unit_${product.id}`) || 'kg';

  let quantity1 = 0;
  let quantity2 = 0;
  let lineTotal = 0;

  if (isFodder) {
    /*
     * FIX: Bags and KG are independent, manually-entered quantities.
     * There is no fixed weight per bag, so we must NOT seed a fake
     * "1 bag = 40 kg" default here. Doing so previously caused a
     * phantom quantity to be shipped to the backend and deducted from
     * stock even when the cashier never intended to sell that unit.
     *
     * Both fields start at 0. The cashier fills in whichever unit(s)
     * actually apply to this sale (one or both, per business rules).
     */
    quantity1 = 0;
    quantity2 = 0;
    lineTotal = 0;
  } else {
    quantity1 = 1;
    lineTotal = unitPrice * 1;
  }

  cart.value.push({
    product_id: product.id,
    product: product,
    original_unit_price: unitPrice,
    quantity: 1,
    quantity_1: quantity1,
    quantity_2: quantity2,
    unit_1: product.unit_1 || 'Bags',
    unit_2: product.unit_2 || 'Kg',
    unit_price: unitPrice,
    cost_price: 0,
    line_total: lineTotal,
    allocations: [],
    location_id: null,
    selectedUnit: savedUnit,  // ✅ Store the selected unit
  });

  recalculateAllCosts();
}
function removeFromCart(productId: number) {
  const index = cart.value.findIndex(item => item.product_id === productId);
  if (index !== -1) {
    cart.value.splice(index, 1);
    baseCosts.value.delete(productId);
    recalculateAllCosts();
  }
}

function handleCartRemove(index: number) {
  const item = cart.value[index];
  if (item) {
    baseCosts.value.delete(item.product_id);
  }
  cart.value.splice(index, 1);
  recalculateAllCosts();
}

function handleCartUpdate(item: any, index: number) {
  if (isApplyingExpense.value) return;

  const oldItem = cart.value[index];

  if (oldItem && oldItem.unit_price !== item.unit_price) {
    item.original_unit_price = item.unit_price;
  }

  cart.value[index] = item;
  recalculateAllCosts();
}

// ============================================================
// METHODS - EXPENSES
// ============================================================
function handleExpenseChange(expensesList: any[]) {
  expenses.value = expensesList;
  recalculateAllCosts();
}

function handleApplyExpenseToggle(value: boolean) {
  applyExpenseToPrice.value = value;
  recalculateAllCosts();
}

// ============================================================
// METHODS - RECALCULATE (FIXED)
// ============================================================
function recalculateAllCosts() {
  if (cart.value.length === 0) return;
  if (isApplyingExpense.value) return;

  isApplyingExpense.value = true;
  try {
const getQty = (item: any) => {
  if (shopType.value === 'auto-parts') {
    return item.quantity || 0;
  }
  // ✅ Use per-product selected unit (only one unit drives pricing,
  // even if both quantity_1 and quantity_2 are filled in — per
  // business rules, the dropdown decides which one is priced).
  const selectedUnit = item.selectedUnit || 'kg';
  return selectedUnit === 'kg' 
    ? (item.quantity_2 || 0) 
    : (item.quantity_1 || 0);
};
    cart.value = cart.value.map(item => {
      const qty = Number(getQty(item)) || 0;
      const basePrice = Number(item.original_unit_price || item.unit_price || 0);
      const lineTotal = qty * basePrice;

      return {
        ...item,
        unit_price: basePrice,
        cost_price: 0,
        line_total: Math.round(lineTotal * 100) / 100,
      };
    });

    if (applyExpenseToPrice.value && totalExpense.value > 0) {
      const totalBaseCost = cart.value.reduce((sum, item) => sum + (item.line_total || 0), 0);

      if (totalBaseCost > 0) {
        const ratio = totalExpense.value / totalBaseCost;

        cart.value = cart.value.map(item => {
          const qty = Number(getQty(item)) || 1;
          const basePrice = Number(item.unit_price || 0);
          const baseLineTotal = Number(item.line_total || 0);
          const allocatedExpense = baseLineTotal * ratio;
          const newUnitPrice = basePrice + (allocatedExpense / qty);
          const newLineTotal = baseLineTotal + allocatedExpense;

          return {
            ...item,
            unit_price: Math.round(newUnitPrice * 100) / 100,
            cost_price: Math.round((allocatedExpense / qty) * 100) / 100,
            line_total: Math.round(newLineTotal * 100) / 100,
          };
        });
      }
    }
  } finally {
    isApplyingExpense.value = false;
  }
}

// ============================================================
// METHODS - PAYMENT
// ============================================================
function handlePaymentChange(data: any) {
  discountType.value = data.discountType;
  discountValue.value = data.discountValue;
  amountPaid.value = data.amountPaid;
  paymentMethod.value = data.paymentMethod;
  customPaymentMethod.value = data.customPaymentMethod || '';
  notes.value = data.notes || '';
  finalGrandTotal.value = data.grandTotal;
  finalBalance.value = data.balance;
}

// ============================================================
// METHODS - CUSTOMER
// ============================================================
function handleCustomerAdded(customer: any) {
  sale.value.customer_id = customer.id;
  customerBalance.value = 0;
}

async function handleCustomerSelected(customer: any) {
  if (customer) {
    const balance = await saleStore.getCustomerBalance(customer.id);
    customerBalance.value = balance;
    if (balance > 0) {
      showToast(`Customer balance: Rs ${balance}`, 'info');
    }
  } else {
    customerBalance.value = 0;
  }
}

// ============================================================
// METHODS - NAVIGATION
// ============================================================
function refresh() {
  if (productSearchRef.value) {
    productSearchRef.value.refresh();
  }
  showToast('Refreshed!', 'success');
}

function resetSale() {
  if (cart.value.length > 0) {
  }
  cart.value = [];
  expenses.value = [];
  applyExpenseToPrice.value = false;
  discountType.value = 'fixed';
  discountValue.value = null;
  amountPaid.value = null;
  paymentMethod.value = '';
  customPaymentMethod.value = '';
  notes.value = '';
  sale.value.customer_id = null;
  sale.value.sale_date = dayjs().format('YYYY-MM-DD');
  saleData.value = null;
  customerBalance.value = 0;
}

function cancelSale() {
  if (props.embedded) {
    emit('close');
    return;
  }
  resetSale();
  router.push('/dashboard');
}

// ============================================================
// METHODS - HOLD SALE
// ============================================================
function confirmHoldSale() {
  if (cart.value.length === 0) {
    showToast('Cannot hold empty sale', 'warning');
    return;
  }
  showHoldConfirmModal.value = true;
}

async function executeHoldSale() {
  showHoldConfirmModal.value = false;
  submitting.value = true;

  try {
    const payload: any = {
      customer_id: sale.value.customer_id,
      sale_date: sale.value.sale_date,
      items: cart.value.map(item => ({
        product_id: item.product_id,
        quantity: Math.round(item.quantity || 0),
        unit_price: item.unit_price || 0,
        line_total: item.line_total || 0,
        location_id: item.location_id || null,
        quantity_1: item.quantity_1 || 0,
        quantity_2: item.quantity_2 || 0,
        unit_1: item.unit_1 || 'Bags',
        unit_2: item.unit_2 || 'Kg',
      })),
      expenses: expenses.value,
      expense_total: totalExpense.value,
      apply_expense_to_price: applyExpenseToPrice.value,
      subtotal: subtotal.value,
      discount_type: discountType.value,
      discount_value: discountValue.value || 0,
      grand_total: preDiscountTotal.value,
      amount_paid: 0,
      payment_method: 'hold',
      notes: notes.value || 'Held sale - ' + dayjs().format('DD MMM YYYY HH:mm'),
      status: 'hold',
    };

    await saleStore.holdSale(payload);
    showToast('Sale held!', 'success');
    resetSale();
    await loadHeldSales();
  } catch (error: any) {
    showToast(error.message || 'Failed to hold', 'error');
  } finally {
    submitting.value = false;
  }
}

async function loadHeldSales() {
  try {
    const response = await saleStore.getHeldSales();
    heldSales.value = response || [];
  } catch (error) {
    console.error('Failed to load held sales:', error);
    heldSales.value = [];
  }
}

function openHeldSales() {
  loadHeldSales();
  showHeldSalesModal.value = true;
}

function closeHeldSales() {
  showHeldSalesModal.value = false;
}

function resumeSale(heldSale: any) {
  try {
    if (!heldSale) {
      showToast('Invalid sale data', 'error');
      return;
    }

    const index = heldSales.value.findIndex(s => s.id === heldSale.id);
    if (index !== -1) {
      heldSales.value.splice(index, 1);
    }

    if (!sale.value) {
      sale.value = {
        customer_id: null,
        sale_date: dayjs().format('YYYY-MM-DD'),
      };
    }

    sale.value.customer_id = heldSale.customer_id || null;
    sale.value.sale_date = heldSale.sale_date || dayjs().format('YYYY-MM-DD');

    cart.value = heldSale.items?.map((item: any) => ({
      product_id: item.product_id,
      product: item.product,
      original_unit_price: item.unit_price || 0,
      quantity: item.quantity || 0,
      quantity_1: item.quantity_1 || 0,
      quantity_2: item.quantity_2 || 0,
      unit_1: item.unit_1 || 'Bags',
      unit_2: item.unit_2 || 'Kg',
      unit_price: item.unit_price || 0,
      cost_price: item.cost_price || 0,
      line_total: item.line_total || 0,
      allocations: item.allocations || [],
      location_id: item.location_id || null,
    })) || [];

    expenses.value = heldSale.expenses || [];
    applyExpenseToPrice.value = heldSale.apply_expense_to_price || false;
    discountType.value = heldSale.discount_type || 'fixed';
    discountValue.value = heldSale.discount_value || 0;
    notes.value = heldSale.notes || '';

    if (heldSale.customer_id) {
      handleCustomerSelected({ id: heldSale.customer_id });
    }

    recalculateAllCosts();

    showToast('Sale resumed!', 'success');
    closeHeldSales();
  } catch (error) {
    console.error('Error resuming sale:', error);
    showToast('Failed to resume sale', 'error');
  }
}

function confirmDeleteHeldSale(heldSale: any) {
  deleteHeldTarget.value = heldSale;
  showDeleteHeldConfirmModal.value = true;
}

async function executeDeleteHeldSale() {
  showDeleteHeldConfirmModal.value = false;
  if (!deleteHeldTarget.value) return;

  try {
    await saleStore.deleteHeldSale(deleteHeldTarget.value.id);
    showToast('Held sale deleted', 'success');
    await loadHeldSales();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete', 'error');
  } finally {
    deleteHeldTarget.value = null;
  }
}

// ============================================================
// METHODS - SUBMIT
// ============================================================
async function submitSale(print: boolean) {
  if (cart.value.length === 0) {
    showToast('Add products first', 'warning');
    return;
  }

  const grandTotal = finalGrandTotal.value;
  const paid = amountPaid.value || 0;

  if (isWalkIn.value && paid < grandTotal) {
    showToast('Walk-in must pay full amount', 'warning');
    return;
  }

  if (paid > grandTotal) {
    showToast('Amount paid exceeds total', 'warning');
    return;
  }

  const hasZeroPrice = cart.value.some(item => !item.unit_price || item.unit_price === 0);
  if (hasZeroPrice) {
    showToast('Enter sale price for all products', 'warning');
    return;
  }

  if (shopStore.useLocations && shopType.value === 'auto-parts') {
    const hasLocation = cart.value.every(item =>
      item.location_id || (item.allocations && item.allocations.length > 0)
    );
    if (!hasLocation) {
      showToast('Assign locations for all products', 'warning');
      return;
    }
  }

  // ✅ Fodder: require at least one of Bags / KG to be filled per line
  if (shopType.value !== 'auto-parts') {
    const hasEmptyFodderLine = cart.value.some(item => {
      const q1 = Number(item.quantity_1) || 0;
      const q2 = Number(item.quantity_2) || 0;
      return q1 <= 0 && q2 <= 0;
    });
    if (hasEmptyFodderLine) {
      showToast('Enter Bags and/or KG quantity for all products', 'warning');
      return;
    }
  }

  submitting.value = true;
  console.log('📤 Cart items being sent:', cart.value.map(item => ({
    product_id: item.product_id,
    quantity_1: item.quantity_1,
    quantity_2: item.quantity_2,
    selectedUnit: item.selectedUnit,
    unit_1: item.unit_1,
    unit_2: item.unit_2,
  })));

  try {
    const payload: any = {
      customer_id: sale.value.customer_id,
      sale_date: sale.value.sale_date,
      items: cart.value.map(item => {
        const isFodder = shopType.value !== 'auto-parts';

        let quantityToDeduct = 0;
        let selectedUnit = 'kg';

        if (isFodder) {
          selectedUnit = item.selectedUnit || 'kg';
          const q1 = Number(item.quantity_1) || 0;
          const q2 = Number(item.quantity_2) || 0;
          quantityToDeduct = q1 > 0 ? q1 : (q2 > 0 ? q2 : 1);
        } else {
          quantityToDeduct = item.quantity || 0;
        }

        return {
          product_id: item.product_id,
          quantity: quantityToDeduct,
          unit_price: item.unit_price || 0,
          cost_price: item.cost_price || 0,
          line_total: item.line_total || 0,
          location_id: item.location_id || null,
          quantity_1: item.quantity_1 || 0,
          quantity_2: item.quantity_2 || 0,
          unit_1: item.unit_1 || 'Bags',
          unit_2: item.unit_2 || 'Kg',
          selected_unit: selectedUnit,
        };
      }),
      expenses: expenses.value,
      expense_total: totalExpense.value,
      apply_expense_to_price: applyExpenseToPrice.value,
      subtotal: subtotal.value,
      discount_type: discountType.value,
      discount_value: discountValue.value || 0,
      grand_total: grandTotal,
      amount_paid: paid,
      payment_method: paymentMethod.value === 'custom' ? customPaymentMethod.value : (paymentMethod.value || 'cash'),
      notes: notes.value,
    };

    let result: any = null;

    // ✅ Check if editing or creating
    if (isEdit.value) {
      result = await receiptStore.updateReceipt(props.saleId as number, payload);
      showToast('Sale updated successfully!', 'success');
    } else {
      result = await saleStore.createSale(payload);
      showToast('Sale completed!', 'success');
    }

saleData.value = result;

// ✅ If embedded mode, emit saved event and close
if (props.embedded) {
  emit('saved', result);
  emit('close');
  return;
}

// ✅ If print is true and NOT edit mode, show receipt modal
if (print && !isEdit.value) {
  showReceipt.value = true;
} else {
  // ✅ Close the POS tab after successful save/update
  const tabId = isEdit.value ? 'pos-edit' : 'pos';
  tabStore.removeTab(tabId);
  resetSale();
  router.push('/dashboard');
}
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to complete sale';
    showToast(message, 'error');
  } finally {
    submitting.value = false;
  }
}

// ============================================================
// METHODS - RECEIPT
// ============================================================
function closeReceipt() {
  showReceipt.value = false;
  resetSale();
  // ✅ Tab already closed — just navigate to dashboard
  router.push('/dashboard');
}
function handlePrint() {
  setTimeout(() => {
    window.print();
  }, 500);
}
// ============================================================
// WATCHERS - Debug
// ============================================================
watch(cart, (newCart) => {
}, { deep: true });

watch(applyExpenseToPrice, (val) => {
});

// ============================================================
// LOAD EDIT DATA (NEW)
// ============================================================
async function loadSaleData() {
  if (!isEdit.value) return;

  loadingData.value = true;
  try {
    const data = await receiptStore.fetchReceipt(props.saleId as number);

    if (!data) {
      showToast('Failed to load sale data', 'error');
      if (props.embedded) {
        emit('close');
      } else {
        router.push('/dashboard');
      }
      return;
    }

    saleData.value = data;
    sale.value.customer_id = data.customer_id;
    sale.value.sale_date = data.sale_date || dayjs().format('YYYY-MM-DD');

    cart.value = (data.items || []).map((item: any) => {
      const unitPrice = Number(item.unit_price) || 0;
      baseCosts.value.set(item.product_id, unitPrice);

      return {
        product_id: item.product_id,
        product: item.product,
        original_unit_price: unitPrice,
        quantity: Number(item.quantity) || 0,
        quantity_1: Number(item.quantity_1) || 0,
        quantity_2: Number(item.quantity_2) || 0,
        unit_1: item.unit_1 || item.product?.unit_1 || 'Bags',
        unit_2: item.unit_2 || item.product?.unit_2 || 'Kg',
        unit_price: unitPrice,
        cost_price: Number(item.cost_price) || 0,
        line_total: Number(item.line_total ?? item.total) || 0,
        allocations: [],
        location_id: item.location_id || null,
        selectedUnit: item.selected_unit || 'kg',
      };
    });

    expenses.value = data.expenses || [];
    applyExpenseToPrice.value = data.apply_expense_to_price || false;
    discountType.value = data.discount_type || 'fixed';
    discountValue.value = data.discount_value || null;
    amountPaid.value = data.paid ?? data.amount_paid ?? null;
    paymentMethod.value = data.payment_method || '';
    notes.value = data.notes || '';

    if (data.customer_id) {
      customerBalance.value = await saleStore.getCustomerBalance(data.customer_id);
    }

    recalculateAllCosts();
  } catch (error) {
    console.error('Failed to load sale data:', error);
    showToast('Failed to load sale data', 'error');
    if (props.embedded) {
      emit('close');
    } else {
      router.push('/dashboard');
    }
  } finally {
    loadingData.value = false;
  }
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(async () => {
  if (isEdit.value) {
    await loadSaleData();
  } else {
    resetSale();
  }
});
</script>

<style scoped>
.sale-pos {
  display: flex;
  flex-direction: column;
  height: 100vh;
  max-height: 100vh;
  overflow: hidden;
  padding: 0;
}

/* ===== TOP BAR ===== */
.top-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 12px;
  background: white;
  border-bottom: 1px solid #e5e7eb;
  flex-shrink: 0;
  min-height: 36px;
}

.top-bar-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.top-bar-left h2 {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.invoice-number {
  font-size: 11px;
  color: #059669;
  font-weight: 500;
}

.loading-state {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 200px;
  font-size: 14px;
  color: #6b7280;
  gap: 8px;
}

.spinner {
  display: inline-block;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.top-bar-right {
  display: flex;
  gap: 4px;
}

.top-bar-right button {
  padding: 3px 10px;
  font-size: 11px;
  border-radius: 3px;
  border: none;
  cursor: pointer;
  transition: all 0.2s;
  font-weight: 500;
  height: 26px;
}

.btn-outline {
  background: transparent;
  border: 1px solid #d1d5db !important;
  color: #4b5563;
}
.btn-outline:hover {
  background: #f3f4f6;
}

.btn-held {
  background: #8b5cf6;
  color: white;
}
.btn-held:hover {
  background: #7c3aed;
}

.btn-quick {
  background: #059669;
  color: white;
}
.btn-quick:hover {
  background: #047857;
}

/* ===== MAIN CONTENT ===== */
.sale-content {
  display: flex;
  gap: 10px;
  flex: 1;
  padding: 6px 12px;
  min-height: 0;
  height: calc(100vh - 36px);
  overflow: hidden;
}

/* ===== LEFT COLUMN ===== */
.left-column {
  flex: 2.5;
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  height: 100%;
  overflow: hidden;
}

.customer-date-row {
  display: flex;
  gap: 8px;
  flex-shrink: 0;
}

.customer-date-row .form-input {
  flex: 1;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 11px;
  height: 28px;
  min-width: 0;
}

.customer-date-row .form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* ===== RIGHT COLUMN ===== */
.right-column {
  flex: 1.2;
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 220px;
  max-width: 300px;
  height: 100%;
  overflow: hidden;
}

/* ===== ACTION BUTTONS ===== */
.action-buttons {
  display: flex;
  gap: 4px;
  padding-top: 6px;
  border-top: 1px solid #e5e7eb;
  flex-shrink: 0;
}

.action-buttons button {
  flex: 1;
  padding: 4px 6px;
  font-size: 10px;
  font-weight: 500;
  border: none;
  border-radius: 3px;
  cursor: pointer;
  transition: all 0.2s;
  min-height: 24px;
  min-width: 40px;
  letter-spacing: 0.3px;
}

.btn-hold {
  background: #8b5cf6;
  color: white;
}
.btn-hold:hover:not(:disabled) {
  background: #7c3aed;
}
.btn-hold:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary {
  background: #059669;
  color: white;
}
.btn-primary:hover:not(:disabled) {
  background: #047857;
}
.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-success {
  background: #2563eb;
  color: white;
}
.btn-success:hover:not(:disabled) {
  background: #1d4ed8;
}
.btn-success:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-secondary {
  background: #f3f4f6;
  border: 1px solid #d1d5db !important;
  color: #4b5563;
}
.btn-secondary:hover {
  background: #e5e7eb;
}

/* ===== HELD SALES TABLE ===== */
.held-sales-list {
  padding: 4px 0;
}

.held-sales-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 11px;
}

.held-sales-table th {
  padding: 5px 8px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 2px solid #e5e7eb;
  text-align: left;
}

.held-sales-table td {
  padding: 5px 8px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: middle;
}

.held-sales-table .btn-resume {
  padding: 2px 8px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 3px;
  cursor: pointer;
  font-size: 10px;
  margin-right: 3px;
}
.held-sales-table .btn-resume:hover {
  background: #047857;
}

.held-sales-table .btn-delete-held {
  padding: 2px 6px;
  background: #fee2e2;
  color: #dc2626;
  border: none;
  border-radius: 3px;
  cursor: pointer;
  font-size: 10px;
}
.held-sales-table .btn-delete-held:hover {
  background: #fecaca;
}

.no-held-sales {
  text-align: center;
  padding: 20px;
  color: #6b7280;
  font-size: 12px;
}

.btn-close-modal {
  padding: 5px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  cursor: pointer;
  font-size: 11px;
  color: #4b5563;
}
.btn-close-modal:hover {
  background: #e5e7eb;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1024px) {
  .right-column {
    min-width: 180px;
    max-width: 240px;
  }
}

@media (max-width: 768px) {
  .sale-content {
    flex-direction: column;
    overflow-y: auto;
    height: auto;
  }
  .right-column {
    min-width: 0;
    max-width: 100%;
  }
  .top-bar {
    flex-wrap: wrap;
    gap: 4px;
  }
  .top-bar-left {
    width: 100%;
  }
  .top-bar-right {
    width: 100%;
    justify-content: flex-start;
  }
  .action-buttons button {
    font-size: 9px;
    min-height: 22px;
    padding: 2px 4px;
  }
}
</style>