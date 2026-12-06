<template>
  <div class="mp-page mp-scroll">
    <div class="mp-toolbar mp-card mp-card-pad">
      <div class="mp-tabs">
        <button class="mp-tab" :class="{ active: tab === 'day' }" @click="tab = 'day'">Mark attendance</button>
        <button class="mp-tab" :class="{ active: tab === 'month' }" @click="tab = 'month'; loadMonth()">Monthly register</button>
      </div>
      <template v-if="tab === 'day'">
        <button class="mp-btn mp-btn-ghost" title="Previous day" @click="shiftDay(-1)">‹</button>
        <input v-model="date" type="date" :max="today" class="mp-input" @change="loadDay" />
        <button class="mp-btn mp-btn-ghost" title="Next day" :disabled="date >= today" @click="shiftDay(1)">›</button>
        <b style="font-size: 13px">{{ dayTitle }}</b>
        <span style="flex: 1"></span>
        <button class="mp-btn mp-btn-primary" :disabled="saving || !unmarkedCount" @click="markRest('present')">
          <font-awesome-icon icon="fa-solid fa-check-double" /> Mark the other {{ unmarkedCount }} present
        </button>
      </template>
      <template v-else>
        <input v-model="period" type="month" class="mp-input" @change="loadMonth" />
        <span style="flex: 1"></span>
        <button class="mp-btn mp-btn-primary" :disabled="!month" @click="printMonth"><font-awesome-icon icon="fa-solid fa-file-pdf" /> Print / PDF</button>
      </template>
    </div>

    <!-- ============ MARK ATTENDANCE ============ -->
    <template v-if="tab === 'day'">
      <div class="mp-stats">
        <div class="mp-stat mp-stat-green"><div class="mp-stat-label">Present</div><div class="mp-stat-value">{{ count('present') }}</div></div>
        <div class="mp-stat mp-stat-red"><div class="mp-stat-label">Absent</div><div class="mp-stat-value">{{ count('absent') }}</div></div>
        <div class="mp-stat mp-stat-amber"><div class="mp-stat-label">Half day</div><div class="mp-stat-value">{{ count('half_day') }}</div></div>
        <div class="mp-stat"><div class="mp-stat-label">Leave / Off</div><div class="mp-stat-value">{{ count('leave') + count('off') }}</div></div>
        <div class="mp-stat"><div class="mp-stat-label">Not marked yet</div><div class="mp-stat-value" :style="{ color: unmarkedCount ? '#d97706' : '#047857' }">{{ unmarkedCount }}</div></div>
      </div>

      <div v-if="loading" class="mp-empty">Loading…</div>
      <div v-else-if="!rows.length" class="mp-empty">No active staff. Add staff in Staff › Staff List.</div>

      <div class="att-grid">
        <div v-for="r in rows" :key="r.staff_member_id" class="att-card" :class="r.status ? 'st-' + r.status : 'st-none'">
          <div class="att-head">
            <div class="att-avatar">{{ initials(r.name) }}</div>
            <div style="flex: 1; min-width: 0">
              <div class="att-name">{{ r.name }}</div>
              <div class="mp-muted" style="font-size: 11px">{{ r.type || 'Staff' }}</div>
            </div>
            <span class="att-state">{{ stateLabel(r.status) }}</span>
          </div>
          <div class="att-btns">
            <button v-for="s in ATTENDANCE_STATUSES" :key="s.key" class="att-btn" :class="[s.key, { on: r.status === s.key }]" :title="s.label" :disabled="r.saving" @click="mark(r, r.status === s.key ? null : s.key)">
              {{ shortLabel[s.key] }}
            </button>
          </div>
          <div class="att-times">
            <label class="att-field"><span>Check-in</span><input v-model="r.check_in" type="time" class="mp-input" @change="save(r)" /></label>
            <label class="att-field"><span>Check-out</span><input v-model="r.check_out" type="time" class="mp-input" @change="save(r)" /></label>
            <label class="att-field att-note"><span>Note</span><input v-model="r.notes" class="mp-input" placeholder="Optional" @change="save(r)" /></label>
          </div>
        </div>
      </div>
      <p class="mp-muted" style="text-align: center">Each tap is saved straight away.</p>
    </template>

    <!-- ============ MONTHLY REGISTER ============ -->
    <div v-else ref="monthEl" class="mp-card" style="overflow: auto">
      <table class="grid">
        <thead>
          <tr>
            <th class="sticky-col">Staff</th>
            <th v-for="d in month?.days_in_month || 0" :key="d" :class="{ sun: isSunday(d) }">{{ d }}</th>
            <th class="sum">P</th><th class="sum">A</th><th class="sum">H</th><th class="sum">L</th><th class="sum">Off</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in month?.rows || []" :key="r.staff_member_id">
            <td class="sticky-col"><b>{{ r.name }}</b><div class="mp-muted" style="font-size: 10px">{{ r.type || '' }}</div></td>
            <td v-for="d in month?.days_in_month || 0" :key="d" :class="{ sun: isSunday(d) }">
              <span v-if="r.days[d]" class="cell" :class="'c-' + r.days[d]">{{ statusShort(r.days[d]) }}</span>
              <span v-else class="mp-muted">·</span>
            </td>
            <td class="sum">{{ r.summary.present }}</td><td class="sum">{{ r.summary.absent }}</td><td class="sum">{{ r.summary.half_day }}</td><td class="sum">{{ r.summary.leave }}</td><td class="sum">{{ r.summary.off }}</td>
          </tr>
          <tr v-if="month && !month.rows.length"><td :colspan="(month.days_in_month || 0) + 6" class="mp-empty">No active staff</td></tr>
        </tbody>
      </table>
      <p class="mp-muted" style="padding: 8px 12px">P = present · A = absent · H = half day · L = leave · O = off. Days without an entry count as “{{ settingsUnmarked }}” for salary.</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import { staffApi, ATTENDANCE_STATUSES, todayIso, monthIso, monthLabel } from '@/api/staff';
