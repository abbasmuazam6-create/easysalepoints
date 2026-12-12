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
          <div class="mp-card-title">Kitchen flow</div>
          <label class="flow-switch">
            <input v-model="form.kitchen_flow" type="checkbox" />
            <span>
              <b>Use the kitchen screen</b> (send → ready → served)
              <span class="mp-muted" style="display: block; font-size: 12px; margin-top: 2px">
                Turn <b>off</b> for a busy counter: orders only print the KOT and bill, and are saved as ready and served at once.
                Running (unpaid) table orders still work.
              </span>
            </span>
          </label>
        </div>
        <!-- Kitchen stations: separate KOT and token for e.g. the fish counter -->
        <div class="mp-card mp-card-pad" style="grid-column: 1 / -1">
          <div class="mp-card-title" style="justify-content: space-between">
            <span>Kitchen stations (separate KOT &amp; token)</span>
            <button class="mp-btn mp-btn-light" @click="addStation"><i class="fa-solid fa-plus"></i> Add station</button>
          </div>
          <p class="mp-muted" style="margin: 0 0 10px">
            Items of a station print on <b>their own KOT with their own token</b> (e.g. Fish counter F-001). Everything else goes to the main kitchen.
            The bill lists every token.
          </p>
          <div class="mp-field" style="max-width: 320px"><label class="mp-label">Main kitchen name</label><input v-model="form.main_kitchen_name" class="mp-input" placeholder="Kitchen" /></div>
          <div v-for="(st, i) in form.kitchen_stations || []" :key="i" class="station">
            <div class="station-head">
              <input v-model="st.name" class="mp-input" placeholder="Station name, e.g. Fish counter" style="flex: 1" />
              <input v-model="st.token_prefix" class="mp-input" placeholder="Token letter" maxlength="4" style="width: 110px" title="Token letter, e.g. F gives F-001" />
              <label class="mp-muted" style="white-space: nowrap"><input v-model="st.active" type="checkbox" /> Active</label>
              <button class="mp-btn mp-btn-ghost" title="Remove station" @click="form.kitchen_stations!.splice(i, 1)"><i class="fa-solid fa-trash"></i></button>
            </div>
            <div class="mp-label" style="margin-top: 8px">Categories (all their items)</div>
            <div class="chips">
              <button v-for="c in menuCategories" :key="c.id" type="button" class="chip" :class="{ on: st.category_ids.includes(c.id) }" @click="toggleId(st.category_ids, c.id)">{{ c.name }}</button>
              <span v-if="!menuCategories.length" class="mp-muted">No categories yet</span>
            </div>
            <div class="mp-label" style="margin-top: 8px">Single items</div>
            <div class="chips">
              <span v-for="id in st.item_ids" :key="id" class="chip on">{{ itemName(id) }} <button type="button" @click="toggleId(st.item_ids, id)">×</button></span>
              <select class="mp-select" style="width: 220px" @change="addItem(st, $event)">
                <option value="">+ Add item…</option>
                <option v-for="it in menuItems" :key="it.id" :value="it.id" :disabled="st.item_ids.includes(it.id)">{{ it.name }}</option>
              </select>
            </div>
          </div>
          <p v-if="!(form.kitchen_stations || []).length" class="mp-muted">No extra stations. Click “Add station” to create one (e.g. Fish counter).</p>
        </div>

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
              <label class="mp-label">Bill length</label>
              <select v-model="form.receipt_fit" class="mp-select">
                <option value="exact">Exact length (app sets it)</option>
                <option value="printer">Let the printer decide (roll paper)</option>
              </select>
            </div>
            <div class="mp-field">
              <label class="mp-label">Print width</label>
              <select v-model.number="form.receipt_print_width_mm" class="mp-select">
                <option :value="0">Automatic ({{ (form.paper_width_mm || 80) === 58 ? 48 : 72 }} mm)</option>
                <option v-for="w in printWidths" :key="w" :value="w">{{ w }} mm{{ w === 72 ? ' (80 mm paper)' : w === 48 ? ' (58 mm paper)' : '' }}</option>
              </select>
            </div>
            <div class="mp-field">
              <label class="mp-label">Move bill left / right</label>
              <select v-model.number="form.receipt_offset_mm" class="mp-select">
                <option v-for="o in offsets" :key="o" :value="o">{{ o === 0 ? 'Centre (no move)' : o < 0 ? `${-o} mm to the left` : `${o} mm to the right` }}</option>
              </select>
            </div>
            <div class="mp-field">
              <label class="mp-label">Bill language</label>
              <select v-model="form.receipt_language" class="mp-select"><option value="en">English</option><option value="ur">Urdu</option><option value="both">English + Urdu</option></select>
            </div>
          </div>
          <div style="margin-top: 10px; display: grid; gap: 6px" class="mp-muted">
            <label><input v-model="form.cashier_can_change_copies" type="checkbox" /> Cashier can change copies on each order</label>
            <label><input v-model="form.auto_print_kot" type="checkbox" /> Print KOT automatically when an order is sent</label>
            <label><input v-model="form.auto_print_receipt" type="checkbox" /> Print bill automatically after payment</label>
            <label><input v-model="form.show_duplicate_on_reprint" type="checkbox" /> Print “DUPLICATE COPY” on reprinted bills</label>
          </div>
          <p class="mp-muted" style="margin-top: 8px; font-size: 12px">
            <b>Blank paper after the bill, or bill printed too small?</b> Choose <b>“Let the printer decide”</b>, then in the print window set
            <b>Paper size</b> to the printer's roll size (e.g. <b>80 x 3276 mm</b>), <b>Margins: None</b>, <b>Scale: Default</b>.
            <b>One side of the bill cut off?</b> Use <b>Move bill left / right</b>: if the right side is cut, move it a few mm to the left (and the other way round). Press <b>Test print</b> after each change.
            <b>Both sides cut off?</b> Choose a smaller <b>Print width</b> (try 70, then 68 mm).
          </p>
          <details class="mp-muted" style="margin-top: 8px; font-size: 12px">
            <summary style="cursor: pointer; font-weight: 700; color: #1d4ed8">Print straight to the printer, without the print window</summary>
            <ol style="margin: 6px 0 0 18px; display: grid; gap: 3px">
              <li>In Windows <b>Printers &amp; scanners</b>, set the receipt printer as the <b>default printer</b> (turn off “Let Windows manage my default printer”).</li>
              <li>In the printer's <b>Printing preferences</b>: paper <b>80 x 3276 mm</b> (or the roll size), Paper type <b>Receipt</b>, cut <b>Partial cut</b>.</li>
              <li>Close Microsoft Edge fully. Right-click the Edge shortcut on the desktop → <b>Properties</b>.</li>
              <li>In <b>Target</b>, after <code>msedge.exe"</code>, add a space and <code>--kiosk-printing</code>, then OK. Always open the app from this shortcut.</li>
              <li>Press <b>Test print</b> above. It should print at once. If the sides are cut, choose a smaller <b>Print width</b> here (70 or 68 mm); the browser's scale setting is not used in this mode.</li>
            </ol>
            <p style="margin-top: 4px">To get the print window back, remove <code>--kiosk-printing</code> from the shortcut. This works the same for Google Chrome.</p>
          </details>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title">Bill text</div>
          <label class="mp-muted" style="display: block; margin-bottom: 8px"><input v-model="form.show_logo_on_receipt" type="checkbox" /> Show shop logo on bill</label>
          <div class="mp-field" style="margin-bottom: 8px"><label class="mp-label">Header line</label><input v-model="form.receipt_header" placeholder="e.g. Branch 2, Shahkas Khyber" class="mp-input" /></div>
          <div class="mp-field"><label class="mp-label">Footer</label><input v-model="form.receipt_footer" class="mp-input" /></div>
        </div>

        <!-- Bill & KOT design, with live previews -->
        <div class="mp-card mp-card-pad" style="grid-column: 1 / -1">
          <div class="mp-card-title" style="justify-content: space-between">
            <span>Bill &amp; kitchen ticket design</span>
            <div class="mp-tabs">
              <button class="mp-tab" :class="{ active: previewKind === 'bill' }" @click="previewKind = 'bill'">Bill</button>
              <button class="mp-tab" :class="{ active: previewKind === 'kot' }" @click="previewKind = 'kot'">Kitchen ticket</button>
            </div>
          </div>
          <p class="mp-muted" style="margin: 0 0 10px">Click a design to use it. The preview updates as you change the settings above; paper is cut right after the last line.</p>
          <div class="design-grid">
            <button v-for="d in designs" :key="d.key" type="button" class="design" :class="{ on: (form.receipt_style || 'bold') === d.key }" @click="form.receipt_style = d.key">
              <div class="design-head">
                <span class="design-radio"><span></span></span>
                <div><div class="design-name">{{ d.name }}</div><div class="design-desc">{{ d.desc }}</div></div>
                <span v-if="(form.receipt_style || 'bold') === d.key" class="mp-badge mp-badge-green" style="margin-left: auto">Selected</span>
              </div>
              <TicketPreview :html="previewHtml(d.key)" :width-mm="form.paper_width_mm || 80" />
            </button>
          </div>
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
import { restaurantApi, apiError, type RestaurantSettings } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printReceipt, printKot, previewDocument, sampleOrder } from '@/utils/restaurantPrint';
import TicketPreview from '@/components/restaurant/TicketPreview.vue';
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

