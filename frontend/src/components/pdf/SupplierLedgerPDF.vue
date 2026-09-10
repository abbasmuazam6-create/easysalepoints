<template>
  <div class="ledger-page">
    <div class="ledger-container" ref="ledgerRef" id="ledger-container">

      <!-- =========================
           HEADER / LETTERHEAD
      ========================== -->
      <header class="invoice-header">

        <div class="brand-area">
          <div class="brand-kicker">ESTABLISHED BUSINESS</div>

          <div class="brand-name">
            <span class="brand-primary">
              {{ shop?.name || 'EASYSHOP' }}
            </span>
            <span class="brand-accent"></span>
          </div>

          <div class="brand-details">
            <span class="shop-address-main">{{ shop?.address || '' }}</span>
            <span v-if="shop?.phone">Tel: {{ shop.phone }}</span>
            <span v-if="shop?.email">{{ shop.email }}</span>
            <span v-if="shop?.tax_number">Tax ID: {{ shop.tax_number }}</span>
          </div>
        </div>

        <div class="invoice-heading">
          <div class="invoice-label">SUPPLIER LEDGER</div>

          <div class="invoice-number">
            #{{ supplier?.id || 'N/A' }}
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
            SUPPLIER DETAILS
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
            <span>Statement Date</span>
            <strong>{{ currentDate }}</strong>
          </div>

          <div class="info-row">
            <span>Total Purchases</span>
            <strong>{{ formatCurrency(summary?.totalPurchases ?? summary?.totalDebit) }}</strong>
          </div>

          <div class="info-row">
            <span>Total Paid</span>
            <strong>{{ formatCurrency(summary?.totalPaid ?? summary?.totalCredit) }}</strong>
          </div>

        </div>

      </section>


      <!-- =========================
           ITEMS / TRANSACTIONS TABLE
      ========================== -->
      <section class="items-section">

        <!-- AUTO PARTS LAYOUT (Includes Qty Column) -->
        <table v-if="isAutoParts" class="items-table">
          <colgroup>
            <col class="col-no" />
            <col class="col-date" />
            <col class="col-desc" />
            <col class="col-qty" />
            <col class="col-amount" />
            <col class="col-amount" />
            <col class="col-amount" />
          </colgroup>
          <thead>
            <tr>
              <th class="center">#</th>
              <th>DATE</th>
              <th>DESCRIPTION</th>
              <th class="center">QTY</th>
              <th class="right">DEBIT</th>
              <th class="right">CREDIT</th>
              <th class="right">BALANCE</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in itemsList" :key="item.id || index">
              <td class="center item-number">
                {{ String(index + 1).padStart(2, '0') }}
              </td>
              <td class="date-cell">
                {{ formatDate(item.date || item.transaction_date || item.created_at) }}
              </td>
              <td>
                <div class="product-name">
                  {{ item.description || '-' }}
                </div>
              </td>
              <td class="center qty-cell">
                {{ getQuantity(item) > 0 ? getQuantity(item) : '-' }}
              </td>
              <td class="right amount-cell">
                {{ getDebit(item) > 0 ? formatCurrency(getDebit(item)) : '-' }}
              </td>
              <td class="right amount-cell">
                {{ getCredit(item) > 0 ? formatCurrency(getCredit(item)) : '-' }}
              </td>
              <td class="right amount-cell balance-col" :class="{ 'balance-due': Number(item.balance || item.running_balance || 0) > 0 }">
                {{ formatCurrency(item.balance ?? item.running_balance) }}
              </td>
            </tr>
            <tr v-if="itemsList.length === 0">
              <td colspan="7" class="empty-row">
                No transactions recorded
              </td>
            </tr>
          </tbody>
        </table>

        <!-- FODDERS / DEFAULT LAYOUT (Original Layout Without Qty) -->
        <table v-else class="items-table">
          <colgroup>
            <col class="col-no" />
            <col class="col-date" />
            <col class="col-desc" />
            <col class="col-amount" />
            <col class="col-amount" />
            <col class="col-amount" />
          </colgroup>
          <thead>
            <tr>
              <th class="center">#</th>
              <th>DATE</th>
              <th>DESCRIPTION</th>
              <th class="right">DEBIT</th>
              <th class="right">CREDIT</th>
              <th class="right">BALANCE</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in itemsList" :key="item.id || index">
              <td class="center item-number">
                {{ String(index + 1).padStart(2, '0') }}
              </td>
              <td class="date-cell">
                {{ formatDate(item.date || item.transaction_date || item.created_at) }}
              </td>
              <td>
                <div class="product-name">
                  {{ item.description || '-' }}
                </div>
              </td>
              <td class="right amount-cell">
                {{ getDebit(item) > 0 ? formatCurrency(getDebit(item)) : '-' }}
              </td>
              <td class="right amount-cell">
                {{ getCredit(item) > 0 ? formatCurrency(getCredit(item)) : '-' }}
              </td>
              <td class="right amount-cell balance-col" :class="{ 'balance-due': Number(item.balance || item.running_balance || 0) > 0 }">
                {{ formatCurrency(item.balance ?? item.running_balance) }}
              </td>
            </tr>
            <tr v-if="itemsList.length === 0">
              <td colspan="6" class="empty-row">
                No transactions recorded
              </td>
            </tr>
          </tbody>
        </table>

      </section>


      <!-- =========================
           LOWER AREA & TOTALS
      ========================== -->
      <section class="bottom-section">

        <!-- Notes -->
        <div class="notes-area">
          <div class="notes-box">
            <div class="notes-title">
              STATEMENT NOTES
            </div>
            <div class="notes-text">
              Total transaction entries: {{ summary?.transactionCount ?? itemsList.length }}
            </div>
          </div>
        </div>


        <!-- Totals -->
        <div class="totals-area">

          <div class="total-row">
            <span>Total Debit (Purchases)</span>
            <strong>
              {{ formatCurrency(summary?.totalDebit ?? summary?.totalPurchases) }}
            </strong>
          </div>

          <div class="total-row">
            <span>Total Credit (Paid)</span>
            <strong>
              {{ formatCurrency(summary?.totalCredit ?? summary?.totalPaid) }}
            </strong>
          </div>

          <div class="total-divider"></div>

          <div class="grand-total">
            <div>
              <span>NET BALANCE</span>
              <small>Outstanding Amount</small>
            </div>

            <strong>
              {{ formatCurrency(summary?.balance) }}
            </strong>
          </div>

        </div>

      </section>


      <!-- =========================
           FOOTER
      ========================== -->
      <footer class="invoice-footer">

        <div class="footer-left">
          <div class="footer-brand">
            {{ shop?.name || 'EASYSHOP' }}
          </div>

          <div class="footer-contact">
            {{ shop?.phone || '' }}
            <span v-if="shop?.phone && shop?.email"> • </span>
            {{ shop?.email || '' }}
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
        This is a computer-generated ledger statement.
      </div>

    </div>
  </div>
