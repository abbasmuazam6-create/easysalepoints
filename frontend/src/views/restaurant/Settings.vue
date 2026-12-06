<template>
  <div class="mp-page mp-scroll">
    <div v-if="!form" class="mp-empty">Loading…</div>

    <template v-else>
      <div class="mp-toolbar">
        <div class="mp-tabs">
          <button v-for="t in tabs" :key="t.key" class="mp-tab" :class="{ active: tab === t.key }" @click="tab = t.key">
            <font-awesome-icon :icon="t.icon" /> {{ t.label }}
          </button>
        </div>
        <span style="flex: 1"></span>
        <button v-if="tab === 'printing'" class="mp-btn mp-btn-light" @click="testPrint"><font-awesome-icon icon="fa-solid fa-print" /> Test print</button>
        <button class="mp-btn mp-btn-primary" :disabled="saving" @click="save"><font-awesome-icon icon="fa-solid fa-floppy-disk" /> Save settings</button>
      </div>

      <!-- ============ BILLING ============ -->
      <div v-if="tab === 'billing'" class="mp-grid-2">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Token number</div>
          <div class="mp-grid-2">
            <div class="mp-field"><label class="mp-label">Prefix</label><input v-model="form.token_prefix" maxlength="5" placeholder="e.g. A-" class="mp-input" /></div>
            <div class="mp-field"><label class="mp-label">Digits</label><input v-model.number="form.token_digits" type="number" min="1" max="6" class="mp-input" /></div>
          </div>
          <p class="mp-muted" style="margin-top: 8px">Example: <b style="font-size: 16px">{{ tokenExample }}</b> · starts again from 1 every day</p>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Tax &amp; charges</div>
          <div class="mp-grid-3">
            <div class="mp-field"><label class="mp-label">Currency label</label><input v-model="form.currency" class="mp-input" /></div>
            <div class="mp-field"><label class="mp-label">Tax name</label><input v-model="form.tax_label" placeholder="GST / PRA" class="mp-input" /></div>
            <div class="mp-field"><label class="mp-label">Tax %</label><input v-model.number="form.tax_percent" type="number" min="0" max="100" step="any" class="mp-input" /></div>
            <div class="mp-field"><label class="mp-label">Service charge % (dine-in)</label><input v-model.number="form.service_charge_percent" type="number" min="0" max="100" step="any" class="mp-input" /></div>
            <div class="mp-field"><label class="mp-label">Delivery fee</label><input v-model.number="form.delivery_fee" type="number" min="0" step="any" class="mp-input" /></div>
            <div class="mp-field"><label class="mp-label">Max discount % per bill</label><input v-model.number="form.max_discount_percent" type="number" min="0" max="100" class="mp-input" /></div>
          </div>
        </div>
      </div>

      <!-- ============ ORDERS & TABLES ============ -->
      <div v-if="tab === 'orders'" class="mp-grid-2">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Order types</div>
          <div v-for="t in form.order_types" :key="t.key" class="mp-toolbar" style="margin-bottom: 6px">
            <input v-model="t.active" type="checkbox" />
            <input v-model="t.label" class="mp-input" style="flex: 1" />
            <span class="mp-muted" style="width: 70px">{{ t.key }}</span>
          </div>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Tables <span class="mp-muted">({{ parsedTables.length }})</span></div>
          <div class="mp-toolbar" style="margin-bottom: 8px">
            <input v-model="newTable" class="mp-input" placeholder="Table name (e.g. T11, Family 1)" @keyup.enter="addTable" />
            <button class="mp-btn mp-btn-light" @click="addTable">Add</button>
            <button class="mp-btn mp-btn-ghost" @click="addTables(5)">+5 tables</button>
          </div>
          <div style="display: flex; flex-wrap: wrap; gap: 6px">
            <span v-for="(t, i) in tables" :key="t + i" class="chip">{{ t }} <button @click="tables.splice(i, 1)">✕</button></span>
          </div>
        </div>
      </div>

      <!-- ============ PAYMENTS ============ -->
      <div v-if="tab === 'payments'" class="mp-grid-2">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Payment methods</div>
          <table style="width: 100%; font-size: 12px">
            <thead><tr class="mp-muted"><th style="text-align: left">On</th><th style="text-align: left">Label</th><th>Reference required</th><th></th></tr></thead>
            <tbody>
              <tr v-for="(m, i) in form.payment_methods" :key="i">
                <td><input v-model="m.active" type="checkbox" /></td>
                <td><input v-model="m.label" class="mp-input" style="width: 100%" /></td>
                <td style="text-align: center"><input v-model="m.requires_reference" type="checkbox" :disabled="m.key === 'cash'" /></td>
                <td style="text-align: right"><button v-if="m.key !== 'cash'" class="mp-act mp-act-delete" @click="form.payment_methods.splice(i, 1)">✕</button></td>
              </tr>
            </tbody>
          </table>
          <div class="mp-toolbar" style="margin-top: 8px">
            <input v-model="newMethod" class="mp-input" style="flex: 1" placeholder="Add method (e.g. NayaPay)" @keyup.enter="addMethod" />
            <button class="mp-btn mp-btn-light" @click="addMethod">Add</button>
          </div>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Udhaar &amp; QR text</div>
          <label class="mp-muted" style="display: block; margin-bottom: 10px"><input v-model="form.allow_credit" type="checkbox" /> Allow Udhaar (put a bill on a customer's khata)</label>
          <div class="mp-field">
            <label class="mp-label">Text printed on unpaid bills (e.g. your Raast ID / account)</label>
            <input v-model="form.payment_qr_text" placeholder="Raast ID: 03xx-xxxxxxx · Jan Kabab" class="mp-input" />
          </div>
        </div>
      </div>

      <!-- ============ PRINTING ============ -->
      <div v-if="tab === 'printing'" class="mp-grid-2">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Copies &amp; paper</div>
          <div class="mp-grid-2">
            <div class="mp-field"><label class="mp-label">Bill copies</label><select v-model.number="form.receipt_copies" class="mp-select"><option v-for="n in [0, 1, 2, 3]" :key="n" :value="n">{{ n }}</option></select></div>
            <div class="mp-field"><label class="mp-label">KOT copies</label><select v-model.number="form.kot_copies" class="mp-select"><option v-for="n in [0, 1, 2, 3]" :key="n" :value="n">{{ n }}</option></select></div>
            <div class="mp-field"><label class="mp-label">Paper width</label><select v-model.number="form.paper_width_mm" class="mp-select"><option :value="80">80 mm</option><option :value="58">58 mm</option></select></div>
            <div class="mp-field">
              <label class="mp-label">Bill language</label>
              <select v-model="form.receipt_language" class="mp-select"><option value="en">English</option><option value="ur">Urdu</option><option value="both">English + Urdu</option></select>
            </div>
          </div>
          <div style="margin-top: 10px; display: grid; gap: 6px" class="mp-muted">
            <label><input v-model="form.cashier_can_change_copies" type="checkbox" /> Cashier can change copies on each order</label>
            <label><input v-model="form.auto_print_kot" type="checkbox" /> Print KOT automatically when an order is sent</label>
            <label><input v-model="form.auto_print_receipt" type="checkbox" /> Print bill automatically after payment</label>
          </div>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Bill text</div>
          <label class="mp-muted" style="display: block; margin-bottom: 8px"><input v-model="form.show_logo_on_receipt" type="checkbox" /> Show shop logo on bill</label>
          <div class="mp-field" style="margin-bottom: 8px"><label class="mp-label">Header line</label><input v-model="form.receipt_header" placeholder="e.g. Branch 2, Shahkas Khyber" class="mp-input" /></div>
          <div class="mp-field"><label class="mp-label">Footer</label><input v-model="form.receipt_footer" class="mp-input" /></div>
        </div>
      </div>

      <!-- ============ STOCK ============ -->
      <div v-if="tab === 'stock'" class="mp-grid-2">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Inventory</div>
          <label class="mp-muted"><input v-model="form.deduct_stock_on_sale" type="checkbox" /> Deduct recipe ingredients from stock when a bill is paid</label>
          <p class="mp-muted" style="margin-top: 8px">Set recipes in Menu &amp; Items › Recipe. Cancelling a bill puts the stock back.</p>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import { restaurantApi, apiError, type RestaurantSettings, type RestaurantOrder } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printReceipt } from '@/utils/restaurantPrint';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, shop, loadSettings, logoUrl } = useRestaurant();

