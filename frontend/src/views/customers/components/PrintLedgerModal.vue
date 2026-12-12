<template>
  <!-- In a tab (inline): same design, dates, Save PDF and Print, without the pop-up -->
  <div v-if="inline" class="ledger-page">
      <div class="ledger-modal">
      <!-- Loading State -->
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <span>Loading ledger data...</span>
      </div>

      <!-- Error State -->
      <div v-else-if="error" class="error-state">
        <span class="error-icon">⚠️</span>
        <p>{{ error }}</p>
        <button class="btn-retry" @click="loadLedger">Retry</button>
      </div>

      <!-- PDF Preview -->
      <div v-else class="preview-container">
<CustomerLedgerPDF
  ref="ledgerRef"
  v-model="dateRange"
  :customer="displayCustomer"
  :transactions="displayTransactions"
  :summary="displaySummary"
  :shop="shop"
  @filter-change="handleFilterChange"
/>
      </div>
    </div>
    <div class="ledger-page-actions">
      <div class="footer-actions">
      <button class="btn-close" @click="close">Close</button>
      <button class="btn-save-pdf" @click="savePDF">Save PDF</button>
      <button class="btn-print" @click="printLedger"> Print</button>
    </div>
    </div>
  </div>
  <AppModal
    v-else
    :model-value="show"
    :title="`Ledger - ${customerName}`"
    size="xl"
    @close="close"
  >
    <template #body>
      <div class="ledger-modal">
        <!-- Loading State -->
        <div v-if="loading" class="loading-state">
          <div class="spinner"></div>
          <span>Loading ledger data...</span>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="error-state">
          <span class="error-icon">⚠️</span>
          <p>{{ error }}</p>
          <button class="btn-retry" @click="loadLedger">Retry</button>
        </div>

        <!-- PDF Preview -->
        <div v-else class="preview-container">
<CustomerLedgerPDF
  ref="ledgerRef"
  v-model="dateRange"
  :customer="displayCustomer"
  :transactions="displayTransactions"
  :summary="displaySummary"
  :shop="shop"
  @filter-change="handleFilterChange"
/>
        </div>
      </div>
    </template>

    <template #footer>
      <div class="footer-actions">
        <button class="btn-close" @click="close">Close</button>
        <button class="btn-save-pdf" @click="savePDF">Save PDF</button>
        <button class="btn-print" @click="printLedger"> Print</button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import AppModal from '@/components/common/AppModal.vue';
import CustomerLedgerPDF from '@/components/pdf/CustomerLedgerPDF.vue';
import html2canvas from 'html2canvas';
import jsPDF from 'jspdf';
import api from '@/api';

const props = defineProps<{
  show: boolean;
  customer: any;
  inline?: boolean; // shown inside a tab instead of a pop-up
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const loading = ref(false);
const error = ref('');
const ledgerRef = ref<any>(null);

const localTransactions = ref<any[]>([]);
const localSummary = ref({
  totalSales: 0,
  totalPaid: 0,
  balance: 0,
  transactionCount: 0,
  totalDebit: 0,
  totalCredit: 0,
});
const localCustomer = ref<any>(null);
const dateRange = ref({
  startDate: '',
  endDate: ''
});

// ============================================================
// COMPUTED
// ============================================================
const customerName = computed(() => {
  return localCustomer.value?.name || props.customer?.name || 'Customer';
});

const displayCustomer = computed(() => {
  return localCustomer.value || props.customer;
});

const displayTransactions = computed(() => {
  return localTransactions.value || [];
});

const displaySummary = computed(() => {
  return localSummary.value;
});

const shop = computed(() => ({
  name: shopStore.currentShop?.name || 'EasyShop POS',
  address: shopStore.currentShop?.address || '',
  phone: shopStore.currentShop?.phone || '',
  email: shopStore.currentShop?.email || '',
  tax_number: shopStore.currentShop?.tax_number || '',
  logo: shopStore.shopLogoUrl || '',
}));

// ============================================================
// CLOSE
// ============================================================
function close() {
  console.log('[DEBUG Modal] close() event emitted');
  emit('close');
}

// ============================================================
// LOAD LEDGER
// ============================================================
async function loadLedger() {
  const customerId =
    typeof props.customer === 'object'
      ? (props.customer?.id || props.customer?.customer_id)
      : props.customer;

  if (!customerId) return;

  loading.value = true;
  error.value = '';

  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) {
      error.value = 'No shop selected';
      loading.value = false;
      return;
    }

    const response = await api.get(`/customers/${customerId}/ledger`, {
      params: { 
        shop_id: shopId,
        start_date: dateRange.value.startDate,
        end_date: dateRange.value.endDate
      },
      headers: {
        'X-Shop-Id': String(shopId),
      },
    });

    if (response.data && (response.data.success || response.status === 200)) {
      const payload = response.data.data || response.data;
      localCustomer.value = payload.customer || props.customer;
      localTransactions.value = payload.transactions || payload.ledger || [];

      if (payload.summary) {
        localSummary.value = {
          totalSales: Number(payload.summary.totalSales ?? payload.summary.totalDebit ?? 0),
          totalPaid: Number(payload.summary.totalPaid ?? payload.summary.totalCredit ?? 0),
          balance: Number(payload.summary.balance ?? 0),
          transactionCount: payload.summary.transactionCount ?? localTransactions.value.length,
          totalDebit: Number(payload.summary.totalDebit ?? payload.summary.totalSales ?? 0),
          totalCredit: Number(payload.summary.totalCredit ?? payload.summary.totalPaid ?? 0),
        };
      }
    } else {
      error.value = response.data?.message || 'Failed to load ledger';
    }
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Failed to load ledger';
  } finally {
    loading.value = false;
  }
}

