<template>
  <div class="pp space-y-4">
    <!-- Mode -->
    <div class="grid grid-cols-2 gap-1.5 bg-gray-100 p-1.5 rounded-xl">
      <button type="button" class="py-3 rounded-lg text-base font-semibold" :class="!split ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-800'" @click="setSplit(false)">
        <i class="fa-solid fa-wallet mr-1.5"></i>One method
      </button>
      <button type="button" class="py-3 rounded-lg text-base font-semibold" :class="split ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-800'" @click="setSplit(true)">
        <i class="fa-solid fa-layer-group mr-1.5"></i>Split / part udhaar
      </button>
    </div>

    <!-- ONE METHOD -->
    <template v-if="!split">
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
        <button
          v-for="m in methods"
          :key="m.key"
          type="button"
          class="py-4 px-2 rounded-xl border-2 text-base font-semibold flex flex-col items-center gap-1.5 transition"
          :class="method === m.key ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-200 text-gray-700 hover:border-gray-300 hover:bg-gray-50'"
          @click="method = m.key"
        >
          <i :class="iconFor(m.key)" class="text-2xl"></i>{{ m.label }}
        </button>
        <button
          v-if="allowCredit"
          type="button"
          class="py-4 px-2 rounded-xl border-2 text-base font-semibold flex flex-col items-center gap-1.5 transition"
          :class="method === CREDIT_METHOD ? 'border-amber-500 bg-amber-50 text-amber-800' : 'border-gray-200 text-gray-700 hover:border-gray-300 hover:bg-gray-50'"
          @click="method = CREDIT_METHOD"
        >
          <i class="fa-solid fa-book text-2xl"></i>Udhaar
        </button>
      </div>

      <div v-if="method === 'cash'" class="space-y-3">
        <label class="block text-base font-medium text-gray-700">Cash received</label>
        <input
          v-model.number="cashReceived"
          type="number"
          min="0"
          inputmode="decimal"
          class="w-full text-4xl font-extrabold text-center px-3 py-3 border-2 border-gray-200 rounded-xl focus:border-emerald-500 focus:outline-none"
          @focus="selectAll"
          @keydown.enter.prevent="emit('submit')"
        />
        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
          <button v-for="q in quickCash(total)" :key="q" type="button" class="py-2.5 text-base font-semibold rounded-lg bg-gray-100 hover:bg-emerald-100 hover:text-emerald-800" :class="Number(cashReceived) === q ? 'bg-emerald-100 text-emerald-800 ring-2 ring-emerald-400' : ''" @click="cashReceived = q">{{ fmt(q) }}</button>
        </div>
        <div class="flex justify-between items-center rounded-xl px-4 py-3" :class="change < 0 ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-800'">
          <span class="text-base font-medium">{{ change < 0 ? 'Short by' : 'Change to return' }}</span>
          <span class="text-3xl font-extrabold">{{ fmt(Math.abs(change)) }}</span>
        </div>
      </div>
      <div v-else-if="method !== CREDIT_METHOD" class="space-y-2">
        <label class="block text-base font-medium text-gray-700">Transaction reference <span v-if="needsRef(method)" class="text-red-600">*</span></label>
        <input v-model="reference" placeholder="e.g. TID from the Easypaisa / JazzCash SMS" class="w-full text-lg px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-emerald-500 focus:outline-none" @keydown.enter.prevent="emit('submit')" />
      </div>
    </template>

    <!-- SPLIT -->
    <template v-else>
      <div class="space-y-2">
        <div class="hidden sm:grid grid-cols-12 gap-2 px-1 text-xs font-semibold text-gray-500 uppercase">
          <span class="col-span-4">Method</span><span class="col-span-4 text-right">Amount</span><span class="col-span-3">Reference</span>
        </div>
        <div v-for="(p, i) in parts" :key="i" class="grid grid-cols-12 gap-2 items-center">
          <select v-model="p.method" class="col-span-4 px-3 py-3 border-2 border-gray-200 rounded-xl text-base font-medium" :class="p.method === CREDIT_METHOD ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-white'">
            <option v-for="m in methods" :key="m.key" :value="m.key">{{ m.label }}</option>
            <option v-if="allowCredit" :value="CREDIT_METHOD">Udhaar (khata)</option>
          </select>
          <input v-model.number="p.amount" type="number" min="0" inputmode="decimal" placeholder="Amount" class="col-span-4 px-3 py-3 border-2 border-gray-200 rounded-xl text-xl font-bold text-right focus:border-emerald-500 focus:outline-none" @focus="selectAll" />
          <input v-if="p.method !== 'cash' && p.method !== CREDIT_METHOD" v-model="p.reference" :placeholder="needsRef(p.method) ? 'Reference *' : 'Reference'" class="col-span-3 px-3 py-3 border-2 border-gray-200 rounded-xl text-sm" />
          <span v-else class="col-span-3"></span>
          <button type="button" class="col-span-1 h-11 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 text-lg" title="Remove" @click="parts.splice(i, 1)"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="flex gap-2 flex-wrap pt-1">
          <button type="button" class="px-4 py-2.5 text-sm font-semibold rounded-xl border-2 border-gray-200 hover:bg-gray-50" @click="addPart()"><i class="fa-solid fa-plus mr-1.5"></i>Add payment</button>
          <button v-if="allowCredit && remaining > 0.009" type="button" class="px-4 py-2.5 text-sm font-semibold rounded-xl border-2 border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100" @click="restOnUdhaar">
            <i class="fa-solid fa-book mr-1.5"></i>Rest on udhaar ({{ fmt(remaining) }})
          </button>
          <button v-if="remaining > 0.009" type="button" class="px-4 py-2.5 text-sm font-semibold rounded-xl border-2 border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100" @click="restInCash">
            <i class="fa-solid fa-money-bill-wave mr-1.5"></i>Rest in cash ({{ fmt(remaining) }})
          </button>
        </div>
        <div class="flex justify-between items-center rounded-xl px-4 py-3" :class="Math.abs(remaining) < 0.01 ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-700'">
          <span class="text-base font-semibold">
            <i :class="Math.abs(remaining) < 0.01 ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-exclamation'" class="mr-1"></i>
            {{ Math.abs(remaining) < 0.01 ? 'Fully covered' : remaining > 0 ? 'Still to cover' : 'More than the bill by' }}
          </span>
          <span class="text-2xl font-extrabold">{{ fmt(Math.abs(remaining)) }}</span>
        </div>
        <div v-if="cashPart > 0" class="grid grid-cols-2 gap-3 items-center rounded-xl border-2 border-gray-100 p-3">
          <label class="text-base font-medium text-gray-700">Cash handed over<span class="block text-xs font-normal text-gray-500">for the change</span></label>
          <input v-model.number="cashReceived" type="number" min="0" inputmode="decimal" class="px-3 py-3 border-2 border-gray-200 rounded-xl text-xl font-bold text-right focus:border-emerald-500 focus:outline-none" @focus="selectAll" />
          <div class="col-span-2 text-right text-lg font-bold" :class="change < 0 ? 'text-red-600' : 'text-green-700'">{{ change < 0 ? 'Short by ' : 'Change ' }}{{ fmt(Math.abs(change)) }}</div>
        </div>
      </div>
    </template>

    <!-- Udhaar customer: search saved customers by name or phone; a new number is saved as a customer -->
    <div v-if="creditAmount > 0" class="space-y-2 p-3 rounded-xl bg-amber-50 border-2 border-amber-200">
      <div class="text-base font-semibold text-amber-800"><i class="fa-solid fa-book mr-1.5"></i>{{ fmt(creditAmount) }} goes on this customer's khata</div>
      <CustomerSearchFields
        v-model:phone="custPhone"
        v-model:name="custName"
        phone-required
        input-class="border-amber-200"
        large
        :fmt="fmt"
        hint="Type a name or phone to find the customer. New numbers are saved as a customer automatically; collect later in Customers › Receipts or Orders › Udhaar."
        @picked="found = $event"
      />
    </div>

    <p v-if="error" class="text-base font-medium text-red-700 bg-red-50 border border-red-200 rounded-xl px-4 py-2.5"><i class="fa-solid fa-triangle-exclamation mr-1.5"></i>{{ error }}</p>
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

/** Big icon for each payment method on its button. */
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

watch(() => props.total, (t) => {
  if (!split.value && method.value === 'cash') cashReceived.value = Math.ceil(t);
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
