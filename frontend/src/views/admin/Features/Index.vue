<template>
  <div class="admin-features">
    <div class="page-header">
      <h2>⚙️ Features Management</h2>
      <button class="btn-primary" @click="openCreateModal">➕ Add Feature</button>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
      <input v-model="filters.search" type="text" placeholder="Search features..." class="filter-input" @input="applyFilters" />
      <select v-model="filters.is_active" class="filter-select" @change="applyFilters">
        <option :value="null">All Status</option>
        <option :value="true">Active</option>
        <option :value="false">Inactive</option>
      </select>
      <button class="btn-clear" @click="clearFilters">✕ Clear</button>
    </div>

    <!-- Table -->
    <div v-if="loading" class="loading-text">Loading...</div>
    <div v-else-if="features.length === 0" class="empty-state">No features found</div>
    <table v-else class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Slug</th>
          <th>Description</th>
          <th>Icon</th>
          <th>Shops</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="feature in features" :key="feature.id">
          <td><strong>{{ feature.name }}</strong></td>
          <td>{{ feature.slug }}</td>
          <td>{{ feature.description || '-' }}</td>
          <td>{{ feature.icon || '-' }}</td>
          <td>{{ feature.shops_count || 0 }}</td>
          <td>
            <span class="status-badge" :class="feature.is_active ? 'active' : 'inactive'">
              {{ feature.is_active ? '✅ Active' : '❌ Inactive' }}
            </span>
          </td>
          <td>
            <button class="action-btn edit" @click="editFeature(feature)">✏️</button>
            <button class="action-btn toggle" @click="toggleFeature(feature)">🔄</button>
            <button class="action-btn delete" @click="confirmDelete(feature)">🗑️</button>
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
          <h4>{{ editingFeature ? 'Edit Feature' : 'Add Feature' }}</h4>
          <button class="modal-close" @click="closeModal">×</button>
        </div>
        <form @submit.prevent="saveFeature">
          <div class="form-group">
            <label>Name *</label>
            <input v-model="form.name" class="form-input" required placeholder="e.g. Barcode" />
          </div>
          <div class="form-group">
            <label>Slug *</label>
            <input v-model="form.slug" class="form-input" required placeholder="e.g. barcode" />
            <span class="form-hint">Unique identifier (lowercase, no spaces)</span>
          </div>
          <div class="form-group">
            <label>Icon (Font Awesome class)</label>
            <input v-model="form.icon" class="form-input" placeholder="e.g. fa-solid fa-barcode" />
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea v-model="form.description" class="form-input" rows="2" placeholder="Enter description..."></textarea>
          </div>
          <div class="form-group">
            <label>Config (JSON)</label>
            <textarea v-model="form.config" class="form-input" rows="2" placeholder='{"key": "value"}'></textarea>
            <span class="form-hint">Optional JSON configuration</span>
          </div>
          <div class="form-check">
            <input type="checkbox" v-model="form.is_active" id="featureActive" />
            <label for="featureActive">Active</label>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="closeModal">Cancel</button>
            <button type="submit" class="btn-save">💾 Save</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Confirm Delete -->
    <ConfirmModal v-model="showConfirmModal" title="Delete Feature" :message="confirmMessage" confirm-text="Delete" cancel-text="Cancel" variant="danger" icon="🗑️" @confirm="executeDelete" @cancel="cancelDelete" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useAdminFeatureStore } from '@/stores/admin/feature';
import { useToastStore } from '@/stores/toast';
import ConfirmModal from '@/components/common/ConfirmModal.vue';

const featureStore = useAdminFeatureStore();
const toastStore = useToastStore();
const { showToast } = toastStore;
const { features, pagination, loading } = featureStore;

const filters = ref({ search: '', is_active: null as boolean | null });
const showModal = ref(false);
const showConfirmModal = ref(false);
const editingFeature = ref<any>(null);
const deleteTarget = ref<any>(null);
const confirmMessage = ref('');

const form = ref({
  name: '',
  slug: '',
  icon: '',
  description: '',
  config: '',
  is_active: true,
});

function resetForm() {
  form.value = { name: '', slug: '', icon: '', description: '', config: '', is_active: true };
  editingFeature.value = null;
}

async function loadData() {
  await featureStore.fetchFeatures(filters.value);
}

async function applyFilters() { await loadData(); }
async function clearFilters() { filters.value = { search: '', is_active: null }; await loadData(); }
async function goToPage(page: number) { await featureStore.fetchFeatures({ ...filters.value, page }); }

function openCreateModal() { resetForm(); showModal.value = true; }

function editFeature(feature: any) {
  editingFeature.value = feature;
  form.value = {
    name: feature.name,
    slug: feature.slug,
    icon: feature.icon || '',
    description: feature.description || '',
    config: feature.config ? JSON.stringify(feature.config, null, 2) : '',
    is_active: feature.is_active,
  };
  showModal.value = true;
}

async function saveFeature() {
  if (!form.value.name) { showToast('Name is required', 'warning'); return; }
  if (!form.value.slug) { showToast('Slug is required', 'warning'); return; }

  const data: any = {
    name: form.value.name,
    slug: form.value.slug.toLowerCase().replace(/\s+/g, '-'),
    icon: form.value.icon || null,
    description: form.value.description || null,
    is_active: form.value.is_active,
  };

  // Parse config JSON
  if (form.value.config && form.value.config.trim()) {
    try {
      data.config = JSON.parse(form.value.config);
    } catch (e) {
      showToast('Invalid JSON format for config', 'error');
      return;
    }
  }

  try {
    if (editingFeature.value) {
      await featureStore.updateFeature(editingFeature.value.id, data);
      showToast('Feature updated!', 'success');
    } else {
      await featureStore.createFeature(data);
      showToast('Feature created!', 'success');
    }
    closeModal();
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to save', 'error');
  }
}

function closeModal() { showModal.value = false; resetForm(); }

async function toggleFeature(feature: any) {
  try {
    await featureStore.updateFeature(feature.id, { is_active: !feature.is_active });
    showToast(`Feature ${feature.is_active ? 'deactivated' : 'activated'}!`, 'success');
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to toggle', 'error');
  }
}

function confirmDelete(feature: any) {
  deleteTarget.value = feature;
  confirmMessage.value = `Are you sure you want to delete "${feature.name}"? This will affect all shops using this feature.`;
  showConfirmModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await featureStore.deleteFeature(deleteTarget.value.id);
    showToast('Feature deleted!', 'success');
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete', 'error');
  } finally { deleteTarget.value = null; }
}

function cancelDelete() { deleteTarget.value = null; }

onMounted(async () => { await loadData(); });
</script>

<style scoped>
.admin-features { padding: 0; }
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