// Handle filter updates coming from CustomerLedgerPDF component
function handleFilterChange(dates: { startDate: string; endDate: string }) {
  dateRange.value = dates;
  loadLedger();
}
// ============================================================
// GENERATE PDF
// ============================================================
async function generatePDF() {
  await nextTick();
  
  // Hide filter bar for the canvas snapshot
  const filterBar = ledgerRef.value?.$el?.querySelector('.filter-bar') || document.querySelector('.filter-bar');
  if (filterBar) filterBar.style.display = 'none';

  const element = ledgerRef.value?.ledgerRef || ledgerRef.value?.$el || ledgerRef.value;

  try {
    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      backgroundColor: '#ffffff',
      logging: false,
    });

    const imgData = canvas.toDataURL('image/png');
    const pdf = new jsPDF('p', 'mm', 'a4');
    const pdfWidth = pdf.internal.pageSize.getWidth();
    const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

    pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
    return pdf;
  } catch (error) {
    console.error('[DEBUG Modal] Error generating PDF canvas:', error);
    showToast('Failed to generate PDF', 'error');
    return null;
  } finally {
    // Restore filter bar visibility after capture
    if (filterBar) filterBar.style.display = '';
  }
}
// ============================================================
// SAVE PDF
// ============================================================
async function savePDF() {
  const pdf = await generatePDF();
  if (pdf) {
    pdf.save(`Customer_Ledger_${displayCustomer.value?.name || 'customer'}.pdf`);
    showToast('PDF saved successfully!', 'success');
  }
}

// ============================================================
// PRINT LEDGER
// ============================================================
async function printLedger() {
  const pdf = await generatePDF();
  if (pdf) {
    const pdfData = pdf.output('bloburl');
    const win = window.open(pdfData, '_blank');
    if (win) {
      win.onload = function () {
        win.print();
      };
    } else {
      showToast('Please allow popups to print', 'warning');
    }
  }
}

// ============================================================
// LIFECYCLE & WATCHERS
// ============================================================
onMounted(() => {
  console.log('[DEBUG Modal] Component mounted. props.show:', props.show, 'props.customer:', props.customer);
});

watch(
  () => props.show,
  (val) => {
    console.log('[DEBUG Modal] Watcher triggered with props.show =', val);
    if (val) {
      localTransactions.value = [];
      localSummary.value = {
        totalSales: 0,
        totalPaid: 0,
        balance: 0,
        transactionCount: 0,
        totalDebit: 0,
        totalCredit: 0,
      };
      localCustomer.value = null;
      error.value = '';
      loadLedger();
    }
  },
  { immediate: true }
);

watch(
  () => props.customer?.id,
  (newId, oldId) => {
    if (newId && newId !== oldId && props.show) {
      loadLedger();
    }
  }
);
</script>

<style scoped>
.ledger-page { display: flex; flex-direction: column; gap: 12px; padding: 12px; height: 100%; overflow: auto; }
.ledger-page .preview-container { max-height: none; }
.ledger-page-actions { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #e5e7eb; padding: 10px 0 2px; }

.ledger-modal {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #6b7280;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e5e7eb;
  border-top-color: #059669;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin-bottom: 12px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.error-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #6b7280;
}

.error-icon {
  font-size: 48px;
  margin-bottom: 12px;
}

.error-state p {
  margin: 0 0 12px 0;
  font-size: 14px;
  color: #dc2626;
}

.btn-retry {
  padding: 6px 20px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
}

.btn-retry:hover {
  background: #047857;
}

.preview-container {
  display: flex;
  justify-content: center;
  max-height: 70vh;
  overflow-y: auto;
  padding: 8px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
}

.footer-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
}

.btn-close {
  padding: 6px 16px;
  background: #f0f0f0;
  border: 1px solid #000;
  cursor: pointer;
  font-size: 12px;
}

.btn-save-pdf {
  padding: 6px 16px;
  background: #000;
  color: white;
  border: 1px solid #000;
  cursor: pointer;
  font-size: 12px;
}

.btn-save-pdf:hover {
  background: #333;
}

.btn-print {
  padding: 6px 16px;
  background: #000;
  color: white;
  border: 1px solid #000;
  cursor: pointer;
  font-size: 12px;
}

.btn-print:hover {
  background: #333;
}

@media (max-width: 768px) {
  .ledger-modal {
    gap: 8px;
  }

  .preview-container {
    max-height: 60vh;
    padding: 4px;
  }

  .footer-actions {
    flex-wrap: wrap;
    gap: 4px;
  }

  .footer-actions button {
    font-size: 11px;
    padding: 4px 12px;
  }
}
</style>