<template>
  <div class="pp">
    <!-- 1. How is the bill paid -->
    <section class="pp-sec">
      <div class="pp-head"><i class="fa-solid fa-list-check"></i> How is it paid?</div>
      <div class="pp-body">
        <div class="pp-seg">
          <button type="button" :class="{ on: !split }" @click="setSplit(false)"><i class="fa-solid fa-wallet"></i> One method</button>
          <button type="button" :class="{ on: split }" @click="setSplit(true)"><i class="fa-solid fa-layer-group"></i> Split / part udhaar</button>
        </div>
      </div>
    </section>

    <!-- 2a. ONE METHOD -->
    <template v-if="!split">
      <section class="pp-sec">
        <div class="pp-head"><i class="fa-solid fa-credit-card"></i> Method</div>
        <div class="pp-body">
          <div class="pp-chips">
            <button v-for="m in methods" :key="m.key" type="button" class="pp-chip" :class="{ on: method === m.key }" @click="method = m.key">
              <i :class="iconFor(m.key)"></i> {{ m.label }}
            </button>
            <button v-if="allowCredit" type="button" class="pp-chip amber" :class="{ on: method === CREDIT_METHOD }" @click="method = CREDIT_METHOD">
              <i class="fa-solid fa-book"></i> Udhaar
            </button>
          </div>
        </div>
      </section>

      <section v-if="method === 'cash'" class="pp-sec">
        <div class="pp-head"><i class="fa-solid fa-money-bill-wave"></i> Cash</div>
        <div class="pp-body">
          <div class="pp-row3">
            <div>
              <label class="pp-label">Bill</label>
              <div class="pp-static">{{ fmt(total) }}</div>
            </div>
            <div>
              <label class="pp-label">Cash received</label>
              <input v-model.number="cashReceived" type="number" min="0" inputmode="decimal" class="pp-in strong" @focus="selectAll" @input="cashTouched = true" @keydown.enter.prevent="emit('submit')" />
            </div>
            <div>
              <label class="pp-label">{{ change < 0 ? 'Short by' : 'Change' }}</label>
              <div class="pp-static" :class="change < 0 ? 'bad' : 'good'">{{ fmt(Math.abs(change)) }}</div>
            </div>
          </div>
          <div class="pp-chips" style="margin-top: 6px">
            <span class="pp-hint">Quick:</span>
            <button v-for="q in quickCash(cashPart)" :key="q" type="button" class="pp-chip xs" :class="{ on: Number(cashReceived) === q }" @click="setCash(q)">{{ fmt(q) }}</button>
          </div>
        </div>
      </section>

      <section v-else-if="method !== CREDIT_METHOD" class="pp-sec">
        <div class="pp-head"><i class="fa-solid fa-hashtag"></i> Reference</div>
        <div class="pp-body">
          <label class="pp-label">Transaction ID <span v-if="needsRef(method)" class="req">*</span><span v-else>(optional)</span></label>
          <input v-model="reference" placeholder="e.g. TID from the Easypaisa / JazzCash SMS" class="pp-in" @keydown.enter.prevent="emit('submit')" />
        </div>
      </section>
    </template>

    <!-- 2b. SPLIT -->
    <template v-else>
      <section class="pp-sec">
        <div class="pp-head">
          <i class="fa-solid fa-layer-group"></i> Payments
          <span class="pp-head-right">Bill {{ fmt(total) }}</span>
        </div>
        <div class="pp-body" style="padding: 0">
          <table class="pp-table">
            <thead>
              <tr><th style="width: 34%">Method</th><th style="width: 24%" class="r">Amount</th><th>Reference</th><th style="width: 28px"></th></tr>
            </thead>
            <tbody>
              <tr v-for="(p, i) in parts" :key="i">
                <td>
                  <select v-model="p.method" class="pp-in" :class="{ amber: p.method === CREDIT_METHOD }">
                    <option v-for="m in methods" :key="m.key" :value="m.key">{{ m.label }}</option>
                    <option v-if="allowCredit" :value="CREDIT_METHOD">Udhaar (khata)</option>
                  </select>
                </td>
                <td><input v-model.number="p.amount" type="number" min="0" inputmode="decimal" class="pp-in strong r" @focus="selectAll" @input="onAmountTyped(i)" /></td>
                <td>
                  <input v-if="p.method !== 'cash' && p.method !== CREDIT_METHOD" v-model="p.reference" :placeholder="needsRef(p.method) ? 'Reference *' : 'Reference (optional)'" class="pp-in" />
                  <span v-else-if="i === 0 && autoFirst && parts.length > 1" class="pp-hint">balances the bill</span>
                  <span v-else class="pp-hint">—</span>
                </td>
                <td class="c">
                  <button v-if="parts.length > 1" type="button" class="pp-x" title="Remove" @click="removePart(i)"><i class="fa-solid fa-xmark"></i></button>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr :class="Math.abs(remaining) < 0.01 ? 'ok' : 'off'">
                <td>Entered {{ fmt(covered) }}</td>
                <td colspan="3" class="r">
                  <i :class="Math.abs(remaining) < 0.01 ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-exclamation'"></i>
                  {{ Math.abs(remaining) < 0.01 ? 'Fully covered' : remaining > 0 ? 'Still to cover ' + fmt(remaining) : 'More than the bill by ' + fmt(-remaining) }}
                </td>
              </tr>
            </tfoot>
          </table>
          <div class="pp-tools">
            <button type="button" class="pp-btn" @click="addPart()"><i class="fa-solid fa-plus"></i> Add payment</button>
            <button v-if="remaining > 0.009" type="button" class="pp-btn green" @click="restInCash"><i class="fa-solid fa-money-bill-wave"></i> Rest in cash ({{ fmt(remaining) }})</button>
            <button v-if="allowCredit && remaining > 0.009" type="button" class="pp-btn amber" @click="restOnUdhaar"><i class="fa-solid fa-book"></i> Rest on udhaar ({{ fmt(remaining) }})</button>
          </div>
        </div>
      </section>

      <section v-if="cashPart > 0" class="pp-sec">
        <div class="pp-head"><i class="fa-solid fa-money-bill-wave"></i> Cash &amp; change</div>
        <div class="pp-body">
          <div class="pp-row3">
            <div>
              <label class="pp-label">Cash part</label>
              <div class="pp-static">{{ fmt(cashPart) }}</div>
            </div>
            <div>
              <label class="pp-label">Cash handed over</label>
              <input v-model.number="cashReceived" type="number" min="0" inputmode="decimal" class="pp-in strong" @focus="selectAll" @input="cashTouched = true" @keydown.enter.prevent="emit('submit')" />
            </div>
            <div>
              <label class="pp-label">{{ change < 0 ? 'Short by' : 'Change' }}</label>
              <div class="pp-static" :class="change < 0 ? 'bad' : 'good'">{{ fmt(Math.abs(change)) }}</div>
            </div>
          </div>
          <div class="pp-chips" style="margin-top: 6px">
            <span class="pp-hint">Quick:</span>
            <button v-for="q in quickCash(cashPart)" :key="q" type="button" class="pp-chip xs" :class="{ on: Number(cashReceived) === q }" @click="setCash(q)">{{ fmt(q) }}</button>
          </div>
        </div>
      </section>
    </template>

    <!-- 3. Udhaar customer -->
    <section v-if="creditAmount > 0" class="pp-sec amber">
      <div class="pp-head"><i class="fa-solid fa-book"></i> Udhaar customer <span class="pp-head-right">{{ fmt(creditAmount) }} on khata</span></div>
      <div class="pp-body">
        <CustomerSearchFields
          v-model:phone="custPhone"
          v-model:name="custName"
          phone-required
          compact
          input-class="border-amber-200"
          :fmt="fmt"
          hint="Type a name or phone to find the customer. New numbers are saved as a customer automatically."
          @picked="found = $event"
        />
      </div>
    </section>

    <p v-if="error" class="pp-error"><i class="fa-solid fa-triangle-exclamation"></i> {{ error }}</p>
  </div>
