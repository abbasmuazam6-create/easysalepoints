<template>
  <div class="mp-page">
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="load"
      @add="openNew"
      @delete="bulkDelete"
    />

    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button v-for="t in balanceTabs" :key="t.key" class="mp-tab" :class="{ active: balanceFilter === t.key }" @click="balanceFilter = t.key">{{ t.label }}</button>
      </div>
      <select v-model="supplierFilter" class="mp-select">
        <option :value="null">All suppliers</option>
        <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
      </select>
      <input v-model="search" class="mp-input" style="min-width: 200px" placeholder="Bill no, item…" />
      <span class="mp-muted">Pay the remaining balance in <b>Supplier Bills</b> (full or half payment).</span>
    </div>

    <div class="mp-grow">
      <DataTable
        :data="pageRows"
        :columns="columns"
        :selectable="true"
        :selected-ids="selectedIds"
        :loading="loading"
        :show-total="false"
        empty-message="No stock-in bills yet. Click “+ New stock-in”."
        @update:selected-ids="selectedIds = $event"
      >
        <template #col-purchase_date="{ item }">{{ (item.purchase_date || item.created_at || '').substring(0, 10) }}</template>
        <template #col-supplier="{ item }">{{ item.supplier?.name || 'Cash purchase' }}</template>
        <template #col-items="{ item }">
          <div v-for="it in item.items" :key="it.id" style="font-size: 11px">
            {{ qtyFmt(it.quantity_1 || it.quantity) }} {{ it.unit_1 || it.product?.unit }} {{ it.product?.name }} @ {{ money(it.cost_price) }}
          </div>
        </template>
        <template #col-total="{ item }"><b>{{ money(item.total) }}</b></template>
        <template #col-paid="{ item }"><span style="color: #047857">{{ money(item.paid) }}</span></template>
        <template #col-balance="{ item }">
          <span v-if="Number(item.balance) > 0" class="mp-badge mp-badge-red">{{ money(item.balance) }}</span>
          <span v-else class="mp-badge mp-badge-green">Paid</span>
        </template>
        <template #actions="{ item }">
          <button class="mp-act mp-act-delete" title="Delete bill and take the stock back out" @click="removeBills([item])">Delete</button>
        </template>
      </DataTable>
    </div>

    <StickyTotalRow
      :columns="totalColumns"
      :totals="totals"
      :row-count="pageRows.length"
      :total-items="shown.length"
      :formatters="{ total: (v: any) => 'Total ' + money(v), paid: (v: any) => 'Paid ' + money(v), balance: (v: any) => 'Balance ' + money(v) }"
      :per-page="perPage"
      :current-page="page"
      :total-pages="totalPages"
      @update:perPage="setPerPage"
      @pageChange="goToPage"
    />

    <!-- New stock-in -->
    <AppModal v-model="showNew" title="New stock-in (supplier bill)" size="xl">
      <div class="mp-grid-3" style="margin-bottom: 10px">
        <div class="mp-field">
          <label class="mp-label">Supplier</label>
          <select v-model="form.supplier_id" class="mp-select">
            <option :value="null">— Cash purchase (no supplier) —</option>
            <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
        </div>
        <div class="mp-field"><label class="mp-label">Supplier bill no.</label><input v-model="form.bill_number" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Date</label><input v-model="form.date" type="date" :max="today" class="mp-input" /></div>
      </div>

      <table style="width: 100%; font-size: 12px; border-collapse: collapse">
        <thead><tr style="color: #6b7280; text-align: left"><th style="padding: 4px">Item</th><th style="width: 130px; text-align: right">Quantity</th><th style="width: 120px; text-align: right">Rate</th><th style="width: 110px; text-align: right">Amount</th><th style="width: 30px"></th></tr></thead>
        <tbody>
          <tr v-for="(l, i) in form.lines" :key="i" style="border-top: 1px solid #f3f4f6">
            <td style="padding: 4px 4px 4px 0">
              <select v-model="l.product_id" class="mp-select" style="width: 100%" @change="pickItem(l)">
                <option :value="null">— Select item —</option>
                <option v-for="it in items" :key="it.id" :value="it.id">{{ it.name }} ({{ it.unit }})</option>
              </select>
            </td>
            <td><div style="display: flex; gap: 4px; align-items: center"><input v-model.number="l.quantity" type="number" min="0" step="any" class="mp-input" style="width: 100%; text-align: right" /><span class="mp-muted" style="width: 30px">{{ unitOf(l.product_id) }}</span></div></td>
            <td style="padding-left: 4px"><input v-model.number="l.unit_cost" type="number" min="0" step="any" class="mp-input" style="width: 100%; text-align: right" /></td>
            <td style="text-align: right; font-weight: 600">{{ money(lineTotal(l)) }}</td>
            <td style="text-align: right"><button class="mp-act mp-act-delete" @click="form.lines.splice(i, 1)">✕</button></td>
          </tr>
        </tbody>
      </table>
      <button class="mp-btn mp-btn-light" style="margin-top: 6px" @click="addLine"><font-awesome-icon icon="fa-solid fa-plus" /> Add line</button>

      <div class="mp-grid-3" style="margin-top: 12px">
        <div class="mp-field"><label class="mp-label">Discount</label><input v-model.number="form.discount" type="number" min="0" class="mp-input" /></div>
        <div class="mp-field">
          <label class="mp-label">Paid now <a href="#" style="color: #059669" @click.prevent="form.amount_paid = total">(paid in full)</a></label>
          <input v-model.number="form.amount_paid" type="number" min="0" class="mp-input" />
        </div>
        <div class="mp-field">
          <label class="mp-label">Method</label>
          <select v-model="form.payment_method" class="mp-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select>
        </div>
        <div class="mp-field mp-span-3"><label class="mp-label">Note</label><input v-model="form.notes" class="mp-input" /></div>
      </div>
      <template #footer>
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap">
          <span>Bill total <b style="font-size: 16px">{{ money(total) }}</b> · On supplier khata <b :style="{ color: balance > 0 ? '#dc2626' : '' }">{{ money(balance) }}</b></span>
          <button class="mp-btn mp-btn-primary" :disabled="busy || !validLines.length" @click="save">Save stock-in</button>
        </div>
      </template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AppModal from '@/components/common/AppModal.vue';
