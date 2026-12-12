<template>
  <div class="space-y-3">
    <!-- Mode -->
    <div class="grid grid-cols-2 gap-1 bg-gray-100 p-1 rounded-lg text-sm">
      <button class="py-1.5 rounded-md font-medium" :class="!split ? 'bg-white shadow text-gray-900' : 'text-gray-500'" @click="setSplit(false)">One method</button>
      <button class="py-1.5 rounded-md font-medium" :class="split ? 'bg-white shadow text-gray-900' : 'text-gray-500'" @click="setSplit(true)">
        Split / part udhaar
      </button>
    </div>

    <!-- ONE METHOD -->
    <template v-if="!split">
      <div class="grid grid-cols-3 gap-2">
        <button
          v-for="m in methods"
          :key="m.key"
          class="py-2 rounded-lg border text-sm font-medium"
          :class="method === m.key ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 hover:bg-gray-50'"
          @click="method = m.key"
        >{{ m.label }}</button>
        <button
          v-if="allowCredit"
          class="py-2 rounded-lg border text-sm font-medium"
          :class="method === CREDIT_METHOD ? 'border-amber-600 bg-amber-50 text-amber-800' : 'border-gray-200 hover:bg-gray-50'"
          @click="method = CREDIT_METHOD"
        >Udhaar</button>
      </div>

      <div v-if="method === 'cash'" class="space-y-2">
        <label class="text-sm text-gray-600">Cash received</label>
        <input v-model.number="cashReceived" type="number" min="0" class="w-full text-2xl font-bold px-3 py-2 border border-gray-200 rounded-lg" @focus="selectAll" />
        <div class="flex gap-2 flex-wrap">
          <button v-for="q in quickCash(total)" :key="q" class="px-3 py-1 text-xs rounded-full bg-gray-100 hover:bg-gray-200" @click="cashReceived = q">{{ fmt(q) }}</button>
        </div>
        <div class="flex justify-between text-sm" :class="change < 0 ? 'text-red-600' : 'text-green-700'">
          <span>{{ change < 0 ? 'Short by' : 'Change to return' }}</span><span class="font-bold">{{ fmt(Math.abs(change)) }}</span>
        </div>
      </div>
      <div v-else-if="method !== CREDIT_METHOD" class="space-y-1">
        <label class="text-sm text-gray-600">Transaction reference <span v-if="needsRef(method)" class="text-red-600">*</span></label>
        <input v-model="reference" placeholder="e.g. TID from Easypaisa / JazzCash SMS" class="w-full px-3 py-2 border border-gray-200 rounded-lg" />
      </div>
    </template>

    <!-- SPLIT -->
    <template v-else>
      <div class="space-y-2">
        <div v-for="(p, i) in parts" :key="i" class="grid grid-cols-12 gap-2 items-center">
          <select v-model="p.method" class="col-span-4 px-2 py-2 border border-gray-200 rounded-lg text-sm" :class="p.method === CREDIT_METHOD ? 'bg-amber-50 border-amber-300' : ''">
            <option v-for="m in methods" :key="m.key" :value="m.key">{{ m.label }}</option>
            <option v-if="allowCredit" :value="CREDIT_METHOD">Udhaar (khata)</option>
          </select>
          <input v-model.number="p.amount" type="number" min="0" placeholder="Amount" class="col-span-4 px-2 py-2 border border-gray-200 rounded-lg text-sm font-semibold text-right" @focus="selectAll" />
          <input v-if="p.method !== 'cash' && p.method !== CREDIT_METHOD" v-model="p.reference" :placeholder="needsRef(p.method) ? 'Reference *' : 'Reference'" class="col-span-3 px-2 py-2 border border-gray-200 rounded-lg text-xs" />
          <span v-else class="col-span-3"></span>
          <button class="col-span-1 text-gray-400 hover:text-red-600" title="Remove" @click="parts.splice(i, 1)"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="flex gap-2 flex-wrap">
          <button class="px-3 py-1.5 text-xs rounded-lg border border-gray-200 hover:bg-gray-50" @click="addPart()"><i class="fa-solid fa-plus mr-1"></i>Add payment</button>
          <button v-if="allowCredit && remaining > 0.009" class="px-3 py-1.5 text-xs rounded-lg border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100" @click="restOnUdhaar">
            <i class="fa-solid fa-book mr-1"></i>Rest on udhaar ({{ fmt(remaining) }})
          </button>
          <button v-if="remaining > 0.009" class="px-3 py-1.5 text-xs rounded-lg border border-gray-200 hover:bg-gray-50" @click="restInCash">Rest in cash</button>
        </div>
        <div class="flex justify-between text-sm font-semibold rounded-lg px-3 py-2" :class="Math.abs(remaining) < 0.01 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'">
          <span>{{ Math.abs(remaining) < 0.01 ? 'Fully covered' : remaining > 0 ? 'Remaining' : 'More than the bill by' }}</span>
          <span>{{ fmt(Math.abs(remaining)) }}</span>
        </div>
        <div v-if="cashPart > 0" class="grid grid-cols-2 gap-2 items-center">
          <label class="text-xs text-gray-600">Cash handed over (for change)</label>
          <input v-model.number="cashReceived" type="number" min="0" class="px-2 py-1.5 border border-gray-200 rounded-lg text-sm text-right" @focus="selectAll" />
          <div class="col-span-2 text-xs text-right" :class="change < 0 ? 'text-red-600' : 'text-green-700'">{{ change < 0 ? 'Short by ' : 'Change ' }}{{ fmt(Math.abs(change)) }}</div>
        </div>
      </div>
    </template>

    <!-- Udhaar customer -->
    <div v-if="creditAmount > 0" class="space-y-2 p-2 rounded-lg bg-amber-50 border border-amber-200">
      <div class="text-xs font-semibold text-amber-800"><i class="fa-solid fa-book mr-1"></i>{{ fmt(creditAmount) }} goes on this customer's khata</div>
      <div class="grid grid-cols-2 gap-2">
        <input v-model="custPhone" placeholder="Customer phone *" inputmode="tel" class="px-3 py-2 border border-amber-200 rounded-lg text-sm bg-white" @blur="lookup" />
        <input v-model="custName" placeholder="Customer name" class="px-3 py-2 border border-amber-200 rounded-lg text-sm bg-white" />
      </div>
      <div class="text-[11px]" :class="found ? 'text-emerald-700' : 'text-gray-500'">
        <template v-if="found"><i class="fa-solid fa-user-check"></i> Saved customer {{ found.name }} · current khata {{ fmt(found.balance) }}</template>
        <template v-else>New numbers are saved as a customer automatically. Collect later in Customers › Receipts or Orders › Udhaar.</template>
      </div>
    </div>

    <p v-if="error" class="text-xs text-red-600">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
