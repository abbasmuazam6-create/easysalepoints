<template>
  <div class="mp-page mp-scroll">
    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button v-for="p in presets" :key="p.key" class="mp-tab" :class="{ active: preset === p.key }" @click="applyPreset(p.key)">{{ p.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span style="flex: 1"></span>
      <div class="mp-tabs">
        <button v-for="t in tabs" :key="t.key" class="mp-tab" :class="{ active: tab === t.key }" @click="tab = t.key">{{ t.label }}</button>
      </div>
      <button class="mp-btn mp-btn-primary" :disabled="!r" @click="printPage"><font-awesome-icon icon="fa-solid fa-file-pdf" /> Print / PDF</button>
    </div>

    <div v-if="loading" class="mp-empty">Loading…</div>

    <div v-else-if="r" ref="reportEl">
      <!-- ============ SUMMARY ============ -->
      <template v-if="tab === 'summary'">
        <div class="mp-stats">
          <div class="mp-stat mp-stat-green"><div class="mp-stat-label">Sales <DeltaChip :now="t.sales" :before="p?.sales" /></div><div class="mp-stat-value">{{ fmt(t.sales) }}</div><div class="mp-stat-sub">{{ t.orders }} bills · avg {{ fmt(t.average_bill) }}<template v-if="p"> · before {{ fmt(p.sales) }}</template></div></div>
          <div class="mp-stat mp-stat-amber"><div class="mp-stat-label">Costs <DeltaChip :now="costs" :before="prevCosts" lower-is-better /></div><div class="mp-stat-value">{{ fmt(costs) }}</div><div class="mp-stat-sub">Food, expenses &amp; wastage</div></div>
          <div class="mp-stat" :class="t.net_profit >= 0 ? 'mp-stat-green' : 'mp-stat-red'"><div class="mp-stat-label">Profit <DeltaChip :now="t.net_profit" :before="p?.net_profit" /></div><div class="mp-stat-value">{{ fmt(t.net_profit) }}</div><div class="mp-stat-sub">{{ margin }}% of sales<template v-if="p"> · before {{ fmt(p.net_profit) }}</template></div></div>
          <div class="mp-stat"><div class="mp-stat-label">Cash in drawer (expected)</div><div class="mp-stat-value">{{ fmt(cashExpected) }}</div><div class="mp-stat-sub">after drawer expenses</div></div>
        </div>

        <ReportInsights :summary="r" :fmt="fmt" :limit="4" />

        <div class="mp-grid-2">
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title">Where the money went</div>
            <div class="mp-line"><span>Customers paid (incl. tax)</span><b>{{ fmt(t.sales) }}</b></div>
            <div v-if="t.tax" class="mp-line"><span class="mp-muted">− Tax collected for government</span><span>{{ fmt(t.tax) }}</span></div>
            <div class="mp-line"><span class="mp-muted">− Food cost (ingredients of what was sold)</span><span>{{ fmt(t.food_cost) }}</span></div>
            <div class="mp-line"><span class="mp-muted">− Expenses (salaries, gas, rent…)</span><span>{{ fmt(t.expenses) }}</span></div>
            <div v-if="t.wastage" class="mp-line"><span class="mp-muted">− Wastage &amp; spoilage</span><span>{{ fmt(t.wastage) }}</span></div>
            <div class="mp-line" style="font-size: 15px; font-weight: 800" :style="{ color: t.net_profit >= 0 ? '#047857' : '#dc2626' }">
              <span>= {{ t.net_profit >= 0 ? 'Profit' : 'Loss' }}</span><span>{{ fmt(t.net_profit) }}</span>
            </div>
            <p class="mp-muted" style="margin-top: 8px">
              Not included: {{ r.open.orders }} unpaid running order(s) worth {{ fmt(r.open.amount) }}, and {{ r.cancelled.orders }} cancelled bill(s).
              <span v-if="t.discounts"> Discounts given: {{ fmt(t.discounts) }}.</span>
            </p>
          </div>
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title">Sales by day</div>
            <SimpleChart v-if="r.by_day?.length > 1" :labels="r.by_day.map((x: any) => dayShort(x.d))" :values="r.by_day.map((x: any) => Number(x.sales))" :format="fmt" />
            <template v-else>
              <div v-for="m in r.by_order_type" :key="m.order_type" class="mp-line"><span>{{ typeLabel(m.order_type) }} <span class="mp-muted">({{ m.orders }})</span></span><b>{{ fmt(m.amount) }}</b></div>
              <div v-if="!r.by_order_type.length" class="mp-muted">No sales in this period</div>
            </template>
          </div>
        </div>
      </template>

      <!-- ============ ITEMS ============ -->
      <template v-if="tab === 'items'">
        <div class="mp-grow" style="min-height: 420px">
          <ListTable :data="itemRows" :columns="itemColumns" :totals="{ amount: fmt(itemRows.reduce((t: number, i: any) => t + i.amount, 0)), cost: fmt(itemRows.reduce((t: number, i: any) => t + i.cost, 0)), profit: fmt(itemRows.reduce((t: number, i: any) => t + i.profit, 0)) }" :per-page="1000" empty-message="No items sold in this period">
            <template #col-qty="{ item }">{{ qty(item.qty) }}</template>
            <template #col-amount="{ item }"><b>{{ fmt(item.amount) }}</b></template>
            <template #col-cost="{ item }">{{ fmt(item.cost) }}</template>
            <template #col-profit="{ item }"><span :style="{ color: item.profit >= 0 ? '#047857' : '#dc2626' }">{{ fmt(item.profit) }}</span></template>
            <template #col-share="{ item }">
              <div style="display: flex; align-items: center; gap: 6px"><div class="bar"><div :style="{ width: item.share + '%' }"></div></div>{{ item.share }}%</div>
            </template>
            <template #actions><span></span></template>
          </ListTable>
        </div>
      </template>

      <!-- ============ CASH & STAFF ============ -->
      <div v-if="tab === 'cash'" class="mp-grid-3">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Payments received</div>
          <div v-for="p in r.by_payment_method" :key="p.payment_method || 'x'" class="mp-line"><span>{{ paymentLabel(p.payment_method, settings) }} <span class="mp-muted">({{ p.orders }})</span></span><b>{{ fmt(p.amount) }}</b></div>
          <div v-if="!r.by_payment_method.length" class="mp-muted">No payments</div>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Day-end cash check</div>
          <div class="mp-line"><span>Cash bills</span><span>{{ fmt(r.drawer?.cash_sales || 0) }}</span></div>
          <div class="mp-line"><span>+ Udhaar collected in cash</span><span>{{ fmt(r.drawer?.udhaar_collected_cash || 0) }}</span></div>
          <div class="mp-line" style="color: #b91c1c"><span>− Expenses paid from drawer</span><span>{{ fmt(r.drawer?.drawer_expenses || 0) }}</span></div>
          <div v-for="(e, i) in r.drawer?.drawer_expense_list || []" :key="i" class="mp-line" style="padding-left: 14px; font-size: 11px; color: #6b7280"><span>{{ e.name }}</span><span>{{ fmt(e.amount) }}</span></div>
          <div v-if="r.drawer?.supplier_paid_from_drawer" class="mp-line" style="color: #b91c1c"><span>− Suppliers paid from drawer</span><span>{{ fmt(r.drawer.supplier_paid_from_drawer) }}</span></div>
          <div class="mp-line" style="font-weight: 800"><span>= Cash expected in drawer</span><b>{{ fmt(cashExpected) }}</b></div>
          <div class="mp-field" style="margin: 8px 0"><label class="mp-label">Cash counted in drawer</label><input v-model.number="cashCounted" type="number" class="mp-input" /></div>
          <div v-if="cashCounted !== null && (cashCounted as any) !== ''" class="mp-line" style="font-weight: 800" :style="{ color: cashDiff === 0 ? '#047857' : '#dc2626' }">
            <span>{{ cashDiff === 0 ? 'Balanced ✓' : cashDiff > 0 ? 'Extra cash' : 'Cash short' }}</span><span>{{ fmt(Math.abs(cashDiff)) }}</span>
          </div>
          <p class="mp-muted" style="margin-top: 6px">Expenses and supplier payments marked “Drawer cash” are already subtracted above.</p>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">By cashier</div>
          <div v-for="c in r.by_cashier" :key="c.cashier || 'x'" class="mp-line">
            <span>{{ c.cashier || '—' }} <span class="mp-muted">({{ c.orders }})</span></span>
            <span><b>{{ fmt(c.amount) }}</b><span v-if="Number(c.discounts)" style="color: #dc2626; font-size: 11px"> · disc {{ fmt(c.discounts) }}</span></span>
          </div>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Order types</div>
          <div v-for="m in r.by_order_type" :key="m.order_type" class="mp-line"><span>{{ typeLabel(m.order_type) }} <span class="mp-muted">({{ m.orders }})</span></span><b>{{ fmt(m.amount) }}</b></div>
        </div>
        <div class="mp-card mp-card-pad mp-span-2">
          <div class="mp-card-title">Expenses</div>
          <div v-for="e in r.expenses_by_category" :key="e.category" class="mp-line"><span>{{ e.category }}</span><b>{{ fmt(e.amount) }}</b></div>
          <div v-if="!r.expenses_by_category.length" class="mp-muted">No expenses entered for this period.</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import ListTable from '@/components/lists/ListTable.vue';
import SimpleChart from '@/components/charts/SimpleChart.vue';
import ReportInsights from '@/components/restaurant/ReportInsights.vue';
import DeltaChip from '@/components/restaurant/DeltaChip.vue';
import { restaurantApi, money, apiError, paymentLabel, ORDER_TYPE_LABELS } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';
import { useAuthStore } from '@/stores/auth';
import { printReport, periodLabel } from '@/utils/printReport';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const presets = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: 'week', label: '7 days' },
  { key: 'month', label: 'This month' },
];
const tabs = [
  { key: 'summary', label: 'Summary' },
  { key: 'items', label: 'Items' },
  { key: 'cash', label: 'Cash & staff' },
];
const itemColumns = [
  { key: 'name', label: 'Item' },
  { key: 'qty', label: 'Sold', align: 'right' },
  { key: 'amount', label: 'Sales', align: 'right' },
  { key: 'cost', label: 'Food cost', align: 'right' },
  { key: 'profit', label: 'Profit', align: 'right' },
  { key: 'share', label: 'Share of sales' },
];

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const preset = ref('today');
const tab = ref('summary');
const from = ref(todayIso());
const to = ref(todayIso());
const r = ref<any>(null);
const loading = ref(false);
const cashCounted = ref<number | null>(null);

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const typeLabel = (k: string) => ORDER_TYPE_LABELS[k] || k;
const dayShort = (s: string) => new Date(String(s).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });

const t = computed(() => r.value?.totals || {});
const p = computed(() => r.value?.previous?.totals || null);
const prevCosts = computed(() => (p.value ? Number(p.value.food_cost || 0) + Number(p.value.expenses || 0) + Number(p.value.wastage || 0) : null));
const costs = computed(() => Number(t.value.food_cost || 0) + Number(t.value.expenses || 0) + Number(t.value.wastage || 0));
const margin = computed(() => (Number(t.value.sales) > 0 ? Math.round((Number(t.value.net_profit) / Number(t.value.sales)) * 100) : 0));
const cashExpected = computed(() => Number(r.value?.drawer?.expected_in_drawer ?? 0));
const cashDiff = computed(() => Math.round(((Number(cashCounted.value) || 0) - cashExpected.value) * 100) / 100);
const itemRows = computed(() => {
  const list = (r.value?.top_items || []).map((i: any, idx: number) => ({
    id: idx + 1, name: i.name, qty: Number(i.qty), amount: Number(i.amount), cost: Number(i.cost), profit: Number(i.amount) - Number(i.cost), share: 0,
  }));
  const total = list.reduce((s: number, i: any) => s + i.amount, 0);
  list.forEach((i: any) => (i.share = total > 0 ? Math.round((i.amount / total) * 100) : 0));
  return list;
});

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
const { shop } = useRestaurant();
const authStore = useAuthStore();
function printPage() {
  const titles: Record<string, string> = { summary: 'Sales & Profit Summary', items: 'Item-wise Sales Report', cash: 'Cash, Payments & Staff Report' };
  printReport({ element: reportEl.value, title: titles[tab.value] || 'Report', period: periodLabel(from.value, to.value), shop: shop.value as any, printedBy: authStore.user?.name });
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>

<style scoped>
.bar { width: 80px; height: 6px; background: #f3f4f6; border-radius: 999px; overflow: hidden; }
.bar > div { height: 100%; background: #059669; }
</style>
