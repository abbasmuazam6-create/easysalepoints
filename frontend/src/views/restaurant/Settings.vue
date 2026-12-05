<template>
  <div class="p-4 space-y-4 max-w-5xl">
    <div v-if="!form" class="text-center text-gray-400 py-16">Loading...</div>

    <template v-else>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Tokens & money -->
        <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
          <h3 class="font-semibold">Tokens &amp; charges</h3>
          <div class="grid grid-cols-2 gap-3 text-sm">
            <label>Token prefix
              <input v-model="form.token_prefix" maxlength="5" placeholder="e.g. A-" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label>Token digits
              <input v-model.number="form.token_digits" type="number" min="1" max="6" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <div class="col-span-2 text-xs text-gray-500">Example token: <b>{{ tokenExample }}</b> · resets to 1 every day</div>
            <label>Currency label
              <input v-model="form.currency" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label>Tax name
              <input v-model="form.tax_label" placeholder="GST / PRA" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label>Tax %
              <input v-model.number="form.tax_percent" type="number" min="0" max="100" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label>Service charge % (dine-in)
              <input v-model.number="form.service_charge_percent" type="number" min="0" max="100" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label>Delivery fee
              <input v-model.number="form.delivery_fee" type="number" min="0" step="any" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label>Max discount % per bill
              <input v-model.number="form.max_discount_percent" type="number" min="0" max="100" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
          </div>
        </div>

        <!-- Order types & tables -->
        <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
          <h3 class="font-semibold">Order types &amp; tables</h3>
          <div class="space-y-2">
            <div v-for="t in form.order_types" :key="t.key" class="flex items-center gap-2 text-sm">
              <input v-model="t.active" type="checkbox" />
              <input v-model="t.label" class="flex-1 px-2 py-1 border border-gray-200 rounded" />
              <span class="text-xs text-gray-400 w-16">{{ t.key }}</span>
            </div>
          </div>
          <label class="block text-sm">Tables (one per line or comma separated)
            <textarea v-model="tablesText" rows="4" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg font-mono text-xs"></textarea>
          </label>
          <div class="text-xs text-gray-500">{{ parsedTables.length }} tables</div>
        </div>

        <!-- Payment methods -->
        <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
          <h3 class="font-semibold">Payment methods</h3>
          <table class="w-full text-sm">
            <thead class="text-xs text-gray-500"><tr><th class="text-left">On</th><th class="text-left">Label</th><th class="text-center">Ref. required</th><th></th></tr></thead>
            <tbody>
              <tr v-for="(m, i) in form.payment_methods" :key="i">
                <td><input v-model="m.active" type="checkbox" /></td>
                <td><input v-model="m.label" class="w-full px-2 py-1 border border-gray-200 rounded" /></td>
                <td class="text-center"><input v-model="m.requires_reference" type="checkbox" :disabled="m.key === 'cash'" /></td>
                <td class="text-right"><button v-if="!['cash'].includes(m.key)" class="text-xs text-red-500" @click="form.payment_methods.splice(i, 1)"><i class="fa-solid fa-trash"></i></button></td>
              </tr>
            </tbody>
          </table>
          <div class="flex gap-2">
            <input v-model="newMethod" placeholder="Add method (e.g. NayaPay)" class="flex-1 px-3 py-2 border border-gray-200 rounded-lg text-sm" @keyup.enter="addMethod" />
            <button class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @click="addMethod">Add</button>
          </div>
          <label class="flex items-center gap-2 text-sm"><input v-model="form.deduct_stock_on_sale" type="checkbox" /> Deduct recipe ingredients from stock when a bill is paid</label>
          <label class="flex items-center gap-2 text-sm"><input v-model="form.allow_credit" type="checkbox" /> Allow Udhaar (put a bill on a customer's khata)</label>
          <label class="block text-sm">Text printed on unpaid bills (e.g. your Raast ID / account)
            <input v-model="form.payment_qr_text" placeholder="Raast ID: 03xx-xxxxxxx · Jan Kabab" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
          </label>
        </div>

        <!-- Printing -->
        <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
          <h3 class="font-semibold">Printing</h3>
          <div class="grid grid-cols-2 gap-3 text-sm">
            <label>Bill copies
              <select v-model.number="form.receipt_copies" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg"><option v-for="n in [0,1,2,3]" :key="n" :value="n">{{ n }}</option></select>
            </label>
            <label>KOT copies
              <select v-model.number="form.kot_copies" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg"><option v-for="n in [0,1,2,3]" :key="n" :value="n">{{ n }}</option></select>
            </label>
            <label>Paper width
              <select v-model.number="form.paper_width_mm" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg"><option :value="80">80 mm</option><option :value="58">58 mm</option></select>
            </label>
            <label>Bill language
              <select v-model="form.receipt_language" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg">
                <option value="en">English</option><option value="ur">Urdu</option><option value="both">English + Urdu</option>
              </select>
            </label>
            <label class="col-span-2 flex items-center gap-2"><input v-model="form.cashier_can_change_copies" type="checkbox" /> Cashier can change number of copies on each order</label>
            <label class="col-span-2 flex items-center gap-2"><input v-model="form.auto_print_kot" type="checkbox" /> Print KOT automatically when an order is sent</label>
            <label class="col-span-2 flex items-center gap-2"><input v-model="form.auto_print_receipt" type="checkbox" /> Print bill automatically after payment</label>
            <label class="col-span-2 flex items-center gap-2"><input v-model="form.show_logo_on_receipt" type="checkbox" /> Show shop logo on bill</label>
            <label class="col-span-2">Bill header line
              <input v-model="form.receipt_header" placeholder="e.g. Branch 2, Shahkas Khyber" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <label class="col-span-2">Bill footer
              <input v-model="form.receipt_footer" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
          </div>
          <button class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @click="testPrint"><i class="fa-solid fa-print mr-1"></i>Test print (sample bill)</button>
        </div>
      </div>

      <div class="sticky bottom-0 bg-gray-50/90 backdrop-blur py-3 flex justify-end">
        <button class="px-6 py-2.5 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700 disabled:opacity-40" :disabled="saving" @click="save">
          <i class="fa-solid fa-floppy-disk mr-1"></i>Save settings
        </button>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { restaurantApi, apiError, type RestaurantSettings, type RestaurantOrder } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printReceipt } from '@/utils/restaurantPrint';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, shop, loadSettings, logoUrl } = useRestaurant();

