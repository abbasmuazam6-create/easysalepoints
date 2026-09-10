<template>
  <div class="invoice-page" ref="invoiceRef" id="invoice-container">
    <div class="invoice">

      <!-- =========================
           HEADER / LETTERHEAD
      ========================== -->
      <header class="invoice-header">

        <div class="brand-area">
          <div class="brand-kicker">PURCHASE ORDER</div>

          <div class="brand-name">
            <span class="brand-primary">
              {{ shop.name || 'EASYSHOP' }}
            </span>
            <span class="brand-accent"></span>
          </div>

          <div class="brand-details">
            <span class="shop-address-main">{{ shop.address || '' }}</span>
            <span v-if="shop.phone">Tel: {{ shop.phone }}</span>
            <span v-if="shop.email">{{ shop.email }}</span>
            <span v-if="shop.tax_number">Tax ID: {{ shop.tax_number }}</span>
          </div>
        </div>

        <div class="invoice-heading">
          <div class="invoice-label">PURCHASE BILL</div>

          <div class="invoice-number">
            #{{ purchase.purchase_number || purchase.invoice_number || 'N/A' }}
          </div>
        </div>

      </header>


      <!-- =========================
           HEADER RULE
      ========================== -->
      <div class="header-rule">
        <span></span>
      </div>


      <!-- =========================
           SUPPLIER / BILLING
      ========================== -->
      <section class="billing-section">

        <div class="billing-block">
          <div class="section-label">
            SUPPLIER
          </div>

          <div class="customer-name">
            {{ supplierName }}
          </div>

          <div v-if="supplierPhone" class="customer-detail">
            {{ supplierPhone }}
          </div>

          <div v-if="supplierAddress" class="customer-detail">
            {{ supplierAddress }}
          </div>

          <div v-if="supplierEmail" class="customer-detail">
            {{ supplierEmail }}
          </div>
        </div>

        <div class="document-info">

          <div class="info-row">
            <span>Bill No.</span>
            <strong>#{{ purchase.purchase_number || purchase.invoice_number || 'N/A' }}</strong>
          </div>

          <div class="info-row">
            <span>Bill Date</span>
            <strong>{{ formatDate(purchase.created_at || purchase.date) }}</strong>
          </div>

          <div class="info-row">
            <span>Payment Method</span>
            <strong>{{ purchase.payment_method || 'Cash' }}</strong>
          </div>

        </div>

      </section>


      <!-- =========================
           ITEMS TABLE
      ========================== -->
      <section class="items-section">

        <table class="items-table">

          <colgroup>
            <col class="col-no" />
            <col class="col-description" />

            <!-- Normal shops: Qty -->
            <col v-if="!isFodder" class="col-qty" />

            <!-- Fodder shops: Bags + Kg -->
            <col v-if="isFodder" class="col-small" />
            <col v-if="isFodder" class="col-small" />

            <col class="col-price" />
            <col class="col-total" />
          </colgroup>

          <thead>
            <tr>
              <th class="center">#</th>

              <th>DESCRIPTION</th>

              <!-- Qty only for normal shops -->
              <th v-if="!isFodder" class="center">
                QTY
              </th>

              <!-- Bags + Kg only for fodder shops -->
              <th v-if="isFodder" class="center">
                QTY 1
              </th>

              <th v-if="isFodder" class="center">
                QTY 2 (KG)
              </th>

              <th class="right">
                UNIT PRICE
              </th>

              <th class="right">
                AMOUNT
              </th>
            </tr>
          </thead>

          <tbody>

            <tr
              v-for="(item, index) in purchaseItems"
              :key="index"
            >

              <td class="center item-number">
                {{ String(index + 1).padStart(2, '0') }}
              </td>

              <td>
                <div class="product-name">
                  {{ getItemDisplayName(item) }}
                </div>
              </td>

              <!-- Qty only for normal shops -->
              <td v-if="!isFodder" class="center">
                {{ formatQuantity(item.quantity) }}
              </td>

              <!-- Fodder quantities with unit formatted -->
              <td v-if="isFodder" class="center">
                {{ formatUnitQuantity(item, 1) }}
              </td>

              <td v-if="isFodder" class="center">
                {{ formatUnitQuantity(item, 2) }}
              </td>

              <td class="right">
                {{ formatCurrency(item.unit_price) }}
              </td>

              <td class="right amount-cell">
                {{ formatCurrency(item.total || item.line_total) }}
              </td>

            </tr>

            <!-- Empty state -->
            <tr v-if="purchaseItems.length === 0">
              <td
                :colspan="isFodder ? 6 : 5"
                class="empty-row"
              >
                No items recorded
              </td>
            </tr>

          </tbody>

        </table>

      </section>

