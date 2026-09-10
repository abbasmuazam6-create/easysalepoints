<!-- frontend/src/views/settings/ExpenseCategories.vue -->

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
      @add="openAddModal"
      @delete="bulkDelete"
    />

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <LoadingSpinner :rows="4" :columns="3" text="Loading expense categories..." />
    </div>

    <!-- Data Table -->
    <DataTable
      v-else
      :data="categories"
      :columns="columns"
      :selectable="true"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-total="false"
      :show-pagination="false"
      empty-message="No expense categories found"
      @edit="openEditModal"
      @delete="confirmDelete"
    >
      <!-- Name Column -->
      <template #col-name="{ item }">
        <div class="category-name">
          <font-awesome-icon :icon="item.icon || 'fa-solid fa-folder'" class="text-emerald-500 mr-2" />
          {{ item.name }}
        </div>
      </template>

      <!-- Description Column -->
      <template #col-description="{ item }">
        {{ item.description || '-' }}
      </template>

      <!-- Actions -->
      <template #actions="{ item }">
        <button class="action-btn edit" @click="openEditModal(item)">
          <font-awesome-icon icon="fa-solid fa-pen" />
        </button>
        <button class="action-btn delete" @click="confirmDelete(item)">
          <font-awesome-icon icon="fa-solid fa-trash" />
        </button>
      </template>
    </DataTable>

    <!-- ==========================================================
         MODALS
         ========================================================== -->

    <!-- Add Category Modal -->
    <AppModal
      v-model="showAddModal"
      title="Add Expense Category"
      size="sm"
      @close="closeAddModal"
    >
      <template #body>
        <form @submit.prevent="saveCategory" class="modal-form">
          <div class="form-group">
            <label class="form-label">Name <span class="text-red-500">*</span></label>
            <input
              v-model="form.name"
              type="text"
              class="form-input"
              placeholder="Enter category name"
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
          <button type="button" class="btn-cancel" @click="closeAddModal">Cancel</button>
          <button type="submit" class="btn-save" :disabled="saving" @click="saveCategory">
            {{ saving ? 'Saving...' : 'Add Category' }}
          </button>
        </div>
      </template>
    </AppModal>

    <!-- Edit Category Modal -->
    <AppModal
      v-model="showEditModal"
      title="Edit Expense Category"
      size="sm"
      @close="closeEditModal"
    >
      <template #body>
        <form @submit.prevent="updateCategory" class="modal-form">
          <div class="form-group">
            <label class="form-label">Name <span class="text-red-500">*</span></label>
            <input
              v-model="editForm.name"
              type="text"
              class="form-input"
              placeholder="Enter category name"
              required
            />
          </div>

          <div class="form-group">
            <label class="form-label">Description</label>
            <input
              v-model="editForm.description"
              type="text"
              class="form-input"
              placeholder="Enter description (optional)"
            />
          </div>

          <div v-if="editError" class="error-message">
            {{ editError }}
          </div>
        </form>
      </template>

      <template #footer>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-cancel" @click="closeEditModal">Cancel</button>
          <button type="submit" class="btn-save" :disabled="saving" @click="updateCategory">
            {{ saving ? 'Saving...' : 'Update' }}
          </button>
        </div>
      </template>
    </AppModal>

    <!-- Delete Confirmation -->
    <ConfirmModal
      v-model="showDeleteModal"
      title="Delete Category"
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
import { useExpenseCategoryStore } from '@/stores/expenseCategory';
import { useToastStore } from '@/stores/toast';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';

// ============================================================
// STORES
// ============================================================
const expenseCategoryStore = useExpenseCategoryStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const loading = ref(false);
const saving = ref(false);
const showAddModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const editingId = ref<number | null>(null);
const deleteTarget = ref<any>(null);
const selectedIds = ref<number[]>([]);
const error = ref('');

const form = ref({
  name: '',
  description: '',
});

const editForm = ref({
  id: null as number | null,
  name: '',
  description: '',
});

