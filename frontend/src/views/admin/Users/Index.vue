<template>
  <div class="admin-users">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Users Management</h2>
      <span class="item-count">{{ users.length }} users</span>
    </div>

    <!-- ActionBar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :loading="loading"
      @add="openCreateModal"
      @refresh="refreshData"
    />

    <!-- FilterBar -->
    <FilterBar
      :filters="filters"
      :filter-fields="filterFields"
      search-placeholder="Search users by name, email, or phone..."
      @filter-change="applyFilters"
      @clear="clearFilters"
    />

    <!-- Info Bar -->
    <div class="info-bar">
      <span class="info-text">
        <font-awesome-icon icon="fa-solid fa-clock" />
        Last updated: {{ lastUpdated }}
      </span>
      <span class="info-text">
        Total: {{ users.length }} users
      </span>
    </div>

    <!-- Loading State -->
    <LoadingSpinner v-if="loading" />

    <!-- Empty State -->
    <div v-else-if="!users || users.length === 0" class="empty-state">
      <div class="empty-icon">No users found</div>
      <h4>{{ emptyMessage }}</h4>
      <p>{{ emptySubMessage }}</p>
    </div>

    <!-- DataTable -->
    <DataTable
      v-else
      :data="users"
      :columns="columns"
      :loading="loading"
      :selectable="true"
      :selected-ids="selectedIds"
      :show-actions="true"
      :show-total="true"
      empty-message="No users found"
      @update:selected-ids="selectedIds = $event"
      @edit="editUser"
      @delete="confirmDelete"
    >
      <!-- Custom: Name -->
      <template #col-name="{ item }">
        <div class="user-name-cell">
          <span class="user-name">{{ item.name }}</span>
        </div>
      </template>

      <!-- Custom: Roles -->
      <template #col-roles="{ item }">
        <span v-if="item.roles && item.roles.length > 0">
          <span v-for="role in item.roles" :key="role.id" class="role-badge">
            {{ role.name }}
          </span>
        </span>
        <span v-else class="text-muted">None</span>
      </template>

      <!-- Custom: Shops -->
      <template #col-shops="{ item }">
        <span v-if="item.assigned_shops && item.assigned_shops.length > 0">
          <span v-for="shop in item.assigned_shops" :key="shop.id" class="shop-badge">
            {{ shop.name }}
          </span>
        </span>
        <span v-else class="text-muted">None</span>
      </template>

      <!-- Custom: Status -->
      <template #col-status="{ item }">
        <span class="status-badge" :class="item.is_active ? 'active' : 'inactive'">
          {{ item.is_active ? 'Active' : 'Inactive' }}
        </span>
      </template>

      <!-- Custom Actions -->
      <template #col-actions="{ item }">
        <div class="action-buttons">
          <button class="action-btn edit" @click.stop="editUser(item)" title="Edit">
            <font-awesome-icon icon="fa-solid fa-pen" />
          </button>
          <button class="action-btn toggle" @click.stop="toggleUser(item)" title="Toggle Status">
            <font-awesome-icon icon="fa-solid fa-toggle-on" />
          </button>
          <button class="action-btn delete" @click.stop="confirmDelete(item)" title="Delete">
            <font-awesome-icon icon="fa-solid fa-trash" />
          </button>
        </div>
      </template>

      <!-- Sticky Total Row -->
      <template #total-row>
        <tr class="total-row">
          <td colspan="2">
            <strong>Total Users</strong>
          </td>
          <td></td>
          <td></td>
          <td></td>
          <td>
            <strong>{{ users.length }}</strong>
          </td>
          <td></td>
        </tr>
      </template>
    </DataTable>

    <!-- Pagination -->
    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <button
        class="page-btn"
        :disabled="pagination.current_page <= 1"
        @click="goToPage(pagination.current_page - 1)"
      >
        <font-awesome-icon icon="fa-solid fa-chevron-left" />
      </button>
      <span class="page-info">
        Page {{ pagination.current_page }} of {{ pagination.last_page }}
      </span>
      <button
        class="page-btn"
        :disabled="pagination.current_page >= pagination.last_page"
        @click="goToPage(pagination.current_page + 1)"
      >
        <font-awesome-icon icon="fa-solid fa-chevron-right" />
      </button>
    </div>

    <!-- Create/Edit Modal -->
    <AppModal
      v-model="showModal"
      :title="editingUser ? 'Edit User' : 'Add User'"
      size="md"
      @close="closeModal"
    >
      <template #body>
        <form @submit.prevent="saveUser">
          <div class="form-group">
            <label>Name <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" required />
          </div>

          <div class="form-group">
            <label>Email <span class="required">*</span></label>
            <input v-model="form.email" type="email" class="form-input" required />
          </div>

          <div class="form-group">
            <label>Password {{ editingUser ? '(leave blank to keep current)' : '' }} <span v-if="!editingUser" class="required">*</span></label>
            <input v-model="form.password" type="password" class="form-input" :required="!editingUser" />
            <span v-if="!editingUser" class="form-hint">Minimum 6 characters</span>
          </div>

          <div class="form-group">
            <label>Phone</label>
            <input v-model="form.phone" class="form-input" />
          </div>

          <div class="form-group">
            <label>Role <span class="required">*</span></label>
            <select v-model="form.role" class="form-input" required>
              <option value="">Select Role</option>
              <option v-for="role in createRoles" :key="role.id" :value="role.slug">
                {{ role.name }}
              </option>
            </select>
          </div>

          <div class="form-group" v-if="form.role !== 'executive' && form.role !== 'super_admin'">
            <label>Assign to Shop</label>
            <select v-model="form.shop_id" class="form-input">
              <option :value="null">None</option>
              <option v-for="shop in shopList" :key="shop.id" :value="shop.id">
                {{ shop.name }}
              </option>
            </select>
            <span class="form-hint">Regular users can only be assigned to one shop via this field. Use Shop Detail page for multiple shop assignments.</span>
          </div>

          <div v-if="form.role === 'executive'" class="form-info">
            <font-awesome-icon icon="fa-solid fa-info-circle" />
            <span>Executive users are assigned to shops from the Shop Detail page.</span>
          </div>

          <div v-if="form.role === 'super_admin'" class="form-info">
            <font-awesome-icon icon="fa-solid fa-info-circle" />
            <span>Super Admin has access to ALL shops and the Admin Panel.</span>
          </div>

          <div class="form-check">
            <input type="checkbox" v-model="form.is_active" id="userActive" />
            <label for="userActive">Active</label>
          </div>

          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="closeModal">Cancel</button>
            <button type="submit" class="btn-save" :disabled="saving">
              <font-awesome-icon icon="fa-solid fa-save" />
              {{ saving ? 'Saving...' : 'Save' }}
            </button>
          </div>
        </form>
      </template>
    </AppModal>

    <!-- Confirm Delete -->
    <ConfirmModal
      v-model="showConfirmModal"
      title="Delete User"
      :message="confirmMessage"
      confirm-text="Delete"
      cancel-text="Cancel"
      variant="danger"
      icon="fa-solid fa-trash"
      @confirm="executeDelete"
      @cancel="cancelDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, onActivated, computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAdminUserStore } from '@/stores/admin/user';