<!-- =========================
     EXPENSE SECTION (if expenses exist)
========================== -->
<section v-if="hasExpenses" class="expense-section">
  <div class="expense-label">EXPENSES</div>
  <table class="expense-table">
    <thead>
      <tr>
        <th class="center">#</th>
        <th>DESCRIPTION</th>
        <th class="right">AMOUNT</th>
      </tr>
    </thead>
    <tbody>
      <tr v-for="(expense, index) in purchaseExpenses" :key="index">
        <td class="center item-number">{{ String(index + 1).padStart(2, '0') }}</td>
        <td>
          <div class="expense-name">{{ expense.name || expense.description || 'Expense' }}</div>
          <div v-if="expense.category" class="expense-category">{{ expense.category }}</div>
        </td>
        <td class="right amount-cell">{{ formatCurrency(expense.amount) }}</td>
      </tr>
    </tbody>
  </table>
</section>

      <!-- =========================
           LOWER AREA
      ========================== -->
      <section class="bottom-section">

        <!-- Notes -->
        <div class="notes-area">

          <div v-if="purchase.notes" class="notes-box">
            <div class="notes-title">
              NOTES
            </div>

            <div class="notes-text">
              {{ purchase.notes }}
            </div>
          </div>

        </div>


        <!-- =========================
             TOTALS
        ========================== -->
        <div class="totals-area">

          <div class="total-row">
            <span>Subtotal</span>
            <strong>
              {{ formatCurrency(purchase.subtotal) }}
            </strong>
          </div>

          <div
            v-if="Number(purchase.discount_value) > 0"
            class="total-row discount"
          >
            <span>Discount</span>
            <strong>
              − {{ formatCurrency(purchase.discount_value) }}
            </strong>
          </div>

          <div
            v-if="Number(purchase.expense_total) > 0"
            class="total-row"
          >
            <span>Expenses</span>
            <strong>
              {{ formatCurrency(purchase.expense_total) }}
            </strong>
          </div>

          <div class="total-divider"></div>

          <div class="grand-total">
            <div>
              <span>GRAND TOTAL</span>
              <small>Amount Payable</small>
            </div>

            <strong>
              {{ formatCurrency(calculateGrandTotal()) }}
            </strong>
          </div>

          <div class="payment-row">
            <span>Amount Paid</span>
            <strong>
              {{ formatCurrency(purchase.amount_paid) }}
            </strong>
          </div>

          <div
            class="balance-row"
            :class="{ 'balance-clear': isFullyPaid }"
          >
            <span>
              {{ isFullyPaid ? 'PAYMENT STATUS' : 'BALANCE DUE' }}
            </span>

            <strong>
              {{ isFullyPaid
                ? 'PAID IN FULL'
                : formatCurrency(purchase.balance)
              }}
            </strong>
          </div>

        </div>

      </section>


      <!-- =========================
           PAYMENT RECEIVED STAMP
      ========================== -->
      <div
        v-if="isFullyPaid"
        class="paid-stamp"
        aria-label="Payment Made "
      >
        <div class="stamp-inner">
          <span class="stamp-check">✓</span>
          <span class="stamp-main">PAYMENT MADE</span>
          <span class="stamp-sub">PAID IN FULL</span>
        </div>
      </div>


      <!-- =========================
           FOOTER
      ========================== -->
      <footer class="invoice-footer">

        <div class="footer-left">
          <div class="footer-brand">
            {{ shop.name || 'EASYSHOP' }}
          </div>

          <div class="footer-contact">
            {{ shop.phone || '' }}
            <span v-if="shop.phone && shop.email"> • </span>
            {{ shop.email || '' }}
          </div>
        </div>

        <div class="footer-center">
          THANK YOU FOR YOUR BUSINESS
        </div>

        <div class="footer-right">
          <div class="signature-line"></div>
          <span>AUTHORIZED SIGNATURE</span>
        </div>

      </footer>


      <div class="generated-note">
        This is a computer-generated purchase bill.
      </div>

    </div>
  </div>