</template>


<script setup lang="ts">
import { ref, computed } from 'vue';
import dayjs from 'dayjs';

const props = defineProps<{
  supplier?: any;
  transactions?: any[];
  summary?: any;
  shop?: any;
  isAutoParts?: boolean;
}>();

const ledgerRef = ref<HTMLElement | null>(null);

const supplierName = computed(() => props.supplier?.name || 'Unknown Supplier');
const supplierPhone = computed(() => props.supplier?.phone || '');
const supplierAddress = computed(() => props.supplier?.address || '');
const supplierEmail = computed(() => props.supplier?.email || '');

const currentDate = computed(() => dayjs().format('DD MMM YYYY'));

const itemsList = computed(() => {
  return Array.isArray(props.transactions) ? props.transactions : [];
});

function getDebit(item: any): number {
  if (item.debit !== undefined && item.debit !== null) {
    return Number(item.debit) || 0;
  }
  if (item.type === 'purchase') {
    return Number(item.amount) || 0;
  }
  return 0;
}

function getCredit(item: any): number {
  if (item.credit !== undefined && item.credit !== null) {
    return Number(item.credit) || 0;
  }
  if (item.type === 'payment') {
    return Number(item.amount) || 0;
  }
  return 0;
}

function getQuantity(item: any): number {
  return Number(item.quantity || item.qty || 0);
}

