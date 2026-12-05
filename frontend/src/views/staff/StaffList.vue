<template>
  <div class="mp-page">
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="load"
      @add="openMember()"
      @types="showTypes = true"
      @deactivate="bulkActive(false)"
      @activate="bulkActive(true)"
      @delete="bulkDelete"
    />

    <div class="mp-toolbar">
      <div class="mp-tabs">
        <button class="mp-tab" :class="{ active: typeFilter === null }" @click="typeFilter = null">All</button>
        <button v-for="t in types.filter((x) => x.is_active)" :key="t.id" class="mp-tab" :class="{ active: typeFilter === t.id }" @click="typeFilter = t.id">{{ t.name }}</button>
      </div>
      <input v-model="search" class="mp-input" style="min-width: 220px" placeholder="Search name, phone, CNIC…" />
      <label class="mp-muted"><input v-model="showInactive" type="checkbox" /> Show inactive</label>
    </div>

    <div class="mp-grow">
      <DataTable
        :data="pageRows"
        :columns="columns"
        :selectable="true"
        :selected-ids="selectedIds"
        :loading="loading"
        :show-total="false"
        empty-message="No staff yet. Click “+ Add staff”."
        @update:selected-ids="selectedIds = $event"
      >
        <template #col-name="{ item }">
          <div style="display: flex; align-items: center; gap: 8px">
            <span class="mp-thumb" style="border-radius: 999px">
              <img v-if="item.photo_url" :src="mediaUrl(item.photo_url) || ''" style="width: 100%; height: 100%; object-fit: cover" />
              <span v-else style="font-weight: 700; color: #6b7280">{{ initials(item.name) }}</span>
            </span>
            <div>
              <div style="font-weight: 600">{{ item.name }}</div>
              <div v-if="item.cnic" class="mp-muted" style="font-size: 10px">{{ item.cnic }}</div>
            </div>
          </div>
        </template>
        <template #col-type="{ item }">{{ item.type?.name || '—' }}</template>
        <template #col-phone="{ item }">{{ item.phone || '—' }}</template>
        <template #col-joining_date="{ item }">{{ item.joining_date || '—' }}</template>
        <template #col-monthly_salary="{ item }"><b>{{ money(item.monthly_salary) }}</b></template>
        <template #col-app_login="{ item }">
          <span v-if="item.app_login" class="mp-badge mp-badge-blue"><font-awesome-icon icon="fa-solid fa-mobile-screen" /> {{ item.username }}</span>
          <span v-else class="mp-muted">—</span>
        </template>
        <template #col-is_active="{ item }">
          <span class="mp-badge" :class="item.is_active ? 'mp-badge-green' : 'mp-badge-gray'">{{ item.is_active ? 'Active' : 'Inactive' }}</span>
        </template>
        <template #actions="{ item }">
          <button class="mp-act mp-act-edit" @click="openMember(item)">Edit</button>
          <button class="mp-act mp-act-delete" @click="removeMembers([item])">Remove</button>
        </template>
      </DataTable>
    </div>

    <StickyTotalRow
      :columns="totalColumns"
      :totals="totals"
      :row-count="pageRows.length"
      :total-items="shown.length"
      :formatters="{ salary: (v: any) => 'Monthly salaries ' + money(v), logins: (v: any) => v + ' with app login' }"
      :per-page="perPage"
      :current-page="page"
      :total-pages="totalPages"
      @update:perPage="setPerPage"
      @pageChange="goToPage"
    />

    <!-- ============ MEMBER MODAL ============ -->
    <AppModal v-model="showForm" :title="form.id ? 'Edit staff member' : 'Add staff member'" size="xl">
      <form id="staff-form" class="mp-grid-3" @submit.prevent="saveMember">
        <div class="mp-span-3 mp-field">
          <label class="mp-label">Photo</label>
          <ImageUpload v-model="photo" :current-url="form.photo_url" round @error="(m: string) => showToast(m, 'warning')" />
        </div>
        <div class="mp-field"><label class="mp-label">Name *</label><input v-model="form.name" required class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Father name</label><input v-model="form.father_name" class="mp-input" /></div>
        <div class="mp-field">
          <label class="mp-label">Staff type</label>
          <select v-model="form.staff_type_id" class="mp-select">
            <option :value="null">— Select —</option>
            <option v-for="t in types.filter((x) => x.is_active)" :key="t.id" :value="t.id">{{ t.name }}</option>
          </select>
        </div>
        <div class="mp-field"><label class="mp-label">Phone</label><input v-model="form.phone" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">CNIC</label><input v-model="form.cnic" placeholder="xxxxx-xxxxxxx-x" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Joining date</label><input v-model="form.joining_date" type="date" class="mp-input" /></div>
        <div class="mp-field"><label class="mp-label">Monthly salary</label><input v-model.number="form.monthly_salary" type="number" min="0" class="mp-input" /></div>
        <div class="mp-field mp-span-2"><label class="mp-label">Address</label><input v-model="form.address" class="mp-input" /></div>
        <div class="mp-field mp-span-3"><label class="mp-label">Notes</label><textarea v-model="form.notes" rows="2"></textarea></div>
        <label class="mp-span-3 mp-muted"><input v-model="form.is_active" type="checkbox" /> Active</label>

        <div class="mp-span-3 mp-card mp-card-pad" style="background: #f8fafc">
          <label style="font-weight: 600; font-size: 13px"><input v-model="form.app_login" type="checkbox" /> Mobile app login (riders, waiters…)</label>
          <div v-if="form.app_login" class="mp-grid-2" style="margin-top: 8px">
            <div class="mp-field"><label class="mp-label">Username *</label><input v-model="form.username" autocomplete="off" class="mp-input" /></div>
            <div class="mp-field">
              <label class="mp-label">{{ form.id && form.had_login ? 'New password (leave empty to keep)' : 'Password *' }}</label>
              <input v-model="form.password" type="password" autocomplete="new-password" class="mp-input" />
            </div>
            <p class="mp-span-2 mp-muted">The login gets the app role of the staff type. Unticking disables the login; history is kept.</p>
          </div>
        </div>
      </form>
      <template #footer>
        <div style="display: flex; justify-content: flex-end; gap: 8px">
          <button class="mp-btn mp-btn-ghost" @click="showForm = false">Cancel</button>
          <button class="mp-btn mp-btn-primary" type="submit" form="staff-form" :disabled="saving">Save</button>
        </div>
      </template>
    </AppModal>

    <!-- ============ STAFF TYPES MODAL ============ -->
    <AppModal v-model="showTypes" title="Staff types" size="lg">
      <p class="mp-muted" style="margin-bottom: 8px">Each type can give its staff an app role (what they may see and do in the app).</p>
      <div v-for="t in types" :key="t.id" class="mp-toolbar" style="margin-bottom: 6px">
        <input v-model="t.name" class="mp-input" style="flex: 1" />
        <select v-model="t.role_id" class="mp-select" style="width: 160px">
          <option :value="null">No app role</option>
          <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
        <label class="mp-muted"><input v-model="t.is_active" type="checkbox" /> Active</label>
        <button class="mp-act mp-act-edit" @click="saveType(t)">Save</button>
        <button class="mp-act mp-act-delete" @click="deleteType(t)">Delete</button>
      </div>
      <div class="mp-toolbar" style="border-top: 1px solid #f3f4f6; padding-top: 8px">
        <input v-model="newType.name" class="mp-input" style="flex: 1" placeholder="New type (e.g. Tandoor master)" />
        <select v-model="newType.role_id" class="mp-select" style="width: 160px">
          <option :value="null">No app role</option>
          <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
        <button class="mp-btn mp-btn-primary" :disabled="!newType.name.trim()" @click="addType">Add</button>
      </div>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AppModal from '@/components/common/AppModal.vue';
