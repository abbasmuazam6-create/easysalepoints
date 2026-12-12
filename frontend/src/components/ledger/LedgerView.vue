<template>
  <div class="mp-page mp-scroll" style="gap: 10px">
    <!-- Toolbar -->
    <div class="mp-card mp-card-pad mp-toolbar" style="margin: 0">
      <button class="mp-btn mp-btn-light" @click="close"><i class="fa-solid fa-xmark"></i> Close</button>
      <div class="mp-tabs">
        <button v-for="p in presets" :key="p.key" class="mp-tab" :class="{ active: preset === p.key }" @click="applyPreset(p.key)">{{ p.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span style="flex: 1"></span>
      <button class="mp-btn mp-btn-ghost" :disabled="loading" title="Refresh" @click="load"><i class="fa-solid fa-rotate" :class="{ 'fa-spin': loading }"></i></button>
      <button class="mp-btn mp-btn-light" :disabled="!party || pdfBusy" @click="savePdf"><i class="fa-solid fa-download"></i> Save PDF</button>
      <button class="mp-btn mp-btn-primary" :disabled="!party || pdfBusy" @click="print"><i class="fa-solid" :class="pdfBusy ? 'fa-spinner fa-spin' : 'fa-print'"></i> Print</button>
    </div>

    <div v-if="loading && !party" class="mp-empty">Loading ledger…</div>

    <!-- The printed ledger (your usual ledger design), made off-screen only while printing -->
    <div v-if="pdfMounted" class="lv-pdf-host" aria-hidden="true">
      <CustomerLedgerPDF v-if="kind === 'customer'" ref="pdfRef" :model-value="{ startDate: from, endDate: to }" :customer="party" :transactions="rawTx" :summary="pdfSummary" :shop="pdfShop" />
      <SupplierLedgerPDF v-else ref="pdfRef" :supplier="party" :transactions="rawTx" :summary="pdfSummary" :shop="pdfShop" />
    </div>

    <div v-if="party" ref="reportEl" class="rp-shell">
      <!-- Party + balances -->
      <div class="kp-grid">
        <div class="kp" :class="kind === 'customer' ? 'rs-blue' : 'rs-violet'">
          <div class="kp-top"><span class="kp-l">{{ kind === 'customer' ? 'Customer' : 'Supplier' }}</span><span class="kp-ic"><i :class="kind === 'customer' ? 'fa-solid fa-user' : 'fa-solid fa-truck-field'"></i></span></div>
          <div class="kp-v" style="font-size: 17px">{{ party.name }}</div>
          <div class="kp-s"><span>{{ party.phone || 'No phone' }}{{ party.address ? ' · ' + party.address : '' }}</span></div>
        </div>
        <div class="kp rs-slate">
          <div class="kp-top"><span class="kp-l">Opening balance</span><span class="kp-ic"><i class="fa-solid fa-flag"></i></span></div>
          <div class="kp-v">{{ fmt(opening) }}</div>
          <div class="kp-s"><span>{{ from ? 'before ' + dateLabel(from) : 'start of account' }}</span></div>
        </div>
        <div class="kp rs-amber">
          <div class="kp-top"><span class="kp-l">{{ kind === 'customer' ? 'Sales (debit)' : 'Purchases (debit)' }}</span><span class="kp-ic"><i class="fa-solid fa-arrow-up"></i></span></div>
          <div class="kp-v">{{ fmt(totalDebit) }}</div>
          <div class="kp-s"><span>{{ kind === 'customer' ? 'payments received' : 'payments made' }}: {{ fmt(totalCredit) }}</span></div>
        </div>
        <div class="kp" :class="closing > 0 ? 'rs-rose' : 'rs-green'">
          <div class="kp-top"><span class="kp-l">Closing balance</span><span class="kp-ic"><i class="fa-solid fa-scale-balanced"></i></span></div>
          <div class="kp-v" :class="closing > 0 ? 'bad' : 'good'">{{ fmt(closing) }}</div>
          <div class="kp-s"><span>{{ closing > 0 ? (kind === 'customer' ? 'customer owes you' : 'you owe the supplier') : closing < 0 ? 'paid in advance' : 'settled' }}{{ to ? ' · on ' + dateLabel(to) : '' }}</span></div>
        </div>
      </div>

      <ReportSection :title="kind === 'customer' ? 'Customer ledger' : 'Supplier ledger'" :color="kind === 'customer' ? 'blue' : 'violet'" icon="fa-solid fa-book"
        :subtitle="`${periodText} · debit = ${kind === 'customer' ? 'sale / bill' : 'purchase'}, credit = payment ${kind === 'customer' ? 'received' : 'made'}, balance = what is still owed`"
        :figure="rows.length" figure-label="entries">
        <table class="rp-table">
          <thead>
            <tr><th style="width: 105px">Date</th><th>Details</th><th>Reference</th><th class="r">Debit</th><th class="r">Credit</th><th class="r">Balance</th></tr>
          </thead>
          <tbody>
            <tr class="result" style="font-weight: 600">
              <td>{{ from ? dateLabel(from) : '' }}</td><td colspan="4">Opening balance</td><td class="r">{{ fmt(opening) }}</td>
            </tr>
            <tr v-for="(r, i) in rows" :key="i">
              <td>{{ dateLabel(r.date) }}</td>
              <td>{{ r.description }}</td>
              <td class="mp-muted">{{ r.reference || '' }}</td>
              <td class="r">{{ r.debit ? fmt(r.debit) : '' }}</td>
              <td class="r rp-good">{{ r.credit ? fmt(r.credit) : '' }}</td>
              <td class="r" :class="r.balance > 0 ? '' : 'rp-good'"><b>{{ fmt(r.balance) }}</b></td>
            </tr>
            <tr v-if="!rows.length"><td colspan="6" class="mp-muted">No entries in this period</td></tr>
          </tbody>
          <tfoot>
            <tr><td></td><td>Totals for the period</td><td></td><td class="r">{{ fmt(totalDebit) }}</td><td class="r">{{ fmt(totalCredit) }}</td><td class="r">{{ fmt(closing) }}</td></tr>
          </tfoot>
        </table>
      </ReportSection>
    </div>
  </div>
</template>

<script setup lang="ts">
/**
 * Customer or supplier ledger with From / To dates: opening balance, every entry with a running
 * balance, closing balance, and a letterhead print. Shared by both ledger pages.
 */
import '@/styles/module-pages.css';
import { ref, computed, onMounted, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import ReportSection from '@/components/restaurant/ReportSection.vue';
import html2canvas from 'html2canvas';
import jsPDF from 'jspdf';
import CustomerLedgerPDF from '@/components/pdf/CustomerLedgerPDF.vue';
import SupplierLedgerPDF from '@/components/pdf/SupplierLedgerPDF.vue';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import { useTabStore } from '@/stores/tabs';

const props = defineProps<{ kind: 'customer' | 'supplier'; id: number; tabId?: string }>();
const router = useRouter();
const shopStore = useShopStore();
const { showToast } = useToastStore();
const tabStore = useTabStore();

/** Opened as a tab: close the tab. Opened from a link: go back. */
function close() {
  if (props.tabId && tabStore.isTabOpen(props.tabId)) tabStore.removeTab(props.tabId);
  else router.back();
}

const presets = [
  { key: 'month', label: 'This month' },
  { key: 'last', label: 'Last month' },
  { key: 'year', label: 'This year' },
  { key: 'all', label: 'All' },
];
const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const preset = ref('month');
const from = ref('');
const to = ref('');
const loading = ref(false);
const party = ref<any>(null);
const rows = ref<{ date: string; description: string; reference?: string; debit: number; credit: number; balance: number }[]>([]);
const summary = ref<any>({});
const rawTx = ref<any[]>([]); // as the server sends them, for the printed ledger

const fmt = (v: any) => 'Rs ' + Number(v || 0).toLocaleString('en-PK', { maximumFractionDigits: 2 });
const dateLabel = (s?: string) => (s ? new Date(String(s).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { day: '2-digit', month: 'short', year: 'numeric' }) : '');
const periodText = computed(() => (from.value || to.value ? `${from.value ? dateLabel(from.value) : 'Start'} – ${to.value ? dateLabel(to.value) : 'today'}` : 'All dates'));

const totalDebit = computed(() => rows.value.reduce((t, r) => t + Number(r.debit || 0), 0));
const totalCredit = computed(() => rows.value.reduce((t, r) => t + Number(r.credit || 0), 0));
const opening = computed(() => Number(summary.value.opening_balance || 0));
const closing = computed(() => Number(summary.value.closing_balance ?? summary.value.balance ?? 0));

function applyPreset(key: string) {
  preset.value = key;
  const now = new Date();
  if (key === 'month') { from.value = iso(new Date(now.getFullYear(), now.getMonth(), 1)); to.value = iso(now); }
  if (key === 'last') { from.value = iso(new Date(now.getFullYear(), now.getMonth() - 1, 1)); to.value = iso(new Date(now.getFullYear(), now.getMonth(), 0)); }
  if (key === 'year') { from.value = iso(new Date(now.getFullYear(), 0, 1)); to.value = iso(now); }
  if (key === 'all') { from.value = ''; to.value = ''; }
  load();
}

async function load() {
  loading.value = true;
  try {
    const url = props.kind === 'customer' ? `/customers/${props.id}/ledger` : `/suppliers/${props.id}/ledger`;
    const res = await api.get(url, { params: { start_date: from.value || undefined, end_date: to.value || undefined } });
    const d = res.data?.data || res.data || {};
    party.value = d.customer || d.supplier || party.value;
    summary.value = d.summary || {};
    rawTx.value = d.transactions || d.ledger || [];
    rows.value = (d.transactions || [])
      // the server adds an "Opening Balance" row; we show the opening balance separately
      .filter((t: any) => !String(t.description || '').startsWith('Opening Balance'))
      .map((t: any) => ({
        date: t.date || t.transaction_date || '',
        description: t.description || (t.type === 'purchase' ? 'Purchase' : 'Payment'),
        reference: t.reference || t.invoice_number || '',
        debit: Number(t.debit || 0),
        credit: Number(t.credit || 0),
        balance: Number(t.balance ?? t.running_balance ?? 0),
      }));
    if (props.kind === 'customer' && !from.value) {
      // without From the opening balance is the account's own opening balance (already the first row for customers)
      summary.value.opening_balance = Number(party.value?.opening_balance || 0);
    }
  } catch (e: any) {
    showToast(e?.response?.data?.message || 'Could not load the ledger', 'error');
  } finally {
    loading.value = false;
  }
}

const reportEl = ref<HTMLElement | null>(null);

// ---------- Print / Save PDF: the usual ledger design, opened in a new browser tab ----------
const pdfMounted = ref(false);
const pdfBusy = ref(false);
const pdfRef = ref<any>(null);
const pdfShop = computed(() => {
  const s: any = shopStore.currentShop || {};
  return { name: s.name || 'EasyShop POS', address: s.address || '', phone: s.phone || '', email: s.email || '', tax_number: s.tax_number || '', logo: (shopStore as any).shopLogoUrl || '' };
});
const pdfSummary = computed(() => {
  const sm = summary.value || {};
  const debit = Number(sm.totalDebit ?? sm.totalSales ?? sm.totalPurchases ?? 0);
  const credit = Number(sm.totalCredit ?? sm.totalPaid ?? 0);
  return props.kind === 'customer'
    ? { totalSales: debit, totalPaid: credit, balance: Number(sm.balance ?? closing.value), transactionCount: sm.transactionCount ?? rawTx.value.length, totalDebit: debit, totalCredit: credit }
    : { totalPurchases: debit, totalPaid: credit, balance: Number(sm.balance ?? closing.value), transactionCount: sm.transactionCount ?? rawTx.value.length, totalDebit: debit, totalCredit: credit };
});

async function makePdf(): Promise<jsPDF | null> {
  pdfMounted.value = true;
  await nextTick();
  await new Promise((r) => setTimeout(r, 150)); // let the logo load
  const el: HTMLElement | null = pdfRef.value?.ledgerRef || pdfRef.value?.$el || null;
  if (!el) return null;
  const filterBar = el.querySelector('.filter-bar') as HTMLElement | null;
  if (filterBar) filterBar.style.display = 'none';
  try {
    const canvas = await html2canvas(el, { scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff', logging: false });
    const pdf = new jsPDF('p', 'mm', 'a4');
    const pageW = pdf.internal.pageSize.getWidth();
    const pageH = pdf.internal.pageSize.getHeight();
    const pxPerPage = Math.floor((canvas.width * pageH) / pageW);
    // ignore the white space under the last line (it made an extra blank page)
    const usedHeight = contentHeight(canvas);
    // long ledgers continue on the next pages instead of being cut off
    for (let y = 0, page = 0; y < usedHeight; y += pxPerPage, page++) {
      const h = Math.min(pxPerPage, usedHeight - y);
      if (page > 0 && !hasInk(canvas, y, h)) break; // nothing printed on what is left
      const part = document.createElement('canvas');
      part.width = canvas.width;
      part.height = h;
      part.getContext('2d')!.drawImage(canvas, 0, y, canvas.width, h, 0, 0, canvas.width, h);
      if (page > 0) pdf.addPage();
      pdf.addImage(part.toDataURL('image/png'), 'PNG', 0, 0, pageW, (h * pageW) / canvas.width);
    }
    return pdf;
  } catch {
    showToast('Could not make the PDF', 'error');
    return null;
  } finally {
    pdfMounted.value = false;
  }
}

/** Height of the canvas down to the last row that has anything on it (not white). */
function contentHeight(canvas: HTMLCanvasElement): number {
  const ctx = canvas.getContext('2d');
  if (!ctx) return canvas.height;
  const w = canvas.width;
  const step = 8; // check every 8th pixel row, from the bottom up
  for (let y = canvas.height - 1; y >= 0; y -= step) {
    const top = Math.max(0, y - step + 1);
    if (hasInk(canvas, top, y - top + 1, ctx, w)) return Math.min(canvas.height, y + 1 + 16); // small margin below
  }
  return canvas.height;
}

/** True when the given band of rows has a non-white pixel. */
function hasInk(canvas: HTMLCanvasElement, y: number, h: number, ctx = canvas.getContext('2d'), w = canvas.width): boolean {
  if (!ctx || h <= 0) return false;
  const data = ctx.getImageData(0, y, w, h).data;
  for (let i = 0; i < data.length; i += 16) { // every 4th pixel
    if (data[i] < 245 || data[i + 1] < 245 || data[i + 2] < 245) return true;
  }
  return false;
}

const fileName = () => `${props.kind === 'customer' ? 'Customer' : 'Supplier'}_Ledger_${String(party.value?.name || props.id).replace(/[^A-Za-z0-9 _-]+/g, '').trim() || props.id}.pdf`;

async function savePdf() {
  if (pdfBusy.value) return;
  pdfBusy.value = true;
  try {
    const pdf = await makePdf();
    if (pdf) pdf.save(fileName());
  } finally {
    pdfBusy.value = false;
  }
}

/** Opens the printed ledger (PDF) in a new browser tab and starts printing there. */
async function print() {
  if (pdfBusy.value) return;
  const win = window.open('', '_blank'); // open now, so the browser does not block it as a pop-up
  if (!win) {
    showToast('Please allow pop-ups for this site to print', 'warning');
    return;
  }
  win.document.write('<p style="font-family:sans-serif;padding:20px">Preparing the ledger…</p>');
  pdfBusy.value = true;
  try {
    const pdf = await makePdf();
    if (!pdf) {
      win.close();
      return;
    }
    win.location.href = String(pdf.output('bloburl'));
    setTimeout(() => {
      try { win.focus(); win.print(); } catch { /* the PDF viewer has its own Print button */ }
    }, 800);
  } finally {
    pdfBusy.value = false;
  }
}

onMounted(() => applyPreset('month'));
</script>

<style scoped>
.lv-pdf-host { position: fixed; left: -10000px; top: 0; pointer-events: none; }
/* the ledger design forces one A4 height plus padding (more than a page): let it end with the last line */
.lv-pdf-host :deep(.ledger-container) { min-height: 0 !important; }
</style>