import { apiError } from '@/api/restaurant';
import { printReport } from '@/utils/printReport';
import { useShopStore } from '@/stores/shop';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const shopStore = useShopStore();
const authStore = useAuthStore();

const tab = ref<'day' | 'month'>('day');
const today = todayIso();
const date = ref(today);
const period = ref(monthIso());
const rows = ref<any[]>([]);
const month = ref<any | null>(null);
const monthEl = ref<HTMLElement | null>(null);
const loading = ref(false);
const saving = ref(false);
const settingsUnmarked = ref('present');

const shortLabel: Record<string, string> = { present: 'Present', absent: 'Absent', half_day: 'Half', leave: 'Leave', off: 'Off' };
const initials = (n: string) => n.split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase();
const statusShort = (k: string) => ATTENDANCE_STATUSES.find((s) => s.key === k)?.short || '?';
const stateLabel = (k?: string | null) => (k ? ATTENDANCE_STATUSES.find((s) => s.key === k)?.label : 'Not marked');
const count = (k: string) => rows.value.filter((r) => r.status === k).length;
const unmarkedCount = computed(() => rows.value.filter((r) => !r.status).length);
const dayTitle = computed(() => (date.value === today ? 'Today' : new Date(date.value + 'T00:00:00').toLocaleDateString('en-PK', { weekday: 'long', day: 'numeric', month: 'short' })));
const isSunday = (d: number) => new Date(`${period.value}-${String(d).padStart(2, '0')}T00:00:00`).getDay() === 0;

function nowTime() {
  const n = new Date();
  return `${String(n.getHours()).padStart(2, '0')}:${String(n.getMinutes()).padStart(2, '0')}`;
}

function shiftDay(delta: number) {
  const d = new Date(date.value + 'T00:00:00');
  d.setDate(d.getDate() + delta);
  const next = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  if (next > today) return;
  date.value = next;
  loadDay();
}

async function loadDay() {
  loading.value = true;
  try {
    rows.value = (await staffApi.getDay(date.value)).data.data.rows.map((r: any) => ({ ...r, id: r.staff_member_id, saving: false }));
  } catch (e) {
    showToast(apiError(e, 'Could not load attendance'), 'error');
  } finally {
    loading.value = false;
  }
}

function record(r: any) {
  return { staff_member_id: r.staff_member_id, status: r.status || null, check_in: r.check_in || null, check_out: r.check_out || null, notes: r.notes || null };
}

async function save(r: any) {
  if (!r.status) return; // times / notes only matter on a marked day
  r.saving = true;
  try {
    await staffApi.saveDay(date.value, [record(r)]);
  } catch (e) {
    showToast(apiError(e, 'Could not save'), 'error');
  } finally {
    r.saving = false;
  }
}

async function mark(r: any, status: string | null) {
  const before = r.status;
  r.status = status;
  if (status === 'present' && date.value === today && !r.check_in) r.check_in = nowTime();
  r.saving = true;
  try {
    await staffApi.saveDay(date.value, [record(r)]);
  } catch (e) {
    r.status = before;
    showToast(apiError(e, 'Could not save'), 'error');
  } finally {
    r.saving = false;
  }
}

