<template>
  <div class="mp-page mp-scroll">
    <div class="mp-toolbar mp-card mp-card-pad" style="position: sticky; top: 0; z-index: 5">
      <div class="mp-tabs">
        <button v-for="p in presets" :key="p.key" class="mp-tab" :class="{ active: preset === p.key }" @click="applyPreset(p.key)">{{ p.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span style="flex: 1"></span>
      <button class="mp-btn mp-btn-ghost" :disabled="loading" @click="load"><font-awesome-icon icon="fa-solid fa-rotate" /> Refresh</button>
      <button class="mp-btn mp-btn-primary" :disabled="!r" @click="print"><font-awesome-icon icon="fa-solid fa-file-pdf" /> Print / PDF</button>
    </div>

    <div v-if="loading && !r" class="mp-empty">Preparing report…</div>

    <div v-if="r" ref="reportEl">
      <!-- ================= HEADLINE ================= -->
      <div class="rp-kpis">
        <div class="rp-kpi"><div class="rp-kpi-l">Total sales</div><div class="rp-kpi-v">{{ fmt(t.sales) }}</div><div class="rp-kpi-s">{{ t.orders }} bills · avg {{ fmt(t.average_bill) }}</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Net profit</div><div class="rp-kpi-v" :class="t.net_profit >= 0 ? 'rp-good' : 'rp-bad'">{{ fmt(t.net_profit) }}</div><div class="rp-kpi-s">{{ margin }}% of sales</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Cash that should be in drawer</div><div class="rp-kpi-v">{{ fmt(r.drawer.expected_in_drawer) }}</div><div class="rp-kpi-s">after drawer expenses</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Udhaar to collect</div><div class="rp-kpi-v" :class="r.udhaar.outstanding > 0 ? 'rp-bad' : ''">{{ fmt(r.udhaar.outstanding) }}</div><div class="rp-kpi-s">all customers, all time</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Food cost</div><div class="rp-kpi-v">{{ fmt(t.food_cost) }}</div><div class="rp-kpi-s">{{ pct(t.food_cost, t.net_revenue) }} of revenue</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Expenses</div><div class="rp-kpi-v">{{ fmt(t.expenses) }}</div><div class="rp-kpi-s">incl. salaries paid</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Supplier dues</div><div class="rp-kpi-v" :class="r.purchases.supplier_dues > 0 ? 'rp-bad' : ''">{{ fmt(r.purchases.supplier_dues) }}</div><div class="rp-kpi-s">you owe suppliers</div></div>
        <div class="rp-kpi"><div class="rp-kpi-l">Stock value now</div><div class="rp-kpi-v">{{ fmt(r.inventory.stock_value) }}</div><div class="rp-kpi-s">{{ r.inventory.items }} stock items</div></div>
      </div>

      <!-- ================= 1. PROFIT & LOSS ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">1</span> Profit &amp; Loss</div>
        <div class="rp-cols">
          <table class="rp-table">
            <tbody>
              <tr><td>Food sold (menu price)</td><td class="r">{{ fmt(t.subtotal) }}</td></tr>
              <tr class="minus"><td>− Discounts given</td><td class="r">{{ fmt(t.discounts) }}</td></tr>
              <tr><td>+ Service charges</td><td class="r">{{ fmt(t.service_charges) }}</td></tr>
              <tr><td>+ Delivery fees</td><td class="r">{{ fmt(t.delivery_fees) }}</td></tr>
              <tr><td>+ Tax collected</td><td class="r">{{ fmt(t.tax) }}</td></tr>
              <tr style="font-weight: 700"><td>= Total collected from customers</td><td class="r">{{ fmt(t.sales) }}</td></tr>
              <tr class="minus"><td>− Tax (belongs to government)</td><td class="r">{{ fmt(t.tax) }}</td></tr>
              <tr class="minus"><td>− Food cost (ingredients of what was sold)</td><td class="r">{{ fmt(t.food_cost) }}</td></tr>
              <tr style="font-weight: 700"><td>= Gross profit</td><td class="r">{{ fmt(t.gross_profit) }}</td></tr>
              <tr class="minus"><td>− Expenses (salaries, rent, gas, bills…)</td><td class="r">{{ fmt(t.expenses) }}</td></tr>
              <tr class="minus"><td>− Wastage &amp; spoilage</td><td class="r">{{ fmt(t.wastage) }}</td></tr>
              <tr class="result" :class="{ loss: t.net_profit < 0 }"><td>= {{ t.net_profit >= 0 ? 'NET PROFIT' : 'NET LOSS' }}</td><td class="r">{{ fmt(t.net_profit) }}</td></tr>
            </tbody>
          </table>
          <div>
            <div class="rp-note">Sales by day</div>
            <SimpleChart v-if="(s.by_day || []).length" :labels="s.by_day.map((x: any) => dayShort(x.d))" :values="s.by_day.map((x: any) => Number(x.sales))" :format="fmt" :height="210" />
            <p class="mp-muted" style="margin-top: 6px">Not in the figures: {{ s.open.orders }} unpaid running order(s) worth {{ fmt(s.open.amount) }}; {{ s.cancelled.orders }} cancelled bill(s) worth {{ fmt(s.cancelled.amount) }}.</p>
          </div>
        </div>
      </div>

      <!-- ================= 2. SALES ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">2</span> Sales — how, when and by whom</div>
        <div class="rp-cols">
          <table class="rp-table">
            <thead><tr><th>Payment method</th><th class="r">Bills</th><th class="r">Amount</th></tr></thead>
            <tbody><tr v-for="p in s.by_payment_method" :key="p.payment_method || 'x'"><td>{{ paymentLabel(p.payment_method, settings) }}</td><td class="r">{{ p.orders }}</td><td class="r">{{ fmt(p.amount) }}</td></tr></tbody>
            <tfoot><tr><td>Total</td><td class="r">{{ sumBy(s.by_payment_method, 'orders') }}</td><td class="r">{{ fmt(sumBy(s.by_payment_method, 'amount')) }}</td></tr></tfoot>
          </table>
          <table class="rp-table">
            <thead><tr><th>Order type</th><th class="r">Bills</th><th class="r">Amount</th></tr></thead>
            <tbody><tr v-for="p in s.by_order_type" :key="p.order_type"><td>{{ typeLabel(p.order_type) }}</td><td class="r">{{ p.orders }}</td><td class="r">{{ fmt(p.amount) }}</td></tr></tbody>
            <tfoot><tr><td>Total</td><td class="r">{{ sumBy(s.by_order_type, 'orders') }}</td><td class="r">{{ fmt(sumBy(s.by_order_type, 'amount')) }}</td></tr></tfoot>
          </table>
          <table class="rp-table">
            <thead><tr><th>Cashier</th><th class="r">Bills</th><th class="r">Sales</th><th class="r">Discounts</th></tr></thead>
            <tbody><tr v-for="c in s.by_cashier" :key="c.cashier || 'x'"><td>{{ c.cashier || '—' }}</td><td class="r">{{ c.orders }}</td><td class="r">{{ fmt(c.amount) }}</td><td class="r" :class="Number(c.discounts) ? 'rp-bad' : ''">{{ fmt(c.discounts) }}</td></tr></tbody>
          </table>
          <table class="rp-table">
            <thead><tr><th>Busiest hours</th><th class="r">Bills</th><th class="r">Sales</th></tr></thead>
            <tbody><tr v-for="h in busiestHours" :key="h.h"><td>{{ hourLabel(h.h) }}</td><td class="r">{{ h.orders }}</td><td class="r">{{ fmt(h.sales) }}</td></tr></tbody>
          </table>
        </div>
      </div>

      <!-- ================= 3. MENU ITEMS ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">3</span> Menu items — what sells and what earns</div>
        <table class="rp-table">
          <thead><tr><th>#</th><th>Item</th><th class="r">Sold</th><th class="r">Sales</th><th class="r">Food cost</th><th class="r">Profit</th><th class="r">Margin</th></tr></thead>
          <tbody>
            <tr v-for="(i, idx) in itemRows" :key="i.name"><td>{{ idx + 1 }}</td><td>{{ i.name }}</td><td class="r">{{ qty(i.qty) }}</td><td class="r">{{ fmt(i.amount) }}</td><td class="r">{{ fmt(i.cost) }}</td><td class="r" :class="i.profit >= 0 ? 'rp-good' : 'rp-bad'">{{ fmt(i.profit) }}</td><td class="r">{{ i.margin }}%</td></tr>
            <tr v-if="!itemRows.length"><td colspan="7" class="mp-muted">No items sold in this period</td></tr>
          </tbody>
          <tfoot><tr><td></td><td>Total</td><td></td><td class="r">{{ fmt(sumBy(itemRows, 'amount')) }}</td><td class="r">{{ fmt(sumBy(itemRows, 'cost')) }}</td><td class="r">{{ fmt(sumBy(itemRows, 'profit')) }}</td><td></td></tr></tfoot>
        </table>
        <p v-if="r.items_not_sold.length" class="mp-muted" style="margin-top: 6px"><b>Not sold at all:</b> {{ r.items_not_sold.join(', ') }}</p>
      </div>

      <!-- ================= 4. CASH DRAWER ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">4</span> Cash drawer (day-end)</div>
        <div class="rp-cols">
          <table class="rp-table">
            <tbody>
              <tr><td>Cash bills</td><td class="r">{{ fmt(r.drawer.cash_sales) }}</td></tr>
              <tr><td>+ Udhaar collected in cash</td><td class="r">{{ fmt(r.drawer.udhaar_collected_cash) }}</td></tr>
              <tr class="minus"><td>− Expenses paid from drawer</td><td class="r">{{ fmt(r.drawer.drawer_expenses) }}</td></tr>
              <tr class="minus"><td>− Suppliers paid from drawer</td><td class="r">{{ fmt(r.drawer.supplier_paid_from_drawer) }}</td></tr>
              <tr class="result"><td>= Cash that should be in drawer</td><td class="r">{{ fmt(r.drawer.expected_in_drawer) }}</td></tr>
            </tbody>
          </table>
          <table class="rp-table">
            <thead><tr><th>Paid from drawer</th><th>Date</th><th class="r">Amount</th></tr></thead>
            <tbody>
              <tr v-for="(e, i) in r.drawer.drawer_expense_list" :key="i"><td>{{ e.name }} <span class="mp-muted">({{ e.category }})</span></td><td>{{ String(e.expense_date).substring(0, 10) }}</td><td class="r">{{ fmt(e.amount) }}</td></tr>
              <tr v-if="!r.drawer.drawer_expense_list.length"><td colspan="3" class="mp-muted">Nothing paid from the drawer. (Choose “Drawer cash” as payment type in Expenses.)</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ================= 5. UDHAAR ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">5</span> Udhaar (customer khata)</div>
        <div class="rp-cols">
          <table class="rp-table">
            <tbody>
              <tr><td>Bills given on udhaar in this period</td><td class="r">{{ fmt(r.udhaar.given) }}</td></tr>
              <tr><td>Udhaar collected in this period</td><td class="r rp-good">{{ fmt(r.udhaar.collected) }}</td></tr>
              <tr class="result" :class="{ loss: r.udhaar.outstanding > 0 }"><td>Still to collect (all time)</td><td class="r">{{ fmt(r.udhaar.outstanding) }}</td></tr>
            </tbody>
          </table>
          <table class="rp-table">
            <thead><tr><th>Customer</th><th>Phone</th><th class="r">Bills</th><th class="r">Due</th></tr></thead>
            <tbody>
              <tr v-for="d in r.udhaar.top_debtors" :key="d.name + d.phone"><td>{{ d.name }}</td><td>{{ d.phone || '' }}</td><td class="r">{{ d.bills }}</td><td class="r rp-bad">{{ fmt(d.due) }}</td></tr>
              <tr v-if="!r.udhaar.top_debtors.length"><td colspan="4" class="mp-muted">No pending udhaar</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ================= 6. PURCHASES & STOCK ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">6</span> Purchases, stock &amp; wastage</div>
        <div class="rp-cols">
          <table class="rp-table">
            <thead><tr><th>Supplier</th><th class="r">Bills</th><th class="r">Bought</th><th class="r">Still owed</th></tr></thead>
            <tbody><tr v-for="p in r.purchases.by_supplier" :key="p.supplier"><td>{{ p.supplier }}</td><td class="r">{{ p.bills }}</td><td class="r">{{ fmt(p.total) }}</td><td class="r" :class="Number(p.due) > 0 ? 'rp-bad' : ''">{{ fmt(p.due) }}</td></tr>
              <tr v-if="!r.purchases.by_supplier.length"><td colspan="4" class="mp-muted">No purchases in this period</td></tr></tbody>
            <tfoot><tr><td>Total</td><td class="r">{{ r.purchases.bills }}</td><td class="r">{{ fmt(r.purchases.total) }}</td><td class="r">{{ fmt(r.purchases.due) }}</td></tr></tfoot>
          </table>
          <table class="rp-table">
            <tbody>
              <tr><td>Stock value now (average cost)</td><td class="r">{{ fmt(r.inventory.stock_value) }}</td></tr>
              <tr><td>Stock used / sold in this period</td><td class="r">{{ fmt(r.inventory.used_value) }}</td></tr>
              <tr class="minus"><td>Wastage &amp; spoilage</td><td class="r">{{ fmt(r.inventory.wastage) }}</td></tr>
              <tr v-for="w in r.inventory.wastage_by_reason" :key="w.reason"><td style="padding-left: 20px" class="mp-muted">{{ w.reason }}</td><td class="r mp-muted">{{ fmt(w.value) }}</td></tr>
            </tbody>
          </table>
          <table class="rp-table">
            <thead><tr><th>Low stock — buy soon</th><th class="r">In stock</th><th class="r">Alert at</th></tr></thead>
            <tbody><tr v-for="l in r.inventory.low" :key="l.name"><td>{{ l.name }}</td><td class="r rp-bad">{{ qty(l.stock) }} {{ l.unit }}</td><td class="r">{{ qty(l.min) }}</td></tr>
              <tr v-if="!r.inventory.low.length"><td colspan="3" class="mp-muted">All stock above alert level</td></tr></tbody>
          </table>
        </div>
      </div>

      <!-- ================= 7. EXPENSES ================= -->
      <div class="rp-section">
        <div class="rp-h"><span class="rp-no">7</span> Expenses</div>
        <table class="rp-table">
          <thead><tr><th>Category</th><th class="r">Amount</th><th class="r">Share</th></tr></thead>
          <tbody><tr v-for="e in s.expenses_by_category" :key="e.category"><td>{{ e.category }}</td><td class="r">{{ fmt(e.amount) }}</td><td class="r">{{ pct(e.amount, t.expenses) }}</td></tr>
            <tr v-if="!s.expenses_by_category.length"><td colspan="3" class="mp-muted">No expenses entered</td></tr></tbody>
          <tfoot><tr><td>Total</td><td class="r">{{ fmt(t.expenses) }}</td><td></td></tr></tfoot>
        </table>
      </div>

      <!-- ================= 8. STAFF ================= -->
      <div v-if="r.staff" class="rp-section">
        <div class="rp-h"><span class="rp-no">8</span> Staff — attendance &amp; salaries</div>
        <p class="rp-note">{{ r.staff.days }} day(s) in this period · {{ r.staff.active }} active staff · monthly payroll {{ fmt(r.staff.monthly_payroll) }} · salaries still unpaid {{ fmt(r.staff.salary_due) }}</p>
        <table class="rp-table">
          <thead><tr><th>Staff</th><th>Type</th><th class="r">Present</th><th class="r">Absent</th><th class="r">Half day</th><th class="r">Leave</th><th class="r">Off</th><th class="r">Not marked</th><th class="r">Salary</th><th class="r">Paid</th><th class="r">Advances</th></tr></thead>
          <tbody>
            <tr v-for="m in r.staff.rows" :key="m.name"><td>{{ m.name }}</td><td>{{ m.type || '' }}</td><td class="r rp-good">{{ m.present }}</td><td class="r" :class="m.absent ? 'rp-bad' : ''">{{ m.absent }}</td><td class="r">{{ m.half_day }}</td><td class="r">{{ m.leave }}</td><td class="r">{{ m.off }}</td><td class="r mp-muted">{{ m.not_marked }}</td><td class="r">{{ fmt(m.salary) }}</td><td class="r">{{ fmt(m.salary_paid) }}</td><td class="r">{{ fmt(m.advances) }}</td></tr>
            <tr v-if="!r.staff.rows.length"><td colspan="11" class="mp-muted">No staff added</td></tr>
          </tbody>
          <tfoot><tr><td>Total</td><td></td><td class="r">{{ sumBy(r.staff.rows, 'present') }}</td><td class="r">{{ sumBy(r.staff.rows, 'absent') }}</td><td class="r">{{ sumBy(r.staff.rows, 'half_day') }}</td><td class="r">{{ sumBy(r.staff.rows, 'leave') }}</td><td class="r">{{ sumBy(r.staff.rows, 'off') }}</td><td></td><td class="r">{{ fmt(r.staff.monthly_payroll) }}</td><td class="r">{{ fmt(r.staff.salary_paid) }}</td><td class="r">{{ fmt(r.staff.advances) }}</td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import api from '@/api';
import SimpleChart from '@/components/charts/SimpleChart.vue';
import { money, apiError, paymentLabel, ORDER_TYPE_LABELS } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printReport, periodLabel } from '@/utils/printReport';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const presets = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: 'week', label: 'Last 7 days' },
  { key: 'month', label: 'This month' },
  { key: 'last_month', label: 'Last month' },
];
const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const preset = ref('month');
const now = new Date();
const from = ref(iso(new Date(now.getFullYear(), now.getMonth(), 1)));
const to = ref(todayIso());
const r = ref<any>(null);
const loading = ref(false);
const reportEl = ref<HTMLElement | null>(null);

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const typeLabel = (k: string) => ORDER_TYPE_LABELS[k] || k;
const pct = (a: any, b: any) => (Number(b) > 0 ? Math.round((Number(a) / Number(b)) * 100) + '%' : '—');
const sumBy = (list: any[], key: string) => Math.round((list || []).reduce((t, x) => t + Number(x[key] || 0), 0) * 100) / 100;
const dayShort = (d: string) => new Date(String(d).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });
const hourLabel = (h: number) => `${((h + 11) % 12) + 1}:00 ${h < 12 ? 'am' : 'pm'}`;

