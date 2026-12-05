<template>
  <div class="mp-page">
    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button class="mp-tab" :class="{ active: tab === 'day' }" @click="tab = 'day'">Daily sheet</button>
        <button class="mp-tab" :class="{ active: tab === 'month' }" @click="tab = 'month'; loadMonth()">Monthly</button>
      </div>
      <template v-if="tab === 'day'">
        <input v-model="date" type="date" :max="today" class="mp-input" @change="loadDay" />
        <button class="mp-btn mp-btn-light" @click="markUnmarked('present')">Mark the rest present</button>
        <span class="mp-muted">{{ markedCount }} / {{ rows.length }} marked</span>
        <span style="flex: 1"></span>
        <button class="mp-btn mp-btn-primary" :disabled="saving" @click="saveDay"><font-awesome-icon icon="fa-solid fa-floppy-disk" /> Save attendance</button>
      </template>
      <template v-else>
        <input v-model="period" type="month" class="mp-input" @change="loadMonth" />
      </template>
    </div>

    <!-- ============ DAILY SHEET ============ -->
    <div v-if="tab === 'day'" class="mp-grow">
      <DataTable :data="rows" :columns="dayColumns" :loading="loading" :show-total="false" empty-message="No active staff. Add staff in Staff › Staff List.">
        <template #col-name="{ item }"><b>{{ item.name }}</b><div class="mp-muted" style="font-size: 10px">{{ item.type || '' }}</div></template>
        <template #col-status="{ item }">
          <div style="display: flex; gap: 3px; flex-wrap: wrap">
            <button
              v-for="s in ATTENDANCE_STATUSES"
              :key="s.key"
              class="att"
              :class="item.status === s.key ? s.cls : ''"
              @click="item.status = item.status === s.key ? null : s.key"
            >{{ s.label }}</button>
          </div>
        </template>
        <template #col-check_in="{ item }"><input v-model="item.check_in" type="time" class="mp-input" /></template>
        <template #col-check_out="{ item }"><input v-model="item.check_out" type="time" class="mp-input" /></template>
        <template #col-notes="{ item }"><input v-model="item.notes" class="mp-input" style="width: 100%" /></template>
        <template #actions><span></span></template>
      </DataTable>
    </div>

    <!-- ============ MONTHLY GRID ============ -->
    <div v-else class="mp-card mp-grow" style="overflow: auto">
      <table class="grid">
        <thead>
          <tr>
            <th class="sticky-col">Staff</th>
            <th v-for="d in month?.days_in_month || 0" :key="d">{{ d }}</th>
            <th class="sum">P</th><th class="sum">A</th><th class="sum">H</th><th class="sum">L</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in month?.rows || []" :key="r.staff_member_id">
            <td class="sticky-col"><b>{{ r.name }}</b></td>
            <td v-for="d in month?.days_in_month || 0" :key="d">
              <span v-if="r.days[d]" class="cell" :class="statusCls(r.days[d])">{{ statusShort(r.days[d]) }}</span>
              <span v-else class="mp-muted">·</span>
            </td>
            <td class="sum">{{ r.summary.present }}</td><td class="sum">{{ r.summary.absent }}</td><td class="sum">{{ r.summary.half_day }}</td><td class="sum">{{ r.summary.leave }}</td>
          </tr>
          <tr v-if="month && !month.rows.length"><td :colspan="(month.days_in_month || 0) + 5" class="mp-empty">No active staff</td></tr>
        </tbody>
      </table>
      <p class="mp-muted" style="padding: 8px 12px">Days with no entry count as “{{ settingsUnmarked }}” for salary (Salaries › Settings).</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import DataTable from '@/components/common/DataTable.vue';
import { staffApi, ATTENDANCE_STATUSES, todayIso, monthIso } from '@/api/staff';
import { apiError } from '@/api/restaurant';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const dayColumns = [
  { key: 'name', label: 'Staff', width: '180px' },
  { key: 'status', label: 'Status' },
  { key: 'check_in', label: 'Check-in', width: '110px' },
  { key: 'check_out', label: 'Check-out', width: '110px' },
  { key: 'notes', label: 'Note' },
];

const tab = ref<'day' | 'month'>('day');
const today = todayIso();
const date = ref(today);
const period = ref(monthIso());
const rows = ref<any[]>([]);
const month = ref<any | null>(null);
const loading = ref(false);
const saving = ref(false);
const settingsUnmarked = ref('present');

const markedCount = computed(() => rows.value.filter((r) => r.status).length);
const statusCls = (k: string) => ATTENDANCE_STATUSES.find((s) => s.key === k)?.cls || '';
const statusShort = (k: string) => ATTENDANCE_STATUSES.find((s) => s.key === k)?.short || '?';

async function loadDay() {
  loading.value = true;
  try {
    rows.value = (await staffApi.getDay(date.value)).data.data.rows.map((r: any) => ({ ...r, id: r.staff_member_id }));
  } catch (e) {
    showToast(apiError(e, 'Could not load attendance'), 'error');
  } finally {
    loading.value = false;
  }
}

function markUnmarked(status: string) {
  rows.value.forEach((r) => {
    if (!r.status) r.status = status;
  });
}

async function saveDay() {
  saving.value = true;
  try {
    const records = rows.value.map((r) => ({
      staff_member_id: r.staff_member_id, status: r.status || null,
      check_in: r.check_in || null, check_out: r.check_out || null, notes: r.notes || null,
    }));
    showToast(`Attendance saved (${(await staffApi.saveDay(date.value, records)).data.data.saved})`, 'success');
  } catch (e) {
    showToast(apiError(e, 'Could not save attendance'), 'error');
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
    showToast(apiError(e, 'Could not load monthly attendance'), 'error');
  }
}

onMounted(loadDay);
</script>

<style scoped>
.att { padding: 3px 8px; border-radius: 5px; border: 1px solid #e5e7eb; background: #fff; color: #6b7280; font-size: 11px; font-weight: 600; cursor: pointer; }
.att:hover { background: #f9fafb; }
.grid { border-collapse: collapse; font-size: 11px; width: 100%; }
.grid th { background: #f9fafb; color: #6b7280; padding: 6px 2px; font-weight: 600; position: sticky; top: 0; z-index: 1; }
.grid td { text-align: center; padding: 3px 1px; border-top: 1px solid #f3f4f6; }
.sticky-col { position: sticky; left: 0; background: #fff; text-align: left !important; padding-left: 10px !important; min-width: 150px; z-index: 2; }
.grid th.sticky-col { background: #f9fafb; z-index: 3; }
.cell { display: inline-block; width: 22px; height: 22px; line-height: 20px; border-radius: 4px; border: 1px solid; font-weight: 700; }
.sum { font-weight: 700; padding: 0 6px !important; }
</style>
