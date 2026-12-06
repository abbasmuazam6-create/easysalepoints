<template>
  <div class="mp-page">
    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button v-for="t in tabs" :key="t.key" class="mp-tab" :class="{ active: tab === t.key }" @click="switchTab(t.key)">{{ t.label }}</button>
      </div>
      <template v-if="tab === 'payroll'">
        <input v-model="period" type="month" :max="monthIso()" class="mp-input" @change="loadSlips" />
        <span class="mp-muted">{{ monthLabel(period) }}</span>
      </template>
    </div>

    <!-- ============ MONTHLY SALARIES ============ -->
    <template v-if="tab === 'payroll'">
      <ActionBar
        :actions="payrollActions"
        :selected-count="selectedIds.length"
        :all-selected="allSelected"
        :loading="loading"
        @toggle-all="toggleAll"
        @refresh="loadSlips"
        @generate="generate"
        @pay-selected="paySelected"
        @print-selected="selectedRows.forEach(printSlip)"
        @print-sheet="printSheet"
      />
      <div v-if="notGenerated > 0 && slips.length" class="mp-hint">{{ notGenerated }} active staff member(s) have no slip for {{ monthLabel(period) }} yet. Click “Generate” to add them (existing slips are not changed).</div>
      <div ref="sheetEl" class="mp-grow">
        <ListTable
          :data="pageRows"
          :columns="slipColumns"
          :selectable="true"
          :selected-ids="selectedIds"
          :loading="loading"
          :totals="{ net_salary: money(slipTotals.net), paid_amount: money(slipTotals.paid), status: 'Due ' + money(slipTotals.due) }"
          :page="page"
          :per-page="perPage"
          :total-pages="totalPages"
          :total-items="slips.length"
          @update:per-page="setPerPage"
          @page-change="goToPage"
          :empty-message="`No salary slips for ${monthLabel(period)}. Click “Generate salaries”.`"
          @update:selected-ids="selectedIds = $event"
        >
          <template #col-name="{ item }"><b>{{ item.member?.name }}</b><div class="mp-muted" style="font-size: 10px">{{ item.member?.type?.name }}</div></template>
          <template #col-basic_salary="{ item }">{{ money(item.basic_salary) }}</template>
          <template #col-attendance="{ item }"><span style="font-size: 11px">P {{ item.present_days }} · A {{ item.absent_days }} · H {{ item.half_days }} · L {{ item.leave_days }}</span></template>
          <template #col-cuts="{ item }">
            <span style="color: #dc2626; font-size: 11px">
              <span v-if="n(item.absent_deduction)">Attendance −{{ money(item.absent_deduction) }}<br /></span>
              <span v-if="n(item.advance_deduction)">Advance −{{ money(item.advance_deduction) }}<br /></span>
              <span v-if="n(item.other_deduction)">Other −{{ money(item.other_deduction) }}</span>
              <span v-if="!n(item.absent_deduction) && !n(item.advance_deduction) && !n(item.other_deduction)" class="mp-muted">—</span>
            </span>
          </template>
          <template #col-bonus="{ item }">{{ n(item.bonus) ? money(item.bonus) : '—' }}</template>
          <template #col-net_salary="{ item }"><b>{{ money(item.net_salary) }}</b></template>
          <template #col-paid_amount="{ item }"><span style="color: #047857">{{ money(item.paid_amount) }}</span></template>
          <template #col-status="{ item }"><span class="mp-badge" :class="statusCls(item.status)">{{ item.status }}</span></template>
          <template #actions="{ item }">
            <button v-if="item.status !== 'paid'" class="mp-act mp-act-pay" @click="openPay(item)">Pay</button>
            <button v-if="editable(item)" class="mp-act mp-act-edit" @click="openEdit(item)">Edit</button>
            <button class="mp-act mp-act-view" @click="printSlip(item)">Print</button>
            <button v-if="editable(item)" class="mp-act mp-act-delete" @click="deleteSlip(item)">Delete</button>
          </template>
        </ListTable>
      </div>
    </template>

    <!-- ============ ADVANCES ============ -->
    <template v-if="tab === 'advances'">
      <ActionBar :actions="[{ key: 'add', label: '+ Give advance', event: 'add' }]" :selected-count="0" :all-selected="false" :loading="loading" @refresh="loadAdvances" @add="showAdvance = true" />
      <div class="mp-grow">
        <ListTable :data="advances" :columns="advanceColumns" :loading="loading" :totals="{ amount: money(advances.reduce((t, a) => t + n(a.amount), 0)), status: 'Pending ' + money(advances.filter((a) => !a.payslip_id).reduce((t, a) => t + n(a.amount), 0)) }" empty-message="No advances">
          <template #col-member="{ item }"><b>{{ item.member?.name }}</b></template>
          <template #col-amount="{ item }"><b>{{ money(item.amount) }}</b></template>
          <template #col-status="{ item }"><span class="mp-badge" :class="item.payslip_id ? 'mp-badge-green' : 'mp-badge-amber'">{{ item.payslip_id ? 'Deducted' : 'Pending' }}</span></template>
          <template #actions="{ item }"><button v-if="!item.payslip_id" class="mp-act mp-act-delete" @click="deleteAdvance(item)">Delete</button></template>
        </ListTable>
      </div>
    </template>

    <!-- ============ SETTINGS (full width) ============ -->
    <div v-if="tab === 'settings' && settings" class="mp-grid-2" style="overflow-y: auto; align-content: start">
      <div class="mp-card mp-card-pad">
        <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-user-clock" /> Attendance deductions</div>
        <label style="font-weight: 600; font-size: 13px; display: block; margin-bottom: 10px">
          <input v-model="settings.deductions_enabled" type="checkbox" /> Cut salary for attendance (absent / half day / extra leave)
        </label>
        <div class="mp-grid-2" :style="settings.deductions_enabled ? '' : 'opacity: .45; pointer-events: none'">
          <label class="mp-muted"><input v-model="settings.deduct_absent_days" type="checkbox" /> Deduct absent days</label>
          <label class="mp-muted"><input v-model="settings.deduct_half_days" type="checkbox" /> Deduct half days</label>
          <div class="mp-field"><label class="mp-label">Half day counts as (days worked)</label><input v-model.number="settings.half_day_value" type="number" step="0.25" min="0" max="1" class="mp-input" /></div>
          <div class="mp-field"><label class="mp-label">Paid leaves per month</label><input v-model.number="settings.paid_leaves_per_month" type="number" min="0" max="31" class="mp-input" /></div>
          <div class="mp-field">
            <label class="mp-label">One day's pay =</label>
            <select v-model="settings.day_rate_basis" class="mp-select"><option value="fixed">Salary ÷ fixed days</option><option value="month_days">Salary ÷ days in month</option></select>
          </div>
          <div v-if="settings.day_rate_basis === 'fixed'" class="mp-field"><label class="mp-label">Fixed days</label><input v-model.number="settings.day_rate_days" type="number" min="1" max="31" class="mp-input" /></div>
          <div class="mp-field mp-span-2">
            <label class="mp-label">Days with no attendance entry count as</label>
            <select v-model="settings.unmarked_days_as" class="mp-select"><option value="present">Present (only marked absences are cut)</option><option value="absent">Absent (every day must be marked)</option></select>
          </div>
        </div>
      </div>
      <div class="mp-card mp-card-pad">
        <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-money-check-dollar" /> Advances &amp; accounts</div>
        <label class="mp-muted" style="display: block; margin-bottom: 8px"><input v-model="settings.deduct_advances_automatically" type="checkbox" /> Deduct pending advances automatically from the next salary</label>
        <label class="mp-muted" style="display: block; margin-bottom: 10px"><input v-model="settings.record_as_expense" type="checkbox" /> Add salary and advance payments to Expenses (so profit is correct)</label>
        <div class="mp-grid-2">
          <div class="mp-field"><label class="mp-label">Salary expense category</label><input v-model="settings.salary_expense_category" class="mp-input" /></div>
          <div class="mp-field"><label class="mp-label">Advance expense category</label><input v-model="settings.advance_expense_category" class="mp-input" /></div>
        </div>
        <p class="mp-muted" style="margin-top: 10px">Changes apply to slips generated or recalculated after saving. Paid slips never change.</p>
      </div>
      <div class="mp-span-2" style="display: flex; justify-content: flex-end">
        <button class="mp-btn mp-btn-primary mp-btn-lg" :disabled="busy" @click="saveSettings"><font-awesome-icon icon="fa-solid fa-floppy-disk" /> Save settings</button>
      </div>
    </div>

    <!-- Pay -->
    <AppModal :model-value="!!payFor" :title="payFor ? `Pay salary · ${payFor.member?.name}` : ''" size="sm" @update:model-value="payFor = null">
      <template v-if="payFor">
        <p class="mp-muted" style="margin-bottom: 8px">{{ monthLabel(payFor.period) }} · Net {{ money(payFor.net_salary) }} · Remaining <b>{{ money(remaining(payFor)) }}</b></p>
        <div class="mp-field" style="margin-bottom: 8px"><label class="mp-label">Amount</label><input v-model.number="pay.amount" type="number" min="1" class="mp-input" /></div>
        <div class="mp-field" style="margin-bottom: 8px">
          <label class="mp-label">Method</label>
          <select v-model="pay.payment_method" class="mp-select"><option value="cash">Cash</option><option value="drawer_cash">Drawer cash (from till)</option><option value="bank">Bank transfer</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select>
        </div>
        <div class="mp-field"><label class="mp-label">Reference (optional)</label><input v-model="pay.reference" class="mp-input" /></div>
      </template>
      <template #footer><button class="mp-btn mp-btn-primary mp-btn-block" :disabled="busy || !pay.amount" @click="confirmPay">Confirm payment</button></template>
    </AppModal>

    <!-- Edit bonus / deduction -->
    <AppModal :model-value="!!editFor" :title="editFor ? `Adjust slip · ${editFor.member?.name}` : ''" size="sm" @update:model-value="editFor = null">
      <div class="mp-grid-2">
        <div class="mp-field"><label class="mp-label">Bonus</label><input v-model.number="edit.bonus" type="number" min="0" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Other deduction</label><input v-model.number="edit.other_deduction" type="number" min="0" class="mp-input" /></div>
        <div class="mp-field mp-span-2"><label class="mp-label">Note</label><input v-model="edit.notes" class="mp-input" /></div>
      </div>
      <template #footer><button class="mp-btn mp-btn-primary mp-btn-block" :disabled="busy" @click="saveEdit">Recalculate</button></template>
    </AppModal>

    <!-- Advance -->
    <AppModal v-model="showAdvance" title="Give advance" size="sm">
      <div class="mp-field" style="margin-bottom: 8px">
        <label class="mp-label">Staff</label>
        <select v-model="adv.staff_member_id" class="mp-select"><option :value="null">— Select —</option><option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option></select>
      </div>
      <div class="mp-grid-2">
        <div class="mp-field"><label class="mp-label">Amount</label><input v-model.number="adv.amount" type="number" min="1" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Date</label><input v-model="adv.date" type="date" :max="todayIso()" class="mp-input" /></div>
        <div class="mp-field mp-span-2">
          <label class="mp-label">Paid from</label>
          <select v-model="adv.payment_method" class="mp-select"><option value="cash">Cash</option><option value="drawer_cash">Drawer cash (from till)</option><option value="bank">Bank transfer</option><option value="easypaisa">Easypaisa</option><option value="jazzcash">JazzCash</option></select>
        </div>
        <div class="mp-field mp-span-2"><label class="mp-label">Note</label><input v-model="adv.notes" class="mp-input" /></div>
      </div>
      <template #footer><button class="mp-btn mp-btn-primary mp-btn-block" :disabled="busy || !adv.staff_member_id || !adv.amount" @click="saveAdvance">Save advance</button></template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import ActionBar from '@/components/common/ActionBar.vue';
