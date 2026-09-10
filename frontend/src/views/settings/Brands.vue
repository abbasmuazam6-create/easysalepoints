<!-- frontend/src/views/settings/Brands.vue -->

<template>
  <div class="settings-page">
    <!-- Action Bar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="refresh"
      @add="openCreateModal"
      @delete="bulkDelete"
    />

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <LoadingSpinner :rows="4" :columns="4" text="Loading brands..." />
    </div>

    <!-- Data Table -->
    <DataTable
      v-else
      :data="brands"
      :columns="columns"
      :selectable="true"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-pagination="true"
      :pagination="pagination"
      :items-per-page="perPage"
      @update:items-per-page="updatePerPage"
      @page-change="goToPage"
      empty-message="No brands found"
      @edit="openEditModal"
      @delete="confirmDelete"
    >
      <!-- Name Column -->
      <template #col-name="{ item }">
        <span class="brand-name">{{ item.name }}</span>
      </template>

      <!-- Slug Column -->
      <template #col-slug="{ item }">
        <code class="slug-code">{{ item.slug }}</code>
      </template>

      <!-- Products Count -->
      <template #col-products_count="{ item }">
        <span class="product-count">{{ item.products_count || 0 }}</span>
      </template>

      <!-- Status Column -->
      <template #col-status="{ item }">
        <span class="status-badge" :class="item.is_active ? 'active' : 'inactive'">
          {{ item.is_active ? 'Active' : 'Inactive' }}
        </span>
      </template>

      <!-- Actions -->
      <template #actions="{ item }">
        <button class="action-btn edit" @click="openEditModal(item)">
          <font-awesome-icon icon="fa-solid fa-pen" />
        </button>
        <button class="action-btn toggle" @click="toggleBrand(item)">
          <font-awesome-icon :icon="item.is_active ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle'" />
        </button>
        <button class="action-btn delete" @click="confirmDelete(item)">
          <font-awesome-icon icon="fa-solid fa-trash" />
        </button>
      </template>
    </DataTable>


    <!-- ==========================================================
         MODALS
         ========================================================== -->

    <!-- Add/Edit Brand Modal -->
    <AppModal
      v-model="showModal"
      :title="modalTitle"
      size="sm"
      @close="closeModal"
    >
      <template #body>
        <form @submit.prevent="saveBrand" class="modal-form">
          <div class="form-group">
            <label class="form-label">Name <span class="text-red-500">*</span></label>
            <input
              v-model="form.name"
              type="text"
              class="form-input"
              placeholder="Enter brand name"
              required
              autofocus
            />
          </div>

          <div class="form-group">
            <label class="form-label">Description</label>
            <input
              v-model="form.description"
              type="text"
              class="form-input"
              placeholder="Enter description (optional)"
            />
          </div>

          <div v-if="error" class="error-message">
            {{ error }}
          </div>
        </form>
      </template>

      <template #footer>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-cancel" @click="closeModal">Cancel</button>
          <button type="submit" class="btn-save" :disabled="saving" @click="saveBrand">
            {{ saving ? 'Saving...' : modalTitle }}
          </button>
        </div>
      </template>
    </AppModal>

    <!-- Delete Confirmation -->
    <ConfirmModal
      v-model="showDeleteModal"
      title="Delete Brand"
      :message="deleteMessage"
      confirm-text="Delete"
      cancel-text="Cancel"
      variant="danger"
      @confirm="executeDelete"
      @cancel="cancelDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useBrandStore } from '@/stores/brand';
import { useToastStore } from '@/stores/toast';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';

// ============================================================
// STORES
// ============================================================
const brandStore = useBrandStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const loading = ref(false);
const saving = ref(false);
const showModal = ref(false);
const showDeleteModal = ref(false);
const editingId = ref<number | null>(null);
const deleteTarget = ref<any>(null);
const selectedIds = ref<number[]>([]);
const perPage = ref(20);
const error = ref('');

const form = ref({
  name: '',
  description: '',
});

// ============================================================
// COMPUTED
// ============================================================
const brands = computed(() => brandStore.brands || []);
const pagination = computed(() => brandStore.pagination || {
  current_page: 1,
  last_page: 1,
  total: 0,
  per_page: 20,
});

const allSelected = computed(() => {
  if (!brands.value || brands.value.length === 0) return false;
  return selectedIds.value.length === brands.value.length;
});

const modalTitle = computed(() => {
  return editingId.value ? 'Edit Brand' : 'Add Brand';
});

const deleteMessage = computed(() => {
  return `Are you sure you want to delete "${deleteTarget.value?.name}"? This action cannot be undone.`;
});

const totalData = computed(() => ({
  total: brands.value.length,
}));

const totalFormatters = {
  total: (value: number) => value + ' brands',
};

const columns = [
  { key: 'name', label: 'Name', width: '25%' },
  { key: 'slug', label: 'Slug', width: '20%' },
  { key: 'description', label: 'Description', width: '25%' },
  { key: 'products_count', label: 'Products', width: '10%', align: 'center' },
  { key: 'status', label: 'Status', width: '10%', align: 'center' },
];

