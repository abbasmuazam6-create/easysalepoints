<!-- frontend/src/views/settings/Locations.vue -->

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
      <LoadingSpinner :rows="4" :columns="4" text="Loading locations..." />
    </div>

    <!-- Data Table -->
    <DataTable
      v-else
      :data="locations"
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
      empty-message="No locations found"
      @edit="openEditModal"
      @delete="confirmDelete"
    >
      <!-- Name Column -->
      <template #col-name="{ item }">
        <span class="location-name">{{ item.name }}</span>
      </template>

      <!-- Address Column -->
      <template #col-address="{ item }">
        {{ item.address || '-' }}
      </template>

      <!-- Type Column -->
      <template #col-location_type="{ item }">
        <span class="type-badge">{{ item.location_type?.name || '-' }}</span>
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
        <button class="action-btn toggle" @click="toggleLocation(item)">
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

    <!-- Add/Edit Location Modal -->
    <AppModal
      v-model="showModal"
      :title="modalTitle"
      size="sm"
      @close="closeModal"
    >
      <template #body>
        <form @submit.prevent="saveLocation" class="modal-form">
          <div class="form-group">
            <label class="form-label">Name <span class="text-red-500">*</span></label>
            <input
              v-model="form.name"
              type="text"
              class="form-input"
              placeholder="Enter location name"
              required
              autofocus
            />
          </div>

          <div class="form-group">
            <label class="form-label">Address</label>
            <input
              v-model="form.address"
              type="text"
              class="form-input"
              placeholder="Enter address (optional)"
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
          <button type="submit" class="btn-save" :disabled="saving" @click="saveLocation">
            {{ saving ? 'Saving...' : modalTitle }}
          </button>
        </div>
      </template>
    </AppModal>

    <!-- Delete Confirmation -->
    <ConfirmModal
      v-model="showDeleteModal"
      title="Delete Location"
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
import { useLocationStore } from '@/stores/location';
import { useToastStore } from '@/stores/toast';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';

// ============================================================
// STORES
// ============================================================
const locationStore = useLocationStore();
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
  address: '',
  location_type_id: null as number | null,
});

// ============================================================
// COMPUTED
// ============================================================
const locations = computed(() => locationStore.locations || []);
const pagination = computed(() => locationStore.pagination || {
  current_page: 1,
  last_page: 1,
  total: 0,
  per_page: 20,
});

const allSelected = computed(() => {
  if (!locations.value || locations.value.length === 0) return false;
  return selectedIds.value.length === locations.value.length;
});

const modalTitle = computed(() => {
  return editingId.value ? 'Edit Location' : 'Add Location';
});

const deleteMessage = computed(() => {
  return `Are you sure you want to delete "${deleteTarget.value?.name}"? This action cannot be undone.`;
});

const totalData = computed(() => ({
  total: locations.value.length,
}));

const totalFormatters = {
  total: (value: number) => value + ' locations',
};

// ✅ No 'actions' column - DataTable handles it via slot
const columns = [
  { key: 'name', label: 'Name', width: '25%' },
  { key: 'address', label: 'Address', width: '35%' },
  { key: 'location_type', label: 'Type', width: '15%' },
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
async function loadLocations() {
  loading.value = true;
  try {
    await locationStore.fetchLocations();
  } catch (error) {
    console.error('Failed to load locations:', error);
    showToast('Failed to load locations', 'error');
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
    address: item.address || '',
    location_type_id: item.location_type_id || null,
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
    address: '',
    location_type_id: null,
  };
}

async function saveLocation() {
  if (!form.value.name.trim()) {
    error.value = 'Location name is required';
    return;
  }

  saving.value = true;
  error.value = '';

  try {
    const data = {
      name: form.value.name.trim(),
      address: form.value.address || null,
      location_type_id: form.value.location_type_id || null,
    };

    if (editingId.value) {
      await locationStore.updateLocation(editingId.value, data);
      showToast('Location updated successfully!', 'success');
    } else {
      await locationStore.createLocation(data);
      showToast('Location added successfully!', 'success');
    }

    closeModal();
    await loadLocations();
  } catch (err: any) {
    error.value = err.message || 'Failed to save location';
    showToast(error.value, 'error');
  } finally {
    saving.value = false;
  }
}

async function toggleLocation(item: any) {
  try {
    await locationStore.updateLocation(item.id, {
      is_active: !item.is_active,
    });
    showToast(`Location ${item.is_active ? 'deactivated' : 'activated'}!`, 'success');
    await loadLocations();
  } catch (err: any) {
    showToast(err.message || 'Failed to toggle location', 'error');
  }
}

function confirmDelete(item: any) {
  deleteTarget.value = item;
  showDeleteModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;

  try {
    await locationStore.deleteLocation(deleteTarget.value.id);
    showToast('Location deleted successfully!', 'success');
    showDeleteModal.value = false;
    deleteTarget.value = null;
    await loadLocations();
  } catch (err: any) {
    showToast(err.message || 'Failed to delete location', 'error');
  }
}

function cancelDelete() {
  deleteTarget.value = null;
  showDeleteModal.value = false;
}

function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select locations to delete', 'warning');
    return;
  }
  showToast('Bulk delete coming soon', 'info');
}

function toggleAll(checked: boolean) {
  if (!locations.value) return;
  selectedIds.value = checked ? locations.value.map((item: any) => item.id) : [];
}

function refresh() {
  loadLocations();
  showToast('Refreshed!', 'success');
}

function goToPage(page: number) {
  loadLocations();
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadLocations();
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadLocations();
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
.location-name {
  font-weight: 500;
}

.type-badge {
  background: #e0f2fe;
  color: #0369a1;
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 500;
  display: inline-block;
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