<template>
  <div class="mp-page mp-scroll" style="gap: 10px">
    <!-- Period + actions -->
    <div class="mp-card mp-card-pad mp-toolbar" style="margin: 0">
      <div class="mp-tabs">
        <button v-for="x in presets" :key="x.key" class="mp-tab" :class="{ active: preset === x.key }" @click="applyPreset(x.key)">{{ x.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span style="flex: 1"></span>
      <button class="mp-btn mp-btn-ghost" :disabled="loading" title="Refresh" @click="load"><font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'fa-spin': loading }" /></button>
      <button class="mp-btn mp-btn-primary" :disabled="!r" @click="printPage"><font-awesome-icon icon="fa-solid fa-file-pdf" /> Print / PDF</button>
    </div>

    <!-- Which report -->
    <div class="rp-tabs-bar">
      <button v-for="x in tabs" :key="x.key" class="rp-tab" :class="{ active: tab === x.key }" @click="tab = x.key">
        <i :class="x.icon"></i>
        <span>{{ x.label }}<span class="tab-sub">{{ x.sub }}</span></span>
      </button>
    </div>

    <div v-if="loading && !r" class="mp-empty">Loading…</div>

    <div v-if="r" ref="reportEl" class="rp-shell">
      <!-- ================= OVERVIEW ================= -->
      <template v-if="tab === 'overview'">
        <div class="kp-grid">
          <div class="kp rs-blue">
            <div class="kp-top"><span class="kp-l">Sales</span><span class="kp-ic"><i class="fa-solid fa-cash-register"></i></span></div>
            <div class="kp-v">{{ fmt(t.sales) }}</div>
            <div class="kp-s"><DeltaChip :now="t.sales" :before="p?.sales" /><span>{{ t.orders }} bills · avg {{ fmt(t.average_bill) }}</span></div>
          </div>
          <div class="kp" :class="t.net_profit >= 0 ? 'rs-green' : 'rs-rose'">
            <div class="kp-top"><span class="kp-l">{{ t.net_profit >= 0 ? 'Profit' : 'Loss' }}</span><span class="kp-ic"><i class="fa-solid fa-sack-dollar"></i></span></div>
            <div class="kp-v" :class="t.net_profit >= 0 ? 'good' : 'bad'">{{ fmt(t.net_profit) }}</div>
            <div class="kp-s"><DeltaChip :now="t.net_profit" :before="p?.net_profit" /><span>{{ margin }}% of sales</span></div>
          </div>
          <div class="kp rs-amber">
            <div class="kp-top"><span class="kp-l">Costs</span><span class="kp-ic"><i class="fa-solid fa-receipt"></i></span></div>
            <div class="kp-v">{{ fmt(costs) }}</div>
            <div class="kp-s"><DeltaChip :now="costs" :before="prevCosts" lower-is-better /><span>food, expenses &amp; wastage</span></div>
          </div>
          <div class="kp rs-indigo">
            <div class="kp-top"><span class="kp-l">Cash in drawer</span><span class="kp-ic"><i class="fa-solid fa-money-bill-wave"></i></span></div>
            <div class="kp-v">{{ fmt(cashExpected) }}</div>
            <div class="kp-s"><span>should be there now</span></div>
          </div>
        </div>

        <ReportInsights :summary="r" :fmt="fmt" :limit="3" />

        <div class="rp-grid-2">
          <ReportSection title="Sales trend" color="blue" icon="fa-solid fa-chart-line"
            :subtitle="days.length > 1 ? 'Sales and profit for each day. Profit per day = sales − tax − food cost − expenses of that day.' : `This period compared with ${prevLabel || 'the period before'}. Choose “7 days” or “This month” for a daily trend.`">
            <SimpleChart v-if="days.length > 1" type="bar" :labels="days.map((d) => dayShort(d.d))" :series="[{ label: 'Sales', values: days.map((d) => d.sales), color: '#0284c7' }, { label: 'Profit', values: days.map((d) => d.profit), color: '#059669' }]" :format="fmt" :height="240" />
            <SimpleChart v-else type="bar" :labels="['Sales', 'Costs', 'Profit']" :series="[{ label: 'This period', values: [t.sales, costs, t.net_profit], color: '#0284c7' }, { label: 'Before', values: [p?.sales || 0, prevCosts || 0, p?.net_profit || 0], color: '#cbd5e1' }]" :format="fmt" :height="240" />
          </ReportSection>

          <ReportSection title="Where the money went" color="green" icon="fa-solid fa-scale-balanced"
            subtitle="Out of what customers paid: tax, food, expenses and wastage, and what was left as profit."
            :figure="fmt(t.net_profit)" :figure-label="t.net_profit >= 0 ? 'profit' : 'loss'">
            <div class="rp-flow">
              <div v-for="f in flow" :key="f.label" class="rp-flow-row">
                <span>{{ f.label }} <span class="mp-muted" style="font-size: 11px">{{ f.pct }}</span></span>
                <b :style="{ color: f.minus ? '#b91c1c' : '#0f172a' }">{{ f.minus ? '− ' : '' }}{{ fmt(f.value) }}</b>
                <div class="rp-flow-bar"><div :style="{ width: f.width + '%', background: f.color }"></div></div>
              </div>
              <div class="rp-flow-row rp-flow-total" :style="{ color: t.net_profit >= 0 ? '#047857' : '#b91c1c' }">
                <span>= {{ t.net_profit >= 0 ? 'Profit' : 'Loss' }}</span><span>{{ fmt(t.net_profit) }}</span>
              </div>
            </div>
            <p class="mp-muted" style="margin-top: 10px; font-size: 11px">Not included: {{ r.open.orders }} unpaid running order(s) worth {{ fmt(r.open.amount) }} and {{ r.cancelled.orders }} cancelled bill(s).</p>
          </ReportSection>
        </div>
      </template>

      <!-- ================= SALES ================= -->
      <template v-if="tab === 'sales'">
        <div class="rp-grid-2">
          <ReportSection title="How customers paid" color="blue" icon="fa-solid fa-credit-card"
            subtitle="Udhaar bills are on customers' khata and are not cash in hand yet." :figure="fmt(t.sales)" figure-label="total">
            <BreakdownChart :items="r.by_payment_method.map((x: any) => ({ label: paymentLabel(x.payment_method, settings), value: Number(x.amount), sub: x.orders + ' bills' }))" :fmt="fmt" center-label="received" />
          </ReportSection>
          <ReportSection title="Dine-in, takeaway & delivery" color="blue" icon="fa-solid fa-utensils"
            subtitle="Which type of order brings the most money, with the average bill for each." :figure="t.orders" figure-label="bills">
            <BreakdownChart :items="r.by_order_type.map((x: any) => ({ label: typeLabel(x.order_type), value: Number(x.amount), sub: `${x.orders} bills · avg ${fmt(Number(x.amount) / Math.max(1, x.orders))}` }))" :fmt="fmt" center-label="sales" />
          </ReportSection>
        </div>
        <div class="rp-grid-2">
          <ReportSection title="Sales by cashier" color="indigo" icon="fa-solid fa-user-tie"
            subtitle="Bills each cashier took payment for, and the discounts they gave." :figure="fmt(t.discounts)" figure-label="discounts">
            <SimpleChart v-if="r.by_cashier.length" type="bar" horizontal color="#4f46e5" :labels="r.by_cashier.map((c: any) => c.cashier || '—')" :values="r.by_cashier.map((c: any) => Number(c.amount))" :format="fmt" :height="Math.max(110, r.by_cashier.length * 36)" />
            <div class="rs-divider"></div>
            <table class="rp-table">
              <thead><tr><th>Cashier</th><th class="r">Bills</th><th class="r">Sales</th><th class="r">Discounts</th></tr></thead>
              <tbody>
                <tr v-for="c in r.by_cashier" :key="c.cashier || 'x'"><td>{{ c.cashier || '—' }}</td><td class="r">{{ c.orders }}</td><td class="r">{{ fmt(c.amount) }}</td><td class="r" :class="Number(c.discounts) ? 'rp-bad' : ''">{{ fmt(c.discounts) }}</td></tr>
                <tr v-if="!r.by_cashier.length"><td colspan="4" class="mp-muted">No sales</td></tr>
              </tbody>
            </table>
          </ReportSection>
          <ReportSection title="Day by day" color="green" icon="fa-solid fa-calendar-days"
            subtitle="Profit per day = sales − tax − food cost − expenses of that day." :figure="days.length" figure-label="days">
            <table class="rp-table">
              <thead><tr><th>Date</th><th class="r">Bills</th><th class="r">Sales</th><th class="r">Avg bill</th><th class="r">Profit</th></tr></thead>
              <tbody>
                <tr v-for="d in days" :key="d.d"><td>{{ dayLong(d.d) }}</td><td class="r">{{ d.orders }}</td><td class="r">{{ fmt(d.sales) }}</td><td class="r">{{ fmt(d.orders ? d.sales / d.orders : 0) }}</td><td class="r" :class="d.profit >= 0 ? 'rp-good' : 'rp-bad'">{{ fmt(d.profit) }}</td></tr>
                <tr v-if="!days.length"><td colspan="5" class="mp-muted">No sales in this period</td></tr>
              </tbody>
              <tfoot v-if="days.length"><tr><td>Total</td><td class="r">{{ sum(days, 'orders') }}</td><td class="r">{{ fmt(sum(days, 'sales')) }}</td><td class="r">{{ fmt(t.average_bill) }}</td><td class="r">{{ fmt(sum(days, 'profit')) }}</td></tr></tfoot>
            </table>
          </ReportSection>
        </div>
        <ReportSection v-if="(r.by_rider || []).length" title="Deliveries by rider" color="teal" icon="fa-solid fa-motorcycle"
          subtitle="Paid delivery orders per rider. “Cash to hand over” is what each rider collected in cash from customers."
          :figure="sum(r.by_rider, 'orders')" figure-label="deliveries">
          <table class="rp-table">
            <thead><tr><th>Rider</th><th class="r">Deliveries</th><th class="r">Amount</th><th class="r">Cash to hand over</th></tr></thead>
            <tbody><tr v-for="x in r.by_rider" :key="x.rider"><td>{{ x.rider }}</td><td class="r">{{ x.orders }}</td><td class="r">{{ fmt(x.amount) }}</td><td class="r"><b>{{ fmt(x.cash) }}</b></td></tr></tbody>
            <tfoot><tr><td>Total</td><td class="r">{{ sum(r.by_rider, 'orders') }}</td><td class="r">{{ fmt(sum(r.by_rider, 'amount')) }}</td><td class="r">{{ fmt(sum(r.by_rider, 'cash')) }}</td></tr></tfoot>
          </table>
        </ReportSection>
      </template>

      <!-- ================= MENU ITEMS ================= -->
      <template v-if="tab === 'items'">
        <div class="rp-grid-2">
          <ReportSection title="Top 10 by sales" color="amber" icon="fa-solid fa-fire" subtitle="The items customers spend the most money on.">
            <SimpleChart v-if="topBySales.length" type="bar" horizontal color="#d97706" :labels="topBySales.map((i) => i.name)" :values="topBySales.map((i) => i.amount)" :format="fmt" :height="Math.max(150, topBySales.length * 30)" />
            <div v-else class="rp-bd-empty">No items sold</div>
          </ReportSection>
          <ReportSection title="Top 10 by profit" color="green" icon="fa-solid fa-coins" subtitle="Profit = sales − food cost. Only items with a cost or recipe are shown.">
            <SimpleChart v-if="topByProfit.length" type="bar" horizontal color="#059669" :labels="topByProfit.map((i) => i.name)" :values="topByProfit.map((i) => i.profit)" :format="fmt" :height="Math.max(150, topByProfit.length * 30)" />
            <div v-else class="rp-bd-empty">Set a cost or recipe for menu items to see profit per item</div>
          </ReportSection>
        </div>
        <ReportSection title="All items sold" color="amber" icon="fa-solid fa-list"
          subtitle="Margin = profit ÷ sales. Red margins are below 40%; “no cost” means the item has no cost or recipe yet."
          :figure="itemRows.length" figure-label="items">
          <table class="rp-table">
            <thead><tr><th>#</th><th>Item</th><th class="r">Sold</th><th class="r">Sales</th><th class="r">Food cost</th><th class="r">Profit</th><th class="r">Margin</th><th>Share of sales</th></tr></thead>
            <tbody>
              <tr v-for="(i, idx) in itemRows" :key="i.name">
                <td>{{ idx + 1 }}</td><td>{{ i.name }}</td><td class="r">{{ qty(i.qty) }}</td><td class="r"><b>{{ fmt(i.amount) }}</b></td><td class="r">{{ fmt(i.cost) }}</td>
                <td class="r" :class="i.profit >= 0 ? 'rp-good' : 'rp-bad'">{{ fmt(i.profit) }}</td>
                <td class="r" :class="i.cost === 0 ? 'mp-muted' : i.margin < 40 ? 'rp-bad' : ''">{{ i.cost === 0 ? 'no cost' : i.margin + '%' }}</td>
                <td><div style="display: flex; align-items: center; gap: 6px"><div class="rp-share"><div :style="{ width: i.share + '%' }"></div></div>{{ i.share }}%</div></td>
              </tr>
              <tr v-if="!itemRows.length"><td colspan="8" class="mp-muted">No items sold in this period</td></tr>
            </tbody>
            <tfoot v-if="itemRows.length"><tr><td></td><td>Total</td><td></td><td class="r">{{ fmt(sum(itemRows, 'amount')) }}</td><td class="r">{{ fmt(sum(itemRows, 'cost')) }}</td><td class="r">{{ fmt(sum(itemRows, 'profit')) }}</td><td></td><td></td></tr></tfoot>
          </table>
        </ReportSection>
      </template>

      <!-- ================= CASH & EXPENSES ================= -->
      <template v-if="tab === 'cash'">
        <div class="rp-grid-2">
          <ReportSection title="Day-end cash check" color="indigo" icon="fa-solid fa-money-bill-wave"
            subtitle="Count the cash in the drawer, type it below, and see if it matches." :figure="fmt(cashExpected)" figure-label="should be in drawer">
            <table class="rp-table">
              <tbody>
                <tr><td>Cash bills</td><td class="r">{{ fmt(r.drawer?.cash_sales || 0) }}</td></tr>
                <tr><td>+ Udhaar collected in cash</td><td class="r">{{ fmt(r.drawer?.udhaar_collected_cash || 0) }}</td></tr>
                <tr class="minus"><td>− Expenses paid from drawer</td><td class="r">{{ fmt(r.drawer?.drawer_expenses || 0) }}</td></tr>
                <tr v-for="(e, i) in r.drawer?.drawer_expense_list || []" :key="i"><td style="padding-left: 22px" class="mp-muted">{{ e.name }}</td><td class="r mp-muted">{{ fmt(e.amount) }}</td></tr>
                <tr v-if="r.drawer?.supplier_paid_from_drawer" class="minus"><td>− Suppliers paid from drawer</td><td class="r">{{ fmt(r.drawer.supplier_paid_from_drawer) }}</td></tr>
                <tr class="result"><td>= Cash that should be in drawer</td><td class="r">{{ fmt(cashExpected) }}</td></tr>
              </tbody>
            </table>
            <div class="mp-field" style="margin: 12px 0 8px"><label class="mp-label">Cash counted in drawer</label><input v-model.number="cashCounted" type="number" class="mp-input" placeholder="Type the counted amount" /></div>
            <div v-if="cashCounted !== null && (cashCounted as any) !== ''" class="rp-ins" :class="cashDiff === 0 ? 'rp-ins-good' : 'rp-ins-bad'">
              <i class="rp-ins-ic" :class="cashDiff === 0 ? 'fa-solid fa-check' : 'fa-solid fa-triangle-exclamation'"></i>
              <div><div class="rp-ins-t">{{ cashDiff === 0 ? 'Balanced' : cashDiff > 0 ? `Extra cash: ${fmt(cashDiff)}` : `Cash short: ${fmt(Math.abs(cashDiff))}` }}</div>
                <div class="rp-ins-x">{{ cashDiff === 0 ? 'The drawer matches the system.' : 'Check for an expense or payment that was not entered, or a bill paid by the wrong method.' }}</div></div>
            </div>
            <p class="mp-muted" style="margin-top: 8px; font-size: 11px">Expenses and supplier payments marked “Drawer cash” are already subtracted above.</p>
          </ReportSection>

          <ReportSection title="Expenses" color="orange" icon="fa-solid fa-wallet"
            subtitle="Running costs entered for these dates, by category." :figure="fmt(t.expenses)" figure-label="total">
            <BreakdownChart :items="r.expenses_by_category.map((e: any) => ({ label: e.category, value: Number(e.amount) }))" :fmt="fmt" center-label="expenses" :colors="['#ea580c', '#f59e0b', '#ef4444', '#8b5cf6', '#0ea5e9', '#14b8a6', '#64748b', '#ec4899']" empty-text="No expenses entered for this period" />
          </ReportSection>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import SimpleChart from '@/components/charts/SimpleChart.vue';
import BreakdownChart from '@/components/charts/BreakdownChart.vue';
import ReportInsights from '@/components/restaurant/ReportInsights.vue';
import DeltaChip from '@/components/restaurant/DeltaChip.vue';
import ReportSection from '@/components/restaurant/ReportSection.vue';
import { restaurantApi, money, apiError, paymentLabel, ORDER_TYPE_LABELS } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';
import { useAuthStore } from '@/stores/auth';
import { printReport, periodLabel } from '@/utils/printReport';

const { showToast } = useToastStore();
const { settings, loadSettings, shop } = useRestaurant();
const authStore = useAuthStore();

const presets = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: 'week', label: '7 days' },
  { key: 'month', label: 'This month' },
];
const tabs = [
  { key: 'overview', label: 'Overview', sub: 'profit at a glance', icon: 'fa-solid fa-gauge', title: 'Sales & Profit Overview' },
  { key: 'sales', label: 'Sales', sub: 'payments, cashiers, days', icon: 'fa-solid fa-cash-register', title: 'Sales Report' },
  { key: 'items', label: 'Menu items', sub: 'what sells & earns', icon: 'fa-solid fa-bowl-food', title: 'Item-wise Sales Report' },
  { key: 'cash', label: 'Cash & expenses', sub: 'drawer check, costs', icon: 'fa-solid fa-wallet', title: 'Cash & Expenses Report' },
];

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const preset = ref('today');
const tab = ref('overview');
const from = ref(todayIso());
const to = ref(todayIso());
const r = ref<any>(null);
const loading = ref(false);
const cashCounted = ref<number | null>(null);

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const typeLabel = (k: string) => ORDER_TYPE_LABELS[k] || k;
const dayShort = (s: string) => new Date(String(s).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });
const dayLong = (s: string) => new Date(String(s).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { weekday: 'short', day: 'numeric', month: 'short' });
const sum = (list: any[], key: string) => Math.round(list.reduce((a, x) => a + Number(x[key] || 0), 0) * 100) / 100;
const pctOf = (a: number, b: number) => (b > 0 ? Math.round((a / b) * 100) : 0);

