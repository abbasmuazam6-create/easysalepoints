<template>
  <div class="p-4 space-y-4">
    <!-- New stock-in bill -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
      <h3 class="font-semibold text-gray-800"><i class="fa-solid fa-truck-ramp-box mr-1"></i>New stock-in (supplier bill)</h3>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
        <label>Supplier
          <select v-model="form.supplier_id" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg">
            <option :value="null">— Cash purchase (no supplier) —</option>
            <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
        </label>
        <label>Supplier bill no.<input v-model="form.bill_number" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
        <label>Date<input v-model="form.date" type="date" :max="today" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
        <label>Note<input v-model="form.notes" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
      </div>

      <table class="w-full text-sm">
        <thead class="text-xs uppercase text-gray-500"><tr><th class="text-left py-1">Item</th><th class="text-right py-1 w-32">Quantity</th><th class="text-right py-1 w-36">Rate</th><th class="text-right py-1 w-32">Amount</th><th class="w-8"></th></tr></thead>
        <tbody>
          <tr v-for="(l, i) in form.lines" :key="i" class="border-t border-gray-100">
            <td class="py-1 pr-2">
              <select v-model="l.product_id" class="w-full px-2 py-1.5 border border-gray-200 rounded" @change="pickItem(l)">
                <option :value="null">— Select item —</option>
                <option v-for="it in items" :key="it.id" :value="it.id">{{ it.name }} ({{ it.unit }})</option>
              </select>
            </td>
            <td class="py-1"><div class="flex items-center gap-1"><input v-model.number="l.quantity" type="number" min="0" step="any" class="w-full text-right px-2 py-1.5 border border-gray-200 rounded" /><span class="text-xs text-gray-400 w-8">{{ unitOf(l.product_id) }}</span></div></td>
            <td class="py-1 pl-2"><input v-model.number="l.unit_cost" type="number" min="0" step="any" class="w-full text-right px-2 py-1.5 border border-gray-200 rounded" /></td>
            <td class="py-1 text-right font-semibold">{{ money(lineTotal(l)) }}</td>
            <td class="py-1 text-right"><button class="text-gray-400 hover:text-red-600" @click="form.lines.splice(i, 1)"><i class="fa-solid fa-xmark"></i></button></td>
          </tr>
        </tbody>
      </table>
      <button class="text-sm text-red-600 font-semibold" @click="addLine"><i class="fa-solid fa-plus mr-1"></i>Add line</button>

      <div class="flex flex-wrap justify-end gap-6 items-end text-sm border-t border-gray-100 pt-3">
        <div class="text-right"><div class="text-gray-500">Subtotal</div><div class="font-semibold">{{ money(subtotal) }}</div></div>
        <label class="text-right">Discount<input v-model.number="form.discount" type="number" min="0" class="block mt-1 w-28 text-right px-2 py-1.5 border border-gray-200 rounded" /></label>
        <div class="text-right"><div class="text-gray-500">Bill total</div><div class="text-xl font-extrabold">{{ money(total) }}</div></div>
        <label class="text-right">Paid now<input v-model.number="form.amount_paid" type="number" min="0" class="block mt-1 w-32 text-right px-2 py-1.5 border border-gray-200 rounded" /></label>
        <label class="text-right">Method
          <select v-model="form.payment_method" class="block mt-1 px-2 py-1.5 border border-gray-200 rounded"><option value="cash">Cash</option><option value="bank">Bank</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select>
        </label>
        <div class="text-right"><div class="text-gray-500">On supplier khata</div><div class="font-semibold" :class="balance > 0 ? 'text-red-600' : ''">{{ money(balance) }}</div></div>
        <button class="px-6 py-2.5 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="busy || !validLines.length" @click="save">
          <i class="fa-solid fa-check mr-1"></i>Save stock-in
        </button>
      </div>
      <button class="text-xs text-gray-500 underline" type="button" @click="form.amount_paid = total">Paid in full</button>
    </div>

    <!-- Recent stock-in bills -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <div class="px-4 py-3 flex items-center justify-between border-b border-gray-100">
        <h3 class="font-semibold text-gray-800">Stock-in bills</h3>
        <span class="text-xs text-gray-500">Pay the remaining balance in <b>Supplier Bills</b> (full or half payment).</span>
      </div>
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr><th class="text-left px-3 py-2">Bill</th><th class="text-left px-3 py-2">Date</th><th class="text-left px-3 py-2">Supplier</th><th class="text-left px-3 py-2">Items</th><th class="text-right px-3 py-2">Total</th><th class="text-right px-3 py-2">Paid</th><th class="text-right px-3 py-2">Balance</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-if="!bills.length"><td colspan="8" class="text-center py-8 text-gray-400">No stock-in bills yet</td></tr>
          <tr v-for="b in bills" :key="b.id" class="border-t border-gray-100 align-top">
            <td class="px-3 py-2 font-medium">{{ b.purchase_order_number }}</td>
            <td class="px-3 py-2">{{ (b.purchase_date || b.created_at || '').substring(0, 10) }}</td>
            <td class="px-3 py-2">{{ b.supplier?.name || 'Cash' }}</td>
            <td class="px-3 py-2 text-xs text-gray-600">
              <div v-for="it in b.items" :key="it.id">{{ qtyFmt(it.quantity_1 || it.quantity) }} {{ it.unit_1 || it.product?.unit }} {{ it.product?.name }} @ {{ money(it.cost_price) }}</div>
            </td>
            <td class="px-3 py-2 text-right font-semibold">{{ money(b.total) }}</td>
            <td class="px-3 py-2 text-right text-green-700">{{ money(b.paid) }}</td>
            <td class="px-3 py-2 text-right" :class="Number(b.balance) > 0 ? 'text-red-600 font-semibold' : 'text-gray-400'">{{ money(b.balance) }}</td>
            <td class="px-3 py-2 text-right"><button class="text-xs text-red-500" title="Delete bill and reverse stock" @click="remove(b)"><i class="fa-solid fa-trash"></i></button></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { inventoryApi, qtyFmt, type StockItem } from '@/api/inventory';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';

