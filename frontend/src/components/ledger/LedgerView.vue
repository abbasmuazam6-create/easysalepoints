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
      <button class="mp-btn mp-btn-primary" :disabled="!party" @click="print"><i class="fa-solid fa-file-pdf"></i> Print / PDF</button>
    </div>

    <div v-if="loading && !party" class="mp-empty">Loading ledger…</div>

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
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import ReportSection from '@/components/restaurant/ReportSection.vue';
import { printReport, periodLabel } from '@/utils/printReport';
import { useShopStore } from '@/stores/shop';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { useTabStore } from '@/stores/tabs';

const props = defineProps<{ kind: 'customer' | 'supplier'; id: number; tabId?: string }>();
const router = useRouter();
const shopStore = useShopStore();
const authStore = useAuthStore();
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
function print() {
  const s: any = shopStore.currentShop || {};
  printReport({
    element: reportEl.value,
    title: `${props.kind === 'customer' ? 'Customer' : 'Supplier'} Ledger · ${party.value?.name || ''}`,
    period: from.value || to.value ? periodLabel(from.value || to.value, to.value || iso(new Date())) : 'All dates',
    shop: { name: s.name, address: s.address, phone: s.phone, logo_url: s.logo_url || null },
    printedBy: authStore.user?.name,
  });
}

onMounted(() => applyPreset('month'));
</script>