const t = computed(() => r.value?.totals || {});
const p = computed(() => r.value?.previous?.totals || null);
const prevLabel = computed(() => {
  const x = r.value?.previous;
  if (!x) return '';
  return x.from === x.to ? dayShort(x.from) : `${dayShort(x.from)} – ${dayShort(x.to)}`;
});
const costs = computed(() => Number(t.value.food_cost || 0) + Number(t.value.expenses || 0) + Number(t.value.wastage || 0));
const prevCosts = computed(() => (p.value ? Number(p.value.food_cost || 0) + Number(p.value.expenses || 0) + Number(p.value.wastage || 0) : null));
const margin = computed(() => pctOf(Number(t.value.net_profit), Number(t.value.sales)));
const cashExpected = computed(() => Number(r.value?.drawer?.expected_in_drawer ?? 0));
const cashDiff = computed(() => Math.round(((Number(cashCounted.value) || 0) - cashExpected.value) * 100) / 100);

// Sales -> profit, as bars sized against total sales
const flow = computed(() => {
  const sales = Number(t.value.sales || 0);
  const rows = [
    { label: 'Customers paid', value: sales, color: '#059669', minus: false },
    { label: 'Tax (for government)', value: Number(t.value.tax || 0), color: '#94a3b8', minus: true },
    { label: 'Food cost', value: Number(t.value.food_cost || 0), color: '#f59e0b', minus: true },
    { label: 'Expenses', value: Number(t.value.expenses || 0), color: '#ef4444', minus: true },
    { label: 'Wastage', value: Number(t.value.wastage || 0), color: '#8b5cf6', minus: true },
  ].filter((x) => !x.minus || x.value > 0);
  return rows.map((x) => ({ ...x, pct: x.minus && sales > 0 ? `${pctOf(x.value, sales)}%` : '', width: sales > 0 ? Math.min(100, (x.value / sales) * 100) : 0 }));
});