function formatCurrency(price: any): string {
  const num = Number(price);
  if (isNaN(num) || num === 0) {
    return '0';
  }
  return Math.round(num).toLocaleString();
}

function formatDate(date: string): string {
  if (!date) return '-';
  const parsed = dayjs(date);
  return parsed.isValid() ? parsed.format('DD MMM YYYY') : '-';
}

defineExpose({
  ledgerRef,
});
</script>


<style scoped>

/* =========================================================
   BASE & PAGE WRAPPER
========================================================= */

* {
  box-sizing: border-box;
}

.ledger-page {
  width: 100%;
  background: #eef2f6;
  padding: 24px;
  font-family: Arial, Helvetica, sans-serif;
  color: #17202a;
}

.ledger-container {
  position: relative;
  width: 210mm;
  min-height: 297mm;
  height: auto;
  margin: 0 auto;
  background: #ffffff;
  padding: 14mm 15mm 11mm;
  overflow: visible;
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

.invoice-heading {
  width: 70mm;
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
   TABLE (SIMPLIFIED & COMPACTED)
========================================================= */

.items-section {
  width: 100%;
}

.items-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  font-size: 8px;
}

.items-table thead {
  display: table-header-group;
}

.items-table th {
  height: 24px;
  padding: 5px 6px;
  background: #111111;
  color: #ffffff;
  border: 1px solid #111111;
  font-size: 6.5px;
  font-weight: 800;
  letter-spacing: .6px;
  text-align: left;
  text-transform: uppercase;
}

.items-table td {
  padding: 5px 6px;
  border-bottom: 1px solid #d0d0d0;
  color: #222222;
  vertical-align: middle;
  line-height: 1.25;
  font-size: 8px;
}

/* Remove vertical borders for cleaner look */
.items-table td:first-child {
  border-left: 1px solid #d0d0d0;
}

.items-table td:last-child {
  border-right: 1px solid #d0d0d0;
}

.items-table tbody tr:nth-child(even) td {
  background: #f5f5f5;
}

.items-table tbody tr {
  page-break-inside: avoid;
}

.items-table tbody tr:last-child td {
  border-bottom: 1px solid #111111;
}

/* Column widths - Auto Parts (7 cols) */
.col-no { width: 6%; }
.col-date { width: 14%; }
.col-desc { width: 38%; }
.col-qty { width: 8%; }
.col-amount { width: 11.33%; }

.center { text-align: center !important; }
.right { text-align: right !important; }

.item-number {
  font-size: 6.5px;
  font-weight: 700;
  color: #555555 !important;
}

.date-cell {
  font-size: 7.5px;
  color: #444444;
  white-space: nowrap;
}

.qty-cell {
  font-size: 7.5px;
  font-weight: 600;
  color: #333333;
}

.product-name {
  font-weight: 600;
  color: #111111;
}

.amount-cell {
  font-weight: 700;
  color: #111111 !important;
  font-size: 7.5px;
}

.balance-col {
  background: #f0f0f0 !important;
  font-weight: 800;
}

.items-table tbody tr:nth-child(even) .balance-col {
  background: #e8e8e8 !important;
}

.balance-due {
  color: #111111 !important;
  font-weight: 900;
}

.empty-row {
  height: 45px;
  text-align: center;
  color: #777777 !important;
  font-style: italic;
  font-size: 8px;
}


/* =========================================================
   BOTTOM SECTION & TOTALS
========================================================= */

.bottom-section {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 18px;
  margin-top: 14px;
}

.notes-area {
  flex: 1;
  min-width: 0;
}

.notes-box {
  border-left: 3px solid #cccccc;
  padding: 6px 9px;
  margin-bottom: 10px;
}

.notes-title {
  font-size: 7px;
  font-weight: 800;
  letter-spacing: 1.2px;
  color: #666666;
  margin-bottom: 4px;
}

.notes-text {
  font-size: 8px;
  line-height: 1.4;
  color: #444444;
}

.totals-area {
  width: 78mm;
  border: 1px solid #c0c0c0;
  padding: 9px 10px;
  background: #ffffff;
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
  min-height: 18px;
  font-size: 8px;
}

.total-row span {
  color: #555555;
}

.total-row strong {
  color: #111111;
  font-weight: 700;
  text-align: right;
}

.total-divider {
  border-top: 1px solid #bbbbbb;
  margin: 6px 0;
}

.grand-total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 8px 8px;
  margin: 2px 0;
  background: #e8e8e8;
  border-left: 4px solid #111111;
}