import ListTable from '@/components/lists/ListTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import { staffApi, monthIso, monthLabel, todayIso, type Payslip, type StaffSettings } from '@/api/staff';
import { money as fmtMoney, apiError } from '@/api/restaurant';
import { useClientTable } from '@/composables/useClientTable';
import { useShopStore } from '@/stores/shop';
import { useAuthStore } from '@/stores/auth';
import { printReport } from '@/utils/printReport';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const shopStore = useShopStore();

const tabs = [
  { key: 'payroll', label: 'Monthly salaries' },
  { key: 'advances', label: 'Advances' },
  { key: 'settings', label: 'Settings' },
];
const payrollActions = [
  { key: 'add', label: 'Generate salaries', event: 'generate' },
  { key: 'pay', label: 'Pay selected', event: 'pay-selected', requiresSelection: true },
  { key: 'edit', label: 'Print slips', event: 'print-selected', requiresSelection: true },
  { key: 'export', label: 'Salary sheet (PDF)', event: 'print-sheet' },
];
const slipColumns = [
  { key: 'name', label: 'Staff' },
  { key: 'basic_salary', label: 'Basic', align: 'right' },
  { key: 'attendance', label: 'Attendance' },
  { key: 'cuts', label: 'Deductions' },
  { key: 'bonus', label: 'Bonus', align: 'right' },
  { key: 'net_salary', label: 'Net', align: 'right' },
  { key: 'paid_amount', label: 'Paid', align: 'right' },
  { key: 'status', label: 'Status' },
];
const advanceColumns = [
  { key: 'date', label: 'Date' },
  { key: 'member', label: 'Staff' },
  { key: 'amount', label: 'Amount', align: 'right' },
  { key: 'payment_method', label: 'Method' },
  { key: 'notes', label: 'Note' },
  { key: 'status', label: 'Status' },
];

