<template>
  <div class="p-4 space-y-4">
    <div class="flex flex-wrap items-center gap-2 bg-white p-3 rounded-xl border border-gray-200">
      <div class="flex gap-1 p-1 bg-gray-100 rounded-lg">
        <button v-for="t in tabs" :key="t.key" class="px-3 py-1.5 rounded-md text-sm" :class="tab === t.key ? 'bg-white shadow font-semibold' : 'text-gray-600'" @click="switchTab(t.key)">{{ t.label }}</button>
      </div>
      <template v-if="tab === 'payroll'">
        <input v-model="period" type="month" :max="monthIso()" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="loadSlips" />
        <div class="flex-1"></div>
        <button class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold disabled:opacity-40" :disabled="busy" @click="generate">
          <i class="fa-solid fa-gears mr-1"></i>Generate {{ monthLabel(period) }} salaries
        </button>
      </template>
      <template v-if="tab === 'advances'">
        <div class="flex-1"></div>
        <button class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold" @click="showAdvance = true"><i class="fa-solid fa-hand-holding-dollar mr-1"></i>Give advance</button>
      </template>
    </div>

    <!-- ============ PAYROLL ============ -->
    <template v-if="tab === 'payroll'">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Salary slips</div><div class="text-xl font-bold">{{ slips.length }}</div></div>
        <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Total net salary</div><div class="text-xl font-bold">{{ money(totals.net) }}</div></div>
        <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Paid</div><div class="text-xl font-bold text-green-700">{{ money(totals.paid) }}</div></div>
        <div class="bg-white rounded-xl border border-gray-200 p-3"><div class="text-xs text-gray-500">Remaining</div><div class="text-xl font-bold text-red-600">{{ money(totals.net - totals.paid) }}</div></div>
      </div>
      <div v-if="notGenerated > 0 && slips.length" class="text-sm bg-amber-50 border border-amber-200 rounded-lg p-2">
        {{ notGenerated }} active staff member(s) have no slip for this month yet. Click “Generate” to add them (existing slips are not touched).
      </div>
      <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 text-xs uppercase text-gray-500">
            <tr>
              <th class="text-left px-3 py-2">Staff</th>
              <th class="text-right px-3 py-2">Basic</th>
              <th class="text-center px-3 py-2">P / A / H / L</th>
              <th class="text-right px-3 py-2">Attendance cut</th>
              <th class="text-right px-3 py-2">Advance cut</th>
              <th class="text-right px-3 py-2">Bonus</th>
              <th class="text-right px-3 py-2">Other cut</th>
              <th class="text-right px-3 py-2">Net</th>
              <th class="text-right px-3 py-2">Paid</th>
              <th class="text-left px-3 py-2">Status</th>
              <th class="px-3 py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="11" class="text-center py-10 text-gray-400">Loading...</td></tr>
            <tr v-else-if="!slips.length"><td colspan="11" class="text-center py-10 text-gray-400">No salary slips for {{ monthLabel(period) }}. Click “Generate”.</td></tr>
            <tr v-for="s in slips" :key="s.id" class="border-t border-gray-100">
              <td class="px-3 py-2"><div class="font-medium">{{ s.member?.name }}</div><div class="text-xs text-gray-400">{{ s.member?.type?.name }}</div></td>
              <td class="px-3 py-2 text-right">{{ money(s.basic_salary) }}</td>
              <td class="px-3 py-2 text-center text-xs">{{ s.present_days }} / {{ s.absent_days }} / {{ s.half_days }} / {{ s.leave_days }}</td>
              <td class="px-3 py-2 text-right text-red-600">{{ n(s.absent_deduction) ? '−' + money(s.absent_deduction) : '-' }}</td>
              <td class="px-3 py-2 text-right text-red-600">{{ n(s.advance_deduction) ? '−' + money(s.advance_deduction) : '-' }}</td>
              <td class="px-3 py-2 text-right">
                <input v-if="editable(s)" v-model.number="edits[s.id].bonus" type="number" min="0" class="w-20 text-right border border-gray-200 rounded px-1" @change="saveEdit(s)" />
                <span v-else>{{ n(s.bonus) ? money(s.bonus) : '-' }}</span>
              </td>
              <td class="px-3 py-2 text-right">
                <input v-if="editable(s)" v-model.number="edits[s.id].other_deduction" type="number" min="0" class="w-20 text-right border border-gray-200 rounded px-1" @change="saveEdit(s)" />
                <span v-else>{{ n(s.other_deduction) ? money(s.other_deduction) : '-' }}</span>
              </td>
              <td class="px-3 py-2 text-right font-bold">{{ money(s.net_salary) }}</td>
              <td class="px-3 py-2 text-right text-green-700">{{ money(s.paid_amount) }}</td>
              <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full" :class="statusCls(s.status)">{{ s.status }}</span></td>
              <td class="px-3 py-2 text-right whitespace-nowrap">
                <button v-if="s.status !== 'paid'" class="px-2 py-1 text-xs rounded bg-green-600 text-white hover:bg-green-700" @click="openPay(s)">Pay</button>
                <button class="ml-1 px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" title="Print pay slip" @click="printSlip(s)"><i class="fa-solid fa-print"></i></button>
                <button v-if="editable(s)" class="ml-1 px-2 py-1 text-xs rounded border border-red-200 text-red-600 hover:bg-red-50" title="Delete (generate again later)" @click="deleteSlip(s)"><i class="fa-solid fa-trash"></i></button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- ============ ADVANCES ============ -->
    <div v-if="tab === 'advances'" class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr><th class="text-left px-3 py-2">Date</th><th class="text-left px-3 py-2">Staff</th><th class="text-right px-3 py-2">Amount</th><th class="text-left px-3 py-2">Method</th><th class="text-left px-3 py-2">Note</th><th class="text-left px-3 py-2">Status</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-if="!advances.length"><td colspan="7" class="text-center py-10 text-gray-400">No advances</td></tr>
          <tr v-for="a in advances" :key="a.id" class="border-t border-gray-100">
            <td class="px-3 py-2">{{ a.date }}</td>
            <td class="px-3 py-2">{{ a.member?.name }}</td>
            <td class="px-3 py-2 text-right font-semibold">{{ money(a.amount) }}</td>
            <td class="px-3 py-2">{{ a.payment_method }}</td>
            <td class="px-3 py-2 text-gray-500">{{ a.notes || '' }}</td>
            <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full" :class="a.payslip_id ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'">{{ a.payslip_id ? 'Deducted' : 'Pending' }}</span></td>
            <td class="px-3 py-2 text-right"><button v-if="!a.payslip_id" class="text-xs text-red-500" @click="deleteAdvance(a)"><i class="fa-solid fa-trash"></i></button></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ============ SETTINGS ============ -->
    <div v-if="tab === 'settings' && settings" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4 max-w-3xl text-sm">
      <label class="flex items-center gap-2 text-base font-semibold">
        <input v-model="settings.deductions_enabled" type="checkbox" /> Cut salary for attendance (absent / half day / extra leave)
      </label>
      <div class="grid grid-cols-2 gap-3" :class="settings.deductions_enabled ? '' : 'opacity-50 pointer-events-none'">
        <label class="flex items-center gap-2"><input v-model="settings.deduct_absent_days" type="checkbox" /> Deduct absent days</label>
        <label class="flex items-center gap-2"><input v-model="settings.deduct_half_days" type="checkbox" /> Deduct half days</label>
        <label>Half day counts as (days worked)
          <input v-model.number="settings.half_day_value" type="number" step="0.25" min="0" max="1" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
        </label>
        <label>Paid leaves per month (not deducted)
          <input v-model.number="settings.paid_leaves_per_month" type="number" min="0" max="31" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
        </label>
        <label>One day's pay =
          <select v-model="settings.day_rate_basis" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg">
            <option value="fixed">Salary ÷ fixed number of days</option>
            <option value="month_days">Salary ÷ days in that month</option>
          </select>
        </label>
        <label v-if="settings.day_rate_basis === 'fixed'">Fixed number of days
          <input v-model.number="settings.day_rate_days" type="number" min="1" max="31" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
        </label>
        <label class="col-span-2">Days with no attendance entry count as
          <select v-model="settings.unmarked_days_as" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg">
            <option value="present">Present (only marked absences are cut)</option>
            <option value="absent">Absent (every day must be marked)</option>
          </select>
        </label>
      </div>
      <hr />
      <label class="flex items-center gap-2"><input v-model="settings.deduct_advances_automatically" type="checkbox" /> Deduct pending advances automatically from the next salary</label>
      <label class="flex items-center gap-2"><input v-model="settings.record_as_expense" type="checkbox" /> Add salary and advance payments to Expenses (so profit is correct)</label>
      <div class="grid grid-cols-2 gap-3">
        <label>Salary expense category<input v-model="settings.salary_expense_category" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
        <label>Advance expense category<input v-model="settings.advance_expense_category" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
      </div>
      <p class="text-xs text-gray-500">Changes apply to salary slips generated or recalculated after saving. Paid slips never change.</p>
      <button class="px-6 py-2.5 rounded-xl bg-red-600 text-white font-bold" :disabled="busy" @click="saveSettings">Save settings</button>
    </div>

    <!-- ============ PAY MODAL ============ -->
    <div v-if="payFor" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="payFor = null">
      <div class="bg-white rounded-2xl w-full max-w-sm p-5 space-y-3">
        <h3 class="text-lg font-bold">Pay salary – {{ payFor.member?.name }}</h3>
        <div class="text-sm text-gray-600">{{ monthLabel(payFor.period) }} · Net {{ money(payFor.net_salary) }} · Remaining <b>{{ money(remaining(payFor)) }}</b></div>
        <label class="block text-sm">Amount<input v-model.number="pay.amount" type="number" min="1" class="mt-1 w-full px-3 py-2 border rounded-lg text-lg font-bold" /></label>
        <label class="block text-sm">Method
          <select v-model="pay.payment_method" class="mt-1 w-full px-3 py-2 border rounded-lg">
            <option value="cash">Cash</option><option value="bank">Bank transfer</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option>
          </select>
        </label>
        <label class="block text-sm">Reference (optional)<input v-model="pay.reference" class="mt-1 w-full px-3 py-2 border rounded-lg" /></label>
        <button class="w-full py-2.5 rounded-xl bg-green-600 text-white font-bold disabled:opacity-40" :disabled="busy || !pay.amount" @click="confirmPay">Confirm payment</button>
      </div>
    </div>

    <!-- ============ ADVANCE MODAL ============ -->
    <div v-if="showAdvance" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="showAdvance = false">
      <div class="bg-white rounded-2xl w-full max-w-sm p-5 space-y-3">
        <h3 class="text-lg font-bold">Give advance</h3>
        <label class="block text-sm">Staff
          <select v-model="adv.staff_member_id" class="mt-1 w-full px-3 py-2 border rounded-lg">
            <option :value="null">— Select —</option>
            <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
          </select>
        </label>
        <label class="block text-sm">Amount<input v-model.number="adv.amount" type="number" min="1" class="mt-1 w-full px-3 py-2 border rounded-lg" /></label>
        <label class="block text-sm">Date<input v-model="adv.date" type="date" :max="todayIso()" class="mt-1 w-full px-3 py-2 border rounded-lg" /></label>
        <label class="block text-sm">Note<input v-model="adv.notes" class="mt-1 w-full px-3 py-2 border rounded-lg" /></label>
        <button class="w-full py-2.5 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="busy || !adv.staff_member_id || !adv.amount" @click="saveAdvance">Save advance</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { staffApi, monthIso, monthLabel, todayIso, type Payslip, type StaffSettings } from '@/api/staff';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const shopStore = useShopStore();