</template>

<script setup lang="ts">
/**
 * Payment entry for a bill: one method, or split between methods and/or part udhaar.
 * The parent calls build() to get the payload (or null with `error` set) when confirming.
 */
import { ref, computed, watch } from 'vue';
import { CREDIT_METHOD, type PaymentPayload, type RestaurantOption } from '@/api/restaurant';
import CustomerSearchFields from '@/components/restaurant/CustomerSearchFields.vue';

const props = defineProps<{
  total: number;
  methods: RestaurantOption[];
  allowCredit: boolean;
  fmt: (v: any) => string;
  customerPhone?: string | null;
  customerName?: string | null;
}>();

const emit = defineEmits<{ (e: 'submit'): void }>();

/** Icon for each payment method on its button. */
function iconFor(key: string): string {
  const k = key.toLowerCase();
  if (k === 'cash') return 'fa-solid fa-money-bill-wave';
  if (k.includes('card')) return 'fa-solid fa-credit-card';
  if (k.includes('bank') || k.includes('transfer')) return 'fa-solid fa-building-columns';
  if (k.includes('easy') || k.includes('jazz') || k.includes('wallet') || k.includes('mobile') || k.includes('raast')) return 'fa-solid fa-mobile-screen-button';
  if (k.includes('qr')) return 'fa-solid fa-qrcode';
  return 'fa-solid fa-wallet';
}

