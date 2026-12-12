<template>
  <!-- In a tab (inline): same design, dates, Save PDF and Print, without the pop-up -->
  <div v-if="inline" class="ledger-page">
      <div class="ledger-modal">
      <!-- Dates (not part of the printed ledger) -->
      <div class="sl-filter">
        <label>From <input v-model="dateRange.startDate" type="date" @change="loadLedger" /></label>
        <label>To <input v-model="dateRange.endDate" type="date" @change="loadLedger" /></label>
        <button type="button" @click="setRange('month')">This month</button>
        <button type="button" @click="setRange('last')">Last month</button>
        <button type="button" @click="setRange('year')">This year</button>
        <button type="button" @click="setRange('all')">All</button>
        <span v-if="dateRange.startDate || dateRange.endDate" class="sl-period">Showing {{ dateRange.startDate || 'start' }} to {{ dateRange.endDate || 'today' }}</span>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <span>Loading ledger data...</span>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="error-state">
        <span class="error-icon">⚠️</span>
        <p>{{ error }}</p>
        <button class="btn-retry" @click="loadLedger">Retry</button>
      </div>

      <!-- Preview -->
      <div v-else class="preview-container">
        <SupplierLedgerPDF
          ref="ledgerRef"
          :supplier="displaySupplier"
          :transactions="displayTransactions"
          :summary="displaySummary"
          :shop="shop"
        />
      </div>
    </div>
    <div class="ledger-page-actions">
      <div class="footer-actions">
      <button class="btn-close" @click="close">Close</button>
      <button class="btn-save-pdf" :disabled="loading || !displayTransactions.length" @click="savePDF">
         Save PDF
      </button>
      <button class="btn-print" :disabled="loading || !displayTransactions.length" @click="printLedger">
         Print
      </button>
    </div>
    </div>
  </div>
  <AppModal
    v-else
    :model-value="show"
    :title="`Ledger - ${supplierName}`"
    size="xl"
    @close="close"
  >
    <template #body>
      <div class="ledger-modal">
        <!-- Dates (not part of the printed ledger) -->
        <div class="sl-filter">
          <label>From <input v-model="dateRange.startDate" type="date" @change="loadLedger" /></label>
          <label>To <input v-model="dateRange.endDate" type="date" @change="loadLedger" /></label>
          <button type="button" @click="setRange('month')">This month</button>
          <button type="button" @click="setRange('last')">Last month</button>
          <button type="button" @click="setRange('year')">This year</button>
          <button type="button" @click="setRange('all')">All</button>
          <span v-if="dateRange.startDate || dateRange.endDate" class="sl-period">Showing {{ dateRange.startDate || 'start' }} to {{ dateRange.endDate || 'today' }}</span>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="loading-state">
          <div class="spinner"></div>
          <span>Loading ledger data...</span>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="error-state">
          <span class="error-icon">⚠️</span>
          <p>{{ error }}</p>
          <button class="btn-retry" @click="loadLedger">Retry</button>
        </div>

        <!-- Preview -->
        <div v-else class="preview-container">
          <SupplierLedgerPDF
            ref="ledgerRef"
            :supplier="displaySupplier"
            :transactions="displayTransactions"
            :summary="displaySummary"
            :shop="shop"
          />
        </div>
      </div>
    </template>

    <template #footer>
      <div class="footer-actions">
        <button class="btn-close" @click="close">Close</button>
        <button class="btn-save-pdf" :disabled="loading || !displayTransactions.length" @click="savePDF">
           Save PDF
        </button>
        <button class="btn-print" :disabled="loading || !displayTransactions.length" @click="printLedger">
           Print
        </button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import AppModal from '@/components/common/AppModal.vue';
import SupplierLedgerPDF from '@/components/pdf/SupplierLedgerPDF.vue';
import html2canvas from 'html2canvas';
import jsPDF from 'jspdf';
import { purchaseApi } from '@/api/purchases';

const props = defineProps<{
  show: boolean;
  supplier: any;
  inline?: boolean; // shown inside a tab instead of a pop-up
}>();