import { useAdminShopStore } from '@/stores/admin/shop';
import { useToastStore } from '@/stores/toast';
import ActionBar from '@/components/common/ActionBar.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import DataTable from '@/components/common/DataTable.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import AppModal from '@/components/common/AppModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import api from '@/api';

// Types
interface User {
  id: number;
  name: string;
  email: string;
  phone?: string;
  is_active: boolean;
  roles?: Role[];
  assigned_shops?: Shop[];
  shop_id?: number | null;
}

interface Role {
  id: number;
  name: string;
  slug: string;
}

interface Shop {
  id: number;
  name: string;
}

// ============================================================
// STORES & ROUTER
// ============================================================
const route = useRoute();
const userStore = useAdminUserStore();
const shopStore = useAdminShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED STORE VALUES
// ============================================================
const users = computed(() => userStore.users);
const pagination = computed(() => userStore.pagination);
const loading = computed(() => userStore.loading);

// ============================================================
// STATE
// ============================================================
const selectedIds = ref<number[]>([]);
const saving = ref(false);
const showModal = ref(false);
const showConfirmModal = ref(false);
const editingUser = ref<User | null>(null);
const deleteTarget = ref<User | null>(null);
const confirmMessage = ref('');
const shopList = ref<Shop[]>([]);
const availableRoles = ref<Role[]>([]);
const createRoles = ref<Role[]>([]);
const lastUpdated = ref('');

