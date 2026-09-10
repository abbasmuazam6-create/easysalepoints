<template>
  <div class="admin-shop-types">
    <div class="page-header">
      <h2>📂 Shop Types Management</h2>
      <button class="btn-primary" @click="openCreateModal">➕ Add Shop Type</button>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
      <input v-model="filters.search" type="text" placeholder="Search shop types..." class="filter-input" @input="applyFilters" />
      <select v-model="filters.is_active" class="filter-select" @change="applyFilters">
        <option :value="null">All Status</option>
        <option :value="true">Active</option>
        <option :value="false">Inactive</option>
      </select>
      <button class="btn-clear" @click="clearFilters">✕ Clear</button>
    </div>

    <!-- Table -->
    <div v-if="loading" class="loading-text">Loading...</div>
    <div v-else-if="shopTypes.length === 0" class="empty-state">No shop types found</div>
    <table v-else class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Slug</th>
          <th>Description</th>
          <th>Shops</th>
          <th>Features</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="type in shopTypes" :key="type.id">
          <td><strong>{{ type.name }}</strong></td>
          <td>{{ type.slug }}</td>
          <td>{{ type.description || '-' }}</td>
          <td>{{ type.shops_count || 0 }}</td>
          <td>{{ type.config?.features?.length || 0 }}</td>
          <td>
            <span class="status-badge" :class="type.is_active ? 'active' : 'inactive'">
              {{ type.is_active ? '✅ Active' : '❌ Inactive' }}
            </span>
          </td>
          <td>
            <button class="action-btn edit" @click="editShopType(type)">✏️</button>
            <button class="action-btn toggle" @click="toggleShopType(type)">🔄</button>
            <button class="action-btn delete" @click="confirmDelete(type)">🗑️</button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Pagination -->
    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <button class="page-btn" :disabled="pagination.current_page <= 1" @click="goToPage(pagination.current_page - 1)">◀</button>
      <span class="page-info">Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button class="page-btn" :disabled="pagination.current_page >= pagination.last_page" @click="goToPage(pagination.current_page + 1)">▶</button>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h4>{{ editingShopType ? 'Edit Shop Type' : 'Add Shop Type' }}</h4>
          <button class="modal-close" @click="closeModal">×</button>
        </div>
        <form @submit.prevent="saveShopType">
          <div class="form-group">
            <label>Name *</label>
            <input v-model="form.name" class="form-input" required />
          </div>
          <div class="form-group">
            <label>Slug *</label>
            <input v-model="form.slug" class="form-input" required placeholder="auto-generated from name" />
            <span class="form-hint">Leave empty to auto-generate from name</span>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea v-model="form.description" class="form-input" rows="2" placeholder="Enter description..."></textarea>
          </div>
          <div class="form-group">
            <label>Features (comma separated IDs)</label>
            <input v-model="featuresInput" class="form-input" placeholder="e.g. 1,2,3" />
            <span class="form-hint">Feature IDs from the Features table</span>
          </div>
          <div class="form-check">
            <input type="checkbox" v-model="form.is_active" id="typeActive" />
            <label for="typeActive">Active</label>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="closeModal">Cancel</button>
            <button type="submit" class="btn-save">💾 Save</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Confirm Delete -->
    <ConfirmModal v-model="showConfirmModal" title="Delete Shop Type" :message="confirmMessage" confirm-text="Delete" cancel-text="Cancel" variant="danger" icon="🗑️" @confirm="executeDelete" @cancel="cancelDelete" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import { useAdminShopTypeStore } from '@/stores/admin/shopType';
import { useToastStore } from '@/stores/toast';
import ConfirmModal from '@/components/common/ConfirmModal.vue';

const shopTypeStore = useAdminShopTypeStore();
const toastStore = useToastStore();
const { showToast } = toastStore;
const { shopTypes, pagination, loading } = shopTypeStore;

const filters = ref({ search: '', is_active: null as boolean | null });
const showModal = ref(false);
const showConfirmModal = ref(false);
const editingShopType = ref<any>(null);
const deleteTarget = ref<any>(null);
const confirmMessage = ref('');
const featuresInput = ref('');

const form = ref({
  name: '',
  slug: '',
  description: '',
  is_active: true,
});

function resetForm() {
  form.value = { name: '', slug: '', description: '', is_active: true };
  featuresInput.value = '';
  editingShopType.value = null;
}

async function loadData() {
  await shopTypeStore.fetchShopTypes(filters.value);
}

async function applyFilters() { await loadData(); }
async function clearFilters() { filters.value = { search: '', is_active: null }; await loadData(); }
async function goToPage(page: number) { await shopTypeStore.fetchShopTypes({ ...filters.value, page }); }

function openCreateModal() { resetForm(); showModal.value = true; }
function editShopType(type: any) {
  editingShopType.value = type;
  form.value = { ...type };
  featuresInput.value = type.config?.features?.join(', ') || '';
  showModal.value = true;
}