// One row per day with sales or expenses
const days = computed(() => {
  const exp: Record<string, number> = Array.isArray(r.value?.expenses_by_day) ? {} : (r.value?.expenses_by_day || {});
  const map = new Map<string, any>();
  for (const d of r.value?.by_day || []) {
    const k = String(d.d).substring(0, 10);
    map.set(k, { d: k, orders: Number(d.orders), sales: Number(d.sales), tax: Number(d.tax || 0), food_cost: Number(d.food_cost || 0), expenses: 0 });
  }
  for (const [k, v] of Object.entries(exp)) {
    if (!map.has(k)) map.set(k, { d: k, orders: 0, sales: 0, tax: 0, food_cost: 0, expenses: 0 });
    map.get(k).expenses = Number(v);
  }
  return [...map.values()].map((x) => ({ ...x, profit: Math.round((x.sales - x.tax - x.food_cost - x.expenses) * 100) / 100 })).sort((a, b) => a.d.localeCompare(b.d));
});

const itemRows = computed(() => {
  const list = (r.value?.top_items || []).map((i: any) => {
    const amount = Number(i.amount);
    const cost = Number(i.cost);
    return { name: i.name, qty: Number(i.qty), amount, cost, profit: amount - cost, margin: amount > 0 ? Math.round(((amount - cost) / amount) * 100) : 0, share: 0 };
  });
  const total = list.reduce((s: number, i: any) => s + i.amount, 0);
  list.forEach((i: any) => (i.share = total > 0 ? Math.round((i.amount / total) * 100) : 0));
  return list as any[];
});
const topBySales = computed(() => [...itemRows.value].sort((a, b) => b.amount - a.amount).slice(0, 10));
const topByProfit = computed(() => itemRows.value.filter((i) => i.cost > 0).sort((a, b) => b.profit - a.profit).slice(0, 10));

function applyPreset(key: string) {
  preset.value = key;
  const now = new Date();
  if (key === 'today') from.value = to.value = iso(now);
  if (key === 'yesterday') { const y = new Date(now); y.setDate(y.getDate() - 1); from.value = to.value = iso(y); }
  if (key === 'week') { const s = new Date(now); s.setDate(s.getDate() - 6); from.value = iso(s); to.value = iso(now); }
  if (key === 'month') { from.value = iso(new Date(now.getFullYear(), now.getMonth(), 1)); to.value = iso(now); }
  load();
}

async function load() {
  loading.value = true;
  try {
    r.value = (await restaurantApi.getSummary({ from: from.value, to: to.value })).data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load report'), 'error');
  } finally {
    loading.value = false;
  }
}

const reportEl = ref<HTMLElement | null>(null);
function printPage() {
  const title = tabs.find((x) => x.key === tab.value)?.title || 'Report';
  printReport({ element: reportEl.value, title, period: periodLabel(from.value, to.value), shop: shop.value as any, printedBy: authStore.user?.name });
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>
