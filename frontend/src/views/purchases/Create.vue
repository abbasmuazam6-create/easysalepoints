<template>
  <div class="purchase-create">
    <!-- Top Bar -->
    <div class="top-bar">
      <div class="top-bar-left">
        <h2>{{ isEdit ? ' Edit Purchase' : ' New Purchase' }}</h2>
        <span v-if="isEdit && purchaseData?.invoice_number" class="invoice-number">
          #{{ purchaseData.invoice_number }}
        </span>
      </div>
      <div class="top-bar-right">
        <button class="btn-outline" @click="refresh"> Refresh</button>
        <button v-if="isEdit && !props.embedded" class="btn-outline-danger" @click="cancelEdit">✕ Cancel Edit</button>
        <button class="btn-quick-product" @click="openQuickProductModal">➕ Quick Product</button>
      </div>
    </div>

    <!-- Main Content -->
    <div v-if="isEdit && loadingData" class="loading-state">
      <span class="spinner spin">⟳</span> Loading purchase data...
    </div>

    <div v-else class="purchase-content">
      <!-- Left Column -->
      <div class="left-column">
        <!-- Supplier & Date -->
        <div class="supplier-date-row">
          <SupplierSelect
            v-model="purchase.supplier_id"
            @supplier-added="handleSupplierAdded"
          />
          <input
            v-model="purchase.purchase_date"
            type="date"
            class="form-input"
          />
        </div>

        <!-- Product Search -->
        <ProductSearch
          ref="productSearchRef"
          :selected-ids="cartItemIds"
          :shop-type="shopType"
          @add="addToCart"
          @remove="removeFromCart"
        />

        <!-- Cart Table -->
        <CartTable
          :items="cart"
          :shop-type="shopType"
          @update="handleCartUpdate"
          @remove="handleCartRemove"
        />
      </div>

      <!-- Right Column -->
      <div class="right-column">
        <!-- Expenses -->
        <ExpenseList
          v-model="expenses"
          :apply-to-cost="applyExpenseToCost"
          :cart-items="cart"
          :cart-total-cost="baseTotalCost"
          @change="handleExpenseChange"
          @update:apply-to-cost="handleApplyExpenseToggle"
        />

        <!-- Payment Summary -->
        <PaymentSummary
          :subtotal="preDiscountTotal"
          :discount-type="discountType"
          :discount-value="discountValue"
          :amount-paid="amountPaid"
          :payment-method="paymentMethod"
          :custom-payment-method="customPaymentMethod"
          :notes="notes"
          @change="handlePaymentChange"
        />

        <!-- Action Buttons -->
        <div class="action-buttons">
          <button
            class="btn-primary"
            @click="submitPurchase"
            :disabled="submitting || cart.length === 0 || !purchase.supplier_id"
          >
            {{ submitting ? '⏳ Processing...' : isEdit ? ' Update Purchase' : '✅ Complete Purchase' }}
          </button>
          <button class="btn-secondary" @click="cancelPurchase">Cancel</button>
        </div>
      </div>
    </div>

    <!-- Quick Product Modal -->
    <AddProductModal
      :show="showQuickProductModal"
      :shop-type="shopType"
      :brands="brands"
      :categories="categories"
      @close="closeQuickProductModal"
      @save="handleQuickProductSaved"
      @brand-added="handleBrandAdded"
      @category-added="handleCategoryAdded"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { usePurchaseStore } from '@/stores/purchase';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import SupplierSelect from './components/SupplierSelect.vue';
import ProductSearch from './components/ProductSearch.vue';
import CartTable from './components/CartTable.vue';
import ExpenseList from './components/ExpenseList.vue';
import PaymentSummary from './components/PaymentSummary.vue';
import AddProductModal from '@/views/products/components/AddProductModal.vue';
import api from '@/api';
import dayjs from 'dayjs';

