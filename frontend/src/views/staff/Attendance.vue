<template>
  <div class="p-4 space-y-4">
    <div class="flex flex-wrap items-center gap-2 bg-white p-3 rounded-xl border border-gray-200">
      <div class="flex gap-1 p-1 bg-gray-100 rounded-lg">
        <button class="px-3 py-1.5 rounded-md text-sm" :class="tab === 'day' ? 'bg-white shadow font-semibold' : 'text-gray-600'" @click="tab = 'day'">Daily sheet</button>
        <button class="px-3 py-1.5 rounded-md text-sm" :class="tab === 'month' ? 'bg-white shadow font-semibold' : 'text-gray-600'" @click="tab = 'month'; loadMonth()">Monthly</button>
      </div>
      <template v-if="tab === 'day'">
        <input v-model="date" type="date" :max="today" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="loadDay" />
        <button class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @click="markAll('present')">Mark all present</button>
        <div class="flex-1"></div>
        <button class="px-5 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold disabled:opacity-40" :disabled="saving" @click="saveDay">
          <i class="fa-solid fa-floppy-disk mr-1"></i>Save attendance
        </button>
      </template>
      <template v-else>
        <input v-model="period" type="month" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" @change="loadMonth" />
      </template>
    </div>

    <!-- ============ DAILY SHEET ============ -->
    <div v-if="tab === 'day'" class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr><th class="text-left px-3 py-2">Staff</th><th class="text-left px-3 py-2">Status</th><th class="text-left px-3 py-2">Check-in</th><th class="text-left px-3 py-2">Check-out</th><th class="text-left px-3 py-2">Note</th></tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="5" class="text-center py-10 text-gray-400">Loading...</td></tr>
          <tr v-else-if="!rows.length"><td colspan="5" class="text-center py-10 text-gray-400">No active staff. Add staff in Staff › Staff List.</td></tr>
          <tr v-for="r in rows" :key="r.staff_member_id" class="border-t border-gray-100">
            <td class="px-3 py-2"><div class="font-medium">{{ r.name }}</div><div class="text-xs text-gray-400">{{ r.type || '' }}</div></td>
            <td class="px-3 py-2">
              <div class="flex gap-1">
                <button
                  v-for="s in ATTENDANCE_STATUSES"
                  :key="s.key"
                  class="px-2 py-1 rounded border text-xs font-semibold"
                  :class="r.status === s.key ? s.cls : 'border-gray-200 text-gray-500 hover:bg-gray-50'"
                  :title="s.label"
                  @click="r.status = r.status === s.key ? null : s.key"
                >{{ s.label }}</button>
              </div>
            </td>
            <td class="px-3 py-2"><input v-model="r.check_in" type="time" class="px-2 py-1 border border-gray-200 rounded" /></td>
            <td class="px-3 py-2"><input v-model="r.check_out" type="time" class="px-2 py-1 border border-gray-200 rounded" /></td>
            <td class="px-3 py-2"><input v-model="r.notes" class="w-full px-2 py-1 border border-gray-200 rounded" /></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ============ MONTHLY ============ -->
    <div v-else class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
      <table class="text-xs">
        <thead class="bg-gray-50 text-gray-500">
          <tr>
            <th class="text-left px-3 py-2 sticky left-0 bg-gray-50 min-w-[160px]">Staff</th>
            <th v-for="d in month?.days_in_month || 0" :key="d" class="px-1 py-2 w-7 text-center">{{ d }}</th>
            <th class="px-2 py-2 text-green-700">P</th><th class="px-2 py-2 text-red-700">A</th><th class="px-2 py-2 text-amber-700">H</th><th class="px-2 py-2 text-blue-700">L</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in month?.rows || []" :key="r.staff_member_id" class="border-t border-gray-100">
            <td class="px-3 py-1.5 sticky left-0 bg-white font-medium">{{ r.name }}</td>
            <td v-for="d in month?.days_in_month || 0" :key="d" class="px-0.5 py-1 text-center">
              <span v-if="r.days[d]" class="inline-block w-6 h-6 leading-6 rounded border font-bold" :class="statusCls(r.days[d])">{{ statusShort(r.days[d]) }}</span>
              <span v-else class="text-gray-300">·</span>
            </td>
            <td class="px-2 text-center font-semibold">{{ r.summary.present }}</td>
            <td class="px-2 text-center font-semibold">{{ r.summary.absent }}</td>
            <td class="px-2 text-center font-semibold">{{ r.summary.half_day }}</td>
            <td class="px-2 text-center font-semibold">{{ r.summary.leave }}</td>
          </tr>
          <tr v-if="month && !month.rows.length"><td :colspan="(month.days_in_month || 0) + 5" class="text-center py-8 text-gray-400">No active staff</td></tr>
        </tbody>
      </table>
      <p class="text-xs text-gray-400 px-3 py-2">Days with no entry count as “{{ settingsUnmarked }}” in salary (Salaries › Settings).</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { staffApi, ATTENDANCE_STATUSES, todayIso, monthIso } from '@/api/staff';
import { apiError } from '@/api/restaurant';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();

const tab = ref<'day' | 'month'>('day');
const today = todayIso();
const date = ref(today);
const period = ref(monthIso());
const rows = ref<any[]>([]);
const month = ref<any | null>(null);
const loading = ref(false);
const saving = ref(false);
const settingsUnmarked = ref('present');

const statusCls = (k: string) => ATTENDANCE_STATUSES.find((s) => s.key === k)?.cls || '';
const statusShort = (k: string) => ATTENDANCE_STATUSES.find((s) => s.key === k)?.short || '?';

async function loadDay() {
  loading.value = true;
  try {
    const res = await staffApi.getDay(date.value);
    rows.value = res.data.data.rows;
  } catch (e) {
    showToast(apiError(e, 'Could not load attendance'), 'error');
  } finally {
    loading.value = false;
  }
}

function markAll(status: string) {
  rows.value.forEach((r) => {
    if (!r.status) r.status = status;
  });
}

async function saveDay() {
  saving.value = true;
  try {
    const records = rows.value.map((r) => ({
      staff_member_id: r.staff_member_id,
      status: r.status || null,
      check_in: r.check_in || null,
      check_out: r.check_out || null,
      notes: r.notes || null,
    }));
    const res = await staffApi.saveDay(date.value, records);
    showToast(`Attendance saved (${res.data.data.saved})`, 'success');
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
