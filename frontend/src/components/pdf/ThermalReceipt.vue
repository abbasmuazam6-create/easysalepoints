<template>
  <div class="thermal-receipt" ref="receiptRef">
    <div class="receipt-content">

      <!-- =========================
           SHOP HEADER
      ========================== -->
      <div class="shop-header">
        <h2>{{ shop.name || 'EasyShop POS' }}</h2>

        <p v-if="shop.address">
          {{ shop.address }}
        </p>

        <p v-if="shop.phone">
          Phone: {{ shop.phone }}
        </p>

        <p v-if="shop.tax_number">
          Tax: {{ shop.tax_number }}
        </p>
      </div>


      <hr class="divider" />


      <!-- =========================
           INVOICE INFO
      ========================== -->
      <div class="invoice-info">

        <div class="info-row">
          <span class="label">Invoice:</span>
          <span class="value">
            #{{ sale.invoice_number || 'N/A' }}
          </span>
        </div>

        <div class="info-row">
          <span class="label">Date:</span>
          <span class="value">
            {{ formatDate(sale.created_at || sale.date) }}
          </span>
        </div>

        <div class="info-row">
          <span class="label">Customer:</span>
          <span class="value">
            {{ sale.customer?.name || 'Walk-in' }}
          </span>
        </div>

        <div
          v-if="sale.customer?.phone"
          class="info-row"
        >
          <span class="label">Phone:</span>
          <span class="value">
            {{ sale.customer.phone }}
          </span>
        </div>

        <div class="info-row">
          <span class="label">Payment:</span>
          <span class="value">
            {{ sale.payment_method || 'Cash' }}
          </span>
        </div>

      </div>


      <hr class="divider" />


      <!-- =========================
           ITEMS
           QTY REMOVED COMPLETELY
      ========================== -->
      <div
        class="items"
        :class="{ 'fodder-items': isFodder }"
      >

        <!-- Header -->
        <div class="item-header">

          <span class="col-name">
            Item
          </span>

          <!-- FODDER ONLY -->
          <span
            v-if="isFodder"
            class="col-bags"
          >
            Bags
          </span>

          <span
            v-if="isFodder"
            class="col-kg"
          >
            Kg
          </span>

          <span class="col-price">
            Price
          </span>

          <span class="col-total">
            Total
          </span>

        </div>


        <!-- Item Rows -->
        <div
          v-for="(item, index) in saleItems"
          :key="index"
          class="item-row"
        >

          <span class="col-name">
            {{ getItemDisplayName(item) }}
          </span>


          <!-- FODDER ONLY -->
          <span
            v-if="isFodder"
            class="col-bags"
          >
            {{ formatQuantity(item.quantity_1) }}
          </span>

          <span
            v-if="isFodder"
            class="col-kg"
          >
            {{ formatQuantity(item.quantity_2) }}
          </span>


          <span class="col-price">
            {{ formatPrice(item.unit_price) }}
          </span>

          <span class="col-total">
            {{ formatPrice(item.total || item.line_total) }}
          </span>

        </div>


        <!-- Empty Items -->
        <div
          v-if="saleItems.length === 0"
          class="empty-items"
        >
          No items recorded
        </div>

      </div>


      <hr class="divider" />


      <!-- =========================
           TOTALS
      ========================== -->
      <div class="totals">

        <div class="total-row">
          <span>Subtotal:</span>
          <span>
            {{ formatPrice(sale.subtotal) }}
          </span>
        </div>


        <div
          v-if="Number(sale.discount_value) > 0"
          class="total-row"
        >
          <span>Discount:</span>
          <span>
            {{ formatPrice(sale.discount_value) }}
          </span>
        </div>


        <div
          v-if="Number(sale.expense_total) > 0"
          class="total-row"
        >
          <span>Expenses:</span>
          <span>
            {{ formatPrice(sale.expense_total) }}
          </span>
        </div>


        <!-- Grand Total -->
        <div class="total-row grand-total">

          <span>
            <strong>TOTAL:</strong>
          </span>

          <span>
            <strong>
              {{ formatPrice(calculateGrandTotal()) }}
            </strong>
          </span>

        </div>


        <!-- Amount Paid -->
        <div class="total-row">
          <span>Amount Paid:</span>

          <span>
            {{ formatPrice(sale.amount_paid) }}
          </span>
        </div>


        <!-- Balance -->
        <div
          class="total-row balance"
          :class="{
            'has-balance': Number(sale.balance) > 0
          }"
        >

          <span>
            <strong>Balance:</strong>
          </span>

          <span>
            <strong>
              {{ formatPrice(sale.balance) }}
            </strong>
          </span>

        </div>

      </div>


      <hr class="divider" />


      <!-- =========================
           PAYMENT STATUS
      ========================== -->
      <div
        v-if="isFullyPaid"
        class="payment-received"
      >
        <div class="payment-icon">
          ✓
        </div>

        <div>
          <strong>PAYMENT RECEIVED</strong>
          <span>PAID IN FULL</span>
        </div>
      </div>


      <!-- =========================
           FOOTER
      ========================== -->
      <div class="footer">

        <p class="thank-you">
          Thank you for your business!
        </p>

        <p
          v-if="sale.notes"
          class="notes"
        >
          {{ sale.notes }}
        </p>

        <p class="footer-note">
          Please retain this receipt
        </p>

      </div>


      <!-- =========================
           CUT MARK
      ========================== -->
      <div class="cut-mark">
        - - - - - - - - - CUT HERE - - - - - - - - -
      </div>

    </div>
  </div>