// From / To dates (empty = all). Before From = opening balance row.
const dateRange = ref({ startDate: '', endDate: '' });
const isoDate = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
function setRange(key: 'month' | 'last' | 'year' | 'all') {
  const n = new Date();
  if (key === 'month') dateRange.value = { startDate: isoDate(new Date(n.getFullYear(), n.getMonth(), 1)), endDate: isoDate(n) };
  if (key === 'last') dateRange.value = { startDate: isoDate(new Date(n.getFullYear(), n.getMonth() - 1, 1)), endDate: isoDate(new Date(n.getFullYear(), n.getMonth(), 0)) };
  if (key === 'year') dateRange.value = { startDate: isoDate(new Date(n.getFullYear(), 0, 1)), endDate: isoDate(n) };
  if (key === 'all') dateRange.value = { startDate: '', endDate: '' };
  loadLedger();
}

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const loading = ref(false);
const error = ref('');
const ledgerRef = ref<any>(null);

const localTransactions = ref<any[]>([]);
const localSummary = ref({
  totalPurchases: 0,
  totalPaid: 0,
  balance: 0,
  transactionCount: 0,
  totalDebit: 0,
  totalCredit: 0,
});
const localSupplier = ref<any>(null);

const supplierName = computed(() => {
  return localSupplier.value?.name || props.supplier?.name || 'Supplier';
});

