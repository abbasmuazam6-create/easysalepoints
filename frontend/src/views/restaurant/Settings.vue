<template>
  <div class="st-page">
    <div v-if="!form" class="st-loading">Loading settings…</div>

    <div v-else class="st-wrap">
      <!-- Sections -->
      <nav class="st-nav">
        <h1>Settings</h1>
        <p>{{ shop?.name || 'Restaurant' }}</p>
        <button
          v-for="s in sections"
          :key="s.key"
          type="button"
          class="st-sec"
          :class="{ on: tab === s.key }"
          @click="tab = s.key"
        >
          <span class="st-sec-ic"><font-awesome-icon :icon="s.icon" /></span>
          <span><b>{{ s.label }}</b><small>{{ s.desc }}</small></span>
        </button>
      </nav>

      <!-- Content -->
      <section class="st-main">
        <div class="st-title">
          <h2>{{ current.label }}</h2>
          <p>{{ current.intro }}</p>
        </div>

        <!-- ============ BILL & TOKEN ============ -->
        <template v-if="tab === 'billing'">
          <div class="st-card">
            <div class="st-row">
              <div class="st-l"><div class="st-t">Token prefix</div><div class="st-d">Letters before the number, e.g. <b>A-</b>. Leave empty for numbers only.</div></div>
              <input v-model="form.token_prefix" maxlength="5" placeholder="e.g. A-" class="st-in w-sm" />
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Token digits</div><div class="st-d">Example: <b class="st-eg">{{ tokenExample }}</b> · starts again from 1 every day.</div></div>
              <input v-model.number="form.token_digits" type="number" min="1" max="6" class="st-in w-xs" />
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Currency label</div><div class="st-d">Shown before amounts on screen and on bills.</div></div>
              <input v-model="form.currency" class="st-in w-sm" />
            </div>
          </div>
        </template>

        <!-- ============ TAX & CHARGES ============ -->
        <template v-if="tab === 'tax'">
          <div class="st-card">
            <div class="st-row">
              <div class="st-l"><div class="st-t">Tax name</div><div class="st-d">Printed on the bill, e.g. GST or PRA.</div></div>
              <input v-model="form.tax_label" placeholder="GST / PRA" class="st-in w-sm" />
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Tax</div><div class="st-d">Added to every bill. 0 = no tax.</div></div>
              <div class="st-unit"><input v-model.number="form.tax_percent" type="number" min="0" max="100" step="any" class="st-in w-xs" /><span>%</span></div>
            </div>
          </div>
          <div class="st-card">
            <div class="st-row">
              <div class="st-l"><div class="st-t">Service charge (dine-in)</div><div class="st-d">Added to dine-in bills only. 0 = none.</div></div>
              <div class="st-unit"><input v-model.number="form.service_charge_percent" type="number" min="0" max="100" step="any" class="st-in w-xs" /><span>%</span></div>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Delivery fee</div><div class="st-d">Added to delivery orders.</div></div>
              <div class="st-unit"><span>{{ form.currency || 'Rs' }}</span><input v-model.number="form.delivery_fee" type="number" min="0" step="any" class="st-in w-xs" /></div>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Maximum discount per bill</div><div class="st-d">The most a cashier can give off one bill.</div></div>
              <div class="st-unit"><input v-model.number="form.max_discount_percent" type="number" min="0" max="100" class="st-in w-xs" /><span>%</span></div>
            </div>
          </div>
        </template>

        <!-- ============ ORDER TYPES & TABLES ============ -->
        <template v-if="tab === 'orders'">
          <div class="st-card">
            <div class="st-head"><div><b>Order types</b><small>Turn off the ones you don't use. You can rename them.</small></div></div>
            <div v-for="t in form.order_types" :key="t.key" class="st-row">
              <label class="sw"><input v-model="t.active" type="checkbox" /><i></i></label>
              <input v-model="t.label" class="st-in" style="flex: 1; max-width: 320px" />
              <span class="st-d" style="margin-left: auto">{{ t.active ? 'Shown on the POS' : 'Hidden' }}</span>
            </div>
          </div>
          <div class="st-card">
            <div class="st-head"><div><b>Tables</b><small>{{ parsedTables.length }} table(s) for dine-in orders.</small></div></div>
            <div class="st-body">
              <div class="st-inline">
                <input v-model="newTable" class="st-in" style="width: 240px" placeholder="Table name, e.g. T11 or Family 1" @keyup.enter="addTable" />
                <button type="button" class="st-btn green" @click="addTable"><font-awesome-icon icon="fa-solid fa-plus" /> Add</button>
                <button type="button" class="st-btn" @click="addTables(5)">Add 5 more (T{{ tables.length + 1 }}…)</button>
              </div>
              <div class="st-chips" style="margin-top: 10px">
                <span v-for="(t, i) in tables" :key="t + i" class="st-ichip">{{ t }} <button type="button" title="Remove" @click="tables.splice(i, 1)">×</button></span>
                <span v-if="!tables.length" class="st-d">No tables yet.</span>
              </div>
            </div>
          </div>
        </template>

        <!-- ============ KITCHEN ============ -->
        <template v-if="tab === 'kitchen'">
          <div class="st-card">
            <div class="st-row">
              <div class="st-l"><div class="st-t">Use the kitchen screen</div><div class="st-d">Orders go send → ready → served. Turn <b>off</b> for a busy counter: only the KOT and bill print, and orders are saved as served. Running (unpaid) table orders still work.</div></div>
              <label class="sw"><input v-model="form.kitchen_flow" type="checkbox" /><i></i></label>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Main kitchen name</div><div class="st-d">Printed on the KOT of every item that has no station.</div></div>
              <input v-model="form.main_kitchen_name" class="st-in w-md" placeholder="Kitchen" />
            </div>
          </div>

          <div class="st-card">
            <div class="st-head">
              <div><b>Kitchen stations</b><small>Items of a station print on their own KOT with their own token (e.g. Fish counter F-001). The bill lists every token.</small></div>
              <button type="button" class="st-btn green" @click="addStation"><font-awesome-icon icon="fa-solid fa-plus" /> Add station</button>
            </div>
            <div class="st-body">
              <div v-for="(st, i) in form.kitchen_stations || []" :key="i" class="st-station">
                <div class="st-station-top">
                  <div><div class="st-lab">Station name</div><input v-model="st.name" class="st-in" placeholder="e.g. Fish counter" /></div>
                  <div>
                    <div class="st-lab">Token prefix</div>
                    <input v-model="st.token_prefix" class="st-in" placeholder="e.g. F" maxlength="4" />
                    <div class="st-hint">Token example: {{ (st.token_prefix || (st.name || 'S').charAt(0)).toUpperCase().replace(/-$/, '') }}-012</div>
                  </div>
                  <div><div class="st-lab">Active</div><label class="sw" style="margin-top: 5px"><input v-model="st.active" type="checkbox" /><i></i></label></div>
                  <div><div class="st-lab">&nbsp;</div><button type="button" class="st-btn danger" title="Remove station" @click="form.kitchen_stations!.splice(i, 1)"><font-awesome-icon icon="fa-solid fa-trash" /></button></div>
                </div>
                <div class="st-lab" style="margin-top: 12px">Whole categories</div>
                <div class="st-chips">
                  <button v-for="c in menuCategories" :key="c.id" type="button" class="st-chip" :class="{ on: st.category_ids.includes(c.id) }" @click="toggleId(st.category_ids, c.id)">
                    <font-awesome-icon v-if="st.category_ids.includes(c.id)" icon="fa-solid fa-check" /> {{ c.name }}
                  </button>
                  <span v-if="!menuCategories.length" class="st-d">No categories yet</span>
                </div>
                <div class="st-lab" style="margin-top: 12px">Single items</div>
                <div class="st-chips">
                  <span v-for="id in st.item_ids" :key="id" class="st-ichip">{{ itemName(id) }} <button type="button" title="Remove" @click="toggleId(st.item_ids, id)">×</button></span>
                  <select class="st-in st-add" @change="addItem(st, $event)">
                    <option value="">+ Add item…</option>
                    <option v-for="it in menuItems" :key="it.id" :value="it.id" :disabled="st.item_ids.includes(it.id)">{{ it.name }}</option>
                  </select>
                </div>
              </div>
              <p v-if="!(form.kitchen_stations || []).length" class="st-d">No extra stations. Everything goes to the main kitchen. Use “Add station” for e.g. a fish counter.</p>
            </div>
          </div>
        </template>

        <!-- ============ PAYMENTS & UDHAAR ============ -->
        <template v-if="tab === 'payments'">
          <div class="st-card">
            <div class="st-head"><div><b>Payment methods</b><small>Shown in the pay window. Turn on “Reference” to make the cashier enter the transaction ID.</small></div></div>
            <table class="st-table">
              <thead><tr><th style="width: 60px">On</th><th>Name</th><th style="width: 110px; text-align: center">Reference</th><th style="width: 50px"></th></tr></thead>
              <tbody>
                <tr v-for="(m, i) in form.payment_methods" :key="i">
                  <td><label class="sw"><input v-model="m.active" type="checkbox" /><i></i></label></td>
                  <td><input v-model="m.label" class="st-in" style="width: 100%; max-width: 320px" /></td>
                  <td style="text-align: center"><label v-if="m.key !== 'cash'" class="sw"><input v-model="m.requires_reference" type="checkbox" /><i></i></label><span v-else class="st-d">—</span></td>
                  <td style="text-align: right"><button v-if="m.key !== 'cash'" type="button" class="st-btn danger icon" title="Remove" @click="form.payment_methods.splice(i, 1)"><font-awesome-icon icon="fa-solid fa-trash" /></button></td>
                </tr>
              </tbody>
            </table>
            <div class="st-body st-inline" style="border-top: 1px solid #f1f3f5">
              <input v-model="newMethod" class="st-in" style="width: 260px" placeholder="New method, e.g. NayaPay" @keyup.enter="addMethod" />
              <button type="button" class="st-btn green" @click="addMethod"><font-awesome-icon icon="fa-solid fa-plus" /> Add method</button>
            </div>
          </div>
          <div class="st-card">
            <div class="st-row">
              <div class="st-l"><div class="st-t">Allow udhaar</div><div class="st-d">Lets the cashier put all or part of a bill on a customer's khata.</div></div>
              <label class="sw"><input v-model="form.allow_credit" type="checkbox" /><i></i></label>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Text on unpaid bills</div><div class="st-d">e.g. your Raast ID or account, so customers can pay by phone.</div></div>
              <input v-model="form.payment_qr_text" placeholder="Raast ID: 03xx-xxxxxxx · Jan Kabab" class="st-in w-lg" />
            </div>
          </div>
        </template>

        <!-- ============ PRINTING ============ -->
        <template v-if="tab === 'printing'">
          <div class="st-card">
            <div class="st-head">
              <div><b>Printer &amp; paper</b><small>Match these to your receipt printer. Press Test print after a change.</small></div>
              <button type="button" class="st-btn green" @click="testPrint"><font-awesome-icon icon="fa-solid fa-print" /> Test print</button>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Paper width</div><div class="st-d">The width of your paper roll.</div></div>
              <select v-model.number="form.paper_width_mm" class="st-in w-md"><option :value="80">80 mm</option><option :value="58">58 mm</option></select>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Bill length</div><div class="st-d">Use “Let the printer decide” if blank paper comes out after the bill.</div></div>
              <select v-model="form.receipt_fit" class="st-in w-md">
                <option value="exact">Exact length (app sets it)</option>
                <option value="printer">Let the printer decide (roll paper)</option>
              </select>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Print width</div><div class="st-d">Smaller if both sides of the bill are cut off (try 70, then 68 mm).</div></div>
              <select v-model.number="form.receipt_print_width_mm" class="st-in w-md">
                <option :value="0">Automatic ({{ (form.paper_width_mm || 80) === 58 ? 48 : 72 }} mm)</option>
                <option v-for="w in printWidths" :key="w" :value="w">{{ w }} mm{{ w === 72 ? ' (80 mm paper)' : w === 48 ? ' (58 mm paper)' : '' }}</option>
              </select>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Move bill left / right</div><div class="st-d">If one side is cut off: right side cut → move left, left side cut → move right.</div></div>
              <select v-model.number="form.receipt_offset_mm" class="st-in w-md">
                <option v-for="o in offsets" :key="o" :value="o">{{ o === 0 ? 'Centre (no move)' : o < 0 ? `${-o} mm to the left` : `${o} mm to the right` }}</option>
              </select>
            </div>
            <details class="st-help">
              <summary><font-awesome-icon icon="fa-solid fa-circle-question" /> Printing problems? (blank paper, small bill, cut sides)</summary>
              <p>
                <b>Blank paper after the bill, or bill printed too small?</b> Choose <b>“Let the printer decide”</b>, then in the print window set
                <b>Paper size</b> to the printer's roll size (e.g. <b>80 x 3276 mm</b>), <b>Margins: None</b>, <b>Scale: Default</b>.
              </p>
              <p><b>One side cut off?</b> Use <b>Move bill left / right</b>. <b>Both sides cut off?</b> Choose a smaller <b>Print width</b>.</p>
            </details>
            <details class="st-help">
              <summary><font-awesome-icon icon="fa-solid fa-bolt" /> Print straight to the printer, without the print window</summary>
              <ol>
                <li>In Windows <b>Printers &amp; scanners</b>, set the receipt printer as the <b>default printer</b> (turn off “Let Windows manage my default printer”).</li>
                <li>In the printer's <b>Printing preferences</b>: paper <b>80 x 3276 mm</b> (or the roll size), Paper type <b>Receipt</b>, cut <b>Partial cut</b>.</li>
                <li>Close Microsoft Edge fully. Right-click the Edge shortcut on the desktop → <b>Properties</b>.</li>
                <li>In <b>Target</b>, after <code>msedge.exe"</code>, add a space and <code>--kiosk-printing</code>, then OK. Always open the app from this shortcut.</li>
                <li>Press <b>Test print</b>. It should print at once. If the sides are cut, adjust <b>Print width</b> or <b>Move bill</b> here; the browser's scale setting is not used in this mode.</li>
              </ol>
              <p>To get the print window back, remove <code>--kiosk-printing</code> from the shortcut. This works the same for Google Chrome.</p>
            </details>
          </div>

          <div class="st-card">
            <div class="st-head"><div><b>What prints, and when</b></div></div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Print KOT automatically</div><div class="st-d">When an order is sent to the kitchen.</div></div>
              <label class="sw"><input v-model="form.auto_print_kot" type="checkbox" /><i></i></label>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Print bill automatically</div><div class="st-d">After payment.</div></div>
              <label class="sw"><input v-model="form.auto_print_receipt" type="checkbox" /><i></i></label>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Copies</div><div class="st-d">How many of each to print. 0 = don't print.</div></div>
              <div class="st-inline">
                <label class="st-mini">Bill <select v-model.number="form.receipt_copies" class="st-in w-xs"><option v-for="n in [0, 1, 2, 3]" :key="n" :value="n">{{ n }}</option></select></label>
                <label class="st-mini">KOT <select v-model.number="form.kot_copies" class="st-in w-xs"><option v-for="n in [0, 1, 2, 3]" :key="n" :value="n">{{ n }}</option></select></label>
              </div>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Cashier can change copies</div><div class="st-d">On each order, before printing.</div></div>
              <label class="sw"><input v-model="form.cashier_can_change_copies" type="checkbox" /><i></i></label>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">“DUPLICATE COPY” on reprints</div><div class="st-d">Stamped on a bill printed again later.</div></div>
              <label class="sw"><input v-model="form.show_duplicate_on_reprint" type="checkbox" /><i></i></label>
            </div>
          </div>

          <div class="st-card">
            <div class="st-head"><div><b>Bill content</b></div></div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Bill language</div></div>
              <select v-model="form.receipt_language" class="st-in w-md"><option value="en">English</option><option value="ur">Urdu</option><option value="both">English + Urdu</option></select>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Show shop logo</div><div class="st-d">At the top of the bill.</div></div>
              <label class="sw"><input v-model="form.show_logo_on_receipt" type="checkbox" /><i></i></label>
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Header line</div><div class="st-d">Under the shop name, e.g. the branch.</div></div>
              <input v-model="form.receipt_header" placeholder="e.g. Branch 2, Shahkas Khyber" class="st-in w-lg" />
            </div>
            <div class="st-row">
              <div class="st-l"><div class="st-t">Footer</div><div class="st-d">At the bottom, e.g. a thank-you note.</div></div>
              <input v-model="form.receipt_footer" class="st-in w-lg" />
            </div>
          </div>

          <div class="st-card">
            <div class="st-head">
              <div><b>Design</b><small>Click a design to use it. The preview follows your settings; paper is cut right after the last line.</small></div>
              <div class="st-seg">
                <button type="button" :class="{ on: previewKind === 'bill' }" @click="previewKind = 'bill'">Bill</button>
                <button type="button" :class="{ on: previewKind === 'kot' }" @click="previewKind = 'kot'">Kitchen ticket</button>
              </div>
            </div>
            <div class="st-body">
              <div class="design-grid">
                <button v-for="d in designs" :key="d.key" type="button" class="design" :class="{ on: (form.receipt_style || 'bold') === d.key }" @click="form.receipt_style = d.key">
                  <div class="design-head">
                    <span class="design-radio"><span></span></span>
                    <div><div class="design-name">{{ d.name }}</div><div class="design-desc">{{ d.desc }}</div></div>
                    <span v-if="(form.receipt_style || 'bold') === d.key" class="st-badge">Selected</span>
                  </div>
                  <TicketPreview :html="previewHtml(d.key)" :width-mm="form.paper_width_mm || 80" />
                </button>
              </div>
            </div>
          </div>
        </template>

        <!-- ============ STOCK ============ -->
        <template v-if="tab === 'stock'">
          <div class="st-card">
            <div class="st-row">
              <div class="st-l"><div class="st-t">Deduct recipe ingredients</div><div class="st-d">When a bill is paid, its items' ingredients come off stock. Set recipes in Menu &amp; Items › Recipe. Cancelling a bill puts the stock back.</div></div>
              <label class="sw"><input v-model="form.deduct_stock_on_sale" type="checkbox" /><i></i></label>
            </div>
          </div>
        </template>

        <div style="height: 70px"></div>
      </section>
    </div>

    <!-- Unsaved changes -->
    <transition name="st-bar">
      <div v-if="form && dirty" class="st-savebar">
        <span class="dot"></span>
        <span><b>Unsaved changes</b><span class="mut"> · {{ changedSections }}</span></span>
        <button type="button" class="st-btn dark" :disabled="saving" @click="fillForm">Discard</button>
        <button type="button" class="st-btn save" :disabled="saving" @click="save">
          <font-awesome-icon :icon="saving ? 'fa-solid fa-spinner' : 'fa-solid fa-check'" :spin="saving" /> Save changes
        </button>
      </div>
    </transition>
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