interface Line { product_id: number | null; quantity: number; unit_cost: number }

const { showToast } = useToastStore();
const today = todayIso();
const items = ref<StockItem[]>([]);
const suppliers = ref<any[]>([]);
const bills = ref<any[]>([]);
const busy = ref(false);
const newForm = () => ({
  supplier_id: null as number | null, bill_number: '', date: today, notes: '',
  discount: 0, amount_paid: 0, payment_method: 'cash',
  lines: [{ product_id: null, quantity: 0, unit_cost: 0 }] as Line[],
});
const form = ref(newForm());

const money = (v: any) => fmtMoney(v);
const round2 = (n: number) => Math.round(n * 100) / 100;
const lineTotal = (l: Line) => round2((Number(l.quantity) || 0) * (Number(l.unit_cost) || 0));
const validLines = computed(() => form.value.lines.filter((l) => l.product_id && Number(l.quantity) > 0));
const subtotal = computed(() => round2(validLines.value.reduce((s, l) => s + lineTotal(l), 0)));
const total = computed(() => round2(subtotal.value - Math.min(Number(form.value.discount) || 0, subtotal.value)));
const balance = computed(() => round2(total.value - (Number(form.value.amount_paid) || 0)));
const unitOf = (id: number | null) => items.value.find((i) => i.id === id)?.unit || '';

function addLine() {
  form.value.lines.push({ product_id: null, quantity: 0, unit_cost: 0 });
}

function pickItem(l: Line) {
  const it = items.value.find((i) => i.id === l.product_id);
  if (it && !l.unit_cost) l.unit_cost = it.avg_cost;
}

async function load() {
  try {
    const [i, s, b] = await Promise.all([inventoryApi.items(), inventoryApi.suppliers(), inventoryApi.stockIns()]);
    items.value = i.data.data.items;
    const sd = s.data?.data;
    suppliers.value = Array.isArray(sd) ? sd : sd?.data || [];
    bills.value = b.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load'), 'error');
  }
}

async function save() {
  if (balance.value < 0) return showToast('Paid amount is more than the bill total', 'warning');
  if (!form.value.supplier_id && balance.value > 0) return showToast('Select a supplier for an unpaid bill, or mark it paid in full', 'warning');
  busy.value = true;
  try {
    const f = form.value;
    const res = await inventoryApi.createStockIn({
      supplier_id: f.supplier_id,
      bill_number: f.bill_number || null,
      date: f.date,
      notes: f.notes || null,
      discount: Number(f.discount) || 0,
      amount_paid: Number(f.amount_paid) || 0,
      payment_method: f.payment_method,
      items: validLines.value.map((l) => ({ product_id: l.product_id, quantity: Number(l.quantity), unit_cost: Number(l.unit_cost) })),
    });
    showToast(res.data.message, 'success');
    form.value = newForm();
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function remove(b: any) {
  if (!window.confirm(`Delete ${b.purchase_order_number}? Its stock is taken back out.`)) return;
  try {
    await inventoryApi.deleteStockIn(b.id);
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

onMounted(load);
</script>
