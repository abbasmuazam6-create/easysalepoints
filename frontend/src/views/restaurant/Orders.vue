<template>
  <div class="p-4 space-y-4">
    <!-- Filters -->
    <div class="flex flex-wrap items-end gap-3 bg-white p-3 rounded-xl border border-gray-200">
      <div>
        <label class="block text-xs text-gray-500 mb-1">Date</label>
        <input v-model="date" type="date" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="load" />
      </div>
      <div>
        <label class="block text-xs text-gray-500 mb-1">Status</label>
        <select v-model="status" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="load">
          <option value="">All</option>
          <option value="open">Unpaid (open)</option>
          <option value="paid">Paid</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>
      <div class="flex-1 min-w-[200px]">
        <label class="block text-xs text-gray-500 mb-1">Search</label>
        <input v-model="search" placeholder="Token, bill no, customer, phone, table" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" @keyup.enter="load" />
      </div>
      <button class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm" @click="load"><i class="fa-solid fa-rotate mr-1"></i>Refresh</button>
    </div>

    <!-- Quick stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
      <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Orders</div><div class="text-xl font-bold">{{ orders.length }}</div></div>
      <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Paid sales</div><div class="text-xl font-bold text-green-700">{{ fmt(stats.paid) }}</div></div>
      <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Unpaid (open)</div><div class="text-xl font-bold text-amber-600">{{ fmt(stats.open) }}</div></div>
      <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Cancelled</div><div class="text-xl font-bold text-red-600">{{ stats.cancelledCount }}</div></div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
          <tr>
            <th class="text-left px-3 py-2">Token</th>
            <th class="text-left px-3 py-2">Time</th>
            <th class="text-left px-3 py-2">Type</th>
            <th class="text-left px-3 py-2">Customer</th>
            <th class="text-right px-3 py-2">Total</th>
            <th class="text-left px-3 py-2">Payment</th>
            <th class="text-left px-3 py-2">Status</th>
            <th class="text-right px-3 py-2">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center text-gray-400 py-10">Loading...</td></tr>
          <tr v-else-if="!orders.length"><td colspan="8" class="text-center text-gray-400 py-10">No orders</td></tr>
          <template v-for="o in orders" :key="o.id">
            <tr class="border-t border-gray-100 hover:bg-gray-50 cursor-pointer" @click="expanded = expanded === o.id ? null : o.id">
              <td class="px-3 py-2 font-bold">#{{ o.token_label }}<div class="text-[11px] font-normal text-gray-400">{{ o.order_no }}</div></td>
              <td class="px-3 py-2 text-gray-600">{{ time(o.created_at) }}</td>
              <td class="px-3 py-2">{{ typeLabel(o.order_type) }}<span v-if="o.table_label" class="text-gray-500"> · {{ o.table_label }}</span></td>
              <td class="px-3 py-2 text-gray-600">{{ o.customer_name || '-' }}<div v-if="o.customer_phone" class="text-[11px] text-gray-400">{{ o.customer_phone }}</div></td>
              <td class="px-3 py-2 text-right font-semibold">{{ fmt(o.total) }}</td>
              <td class="px-3 py-2 text-gray-600">{{ methodLabel(o.payment_method) }}<div v-if="o.payment_reference" class="text-[11px] text-gray-400">Ref {{ o.payment_reference }}</div></td>
              <td class="px-3 py-2">
                <span class="px-2 py-0.5 rounded-full text-xs font-semibold" :class="statusClass(o.status)">{{ o.status }}</span>
                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] bg-gray-100 text-gray-600">{{ o.kitchen_status }}</span>
              </td>
              <td class="px-3 py-2 text-right whitespace-nowrap" @click.stop>
                <button class="px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" title="Print bill" @click="reprint(o, 'receipt')"><i class="fa-solid fa-receipt"></i></button>
                <button class="ml-1 px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" title="Print KOT" @click="reprint(o, 'kot')"><i class="fa-solid fa-fire-burner"></i></button>
                <button v-if="o.status === 'open'" class="ml-1 px-2 py-1 text-xs rounded bg-green-600 text-white hover:bg-green-700" @click="startPay(o)">Pay</button>
                <button v-if="o.status !== 'cancelled'" class="ml-1 px-2 py-1 text-xs rounded border border-red-200 text-red-600 hover:bg-red-50" @click="cancel(o)">Cancel</button>
              </td>
            </tr>
            <tr v-if="expanded === o.id" class="bg-gray-50">
              <td colspan="8" class="px-6 py-3">
                <div v-for="it in o.items" :key="it.id" class="flex justify-between text-sm py-0.5">
                  <span>{{ qty(it.quantity) }} × {{ it.name }} <span v-if="it.notes" class="text-xs text-gray-500 italic">({{ it.notes }})</span></span>
                  <span>{{ fmt(it.line_total) }}</span>
                </div>
                <div class="text-xs text-gray-500 mt-2">
                  Cashier: {{ o.user?.name || '-' }}
                  <span v-if="Number(o.discount_amount) > 0"> · Discount {{ fmt(o.discount_amount) }}</span>
                  <span v-if="o.receipt_print_count > 1"> · Bill printed {{ o.receipt_print_count }}×</span>
                  <span v-if="o.cancel_reason" class="text-red-600"> · Cancelled: {{ o.cancel_reason }}</span>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Pay modal -->
    <div v-if="payOrder" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="payOrder = null">
      <div class="bg-white rounded-2xl w-full max-w-sm p-5 space-y-3">
        <h3 class="text-lg font-bold">Pay token #{{ payOrder.token_label }} · {{ fmt(payOrder.total) }}</h3>
        <div class="grid grid-cols-3 gap-2">
          <button v-for="m in methods" :key="m.key" class="py-2 rounded-lg border text-sm"
            :class="payMethod === m.key ? 'border-red-600 bg-red-50 text-red-700' : 'border-gray-200'" @click="payMethod = m.key">{{ m.label }}</button>
        </div>
        <input v-if="payMethod === 'cash'" v-model.number="received" type="number" placeholder="Cash received" class="w-full px-3 py-2 border rounded-lg" />
        <input v-else v-model="reference" placeholder="Transaction reference" class="w-full px-3 py-2 border rounded-lg" />
        <button class="w-full py-2.5 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="busy" @click="confirmPay">Confirm & Print</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { restaurantApi, money, apiError, ORDER_TYPE_LABELS, type RestaurantOrder } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printReceipt, printKot } from '@/utils/restaurantPrint';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, shop, loadSettings, logoUrl } = useRestaurant();