import ImageUpload from '@/components/common/ImageUpload.vue';
import { staffApi, type StaffMember, type StaffType } from '@/api/staff';
import { mediaUrl, money as fmtMoney, apiError } from '@/api/restaurant';
import { useClientTable } from '@/composables/useClientTable';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();

const actions = [
  { key: 'add', label: '+ Add staff', event: 'add' },
  { key: 'edit', label: 'Staff types', event: 'types' },
  { key: 'pay', label: 'Activate', event: 'activate', requiresSelection: true },
  { key: 'revert', label: 'Deactivate', event: 'deactivate', requiresSelection: true },
  { key: 'delete', label: 'Remove', event: 'delete', requiresSelection: true },
];
const columns = [
  { key: 'name', label: 'Name' },
  { key: 'type', label: 'Type' },
  { key: 'phone', label: 'Phone' },
  { key: 'joining_date', label: 'Joined' },
  { key: 'monthly_salary', label: 'Salary', align: 'right' },
  { key: 'app_login', label: 'App login' },
  { key: 'is_active', label: 'Status' },
];
const totalColumns = [
  { key: 'salary', label: 'Salaries', align: 'right' as const },
  { key: 'logins', label: 'Logins' },
];

const members = ref<StaffMember[]>([]);
const types = ref<StaffType[]>([]);
const roles = ref<Array<{ id: number; name: string }>>([]);
const loading = ref(false);
const saving = ref(false);
const search = ref('');
const typeFilter = ref<number | null>(null);
const showInactive = ref(false);
const showForm = ref(false);
const showTypes = ref(false);
const photo = ref<File | null>(null);
const newType = ref<{ name: string; role_id: number | null }>({ name: '', role_id: null });

