<template>
  <AppModal
    :model-value="show"
    :title="`Purchase Bill #${purchase?.purchase_number || purchase?.invoice_number || ''}`"
    size="xl"
    @close="close"
  >
    <template #body>
      <div class="invoice-modal">
        <div class="preview-container">
          <PurchaseInvoice ref="invoiceRef" :purchase="purchaseData" :shop="shop" />
        </div>
      </div>
    </template>

    <template #footer>
      <div class="footer-actions">
        <button class="btn-close" @click="close">Close</button>
        <button class="btn-save-pdf" @click="savePDF"> Save PDF</button>
        <button class="btn-print" @click="printInvoice"> Print</button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue';
import { useShopStore } from '@/stores/shop';
import AppModal from '@/components/common/AppModal.vue';
import PurchaseInvoice from '@/components/pdf/SupplierBillPDF.vue';
import html2canvas from 'html2canvas';
import jsPDF from 'jspdf';

const props = defineProps<{
  show: boolean;
  purchase: any;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const shopStore = useShopStore();
const invoiceRef = ref<InstanceType<typeof PurchaseInvoice> | null>(null);

const purchaseData = computed(() => {
  const purchase = props.purchase || {};
  return {
    ...purchase,
    purchase_number: purchase.purchase_number || purchase.invoice_number || `PO-${purchase.id || ''}`,
    subtotal: Number(purchase.subtotal) || 0,
    discount_value: Number(purchase.discount_value) || 0,
    expense_total: Number(purchase.expense_total) || 0,
    grand_total: (Number(purchase.subtotal) || 0) - (Number(purchase.discount_value) || 0) + (Number(purchase.expense_total) || 0),
    amount_paid: Number(purchase.amount_paid) || 0,
    balance: Number(purchase.balance) || 0,
    items: purchase.items || purchase.purchase_items || [],
    supplier: purchase.supplier || { name: 'Walk-in Supplier' },
    payment_method: purchase.payment_method || 'Cash',
    created_at: purchase.created_at || purchase.purchase_date || new Date().toISOString(),
    notes: purchase.notes || '',
    shop_type: purchase.shop_type || shopStore.currentShopType || 'auto-parts',
    expenses: purchase.expenses || purchase.purchase_expenses || [],
  };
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
  emit('close');
}

async function generatePDF() {
  const element = invoiceRef.value?.invoiceRef;

  if (!element) {
    console.error('Element not found');
    return null;
  }

  try {
    await nextTick();

    const canvas = await html2canvas(element, {
      scale: 3,
      useCORS: true,
      allowTaint: true,
      backgroundColor: '#ffffff',
      logging: false,
      width: element.scrollWidth,
      height: element.scrollHeight,
      windowWidth: element.scrollWidth,
      windowHeight: element.scrollHeight,
    });

    const imgData = canvas.toDataURL('image/png');
    const pdf = new jsPDF({
      orientation: 'portrait',
      unit: 'mm',
      format: 'a4',
    });

    const pdfWidth = pdf.internal.pageSize.getWidth();
    const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

    pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
    return pdf;
  } catch (error) {
    console.error('Error generating PDF:', error);
    return null;
  }
}

async function savePDF() {
  try {
    const pdf = await generatePDF();
    if (pdf) {
      pdf.save(`PurchaseBill_${purchaseData.value.purchase_number || 'purchase'}.pdf`);
    }
  } catch (error) {
    console.error('Error saving PDF:', error);
  }
}

async function printInvoice() {
  try {
    const pdf = await generatePDF();
    if (pdf) {
      const pdfData = pdf.output('bloburl');
      const win = window.open(pdfData, '_blank');
      if (win) {
        win.onload = function() {
          win.print();
        };
      }
    }
  } catch (error) {
    console.error('Error printing:', error);
  }
}

watch(() => props.show, (val) => {
  if (val) {
    // Reset any state if needed
  }
});
</script>

<style scoped>
.invoice-modal {
  display: flex;
  flex-direction: column;
  gap: 12px;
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

.btn-close:hover {
  background: #e0e0e0;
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