const today = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const date = ref(today());
const status = ref('');
const search = ref('');
const orders = ref<RestaurantOrder[]>([]);
const loading = ref(false);
const expanded = ref<number | null>(null);

const payOrder = ref<RestaurantOrder | null>(null);
const payMethod = ref('cash');
const reference = ref('');
const received = ref<number | null>(null);
const busy = ref(false);

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;
const time = (s: string) => new Date(s).toLocaleTimeString('en-PK', { hour: '2-digit', minute: '2-digit' });
const qty = (v: any) => Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2);
const methods = computed(() => (settings.value?.payment_methods || []).filter((m) => m.active));
const methodLabel = (k?: string | null) => (k ? settings.value?.payment_methods.find((m) => m.key === k)?.label || k : '-');
const statusClass = (s: string) =>
  s === 'paid' ? 'bg-green-100 text-green-700' : s === 'open' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700';

const stats = computed(() => ({
  paid: orders.value.filter((o) => o.status === 'paid').reduce((s, o) => s + Number(o.total), 0),
  open: orders.value.filter((o) => o.status === 'open').reduce((s, o) => s + Number(o.total), 0),
  cancelledCount: orders.value.filter((o) => o.status === 'cancelled').length,
}));

async function load() {
  loading.value = true;
  try {
    const res = await restaurantApi.getOrders({ date: date.value, status: status.value || undefined, search: search.value || undefined });
    orders.value = res.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load orders'), 'error');
  } finally {
    loading.value = false;
  }
}

async function reprint(o: RestaurantOrder, type: 'receipt' | 'kot') {
  if (!settings.value || !shop.value) return;
  const duplicate = type === 'kot' ? o.kot_print_count > 0 : o.receipt_print_count > 0;
  if (type === 'kot') printKot(o, settings.value, 1, duplicate);
  else printReceipt(o, settings.value, shop.value, 1, duplicate, logoUrl());
  try {
    const res = await restaurantApi.markPrinted(o.id, type);
    if (type === 'kot') o.kot_print_count = res.data.data.count;
    else o.receipt_print_count = res.data.data.count;
  } catch {
    /* counter only */
  }
}

function startPay(o: RestaurantOrder) {
  payOrder.value = o;
  payMethod.value = methods.value[0]?.key || 'cash';
  reference.value = '';
  received.value = Math.ceil(Number(o.total));
}

async function confirmPay() {
  if (!payOrder.value || !settings.value || !shop.value) return;
  busy.value = true;
  try {
    const res = await restaurantApi.payOrder(payOrder.value.id, {
      method: payMethod.value,
      reference: reference.value || null,
      amount_received: payMethod.value === 'cash' ? received.value : null,
    });
    const paid: RestaurantOrder = res.data.data;
    if (settings.value.auto_print_receipt && settings.value.receipt_copies > 0) {
      printReceipt(paid, settings.value, shop.value, settings.value.receipt_copies, false, logoUrl());
      restaurantApi.markPrinted(paid.id, 'receipt').catch(() => {});
    }
    showToast(`Token #${paid.token_label} paid`, 'success');
    payOrder.value = null;
    load();
  } catch (e) {
    showToast(apiError(e, 'Payment failed'), 'error');
  } finally {
    busy.value = false;
  }
}

async function cancel(o: RestaurantOrder) {
  const reason = window.prompt(`Cancel token #${o.token_label}? Enter the reason:`);
  if (!reason) return;
  try {
    await restaurantApi.cancelOrder(o.id, reason);
    showToast(`Token #${o.token_label} cancelled`, 'success');
    load();
  } catch (e) {
    showToast(apiError(e, 'Could not cancel'), 'error');
  }
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>