.grand-total span {
  display: block;
  font-size: 7.5px;
  font-weight: 900;
  letter-spacing: .6px;
  color: #111111;
}

.grand-total small {
  display: block;
  font-size: 6px;
  margin-top: 1px;
  color: #666666;
}

.grand-total strong {
  font-size: 14px;
  font-weight: 900;
  color: #111111;
  white-space: nowrap;
}


/* =========================================================
   FOOTER
========================================================= */

.invoice-footer {
  display: grid;
  grid-template-columns: 1.3fr 1fr 1.3fr;
  align-items: end;
  gap: 15px;
  margin-top: 16px;
  padding-top: 9px;
  border-top: 1px solid #c0c0c0;
}

.footer-left {
  min-width: 0;
}

.footer-brand {
  font-size: 8px;
  font-weight: 900;
  letter-spacing: .5px;
  color: #222222;
  text-transform: uppercase;
}

.footer-contact {
  font-size: 6.5px;
  color: #666666;
  margin-top: 3px;
  word-break: break-word;
}

.footer-center {
  text-align: center;
  font-size: 6.5px;
  font-weight: 800;
  letter-spacing: 1.2px;
  color: #555555;
}

.footer-right {
  text-align: right;
}

.signature-line {
  width: 35mm;
  margin-left: auto;
  border-top: 1px solid #666666;
  margin-bottom: 3px;
}

.footer-right span {
  font-size: 5.5px;
  letter-spacing: 1px;
  color: #666666;
}

.generated-note {
  margin-top: 8px;
  text-align: center;
  font-size: 5.5px;
  color: #888888;
  letter-spacing: .3px;
}


/* =========================================================
   SCREEN ONLY
========================================================= */

@media screen {
  .ledger-container {
    box-shadow: 0 12px 40px rgba(20, 45, 70, .12);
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

  .ledger-page {
    width: 210mm;
    margin: 0;
    padding: 0;
    background: #ffffff !important;
  }

  .ledger-container {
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
   BLACK & WHITE PRINTER FRIENDLY
========================================================= */

@media print {
  .ledger-container,
  .ledger-page {
    color: #111111;
  }

  /* Table header - solid black */
  .items-table th {
    background: #111111 !important;
    border-color: #111111 !important;
    color: #ffffff !important;
  }

  /* Table cells - clean borders */
  .items-table td {
    border-color: #999999 !important;
    color: #111111 !important;
    background: #ffffff !important;
  }

  .items-table tbody tr:nth-child(even) td {
    background: #f2f2f2 !important;
  }

  .balance-col {
    background: #e8e8e8 !important;
  }

  .items-table tbody tr:nth-child(even) .balance-col {
    background: #dddddd !important;
  }

  .balance-due {
    color: #111111 !important;
  }

  /* Other elements */
  .brand-accent,
  .header-rule span {
    background: #111111 !important;
  }

  .billing-section {
    border-left-color: #111111 !important;
    background: #ffffff !important;
  }

  .grand-total {
    background: #e0e0e0 !important;
    border-left-color: #111111 !important;
  }

  .totals-area {
    border-color: #999999 !important;
  }

  .invoice-footer {
    border-top-color: #999999 !important;
  }

  .notes-box {
    border-left-color: #999999 !important;
  }
}


/* =========================================================
   MOBILE PREVIEW SAFETY
========================================================= */

@media screen and (max-width: 900px) {
  .ledger-page {
    padding: 10px;
    overflow-x: auto;
  }

  .ledger-container {
    margin: 0 auto;
  }
}

</style>