const sections = [
  { key: 'billing', label: 'Bill & token', icon: 'fa-solid fa-receipt', desc: 'Token number, currency', intro: 'How tokens are numbered and how money is shown.' },
  { key: 'tax', label: 'Tax & charges', icon: 'fa-solid fa-percent', desc: 'Tax, service, delivery, discount', intro: 'What is added to or taken off a bill.' },
  { key: 'orders', label: 'Order types & tables', icon: 'fa-solid fa-chair', desc: 'Dine-in, takeaway, delivery, tables', intro: 'Which kinds of orders you take, and your tables.' },
  { key: 'kitchen', label: 'Kitchen', icon: 'fa-solid fa-fire-burner', desc: 'Kitchen screen, stations', intro: 'How orders reach the kitchen, and which items get their own ticket.' },
  { key: 'payments', label: 'Payments & udhaar', icon: 'fa-solid fa-wallet', desc: 'Methods, khata, QR text', intro: 'How customers can pay, and udhaar.' },
  { key: 'printing', label: 'Printing', icon: 'fa-solid fa-print', desc: 'Printer, copies, bill design', intro: 'Your receipt printer, what prints when, and how the bill looks.' },
  { key: 'stock', label: 'Stock', icon: 'fa-solid fa-boxes-stacked', desc: 'Recipe deduction', intro: 'How sales affect your stock.' },
];
const tab = ref('billing');
const current = computed(() => sections.find((s) => s.key === tab.value) || sections[0]);

