<template>
  <AppModal
    :model-value="show"
    :title="`Invoice #${sale?.invoice_number || ''}`"
    size="xl"
    @close="close"
  >
    <template #body>
      <div class="receipt-modal">
        <!-- Toggle between Thermal and A4 -->
        <div class="print-toggle">
          <button
            class="toggle-btn"
            :class="{ active: printType === 'thermal' }"
            @click="printType = 'thermal'"
          >
            🧾 Thermal (80mm)
          </button>
          <button
            class="toggle-btn"
            :class="{ active: printType === 'a4' }"
            @click="printType = 'a4'"
          >
            📄 A4 Invoice
          </button>
        </div>

        <!-- Preview -->
        <div class="preview-container">
          <div v-if="printType === 'thermal'">
            <ThermalReceipt ref="thermalRef" :sale="saleData" :shop="shop" />
          </div>
          <div v-else>
            <A4Invoice ref="a4Ref" :sale="saleData" :shop="shop" />
          </div>
        </div>
      </div>
    </template>

    <template #footer>
      <div class="footer-actions">
        <button class="btn-close" @click="close">Close</button>
        <button class="btn-save-pdf" @click="savePDF">💾 Save PDF</button>
        <button class="btn-print" @click="printInvoice">🖨️ Print</button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { useShopStore } from '@/stores/shop';
import AppModal from '@/components/common/AppModal.vue';
import ThermalReceipt from '@/components/pdf/ThermalReceipt.vue';
import A4Invoice from '@/components/pdf/A4Invoice.vue';
import { generateInvoicePDF, downloadPDF, printPDF } from '@/utils/pdfGenerator';

const props = defineProps<{
  show: boolean;
  sale: any;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const shopStore = useShopStore();
const printType = ref<'thermal' | 'a4'>('thermal');
const thermalRef = ref<InstanceType<typeof ThermalReceipt> | null>(null);
const a4Ref = ref<InstanceType<typeof A4Invoice> | null>(null);

// ✅ Ensure sale data is properly formatted
const saleData = computed(() => {
  const sale = props.sale || {};
  return {
    ...sale,
    invoice_number: sale.invoice_number || `INV-${sale.id || ''}`,
    subtotal: Number(sale.subtotal) || 0,
    discount_value: Number(sale.discount_value) || 0,
    grand_total: (Number(sale.subtotal) || 0) - (Number(sale.discount_value) || 0) + (Number(sale.expense_total) || 0),
    amount_paid: Number(sale.amount_paid) || 0,
    balance: Number(sale.balance) || 0,
    items: sale.items || sale.sale_items || [],
    customer: sale.customer || { name: 'Walk-in Customer' },
    payment_method: sale.payment_method || 'Cash',
    created_at: sale.created_at || sale.sale_date || new Date().toISOString(),
    notes: sale.notes || '',
    shop_type: sale.shop_type || shopStore.currentShopType || 'auto-parts',
  };
});

const shop = computed(() => ({
  name: shopStore.currentShop?.name || 'EasyShop POS',
  address: shopStore.currentShop?.address || '',
  phone: shopStore.currentShop?.phone || '',
  email: shopStore.currentShop?.email || '',
  tax_number: shopStore.currentShop?.tax_number || '',
  logo: shopStore.currentShop?.logo || '',
}));

function close() {
  emit('close');
}

async function savePDF() {
  try {
    const doc = generateInvoicePDF({
      shop: shop.value,
      sale: saleData.value,
      type: printType.value,
    });
    downloadPDF(doc, `Invoice_${saleData.value.invoice_number || 'sale'}.pdf`);
  } catch (error) {
    console.error('Error generating PDF:', error);
  }
}

async function printInvoice() {
  try {
    const doc = generateInvoicePDF({
      shop: shop.value,
      sale: saleData.value,
      type: printType.value,
    });
    printPDF(doc);
  } catch (error) {
    console.error('Error printing:', error);
  }
}

watch(() => props.show, (val) => {
  if (val) {
    printType.value = 'thermal';
  }
});
</script>

<style scoped>
.receipt-modal {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.print-toggle {
  display: flex;
  gap: 8px;
  justify-content: center;
  flex-shrink: 0;
}

.toggle-btn {
  padding: 6px 16px;
  border: 1px solid #000;
  background: white;
  cursor: pointer;
  font-size: 12px;
  transition: all 0.2s;
}

.toggle-btn.active {
  background: #000;
  color: white;
}

.toggle-btn:hover:not(.active) {
  background: #f0f0f0;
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
</style>