// ============================================================
// PROPS
// ============================================================
interface Props {
  editMode?: boolean;
  // NEW: explicit purchase id for modal usage. Takes priority over any
  // route param — the modal never relies on the router for this at all.
  purchaseId?: number | null;
  // NEW: when true, this component is running inside a modal (or any
  // non-routed container). It must not navigate the router on its own —
  // it emits 'close'/'saved' and lets the parent decide what to do.
  embedded?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  editMode: false,
  purchaseId: null,
  embedded: false,
});

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'saved', data: any): void;
}>();

// ============================================================
// ROUTER & STORES
// ============================================================
const router = useRouter();
const route = useRoute();
const purchaseStore = usePurchaseStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED
// ============================================================
/*
|------------------------------------------------------------------
| FIX: capture the purchase ID ONCE, when this component instance
| is created — not reactively from the live route on every access.
|------------------------------------------------------------------
| This app's tab system can keep several Create.vue instances
| mounted at once while the user switches tabs, and they all share
| the SAME global vue-router `route` object (there's only one).
| Reading route.params.id live (via computed/watch) meant that as
| soon as the user navigated ANYWHERE else — including the redirect
| after a successful save, or simply clicking a different tab — any
| backgrounded Edit instance would suddenly see the WRONG (or
| missing) id from the router and misfire "Invalid purchase ID".
|
| purchaseId is read from the route exactly once, right here, at
| the moment this instance is set up. It stays correct for this
| instance's entire lifetime regardless of what the global route
| does afterward.
|------------------------------------------------------------------
*/
const routeIdParam = route.params.id;
const purchaseId = ref<number | null>(
  props.purchaseId !== null && props.purchaseId !== undefined
    ? props.purchaseId
    : (routeIdParam && routeIdParam !== 'create' && routeIdParam !== 'undefined' && !isNaN(Number(routeIdParam))
        ? Number(routeIdParam)
        : null)
);

const isEdit = computed(() => props.editMode || purchaseId.value !== null);

// ============================================================
// STATE
// ============================================================
const shopType = ref(shopStore.currentShopType || 'auto-parts');
const submitting = ref(false);
const loadingData = ref(false);
const productSearchRef = ref<any>(null);

const purchase = ref({
  supplier_id: null as number | null,
  purchase_date: dayjs().format('YYYY-MM-DD'),
  invoice_number: '',
});

const cart = ref<any[]>([]);
const expenses = ref<any[]>([]);
const applyExpenseToCost = ref(false);
const discountType = ref<'fixed' | 'percentage'>('fixed');
const discountValue = ref<number | null>(null);
const amountPaid = ref<number | null>(null);
const paymentMethod = ref('');
const customPaymentMethod = ref('');
const notes = ref('');
const purchaseData = ref<any>(null);

const finalGrandTotal = ref(0);
const finalDiscountAmount = ref(0);
const finalBalance = ref(0);

const baseCosts = ref<Map<number, number>>(new Map());
const isApplyingExpense = ref(false);

// Quick Product Modal
const showQuickProductModal = ref(false);
const brands = ref<any[]>([]);
const categories = ref<any[]>([]);
const isLoadingData = ref(false);

// ============================================================
// COMPUTED
// ============================================================
const cartItemIds = computed(() => cart.value.map(item => item.product_id));

const getQuantity = (item: any) => {
  return shopType.value === 'auto-parts' ? (item.quantity || 0) : (item.quantity_2 || 0);
};

const baseTotalCost = computed(() => {
  let total = 0;
  cart.value.forEach(item => {
    const baseCost = baseCosts.value.get(item.product_id);
    if (baseCost !== undefined && baseCost > 0) {
      const qty = getQuantity(item);
      total += baseCost * qty;
    }
  });
  return total;
});

const subtotal = computed(() => {
  return cart.value.reduce((sum, item) => sum + (item.line_total || 0), 0);
});

const totalExpense = computed(() => {
  return expenses.value.reduce((sum, e) => sum + (e.amount || 0), 0);
});

const preDiscountTotal = computed(() => {
  return subtotal.value + (applyExpenseToCost.value ? 0 : totalExpense.value);
});

