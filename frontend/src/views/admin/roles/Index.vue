<template>
  <div class="admin-roles">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Roles & Permissions</h2>
      <span class="item-count">{{ filteredRoles.length }} roles</span>
    </div>

    <!-- ActionBar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :loading="loading"
      @add="openCreateModal"
      @delete="handleBulkDelete"
      @refresh="refreshData"
    />

    <!-- FilterBar -->
    <FilterBar
      :filters="filters"
      :filter-fields="filterFields"
      search-placeholder="Search roles by name or slug..."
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
        Total: {{ filteredRoles.length }} roles
      </span>
    </div>

    <!-- Loading State -->
    <LoadingSpinner v-if="loading" />

    <!-- Empty State -->
    <div v-else-if="filteredRoles.length === 0" class="empty-state">
      <div class="empty-icon">No roles found</div>
      <h4>{{ emptyMessage }}</h4>
      <p>{{ emptySubMessage }}</p>
    </div>

    <!-- DataTable -->
    <DataTable
      v-else
      :data="filteredRoles"
      :columns="columns"
      :loading="loading"
      :selectable="true"
      :selected-ids="selectedIds"
      :show-actions="true"
      :show-total="true"
      empty-message="No roles found"
      @update:selected-ids="selectedIds = $event"
      @edit="openEditTab"
      @delete="confirmDeleteAction"
    >
      <!-- Custom: Role Name -->
      <template #col-name="{ item }">
        <div class="role-name-cell">
          <span class="role-icon">{{ getRoleIcon(item.slug) }}</span>
          <span class="role-name">{{ item.name }}</span>
          <span v-if="item.is_system" class="system-badge">System</span>
        </div>
      </template>

      <!-- Custom: Permissions -->
      <template #col-permissions="{ item }">
        <span class="permissions-count">{{ item.permissions?.length || 0 }}</span>
        <span class="permissions-detail">
          {{ getPermissionSummary(item.permissions) }}
        </span>
      </template>

      <!-- Custom: Users -->
      <template #col-users="{ item }">
        <span class="users-count">{{ item.users_count || 0 }}</span>
      </template>

      <!-- Custom: Status -->
      <template #col-status="{ item }">
        <span class="status-badge" :class="item.is_active ? 'active' : 'inactive'">
          {{ item.is_active ? 'Active' : 'Inactive' }}
        </span>
      </template>

      <!-- Custom: Slug -->
      <template #col-slug="{ item }">
        <code class="role-slug">{{ item.slug }}</code>
      </template>

      <!-- Custom Actions -->
      <template #col-actions="{ item }">
        <div class="action-buttons">
          <button class="action-btn view" @click="viewRole(item)" title="View Details">
            <font-awesome-icon icon="fa-solid fa-eye" />
          </button>
          <button class="action-btn duplicate" @click="duplicateRole(item)" title="Duplicate">
            <font-awesome-icon icon="fa-solid fa-copy" />
          </button>
          <button 
            v-if="!item.is_system" 
            class="action-btn edit" 
            @click="openEditTab(item)" 
            title="Edit in New Tab"
          >
            <font-awesome-icon icon="fa-solid fa-pen" />
          </button>
          <button 
            v-if="!item.is_system" 
            class="action-btn delete" 
            @click="confirmDeleteAction(item)" 
            title="Delete"
          >
            <font-awesome-icon icon="fa-solid fa-trash" />
          </button>
        </div>
      </template>

      <!-- Sticky Total Row -->
      <template #total-row>
        <tr class="total-row">
          <td colspan="2">
            <strong>Total Roles</strong>
          </td>
          <td>
            <strong>{{ filteredRoles.length }}</strong>
          </td>
          <td>
            <strong>
              {{ filteredRoles.reduce((sum, role) => sum + (role.permissions?.length || 0), 0) }}
            </strong>
          </td>
          <td>
            <strong>
              {{ filteredRoles.reduce((sum, role) => sum + (role.users_count || 0), 0) }}
            </strong>
          </td>
          <td colspan="2"></td>
        </tr>
      </template>
    </DataTable>

    <!-- Create Modal -->
    <AppModal
      v-model="showModal"
      title="Create New Role"
      size="md"
      @close="closeModal"
    >
      <template #body>
        <form @submit.prevent="saveRole">
          <div class="form-group">
            <label>Role Name <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" required />
          </div>

          <div class="form-group">
            <label>Slug</label>
            <input v-model="form.slug" class="form-input" />
            <span class="form-hint">Leave blank to auto-generate from name</span>
          </div>

          <div class="form-group">
            <label>Description</label>
            <textarea v-model="form.description" class="form-input" rows="2"></textarea>
          </div>

          <div class="form-check">
            <input type="checkbox" v-model="form.is_active" id="roleActive" />
            <label for="roleActive">Active</label>
          </div>

          <div v-if="allPermissions.length > 0" class="permissions-section">
            <label class="section-label">Permissions</label>
            <div class="permissions-grid">
              <div
                v-for="group in groupedPermissions"
                :key="group.group"
                class="permission-group"
              >
                <div class="group-header">
                  <span class="group-name">{{ group.group || 'General' }}</span>
                  <button
                    type="button"
                    class="select-all-btn"
                    @click="toggleGroup(group.group)"
                  >
                    {{ isGroupSelected(group.group) ? 'Deselect All' : 'Select All' }}
                  </button>
                </div>
                <div class="permission-items">
                  <label
                    v-for="permission in group.items"
                    :key="permission.id"
                    class="permission-item"
                  >
                    <input
                      type="checkbox"
                      :value="permission.id"
                      v-model="form.permissions"
                    />
                    <span class="permission-name">{{ permission.name }}</span>
                    <span class="permission-slug">{{ permission.slug }}</span>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="closeModal">Cancel</button>
            <button type="submit" class="btn-save" :disabled="saving">
              {{ saving ? 'Saving...' : 'Create Role' }}
            </button>
          </div>
        </form>
      </template>
    </AppModal>

    <!-- View Modal -->
    <div v-if="showViewModal" class="modal-overlay" @click.self="closeViewModal">
      <div class="modal-content view-modal" @click.stop>
        <div class="modal-header">
          <h4>Role Details: {{ viewRoleData?.name }}</h4>
          <button class="modal-close" @click="closeViewModal">&times;</button>
        </div>
        
        <div v-if="viewRoleData" class="view-role-content">
          <div class="view-section">
            <h5>Basic Information</h5>
            <div class="view-grid">
              <div class="view-item">
                <span class="view-label">Name</span>
                <span class="view-value">{{ viewRoleData.name }}</span>
              </div>
              <div class="view-item">
                <span class="view-label">Slug</span>
                <span class="view-value"><code>{{ viewRoleData.slug }}</code></span>
              </div>
              <div class="view-item">
                <span class="view-label">Status</span>
                <span class="view-value">
                  <span class="status-badge" :class="viewRoleData.is_active ? 'active' : 'inactive'">
                    {{ viewRoleData.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </span>
              </div>
              <div class="view-item">
                <span class="view-label">System Role</span>
                <span class="view-value">
                  {{ viewRoleData.is_system ? 'Yes' : 'No' }}
                </span>
              </div>
            </div>
          </div>

          <div class="view-section" v-if="viewRoleData.description">
            <h5>Description</h5>
            <p class="view-description">{{ viewRoleData.description }}</p>
          </div>

          <div class="view-section">
            <h5>Permissions ({{ viewRoleData.permissions?.length || 0 }})</h5>
            <div v-if="!viewRoleData.permissions || viewRoleData.permissions.length === 0" class="empty-permissions">
              No permissions assigned
            </div>
            <div v-else class="permissions-table-wrapper">
              <table class="permissions-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Permission</th>
                    <th>Slug</th>
                    <th>Group</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(perm, index) in viewRoleData.permissions" :key="perm.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ perm.name }}</td>
                    <td><code>{{ perm.slug }}</code></td>
                    <td><span class="group-badge">{{ perm.group || 'General' }}</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn-cancel" @click="closeViewModal">Close</button>
          <button v-if="!viewRoleData?.is_system" class="btn-edit" @click="openEditTab(viewRoleData)">Edit in Tab</button>
          <button class="btn-duplicate" @click="duplicateFromView">Duplicate</button>
        </div>
      </div>
    </div>

    <!-- Confirm Modal -->
    <ConfirmModal
      v-model="showConfirmModal"
      title="Delete Role"
      :message="confirmMessage"
      confirm-text="Delete"
      cancel-text="Cancel"
      variant="danger"
      icon="fa-solid fa-trash"
      @confirm="executeDeleteAction"
      @cancel="cancelDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useToastStore } from '@/stores/toast';
