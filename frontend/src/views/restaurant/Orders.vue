<template>
  <div class="mp-page">
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="load"
      @print-bills="bulkPrint('receipt')"
      @print-kots="bulkPrint('kot')"
      @pay-selected="paySelected"
      @view-selected="viewing = selectedRows[0] || null"
      @revert-selected="revertSelected"
      @undo-received="undoReceivedSelected"
      @cancel-selected="startVoid('cancel')"
      @delete-selected="startVoid('delete')"
      @restore-selected="restoreSelected"
    />

    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button v-for="s in statusTabs" :key="s.key" class="mp-tab" :class="{ active: status === s.key }" @click="status = s.key; load()">
          {{ s.label }}<span v-if="counts[s.key]"> ({{ counts[s.key] }})</span>
        </button>
      </div>
      <input v-model="date" type="date" class="mp-input" :disabled="status === 'open' || status === 'khata' || status === 'deleted'" @change="load" />
      <select v-model="orderType" class="mp-select">
        <option value="">All types</option>
        <option v-for="(l, k) in ORDER_TYPE_LABELS" :key="k" :value="k">{{ l }}</option>
      </select>
      <input v-model="search" class="mp-input" style="min-width: 220px" placeholder="Token, bill no, customer, phone, table…" />
    </div>

    <div class="mp-grow">
      <ListTable
        :data="pageRows"
        :columns="columns"
        :selectable="true"
        :selected-ids="selectedIds"
        :loading="loading"
        :totals="listTotals"
        :page="page"
        :per-page="perPage"
        :total-pages="totalPages"
        :total-items="filtered.length"
        @update:per-page="setPerPage"
        @page-change="goToPage"
        empty-message="No orders"
        @update:selected-ids="selectedIds = $event"
      >
        <template #col-token_label="{ item }">
          <a href="#" class="token-link" title="View order" @click.prevent="viewing = item"><b>#{{ item.token_label }}</b></a>
          <div class="mp-muted" style="font-size: 10px">{{ item.order_no }}</div>
        </template>
        <template #col-created_at="{ item }">{{ time(item.created_at) }}</template>
        <template #col-order_type="{ item }">
          {{ typeLabel(item.order_type) }}<span v-if="item.table_label" class="mp-muted"> · {{ item.table_label }}</span>
        </template>
        <template #col-customer_name="{ item }">
          {{ item.customer_name || '—' }}
          <div v-if="item.customer_phone" class="mp-muted" style="font-size: 10px">{{ item.customer_phone }}</div>
          <div v-if="item.rider_name" class="mp-muted" style="font-size: 10px"><i class="fa-solid fa-motorcycle"></i> {{ item.rider_name }}</div>
        </template>
        <template #col-items_count="{ item }">
          <span :title="item.items.map((i: any) => qty(i.quantity) + ' × ' + i.name).join('\n')">{{ item.items.length }} item(s)</span>
        </template>
        <template #col-total="{ item }"><b>{{ fmt(item.total) }}</b></template>
        <template #col-payment_method="{ item }">
          {{ item.status === 'paid' ? paymentSummary(item, settings) : '—' }}
          <span v-if="item.khata_balance !== undefined" class="mp-badge" :class="item.khata_balance > 0 ? 'mp-badge-red' : 'mp-badge-green'" style="margin-left: 3px">
            {{ item.khata_balance > 0 ? 'Due ' + fmt(item.khata_balance) : 'Settled' }}
          </span>
          <div v-if="item.payment_reference" class="mp-muted" style="font-size: 10px">{{ item.payment_reference }}</div>
        </template>
        <template #col-status="{ item }">
          <template v-if="item.deleted_at">
            <span class="mp-badge mp-badge-red">deleted</span>
            <div class="mp-muted" style="font-size: 10px">{{ item.deleted_by_name || '' }} · {{ dateTime(item.deleted_at) }}</div>
            <div v-if="item.delete_reason" class="mp-muted" style="font-size: 10px">“{{ item.delete_reason }}”</div>
          </template>
          <template v-else>
            <span class="mp-badge" :class="statusCls(item.status)">{{ item.status === 'open' ? 'unpaid' : item.status }}</span>
            <span class="mp-badge mp-badge-gray" style="margin-left: 3px">{{ item.kitchen_status }}</span>
          </template>
        </template>
        <template #actions="{ item }">
          <template v-if="!item.deleted_at">
            <button class="mp-act mp-act-edit" title="Print bill" @click="reprint(item, 'receipt')"><i class="fa-solid fa-receipt"></i> Bill</button>
            <button class="mp-act mp-act-edit" title="Print kitchen ticket" @click="reprint(item, 'kot')"><i class="fa-solid fa-fire-burner"></i> KOT</button>
          </template>
        </template>
      </ListTable>
    </div>

    <!-- View -->
    <AppModal :model-value="!!viewing" :title="viewing ? `Token #${viewing.token_label} · ${viewing.order_no}` : ''" size="md" @update:model-value="viewing = null">
      <template v-if="viewing">
        <div v-for="it in viewing.items" :key="it.id" class="mp-line">
          <span>{{ qty(it.quantity) }} × {{ it.name }} <span v-if="it.notes" class="mp-muted">({{ it.notes }})</span></span>
          <span>{{ fmt(it.line_total) }}</span>
        </div>
        <div class="mp-line"><span>Subtotal</span><span>{{ fmt(viewing.subtotal) }}</span></div>
        <div v-if="Number(viewing.discount_amount)" class="mp-line"><span>Discount</span><span>−{{ fmt(viewing.discount_amount) }}</span></div>
        <div v-if="Number(viewing.service_charge_amount)" class="mp-line"><span>Service</span><span>{{ fmt(viewing.service_charge_amount) }}</span></div>
        <div v-if="Number(viewing.tax_amount)" class="mp-line"><span>Tax</span><span>{{ fmt(viewing.tax_amount) }}</span></div>
        <div v-if="Number(viewing.delivery_fee)" class="mp-line"><span>Delivery</span><span>{{ fmt(viewing.delivery_fee) }}</span></div>
        <div class="mp-line" style="font-weight: 700"><span>Total</span><span>{{ fmt(viewing.total) }}</span></div>
        <p class="mp-muted" style="margin-top: 8px">
          Cashier: {{ viewing.user?.name || '—' }} · Bill printed {{ viewing.receipt_print_count }}× · KOT printed {{ viewing.kot_print_count }}×
          <span v-if="viewing.cancel_reason" style="color: #b91c1c"> · Cancelled: {{ viewing.cancel_reason }}</span>
        </p>
      </template>
    </AppModal>

    <!-- Pay: one or several selected unpaid bills, with one payment -->
    <AppModal :model-value="payOrders.length > 0" :title="payOrders.length > 1 ? `Receive payment · ${payOrders.length} bills` : payOrders.length ? `Receive payment · Token #${payOrders[0].token_label}` : ''" size="xl" @update:model-value="payOrders = []">
      <div v-if="payOrders.length" class="grid md:grid-cols-5 gap-4">
        <!-- Bills -->
        <div class="md:col-span-2 space-y-2.5 text-xs">
          <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Amount due{{ payOrders.length > 1 ? ` · ${payOrders.length} bills` : '' }}</div>
            <div class="text-2xl font-extrabold text-gray-900 leading-tight">{{ fmt(payTotal) }}</div>
          </div>
          <div class="rounded-lg border border-gray-200 overflow-hidden">
            <div class="px-2.5 py-1.5 bg-gray-50 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wide text-gray-600">
              <template v-if="payOrders.length === 1"><i class="fa-solid fa-receipt mr-1"></i>Token #{{ payOrders[0].token_label }} · {{ payOrders[0].items?.length || 0 }} item(s)</template>
              <template v-else><i class="fa-solid fa-receipt mr-1"></i>Selected bills</template>
            </div>
            <div class="max-h-64 overflow-y-auto divide-y divide-gray-100">
              <template v-if="payOrders.length === 1">
                <div class="px-2.5 py-1 text-[11px] text-gray-500">{{ orderTypeLabel(payOrders[0].order_type) }}{{ payOrders[0].table_label ? ' · ' + payOrders[0].table_label : '' }}{{ payOrders[0].customer_name ? ' · ' + payOrders[0].customer_name : '' }}</div>
                <div v-for="it in payOrders[0].items" :key="it.id" class="px-2.5 py-1 flex justify-between gap-2">
                  <span class="min-w-0 truncate">{{ qty(it.quantity) }} × {{ it.name }}</span><span class="text-gray-700">{{ fmt(it.line_total) }}</span>
                </div>
              </template>
              <template v-else>
                <div v-for="o in payOrders" :key="o.id" class="px-2.5 py-1.5 flex justify-between gap-2 items-center">
                  <span class="min-w-0">
                    <b>#{{ o.token_label }}</b>
                    <span class="text-[11px] text-gray-500 ml-1">{{ o.table_label || orderTypeLabel(o.order_type) }} · {{ o.items?.length || 0 }} item(s)</span>
                  </span>
                  <span class="flex items-center gap-2">
                    <span class="font-semibold">{{ fmt(o.total) }}</span>
                    <button type="button" class="text-gray-400 hover:text-red-600" title="Leave this bill out" @click="dropPayOrder(o.id)"><i class="fa-solid fa-xmark"></i></button>
                  </span>
                </div>
              </template>
            </div>
          </div>
          <p v-if="payOrders.length > 1" class="text-[11px] text-gray-500">Each bill is saved as paid with its share of this payment, in token order. One bill prints per token.</p>
        </div>

        <!-- Payment -->
        <div class="md:col-span-3">
          <PaymentPanel
            ref="payPanel"
            :key="payKey"
            :total="payTotal"
            :methods="methods"
            :allow-credit="!!settings?.allow_credit"
            :fmt="fmt"
            :customer-phone="payOrders[0].customer_phone"
            :customer-name="payOrders[0].customer_name"
            @submit="confirmPay"
          />
        </div>
      </div>
      <template #footer>
        <button class="mp-btn mp-btn-primary mp-btn-block" :disabled="busy" @click="confirmPay">
          <i class="fa-solid fa-check"></i> Confirm {{ fmt(payTotal) }} &amp; print {{ payOrders.length > 1 ? payOrders.length + ' bills' : 'bill' }}
        </button>
      </template>
    </AppModal>

    <!-- Receive udhaar payment -->
    <AppModal :model-value="!!receiveOrder" :title="receiveOrder ? `Receive udhaar · Token #${receiveOrder.token_label}` : ''" size="sm" @update:model-value="receiveOrder = null">
      <template v-if="receiveOrder">
        <div class="mp-line"><span>Customer</span><b>{{ receiveOrder.customer_name || '—' }}</b></div>
        <div class="mp-line"><span>Bill total</span><span>{{ fmt(receiveOrder.total) }}</span></div>
        <div class="mp-line"><span>Already received</span><span>{{ fmt(receiveOrder.khata_paid || 0) }}</span></div>
        <div class="mp-line" style="font-weight: 800"><span>Still due</span><span style="color: #dc2626">{{ fmt(receiveOrder.khata_balance || 0) }}</span></div>
        <div class="mp-grid-2" style="margin-top: 10px">
          <div class="mp-field"><label class="mp-label">Amount received</label><input v-model.number="receiveAmount" type="number" min="1" class="mp-input" /></div>
          <div class="mp-field">
            <label class="mp-label">Method</label>
            <select v-model="receiveMethod" class="mp-select"><option v-for="m in methods" :key="m.key" :value="m.key">{{ m.label }}</option></select>
          </div>
        </div>
        <p class="mp-muted" style="margin-top: 6px">Saved on the customer's ledger, same as Customers › Receipts.</p>
      </template>
      <template #footer>
        <button class="mp-btn mp-btn-primary mp-btn-block mp-btn-lg" :disabled="busy || !receiveAmount || receiveAmount > (receiveOrder?.khata_balance || 0) + 0.001" @click="confirmReceive">Receive {{ fmt(receiveAmount || 0) }}</button>
      </template>
    </AppModal>

    <!-- Cancel / Revert / Delete (one or several orders) -->
    <AppModal :model-value="voidTargets.length > 0" :title="voidTitle" size="sm" @update:model-value="voidTargets = []">
      <div class="mp-field">
        <div class="mp-muted" style="margin-bottom: 6px">Token(s): <b>{{ voidTargets.map((o) => '#' + o.token_label).join(', ') }}</b></div>
        <label class="mp-label">Reason (saved in the audit log)</label>
        <input v-model="cancelReason" class="mp-input" :placeholder="voidMode === 'undo' ? 'e.g. receipt entered by mistake' : voidMode === 'revert' ? 'e.g. paid by mistake, wrong payment method' : voidMode === 'delete' ? 'e.g. test order, entered twice' : 'e.g. customer left, wrong order'" />
        <p v-if="voidMode === 'revert'" class="mp-muted" style="margin-top: 6px">
          The bill becomes <b>unpaid</b> again, so you can edit it or take payment again. Stock is put back, and an udhaar bill is taken off the customer's khata.
        </p>
        <label v-if="voidMode === 'revert' && voidTargets.some((o) => o.sale_id)" class="mp-muted" style="display: flex; gap: 6px; align-items: flex-start; margin-top: 8px; padding: 8px; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e">
          <input v-model="undoReceived" type="checkbox" style="margin-top: 2px" />
          <span>Also cancel the udhaar already received on this bill <template v-if="receivedOnTargets > 0">(<b>{{ fmt(receivedOnTargets) }}</b>)</template>, if any. Needed to revert it when some was received; give that cash back to the customer or keep it as a new payment.</span>
        </label>
        <p v-if="voidMode === 'undo'" class="mp-muted" style="margin-top: 6px">
          The <b>{{ fmt(receivedOnTargets) }}</b> received on this udhaar is cancelled and goes back on the customer's khata. The bill itself stays paid on udhaar. Use this when a receipt was entered by mistake.
        </p>
        <p v-else-if="voidMode === 'delete'" class="mp-muted" style="margin-top: 6px">
          Deleted orders are hidden from lists and reports. You can see them in the <b>Deleted</b> tab and restore them. Paid bills cannot be deleted: revert the payment first.
        </p>
        <p v-else class="mp-muted" style="margin-top: 6px">Cancelled orders stay in the list marked “cancelled”. Stock used is put back, and an udhaar bill is removed from the customer's khata.</p>
      </div>
      <template #footer>
        <button class="mp-btn mp-btn-block" :class="voidMode === 'revert' ? 'mp-btn-primary' : 'mp-btn-danger'" :disabled="busy || cancelReason.trim().length < 3" @click="confirmVoid">
          {{ voidMode === 'undo' ? 'Undo received udhaar' : voidMode === 'revert' ? 'Revert payment' : voidMode === 'delete' ? `Delete ${voidTargets.length} order(s)` : `Cancel ${voidTargets.length} order(s)` }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import ActionBar from '@/components/common/ActionBar.vue';
import ListTable from '@/components/lists/ListTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import PaymentPanel from '@/components/restaurant/PaymentPanel.vue';
import { restaurantApi, money, apiError, paymentSummary, ORDER_TYPE_LABELS, type RestaurantOrder } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { useClientTable } from '@/composables/useClientTable';
import { printReceipt, printKot } from '@/utils/restaurantPrint';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';
import { usePermissions } from '@/composables/usePermissions';

const { showToast } = useToastStore();
const { settings, shop, loadSettings, logoUrl } = useRestaurant();

const statusTabs = [
  { key: '', label: 'All' },
  { key: 'open', label: 'Unpaid (running)' },
  { key: 'paid', label: 'Paid' },
  { key: 'cancelled', label: 'Cancelled' },
  { key: 'khata', label: 'Udhaar to collect' },
  { key: 'deleted', label: 'Deleted' },
];
// Everything except printing lives here and works on the selected orders
const actions = computed(() => {
  if (status.value === 'deleted') {
    return [
      { key: 'view', label: 'View', class: 'edit', event: 'view-selected', requiresSelection: true },
      ...(canDelete.value ? [{ key: 'restore', label: 'Restore', class: 'pay', event: 'restore-selected', requiresSelection: true }] : []),
    ];
  }
  return [
    { key: 'view', label: 'View', class: 'edit', event: 'view-selected', requiresSelection: true },
    { key: 'pay', label: 'Pay / receive', class: 'pay', event: 'pay-selected', requiresSelection: true },
    { key: 'print', label: 'Print bills', class: 'edit', event: 'print-bills', requiresSelection: true },
    { key: 'kot', label: 'Print KOTs', class: 'edit', event: 'print-kots', requiresSelection: true },
    ...(canVoid.value ? [
      { key: 'revert', label: 'Revert payment', class: 'revert', event: 'revert-selected', requiresSelection: true },
      ...(status.value === 'khata' ? [{ key: 'undo', label: 'Undo received udhaar', class: 'revert', event: 'undo-received', requiresSelection: true }] : []),
      { key: 'cancel', label: 'Cancel', class: 'damaged', event: 'cancel-selected', requiresSelection: true },
    ] : []),
    ...(canDelete.value ? [{ key: 'delete', label: 'Delete', event: 'delete-selected', requiresSelection: true }] : []),
  ];
});
const columns = [
  { key: 'token_label', label: 'Token', width: '90px' },
  { key: 'created_at', label: 'Time', width: '70px' },
  { key: 'order_type', label: 'Type' },
  { key: 'customer_name', label: 'Customer' },
  { key: 'items_count', label: 'Items' },
  { key: 'total', label: 'Total', align: 'right' },
  { key: 'payment_method', label: 'Payment' },
  { key: 'status', label: 'Status' },
];
const totalColumns = [
  { key: 'total', label: 'Bills total', align: 'right' as const },
  { key: 'paid', label: 'Paid', align: 'right' as const },
  { key: 'open', label: 'Unpaid', align: 'right' as const },
];

const date = ref(todayIso());
const status = ref('');
const orderType = ref('');
const search = ref('');
const orders = ref<RestaurantOrder[]>([]);
const loading = ref(false);
const busy = ref(false);
const viewing = ref<RestaurantOrder | null>(null);
const payOrders = ref<RestaurantOrder[]>([]);
const payKey = ref(0);
const payTotal = computed(() => Math.round(payOrders.value.reduce((t, o) => t + Number(o.total || 0), 0) * 100) / 100);
function dropPayOrder(id: number) {
  payOrders.value = payOrders.value.filter((o) => o.id !== id);
  payKey.value++; // total changed: fresh payment panel
}
const payPanel = ref<InstanceType<typeof PaymentPanel> | null>(null);
const cancelReason = ref('');
const voidTargets = ref<RestaurantOrder[]>([]);
const voidMode = ref<'cancel' | 'revert' | 'delete' | 'undo'>('cancel');
const undoReceived = ref(false); // revert: also cancel udhaar already received on the bill
const receivedOnTargets = computed(() => voidTargets.value.reduce((t, o) => t + Number(o.khata_paid || 0), 0));
const voidTitle = computed(() => {
  const n = voidTargets.value.length;
  if (voidMode.value === 'revert') return `Revert payment · token #${voidTargets.value[0]?.token_label || ''}`;
  if (voidMode.value === 'undo') return `Undo received udhaar · token #${voidTargets.value[0]?.token_label || ''}`;
  return `${voidMode.value === 'delete' ? 'Delete' : 'Cancel'} ${n === 1 ? 'token #' + voidTargets.value[0]?.token_label : n + ' orders'}`;
});
const { can } = usePermissions();
const canVoid = computed(() => can('restaurant-orders.cancel'));
const canDelete = computed(() => can('restaurant-orders.delete'));
const dateTime = (s: string) => new Date(s).toLocaleString('en-PK', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;
const time = (s: string) => new Date(s).toLocaleTimeString('en-PK', { hour: '2-digit', minute: '2-digit' });
const orderTypeLabel = (k: string) => ORDER_TYPE_LABELS[k] || k;
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const methods = computed(() => (settings.value?.payment_methods || []).filter((m) => m.active));
const statusCls = (s: string) => (s === 'paid' ? 'mp-badge-green' : s === 'open' ? 'mp-badge-amber' : 'mp-badge-red');

const filtered = computed(() => {
  const s = search.value.trim().toLowerCase();
  return orders.value.filter((o) =>
    (!orderType.value || o.order_type === orderType.value) &&
    (!s || [o.token_label, o.order_no, o.customer_name, o.customer_phone, o.table_label].some((v) => (v || '').toLowerCase().includes(s)))
  );
});
const { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage, sum } = useClientTable(filtered, 50);

const counts = computed<Record<string, number>>(() => ({
  '': orders.value.length,
  open: orders.value.filter((o) => o.status === 'open').length,
}));
// Udhaar bills count as "received" only for the part the customer has actually paid
const udhaarDue = computed(() => sum((o) => (o.status === 'paid' ? Number(o.khata_balance || 0) : 0), filtered.value));
const listTotals = computed(() => ({
  customer_name: status.value === 'khata' ? 'Due ' + fmt(udhaarDue.value) : '',
  total: fmt(totals.value.total),
  payment_method: 'Received ' + fmt(Math.max(0, totals.value.paid - udhaarDue.value)),
  status: 'Unpaid ' + fmt(totals.value.open) + (udhaarDue.value > 0 ? ' · Udhaar due ' + fmt(udhaarDue.value) : ''),
}));
const totals = computed(() => {
  const live = filtered.value.filter((o) => o.status !== 'cancelled');
  return {
    total: sum((o) => Number(o.total), live),
    paid: sum((o) => Number(o.total), live.filter((o) => o.status === 'paid')),
    open: sum((o) => Number(o.total), live.filter((o) => o.status === 'open')),
  };
});

async function load() {
  loading.value = true;
  try {
    const params: Record<string, any> = {};
    if (status.value === 'deleted') {
      params.deleted = 1;
    } else if (status.value === 'khata') {
      params.khata = 1;
      params.all_dates = 1;
    } else {
      params.status = status.value || undefined;
      if (status.value === 'open') params.all_dates = 1;
      else params.date = date.value;
    }
    orders.value = (await restaurantApi.getOrders(params)).data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load orders'), 'error');
  } finally {
    loading.value = false;
  }
}

async function markPrinted(o: RestaurantOrder, type: 'receipt' | 'kot') {
  try {
    const c = (await restaurantApi.markPrinted(o.id, type)).data.data.count;
    if (type === 'kot') o.kot_print_count = c;
    else o.receipt_print_count = c;
  } catch {
    /* counter only */
  }
}

function reprint(o: RestaurantOrder, type: 'receipt' | 'kot') {
  if (!settings.value || !shop.value) return;
  if (type === 'kot') printKot(o, settings.value, 1, o.kot_print_count > 0, true);
  else printReceipt(o, settings.value, shop.value, 1, o.receipt_print_count > 0, logoUrl());
  markPrinted(o, type);
}

function bulkPrint(type: 'receipt' | 'kot') {
  const list = selectedRows.value.filter((o) => o.status !== 'cancelled');
  if (!list.length) return;
  list.forEach((o, i) => setTimeout(() => reprint(o, type), i * 700));
}

function paySelected() {
  const due = selectedRows.value.filter((o) => (o.khata_balance || 0) > 0);
  if (due.length && !selectedRows.value.some((o) => o.status === 'open')) return startReceive(due[0]);
  const open = selectedRows.value.filter((o) => o.status === 'open');
  if (!open.length) return showToast('Select an unpaid order', 'warning');
  startPay([...open].sort((a, b) => a.id - b.id));
}

function startPay(o: RestaurantOrder | RestaurantOrder[]) {
  payOrders.value = Array.isArray(o) ? o : [o];
  payKey.value++;
}

async function confirmPay() {
  if (!payOrders.value.length || !settings.value || !shop.value || busy.value) return;
  const payment = payPanel.value?.build();
  if (!payment) return; // the panel shows what is missing
  busy.value = true;
  try {
    const list = payOrders.value;
    const paid: RestaurantOrder[] = list.length === 1
      ? [(await restaurantApi.payOrder(list[0].id, payment)).data.data]
      : (await restaurantApi.payOrders(list.map((o) => o.id), payment)).data.data;
    if (settings.value.auto_print_receipt && settings.value.receipt_copies > 0) {
      for (const o of paid) {
        printReceipt(o, settings.value, shop.value, settings.value.receipt_copies, false, logoUrl());
        restaurantApi.markPrinted(o.id, 'receipt').catch(() => {});
      }
    }
    showToast(
      paid.length === 1
        ? `Token #${paid[0].token_label} paid · ${paymentSummary(paid[0], settings.value)}`
        : `${paid.length} bills paid (${paid.map((o) => '#' + o.token_label).join(', ')})`,
      'success'
    );
    payOrders.value = [];
    load();
  } catch (e) {
    showToast(apiError(e, 'Payment failed'), 'error');
  } finally {
    busy.value = false;
  }
}

const receiveOrder = ref<RestaurantOrder | null>(null);
const receiveAmount = ref<number>(0);
const receiveMethod = ref('cash');
function startReceive(o: RestaurantOrder) {
  receiveOrder.value = o;
  receiveAmount.value = Number(o.khata_balance || 0);
  receiveMethod.value = 'cash';
}
async function confirmReceive() {
  const o = receiveOrder.value;
  if (!o || !o.sale_id) return;
  busy.value = true;
  try {
    const full = Math.abs(Number(receiveAmount.value) - Number(o.khata_balance || 0)) < 0.01;
    await restaurantApi.receiveKhata(o.sale_id, Number(receiveAmount.value), receiveMethod.value, full);
    showToast(`Received ${fmt(receiveAmount.value)} from ${o.customer_name || 'customer'}`, 'success');
    receiveOrder.value = null;
    load();
  } catch (e) {
    showToast(apiError(e, 'Could not save the payment'), 'error');
  } finally {
    busy.value = false;
  }
}

/** Open the reason box for the selected orders; only the ones the action applies to are kept. */
function startVoid(mode: 'cancel' | 'delete') {
  const list = mode === 'delete'
    ? selectedRows.value.filter((o) => o.status !== 'paid')
    : selectedRows.value.filter((o) => o.status !== 'cancelled');
  const skipped = selectedRows.value.length - list.length;
  if (!list.length) {
    return showToast(mode === 'delete' ? 'Paid bills cannot be deleted. Revert the payment first.' : 'The selected orders are already cancelled.', 'warning');
  }
  if (skipped) showToast(`${skipped} selected order(s) skipped (${mode === 'delete' ? 'paid: revert first' : 'already cancelled'})`, 'info');
  voidMode.value = mode;
  voidTargets.value = list;
  cancelReason.value = '';
}

function undoReceivedSelected() {
  const list = selectedRows.value.filter((o) => Number(o.khata_paid || 0) > 0);
  if (!list.length) return showToast('Select an udhaar bill with money received on it', 'warning');
  if (list.length > 1) showToast('One bill at a time; starting with the first selected', 'info');
  voidMode.value = 'undo';
  voidTargets.value = [list[0]];
  cancelReason.value = '';
}

function revertSelected() {
  const paid = selectedRows.value.filter((o) => o.status === 'paid');
  if (!paid.length) return showToast('Select a paid order to revert', 'warning');
  if (paid.length > 1) showToast('Reverting one bill at a time; starting with the first selected', 'info');
  voidMode.value = 'revert';
  voidTargets.value = [paid[0]];
  cancelReason.value = '';
  undoReceived.value = false;
}

async function confirmVoid() {
  const reason = cancelReason.value.trim();
  busy.value = true;
  let ok = 0;
  const failed: string[] = [];
  for (const o of voidTargets.value) {
    try {
      if (voidMode.value === 'revert') await restaurantApi.revertPayment(o.id, reason, undoReceived.value);
      else if (voidMode.value === 'undo') await restaurantApi.undoReceived(o.id, reason);
      else if (voidMode.value === 'delete') await restaurantApi.deleteOrder(o.id, reason);
      else await restaurantApi.cancelOrder(o.id, reason);
      ok++;
    } catch (e) {
      failed.push(`#${o.token_label}: ${apiError(e, 'failed')}`);
    }
  }
  busy.value = false;
  const verb = voidMode.value === 'undo' ? 'updated (received udhaar cancelled)' : voidMode.value === 'revert' ? 'reverted' : voidMode.value === 'delete' ? 'deleted' : 'cancelled';
  if (ok) showToast(`${ok} order(s) ${verb}`, 'success');
  if (failed.length) showToast(failed.join(' · '), 'error');
  voidTargets.value = [];
  selectedIds.value = [];
  load();
}

async function restoreSelected() {
  const list = selectedRows.value;
  if (!list.length) return;
  let ok = 0;
  for (const o of list) {
    try {
      await restaurantApi.restoreOrder(o.id);
      ok++;
    } catch (e) {
      showToast(`#${o.token_label}: ${apiError(e, 'could not restore')}`, 'error');
    }
  }
  if (ok) showToast(`${ok} order(s) restored`, 'success');
  selectedIds.value = [];
  load();
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>

<style scoped>
.token-link { color: #047857; text-decoration: none; }
.token-link:hover { text-decoration: underline; }
</style>