// Auto-generate slug from name
watch(() => form.value.name, (newName) => {
  if (!editingShopType.value && !form.value.slug) {
    form.value.slug = newName.toLowerCase().replace(/[^a-z0-9]+/g, '-');
  }
});

async function saveShopType() {
  if (!form.value.name) { showToast('Name is required', 'warning'); return; }

  const data: any = { ...form.value };
  if (!data.slug) {
    data.slug = data.name.toLowerCase().replace(/[^a-z0-9]+/g, '-');
  }

  // Parse features
  const config = { features: [] as number[] };
  if (featuresInput.value) {
    config.features = featuresInput.value.split(',').map(s => parseInt(s.trim())).filter(n => !isNaN(n));
  }
  data.config = config;

  try {
    if (editingShopType.value) {
      await shopTypeStore.updateShopType(editingShopType.value.id, data);
      showToast('Shop type updated!', 'success');
    } else {
      await shopTypeStore.createShopType(data);
      showToast('Shop type created!', 'success');
    }
    closeModal();
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to save', 'error');
  }
}

function closeModal() { showModal.value = false; resetForm(); }

async function toggleShopType(type: any) {
  try {
    await shopTypeStore.updateShopType(type.id, { is_active: !type.is_active });
    showToast(`Shop type ${type.is_active ? 'deactivated' : 'activated'}!`, 'success');
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to toggle', 'error');
  }
}

function confirmDelete(type: any) {
  deleteTarget.value = type;
  confirmMessage.value = `Are you sure you want to delete "${type.name}"? This will affect all shops using this type.`;
  showConfirmModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await shopTypeStore.deleteShopType(deleteTarget.value.id);
    showToast('Shop type deleted!', 'success');
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete', 'error');
  } finally { deleteTarget.value = null; }
}

function cancelDelete() { deleteTarget.value = null; }

onMounted(async () => { await loadData(); });
</script>

<style scoped>
.admin-shop-types { padding: 0; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
.page-header h2 { font-size: 18px; font-weight: 600; color: #1a2332; margin: 0; }
.btn-primary { padding: 4px 14px; background: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-primary:hover { background: #047857; }

.filters-bar { display: flex; gap: 6px; padding: 8px 0; flex-wrap: wrap; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; margin-bottom: 12px; align-items: center; }
.filter-input { padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; height: 28px; }
.filter-select { padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; height: 28px; background: white; }
.btn-clear { padding: 4px 10px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; font-size: 12px; height: 28px; }

.loading-text { padding: 20px; text-align: center; color: #6b7280; }
.empty-state { text-align: center; padding: 40px 20px; color: #6b7280; }

.data-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.data-table th { text-align: left; padding: 6px 10px; background: #f9fafb; color: #4b5563; font-weight: 500; font-size: 10px; text-transform: uppercase; border-bottom: 2px solid #e5e7eb; }
.data-table td { padding: 6px 10px; border-bottom: 1px solid #f3f4f6; }
.data-table tr:hover { background: #f9fafb; }

.status-badge { padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; }
.status-badge.active { background: #d1fae5; color: #065f46; }
.status-badge.inactive { background: #fee2e2; color: #991b1b; }

.action-btn { padding: 2px 6px; border: none; border-radius: 3px; cursor: pointer; font-size: 12px; background: transparent; }
.action-btn.edit:hover { background: #d1fae5; }
.action-btn.toggle:hover { background: #fef3c7; }
.action-btn.delete:hover { background: #fee2e2; }

.pagination-wrapper { display: flex; justify-content: center; align-items: center; gap: 12px; padding: 16px 0; margin-top: 12px; border-top: 1px solid #e5e7eb; }
.page-btn { padding: 4px 12px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; font-size: 12px; }
.page-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.page-info { font-size: 13px; color: #4b5563; }

.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.3); z-index: 99998; display: flex; justify-content: center; align-items: center; pointer-events: none; }
.modal-content { background: white; border-radius: 8px; padding: 16px 20px; max-width: 480px; width: 95%; max-height: 90vh; overflow-y: auto; pointer-events: auto; z-index: 99999; }
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
.modal-header h4 { margin: 0; font-size: 15px; font-weight: 600; }
.modal-close { background: none; border: none; font-size: 20px; cursor: pointer; color: #9ca3af; }
.modal-close:hover { color: #ef4444; }
.modal-actions { display: flex; gap: 6px; justify-content: flex-end; margin-top: 12px; }

.form-group { margin-bottom: 10px; }
.form-group label { display: block; font-size: 11px; font-weight: 500; color: #4b5563; margin-bottom: 2px; }
.form-input { width: 100%; padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; }
.form-hint { font-size: 10px; color: #6b7280; display: block; margin-top: 2px; }
.form-check { display: flex; align-items: center; gap: 6px; padding-top: 4px; }
.form-check input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
.form-check label { cursor: pointer; font-size: 12px; color: #4b5563; }

.btn-cancel { padding: 4px 14px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-save { padding: 4px 14px; background: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-save:hover { background: #047857; }

@media (max-width: 600px) {
  .modal-content { max-width: 100%; padding: 12px 16px; }
}
</style>