const previewKind = ref<'bill' | 'kot'>('bill');
const offsets = Array.from({ length: 25 }, (_, i) => i - 12); // -12 .. 12 mm

// Kitchen stations
const menuCategories = ref<{ id: number; name: string }[]>([]);
const menuItems = ref<{ id: number; name: string }[]>([]);
const itemName = (id: number) => menuItems.value.find((m) => m.id === id)?.name || '#' + id;
function toggleId(list: number[], id: number) {
  const i = list.indexOf(id);
  if (i >= 0) list.splice(i, 1);
  else list.push(id);
}
function addItem(st: { item_ids: number[] }, e: Event) {
  const el = e.target as HTMLSelectElement;
  const id = Number(el.value);
  if (id && !st.item_ids.includes(id)) st.item_ids.push(id);
  el.value = '';
}
function addStation() {
  if (!form.value) return;
  if (!form.value.kitchen_stations) form.value.kitchen_stations = [];
  form.value.kitchen_stations.push({ key: '', name: '', token_prefix: '', category_ids: [], item_ids: [], active: true });
}
async function loadMenuForStations() {
  try {
    const [c, i] = await Promise.all([restaurantApi.getCategories(), restaurantApi.getItems({ per_page: 1000 })]);
    const cd = c.data?.data; const id = i.data?.data;
    menuCategories.value = (Array.isArray(cd) ? cd : cd?.data || []).map((x: any) => ({ id: x.id, name: x.name }));
    menuItems.value = (Array.isArray(id) ? id : id?.data || []).map((x: any) => ({ id: x.id, name: x.name }));
  } catch {
    /* the editor still works with what is saved */
  }
}
// Narrower print width when the printer cuts the sides of the bill
const printWidths = [72, 70, 68, 66, 64, 60, 56, 52, 48, 46];
const designs = [
  { key: 'bold' as const, name: 'Bold', desc: 'Black heading bands and total bar. Very clear, uses more ink/paper heat.' },
  { key: 'light' as const, name: 'Light', desc: 'Same layout with outlines instead of black blocks. Uses less ink, printer head lasts longer.' },
];
function previewHtml(style: 'bold' | 'light') {
  if (!form.value || !shop.value) return '';
  return previewDocument(previewKind.value, form.value, shop.value, style, logoUrl());
}