// Filters
const filters = ref({
  search: '',
  role: '',
});

// Form
const form = ref({
  name: '',
  email: '',
  password: '',
  phone: '',
  role: '',
  shop_id: null as number | null,
  is_active: true,
});

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => {
  return [
    {
      key: 'add',
      label: 'Add User',
      icon: 'fa-solid fa-plus',
      class: 'add',
      event: 'add',
      requiresSelection: false,
    },
  ];
});

// ============================================================
// FILTER FIELDS
// ============================================================
const filterFields = computed(() => {
  return [
    {
      key: 'role',
      label: 'Role',
      type: 'select',
      options: [
        { value: '', label: 'All Roles' },
        ...availableRoles.value.map(role => ({
          value: role.slug,
          label: role.name,
        })),
      ],
    },
  ];
});

// ============================================================
// TABLE COLUMNS
// ============================================================
const columns = computed(() => {
  return [
    { key: 'name', label: 'Name', width: '15%' },
    { key: 'email', label: 'Email', width: '18%' },
    { key: 'phone', label: 'Phone', width: '12%' },
    { key: 'roles', label: 'Role', width: '15%' },
    { key: 'shops', label: 'Assigned Shops', width: '20%' },
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
    { key: 'actions', label: 'Actions', width: '10%' },
  ];
});

// ============================================================
// COMPUTED
// ============================================================
const emptyMessage = computed(() => {
  if (filters.value.search || filters.value.role) {
    return 'No users match your filters';
  }
  return 'No users found';
});

const emptySubMessage = computed(() => {
  if (filters.value.search || filters.value.role) {
    return 'Try adjusting your filters';
  }
  return 'Click "Add User" to create your first user';
});

// ============================================================
// METHODS
// ============================================================
function resetForm() {
  form.value = {
    name: '',
    email: '',
    password: '',
    phone: '',
    role: '',
    shop_id: null,
    is_active: true,
  };
  editingUser.value = null;
}

function updateLastUpdated() {
  const now = new Date();
  lastUpdated.value = now.toLocaleTimeString();
}

function applyFilters(newFilters: any) {
  filters.value = { ...filters.value, ...newFilters };
  loadData();
}

function clearFilters() {
  filters.value = { search: '', role: '' };
  loadData();
}

async function loadRoles() {
  try {
    const response = await api.get('/admin/roles');
    
    if (response.data?.success && response.data?.data) {
      availableRoles.value = response.data.data;
      createRoles.value = response.data.data.filter((r: any) => 
        ['super_admin', 'executive', 'regular'].includes(r.slug)
      );
    } else {
      // Fallback roles
      availableRoles.value = [
        { id: 1, slug: 'super_admin', name: 'Super Admin' },
        { id: 2, slug: 'shop_admin', name: 'Shop Admin' },
        { id: 3, slug: 'manager', name: 'Manager' },
        { id: 4, slug: 'cashier', name: 'Cashier' },
        { id: 5, slug: 'viewer', name: 'Viewer' },
        { id: 6, slug: 'executive', name: 'Executive' },
      ];
      createRoles.value = [
        { id: 1, slug: 'super_admin', name: 'Super Admin' },
        { id: 6, slug: 'executive', name: 'Executive' },
        { id: 7, slug: 'regular', name: 'Regular' },
      ];
    }
  } catch (error: any) {
    // Fallback roles
    availableRoles.value = [
      { id: 1, slug: 'super_admin', name: 'Super Admin' },
      { id: 2, slug: 'shop_admin', name: 'Shop Admin' },
      { id: 3, slug: 'manager', name: 'Manager' },
      { id: 4, slug: 'cashier', name: 'Cashier' },
      { id: 5, slug: 'viewer', name: 'Viewer' },
      { id: 6, slug: 'executive', name: 'Executive' },
    ];
    createRoles.value = [
      { id: 1, slug: 'super_admin', name: 'Super Admin' },
      { id: 6, slug: 'executive', name: 'Executive' },
      { id: 7, slug: 'regular', name: 'Regular' },
    ];
  }
}