</template>


<script setup lang="ts">
import { ref, computed } from 'vue';
import dayjs from 'dayjs';

const props = defineProps<{
  purchase: any;
  shop: any;
}>();

const invoiceRef = ref<HTMLElement | null>(null);


/* =========================
   PURCHASE ITEMS
========================= */

const purchaseItems = computed(() => {
  return props.purchase?.items || props.purchase?.purchase_items || [];
});


/* =========================
   SHOP TYPE
========================= */

const shopType = computed(() => {
  return props.purchase?.shop_type || 'auto-parts';
});

const isFodder = computed(() => {
  return shopType.value === 'feed-fodder';
});


/* =========================
   SUPPLIER
========================= */

const supplierName = computed(() => {
  return props.purchase?.supplier?.name || 'Walk-in Supplier';
});

const supplierPhone = computed(() => {
  return props.purchase?.supplier?.phone || '';
});

const supplierAddress = computed(() => {
  return props.purchase?.supplier?.address || '';
});

const supplierEmail = computed(() => {
  return props.purchase?.supplier?.email || '';
});


/* =========================
   ITEM NAME
========================= */

function getItemDisplayName(item: any): string {
  const product = item?.product;

  const name =
    product?.name ||
    item?.name ||
    'Unknown Product';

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

// =========================
// EXPENSES
// =========================

const purchaseExpenses = computed(() => {
  return props.purchase?.expenses || props.purchase?.purchase_expenses || [];
});

const hasExpenses = computed(() => {
  return purchaseExpenses.value.length > 0;
});

const totalExpenses = computed(() => {
  return purchaseExpenses.value.reduce((sum: number, exp: any) => sum + Number(exp.amount || 0), 0);
});

/* =========================
   GRAND TOTAL
========================= */

function calculateGrandTotal(): number {
  const subtotal =
    Number(props.purchase?.subtotal) || 0;

  const discount =
    Number(props.purchase?.discount_value) || 0;

  const expense =
    Number(props.purchase?.expense_total) || 0;

  return subtotal - discount + expense;
}


/* =========================
   PAYMENT STATUS
========================= */

const isFullyPaid = computed(() => {
  const total = calculateGrandTotal();

  const paid =
    Number(props.purchase?.amount_paid) || 0;

  return total > 0 && paid >= total;
});


/* =========================
   CURRENCY
========================= */

function formatCurrency(price: any): string {
  const num = Number(price);

  if (isNaN(num) || num === 0) {
    return '0';
  }

  return Math.round(num).toLocaleString();
}


/* =========================
   QUANTITY
========================= */

function formatQuantity(qty: any): string {
  const num = Number(qty);

  if (isNaN(num) || num === 0) {
    return '0';
  }

  return Math.round(num).toString();
}


/* =========================
   UNIT QUANTITY (FODDER)
========================= */

function formatUnitQuantity(item: any, unitNumber: 1 | 2): string {
  if (unitNumber === 1) {
    const qty1 = Number(item.quantity_1 ?? item.quantity) || 0;
    const unit1 = item.unit_1 || 'Bags';
    return qty1 > 0 ? `${qty1} ${unit1}` : '-';
  }

  if (unitNumber === 2) {
    const qty2 = Number(item.quantity_2 ?? item.quantity_kg) || 0;
    const unit2 = item.unit_2 || 'Kg';
    return qty2 > 0 ? `${qty2} ${unit2}` : '-';
  }

  return '-';
}


/* =========================
   DATE
========================= */

function formatDate(date: string): string {
  if (!date) {
    return '-';
  }

  return dayjs(date).format('DD MMM YYYY');
}


defineExpose({
  invoiceRef,
});
</script>


<style scoped>

/* =========================================================
   BASE
========================================================= */

* {
  box-sizing: border-box;
}

.invoice-page {
  width: 100%;
  background: #eef2f6;
  padding: 24px;
  font-family:
    Arial,
    Helvetica,
    sans-serif;
  color: #17202a;
}

.invoice {
  position: relative;

  width: 210mm;
  min-height: 297mm;

  margin: 0 auto;

  background: #ffffff;

  padding:
    14mm
    15mm
    11mm;

  overflow: hidden;
}


/* =========================================================
   HEADER
========================================================= */

.invoice-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 25px;
}


/* Brand */