</template>


<script setup lang="ts">
import { ref, computed } from 'vue';
import dayjs from 'dayjs';

const props = defineProps<{
  sale: any;
  shop: any;
}>();


/* =========================
   RECEIPT REF
========================= */

const receiptRef = ref<HTMLElement | null>(null);


/* =========================
   SALE ITEMS
========================= */

const saleItems = computed(() => {
  return props.sale?.items ||
         props.sale?.sale_items ||
         [];
});


/* =========================
   SHOP TYPE
========================= */

const shopType = computed(() => {
  return props.sale?.shop_type || 'auto-parts';
});


const isFodder = computed(() => {
  return shopType.value === 'feed-fodder';
});


/* =========================
   CUSTOMER / ITEM
========================= */

function getItemDisplayName(item: any): string {

  const product = item?.product;

  const name =
    product?.name ||
    item?.name ||
    'Unknown';

  const category =
    product?.category?.name ||
    product?.category_name ||
    item?.category ||
    '';

  if (category) {
    return `${name} (${category})`;
  }

  return name;
}


/* =========================
   GRAND TOTAL
========================= */

function calculateGrandTotal(): number {

  const subtotal =
    Number(props.sale?.subtotal) || 0;

  const discount =
    Number(props.sale?.discount_value) || 0;

  const expense =
    Number(props.sale?.expense_total) || 0;

  return subtotal - discount + expense;
}


/* =========================
   PAYMENT STATUS
========================= */

const isFullyPaid = computed(() => {

  const total =
    calculateGrandTotal();

  const paid =
    Number(props.sale?.amount_paid) || 0;

  return total > 0 && paid >= total;
});


/* =========================
   PRICE FORMAT
   NO DECIMALS
========================= */

function formatPrice(price: any): string {

  const num = Number(price);

  if (!Number.isFinite(num) || num === 0) {
    return '0';
  }

  return Math.round(num).toLocaleString();
}


/* =========================
   QUANTITY FORMAT
   NO DECIMALS
========================= */

function formatQuantity(quantity: any): string {

  const num = Number(quantity);

  if (!Number.isFinite(num) || num === 0) {
    return '0';
  }

  /*
   * Always remove decimal places from units.
   *
   * 10      -> 10
   * 10.00   -> 10
   * 10.50   -> 11
   * 10.75   -> 11
   */
  return Math.round(num).toString();
}


/* =========================
   DATE
========================= */

function formatDate(date: string): string {

  if (!date) {
    return '-';
  }

  return dayjs(date).format(
    'DD MMM YYYY, h:mm A'
  );
}


/* =========================
   EXPOSE REF
========================= */

defineExpose({
  receiptRef,
});

</script>


<style scoped>

/* =========================================================
   THERMAL RECEIPT BASE
========================================================= */

* {
  box-sizing: border-box;
}

.thermal-receipt {

  /*
   * Standard 80mm thermal paper
   */
  width: 80mm;

  /*
   * Keep horizontal padding very small so
   * maximum printable width remains available.
   */
  padding: 5mm 3mm;

  margin: 0 auto;

  background: #ffffff;

  color: #111111;

  font-family:
    'Courier New',
    Courier,
    monospace;

  font-size: 10px;

  line-height: 1.3;
}

.receipt-content {

  width: 100%;

  display: flex;

  flex-direction: column;
}


/* =========================================================
   SHOP HEADER
========================================================= */

.shop-header {

  text-align: center;

  padding-bottom: 4px;
}

.shop-header h2 {

  margin: 0 0 3px;

  font-size: 17px;

  line-height: 1.1;

  font-weight: 900;

  text-transform: uppercase;

  letter-spacing: .4px;

  color: #111111;

  word-break: break-word;
}

.shop-header p {

  margin: 2px 0;

  font-size: 8.5px;

  line-height: 1.3;

  color: #333333;

  word-break: break-word;
}