import { useAdminTabStore } from '@/stores/adminTabs';
import ActionBar from '@/components/common/ActionBar.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import DataTable from '@/components/common/DataTable.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import AppModal from '@/components/common/AppModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import api from '@/api';
import RoleEdit from './Edit.vue';

// Type definitions
interface Role {
  id: number;
  name: string;
  slug: string;
  description?: string;
  is_active: boolean;
  is_system: boolean;
  permissions?: Permission[];
  users_count?: number;
}

interface Permission {
  id: number;
  name: string;
  slug: string;
  group?: string;
}

// ============================================================
// STORES & ROUTER
// ============================================================
const router = useRouter();
const adminTabStore = useAdminTabStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const roles = ref<Role[]>([]);
const allPermissions = ref<Permission[]>([]);
const loading = ref(false);
const saving = ref(false);
const showModal = ref(false);
const showViewModal = ref(false);
const showConfirmModal = ref(false);
const viewRoleData = ref<Role | null>(null);
const deleteTarget = ref<Role | null>(null);
const confirmMessage = ref('');
const lastUpdated = ref('');
const selectedIds = ref<number[]>([]);

// Filters
const filters = ref({
  search: '',
  status: '',
  type: '',
});

// Form
const form = ref({
  name: '',
  slug: '',
  description: '',
  is_active: true,
  permissions: [] as number[],
});

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => {
  return [
    {
      key: 'add',
      label: 'New Role',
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
});

// ============================================================
// FILTER FIELDS
// ============================================================
const filterFields = computed(() => {
  return [
    {
      key: 'status',
      label: 'Status',
      type: 'select',
      options: [
        { value: '', label: 'All Status' },
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Inactive' },
      ],
    },
    {
      key: 'type',
      label: 'Type',
      type: 'select',
      options: [
        { value: '', label: 'All Roles' },
        { value: 'system', label: 'System Roles' },
        { value: 'custom', label: 'Custom Roles' },
      ],
    },
  ];
});

// ============================================================
// TABLE COLUMNS
// ============================================================
const columns = computed(() => {
  return [
    { key: 'name', label: 'Role Name', width: '20%' },
    { key: 'slug', label: 'Slug', width: '15%' },
    { key: 'permissions', label: 'Permissions', width: '30%' },
    { key: 'users', label: 'Users', width: '8%', align: 'center' },
    { key: 'status', label: 'Status', width: '12%', align: 'center' },
    { key: 'actions', label: 'Actions', width: '15%' },
  ];
});

// ============================================================
// COMPUTED
// ============================================================
const filteredRoles = computed(() => {
  let result = roles.value;

  if (filters.value.search) {
    const query = filters.value.search.toLowerCase();
    result = result.filter(role =>
      role.name.toLowerCase().includes(query) ||
      role.slug.toLowerCase().includes(query)
    );
  }

  if (filters.value.status === 'active') {
    result = result.filter(role => role.is_active);
  } else if (filters.value.status === 'inactive') {
    result = result.filter(role => !role.is_active);
  }

  if (filters.value.type === 'system') {
    result = result.filter(role => role.is_system);
  } else if (filters.value.type === 'custom') {
    result = result.filter(role => !role.is_system);
  }

  return result;
});

const groupedPermissions = computed(() => {
  const groups: Record<string, Permission[]> = {};
  for (const perm of allPermissions.value) {
    const group = perm.group || 'General';
    if (!groups[group]) groups[group] = [];
    groups[group].push(perm);
  }
  return Object.entries(groups).map(([group, items]) => ({ group, items }));
});

const emptyMessage = computed(() => {
  if (filters.value.search || filters.value.status || filters.value.type) {
    return 'No roles match your filters';
  }
  return 'No roles found';
});

const emptySubMessage = computed(() => {
  if (filters.value.search || filters.value.status || filters.value.type) {
    return 'Try adjusting your filters';
  }
  return 'Click "New Role" to create your first role';
});

// ============================================================
// METHODS
// ============================================================
function updateLastUpdated() {
  const now = new Date();
  lastUpdated.value = now.toLocaleTimeString();
}

function getRoleIcon(slug: string): string {
  const icons: Record<string, string> = {
    super_admin: '👑',
    executive: '⭐',
    shop_admin: '🏪',
    manager: '📊',
    cashier: '💳',
    viewer: '👁️',
  };
  return icons[slug] || '🔐';
}

function getPermissionSummary(permissions: any[]): string {
  if (!permissions || permissions.length === 0) return 'None';
  if (permissions.length > 10) {
    return `${permissions.slice(0, 6).map(p => p.name).join(', ')} +${permissions.length - 6} more`;
  }
  return permissions.map(p => p.name).join(', ');
}

function applyFilters(newFilters: any) {
  filters.value = { ...filters.value, ...newFilters };
}

function clearFilters() {
  filters.value = { search: '', status: '', type: '' };
}

function isGroupSelected(group: string): boolean {
  const perms = allPermissions.value.filter(p => (p.group || 'General') === group);
  return perms.every(p => form.value.permissions.includes(p.id));
}

function toggleGroup(group: string) {
  const perms = allPermissions.value.filter(p => (p.group || 'General') === group);
  const allSelected = perms.every(p => form.value.permissions.includes(p.id));
  const ids = perms.map(p => p.id);
  if (allSelected) {
    form.value.permissions = form.value.permissions.filter(id => !ids.includes(id));
  } else {
    form.value.permissions = [...new Set([...form.value.permissions, ...ids])];
  }
}

function handleBulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select roles to delete', 'warning');
    return;
  }
  deleteTarget.value = null;
  confirmMessage.value = `Are you sure you want to delete ${selectedIds.value.length} selected role(s)? This action cannot be undone.`;
  showConfirmModal.value = true;
}