// ============================================================
// METHODS - CART
// ============================================================
function addToCart(product: any) {
  const existing = cart.value.find(item => item.product_id === product.id);
  if (existing) {
    showToast('Product already in cart', 'info');
    return;
  }

  const costPrice = 0;

  baseCosts.value.set(product.id, costPrice);

  // ✅ Check if product is Feed & Fodder
  const isFeedFodder = product.unit_1 && product.unit_2;

  const newItem: any = {
    product_id: product.id,
    product: product,
    quantity: 1,
    cost_price: costPrice,
    sale_price: 0,
    line_total: 0,
    allocations: [],
  };

  // ✅ For Feed & Fodder, add additional fields
  if (isFeedFodder) {
    newItem.quantity_1 = 1;
    newItem.quantity_2 = 40; // Default 40 KG per unit
    newItem.unit_1 = product.unit_1 || 'Bags';
    newItem.unit_2 = product.unit_2 || 'Kg';
    newItem.conversion_rate = product.conversion_rate || 40;
  }

  cart.value.push(newItem);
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

  if (oldItem && oldItem.cost_price !== item.cost_price) {
    baseCosts.value.set(item.product_id, item.cost_price);
  }

  cart.value[index] = item;

  recalculateAllCosts();
}

// ============================================================
// METHODS - EXPENSES
// ============================================================
function handleExpenseChange(expensesList: any[], total: number) {
  if (isApplyingExpense.value) return;
  expenses.value = expensesList;
  recalculateAllCosts();
}

function handleApplyExpenseToggle(value: boolean) {
  if (isApplyingExpense.value) return;
  applyExpenseToCost.value = value;
  recalculateAllCosts();
}