.brand-area {
  flex: 1;
  min-width: 0;
}

.brand-kicker {
  font-size: 8px;
  font-weight: 700;

  letter-spacing: 2.5px;

  color: #667382;

  margin-bottom: 7px;
}

.brand-name {
  display: inline-flex;
  flex-direction: column;

  max-width: 125mm;
}

.brand-primary {
  font-size: 29px;
  line-height: 1;

  font-weight: 900;

  letter-spacing: -1.2px;

  text-transform: uppercase;

  color: #15283d;

  word-break: break-word;
}

.brand-accent {
  width: 48px;
  height: 4px;

  margin-top: 7px;

  background: #2389c9;

  border-radius: 1px;
}

.brand-details {
  display: flex;
  flex-wrap: wrap;

  gap: 4px 13px;

  margin-top: 9px;

  max-width: 125mm;

  font-size: 9px;
  line-height: 1.5;

  color: #596674;
}

/* =========================================================
   SHOP ADDRESS - LARGER & MAIN
========================================================= */

.shop-address-main {
  display: block;
  width: 100%;
  font-size: 15px;
  font-weight: 600;
  color: #15283d;
  line-height: 1.5;
  margin-bottom: 3px;
  padding: 3px 0;
}


/* Invoice heading */

.invoice-heading {
  width: 61mm;

  text-align: right;
}

.invoice-label {
  font-size: 18px;

  font-weight: 900;

  letter-spacing: 2px;

  line-height: 1;

  color: #172d44;
}

.invoice-number {
  margin-top: 6px;

  font-size: 11px;

  font-weight: 700;

  color: #2389c9;
}


/* =========================================================
   HEADER RULE
========================================================= */

.header-rule {
  height: 8px;

  margin-top: 13px;
  margin-bottom: 14px;

  border-top: 1px solid #cfd8e1;

  position: relative;
}

.header-rule span {
  display: block;

  width: 48px;

  height: 3px;

  margin-top: -2px;

  background: #2389c9;
}


/* =========================================================
   BILLING
========================================================= */

.billing-section {
  display: flex;

  justify-content: space-between;

  gap: 20px;

  padding: 11px 13px;

  border: 1px solid #d8e0e7;

  border-left: 4px solid #2389c9;

  margin-bottom: 16px;

  background: #fafbfd;
}

.billing-block {
  flex: 1;
}

.section-label {
  font-size: 7px;

  font-weight: 800;

  letter-spacing: 1.5px;

  color: #71808e;

  margin-bottom: 5px;
}

.customer-name {
  font-size: 13px;

  font-weight: 800;

  color: #172b40;

  margin-bottom: 4px;
}

.customer-detail {
  font-size: 8.5px;

  line-height: 1.45;

  color: #596774;
}

.document-info {
  width: 68mm;

  border-left: 1px solid #d8e0e7;

  padding-left: 13px;
}

.info-row {
  display: flex;

  justify-content: space-between;

  gap: 15px;

  padding: 2.5px 0;

  font-size: 8px;
}

.info-row span {
  color: #75828e;
}

.info-row strong {
  color: #1d2d3e;

  text-align: right;
}


/* =========================================================
   TABLE
========================================================= */

.items-section {
  width: 100%;
}

.items-table {
  width: 100%;

  border-collapse: collapse;

  table-layout: fixed;

  font-size: 8.5px;
}

.items-table thead {
  display: table-header-group;
}

.items-table th {
  height: 29px;

  padding: 7px 7px;

  background: #172d44;

  color: #ffffff;

  border: 1px solid #172d44;

  font-size: 7px;

  font-weight: 800;

  letter-spacing: .8px;

  text-align: left;
}

.items-table td {
  padding: 8px 7px;

  border-left: 1px solid #dce2e8;
  border-right: 1px solid #dce2e8;

  border-bottom: 1px solid #dce2e8;

  color: #273644;

  vertical-align: middle;

  line-height: 1.3;
}

.items-table tbody tr:nth-child(even) td {
  background: #fafbfc;
}

.items-table tbody tr {
  page-break-inside: avoid;
}

.col-no {
  width: 7%;
}

.col-description {
  width: 39%;
}

/* Normal shop */
.col-qty {
  width: 12%;
}

/* Fodder shop */
.col-small {
  width: 11%;
}

.col-price {
  width: 14%;
}