/** Which section each setting is shown in (for the "unsaved changes" bar). */
const FIELD_SECTION: Record<string, string> = {
  token_prefix: 'billing', token_digits: 'billing', currency: 'billing',
  tax_label: 'tax', tax_percent: 'tax', service_charge_percent: 'tax', delivery_fee: 'tax', max_discount_percent: 'tax',
  order_types: 'orders', tables: 'orders',
  kitchen_flow: 'kitchen', main_kitchen_name: 'kitchen', kitchen_stations: 'kitchen',
  payment_methods: 'payments', allow_credit: 'payments', payment_qr_text: 'payments',
  paper_width_mm: 'printing', receipt_fit: 'printing', receipt_print_width_mm: 'printing', receipt_offset_mm: 'printing',
  auto_print_kot: 'printing', auto_print_receipt: 'printing', receipt_copies: 'printing', kot_copies: 'printing',
  cashier_can_change_copies: 'printing', show_duplicate_on_reprint: 'printing', receipt_language: 'printing',
  show_logo_on_receipt: 'printing', receipt_header: 'printing', receipt_footer: 'printing', receipt_style: 'printing',
  deduct_stock_on_sale: 'stock',
};
const saved = ref<Record<string, any>>({}); // what is saved now, to spot changes
const editing = computed<Record<string, any>>(() => (form.value ? { ...form.value, tables: parsedTables.value } : {}));
const changedKeys = computed(() =>
  Object.keys({ ...saved.value, ...editing.value }).filter((k) => JSON.stringify(saved.value[k] ?? null) !== JSON.stringify(editing.value[k] ?? null))
);
const dirty = computed(() => !!form.value && changedKeys.value.length > 0);
const changedSections = computed(() => {
  const keys = [...new Set(changedKeys.value.map((k) => FIELD_SECTION[k] || ''))].filter(Boolean);
  const names = keys.map((k) => sections.find((s) => s.key === k)?.label || k);
  return names.length ? names.join(', ') : 'settings changed';
});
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
  saved.value = JSON.parse(JSON.stringify({ ...settings.value, tables: (settings.value.tables || []).map((t) => String(t).trim()).filter(Boolean) }));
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
.st-page { position: relative; height: 100%; overflow-y: auto; background: #f4f6f8; color: #111827; font-size: 13px; }
.st-loading { padding: 40px; color: #6b7280; }
.st-wrap { display: flex; gap: 24px; padding: 20px 24px 0; align-items: flex-start; }

/* Section list */
.st-nav { width: 250px; flex-shrink: 0; position: sticky; top: 20px; }
.st-nav h1 { font-size: 20px; font-weight: 800; margin: 0; }
.st-nav > p { color: #6b7280; font-size: 12.5px; margin: 2px 0 14px; }
.st-sec { display: flex; gap: 11px; width: 100%; padding: 9px 11px; border-radius: 10px; margin-bottom: 3px; color: #374151; text-align: left; align-items: flex-start; background: transparent; border: 0; cursor: pointer; }
.st-sec:hover { background: #eef1f4; }
.st-sec b { display: block; font-weight: 600; font-size: 13px; }
.st-sec small { display: block; color: #9ca3af; font-size: 11.5px; margin-top: 1px; }
.st-sec-ic { width: 30px; height: 30px; border-radius: 8px; background: #e9edf1; display: grid; place-items: center; color: #6b7280; flex-shrink: 0; font-size: 13px; }
.st-sec.on { background: #fff; box-shadow: 0 1px 3px rgba(16, 24, 40, .08), 0 0 0 1px #e5e7eb; }
.st-sec.on .st-sec-ic { background: #d1fae5; color: #047857; }
.st-sec.on b { color: #047857; }

/* Content */
.st-main { flex: 1; min-width: 0; max-width: 900px; display: flex; flex-direction: column; gap: 16px; }
.st-title h2 { font-size: 18px; font-weight: 800; margin: 0; }
.st-title p { color: #6b7280; font-size: 12.5px; margin: 2px 0 0; }
.st-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); overflow: hidden; }
.st-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #f1f3f5; }
.st-head b { font-size: 14px; }
.st-head small { display: block; color: #6b7280; font-size: 12px; margin-top: 1px; }
.st-body { padding: 12px 16px; }
.st-row { display: flex; align-items: center; gap: 16px; padding: 11px 16px; border-top: 1px solid #f3f4f6; }
.st-card > .st-row:first-child, .st-head + .st-row { border-top: 0; }
.st-l { flex: 1; min-width: 0; }
.st-t { font-weight: 600; }
.st-d { color: #6b7280; font-size: 12px; margin-top: 2px; }
.st-eg { font-size: 14px; color: #047857; }
.st-lab { font-size: 11.5px; color: #6b7280; margin-bottom: 4px; font-weight: 500; }
.st-hint { font-size: 11.5px; color: #9ca3af; margin-top: 4px; }

/* Controls */
.st-in { height: 32px; border: 1px solid #d1d5db; border-radius: 7px; padding: 0 10px; background: #fff; font-size: 13px; color: #111827; }
.st-in:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, .15); }
select.st-in { padding-right: 6px; }
.w-xs { width: 80px; } .w-sm { width: 140px; } .w-md { width: 240px; } .w-lg { width: 340px; }
.st-unit { display: inline-flex; align-items: center; gap: 6px; color: #6b7280; }
.st-inline { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.st-mini { display: inline-flex; align-items: center; gap: 6px; color: #6b7280; font-size: 12px; }
.st-btn { height: 32px; border-radius: 7px; padding: 0 12px; display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 12.5px; border: 1px solid #d1d5db; background: #fff; color: #374151; cursor: pointer; white-space: nowrap; }
.st-btn:hover:not(:disabled) { background: #f9fafb; }
.st-btn:disabled { opacity: .6; cursor: default; }
.st-btn.green { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
.st-btn.green:hover:not(:disabled) { background: #d1fae5; }
.st-btn.danger { color: #dc2626; }
.st-btn.danger:hover:not(:disabled) { background: #fef2f2; border-color: #fecaca; }
.st-btn.icon { width: 32px; padding: 0; justify-content: center; }

/* Switch */
.sw { position: relative; display: inline-block; width: 38px; height: 22px; flex-shrink: 0; cursor: pointer; }
.sw input { position: absolute; opacity: 0; width: 0; height: 0; }
.sw i { position: absolute; inset: 0; border-radius: 999px; background: #d1d5db; transition: background .15s; }
.sw i::after { content: ''; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .2); transition: left .15s; }
.sw input:checked + i { background: #059669; }
.sw input:checked + i::after { left: 19px; }
.sw input:focus-visible + i { box-shadow: 0 0 0 3px rgba(16, 185, 129, .3); }

/* Chips */
.st-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.st-chip { padding: 4px 10px; border-radius: 999px; border: 1px solid #e5e7eb; color: #374151; font-size: 12px; background: #fff; cursor: pointer; display: inline-flex; gap: 5px; align-items: center; }
.st-chip:hover { border-color: #a7f3d0; }
.st-chip.on { background: #ecfdf5; border-color: #6ee7b7; color: #047857; font-weight: 600; }
.st-ichip { padding: 4px 6px 4px 10px; border-radius: 999px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 12px; display: inline-flex; gap: 4px; align-items: center; }
.st-ichip button { border: 0; background: transparent; color: #6b7280; cursor: pointer; font-size: 14px; line-height: 1; padding: 0 3px; }
.st-ichip button:hover { color: #dc2626; }
.st-add { height: 28px; border-style: dashed; color: #6b7280; width: 200px; }

/* Kitchen station */
.st-station { border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; margin-bottom: 10px; }
.st-station-top { display: grid; grid-template-columns: 1.6fr 1fr auto auto; gap: 12px; align-items: start; }
.st-station-top .st-in { width: 100%; }

/* Payment methods table */
.st-table { width: 100%; border-collapse: collapse; }
.st-table th { font-size: 11px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .03em; text-align: left; padding: 8px 16px 6px; }
.st-table td { padding: 6px 16px; border-top: 1px solid #f3f4f6; vertical-align: middle; }

/* Help */
.st-help { border-top: 1px solid #f3f4f6; padding: 10px 16px; font-size: 12px; color: #4b5563; }
.st-help summary { cursor: pointer; font-weight: 600; color: #047857; }
.st-help p, .st-help ol { margin: 8px 0 0; line-height: 1.55; }
.st-help ol { padding-left: 18px; display: grid; gap: 3px; }
.st-help code { background: #f3f4f6; padding: 0 4px; border-radius: 4px; }

/* Segmented */
.st-seg { display: inline-flex; background: #f3f4f6; border-radius: 8px; padding: 2px; flex-shrink: 0; }
.st-seg button { padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; color: #6b7280; border: 0; background: transparent; cursor: pointer; }
.st-seg button.on { background: #fff; color: #111827; box-shadow: 0 1px 2px rgba(0, 0, 0, .08); }
.st-badge { margin-left: auto; padding: 2px 8px; border-radius: 999px; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 700; }

/* Design picker */
.design-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 12px; }
.design { display: flex; flex-direction: column; gap: 10px; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; background: #f8fafc; cursor: pointer; text-align: left; transition: border-color .15s, background .15s; }
.design:hover { border-color: #a7f3d0; }
.design.on { border-color: #059669; background: #f0fdf4; }
.design-head { display: flex; align-items: flex-start; gap: 10px; width: 100%; }
.design-radio { width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px; border-radius: 999px; border: 2px solid #94a3b8; display: inline-flex; align-items: center; justify-content: center; }
.design.on .design-radio { border-color: #059669; }
.design.on .design-radio span { width: 8px; height: 8px; border-radius: 999px; background: #059669; }
.design-name { font-size: 14px; font-weight: 800; color: #111827; }
.design-desc { font-size: 12px; color: #64748b; margin-top: 1px; }

/* Unsaved changes bar */
.st-savebar { position: sticky; bottom: 16px; margin: 0 24px 0 298px; max-width: 900px; background: #111827; color: #fff; border-radius: 12px; padding: 8px 10px 8px 16px; display: flex; align-items: center; gap: 10px; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); z-index: 20; }
.st-savebar .dot { width: 8px; height: 8px; border-radius: 50%; background: #fbbf24; flex-shrink: 0; }
.st-savebar .mut { color: #9ca3af; }
.st-savebar .st-btn.dark { margin-left: auto; background: transparent; border-color: #4b5563; color: #e5e7eb; }
.st-savebar .st-btn.dark:hover:not(:disabled) { background: #1f2937; }
.st-savebar .st-btn.save { background: #10b981; border-color: #10b981; color: #fff; }
.st-savebar .st-btn.save:hover:not(:disabled) { background: #059669; }
.st-bar-enter-active, .st-bar-leave-active { transition: opacity .15s, transform .15s; }
.st-bar-enter-from, .st-bar-leave-to { opacity: 0; transform: translateY(8px); }

@media (max-width: 1000px) {
  .st-wrap { flex-direction: column; }
  .st-nav { width: 100%; position: static; }
  .st-savebar { margin-left: 24px; }
  .st-station-top { grid-template-columns: 1fr 1fr; }
}
</style>