const split = ref(false);
const method = ref(props.methods[0]?.key || 'cash');
const reference = ref('');
const cashReceived = ref<number>(Math.ceil(props.total));
const cashTouched = ref(false); // cashier typed / picked the cash handed over; until then it follows the cash part
const autoFirst = ref(true); // split: the first row balances the bill until the cashier types in it
const parts = ref<{ method: string; amount: number; reference?: string }[]>([]);
const custPhone = ref(props.customerPhone || '');
const custName = ref(props.customerName || '');
const found = ref<any | null>(null);
const error = ref('');

const r2 = (n: number) => Math.round(n * 100) / 100;
const selectAll = (e: Event) => setTimeout(() => (e.target as HTMLInputElement).select(), 0);
const needsRef = (key: string) => !!props.methods.find((m) => m.key === key)?.requires_reference;

const covered = computed(() => r2(parts.value.reduce((t, p) => t + (Number(p.amount) || 0), 0)));
const remaining = computed(() => r2(props.total - covered.value));
const cashPart = computed(() => (split.value ? r2(parts.value.filter((p) => p.method === 'cash').reduce((t, p) => t + (Number(p.amount) || 0), 0)) : method.value === 'cash' ? props.total : 0));
const creditAmount = computed(() => (split.value ? r2(parts.value.filter((p) => p.method === CREDIT_METHOD).reduce((t, p) => t + (Number(p.amount) || 0), 0)) : method.value === CREDIT_METHOD ? props.total : 0));
const change = computed(() => r2((Number(cashReceived.value) || 0) - cashPart.value));

function quickCash(t: number) {
  if (!(t > 0)) return [];
  const out = new Set<number>([Math.ceil(t)]);
  for (const step of [100, 500, 1000, 5000]) out.add(Math.ceil(t / step) * step);
  return [...out].filter((v) => v >= t).sort((a, b) => a - b).slice(0, 5);
}