const tab = ref('payroll');
const period = ref(monthIso()); // current month; pick an earlier month to pay past salaries
const slips = ref<Payslip[]>([]);
const notGenerated = ref(0);
const advances = ref<any[]>([]);
const members = ref<any[]>([]);
const settings = ref<StaffSettings | null>(null);
const loading = ref(false);
const busy = ref(false);
const payFor = ref<Payslip | null>(null);
const pay = ref({ amount: 0, payment_method: 'cash', reference: '' });
const editFor = ref<Payslip | null>(null);
const edit = ref({ bonus: 0, other_deduction: 0, notes: '' });
const showAdvance = ref(false);
const adv = ref({ staff_member_id: null as number | null, amount: 0, date: todayIso(), notes: '', payment_method: 'cash' });

const money = (v: any) => fmtMoney(v);
const sheetEl = ref<HTMLElement | null>(null);
const authStore = useAuthStore();
function printSheet() {
  const shop: any = (shopStore as any).currentShop || {};
  printReport({ element: sheetEl.value, title: 'Salary Sheet', period: monthLabel(period.value), shop: { name: shop.name, address: shop.address, phone: shop.phone, logo_url: shop.logo_url || shop.logo }, printedBy: authStore.user?.name });
}
const n = (v: any) => Number(v || 0);
const remaining = (s: Payslip) => Math.round((n(s.net_salary) - n(s.paid_amount)) * 100) / 100;
const editable = (s: Payslip) => s.status === 'draft' && n(s.paid_amount) === 0;
const statusCls = (s: string) => (s === 'paid' ? 'mp-badge-green' : s === 'partial' ? 'mp-badge-amber' : 'mp-badge-gray');

const { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage, sum } = useClientTable(slips as any, 50);
const slipTotals = computed(() => {
  const net = sum('net_salary' as any, slips.value as any);
  const paid = sum('paid_amount' as any, slips.value as any);
  return { net, paid, due: Math.round((net - paid) * 100) / 100 };
});

function switchTab(key: string) {
  tab.value = key;
  if (key === 'advances') loadAdvances();
  if (key === 'settings') loadSettings();
}

async function loadSlips() {
  loading.value = true;
  try {
    const d = (await staffApi.getPayslips(period.value)).data.data;
    slips.value = d.payslips;
    notGenerated.value = d.not_generated;
  } catch (e) {
    showToast(apiError(e, 'Could not load salaries'), 'error');
  } finally {
    loading.value = false;
  }
}

async function generate() {
  busy.value = true;
  try {
    const res = (await staffApi.generate(period.value)).data;
    showToast(res.message, res.data?.created ? 'success' : 'warning', 6000);
    loadSlips();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
  }
}

function openEdit(s: Payslip) {
  editFor.value = s;
  edit.value = { bonus: n(s.bonus), other_deduction: n(s.other_deduction), notes: s.notes || '' };
}
async function saveEdit() {
  if (!editFor.value) return;
  busy.value = true;
  try {
    await staffApi.updatePayslip(editFor.value.id, { bonus: edit.value.bonus, other_deduction: edit.value.other_deduction, notes: edit.value.notes || null });
    editFor.value = null;
    loadSlips();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    busy.value = false;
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
function paySelected() {
  const due = (selectedRows.value as Payslip[]).filter((s) => s.status !== 'paid');
  if (!due.length) return showToast('Selected slips are already paid', 'info');
  openPay(due[0]);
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
  loading.value = true;
  try {
    const [a, m] = await Promise.all([staffApi.getAdvances(), staffApi.getMembers({ active: 1 })]);
    advances.value = a.data.data;
    members.value = m.data.data;
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    loading.value = false;
  }
}
async function saveAdvance() {
  busy.value = true;
  try {
    await staffApi.createAdvance({ staff_member_id: adv.value.staff_member_id as number, amount: adv.value.amount, date: adv.value.date, notes: adv.value.notes || null, payment_method: adv.value.payment_method });
    showToast('Advance recorded', 'success');
    showAdvance.value = false;
    adv.value = { staff_member_id: null, amount: 0, date: todayIso(), notes: '', payment_method: 'cash' };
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
  const payments = (s.payments || []).map((p) => `<tr><td>Paid ${esc(p.paid_on)} (${esc(p.payment_method)})</td><td style="text-align:right">${esc(money(p.amount))}</td></tr>`).join('');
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