.thermal-receipt {
  width: 80mm;
  padding: 8px 4px;
  background: #fff;
  color: #000;
  font-family: 'Courier New', monospace;
  font-size: 10px;
  font-weight: 600;
  margin: 0 auto;
}

.shop-header h2 {
  font-size: 16px;
  font-weight: 900;
  margin: 0 0 2px 0;
  color: #000;
}

.shop-header p {
  margin: 2px 0;
  font-size: 9px;
  color: #111;
  font-weight: 600;
}

.info-row {
  display: flex;
  justify-content: space-between;
  font-size: 9px;
  color: #000;
  font-weight: 600;
}

.info-row .label {
  color: #000;
  font-weight: 700;
}

.info-row .value {
  color: #000;
  font-weight: 700;
}

.item-header {
  color: #000;
  font-weight: 900;
}

.item-row {
  color: #000;
  font-size: 8px;
  font-weight: 600;
}

.total-row {
  color: #000;
  font-size: 9px;
  font-weight: 600;
}

.total-row.grand-total {
  color: #000;
  font-size: 11px;
  font-weight: 900;
}

.total-row.balance {
  color: #000;
  font-weight: 900;
}

.total-row.balance.has-balance {
  color: #000;
  font-weight: 900;
}

.footer p {
  margin: 2px 0;
  font-size: 9px;
  color: #000;
  font-weight: 600;
}

.footer .notes {
  color: #000;
  font-weight: 600;
}

.footer .footer-note {
  font-size: 8px;
  color: #000;
  font-weight: 600;
}

.divider {
  border-top: 1px dashed #000;
}
/* =========================================================
   DIVIDER
========================================================= */

.divider {

  width: 100%;

  border: none;

  border-top: 1px dashed #777777;

  margin: 5px 0;
}


/* =========================================================
   INVOICE INFO
========================================================= */

.invoice-info {

  display: flex;

  flex-direction: column;

  gap: 2px;

  width: 100%;
}

.info-row {

  display: flex;

  justify-content: space-between;

  align-items: flex-start;

  gap: 8px;

  width: 100%;

  font-size: 8.5px;

  line-height: 1.3;
}

.info-row .label {

  flex-shrink: 0;

  color: #555555;
}

.info-row .value {

  text-align: right;

  font-weight: 700;

  color: #111111;

  min-width: 0;

  word-break: break-word;
}


/* =========================================================
   ITEMS
========================================================= */

.items {

  width: 100%;

  display: flex;

  flex-direction: column;

  gap: 2px;
}


/* =========================================================
   ITEM HEADER
========================================================= */

.item-header {

  display: flex;

  align-items: flex-start;

  width: 100%;

  padding-bottom: 3px;

  margin-bottom: 1px;

  border-bottom: 1px solid #777777;

  font-size: 7.5px;

  font-weight: 900;

  text-transform: uppercase;

  line-height: 1.2;
}


/* =========================================================
   ITEM ROW
========================================================= */

.item-row {

  display: flex;

  align-items: flex-start;

  width: 100%;

  padding: 2px 0;

  font-size: 8px;

  line-height: 1.25;

  page-break-inside: avoid;

  break-inside: avoid;
}


/* =========================================================
   NORMAL SHOP COLUMNS
   QTY COMPLETELY REMOVED
========================================================= */

.col-name {

  flex: 1 1 auto;

  min-width: 0;

  padding-right: 3px;

  text-align: left;

  word-break: break-word;

  overflow-wrap: anywhere;
}

.col-price {

  flex: 0 0 18%;

  text-align: right;

  white-space: nowrap;

  padding-left: 2px;
}

.col-total {

  flex: 0 0 22%;

  text-align: right;

  white-space: nowrap;

  padding-left: 2px;

  font-weight: 700;
}


/* =========================================================
   FODDER COLUMNS
========================================================= */

.fodder-items .col-name {

  flex: 1 1 auto;

  min-width: 0;

  padding-right: 2px;
}

.fodder-items .col-bags {

  flex: 0 0 12%;

  text-align: center;

  white-space: nowrap;
}

.fodder-items .col-kg {

  flex: 0 0 12%;

  text-align: center;

  white-space: nowrap;
}

.fodder-items .col-price {

  flex: 0 0 18%;

  text-align: right;

  white-space: nowrap;
}

.fodder-items .col-total {

  flex: 0 0 23%;

  text-align: right;

  white-space: nowrap;

  font-weight: 700;
}


/* =========================================================
   EMPTY ITEMS
========================================================= */

.empty-items {

  text-align: center;

  padding: 8px 0;

  font-size: 8px;

  color: #777777;
}


/* =========================================================
   TOTALS
========================================================= */