async function markRest(status: string) {
  const list = rows.value.filter((r) => !r.status);
  if (!list.length) return;
  saving.value = true;
  list.forEach((r) => {
    r.status = status;
    if (date.value === today && !r.check_in) r.check_in = nowTime();
  });
  try {
    await staffApi.saveDay(date.value, list.map(record));
    showToast(`${list.length} marked ${status}`, 'success');
  } catch (e) {
    list.forEach((r) => (r.status = null));
    showToast(apiError(e, 'Could not save'), 'error');
  } finally {
    saving.value = false;
  }
}

async function loadMonth() {
  try {
    const [m, s] = await Promise.all([staffApi.getMonthly(period.value), staffApi.getSettings().catch(() => null)]);
    month.value = m.data.data;
    if (s) settingsUnmarked.value = s.data.data.unmarked_days_as;
  } catch (e) {
    showToast(apiError(e, 'Could not load the register'), 'error');
  }
}

function printMonth() {
  const shop: any = (shopStore as any).currentShop || {};
  printReport({
    element: monthEl.value,
    title: 'Staff Attendance Register',
    period: monthLabel(period.value),
    shop: { name: shop.name, address: shop.address, phone: shop.phone, logo_url: shop.logo_url || shop.logo },
    printedBy: authStore.user?.name,
  });
}

onMounted(loadDay);
</script>

<style scoped>
.att-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 10px; align-items: stretch; }
.att-card { box-sizing: border-box; min-width: 0; overflow: hidden; background: #fff; border: 1px solid #e5e7eb; border-left: 5px solid #d1d5db; border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; gap: 10px; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
.att-card.st-present { border-left-color: #10b981; }
.att-card.st-absent { border-left-color: #ef4444; }
.att-card.st-half_day { border-left-color: #f59e0b; }
.att-card.st-leave { border-left-color: #3b82f6; }
.att-card.st-off { border-left-color: #9ca3af; }
.att-head { display: flex; align-items: center; gap: 8px; min-width: 0; }
.att-avatar { width: 36px; height: 36px; border-radius: 999px; background: #ecfdf5; color: #065f46; font-weight: 800; font-size: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.att-name { font-weight: 700; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.att-state { flex-shrink: 0; font-size: 10px; font-weight: 700; color: #6b7280; text-transform: uppercase; background: #f3f4f6; padding: 2px 8px; border-radius: 999px; }
.st-present .att-state { color: #047857; background: #d1fae5; } .st-absent .att-state { color: #b91c1c; background: #fee2e2; }
.st-half_day .att-state { color: #b45309; background: #fef3c7; } .st-leave .att-state { color: #1d4ed8; background: #dbeafe; }
.att-btns { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px; }
.att-btn { min-width: 0; padding: 8px 0; border-radius: 6px; border: 1px solid #e5e7eb; background: #fff; color: #4b5563; font-size: 11px; font-weight: 700; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.att-btn:hover { background: #f9fafb; }
.att-btn.on.present { background: #10b981; border-color: #10b981; color: #fff; }
.att-btn.on.absent { background: #ef4444; border-color: #ef4444; color: #fff; }
.att-btn.on.half_day { background: #f59e0b; border-color: #f59e0b; color: #fff; }
.att-btn.on.leave { background: #3b82f6; border-color: #3b82f6; color: #fff; }
.att-btn.on.off { background: #6b7280; border-color: #6b7280; color: #fff; }
.att-times { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
.att-field { display: flex; flex-direction: column; gap: 2px; min-width: 0; font-size: 10px; color: #6b7280; font-weight: 600; }
.att-field .mp-input { width: 100%; min-width: 0; height: 28px; box-sizing: border-box; }
.att-note { grid-column: span 2 / span 2; }
.grid { border-collapse: collapse; font-size: 11px; width: 100%; }
.grid th { background: #f9fafb; color: #6b7280; padding: 6px 2px; font-weight: 600; position: sticky; top: 0; z-index: 1; }
.grid td { text-align: center; padding: 3px 1px; border-top: 1px solid #f3f4f6; }
.grid .sun { background: #fef2f2; }
.sticky-col { position: sticky; left: 0; background: #fff; text-align: left !important; padding-left: 10px !important; min-width: 150px; z-index: 2; }
.grid th.sticky-col { background: #f9fafb; z-index: 3; }
.cell { display: inline-block; width: 22px; height: 22px; line-height: 20px; border-radius: 4px; border: 1px solid; font-weight: 700; }
.c-present { background: #dcfce7; color: #15803d; border-color: #86efac; }
.c-absent { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
.c-half_day { background: #fef3c7; color: #b45309; border-color: #fcd34d; }
.c-leave { background: #dbeafe; color: #1d4ed8; border-color: #93c5fd; }
.c-off { background: #f3f4f6; color: #4b5563; border-color: #d1d5db; }
.sum { font-weight: 700; padding: 0 6px !important; }
</style>