const form = ref<RestaurantSettings | null>(null);
const tablesText = ref('');
const newMethod = ref('');
const saving = ref(false);

const parsedTables = computed(() => tablesText.value.split(/[\n,]/).map((t) => t.trim()).filter(Boolean));
const tokenExample = computed(() => (form.value?.token_prefix || '') + '7'.padStart(form.value?.token_digits || 3, '0'));

function fillForm() {
  if (!settings.value) return;
  form.value = JSON.parse(JSON.stringify(settings.value));
  tablesText.value = (settings.value.tables || []).join('\n');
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
  const sample = {
    id: 0, order_no: 'RO-SAMPLE-0007', business_date: '', token_no: 7,
    token_label: tokenExample.value, order_type: 'dine_in', table_label: parsedTables.value[0] || 'T1',
    status: 'paid', kitchen_status: 'pending', subtotal: 1500, discount_amount: 0,
    service_charge_percent: 0, service_charge_amount: 0, tax_percent: form.value.tax_percent,
    tax_amount: Math.round(1500 * form.value.tax_percent) / 100, delivery_fee: 0,
    total: 1500 + Math.round(1500 * form.value.tax_percent) / 100, paid_amount: 0, change_amount: 0,
    payment_method: 'cash', receipt_print_count: 0, kot_print_count: 0, created_at: new Date().toISOString(),
    items: [
      { menu_item_id: null, name: 'Chicken Tikka', name_ur: 'چکن تکہ', unit_price: 450, quantity: 2, line_total: 900 },
      { menu_item_id: null, name: 'Naan', name_ur: 'نان', unit_price: 50, quantity: 4, line_total: 200, notes: 'Extra crispy' },
      { menu_item_id: null, name: 'Soft Drink', name_ur: null, unit_price: 200, quantity: 2, line_total: 400 },
    ],
    user: { id: 0, name: 'Sample cashier' },
  } as unknown as RestaurantOrder;
  sample.paid_amount = sample.total;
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