.totals {

  display: flex;

  flex-direction: column;

  gap: 2px;

  width: 100%;
}

.total-row {

  display: flex;

  justify-content: space-between;

  align-items: center;

  gap: 10px;

  width: 100%;

  font-size: 9px;

  line-height: 1.3;
}

.total-row > span:last-child {

  text-align: right;

  white-space: nowrap;
}


/* =========================================================
   GRAND TOTAL
========================================================= */

.total-row.grand-total {

  margin-top: 4px;

  padding: 5px 0;

  border-top: 1px solid #222222;

  border-bottom: 1px solid #222222;

  font-size: 11px;

  font-weight: 900;
}


/* =========================================================
   BALANCE
========================================================= */

.total-row.balance {

  margin-top: 2px;

  padding: 4px 5px;

  border: 1px solid #555555;

  font-size: 10px;
}

.total-row.balance.has-balance {

  font-weight: 900;
}


/* =========================================================
   PAYMENT RECEIVED
========================================================= */

.payment-received {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  width: 100%;
  margin: 5px 0;
  padding: 5px 4px;
  border: 1.5px solid #222222;
  text-align: center;
}

.payment-icon {
  font-size: 14px;
  font-weight: 900;
  color: #059669;
}

.payment-received strong {
  display: block;
  font-size: 8px;
  letter-spacing: .8px;
}

.payment-received span {
  display: block;
  margin-top: 1px;
  font-size: 6.5px;
  font-weight: 700;
  letter-spacing: 1px;
}

/* =========================================================
   FOOTER
========================================================= */

.footer {

  text-align: center;

  padding: 4px 0 0;
}

.footer p {

  margin: 2px 0;

  font-size: 8.5px;

  line-height: 1.3;

  color: #333333;
}

.footer .thank-you {

  font-size: 9px;

  font-weight: 900;

  color: #111111;
}

.footer .notes {

  font-style: italic;

  word-break: break-word;

  overflow-wrap: anywhere;

  color: #555555;
}

.footer .footer-note {

  font-size: 7px;

  color: #777777;
}


/* =========================================================
   CUT MARK
========================================================= */

.cut-mark {

  width: 100%;

  margin-top: 7px;

  padding-top: 6px;

  border-top: 1px dashed #777777;

  text-align: center;

  font-size: 7px;

  line-height: 1.2;

  color: #777777;

  white-space: nowrap;
}


/* =========================================================
   SCREEN
========================================================= */

@media screen {

  .thermal-receipt {

    box-shadow:
      0 5px 20px rgba(0, 0, 0, .12);

    border-radius: 2px;
  }
}


/* =========================================================
   PRINT / PDF
========================================================= */

@media print {

  /*
   * IMPORTANT:
   * 80mm thermal paper
   *
   * Height is automatic so long receipts
   * can continue naturally.
   */
  @page {

    size: 80mm auto;

    margin: 0;
  }


  html,
  body {

    width: 80mm;

    margin: 0 !important;

    padding: 0 !important;

    background: #ffffff !important;
  }


  body {

    -webkit-print-color-adjust: exact;

    print-color-adjust: exact;
  }


  .thermal-receipt {

    width: 80mm;

    max-width: 80mm;

    margin: 0 !important;

    padding: 4mm 3mm;

    box-shadow: none !important;

    border: none !important;

    background: #ffffff !important;

    color: #000000 !important;
  }


  .receipt-content {

    width: 100%;

    max-width: 100%;
  }


  /*
   * Prevent browser from adding
   * unwanted page breaks.
   */
  .shop-header,
  .invoice-info,
  .items,
  .totals,
  .footer,
  .payment-received {

    page-break-inside: avoid;
  }


  .item-row {

    page-break-inside: avoid;

    break-inside: avoid;
  }


  /*
   * Force clean black-and-white output.
   */
  .shop-header h2,
  .shop-header p,
  .info-row,
  .item-header,
  .item-row,
  .total-row,
  .footer,
  .payment-received {

    color: #000000 !important;
  }


  .divider {

    border-top-color: #555555 !important;
  }


  .total-row.grand-total {

    border-color: #000000 !important;
  }


  .total-row.balance {

    border-color: #000000 !important;
  }


  .payment-received {

    border-color: #000000 !important;
  }


  .payment-icon {

    border-color: #000000 !important;
  }


  /*
   * Hide screen-only effects.
   */
  .thermal-receipt {

    transform: none !important;
  }
}


/* =========================================================
   SMALL SCREENS / PREVIEW
========================================================= */

@media screen and (max-width: 500px) {

  .thermal-receipt {

    width: 80mm;

    max-width: 80mm;

    padding: 4mm 2.5mm;
  }
}

</style>