const displaySupplier = computed(() => {
  return localSupplier.value || props.supplier;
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

function close() {
  console.log('[DEBUG Modal] close() event emitted');
  emit('close');
}

async function loadLedger() {
  console.log('[DEBUG Modal] loadLedger() invoked. Received props.supplier:', props.supplier);

  // Safely extract ID from primitive number/string or nested object
  const supplierId =
    typeof props.supplier === 'object'
      ? (props.supplier?.id || props.supplier?.supplier_id)
      : props.supplier;

  console.log('[DEBUG Modal] Extracted Supplier ID:', supplierId);

  if (!supplierId) {
    console.error('[DEBUG Modal] BAILED OUT: No supplier ID found in props!');
    error.value = 'No supplier selected';
    return;
  }

  loading.value = true;
  error.value = '';

  try {
    console.log('[DEBUG Modal] Dispatching purchaseApi.getSupplierLedger for ID:', supplierId);
    const response = await purchaseApi.getSupplierLedger(supplierId, {
      start_date: dateRange.value.startDate || undefined,
      end_date: dateRange.value.endDate || undefined,
    });
    console.log('[DEBUG Modal] Raw API Response:', response);

    if (response.data && (response.data.success || response.status === 200)) {
      const payload = response.data.data || response.data;
      console.log('[DEBUG Modal] Extracted Payload:', payload);

      localSupplier.value = payload.supplier || props.supplier;
      localTransactions.value = payload.transactions || payload.ledger || [];

      console.log('[DEBUG Modal] Set localTransactions (count):', localTransactions.value.length);
      console.log('[DEBUG Modal] Sample Transaction Row:', localTransactions.value[0] || 'None');

      if (payload.summary) {
        localSummary.value = {
          totalPurchases: Number(payload.summary.totalPurchases ?? payload.summary.totalDebit ?? 0),
          totalPaid: Number(payload.summary.totalPaid ?? payload.summary.totalCredit ?? 0),
          balance: Number(payload.summary.balance ?? 0),
          transactionCount: payload.summary.transactionCount ?? localTransactions.value.length,
          totalDebit: Number(payload.summary.totalDebit ?? payload.summary.totalPurchases ?? 0),
          totalCredit: Number(payload.summary.totalCredit ?? payload.summary.totalPaid ?? 0),
        };
      } else {
        const totalPurchases = localTransactions.value.reduce(
          (sum: number, tx: any) => sum + Number(tx.debit || (tx.type === 'purchase' ? tx.amount : 0) || 0),
          0
        );

        const totalPaid = localTransactions.value.reduce(
          (sum: number, tx: any) => sum + Number(tx.credit || (tx.type === 'payment' ? tx.amount : 0) || 0),
          0
        );

        const lastTx = localTransactions.value[localTransactions.value.length - 1];

        localSummary.value = {
          totalPurchases,
          totalPaid,
          balance: payload.current_balance ?? (lastTx ? Number(lastTx.balance ?? 0) : totalPurchases - totalPaid),
          transactionCount: localTransactions.value.length,
          totalDebit: totalPurchases,
          totalCredit: totalPaid,
        };
      }

      console.log('[DEBUG Modal] Computed Summary:', localSummary.value);

      if (localTransactions.value.length === 0) {
        showToast('No transactions found for this supplier', 'info');
      } else {
        showToast(`${localTransactions.value.length} transactions found`, 'success');
      }
    } else {
      error.value = response.data?.message || 'Failed to load ledger';
      console.error('[DEBUG Modal] API reported failure:', error.value);
      showToast(error.value, 'error');
    }
  } catch (err: any) {
    console.error('[DEBUG Modal] Exception caught in loadLedger:', err);
    error.value = err.response?.data?.message || 'Failed to load ledger';
    showToast(error.value, 'error');
  } finally {
    loading.value = false;
    console.log('[DEBUG Modal] loadLedger() finished. Loading set to false.');
  }
}

async function generatePDF() {
  await nextTick();
  console.log('[DEBUG Modal] generatePDF() triggered. Raw ledgerRef value:', ledgerRef.value);

  const element = ledgerRef.value?.ledgerRef || ledgerRef.value?.$el || ledgerRef.value;
  console.log('[DEBUG Modal] Extracted target DOM Element for html2canvas:', element);

  if (!element) {
    console.error('[DEBUG Modal] Target DOM element for PDF generation is null or undefined!');
    showToast('Unable to generate PDF', 'error');
    return null;
  }

  try {
    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      backgroundColor: '#ffffff',
      logging: false,
      onclone: (doc: Document) => {
        const images = doc.querySelectorAll('img');
        images.forEach((img: HTMLImageElement) => {
          img.setAttribute('crossOrigin', 'anonymous');
          img.onerror = function () {
            (this as HTMLImageElement).style.display = 'none';
          };
        });
      },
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
  }
}

async function savePDF() {
  const pdf = await generatePDF();
  if (pdf) {
    pdf.save(`Supplier_Ledger_${displaySupplier.value?.name || 'supplier'}.pdf`);
    showToast('PDF saved successfully!', 'success');
  }
}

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

onMounted(() => {
  console.log('[DEBUG Modal] Component mounted. props.show:', props.show, 'props.supplier:', props.supplier);
});

watch(
  () => props.show,
  (val) => {
    console.log('[DEBUG Modal] Watcher triggered with props.show =', val);
    if (val) {
      localTransactions.value = [];
      localSummary.value = {
        totalPurchases: 0,
        totalPaid: 0,
        balance: 0,
        transactionCount: 0,
        totalDebit: 0,
        totalCredit: 0,
      };
      localSupplier.value = null;
      error.value = '';
      loadLedger();
    }
  },
  { immediate: true }
);
</script>

<style scoped>
.ledger-page { display: flex; flex-direction: column; gap: 12px; padding: 12px; height: 100%; overflow: auto; }
.ledger-page .preview-container { max-height: none; }
.ledger-page-actions { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #e5e7eb; padding: 10px 0 2px; }
.sl-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 12px; padding: 8px 10px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; }
.sl-filter label { display: inline-flex; gap: 4px; align-items: center; color: #4b5563; }
.sl-filter input { height: 28px; padding: 0 6px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12px; }
.sl-filter button { height: 28px; padding: 0 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; font-size: 12px; }
.sl-filter button:hover { background: #f3f4f6; }
.sl-period { margin-left: auto; color: #6b7280; }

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
  to {
    transform: rotate(360deg);
  }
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

.btn-save-pdf:hover:not(:disabled) {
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

.btn-print:hover:not(:disabled) {
  background: #333;
}

.btn-save-pdf:disabled,
.btn-print:disabled {
  opacity: 0.5;
  cursor: not-allowed;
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