.col-total {
  width: 17%;
}

.center {
  text-align: center !important;
}

.right {
  text-align: right !important;
}

.item-number {
  font-size: 7px;

  font-weight: 700;

  color: #7b8793 !important;
}

.product-name {
  font-weight: 600;

  color: #1d2d3e;
}

.amount-cell {
  font-weight: 700;

  color: #172d44 !important;
}

.empty-row {
  height: 55px;

  text-align: center;

  color: #8995a0 !important;
}


/* =========================================================
   BOTTOM SECTION
========================================================= */

.bottom-section {
  display: flex;

  justify-content: space-between;

  align-items: flex-start;

  gap: 18px;

  margin-top: 17px;
}

.notes-area {
  flex: 1;

  min-width: 0;
}

.notes-box,
.terms-box {
  border-left: 3px solid #d4dce4;

  padding: 8px 10px;

  margin-bottom: 10px;
}

.notes-title,
.terms-title {
  font-size: 7px;

  font-weight: 800;

  letter-spacing: 1.2px;

  color: #71808d;

  margin-bottom: 5px;
}

.notes-text,
.status-message {
  font-size: 8px;

  line-height: 1.5;

  color: #4e5c69;
}


/* =========================================================
   TOTALS
========================================================= */

.totals-area {
  width: 78mm;

  border: 1px solid #d5dde5;

  padding: 10px 11px;

  background: #ffffff;
}

.total-row,
.payment-row,
.balance-row {
  display: flex;

  justify-content: space-between;

  align-items: center;

  gap: 15px;

  min-height: 19px;

  font-size: 8.5px;
}

.total-row span,
.payment-row span,
.balance-row span {
  color: #65727f;
}

.total-row strong,
.payment-row strong,
.balance-row strong {
  color: #1d2d3e;

  font-weight: 700;

  text-align: right;
}

.discount strong {
  color: #596774;
}

.total-divider {
  border-top: 1px solid #ccd5dd;

  margin: 7px 0;
}


/* Grand total */

.grand-total {
  display: flex;

  justify-content: space-between;

  align-items: center;

  gap: 12px;

  padding: 9px 9px;

  margin: 2px 0 8px;

  background: #edf5fa;

  border-left: 4px solid #2389c9;
}

.grand-total span {
  display: block;

  font-size: 8px;

  font-weight: 900;

  letter-spacing: .7px;

  color: #172d44;
}

.grand-total small {
  display: block;

  font-size: 6.5px;

  margin-top: 2px;

  color: #6d7a86;
}

.grand-total strong {
  font-size: 15px;

  font-weight: 900;

  color: #172d44;

  white-space: nowrap;
}

.payment-row {
  padding: 4px 0;
}

.balance-row {
  margin-top: 4px;

  padding: 7px 8px;

  background: #f5f6f7;

  border: 1px solid #d8dfe5;
}

.balance-row strong {
  font-weight: 900;
}

.balance-clear {
  background: #eef6f9;

  border-color: #b9d2dc;
}

.balance-clear span,
.balance-clear strong {
  color: #1b566d;
}


/* =========================================================
   PAYMENT RECEIVED STAMP
========================================================= */

.paid-stamp {
  position: absolute;

  right: 92mm;

  bottom: 43mm;

  width: 49mm;
  height: 20mm;

  transform: rotate(-7deg);

  border: 2px solid #237b9e;

  padding: 3px;

  pointer-events: none;

  opacity: .88;
}

.stamp-inner {
  width: 100%;
  height: 100%;

  border: 1px solid #237b9e;

  display: flex;

  flex-direction: column;

  justify-content: center;

  align-items: center;

  text-align: center;
}

.stamp-check {
  position: absolute;

  left: 6px;
  top: 3px;

  font-size: 10px;

  font-weight: 900;
}

.stamp-main {
  font-size: 8px;

  font-weight: 900;

  letter-spacing: 1px;
}

.stamp-sub {
  margin-top: 2px;

  font-size: 6.5px;

  font-weight: 800;

  letter-spacing: 1.5px;
}

/* =========================================================
   EXPENSE TABLE
========================================================= */

.expense-section {
  margin-top: 12px;
  margin-bottom: 12px;
}

.expense-label {
  font-size: 7px;
  font-weight: 800;
  letter-spacing: 1.2px;
  color: #71808d;
  margin-bottom: 6px;
}