import { inventoryApi, qtyFmt, type StockItem } from '@/api/inventory';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { todayIso } from '@/api/staff';
import { useClientTable } from '@/composables/useClientTable';
import { useToastStore } from '@/stores/toast';

interface Line { product_id: number | null; quantity: number; unit_cost: number }

const { showToast } = useToastStore();
const today = todayIso();
const actions = [
  { key: 'add', label: '+ New stock-in', event: 'add' },
  { key: 'delete', label: 'Delete', event: 'delete', requiresSelection: true },
];
const columns = [
  { key: 'purchase_order_number', label: 'Bill' },
  { key: 'purchase_date', label: 'Date' },
  { key: 'supplier', label: 'Supplier' },
  { key: 'items', label: 'Items' },
  { key: 'total', label: 'Total', align: 'right' },
  { key: 'paid', label: 'Paid', align: 'right' },
  { key: 'balance', label: 'Balance', align: 'right' },
];
const totalColumns = [
  { key: 'total', label: 'Total', align: 'right' as const },
  { key: 'paid', label: 'Paid', align: 'right' as const },
  { key: 'balance', label: 'Balance', align: 'right' as const },
];
const balanceTabs = [
  { key: 'all', label: 'All' },
  { key: 'unpaid', label: 'With balance' },
  { key: 'paid', label: 'Fully paid' },
];

const items = ref<StockItem[]>([]);
const suppliers = ref<any[]>([]);
const bills = ref<any[]>([]);
const loading = ref(false);
const busy = ref(false);
const showNew = ref(false);
const search = ref('');
const supplierFilter = ref<number | null>(null);
const balanceFilter = ref('all');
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

const shown = computed(() => {
  const s = search.value.trim().toLowerCase();
  return bills.value.filter((b) =>
    (supplierFilter.value === null || b.supplier_id === supplierFilter.value) &&
    (balanceFilter.value === 'all' || (balanceFilter.value === 'unpaid' ? Number(b.balance) > 0 : Number(b.balance) <= 0)) &&
    (!s || (b.purchase_order_number || '').toLowerCase().includes(s) || (b.notes || '').toLowerCase().includes(s) ||
      (b.items || []).some((it: any) => (it.product?.name || '').toLowerCase().includes(s)))
  );
});
const { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage, sum } = useClientTable(shown, 50);
const totals = computed(() => ({ total: sum('total', shown.value), paid: sum('paid', shown.value), balance: sum('balance', shown.value) }));

function addLine() {
  form.value.lines.push({ product_id: null, quantity: 0, unit_cost: 0 });
}
function pickItem(l: Line) {
  const it = items.value.find((i) => i.id === l.product_id);
  if (it && !l.unit_cost) l.unit_cost = it.avg_cost;
}
function openNew() {
  form.value = newForm();
  showNew.value = true;
}

async function load() {
  loading.value = true;
  try {
    const [i, s, b] = await Promise.all([inventoryApi.items(), inventoryApi.suppliers(), inventoryApi.stockIns()]);
    items.value = i.data.data.items;
    const sd = s.data?.data;
    suppliers.value = Array.isArray(sd) ? sd : sd?.data || [];
    bills.value = b.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load'), 'error');
  } finally {
    loading.value = false;
  }
}

async function save() {
  if (balance.value < 0) return showToast('Paid amount is more than the bill total', 'warning');
  if (!form.value.supplier_id && balance.value > 0) return showToast('Select a supplier for an unpaid bill, or mark it paid in full', 'warning');
  busy.value = true;
  try {
    const f = form.value;
    const res = await inventoryApi.createStockIn({
      supplier_id: f.supplier_id, bill_number: f.bill_number || null, date: f.date, notes: f.notes || null,
      discount: Number(f.discount) || 0, amount_paid: Number(f.amount_paid) || 0, payment_method: f.payment_method,
      items: validLines.value.map((l) => ({ product_id: l.product_id, quantity: Number(l.quantity), unit_cost: Number(l.unit_cost) })),
    });
    showToast(res.data.message, 'success');
    showNew.value = false;
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function removeBills(list: any[]) {
  if (!list.length || !window.confirm(`Delete ${list.length} bill(s)? Their stock is taken back out. Bills with payments must have them reverted in Supplier Bills first.`)) return;
  let ok = 0;
  for (const b of list) {
    try {
      await inventoryApi.deleteStockIn(b.id);
      ok++;
    } catch (e) {
      showToast(`${b.purchase_order_number}: ${apiError(e)}`, 'error');
    }
  }
  if (ok) showToast(`${ok} bill(s) deleted`, 'success');
  selectedIds.value = [];
  load();
}
function bulkDelete() {
  removeBills(selectedRows.value);
}

onMounted(load);
</script>