const tabs = [
  { key: 'billing', label: 'Billing & tokens', icon: 'fa-solid fa-receipt' },
  { key: 'orders', label: 'Order types & tables', icon: 'fa-solid fa-chair' },
  { key: 'payments', label: 'Payments', icon: 'fa-solid fa-wallet' },
  { key: 'printing', label: 'Printing', icon: 'fa-solid fa-print' },
  { key: 'stock', label: 'Stock', icon: 'fa-solid fa-boxes-stacked' },
];
const tab = ref('billing');
const form = ref<RestaurantSettings | null>(null);
const tables = ref<string[]>([]);
const newTable = ref('');
const newMethod = ref('');
const saving = ref(false);

const parsedTables = computed(() => tables.value.map((t) => t.trim()).filter(Boolean));
const tokenExample = computed(() => (form.value?.token_prefix || '') + '7'.padStart(form.value?.token_digits || 3, '0'));

function fillForm() {
  if (!settings.value) return;
  form.value = JSON.parse(JSON.stringify(settings.value));
  tables.value = [...(settings.value.tables || [])];
}

function addTable() {
  const t = newTable.value.trim();
  if (!t) return;
  if (tables.value.includes(t)) return showToast('That table already exists', 'warning');
  tables.value.push(t);
  newTable.value = '';
}
function addTables(n: number) {
  let i = tables.value.length + 1;
  let added = 0;
  while (added < n) {
    const name = `T${i++}`;
    if (!tables.value.includes(name)) {
      tables.value.push(name);
      added++;
    }
  }
}