const s = computed(() => r.value?.summary || {});
const t = computed(() => s.value.totals || {});
const margin = computed(() => (Number(t.value.sales) > 0 ? Math.round((Number(t.value.net_profit) / Number(t.value.sales)) * 100) : 0));
const busiestHours = computed(() => [...(r.value?.by_hour || [])].sort((a: any, b: any) => Number(b.sales) - Number(a.sales)).slice(0, 6));
const itemRows = computed(() =>
  (s.value.top_items || []).map((i: any) => {
    const amount = Number(i.amount);
    const cost = Number(i.cost);
    return { name: i.name, qty: Number(i.qty), amount, cost, profit: amount - cost, margin: amount > 0 ? Math.round(((amount - cost) / amount) * 100) : 0 };
  })
);

function applyPreset(key: string) {
  preset.value = key;
  const n = new Date();
  if (key === 'today') from.value = to.value = iso(n);
  if (key === 'yesterday') { const y = new Date(n); y.setDate(y.getDate() - 1); from.value = to.value = iso(y); }
  if (key === 'week') { const w = new Date(n); w.setDate(w.getDate() - 6); from.value = iso(w); to.value = iso(n); }
  if (key === 'month') { from.value = iso(new Date(n.getFullYear(), n.getMonth(), 1)); to.value = iso(n); }
  if (key === 'last_month') { from.value = iso(new Date(n.getFullYear(), n.getMonth() - 1, 1)); to.value = iso(new Date(n.getFullYear(), n.getMonth(), 0)); }
  load();
}

async function load() {
  loading.value = true;
  try {
    r.value = (await api.get('/restaurant/reports/business', { params: { from: from.value, to: to.value } })).data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load the report'), 'error');
  } finally {
    loading.value = false;
  }
}

function print() {
  if (!r.value) return;
  printReport({ element: reportEl.value, title: 'Business Report', period: periodLabel(r.value.from, r.value.to), shop: r.value.shop, printedBy: r.value.generated_by });
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>