// ============================================================
// CORE RECALCULATION
// ============================================================
function recalculateAllCosts() {
  if (isApplyingExpense.value) return;
  if (cart.value.length === 0) return;

  isApplyingExpense.value = true;

  try {
    cart.value.forEach(item => {
      const currentCost = item.cost_price || 0;
      const existingBase = baseCosts.value.get(item.product_id);
      if (existingBase === undefined) {
        baseCosts.value.set(item.product_id, currentCost);
      }
    });

    cart.value = cart.value.map(item => {
      const baseCost = baseCosts.value.get(item.product_id) || 0;
      const qty = getQuantity(item);
      
      return {
        ...item,
        cost_price: baseCost,
        line_total: Math.round((baseCost * qty) * 100) / 100,
      };
    });

    if (applyExpenseToCost.value && totalExpense.value > 0) {
      let totalBaseCost = 0;
      cart.value.forEach(item => {
        const baseCost = baseCosts.value.get(item.product_id) || 0;
        const qty = getQuantity(item);
        if (baseCost > 0 && qty > 0) {
          totalBaseCost += baseCost * qty;
        }
      });

      if (totalBaseCost > 0) {
        const ratio = totalExpense.value / totalBaseCost;

        cart.value = cart.value.map(item => {
          const baseCost = baseCosts.value.get(item.product_id) || 0;
          const qty = getQuantity(item);

          if (baseCost === 0 || qty === 0) {
            return item;
          }

          const allocatedExpense = (baseCost * qty) * ratio;
          const newCostPrice = baseCost + (allocatedExpense / qty);
          const newLineTotal = newCostPrice * qty;

          return {
            ...item,
            cost_price: Math.round((newCostPrice + Number.EPSILON) * 100) / 100,
            line_total: Math.round((newLineTotal + Number.EPSILON) * 100) / 100,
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
  finalDiscountAmount.value = data.discountAmount;
  finalBalance.value = data.balance;
}

// ============================================================
// METHODS - SUPPLIER
// ============================================================
function handleSupplierAdded(supplier: any) {
  purchase.value.supplier_id = supplier.id;
}

// ============================================================
// METHODS - NAVIGATION
// ============================================================
function goToList() {
  if (props.embedded) {
    emit('close');
    return;
  }
  router.push('/dashboard/purchases');
}

function refresh() {
  if (productSearchRef.value) {
    productSearchRef.value.refresh();
  }
  recalculateAllCosts();
  showToast('Refreshed!', 'success');
}

function cancelEdit() {
  goToList();
}

function cancelPurchase() {
  if (cart.value.length > 0) {
    if (!confirm('Are you sure you want to cancel? Your cart will be cleared.')) return;
  }
  cart.value = [];
  baseCosts.value.clear();
  goToList();
}

// ============================================================
// QUICK PRODUCT MODAL - COMPLETELY FIXED
// ============================================================
// ============================================================
// QUICK PRODUCT MODAL - COMPLETELY FIXED
// ============================================================
function openQuickProductModal() {
  console.log('🟢 Opening Quick Product Modal');
  showQuickProductModal.value = true;
}

function closeQuickProductModal() {
  console.log('🔴 Closing Quick Product Modal');
  showQuickProductModal.value = false;
}

async function handleQuickProductSaved(product: any) {
  console.log('✅ Product saved callback received:', product);
  
  try {
    // Close the modal
    showQuickProductModal.value = false;
    
    // Validate the product data
    if (!product || !product.id) {
      console.error('❌ Invalid product data received:', product);
      showToast('Product created but could not add to cart. Please search manually.', 'warning');
      // Still refresh the search
      if (productSearchRef.value?.refresh) {
        await productSearchRef.value.refresh();
      }
      return;
    }
    
    console.log('🟢 Product ID:', product.id);
    console.log('🟢 Product Name:', product.name);
    
    // STEP 1: Refresh the product search to include the new product
    if (productSearchRef.value?.refresh) {
      console.log('🔄 Refreshing product search...');
      await productSearchRef.value.refresh();
      console.log('✅ Product search refreshed');
    }
    
    // STEP 2: Wait for DOM update
    await nextTick();
    
    // STEP 3: Try to find the product in search results
    let foundProduct = null;
    
    if (productSearchRef.value?.products) {
      // Try by ID
      foundProduct = productSearchRef.value.products.find((p: any) => p.id === product.id);
      console.log('🔍 Found by ID:', foundProduct ? 'Yes' : 'No');
      
      // If not found, try by name
      if (!foundProduct && product.name) {
        foundProduct = productSearchRef.value.products.find((p: any) => 
          p.name?.toLowerCase() === product.name.toLowerCase()
        );
        console.log('🔍 Found by name:', foundProduct ? 'Yes' : 'No');
      }
    }
    
    // STEP 4: If still not found, fetch directly from API
    if (!foundProduct) {
      console.log('⚠️ Product not in search results, fetching directly...');
      try {
        const response = await api.get(`/products/${product.id}`);
        console.log('📦 Direct fetch response:', response.data);
        
        if (response.data.success && response.data.data) {
          foundProduct = response.data.data;
          console.log('✅ Product fetched directly:', foundProduct);
        }
      } catch (error) {
        console.error('❌ Failed to fetch product:', error);
      }
    }
    
    // STEP 5: Add to cart if found
    if (foundProduct) {
      console.log('🛒 Adding product to cart:', foundProduct.name);
      
      // Use the SAME addToCart function that's used for search results
      addToCart(foundProduct);
      
      showToast(`✅ "${foundProduct.name}" added to cart!`, 'success');
    } else {
      console.error('❌ Product not found anywhere:', product.id);
      showToast('Product created! Please search and add it to cart manually.', 'warning');
    }
    
  } catch (error) {
    console.error('❌ Error in handleQuickProductSaved:', error);
    showToast('Error adding product to cart. Please try again.', 'error');
  }
}

// ============================================================
// METHODS - RESET FORM
// ============================================================
function resetForm() {
  cart.value = [];
  baseCosts.value.clear();
  expenses.value = [];
  applyExpenseToCost.value = false;
  discountType.value = 'fixed';
  discountValue.value = null;
  amountPaid.value = null;
  paymentMethod.value = '';
  customPaymentMethod.value = '';
  notes.value = '';
  purchase.value.supplier_id = null;
  purchase.value.purchase_date = dayjs().format('YYYY-MM-DD');
  purchase.value.invoice_number = '';
  finalGrandTotal.value = 0;
  finalDiscountAmount.value = 0;
  finalBalance.value = 0;
}

// ============================================================
// METHODS - SUBMIT
// ============================================================
async function submitPurchase() {
  if (cart.value.length === 0) {
    showToast('Please add at least one product to the cart', 'warning');
    return;
  }

  if (!purchase.value.supplier_id) {
    showToast('Please select a supplier', 'warning');
    return;
  }

  const hasZeroCost = cart.value.some(item => !item.cost_price || item.cost_price === 0);
  if (hasZeroCost) {
    showToast('Please enter cost price for all products', 'warning');
    return;
  }

  if (shopType.value === 'auto-parts') {
    const hasLocation = cart.value.every(item =>
      item.allocations && item.allocations.length > 0
    );
    if (!hasLocation) {
      showToast('Please assign locations for all products', 'warning');
      return;
    }
  }

  const subtotalValue = subtotal.value;
  const expenseTotalValue = totalExpense.value;
  const discountVal = discountValue.value || 0;
  const discountTypeVal = discountType.value;
  
  let grandTotal = subtotalValue + (applyExpenseToCost.value ? 0 : expenseTotalValue);
  
  if (discountTypeVal === 'percentage') {
    grandTotal = grandTotal - (grandTotal * (discountVal / 100));
  } else {
    grandTotal = grandTotal - discountVal;
  }
  
  grandTotal = Math.max(0, Math.round(grandTotal * 100) / 100);

  const paid = amountPaid.value || 0;
  if (paid > grandTotal) {
    showToast('Amount paid cannot exceed grand total', 'warning');
    return;
  }

  submitting.value = true;
  try {
    const payload: any = {
      supplier_id: purchase.value.supplier_id,
      purchase_date: purchase.value.purchase_date,
      items: cart.value.map(item => {
        const baseItem: any = {
          product_id: item.product_id,
          cost_price: item.cost_price || 0,
          sale_price: item.sale_price || 0,
          line_total: item.line_total || 0,
        };

        if (shopType.value !== 'auto-parts') {
          baseItem.quantity = item.quantity_1 || item.quantity || 0;
          baseItem.quantity_1 = item.quantity_1 || item.quantity || 0;
          baseItem.quantity_2 = item.quantity_2 || 0;
          baseItem.unit_1 = item.unit_1 || 'Bags';
          baseItem.unit_2 = item.unit_2 || 'Kg';
        } else {
          baseItem.quantity = item.quantity || 0;
          baseItem.location_id = item.allocations?.[0]?.location_id || null;
          baseItem.allocations = item.allocations || [];
        }

        return baseItem;
      }),
      expenses: expenses.value,
      expense_total: expenseTotalValue,
      apply_expense_to_cost: applyExpenseToCost.value,
      subtotal: subtotalValue,
      discount_type: discountTypeVal,
      discount_value: discountVal,
      grand_total: grandTotal,
      amount_paid: paid,
      payment_method: paymentMethod.value === 'custom' ? customPaymentMethod.value : paymentMethod.value,
      notes: notes.value,
    };

    let result: any = null;

    if (isEdit.value) {
      const id = purchaseId.value;
      if (id === null || id <= 0) {
        showToast('Invalid purchase ID', 'error');
        return;
      }
      result = await purchaseStore.updatePurchase(id, payload);
      showToast('Purchase updated successfully!', 'success');
    } else {
      result = await purchaseStore.createPurchase(payload);
      showToast('Purchase created successfully!', 'success');
    }

    if (props.embedded) {
      emit('saved', result);
      emit('close');
      return;
    }

    resetForm();
    goToList();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to save purchase';
    showToast(message, 'error');
    console.error('Purchase error:', error);
  } finally {
    submitting.value = false;
  }
}

// ============================================================
// LOAD EDIT DATA
// ============================================================
async function loadPurchaseData() {
  if (!isEdit.value) return;

  loadingData.value = true;
  try {
    const id = purchaseId.value;
    if (id === null || id <= 0) {
      showToast('Invalid purchase ID', 'error');
      goToList();
      return;
    }
    
    const data = await purchaseStore.fetchPurchase(id);
    if (data) {
      purchaseData.value = data;
      purchase.value.supplier_id = data.supplier_id;
      purchase.value.purchase_date = data.purchase_date || dayjs().format('YYYY-MM-DD');
      purchase.value.invoice_number = data.invoice_number;

      /*
      |------------------------------------------------------------------
      | FIX: Group PurchaseItem rows back into one cart line per product.
      |------------------------------------------------------------------
      | A product split across multiple locations is now stored as
      | SEPARATE PurchaseItem rows (one per location) — there is no
      | 'allocations' field on PurchaseItem at all. Previously this map
      | took each row as its own cart line, so a split purchase showed
      | up as duplicate, locationless rows in edit mode instead of one
      | row with its location breakdown restored.
      |
      | Here we group by product_id, sum the quantities/totals, and
      | rebuild 'allocations' from each row's own location_id + quantity
      | so CartTable can prefill the location split exactly like it does
      | when the user builds one manually.
      |------------------------------------------------------------------
      */
      const groupedByProduct = new Map<number, any>();

      (data.items || []).forEach((item: any) => {
        const key = item.product_id;

        if (!groupedByProduct.has(key)) {
          groupedByProduct.set(key, {
            product_id: item.product_id,
            product: item.product,
            quantity: 0,
            cost_price: item.cost_price || 0,
            sale_price: item.unit_price ?? item.sale_price ?? 0,
            line_total: 0,
            allocations: [] as any[],
            quantity_1: 0,
            quantity_2: 0,
            unit_1: item.unit_1 || 'Bags',
            unit_2: item.unit_2 || 'Kg',
          });
        }

        const grouped = groupedByProduct.get(key);
        grouped.quantity += Number(item.quantity) || 0;
        grouped.line_total += Number(item.line_total ?? item.total) || 0;
        grouped.quantity_1 += Number(item.quantity_1) || 0;
        grouped.quantity_2 += Number(item.quantity_2) || 0;

        if (item.location_id) {
          grouped.allocations.push({
            location_id: item.location_id,
            location_name: item.location?.name || 'Unknown',
            allocated_quantity: Number(item.quantity) || 0,
          });
        }
      });

      cart.value = Array.from(groupedByProduct.values()).map((item: any) => {
        baseCosts.value.set(item.product_id, item.cost_price);

        const cartItem: any = {
          product_id: item.product_id,
          product: item.product,
          quantity: item.quantity,
          cost_price: item.cost_price,
          sale_price: item.sale_price,
          line_total: Math.round(item.line_total * 100) / 100,
          allocations: item.allocations,
        };

        const isFeedFodder = item.product?.unit_1 && item.product?.unit_2;
        if (isFeedFodder) {
          cartItem.quantity_1 = item.quantity_1;
          cartItem.quantity_2 = item.quantity_2;
          cartItem.unit_1 = item.unit_1;
          cartItem.unit_2 = item.unit_2;
        }

        return cartItem;
      });

      expenses.value = data.expenses || [];
      applyExpenseToCost.value = data.apply_expense_to_cost || false;
      discountType.value = data.discount_type || 'fixed';
      discountValue.value = data.discount_value || null;
      amountPaid.value = data.amount_paid || null;
      paymentMethod.value = data.payment_method || '';
      notes.value = data.notes || '';

      recalculateAllCosts();
    }
  } catch (error) {
    showToast('Failed to load purchase data', 'error');
    goToList();
  } finally {
    loadingData.value = false;
  }
}

// ============================================================
// LOAD CATEGORIES AND BRANDS FOR QUICK PRODUCT
// ============================================================
async function loadCategoriesAndBrands() {
  try {
    console.log('🟢 Loading categories and brands...');
    const [catResponse, brandResponse] = await Promise.all([
      api.get('/categories', { params: { active_only: true, limit: 100 } }),
      api.get('/brands', { params: { active_only: true, limit: 100 } })
    ]);
    
    if (catResponse.data.success) {
      let catData = catResponse.data.data;
      if (catData && typeof catData === 'object' && catData.data && Array.isArray(catData.data)) {
        catData = catData.data;
      }
      categories.value = Array.isArray(catData) ? catData : [];
      console.log('✅ Categories loaded:', categories.value.length);
    } else {
      console.warn('⚠️ Categories response not successful:', catResponse.data);
      categories.value = [];
    }
    
    if (brandResponse.data.success) {
      let brandData = brandResponse.data.data;
      if (brandData && typeof brandData === 'object' && brandData.data && Array.isArray(brandData.data)) {
        brandData = brandData.data;
      }
      brands.value = Array.isArray(brandData) ? brandData : [];
      console.log('✅ Brands loaded:', brands.value.length);
    } else {
      console.warn('⚠️ Brands response not successful:', brandResponse.data);
      brands.value = [];
    }
  } catch (error) {
    console.error('❌ Error loading categories/brands:', error);
    categories.value = [];
    brands.value = [];
    throw error;
  }
}

// ============================================================
// WATCHERS
// ============================================================
watch(() => cart.value.length, () => {
  recalculateAllCosts();
});

/*
| FIX: removed the previous `watch(() => route.path, ...)` here.
| It reloaded purchase data whenever the GLOBAL route changed — but
| since this app can keep multiple tab instances of this component
| mounted at once sharing one router, that fired for reasons that
| had nothing to do with this instance: the redirect after a
| successful save, or simply switching to an unrelated tab. Combined
| with isEdit being permanently true (see purchaseId above), this
| caused "Invalid purchase ID" to fire repeatedly until the tab was
| closed. Data is loaded once in onMounted using the id captured at
| creation time, which is all this instance ever needs.
*/

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(async () => {
  await loadCategoriesAndBrands();
  if (isEdit.value) {
    await loadPurchaseData();
  }
});
</script>

<style scoped>
.purchase-create {
  display: flex;
  flex-direction: column;
  height: 100%;
  padding: 0;
  overflow: hidden;
}

.top-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 16px;
  background: white;
  border-bottom: 1px solid #e5e7eb;
  flex-shrink: 0;
}

.top-bar-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.top-bar-left h2 {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.invoice-number {
  font-size: 13px;
  color: #059669;
  font-weight: 500;
}

.top-bar-right {
  display: flex;
  gap: 8px;
}

.btn-outline {
  padding: 4px 12px;
  background: transparent;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-outline:hover {
  background: #f3f4f6;
}

.btn-outline-danger {
  padding: 4px 12px;
  background: transparent;
  border: 1px solid #dc2626;
  border-radius: 4px;
  font-size: 12px;
  color: #dc2626;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-outline-danger:hover {
  background: #fee2e2;
}

.btn-quick-product {
  padding: 4px 12px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-quick-product:hover {
  background: #047857;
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

.purchase-content {
  display: flex;
  gap: 16px;
  flex: 1;
  padding: 12px 16px;
  overflow: hidden;
}

.left-column {
  flex: 2;
  display: flex;
  flex-direction: column;
  gap: 12px;
  overflow: hidden;
}

.right-column {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 280px;
  overflow-y: auto;
}

.supplier-date-row {
  display: flex;
  gap: 12px;
  flex-shrink: 0;
}

.supplier-date-row .form-input {
  flex: 1;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  height: 34px;
}

.supplier-date-row .form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.action-buttons {
  display: flex;
  gap: 8px;
  padding-top: 12px;
  border-top: 1px solid #e5e7eb;
}

.btn-primary {
  padding: 8px 24px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
  flex: 1;
}

.btn-primary:hover:not(:disabled) {
  background: #047857;
}

.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-secondary {
  padding: 8px 20px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-secondary:hover {
  background: #e5e7eb;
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

@media (max-width: 768px) {
  .purchase-content {
    flex-direction: column;
    overflow-y: auto;
  }

  .right-column {
    min-width: 0;
  }

  .top-bar {
    flex-wrap: wrap;
    gap: 8px;
  }

  .top-bar-left {
    width: 100%;
  }

  .top-bar-right {
    width: 100%;
    justify-content: flex-start;
  }
}
</style>