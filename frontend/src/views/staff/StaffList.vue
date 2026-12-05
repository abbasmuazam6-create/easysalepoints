<template>
  <div class="p-4 space-y-4">
    <div class="flex flex-wrap items-center gap-2 bg-white p-3 rounded-xl border border-gray-200">
      <div class="flex gap-1 p-1 bg-gray-100 rounded-lg">
        <button class="px-3 py-1.5 rounded-md text-sm" :class="tab === 'list' ? 'bg-white shadow font-semibold' : 'text-gray-600'" @click="tab = 'list'">Staff</button>
        <button class="px-3 py-1.5 rounded-md text-sm" :class="tab === 'types' ? 'bg-white shadow font-semibold' : 'text-gray-600'" @click="tab = 'types'">Staff types</button>
      </div>
      <template v-if="tab === 'list'">
        <input v-model="search" placeholder="Search name, phone, CNIC" class="flex-1 min-w-[180px] px-3 py-2 border border-gray-200 rounded-lg text-sm" />
        <select v-model="typeFilter" class="px-3 py-2 border border-gray-200 rounded-lg text-sm">
          <option :value="null">All types</option>
          <option v-for="t in types" :key="t.id" :value="t.id">{{ t.name }}</option>
        </select>
        <label class="flex items-center gap-1 text-sm text-gray-600"><input v-model="showInactive" type="checkbox" /> Show inactive</label>
        <button class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold hover:bg-red-700" @click="openMember()">
          <i class="fa-solid fa-user-plus mr-1"></i>Add staff
        </button>
      </template>
    </div>

    <!-- ============ STAFF LIST ============ -->
    <div v-if="tab === 'list'" class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr>
            <th class="text-left px-3 py-2">Name</th>
            <th class="text-left px-3 py-2">Type</th>
            <th class="text-left px-3 py-2">Phone</th>
            <th class="text-left px-3 py-2">Joined</th>
            <th class="text-right px-3 py-2">Salary</th>
            <th class="text-left px-3 py-2">App login</th>
            <th class="text-left px-3 py-2">Status</th>
            <th class="px-3 py-2"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="text-center py-10 text-gray-400">Loading...</td></tr>
          <tr v-else-if="!shown.length"><td colspan="8" class="text-center py-10 text-gray-400">No staff yet. Click “Add staff”.</td></tr>
          <tr v-for="m in shown" :key="m.id" class="border-t border-gray-100 hover:bg-gray-50">
            <td class="px-3 py-2">
              <div class="flex items-center gap-2">
                <div class="w-9 h-9 rounded-full bg-gray-200 overflow-hidden flex items-center justify-center text-xs font-bold text-gray-600">
                  <img v-if="m.photo_url" :src="mediaUrl(m.photo_url) || ''" class="w-full h-full object-cover" />
                  <span v-else>{{ initials(m.name) }}</span>
                </div>
                <div>
                  <div class="font-medium">{{ m.name }}</div>
                  <div v-if="m.cnic" class="text-xs text-gray-400">{{ m.cnic }}</div>
                </div>
              </div>
            </td>
            <td class="px-3 py-2">{{ m.type?.name || '-' }}</td>
            <td class="px-3 py-2 text-gray-600">{{ m.phone || '-' }}</td>
            <td class="px-3 py-2 text-gray-600">{{ m.joining_date || '-' }}</td>
            <td class="px-3 py-2 text-right font-semibold">{{ money(m.monthly_salary) }}</td>
            <td class="px-3 py-2">
              <span v-if="m.app_login" class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-700"><i class="fa-solid fa-mobile-screen mr-1"></i>{{ m.username }}</span>
              <span v-else class="text-xs text-gray-400">—</span>
            </td>
            <td class="px-3 py-2">
              <span class="text-xs px-2 py-0.5 rounded-full" :class="m.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'">{{ m.is_active ? 'Active' : 'Inactive' }}</span>
            </td>
            <td class="px-3 py-2 text-right whitespace-nowrap">
              <button class="px-2 py-1 text-xs rounded border border-gray-200 hover:bg-gray-100" @click="openMember(m)"><i class="fa-solid fa-pen"></i></button>
              <button class="ml-1 px-2 py-1 text-xs rounded border border-red-200 text-red-600 hover:bg-red-50" @click="removeMember(m)"><i class="fa-solid fa-trash"></i></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ============ STAFF TYPES ============ -->
    <div v-else class="bg-white rounded-xl border border-gray-200 p-4 space-y-3 max-w-3xl">
      <p class="text-sm text-gray-500">Each type can give its staff an app login role (what they can see and do in the app).</p>
      <div v-for="t in types" :key="t.id" class="flex items-center gap-2">
        <input v-model="t.name" class="flex-1 px-3 py-2 border border-gray-200 rounded-lg text-sm" />
        <select v-model="t.role_id" class="w-48 px-3 py-2 border border-gray-200 rounded-lg text-sm">
          <option :value="null">No app role</option>
          <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
        <label class="flex items-center gap-1 text-xs text-gray-600"><input v-model="t.is_active" type="checkbox" /> Active</label>
        <button class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @click="saveType(t)">Save</button>
        <button class="px-3 py-2 rounded-lg border border-red-200 text-red-600 text-sm" @click="deleteType(t)"><i class="fa-solid fa-trash"></i></button>
      </div>
      <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
        <input v-model="newType.name" placeholder="New type (e.g. Tandoor Master)" class="flex-1 px-3 py-2 border border-gray-200 rounded-lg text-sm" />
        <select v-model="newType.role_id" class="w-48 px-3 py-2 border border-gray-200 rounded-lg text-sm">
          <option :value="null">No app role</option>
          <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>
        <button class="px-4 py-2 rounded-lg bg-gray-900 text-white text-sm" :disabled="!newType.name.trim()" @click="addType">Add</button>
      </div>
    </div>

    <!-- ============ MEMBER MODAL ============ -->
    <div v-if="showForm" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="showForm = false">
      <form class="bg-white rounded-2xl w-full max-w-2xl p-5 space-y-3 max-h-[90vh] overflow-y-auto" @submit.prevent="saveMember">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-bold">{{ form.id ? 'Edit staff member' : 'Add staff member' }}</h3>
          <button type="button" class="text-gray-400 hover:text-gray-700" @click="showForm = false"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="grid grid-cols-2 gap-3 text-sm">
          <label>Name *<input v-model="form.name" required class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>Father name<input v-model="form.father_name" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>Staff type
            <select v-model="form.staff_type_id" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg">
              <option :value="null">— Select —</option>
              <option v-for="t in types.filter((x) => x.is_active)" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
          </label>
          <label>Monthly salary<input v-model.number="form.monthly_salary" type="number" min="0" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>Phone<input v-model="form.phone" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>CNIC<input v-model="form.cnic" placeholder="xxxxx-xxxxxxx-x" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label>Joining date<input v-model="form.joining_date" type="date" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label class="flex items-end gap-2 pb-2"><input v-model="form.is_active" type="checkbox" /> Active</label>
          <label class="col-span-2">Address<input v-model="form.address" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
          <label class="col-span-2">Photo<input type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full" @change="pickPhoto" /></label>
        </div>

        <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 space-y-2 text-sm">
          <label class="flex items-center gap-2 font-semibold"><input v-model="form.app_login" type="checkbox" /> Mobile app login (riders, waiters, etc.)</label>
          <div v-if="form.app_login" class="grid grid-cols-2 gap-3">
            <label>Username *<input v-model="form.username" autocomplete="off" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" /></label>
            <label>{{ form.id && form.had_login ? 'New password (leave empty to keep)' : 'Password *' }}
              <input v-model="form.password" type="password" autocomplete="new-password" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg" />
            </label>
            <p class="col-span-2 text-xs text-gray-500">The login gets the app role of the staff type. Unticking this disables the login (history is kept).</p>
          </div>
        </div>

        <label class="block text-sm">Notes<textarea v-model="form.notes" rows="2" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg"></textarea></label>
        <button class="w-full py-2.5 rounded-xl bg-red-600 text-white font-bold disabled:opacity-40" :disabled="saving">Save</button>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { staffApi, type StaffMember, type StaffType } from '@/api/staff';