function testPrint() {
  if (!form.value || !shop.value) return;
  const sample = sampleOrder(form.value, { token: tokenExample.value, table: parsedTables.value[0] || 'Table 1', addOn: previewKind.value === 'kot' });
  if (previewKind.value === 'kot') printKot(sample, form.value, 1, false);
  else printReceipt(sample, form.value, shop.value, 1, false, logoUrl());
}

onMounted(async () => {
  loadMenuForStations();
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

.station { border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px; margin-bottom: 10px; background: #fafafa; }
.station-head { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.chip { padding: 3px 10px; border: 1px solid #d1d5db; border-radius: 999px; font-size: 12px; background: #fff; cursor: pointer; }
.chip.on { background: #ecfdf5; border-color: #10b981; color: #065f46; }
.chip button { margin-left: 4px; color: #6b7280; }
.flow-switch { display: flex; gap: 10px; align-items: flex-start; cursor: pointer; font-size: 13px; }
.flow-switch input { width: 18px; height: 18px; margin-top: 2px; accent-color: #059669; }
.design-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 12px; }
.design { display: flex; flex-direction: column; gap: 10px; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; background: #f8fafc; cursor: pointer; text-align: left; transition: border-color .15s, background .15s; }
.design:hover { border-color: #a7f3d0; }
.design.on { border-color: #059669; background: #f0fdf4; }
.design-head { display: flex; align-items: flex-start; gap: 10px; width: 100%; }
.design-radio { width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px; border-radius: 999px; border: 2px solid #94a3b8; display: inline-flex; align-items: center; justify-content: center; }
.design.on .design-radio { border-color: #059669; }
.design.on .design-radio span { width: 8px; height: 8px; border-radius: 999px; background: #059669; }
.design-name { font-size: 14px; font-weight: 800; color: #111827; }
.design-desc { font-size: 12px; color: #64748b; margin-top: 1px; }
</style>
