<template>
  <div class="mp-page">
    <div class="mp-card mp-card-pad bar">
      <div class="title">Shop Types</div>
      <input v-model="search" class="mp-input" placeholder="Search name or slug…" style="width: 220px" />
      <select v-model="status" class="mp-input" style="width: 120px">
        <option value="">All</option><option value="1">Active</option><option value="0">Off</option>
      </select>
      <div style="flex: 1" />
      <button class="mp-btn mp-btn-primary" @click="openForm()"><font-awesome-icon icon="fa-solid fa-plus" /> Add shop type</button>
    </div>

    <div class="mp-card mp-grow">
      <ListTable :data="rows" :columns="columns" :loading="loading" :per-page="1000" empty-message="No shop types found">
        <template #col-name="{ item }"><b>{{ item.name }}</b><div class="mp-muted">{{ item.description }}</div></template>
        <template #col-slug="{ item }"><code>{{ item.slug }}</code></template>
        <template #col-features="{ item }">{{ item.config?.features?.length || 0 }}</template>
        <template #col-is_active="{ item }">
          <button class="mp-badge" :class="item.is_active ? 'mp-badge-green' : 'mp-badge-gray'" title="Click to switch" @click="toggle(item)">
            {{ item.is_active ? 'Active' : 'Off' }}
          </button>
        </template>
        <template #actions="{ item }">
          <button class="mp-act mp-act-edit" @click="openForm(item)">Edit</button>
          <button class="mp-act mp-act-delete" :disabled="item.shops_count > 0" :title="item.shops_count ? 'In use by shops' : 'Delete'" @click="askDelete(item)">Delete</button>
        </template>
      </ListTable>
    </div>

    <AppModal v-model="showForm" :title="editing ? 'Edit shop type' : 'Add shop type'" size="md">
      <form id="stForm" class="mp-form" @submit.prevent="save">
        <label>Name *<input v-model="form.name" class="mp-input" required /></label>
        <label v-if="editing">Slug<input :value="editing.slug" class="mp-input" disabled /><small class="mp-muted">Fixed — modules are linked by it.</small></label>
        <label>Description<textarea v-model="form.description" class="mp-input" rows="2" /></label>
        <div>
          <div class="lbl">Features</div>
          <div class="chips">
            <label v-for="f in features" :key="f.id" class="chip" :class="{ on: form.features.includes(f.id) }">
              <input v-model="form.features" type="checkbox" :value="f.id" /> {{ f.name }}
            </label>
            <span v-if="!features.length" class="mp-muted">No features defined</span>
          </div>
        </div>
        <label class="row"><input v-model="form.is_active" type="checkbox" /> Active</label>
      </form>
      <template #footer>
        <div class="foot">
          <button class="mp-btn mp-btn-light" @click="showForm = false">Cancel</button>
          <button class="mp-btn mp-btn-primary" form="stForm" type="submit" :disabled="saving">{{ saving ? 'Saving…' : 'Save' }}</button>
        </div>
      </template>
    </AppModal>

    <ConfirmModal v-model="showConfirm" title="Delete shop type" :message="`Delete “${target?.name}”?`" confirm-text="Delete" variant="danger" @confirm="remove" />
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useAdminShopTypeStore } from '@/stores/admin/shopType';
import { useAdminFeatureStore } from '@/stores/admin/feature';
import { useToastStore } from '@/stores/toast';
import ListTable from '@/components/lists/ListTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';

const store = useAdminShopTypeStore();
const featureStore = useAdminFeatureStore();
const { shopTypes, loading } = storeToRefs(store);
const { features } = storeToRefs(featureStore);
const { showToast } = useToastStore();

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'slug', label: 'Slug' },
  { key: 'shops_count', label: 'Shops', align: 'center' },
  { key: 'features', label: 'Features', align: 'center' },
  { key: 'is_active', label: 'Status' },
];

const search = ref('');
const status = ref('');
const rows = computed(() => {
  const q = search.value.trim().toLowerCase();
  return shopTypes.value.filter((t: any) =>
    (!q || t.name.toLowerCase().includes(q) || (t.slug || '').includes(q)) &&
    (status.value === '' || String(Number(!!t.is_active)) === status.value));
});

const showForm = ref(false);
const saving = ref(false);
const editing = ref<any>(null);
const form = ref({ name: '', description: '', is_active: true, features: [] as number[] });

function openForm(t: any = null) {
  editing.value = t;
  form.value = { name: t?.name || '', description: t?.description || '', is_active: t ? !!t.is_active : true, features: [...(t?.config?.features || [])] };
  showForm.value = true;
}

async function save() {
  saving.value = true;
  const { features: ids, ...rest } = form.value;
  const data: any = { ...rest, config: { features: ids } };
  if (!editing.value) data.slug = rest.name.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-');
  try {
    editing.value ? await store.updateShopType(editing.value.id, data) : await store.createShopType(data);
    showToast(editing.value ? 'Shop type updated' : 'Shop type added', 'success');
    showForm.value = false;
    await load();
  } catch (e: any) {
    showToast(e.response?.data?.message || e.message || 'Failed to save', 'error');
  } finally {
    saving.value = false;
  }
}

async function toggle(t: any) {
  try {
    await store.updateShopType(t.id, { is_active: !t.is_active });
    t.is_active = !t.is_active;
  } catch (e: any) {
    showToast(e.message || 'Failed', 'error');
  }
}

const showConfirm = ref(false);
const target = ref<any>(null);
function askDelete(t: any) { target.value = t; showConfirm.value = true; }
async function remove() {
  try {
    await store.deleteShopType(target.value.id);
    showToast('Deleted', 'success');
    await load();
  } catch (e: any) {
    showToast(e.response?.data?.message || e.message || 'Failed to delete', 'error');
  }
}

const load = () => store.fetchShopTypes({ per_page: 500 });
onMounted(() => Promise.all([load(), featureStore.fetchFeatures({ per_page: 500 })]));
</script>

<style scoped>
.bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.title { font-size: 16px; font-weight: 800; color: #111827; margin-right: 6px; }
.mp-form { display: flex; flex-direction: column; gap: 10px; font-size: 12.5px; font-weight: 600; color: #374151; }
.mp-form label { display: flex; flex-direction: column; gap: 4px; }
.mp-form label.row { flex-direction: row; align-items: center; gap: 6px; }
.lbl { margin-bottom: 4px; }
.chips { display: flex; flex-wrap: wrap; gap: 6px; }
.chip { flex-direction: row !important; align-items: center; gap: 4px !important; padding: 3px 8px; border: 1px solid #d1d5db; border-radius: 999px; font-weight: 500; cursor: pointer; }
.chip.on { background: #ecfdf5; border-color: #10b981; color: #065f46; }
.foot { display: flex; justify-content: flex-end; gap: 8px; }
</style>