// ============================================================
// OPEN EDIT IN NEW TAB
// ============================================================
function openEditTab(role: any) {
  if (!role) {
    showToast('No role selected to edit', 'warning');
    return;
  }

  const tabId = `admin-role-edit-${role.id}`;
  const existingTab = adminTabStore.getTab(tabId);

  if (existingTab) {
    adminTabStore.setActiveTab(tabId);
    router.push(`/admin/roles/edit/${role.id}`);
    return;
  }

  adminTabStore.addTab({
    id: tabId,
    label: `✏️ ${role.name}`,
    icon: 'fa-solid fa-pen',
    component: RoleEdit,
    path: `/admin/roles/edit/${role.id}`,
    props: { roleId: role.id },
  });

  router.push(`/admin/roles/edit/${role.id}`);
}

// ============================================================
// LOAD DATA
// ============================================================
async function loadData() {
  loading.value = true;
  try {
    const [rolesRes, permsRes] = await Promise.all([
      api.get('/admin/roles'),
      api.get('/admin/permissions'),
    ]);
    roles.value = rolesRes.data.data || [];
    allPermissions.value = permsRes.data.data || [];
    selectedIds.value = [];
    updateLastUpdated();
  } catch (error: any) {
    showToast(error.message || 'Failed to load data', 'error');
  } finally {
    loading.value = false;
  }
}