function setSplit(on: boolean) {
  split.value = on;
  error.value = '';
  if (on && !parts.value.length) {
    // start with the chosen method for the whole bill; the cashier lowers it and adds the rest
    parts.value = [{ method: method.value === CREDIT_METHOD ? props.methods[0]?.key || 'cash' : method.value, amount: props.total, reference: '' }];
    autoFirst.value = true;
  }
  cashTouched.value = false; // cash handed over starts equal to the cash part again
  followCash();
}
function setCash(v: number) {
  cashReceived.value = v;
  cashTouched.value = true;
}
/** Cash handed over follows the cash part (no change) until the cashier enters it. */
function followCash() {
  if (!cashTouched.value) cashReceived.value = cashPart.value > 0 ? Math.ceil(cashPart.value) : 0;
}
/** First row = what the other rows leave of the bill, while it is still automatic. */
function balanceFirst() {
  if (!split.value || !autoFirst.value || parts.value.length < 2) return;
  const others = parts.value.slice(1).reduce((t, p) => t + (Number(p.amount) || 0), 0);
  parts.value[0].amount = r2(Math.max(0, props.total - others));
}
function onAmountTyped(i: number) {
  if (i === 0) autoFirst.value = false; // the cashier set the first amount: stop balancing it
}
function removePart(i: number) {
  parts.value.splice(i, 1);
  if (i === 0) autoFirst.value = false;
  balanceFirst();
}
function addPart(m?: string, amount?: number) {
  const used = new Set(parts.value.map((p) => p.method));
  const next = m || props.methods.find((x) => !used.has(x.key))?.key || props.methods[0]?.key || 'cash';
  parts.value.push({ method: next, amount: amount ?? Math.max(0, remaining.value), reference: '' });
  balanceFirst();
}
function restOnUdhaar() {
  const existing = parts.value.find((p) => p.method === CREDIT_METHOD);
  if (existing) existing.amount = r2((Number(existing.amount) || 0) + remaining.value);
  else addPart(CREDIT_METHOD, remaining.value);
}
function restInCash() {
  const existing = parts.value.find((p) => p.method === 'cash');
  if (existing) existing.amount = r2((Number(existing.amount) || 0) + remaining.value);
  else addPart('cash', remaining.value);
}

watch(cashPart, followCash);
// any change to the other rows (amount typed, row added or removed) re-balances the first row
watch(() => parts.value.slice(1).map((p) => Number(p.amount) || 0).join('|'), balanceFirst);
watch(() => props.total, () => {
  balanceFirst();
  followCash();
});

/** Payload for the server, or null (and `error` set) when something is missing. */
function build(): PaymentPayload | null {
  error.value = '';
  const credit = creditAmount.value > 0;
  if (credit && !found.value && custPhone.value.replace(/\D+/g, '').length < 7) {
    error.value = 'Pick a saved customer or enter the phone number for udhaar.';
    return null;
  }
  const customer = credit ? { customer_phone: custPhone.value.trim() || null, customer_name: custName.value.trim() || null, customer_id: found.value?.id ?? null } : {};

  if (!split.value) {
    if (method.value === 'cash' && change.value < 0) {
      error.value = 'Cash received is less than the bill.';
      return null;
    }
    if (method.value !== 'cash' && method.value !== CREDIT_METHOD && needsRef(method.value) && !reference.value.trim()) {
      error.value = 'Enter the transaction reference.';
      return null;
    }
    return { method: method.value, reference: reference.value.trim() || null, amount_received: method.value === 'cash' ? Number(cashReceived.value) || null : null, ...customer };
  }

  const list = parts.value.filter((p) => Number(p.amount) > 0);
  if (!list.length) {
    error.value = 'Add at least one payment.';
    return null;
  }
  if (Math.abs(remaining.value) >= 0.01) {
    error.value = remaining.value > 0 ? `Still ${props.fmt(remaining.value)} to cover: add a payment or put the rest on udhaar.` : 'Payments are more than the bill.';
    return null;
  }
  const missingRef = list.find((p) => p.method !== 'cash' && p.method !== CREDIT_METHOD && needsRef(p.method) && !String(p.reference || '').trim());
  if (missingRef) {
    error.value = 'Enter the reference for ' + (props.methods.find((m) => m.key === missingRef.method)?.label || missingRef.method) + '.';
    return null;
  }
  if (cashPart.value > 0 && Number(cashReceived.value) > 0 && change.value < 0) {
    error.value = 'Cash handed over is less than the cash part.';
    return null;
  }
  return {
    parts: list.map((p) => ({ method: p.method, amount: r2(Number(p.amount)), reference: String(p.reference || '').trim() || null })),
    amount_received: cashPart.value > 0 && Number(cashReceived.value) > 0 ? Number(cashReceived.value) : null,
    ...customer,
  };
}

defineExpose({ build });
</script>