const blank = () => ({
  id: undefined as number | undefined,
  name: '', father_name: '', staff_type_id: null as number | null, monthly_salary: 0,
  phone: '', cnic: '', address: '', joining_date: '', is_active: true, notes: '',
  app_login: false, had_login: false, username: '', password: '', photo_url: null as string | null,
});
const form = ref(blank());

const money = (v: any) => fmtMoney(v);
const initials = (n: string) => n.split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase();

const shown = computed(() => {
  const s = search.value.trim().toLowerCase();
  return members.value.filter((m) =>
    (showInactive.value || m.is_active) &&
    (typeFilter.value === null || m.staff_type_id === typeFilter.value) &&
    (!s || m.name.toLowerCase().includes(s) || (m.phone || '').includes(s) || (m.cnic || '').includes(s))
  );
});
const { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage, sum } = useClientTable(shown, 50);
const totals = computed(() => ({
  salary: sum((m) => (m.is_active ? Number(m.monthly_salary) : 0), shown.value),
  logins: shown.value.filter((m) => m.app_login).length,
}));

async function load() {
  loading.value = true;
  try {
    const [m, t, r] = await Promise.all([staffApi.getMembers(), staffApi.getTypes(), staffApi.getRoles()]);
    members.value = m.data.data;
    types.value = t.data.data;
    roles.value = r.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load staff'), 'error');
  } finally {
    loading.value = false;
  }
}

function openMember(m?: StaffMember) {
  photo.value = null;
  form.value = m
    ? {
        id: m.id, name: m.name, father_name: m.father_name || '', staff_type_id: m.staff_type_id,
        monthly_salary: Number(m.monthly_salary), phone: m.phone || '', cnic: m.cnic || '', address: m.address || '',
        joining_date: m.joining_date || '', is_active: m.is_active, notes: m.notes || '',
        app_login: !!m.app_login, had_login: !!m.username, username: m.username || '', password: '',
        photo_url: mediaUrl(m.photo_url),
      }
    : blank();
  showForm.value = true;
}

async function saveMember() {
  saving.value = true;
  try {
    const { id, had_login, photo_url, ...data } = form.value;
    const payload: Record<string, any> = { ...data, joining_date: data.joining_date || null };
    if (!payload.password) delete payload.password;
    if (!payload.app_login && !had_login) delete payload.username;
    const res = id ? await staffApi.updateMember(id, payload) : await staffApi.createMember(payload);
    if (photo.value) {
      await staffApi.uploadPhoto(res.data.data.id, photo.value).catch((e) => showToast(apiError(e, 'Photo upload failed'), 'warning'));
    }
    showToast('Saved', 'success');
    showForm.value = false;
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  } finally {
    saving.value = false;
  }
}

async function bulkActive(active: boolean) {
  const list = selectedRows.value.filter((m) => m.is_active !== active);
  try {
    for (const m of list) await staffApi.updateMember(m.id, { is_active: active });
    showToast(`${list.length} staff ${active ? 'activated' : 'deactivated'}`, 'success');
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

async function removeMembers(list: StaffMember[]) {
  if (!list.length || !window.confirm(`Remove ${list.length} staff member(s)? App logins are disabled; attendance and salary history are kept.`)) return;
  try {
    for (const m of list) await staffApi.deleteMember(m.id);
    selectedIds.value = [];
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}
function bulkDelete() {
  removeMembers(selectedRows.value);
}

async function addType() {
  try {
    await staffApi.createType({ name: newType.value.name.trim(), role_id: newType.value.role_id });
    newType.value = { name: '', role_id: null };
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}
async function saveType(t: StaffType) {
  try {
    await staffApi.updateType(t.id, { name: t.name, role_id: t.role_id, is_active: t.is_active });
    showToast('Staff type saved', 'success');
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}
async function deleteType(t: StaffType) {
  if (!window.confirm(`Delete type "${t.name}"?`)) return;
  try {
    await staffApi.deleteType(t.id);
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

onMounted(load);
</script>