/**
 * Payment entry for a bill: one method, or split between methods and/or part udhaar.
 * The parent calls build() to get the payload (or null with `error` set) when confirming.
 */
import { ref, computed, watch } from 'vue';
import { CREDIT_METHOD, restaurantApi, type PaymentPayload, type RestaurantOption } from '@/api/restaurant';

const props = defineProps<{
  total: number;
  methods: RestaurantOption[];
  allowCredit: boolean;
  fmt: (v: any) => string;
  customerPhone?: string | null;
  customerName?: string | null;
}>();

const split = ref(false);
const method = ref(props.methods[0]?.key || 'cash');
const reference = ref('');
const cashReceived = ref<number>(Math.ceil(props.total));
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
    cashReceived.value = 0;
  }
}
function addPart(m?: string, amount?: number) {
  const used = new Set(parts.value.map((p) => p.method));
  const next = m || props.methods.find((x) => !used.has(x.key))?.key || props.methods[0]?.key || 'cash';
  parts.value.push({ method: next, amount: amount ?? Math.max(0, remaining.value), reference: '' });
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

async function lookup() {
  found.value = null;
  const digits = custPhone.value.replace(/\D+/g, '');
  if (digits.length < 7) return;
  try {
    const d = (await restaurantApi.searchCustomers(digits.slice(-7))).data?.data;
    const list: any[] = Array.isArray(d) ? d : d?.data || [];
    found.value = list.find((c) => String(c.phone || '').replace(/\D+/g, '').slice(-10) === digits.slice(-10)) || null;
    if (found.value && !custName.value) custName.value = found.value.name;
  } catch {
    /* only a convenience */
  }
}
if (custPhone.value) lookup();
watch(() => props.total, (t) => {
  if (!split.value && method.value === 'cash') cashReceived.value = Math.ceil(t);
});

/** Payload for the server, or null (and `error` set) when something is missing. */
function build(): PaymentPayload | null {
  error.value = '';
  const credit = creditAmount.value > 0;
  if (credit && custPhone.value.replace(/\D+/g, '').length < 7) {
    error.value = 'Enter the customer phone number for udhaar.';
    return null;
  }
  const customer = credit ? { customer_phone: custPhone.value.trim(), customer_name: custName.value.trim() || null, customer_id: found.value?.id ?? null } : {};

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