async function refreshData() {
  await loadData();
  showToast('Data refreshed!', 'success');
}

// ============================================================
// CREATE ROLE
// ============================================================
function openCreateModal() {
  form.value = {
    name: '',
    slug: '',
    description: '',
    is_active: true,
    permissions: [],
  };
  showModal.value = true;
}

async function saveRole() {
  if (!form.value.name) {
    showToast('Role name is required', 'warning');
    return;
  }

  saving.value = true;
  try {
    const data = {
      name: form.value.name,
      slug: form.value.slug || undefined,
      description: form.value.description,
      is_active: form.value.is_active,
      permissions: form.value.permissions,
    };

    await api.post('/admin/roles', data);
    showToast('Role created successfully!', 'success');
    closeModal();
    await loadData();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to save role';
    showToast(message, 'error');
  } finally {
    saving.value = false;
  }
}

function closeModal() {
  showModal.value = false;
}

// ============================================================
// VIEW ROLE
// ============================================================
function viewRole(role: any) {
  if (!role) {
    showToast('No role selected to view', 'warning');
    return;
  }
  viewRoleData.value = role;
  showViewModal.value = true;
}

function closeViewModal() {
  showViewModal.value = false;
  viewRoleData.value = null;
}

// ============================================================
// DUPLICATE ROLE
// ============================================================
function duplicateRole(role: any) {
  if (!role) {
    showToast('No role selected to duplicate', 'warning');
    return;
  }

  form.value = {
    name: role.name + ' (Copy)',
    slug: role.slug + '-copy',
    description: role.description || '',
    is_active: role.is_active,
    permissions: role.permissions?.map((p: any) => p.id) || [],
  };
  showModal.value = true;
}