function addMethod() {
  const label = newMethod.value.trim();
  if (!label || !form.value) return;
  const key = label.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
  if (!key || form.value.payment_methods.some((m) => m.key === key)) {
    showToast('That payment method already exists', 'warning');
    return;
  }
  form.value.payment_methods.push({ key, label, active: true, requires_reference: true });
  newMethod.value = '';
}

async function save() {
  if (!form.value) return;
  saving.value = true;
  try {
    const res = await restaurantApi.saveSettings({ ...form.value, tables: parsedTables.value });
    settings.value = res.data.data.settings;
    fillForm();
    showToast('Settings saved', 'success');
  } catch (e) {
    showToast(apiError(e, 'Could not save settings'), 'error');
  } finally {
    saving.value = false;
  }
}

function testPrint() {
  if (!form.value || !shop.value) return;
  const tax = Math.round(1500 * form.value.tax_percent) / 100;
  const sample = {
    id: 0, order_no: 'RO-SAMPLE-0007', business_date: '', token_no: 7,
    token_label: tokenExample.value, order_type: 'dine_in', table_label: parsedTables.value[0] || 'T1',
    status: 'paid', kitchen_status: 'pending', subtotal: 1500, discount_amount: 0,
    service_charge_percent: 0, service_charge_amount: 0, tax_percent: form.value.tax_percent,
    tax_amount: tax, delivery_fee: 0, total: 1500 + tax, paid_amount: 1500 + tax, change_amount: 0,
    payment_method: 'cash', receipt_print_count: 0, kot_print_count: 0, created_at: new Date().toISOString(),
    items: [
      { menu_item_id: null, name: 'Chicken Tikka', name_ur: 'چکن تکہ', unit_price: 450, quantity: 2, line_total: 900 },
      { menu_item_id: null, name: 'Naan', name_ur: 'نان', unit_price: 50, quantity: 4, line_total: 200, notes: 'Extra crispy' },
      { menu_item_id: null, name: 'Soft Drink', name_ur: null, unit_price: 200, quantity: 2, line_total: 400 },
    ],
    user: { id: 0, name: 'Sample cashier' },
  } as unknown as RestaurantOrder;
  printReceipt(sample, form.value, shop.value, 1, false, logoUrl());
}

onMounted(async () => {
  try {
    await loadSettings(true);
    fillForm();
  } catch (e) {
    showToast(apiError(e, 'Could not load settings'), 'error');
  }
});
</script>

<style scoped>
.chip { display: inline-flex; align-items: center; gap: 4px; padding: 3px 4px 3px 10px; border-radius: 999px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #065f46; font-size: 12px; font-weight: 600; }
.chip button { border: none; background: transparent; color: #9ca3af; cursor: pointer; font-size: 10px; padding: 0 4px; }
.chip button:hover { color: #dc2626; }
</style>