const tabs = [
  { key: 'payroll', label: 'Monthly salaries' },
  { key: 'advances', label: 'Advances' },
  { key: 'settings', label: 'Settings' },
];
const tab = ref('payroll');
// Default to last month: salaries are normally made after the month ends
const period = ref(monthIso(-1));
const slips = ref<Payslip[]>([]);
const totals = ref({ net: 0, paid: 0 });
const notGenerated = ref(0);
const edits = reactive<Record<number, { bonus: number; other_deduction: number }>>({});
const advances = ref<any[]>([]);
const members = ref<any[]>([]);
const settings = ref<StaffSettings | null>(null);
const loading = ref(false);
const busy = ref(false);

const payFor = ref<Payslip | null>(null);
const pay = ref({ amount: 0, payment_method: 'cash', reference: '' });
const showAdvance = ref(false);
const adv = ref({ staff_member_id: null as number | null, amount: 0, date: todayIso(), notes: '' });

const money = (v: any) => fmtMoney(v);
const n = (v: any) => Number(v || 0);
const remaining = (s: Payslip) => Math.round((n(s.net_salary) - n(s.paid_amount)) * 100) / 100;
const editable = (s: Payslip) => s.status === 'draft' && n(s.paid_amount) === 0;
const statusCls = (s: string) =>
  s === 'paid' ? 'bg-green-100 text-green-700' : s === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600';