const editError = ref('');

// ============================================================
// COMPUTED
// ============================================================
const categories = computed(() => expenseCategoryStore.categories || []);

const allSelected = computed(() => {
  if (!categories.value || categories.value.length === 0) return false;
  return selectedIds.value.length === categories.value.length;
});

const deleteMessage = computed(() => {
  return `Are you sure you want to delete "${deleteTarget.value?.name}"? This action cannot be undone.`;
});

// ✅ No 'actions' column - DataTable handles it via slot
const columns = [
  { key: 'name', label: 'Category Name', width: '40%' },
  { key: 'description', label: 'Description', width: '50%' },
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
async function loadCategories() {
  loading.value = true;
  try {
    await expenseCategoryStore.fetchCategories();
  } catch (error) {
    console.error('Failed to load expense categories:', error);
    showToast('Failed to load categories', 'error');
  } finally {
    loading.value = false;
  }
}

function openAddModal() {
  editingId.value = null;
  form.value = {
    name: '',
    description: '',
  };
  error.value = '';
  showAddModal.value = true;
}

function openEditModal(item: any) {
  editingId.value = item.id;
  editForm.value = {
    id: item.id,
    name: item.name || '',
    description: item.description || '',
  };
  editError.value = '';
  showEditModal.value = true;
}

function closeAddModal() {
  showAddModal.value = false;
}

function closeEditModal() {
  showEditModal.value = false;
}

async function saveCategory() {
  if (!form.value.name.trim()) {
    error.value = 'Category name is required';
    return;
  }

  saving.value = true;
  error.value = '';

  try {
    const data = {
      name: form.value.name.trim(),
      description: form.value.description || null,
    };

    await expenseCategoryStore.createCategory(data);
    showToast('Category added successfully!', 'success');
    closeAddModal();
    await loadCategories();
  } catch (err: any) {
    error.value = err.message || 'Failed to add category';
    showToast(error.value, 'error');
  } finally {
    saving.value = false;
  }
}

async function updateCategory() {
  if (!editForm.value.name.trim()) {
    editError.value = 'Category name is required';
    return;
  }

  saving.value = true;
  editError.value = '';

  try {
    const data = {
      name: editForm.value.name.trim(),
      description: editForm.value.description || null,
    };

    await expenseCategoryStore.updateCategory(editForm.value.id!, data);
    showToast('Category updated successfully!', 'success');
    closeEditModal();
    await loadCategories();
  } catch (err: any) {
    editError.value = err.message || 'Failed to update category';
    showToast(editError.value, 'error');
  } finally {
    saving.value = false;
  }
}

function confirmDelete(item: any) {
  deleteTarget.value = item;
  showDeleteModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;

  try {
    await expenseCategoryStore.deleteCategory(deleteTarget.value.id);
    showToast('Category deleted successfully!', 'success');
    showDeleteModal.value = false;
    deleteTarget.value = null;
    await loadCategories();
  } catch (err: any) {
    showToast(err.message || 'Failed to delete category', 'error');
  }
}

function cancelDelete() {
  deleteTarget.value = null;
  showDeleteModal.value = false;
}

function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select categories to delete', 'warning');
    return;
  }
  // Implement bulk delete in store
  showToast('Bulk delete coming soon', 'info');
}

function toggleAll(checked: boolean) {
  if (!categories.value) return;
  selectedIds.value = checked ? categories.value.map((item: any) => item.id) : [];
}

function refresh() {
  loadCategories();
  showToast('Refreshed!', 'success');
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadCategories();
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
.category-name {
  display: flex;
  align-items: center;
  font-weight: 500;
}

/* ============================================================
   FORM STYLES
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

.action-btn.edit {
  color: #059669;
}

.action-btn.edit:hover {
  background: #d1fae5;
  color: #047857;
}

.action-btn.delete {
  color: #dc2626;
}

.action-btn.delete:hover {
  background: #fee2e2;
  color: #b91c1c;
}
</style>