.expense-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 8.5px;
}

.expense-table thead {
  display: table-header-group;
}

.expense-table th {
  height: 24px;
  padding: 5px 7px;
  background: #e8edf2;
  color: #1d2d3e;
  border: 1px solid #d5dde5;
  font-size: 7px;
  font-weight: 700;
  letter-spacing: .5px;
  text-align: left;
}

.expense-table td {
  padding: 6px 7px;
  border-left: 1px solid #dce2e8;
  border-right: 1px solid #dce2e8;
  border-bottom: 1px solid #dce2e8;
  color: #273644;
  vertical-align: middle;
  line-height: 1.3;
}

.expense-table tbody tr:nth-child(even) td {
  background: #fafbfc;
}

.expense-name {
  font-weight: 600;
  color: #1d2d3e;
}

.expense-category {
  font-size: 7px;
  color: #7b8793;
  margin-top: 1px;
}

/* =========================================================
   FOOTER
========================================================= */

.invoice-footer {
  display: grid;

  grid-template-columns: 1.3fr 1fr 1.3fr;

  align-items: end;

  gap: 15px;

  margin-top: 19px;

  padding-top: 10px;

  border-top: 1px solid #d5dde4;
}

.footer-left {
  min-width: 0;
}

.footer-brand {
  font-size: 8px;

  font-weight: 900;

  letter-spacing: .5px;

  color: #24384c;

  text-transform: uppercase;
}

.footer-contact {
  font-size: 6.5px;

  color: #788490;

  margin-top: 3px;

  word-break: break-word;
}

.footer-center {
  text-align: center;

  font-size: 6.5px;

  font-weight: 800;

  letter-spacing: 1.2px;

  color: #667480;
}

.footer-right {
  text-align: right;
}

.signature-line {
  width: 35mm;

  margin-left: auto;

  border-top: 1px solid #7e8b96;

  margin-bottom: 3px;
}

.footer-right span {
  font-size: 5.5px;

  letter-spacing: 1px;

  color: #7a8792;
}

.generated-note {
  margin-top: 8px;

  text-align: center;

  font-size: 5.5px;

  color: #9aa4ad;

  letter-spacing: .3px;
}


/* =========================================================
   SCREEN ONLY
========================================================= */

@media screen {

  .invoice {
    box-shadow:
      0 12px 40px rgba(20, 45, 70, .12);
  }
}


/* =========================================================
   PRINT
========================================================= */

@media print {

  @page {
    size: A4 portrait;
    margin: 0;
  }

  html,
  body {
    width: 210mm;
    min-height: 297mm;

    margin: 0;
    padding: 0;

    background: #ffffff !important;
  }

  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .invoice-page {
    width: 210mm;

    margin: 0;
    padding: 0;

    background: #ffffff !important;
  }

  .invoice {
    width: 210mm;
    min-height: 297mm;

    margin: 0;

    box-shadow: none !important;

    overflow: visible;

    background: #ffffff !important;
  }

  .items-table tr {
    page-break-inside: avoid !important;
  }

  .items-table thead {
    display: table-header-group;
  }

  .bottom-section,
  .invoice-footer {
    page-break-inside: avoid;
  }

}


/* =========================================================
   BLACK & WHITE / LOW COLOR PRINTER FRIENDLY
========================================================= */

@media print {

  .invoice,
  .invoice-page {
    color: #111111;
  }

  .items-table th {
    background: #222222 !important;
    border-color: #222222 !important;
  }

  .brand-accent,
  .header-rule span {
    background: #222222 !important;
  }

  .billing-section {
    border-left-color: #222222 !important;
  }

  .grand-total {
    background: #eeeeee !important;
    border-left-color: #222222 !important;
  }

  .balance-clear {
    background: #eeeeee !important;
    border-color: #777777 !important;
  }

  .paid-stamp {
    border-color: #333333 !important;
  }

  .stamp-inner {
    border-color: #333333 !important;
  }

  .stamp-check,
  .stamp-main,
  .stamp-sub {
    color: #222222 !important;
  }
}


/* =========================================================
   SMALLER PAPER / PREVIEW SAFETY
========================================================= */

@media screen and (max-width: 900px) {

  .invoice-page {
    padding: 10px;
    overflow-x: auto;
  }

  .invoice {
    margin: 0 auto;
  }
}

</style>