async function loadShops() {
  try {
    const response = await api.get('/admin/shops', {
      params: { is_active: true }
    });
    
    if (response.data?.data?.data) {
      shopList.value = response.data.data.data;
    } else if (response.data?.data) {
      shopList.value = Array.isArray(response.data.data) ? response.data.data : [];
    } else {
      shopList.value = [];
    }
  } catch (error: any) {
    shopList.value = [];
  }
}

async function loadData() {
  try {
    await userStore.fetchUsers(filters.value);
    await Promise.all([loadShops(), loadRoles()]);
    updateLastUpdated();
  } catch (error: any) {
    showToast(error.message || 'Failed to load data', 'error');
  }
}

async function refreshData() {
  if (loading.value) return;
  await loadData();
  showToast('Data refreshed!', 'success');
}

async function goToPage(page: number) {
  await userStore.fetchUsers({ ...filters.value, page });
}

function openCreateModal() {
  resetForm();
  showModal.value = true;
}

function editUser(user: any) {
  editingUser.value = user;
  form.value = {
    ...user,
    password: '',
    role: user.roles?.[0]?.slug || '',
    shop_id: user.shop_id || null,
  };
  showModal.value = true;
}

async function saveUser() {
  if (!form.value.name) {
    showToast('Name is required', 'warning');
    return;
  }
  if (!form.value.email) {
    showToast('Email is required', 'warning');
    return;
  }
  if (!form.value.role) {
    showToast('Role is required', 'warning');
    return;
  }
  if (!editingUser.value) {
    if (!form.value.password) {
      showToast('Password is required', 'warning');
      return;
    }
    if (form.value.password.length < 6) {
      showToast('Password must be at least 6 characters', 'warning');
      return;
    }
  }

  saving.value = true;

  try {
    const userData: any = {
      name: form.value.name,
      email: form.value.email,
      phone: form.value.phone || null,
      role: form.value.role,
      shop_id: form.value.shop_id,
      is_active: form.value.is_active,
    };

    if (form.value.password) {
      userData.password = form.value.password;
    }

    if (editingUser.value) {
      await userStore.updateUser(editingUser.value.id, userData);
      showToast('User updated successfully!', 'success');
    } else {
      await userStore.createUser(userData);
      showToast('User created successfully!', 'success');
    }

    closeModal();
    await loadData();
  } catch (error: any) {
    if (error.response?.data?.errors) {
      const errors = error.response.data.errors;
      const firstError = Object.values(errors).flat()[0];
      showToast(firstError || 'Validation failed', 'error');
    } else {
      showToast(error.response?.data?.message || 'Failed to save user', 'error');
    }
  } finally {
    saving.value = false;
  }
}

function closeModal() {
  showModal.value = false;
  resetForm();
}

async function toggleUser(user: any) {
  try {
    await userStore.updateUser(user.id, { is_active: !user.is_active });
    showToast(`User ${user.is_active ? 'deactivated' : 'activated'} successfully!`, 'success');
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to toggle status', 'error');
  }
}

function confirmDelete(user: any) {
  deleteTarget.value = user;
  confirmMessage.value = `Are you sure you want to delete "${user.name}"? This action cannot be undone.`;
  showConfirmModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await userStore.deleteUser(deleteTarget.value.id);
    showToast('User deleted successfully!', 'success');
    showConfirmModal.value = false;
    deleteTarget.value = null;
    selectedIds.value = [];
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete user', 'error');
  }
}