function duplicateFromView() {
  if (viewRoleData.value) {
    const roleData = viewRoleData.value;
    closeViewModal();
    duplicateRole(roleData);
  } else {
    showToast('No role data available to duplicate', 'warning');
  }
}

// ============================================================
// DELETE ROLE
// ============================================================
function confirmDeleteAction(role: any) {
  deleteTarget.value = role;
  confirmMessage.value = `Are you sure you want to delete "${role.name}"? This action cannot be undone.`;
  showConfirmModal.value = true;
}

async function executeDeleteAction() {
  try {
    if (deleteTarget.value) {
      // Single delete
      await api.delete(`/admin/roles/${deleteTarget.value.id}`);
      showToast('Role deleted successfully!', 'success');
    } else if (selectedIds.value.length > 0) {
      // Bulk delete
      await api.post('/admin/roles/bulk-delete', { ids: selectedIds.value });
      showToast(`${selectedIds.value.length} roles deleted successfully!`, 'success');
    }
    
    showConfirmModal.value = false;
    deleteTarget.value = null;
    selectedIds.value = [];
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete', 'error');
  }
}

function cancelDelete() {
  deleteTarget.value = null;
  showConfirmModal.value = false;
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadData();
});
</script>

<style scoped>
.admin-roles { padding: 0; }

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