function switchTab(key: string) {
  tab.value = key;
  if (key === 'advances') loadAdvances();
  if (key === 'settings') loadSettings();
}

async function loadSlips() {
  loading.value = true;
  try {
    const res = await staffApi.getPayslips(period.value);
    const d = res.data.data;
    slips.value = d.payslips;
    totals.value = d.totals;
    notGenerated.value = d.not_generated;
    d.payslips.forEach((s: Payslip) => (edits[s.id] = { bonus: n(s.bonus), other_deduction: n(s.other_deduction) }));
  } catch (e) {
    showToast(apiError(e, 'Could not load salaries'), 'error');
  } finally {
    loading.value = false;
  }
}

async function generate() {
  busy.value = true;
  try {
    const res = await staffApi.generate(period.value);
    showToast(res.data.message, 'success');
    loadSlips();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function saveEdit(s: Payslip) {
  try {
    await staffApi.updatePayslip(s.id, edits[s.id]);
    loadSlips();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function deleteSlip(s: Payslip) {
  if (!window.confirm(`Delete the ${monthLabel(s.period)} slip of ${s.member?.name}? You can generate it again.`)) return;
  try {
    await staffApi.deletePayslip(s.id);
    loadSlips();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

function openPay(s: Payslip) {
  payFor.value = s;
  pay.value = { amount: remaining(s), payment_method: 'cash', reference: '' };
}

async function confirmPay() {
  if (!payFor.value) return;
  busy.value = true;
  try {
    await staffApi.payPayslip(payFor.value.id, { amount: pay.value.amount, payment_method: pay.value.payment_method, reference: pay.value.reference || null });
    showToast('Salary payment recorded', 'success');
    payFor.value = null;
    loadSlips();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function loadAdvances() {
  try {
    const [a, m] = await Promise.all([staffApi.getAdvances(), staffApi.getMembers({ active: 1 })]);
    advances.value = a.data.data;
    members.value = m.data.data;
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function saveAdvance() {
  busy.value = true;
  try {
    await staffApi.createAdvance({ staff_member_id: adv.value.staff_member_id as number, amount: adv.value.amount, date: adv.value.date, notes: adv.value.notes || null });
    showToast('Advance recorded', 'success');
    showAdvance.value = false;
    adv.value = { staff_member_id: null, amount: 0, date: todayIso(), notes: '' };
    loadAdvances();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

async function deleteAdvance(a: any) {
  if (!window.confirm('Delete this advance? Its expense entry is removed too.')) return;
  try {
    await staffApi.deleteAdvance(a.id);
    loadAdvances();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function loadSettings() {
  try {
    settings.value = (await staffApi.getSettings()).data.data;
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function saveSettings() {
  if (!settings.value) return;
  busy.value = true;
  try {
    settings.value = (await staffApi.saveSettings(settings.value)).data.data;
    showToast('Settings saved', 'success');
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

function printSlip(s: Payslip) {
  const shop = (shopStore as any).currentShop?.name || '';
  const esc = (v: any) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] as string));
  const row = (l: string, v: any, b = false) => `<tr><td>${l}</td><td style="text-align:right;${b ? 'font-weight:700' : ''}">${esc(money(v))}</td></tr>`;
  const payments = (s.payments || []).map((p) => `<tr><td>${esc(p.paid_on)} (${esc(p.payment_method)})</td><td style="text-align:right">${esc(money(p.amount))}</td></tr>`).join('');
  const html = `<!DOCTYPE html><html><head><meta charset="utf-8"><title>Pay slip</title>
    <style>body{font-family:Arial,sans-serif;padding:24px;max-width:520px;margin:auto}table{width:100%;border-collapse:collapse}td{padding:4px 0;border-bottom:1px solid #eee}h2,h3{margin:4px 0}</style></head><body>
    <h2>${esc(shop)}</h2><h3>Salary slip – ${esc(monthLabel(s.period))}</h3>
    <p><b>${esc(s.member?.name)}</b> ${s.member?.type?.name ? '· ' + esc(s.member.type.name) : ''}</p>
    <p>Present ${s.present_days} · Absent ${s.absent_days} · Half day ${s.half_days} · Leave ${s.leave_days}</p>
    <table>${row('Basic salary', s.basic_salary)}${row('Attendance deduction', -n(s.absent_deduction))}${row('Advance deduction', -n(s.advance_deduction))}${row('Bonus', s.bonus)}${row('Other deduction', -n(s.other_deduction))}${row('Net salary', s.net_salary, true)}${payments}${row('Remaining', remaining(s), true)}</table>
    <p style="margin-top:40px">Signature: ____________________</p></body></html>`;
  const w = window.open('', '_blank', 'width=600,height=700');
  if (!w) return;
  w.document.write(html);
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 300);
}

onMounted(loadSlips);
</script>