<style scoped>
.pp { display: flex; flex-direction: column; gap: 10px; font-size: 12.5px; color: #1f2937; }
.pp-sec { border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; overflow: hidden; }
.pp-sec.amber { border-color: #fcd34d; background: #fffbeb; }
.pp-head { display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: #f9fafb; border-bottom: 1px solid #eef0f3; font-size: 11px; font-weight: 700; letter-spacing: 0.03em; text-transform: uppercase; color: #4b5563; }
.pp-sec.amber .pp-head { background: #fef3c7; border-bottom-color: #fde68a; color: #92400e; }
.pp-head i { font-size: 11px; opacity: 0.8; }
.pp-head-right { margin-left: auto; text-transform: none; letter-spacing: 0; font-weight: 600; color: #374151; }
.pp-body { padding: 10px; }

.pp-seg { display: inline-flex; background: #f3f4f6; border-radius: 8px; padding: 2px; }
.pp-seg button { padding: 5px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; color: #6b7280; display: inline-flex; gap: 5px; align-items: center; }
.pp-seg button.on { background: #fff; color: #111827; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08); }

.pp-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.pp-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border: 1px solid #d1d5db; border-radius: 7px; font-size: 12px; font-weight: 500; color: #374151; background: #fff; }
.pp-chip:hover { background: #f9fafb; }
.pp-chip.on { border-color: #059669; background: #ecfdf5; color: #065f46; }
.pp-chip.amber.on { border-color: #d97706; background: #fffbeb; color: #92400e; }
.pp-chip.xs { padding: 2px 8px; font-size: 11px; border-radius: 999px; }
.pp-chip.xs.on { background: #059669; color: #fff; border-color: #059669; }

.pp-row3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; align-items: end; }
.pp-label { display: block; font-size: 11px; color: #6b7280; margin-bottom: 3px; }
.req { color: #dc2626; }
.pp-in { width: 100%; height: 30px; padding: 0 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12.5px; background: #fff; }
.pp-in:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.15); }
.pp-in.strong { font-weight: 700; }
.pp-in.r { text-align: right; }
.pp-in.amber { background: #fffbeb; border-color: #fcd34d; }
.pp-static { height: 30px; display: flex; align-items: center; padding: 0 8px; border-radius: 6px; background: #f3f4f6; font-weight: 700; }
.pp-static.good { background: #ecfdf5; color: #047857; }
.pp-static.bad { background: #fef2f2; color: #b91c1c; }
.pp-hint { font-size: 11px; color: #9ca3af; }

.pp-table { width: 100%; border-collapse: collapse; }
.pp-table th { font-size: 10.5px; font-weight: 600; color: #6b7280; text-align: left; padding: 6px 8px 4px; text-transform: uppercase; letter-spacing: 0.02em; }
.pp-table td { padding: 3px 4px; }
.pp-table td:first-child { padding-left: 8px; }
.pp-table th.r, .pp-table td.r { text-align: right; }
.pp-table td.c { text-align: center; }
.pp-table tfoot td { font-size: 12px; font-weight: 600; padding: 6px 10px; border-top: 1px solid #eef0f3; }
.pp-table tfoot tr.ok td { background: #f0fdf4; color: #15803d; }
.pp-table tfoot tr.off td { background: #fef2f2; color: #b91c1c; }
.pp-x { width: 24px; height: 24px; border-radius: 6px; color: #9ca3af; }
.pp-x:hover { color: #dc2626; background: #fef2f2; }

.pp-tools { display: flex; flex-wrap: wrap; gap: 6px; padding: 8px 10px; border-top: 1px solid #eef0f3; }
.pp-btn { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border: 1px solid #d1d5db; border-radius: 7px; font-size: 11.5px; font-weight: 600; color: #374151; background: #fff; }
.pp-btn:hover { background: #f9fafb; }
.pp-btn.green { border-color: #6ee7b7; background: #ecfdf5; color: #065f46; }
.pp-btn.amber { border-color: #fcd34d; background: #fffbeb; color: #92400e; }

.pp-error { font-size: 12px; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 6px 10px; }
</style>
