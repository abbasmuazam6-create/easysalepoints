<template>
  <div class="mp-page">
    <div class="mp-card mp-card-pad bar">
      <div class="title">Features</div>
      <input v-model="search" class="mp-input" placeholder="Search name or slug…" style="width: 220px" />
      <select v-model="status" class="mp-input" style="width: 120px">
        <option value="">All</option><option value="1">Active</option><option value="0">Off</option>
      </select>
      <div style="flex: 1" />
      <button class="mp-btn mp-btn-primary" @click="openForm()"><font-awesome-icon icon="fa-solid fa-plus" /> Add feature</button>
    </div>

    <div class="mp-card mp-grow">
      <ListTable :data="rows" :columns="columns" :loading="loading" :per-page="1000" empty-message="No features found">
        <template #col-name="{ item }">
          <i v-if="item.icon" :class="item.icon" style="width: 18px; color: #059669" /> <b>{{ item.name }}</b>
          <div class="mp-muted">{{ item.description }}</div>
        </template>
        <template #col-slug="{ item }"><code>{{ item.slug }}</code></template>
        <template #col-is_active="{ item }">
          <button class="mp-badge" :class="item.is_active ? 'mp-badge-green' : 'mp-badge-gray'" title="Click to switch" @click="toggle(item)">
            {{ item.is_active ? 'Active' : 'Off' }}
          </button>
        </template>
        <template #actions="{ item }">
          <button class="mp-act mp-act-edit" @click="openForm(item)">Edit</button>
          <button class="mp-act mp-act-delete" @click="askDelete(item)">Delete</button>
        </template>
      </ListTable>
    </div>

    <AppModal v-model="showForm" :title="editing ? 'Edit feature' : 'Add feature'" size="md">
      <form id="ftForm" class="mp-form" @submit.prevent="save">
        <label>Name *<input v-model="form.name" class="mp-input" required placeholder="e.g. Barcode" /></label>
        <label>Slug<input v-model="form.slug" class="mp-input" :disabled="!!editing" placeholder="auto from name" /></label>
        <label>Icon <small class="mp-muted">(Font Awesome, e.g. fa-solid fa-barcode)</small><input v-model="form.icon" class="mp-input" /></label>
        <label>Description<textarea v-model="form.description" class="mp-input" rows="2" /></label>
        <label>Config (JSON, optional)<textarea v-model="form.config" class="mp-input" rows="3" style="font-family: monospace" /></label>
        <label class="row"><input v-model="form.is_active" type="checkbox" /> Active</label>
      </form>
      <template #footer>
        <div class="foot">
          <button class="mp-btn mp-btn-light" @click="showForm = false">Cancel</button>
          <button class="mp-btn mp-btn-primary" form="ftForm" type="submit" :disabled="saving">{{ saving ? 'Saving…' : 'Save' }}</button>
        </div>
      </template>
    </AppModal>

    <ConfirmModal v-model="showConfirm" title="Delete feature" :message="`Delete “${target?.name}”?`" confirm-text="Delete" variant="danger" @confirm="remove" />
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useAdminFeatureStore } from '@/stores/admin/feature';
import { useToastStore } from '@/stores/toast';
import ListTable from '@/components/lists/ListTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';

const store = useAdminFeatureStore();
const { features, loading } = storeToRefs(store);
const { showToast } = useToastStore();

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'slug', label: 'Slug' },
  { key: 'shops_count', label: 'Shops', align: 'center' },
  { key: 'is_active', label: 'Status' },
];

const search = ref('');
const status = ref('');
const rows = computed(() => {
  const q = search.value.trim().toLowerCase();
  return features.value.filter((f: any) =>
    (!q || f.name.toLowerCase().includes(q) || (f.slug || '').includes(q)) &&
    (status.value === '' || String(Number(!!f.is_active)) === status.value));
});

const showForm = ref(false);
const saving = ref(false);
const editing = ref<any>(null);
const blank = () => ({ name: '', slug: '', icon: '', description: '', config: '', is_active: true });
const form = ref(blank());

function openForm(f: any = null) {
  editing.value = f;
  form.value = f
    ? { name: f.name, slug: f.slug, icon: f.icon || '', description: f.description || '', config: f.config ? JSON.stringify(f.config, null, 2) : '', is_active: !!f.is_active }
    : blank();
  showForm.value = true;
}

async function save() {
  const v = form.value;
  const data: any = {
    name: v.name,
    slug: (v.slug || v.name).toLowerCase().trim().replace(/[^a-z0-9]+/g, '-'),
    icon: v.icon || null,
    description: v.description || null,
    is_active: v.is_active,
  };
  if (v.config.trim()) {
    try { data.config = JSON.parse(v.config); } catch { showToast('Config is not valid JSON', 'error'); return; }
  }
  saving.value = true;
  try {
    editing.value ? await store.updateFeature(editing.value.id, data) : await store.createFeature(data);
    showToast(editing.value ? 'Feature updated' : 'Feature added', 'success');
    showForm.value = false;
    await load();
  } catch (e: any) {
    showToast(e.response?.data?.message || e.message || 'Failed to save', 'error');
  } finally {
    saving.value = false;
  }
}

async function toggle(f: any) {
  try {
    await store.updateFeature(f.id, { is_active: !f.is_active });
    f.is_active = !f.is_active;
  } catch (e: any) {
    showToast(e.message || 'Failed', 'error');
  }
}

const showConfirm = ref(false);
const target = ref<any>(null);
function askDelete(f: any) { target.value = f; showConfirm.value = true; }
async function remove() {
  try {
    await store.deleteFeature(target.value.id);
    showToast('Deleted', 'success');
    await load();
  } catch (e: any) {
    showToast(e.response?.data?.message || e.message || 'Failed to delete', 'error');
  }
}

const load = () => store.fetchFeatures({ per_page: 500 });
onMounted(load);
</script>

<style scoped>
.bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.title { font-size: 16px; font-weight: 800; color: #111827; margin-right: 6px; }
.mp-form { display: flex; flex-direction: column; gap: 10px; font-size: 12.5px; font-weight: 600; color: #374151; }
.mp-form label { display: flex; flex-direction: column; gap: 4px; }
.mp-form label.row { flex-direction: row; align-items: center; gap: 6px; }
.foot { display: flex; justify-content: flex-end; gap: 8px; }
</style>