function cancelDelete() {
  deleteTarget.value = null;
  showConfirmModal.value = false;
}

// ============================================================
// WATCHERS
// ============================================================
watch(() => route.path, (newPath) => {
  if (newPath === '/admin/users') {
    loadData();
  }
});

onActivated(() => {
  loadData();
});

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(async () => {
  await loadData();
});
</script>

<style scoped>
.admin-users { padding: 0; }

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.page-header h2 {
  font-size: 18px;
  font-weight: 600;
  color: #1a2332;
  margin: 0;
}
.item-count {
  font-size: 14px;
  color: #6b7280;
}

.info-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  font-size: 11px;
  color: #6b7280;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 12px;
}
.info-text {
  display: flex;
  align-items: center;
  gap: 4px;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
}
.empty-icon {
  font-size: 48px;
  margin-bottom: 12px;
}
.empty-state h4 {
  font-size: 18px;
  color: #1a2332;
  margin-bottom: 8px;
}
.empty-state p {
  color: #6b7280;
  font-size: 14px;
}

.user-name {
  font-weight: 500;
  color: #1a2332;
}

.role-badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 10px;
  font-weight: 500;
  background: #e0e7ff;
  color: #1e40af;
  margin-right: 4px;
  margin-bottom: 2px;
}
.shop-badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 10px;
  font-weight: 500;
  background: #d1fae5;
  color: #065f46;
  margin-right: 4px;
  margin-bottom: 2px;
}
.text-muted {
  color: #9ca3af;
  font-size: 12px;
}

.status-badge {
  padding: 2px 10px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 500;
}
.status-badge.active {
  background: #d1fae5;
  color: #065f46;
}
.status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

/* Action Buttons */
.action-buttons {
  display: flex;
  gap: 4px;
}
.action-btn {
  padding: 4px 8px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  transition: all 0.2s;
  background: transparent;
}
.action-btn:hover {
  transform: scale(1.1);
}
.action-btn.edit:hover {
  background: #d1fae5;
}
.action-btn.toggle:hover {
  background: #fef3c7;
}
.action-btn.delete:hover {
  background: #fee2e2;
}

/* Total Row */
.total-row {
  background: #f8fafc !important;
  font-weight: 600;
}
.total-row td {
  padding: 10px 12px !important;
  border-top: 2px solid #e5e7eb;
  font-size: 13px;
}
.total-row:hover {
  background: #f8fafc !important;
}

/* Pagination */
.pagination-wrapper {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  padding: 16px 0;
  margin-top: 12px;
  border-top: 1px solid #e5e7eb;
}
.page-btn {
  padding: 4px 12px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  transition: all 0.2s;
}
.page-btn:hover:not(:disabled) {
  background: #e5e7eb;
}
.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.page-info {
  font-size: 13px;
  color: #4b5563;
}

/* Form */
.form-group {
  margin-bottom: 12px;
}
.form-group label {
  display: block;
  font-size: 11px;
  font-weight: 500;
  color: #4b5563;
  margin-bottom: 2px;
}
.required {
  color: #ef4444;
}
.form-input {
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
}
.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}
.form-hint {
  font-size: 10px;
  color: #9ca3af;
  display: block;
  margin-top: 2px;
}
.form-check {
  display: flex;
  align-items: center;
  gap: 8px;
  padding-top: 4px;
}
.form-check input[type="checkbox"] {
  width: 16px;
  height: 16px;
  cursor: pointer;
}
.form-check label {
  cursor: pointer;
  font-size: 13px;
  color: #4b5563;
}
.form-info {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: #f0fdf4;
  border-radius: 6px;
  border: 1px solid #d1fae5;
  font-size: 12px;
  color: #065f46;
  margin-bottom: 10px;
}
.form-info svg {
  color: #059669;
}

/* Modal Actions */
.modal-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  margin-top: 16px;
}

.btn-cancel {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  transition: all 0.2s;
}
.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 6px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}
.btn-save:hover:not(:disabled) {
  background: #047857;
}
.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Animations */
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>