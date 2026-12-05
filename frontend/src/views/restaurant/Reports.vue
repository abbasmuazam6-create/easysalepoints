<template>
  <div class="p-4 space-y-4">
    <div class="flex flex-wrap items-end gap-3 bg-white p-3 rounded-xl border border-gray-200">
      <div class="flex gap-1 p-1 bg-gray-100 rounded-lg">
        <button v-for="p in presets" :key="p.key" class="px-3 py-1.5 rounded-md text-sm"
          :class="preset === p.key ? 'bg-white shadow font-semibold' : 'text-gray-600'" @click="applyPreset(p.key)">{{ p.label }}</button>
      </div>
      <div>
        <label class="block text-xs text-gray-500 mb-1">From</label>
        <input v-model="from" type="date" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="preset = 'custom'; load()" />
      </div>
      <div>
        <label class="block text-xs text-gray-500 mb-1">To</label>
        <input v-model="to" type="date" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="preset = 'custom'; load()" />
      </div>
      <button class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm" @click="load"><i class="fa-solid fa-rotate mr-1"></i>Refresh</button>
      <button class="px-4 py-2 rounded-lg border border-gray-200 text-sm" @click="printPage"><i class="fa-solid fa-print mr-1"></i>Print</button>
    </div>

    <div v-if="loading" class="text-center text-gray-400 py-16">Loading...</div>

    <template v-else-if="data">
      <!-- Headline -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-gray-200 p-4">
          <div class="text-xs text-gray-500">Sales ({{ data.totals.orders }} bills)</div>
          <div class="text-2xl font-extrabold">{{ fmt(data.totals.sales) }}</div>
          <div class="text-xs text-gray-400">Avg bill {{ fmt(data.totals.average_bill) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4">
          <div class="text-xs text-gray-500">Food cost</div>
          <div class="text-2xl font-extrabold text-orange-600">{{ fmt(data.totals.food_cost) }}</div>
          <div class="text-xs text-gray-400">{{ pct(data.totals.food_cost, data.totals.net_revenue) }} of revenue</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4">
          <div class="text-xs text-gray-500">Expenses</div>
          <div class="text-2xl font-extrabold text-red-600">{{ fmt(data.totals.expenses) }}</div>
          <div class="text-xs text-gray-400">Kitchen, salaries, bills...</div>
        </div>
        <div class="rounded-xl p-4 text-white" :class="data.totals.net_profit >= 0 ? 'bg-green-600' : 'bg-red-600'">
          <div class="text-xs opacity-80">Net profit</div>
          <div class="text-2xl font-extrabold">{{ fmt(data.totals.net_profit) }}</div>
          <div class="text-xs opacity-80">Gross profit {{ fmt(data.totals.gross_profit) }}</div>
        </div>
      </div>

      <!-- Profit & loss -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4">
          <h3 class="font-semibold mb-3">Profit &amp; loss</h3>
          <table class="w-full text-sm">
            <tbody>
              <tr><td class="py-1">Items sold (before discount)</td><td class="text-right">{{ fmt(data.totals.subtotal) }}</td></tr>
              <tr><td class="py-1 text-gray-500">− Discounts</td><td class="text-right text-gray-500">{{ fmt(data.totals.discounts) }}</td></tr>
              <tr><td class="py-1 text-gray-500">+ Service charges</td><td class="text-right text-gray-500">{{ fmt(data.totals.service_charges) }}</td></tr>
              <tr><td class="py-1 text-gray-500">+ Delivery fees</td><td class="text-right text-gray-500">{{ fmt(data.totals.delivery_fees) }}</td></tr>
              <tr><td class="py-1 text-gray-500">+ Tax collected</td><td class="text-right text-gray-500">{{ fmt(data.totals.tax) }}</td></tr>
              <tr class="border-t font-semibold"><td class="py-1">Total collected</td><td class="text-right">{{ fmt(data.totals.sales) }}</td></tr>
              <tr><td class="py-1 text-gray-500">− Tax (payable to government)</td><td class="text-right text-gray-500">{{ fmt(data.totals.tax) }}</td></tr>
              <tr class="font-semibold"><td class="py-1">Net revenue</td><td class="text-right">{{ fmt(data.totals.net_revenue) }}</td></tr>
              <tr><td class="py-1 text-gray-500">− Food cost (from item cost prices)</td><td class="text-right text-gray-500">{{ fmt(data.totals.food_cost) }}</td></tr>
              <tr class="font-semibold border-t"><td class="py-1">Gross profit</td><td class="text-right">{{ fmt(data.totals.gross_profit) }}</td></tr>
              <tr><td class="py-1 text-gray-500">− Expenses</td><td class="text-right text-gray-500">{{ fmt(data.totals.expenses) }}</td></tr>
              <tr><td class="py-1 text-gray-500">− Wastage &amp; spoilage (stock)</td><td class="text-right text-gray-500">{{ fmt(data.totals.wastage || 0) }}</td></tr>
              <tr class="font-bold text-base border-t" :class="data.totals.net_profit >= 0 ? 'text-green-700' : 'text-red-600'">
                <td class="py-2">Net profit</td><td class="text-right">{{ fmt(data.totals.net_profit) }}</td>
              </tr>
            </tbody>
          </table>
          <p class="text-xs text-gray-400 mt-2">
            Unpaid open orders: {{ data.open.orders }} ({{ fmt(data.open.amount) }}) · Cancelled: {{ data.cancelled.orders }} ({{ fmt(data.cancelled.amount) }}) — not counted above.
          </p>
        </div>

        <!-- Cash closing -->
        <div class="bg-white rounded-xl border border-gray-200 p-4">
          <h3 class="font-semibold mb-3">Collection by payment method</h3>
          <div v-for="p in data.by_payment_method" :key="p.payment_method || 'none'" class="flex justify-between text-sm py-1 border-b border-gray-50">
            <span>{{ methodLabel(p.payment_method) }} <span class="text-gray-400">({{ p.orders }})</span></span>
            <span class="font-semibold">{{ fmt(p.amount) }}</span>
          </div>
          <div v-if="!data.by_payment_method.length" class="text-sm text-gray-400">No payments</div>

          <div class="mt-4 p-3 rounded-lg bg-gray-50 space-y-2">
            <div class="text-sm font-semibold">Day-end cash check</div>
            <div class="flex justify-between text-sm"><span>Cash expected in drawer</span><span class="font-semibold">{{ fmt(cashExpected) }}</span></div>
            <div class="flex items-center justify-between text-sm gap-2">
              <span>Cash counted</span>
              <input v-model.number="cashCounted" type="number" class="w-32 text-right px-2 py-1 border border-gray-200 rounded" />
            </div>
            <div v-if="cashCounted !== null && cashCounted !== ('' as any)" class="flex justify-between text-sm font-bold" :class="cashDiff === 0 ? 'text-green-700' : 'text-red-600'">
              <span>{{ cashDiff === 0 ? 'Balanced' : cashDiff > 0 ? 'Extra cash' : 'Short' }}</span><span>{{ fmt(Math.abs(cashDiff)) }}</span>
            </div>
            <p class="text-[11px] text-gray-400">Cash expected = cash sales only. Expenses paid from the drawer are not subtracted.</p>
          </div>

          <h3 class="font-semibold mt-4 mb-2">By order type</h3>
          <div v-for="t in data.by_order_type" :key="t.order_type" class="flex justify-between text-sm py-1">
            <span>{{ typeLabel(t.order_type) }} <span class="text-gray-400">({{ t.orders }})</span></span><span>{{ fmt(t.amount) }}</span>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-gray-200 p-4 lg:col-span-2">
          <h3 class="font-semibold mb-3">Top selling items</h3>
          <table class="w-full text-sm">
            <thead class="text-xs text-gray-500 uppercase"><tr><th class="text-left py-1">Item</th><th class="text-right">Qty</th><th class="text-right">Sales</th><th class="text-right">Profit</th></tr></thead>
            <tbody>
              <tr v-for="t in data.top_items" :key="t.name" class="border-t border-gray-50">
                <td class="py-1">{{ t.name }}</td>
                <td class="text-right">{{ Number(t.qty) % 1 === 0 ? Number(t.qty) : Number(t.qty).toFixed(2) }}</td>
                <td class="text-right">{{ fmt(t.amount) }}</td>
                <td class="text-right text-green-700">{{ fmt(Number(t.amount) - Number(t.cost)) }}</td>
              </tr>
              <tr v-if="!data.top_items.length"><td colspan="4" class="text-center text-gray-400 py-4">No sales</td></tr>
            </tbody>
          </table>
        </div>
        <div class="space-y-4">
          <div class="bg-white rounded-xl border border-gray-200 p-4">
            <h3 class="font-semibold mb-3">Expenses</h3>
            <div v-for="e in data.expenses_by_category" :key="e.category" class="flex justify-between text-sm py-1">
              <span>{{ e.category }}</span><span>{{ fmt(e.amount) }}</span>
            </div>
            <div v-if="!data.expenses_by_category.length" class="text-sm text-gray-400">No expenses entered. Add them in Expenses.</div>
          </div>
          <div class="bg-white rounded-xl border border-gray-200 p-4">
            <h3 class="font-semibold mb-3">By cashier</h3>
            <div v-for="c in data.by_cashier" :key="c.cashier || 'x'" class="flex justify-between text-sm py-1">
              <span>{{ c.cashier || '-' }} <span class="text-gray-400">({{ c.orders }})</span></span>
              <span>{{ fmt(c.amount) }}<span v-if="Number(c.discounts) > 0" class="text-xs text-red-500"> · disc {{ fmt(c.discounts) }}</span></span>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { restaurantApi, money, apiError, paymentLabel, ORDER_TYPE_LABELS } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const presets = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: 'week', label: '7 days' },
  { key: 'month', label: 'This month' },
];
const preset = ref('today');
const from = ref(iso(new Date()));
const to = ref(iso(new Date()));
const data = ref<any>(null);
const loading = ref(false);
const cashCounted = ref<number | null>(null);

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const pct = (a: number, b: number) => (b > 0 ? Math.round((a / b) * 100) + '%' : '-');
const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;
const methodLabel = (k?: string | null) => paymentLabel(k, settings.value);
const cashExpected = computed(() => Number(data.value?.by_payment_method?.find((p: any) => p.payment_method === 'cash')?.amount || 0));
const cashDiff = computed(() => Math.round(((Number(cashCounted.value) || 0) - cashExpected.value) * 100) / 100);

function applyPreset(key: string) {
  preset.value = key;
  const now = new Date();
  if (key === 'today') { from.value = to.value = iso(now); }
  if (key === 'yesterday') { const y = new Date(now); y.setDate(y.getDate() - 1); from.value = to.value = iso(y); }
  if (key === 'week') { const s = new Date(now); s.setDate(s.getDate() - 6); from.value = iso(s); to.value = iso(now); }
  if (key === 'month') { from.value = iso(new Date(now.getFullYear(), now.getMonth(), 1)); to.value = iso(now); }
  load();
}

async function load() {
  loading.value = true;
  try {
    const res = await restaurantApi.getSummary({ from: from.value, to: to.value });
    data.value = res.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load report'), 'error');
  } finally {
    loading.value = false;
  }
}

function printPage() {
  window.print();
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>