import { mediaUrl, money as fmtMoney, apiError } from '@/api/restaurant';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();

const tab = ref<'list' | 'types'>('list');
const members = ref<StaffMember[]>([]);
const types = ref<StaffType[]>([]);
const roles = ref<Array<{ id: number; name: string }>>([]);
const loading = ref(false);
const saving = ref(false);
const search = ref('');
const typeFilter = ref<number | null>(null);
const showInactive = ref(false);
const showForm = ref(false);
const photo = ref<File | null>(null);
const newType = ref<{ name: string; role_id: number | null }>({ name: '', role_id: null });

const blank = () => ({
  id: undefined as number | undefined,
  name: '', father_name: '', staff_type_id: null as number | null, monthly_salary: 0,
  phone: '', cnic: '', address: '', joining_date: '', is_active: true, notes: '',
  app_login: false, had_login: false, username: '', password: '',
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
      }
    : blank();
  showForm.value = true;
}

function pickPhoto(e: Event) {
  photo.value = (e.target as HTMLInputElement).files?.[0] || null;
}

async function saveMember() {
  saving.value = true;
  try {
    const { id, had_login, ...data } = form.value;
    const payload: Record<string, any> = { ...data, joining_date: data.joining_date || null };
    if (!payload.password) delete payload.password;
    if (!payload.app_login && !had_login) { delete payload.username; }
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

async function removeMember(m: StaffMember) {
  if (!window.confirm(`Remove ${m.name}? Their app login is disabled; attendance and salary history are kept.`)) return;
  try {
    await staffApi.deleteMember(m.id);
    load();
  } catch (e) {
    showToast(apiError(e), 'error');
  }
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