.empty-state {
  text-align: center;
  padding: 60px 20px;
}
.empty-icon { font-size: 48px; margin-bottom: 12px; }
.empty-state h4 { font-size: 18px; color: #1a2332; margin-bottom: 8px; }
.empty-state p { color: #6b7280; font-size: 14px; }

.role-name-cell {
  display: flex;
  align-items: center;
  gap: 8px;
}
.role-icon { font-size: 18px; }
.role-name { font-weight: 500; color: #1a2332; }

.role-slug {
  background: #f3f4f6;
  padding: 2px 8px;
  border-radius: 3px;
  font-size: 11px;
  color: #4b5563;
}

.system-badge {
  font-size: 9px;
  color: #92400e;
  background: #fef3c7;
  padding: 2px 8px;
  border-radius: 4px;
  font-weight: 500;
}

.permissions-count {
  display: inline-block;
  background: #e5e7eb;
  padding: 0 8px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 600;
  color: #4b5563;
  margin-right: 6px;
}
.permissions-detail {
  font-size: 11px;
  color: #6b7280;
}

.users-count {
  display: inline-block;
  background: #dbeafe;
  padding: 0 10px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 600;
  color: #1e40af;
}

.status-badge {
  padding: 2px 10px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 500;
}
.status-badge.active { background: #d1fae5; color: #065f46; }
.status-badge.inactive { background: #fee2e2; color: #991b1b; }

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
  font-size: 14px;
  transition: all 0.2s;
  background: transparent;
}
.action-btn:hover { transform: scale(1.1); }
.action-btn.view:hover { background: #dbeafe; }
.action-btn.duplicate:hover { background: #fef3c7; }
.action-btn.edit:hover { background: #d1fae5; }
.action-btn.delete:hover { background: #fee2e2; }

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

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.4);
  z-index: 99999;
  display: flex;
  justify-content: center;
  align-items: center;
}
.modal-content {
  background: white;
  border-radius: 8px;
  padding: 20px 24px;
  max-width: 640px;
  width: 95%;
  max-height: 90vh;
  overflow-y: auto;
}
.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.modal-header h4 { margin: 0; font-size: 16px; font-weight: 600; }
.modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #9ca3af; }
.modal-close:hover { color: #ef4444; }
.modal-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; }

.form-group { margin-bottom: 12px; }
.form-group label { display: block; font-size: 11px; font-weight: 500; color: #4b5563; margin-bottom: 2px; }
.required { color: #ef4444; }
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
.form-hint { font-size: 10px; color: #9ca3af; }

.form-check { display: flex; align-items: center; gap: 8px; margin: 8px 0; }
.form-check input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
.form-check label { cursor: pointer; font-size: 13px; color: #4b5563; }

.permissions-section {
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px solid #e5e7eb;
}
.section-label {
  font-size: 13px;
  font-weight: 600;
  color: #1a2332;
  margin-bottom: 8px;
  display: block;
}

.permissions-grid {
  max-height: 300px;
  overflow-y: auto;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  padding: 8px;
}
.permission-group { margin-bottom: 8px; }
.group-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
  border-bottom: 1px solid #f3f4f6;
}
.group-name {
  font-size: 11px;
  font-weight: 600;
  color: #4b5563;
  text-transform: uppercase;
}
.select-all-btn {
  font-size: 10px;
  color: #059669;
  background: none;
  border: none;
  cursor: pointer;
}
.select-all-btn:hover { text-decoration: underline; }

.permission-items {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 2px;
  padding: 4px 0;
}
.permission-item {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  padding: 2px 4px;
  border-radius: 3px;
  cursor: pointer;
}
.permission-item:hover { background: #f3f4f6; }
.permission-item input[type="checkbox"] { width: 14px; height: 14px; cursor: pointer; }
.permission-name { color: #1a2332; }
.permission-slug { font-size: 9px; color: #9ca3af; font-family: monospace; }

.btn-cancel {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}
.btn-cancel:hover { background: #e5e7eb; }

.btn-save {
  padding: 6px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}
.btn-save:hover { background: #047857; }
.btn-save:disabled { opacity: 0.6; cursor: not-allowed; }

.btn-edit {
  padding: 6px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}
.btn-edit:hover { background: #047857; }

.btn-duplicate {
  padding: 6px 16px;
  background: #f59e0b;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}
.btn-duplicate:hover { background: #d97706; }

/* View Modal */
.view-modal { max-width: 800px !important; }
.view-role-content { padding: 4px 0; }
.view-section { margin-bottom: 20px; }
.view-section h5 {
  font-size: 13px;
  font-weight: 600;
  color: #1a2332;
  margin: 0 0 10px 0;
  padding-bottom: 6px;
  border-bottom: 1px solid #e5e7eb;
}

.view-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}
.view-item {
  display: flex;
  flex-direction: column;
  padding: 6px 0;
}
.view-label {
  font-size: 10px;
  font-weight: 600;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.view-value {
  font-size: 13px;
  color: #1a2332;
  padding-top: 2px;
}
.view-value code {
  background: #f3f4f6;
  padding: 2px 8px;
  border-radius: 3px;
  font-size: 12px;
}
.view-description {
  font-size: 13px;
  color: #4b5563;
  margin: 0;
  padding: 6px 0;
}
.empty-permissions {
  color: #9ca3af;
  font-size: 13px;
  padding: 12px 0;
}

.permissions-table-wrapper {
  max-height: 300px;
  overflow-y: auto;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
}
.permissions-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}
.permissions-table th {
  text-align: left;
  padding: 8px 12px;
  background: #f9fafb;
  color: #4b5563;
  font-weight: 500;
  font-size: 10px;
  text-transform: uppercase;
  border-bottom: 2px solid #e5e7eb;
  position: sticky;
  top: 0;
  z-index: 2;
}
.permissions-table td {
  padding: 6px 12px;
  border-bottom: 1px solid #f3f4f6;
}
.permissions-table tr:hover { background: #f9fafb; }
.permissions-table code {
  background: #f3f4f6;
  padding: 1px 6px;
  border-radius: 3px;
  font-size: 11px;
}
.group-badge {
  display: inline-block;
  padding: 2px 10px;
  background: #e0e7ff;
  color: #1e40af;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 500;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>