// ============================================================
// ACTION BAR CONFIG
// ============================================================
const actions = [
  {
    key: 'add',
    label: 'Add',
    icon: 'fa-solid fa-plus',
    class: 'add',
    event: 'add',
    requiresSelection: false,
  },
  {
    key: 'delete',
    label: 'Delete',
    icon: 'fa-solid fa-trash',
    class: 'delete',
    event: 'delete',
    requiresSelection: true,
  },
];

// ============================================================
// METHODS
// ============================================================
async function loadBrands() {
  loading.value = true;
  try {
    await brandStore.fetchBrands();
  } catch (error) {
    console.error('Failed to load brands:', error);
    showToast('Failed to load brands', 'error');
  } finally {
    loading.value = false;
  }
}

function openCreateModal() {
  editingId.value = null;
  resetForm();
  error.value = '';
  showModal.value = true;
}

function openEditModal(item: any) {
  editingId.value = item.id;
  form.value = {
    name: item.name || '',
    description: item.description || '',
  };
  error.value = '';
  showModal.value = true;
}

function closeModal() {
  showModal.value = false;
  resetForm();
}

function resetForm() {
  form.value = {
    name: '',
    description: '',
  };
}

async function saveBrand() {
  if (!form.value.name.trim()) {
    error.value = 'Brand name is required';
    return;
  }

  saving.value = true;
  error.value = '';

  try {
    const data = {
      name: form.value.name.trim(),
      description: form.value.description || null,
    };

    if (editingId.value) {
      await brandStore.updateBrand(editingId.value, data);
      showToast('Brand updated successfully!', 'success');
    } else {
      await brandStore.createBrand(data);
      showToast('Brand added successfully!', 'success');
    }

    closeModal();
    await loadBrands();
  } catch (err: any) {
    error.value = err.message || 'Failed to save brand';
    showToast(error.value, 'error');
  } finally {
    saving.value = false;
  }
}

async function toggleBrand(item: any) {
  try {
    await brandStore.updateBrand(item.id, {
      is_active: !item.is_active,
    });
    showToast(`Brand ${item.is_active ? 'deactivated' : 'activated'}!`, 'success');
    await loadBrands();
  } catch (err: any) {
    showToast(err.message || 'Failed to toggle brand', 'error');
  }
}

function confirmDelete(item: any) {
  deleteTarget.value = item;
  showDeleteModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;

  try {
    await brandStore.deleteBrand(deleteTarget.value.id);
    showToast('Brand deleted successfully!', 'success');
    showDeleteModal.value = false;
    deleteTarget.value = null;
    await loadBrands();
  } catch (err: any) {
    showToast(err.message || 'Failed to delete brand', 'error');
  }
}

function cancelDelete() {
  deleteTarget.value = null;
  showDeleteModal.value = false;
}

function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select brands to delete', 'warning');
    return;
  }
  showToast('Bulk delete coming soon', 'info');
}

function toggleAll(checked: boolean) {
  if (!brands.value) return;
  selectedIds.value = checked ? brands.value.map((item: any) => item.id) : [];
}

function refresh() {
  loadBrands();
  showToast('Refreshed!', 'success');
}

function goToPage(page: number) {
  loadBrands();
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadBrands();
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadBrands();
});
</script>

<style scoped>
.settings-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  padding: 0;
  overflow: hidden;
}

.loading-state {
  flex: 1;
  min-height: 200px;
}

/* ============================================================
   TABLE STYLES
   ============================================================ */
.brand-name {
  font-weight: 500;
}

.slug-code {
  background: #f3f4f6;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 11px;
  color: #4b5563;
}

.product-count {
  font-weight: 500;
  color: #059669;
}

/* ============================================================
   STATUS BADGE
   ============================================================ */
.status-badge {
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 500;
  display: inline-block;
}

.status-badge.active {
  background: #dcfce7;
  color: #166534;
}

.status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

/* ============================================================
   ACTION BUTTONS
   ============================================================ */
.action-btn {
  padding: 3px 6px;
  border: none;
  border-radius: 3px;
  cursor: pointer;
  font-size: 11px;
  background: transparent;
  transition: all 0.2s;
  color: #4b5563;
}

.action-btn.edit:hover {
  background: #dbeafe;
  color: #1d4ed8;
}

.action-btn.toggle:hover {
  background: #fef3c7;
  color: #92400e;
}

.action-btn.delete:hover {
  background: #fee2e2;
  color: #dc2626;
}

/* ============================================================
   MODAL FORM
   ============================================================ */
.modal-form {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 0;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.form-label {
  font-size: 10px;
  font-weight: 600;
  color: #374151;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  margin: 0;
}

.text-red-500 {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  transition: all 0.2s;
  background: #ffffff;
  height: 28px;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.error-message {
  color: #dc2626;
  font-size: 11px;
  background: #fef2f2;
  padding: 4px 8px;
  border-radius: 4px;
  border: 1px solid #fecaca;
}

/* ============================================================
   BUTTONS
   ============================================================ */
.btn-cancel {
  padding: 3px 12px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  color: #374151;
  transition: all 0.2s;
  height: 26px;
}

.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 3px 14px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  transition: all 0.2s;
  height: 26px;
}

.btn-save:hover:not(:disabled) {
  background: #047857;
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.flex {
  display: flex;
}

.justify-end {
  justify-content: flex-end;
}

.gap-2 {
  gap: 6px;
}
</style>