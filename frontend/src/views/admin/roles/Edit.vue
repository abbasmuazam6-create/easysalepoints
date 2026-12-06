<template>
  <div class="role-edit-page">
    <!-- Header -->
    <div class="page-header">
      <div class="header-left">
        <button class="btn-back" @click="goBack" title="Back to Roles">
          <font-awesome-icon icon="fa-solid fa-arrow-left" />
        </button>
        <div>
          <h2>Edit Role: {{ role?.name || 'Loading...' }}</h2>
          <span class="role-slug-badge">{{ role?.slug }}</span>
        </div>
      </div>
      <div class="header-actions">
        <button class="btn-refresh" @click="loadData" :disabled="loading">
          <font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'spin': loading }" />
          <span>{{ loading ? 'Loading...' : 'Refresh' }}</span>
        </button>
        <button class="btn-save" @click="saveRole" :disabled="saving || loading">
          <font-awesome-icon icon="fa-solid fa-save" />
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <LoadingSpinner v-if="loading" />

    <!-- Error State -->
    <div v-else-if="!role" class="empty-state">
      <div class="empty-icon">Role not found</div>
      <h4>Role not found</h4>
      <p>The role you're trying to edit doesn't exist or has been deleted.</p>
      <button class="btn-primary" @click="goBack">Back to Roles</button>
    </div>

    <!-- Edit Content -->
    <div v-else class="edit-content">
      <!-- Stats Bar -->
      <div class="stats-bar">
        <div class="stat-item">
          <span class="stat-label">Total Permissions</span>
          <span class="stat-value">{{ allPermissions.length }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Selected</span>
          <span class="stat-value selected">{{ form.permissions.length }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Progress</span>
          <div class="progress-wrapper">
            <div class="progress-bar">
              <div class="progress-fill" :style="{ width: progressPercentage + '%' }"></div>
            </div>
            <span class="stat-value">{{ progressPercentage }}%</span>
          </div>
        </div>
        <div class="stat-item">
          <span class="stat-label">Status</span>
          <span class="stat-value">
            <span class="status-badge" :class="form.is_active ? 'active' : 'inactive'">
              {{ form.is_active ? 'Active' : 'Inactive' }}
            </span>
          </span>
        </div>
      </div>

      <!-- Basic Info -->
      <div class="edit-section basic-info">
        <div class="section-header">
          <h3>Basic Information</h3>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Role Name <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" placeholder="Enter role name..." />
          </div>
          <div class="form-group">
            <label>Slug</label>
            <input v-model="form.slug" class="form-input" disabled />
            <span class="form-hint">Slug cannot be changed</span>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea v-model="form.description" class="form-input" rows="2" placeholder="Describe the purpose of this role..."></textarea>
        </div>
        <div class="form-check">
          <input type="checkbox" v-model="form.is_active" id="roleActive" />
          <label for="roleActive">Active</label>
        </div>
      </div>

      <!-- Permissions Section -->
      <div class="edit-section permissions-section">
        <div class="section-header">
          <h3>Permissions</h3>
          <div class="section-actions">
            <button class="btn-sm btn-outline" @click="selectAll">Select All</button>
            <button class="btn-sm btn-outline" @click="deselectAll">Deselect All</button>
          </div>
        </div>

        <!-- Module Cards -->
        <div class="modules-grid">
          <div
            v-for="module in groupedPermissions"
            :key="module.group"
            class="module-card"
            :class="{ 'expanded': expandedModules.includes(module.group) }"
          >
            <div class="module-header" @click="toggleModule(module.group)">
              <div class="module-info">
                <span class="module-icon">{{ getModuleIcon(module.group) }}</span>
                <span class="module-name">{{ module.group || 'General' }}</span>
                <span class="module-count">
                  {{ getSelectedCount(module.group) }}/{{ module.items.length }}
                </span>
              </div>
              <div class="module-actions">
                <span class="module-progress">
                  <span class="progress-dot" :class="{ filled: getSelectedCount(module.group) === module.items.length }"></span>
                  <span class="progress-dot" :class="{ filled: getSelectedCount(module.group) >= module.items.length * 0.5 }"></span>
                  <span class="progress-dot" :class="{ filled: getSelectedCount(module.group) > 0 }"></span>
                </span>
                <button class="toggle-expand" @click.stop="toggleModule(module.group)">
                  {{ expandedModules.includes(module.group) ? '−' : '+' }}
                </button>
              </div>
            </div>

            <div v-show="expandedModules.includes(module.group)" class="module-body">
              <div class="module-toolbar">
                <button class="btn-sm btn-outline" @click.stop="selectModule(module.group)">Select All</button>
                <button class="btn-sm btn-outline" @click.stop="deselectModule(module.group)">Deselect All</button>
              </div>
              <div class="permission-items">
                <label
                  v-for="permission in module.items"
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
      </div>

      <!-- Action Buttons -->
      <div class="edit-actions">
        <button class="btn-cancel" @click="goBack">Back to Roles</button>
        <button class="btn-save" @click="saveRole" :disabled="saving">
          <font-awesome-icon icon="fa-solid fa-save" />
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';
import { ref, onMounted, computed } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useToastStore } from '@/stores/toast';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import api from '@/api';

// Types
interface Permission {
  id: number;
  name: string;
  slug: string;
  group?: string;
}

interface Role {
  id: number;
  name: string;
  slug: string;
  description?: string;
  is_active: boolean;
  is_system: boolean;
  permissions?: Permission[];
}

// ============================================================
// STORES & ROUTER
// ============================================================
const router = useRouter();
const route = useRoute();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// PROPS
// ============================================================
const props = defineProps<{
  roleId?: string | number;
}>();

// ============================================================
// STATE
// ============================================================
const role = ref<Role | null>(null);
const allPermissions = ref<Permission[]>([]);
const loading = ref(false);
const saving = ref(false);
const expandedModules = ref<string[]>([]);

const form = ref({
  name: '',
  slug: '',
  description: '',
  is_active: true,
  permissions: [] as number[],
});

// ============================================================
// COMPUTED
// ============================================================
const roleId = computed(() => {
  return props.roleId || route.params.id;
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

const progressPercentage = computed(() => {
  if (allPermissions.value.length === 0) return 0;
  return Math.round((form.value.permissions.length / allPermissions.value.length) * 100);
});

// ============================================================
// METHODS
// ============================================================
function getModuleIcon(group: string): string {
  const icons: Record<string, string> = {
    'Products': '📦',
    'Sales': '🛒',
    'Customers': '👤',
    'Suppliers': '🏭',
    'Purchases': '📥',
    'Expenses': '💸',
    'Payments': '💳',
    'Reports': '📊',
    'Users': '👥',
    'Settings': '⚙️',
    'Locations': '📍',
    'Stock Movements': '📦',
    'Brands': '🏷️',
    'Categories': '📁',
    'General': '📋',
  };
  return icons[group] || '📋';
}

function getSelectedCount(group: string): number {
  const perms = allPermissions.value.filter(p => (p.group || 'General') === group);
  return perms.filter(p => form.value.permissions.includes(p.id)).length;
}

function toggleModule(group: string) {
  const index = expandedModules.value.indexOf(group);
  if (index === -1) {
    expandedModules.value.push(group);
  } else {
    expandedModules.value.splice(index, 1);
  }
}

function selectModule(group: string) {
  const perms = allPermissions.value.filter(p => (p.group || 'General') === group);
  const ids = perms.map(p => p.id);
  form.value.permissions = [...new Set([...form.value.permissions, ...ids])];
}

function deselectModule(group: string) {
  const perms = allPermissions.value.filter(p => (p.group || 'General') === group);
  const ids = perms.map(p => p.id);
  form.value.permissions = form.value.permissions.filter(id => !ids.includes(id));
}

function selectAll() {
  form.value.permissions = allPermissions.value.map(p => p.id);
}

function deselectAll() {
  form.value.permissions = [];
}

function goBack() {
  router.push('/admin/roles');
}

async function loadData() {
  loading.value = true;
  try {
    const id = roleId.value;
    if (!id) {
      showToast('Invalid role ID', 'error');
      return;
    }

    const [roleRes, permsRes] = await Promise.all([
      api.get(`/admin/roles/${id}`),
      api.get('/admin/permissions'),
    ]);

    role.value = roleRes.data.data;
    allPermissions.value = permsRes.data.data || [];

    form.value = {
      name: role.value.name,
      slug: role.value.slug,
      description: role.value.description || '',
      is_active: role.value.is_active,
      permissions: role.value.permissions?.map((p: Permission) => p.id) || [],
    };

    // Auto-expand modules that have permissions
    const groupsWithPermissions = new Set<string>();
    for (const perm of allPermissions.value) {
      if (form.value.permissions.includes(perm.id)) {
        groupsWithPermissions.add(perm.group || 'General');
      }
    }
    expandedModules.value = Array.from(groupsWithPermissions);
  } catch (error: any) {
    showToast(error.message || 'Failed to load role data', 'error');
  } finally {
    loading.value = false;
  }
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
      description: form.value.description,
      is_active: form.value.is_active,
      permissions: form.value.permissions,
    };

    await api.put(`/admin/roles/${roleId.value}`, data);
    showToast('Role updated successfully!', 'success');
    // Apply the new permissions to this screen at once (other users get them within 2 minutes)
    useAuthStore().refreshUser();
    await loadData();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to save role';
    showToast(message, 'error');
  } finally {
    saving.value = false;
  }
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadData();
});
</script>

<style scoped>
.role-edit-page {
  padding: 0;
}

/* ============================================================
   HEADER
   ============================================================ */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  flex-wrap: wrap;
  gap: 12px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.btn-back {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: 1px solid #e5e7eb;
  background: white;
  cursor: pointer;
  font-size: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}
.btn-back:hover {
  background: #f3f4f6;
  border-color: #d1d5db;
}

.page-header h2 {
  font-size: 20px;
  font-weight: 600;
  color: #1a2332;
  margin: 0;
}

.role-slug-badge {
  font-size: 11px;
  color: #6b7280;
  background: #f3f4f6;
  padding: 2px 10px;
  border-radius: 4px;
  font-family: monospace;
}

.header-actions {
  display: flex;
  gap: 8px;
  align-items: center;
}

.btn-refresh {
  padding: 8px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12px;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}
.btn-refresh:hover {
  background: #e5e7eb;
}
.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.btn-refresh .spin {
  animation: spin 1s linear infinite;
}

.btn-save {
  padding: 8px 24px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  gap: 6px;
}
.btn-save:hover:not(:disabled) {
  background: #047857;
}
.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* ============================================================
   LOADING & EMPTY STATES
   ============================================================ */
.loading-state {
  padding: 60px;
  text-align: center;
  color: #6b7280;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  font-size: 14px;
}
.loading-state .spin {
  animation: spin 1s linear infinite;
  font-size: 24px;
}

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
  margin-bottom: 16px;
}

/* ============================================================
   STATS BAR
   ============================================================ */
.stats-bar {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 16px;
  padding: 16px 20px;
  background: #f9fafb;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  margin-bottom: 24px;
}

.stat-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.stat-label {
  font-size: 10px;
  font-weight: 600;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-value {
  font-size: 16px;
  font-weight: 600;
  color: #1a2332;
}
.stat-value.selected {
  color: #059669;
}
.stat-value .status-badge {
  font-size: 12px;
  font-weight: 500;
  padding: 2px 12px;
  border-radius: 10px;
}
.status-badge.active {
  background: #d1fae5;
  color: #065f46;
}
.status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.progress-wrapper {
  display: flex;
  align-items: center;
  gap: 10px;
}
.progress-bar {
  flex: 1;
  height: 6px;
  background: #e5e7eb;
  border-radius: 3px;
  overflow: hidden;
  min-width: 60px;
}
.progress-fill {
  height: 100%;
  background: #059669;
  border-radius: 3px;
  transition: width 0.3s ease;
}

/* ============================================================
   EDIT SECTIONS
   ============================================================ */
.edit-content {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 24px;
}

.edit-section {
  margin-bottom: 28px;
}
.edit-section:last-child {
  margin-bottom: 0;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 8px;
}

.section-header h3 {
  font-size: 16px;
  font-weight: 600;
  color: #1a2332;
  margin: 0;
}

.section-actions {
  display: flex;
  gap: 8px;
}

.btn-sm {
  padding: 4px 14px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  background: white;
  transition: all 0.2s;
}
.btn-sm:hover {
  background: #f3f4f6;
}
.btn-outline {
  background: transparent;
}

/* ============================================================
   BASIC INFO FORM
   ============================================================ */
.basic-info .form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.form-group {
  margin-bottom: 12px;
}
.form-group label {
  display: block;
  font-size: 11px;
  font-weight: 500;
  color: #4b5563;
  margin-bottom: 4px;
}
.required {
  color: #ef4444;
}
.form-input {
  width: 100%;
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  transition: all 0.2s;
}
.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}
.form-input:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}
.form-hint {
  font-size: 10px;
  color: #9ca3af;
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

/* ============================================================
   PERMISSIONS MODULES
   ============================================================ */
.modules-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 8px;
}

.module-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
  transition: all 0.2s;
}
.module-card:hover {
  border-color: #d1d5db;
}
.module-card.expanded {
  border-color: #059669;
  box-shadow: 0 0 0 1px #059669;
}

.module-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  cursor: pointer;
  background: #f9fafb;
  transition: all 0.2s;
}
.module-header:hover {
  background: #f3f4f6;
}

.module-info {
  display: flex;
  align-items: center;
  gap: 10px;
}
.module-icon {
  font-size: 18px;
}
.module-name {
  font-size: 13px;
  font-weight: 500;
  color: #1a2332;
}
.module-count {
  font-size: 11px;
  color: #6b7280;
  background: #e5e7eb;
  padding: 1px 10px;
  border-radius: 10px;
}

.module-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.module-progress {
  display: flex;
  gap: 3px;
}
.progress-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #e5e7eb;
  transition: all 0.2s;
}
.progress-dot.filled {
  background: #059669;
}

.toggle-expand {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  border: 1px solid #d1d5db;
  background: white;
  cursor: pointer;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}
.toggle-expand:hover {
  background: #f3f4f6;
  border-color: #9ca3af;
}

.module-body {
  padding: 12px 16px 16px;
  border-top: 1px solid #e5e7eb;
}

.module-toolbar {
  display: flex;
  gap: 8px;
  margin-bottom: 10px;
}
.module-toolbar .btn-sm {
  font-size: 10px;
  padding: 2px 10px;
}

.permission-items {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 4px;
}

.permission-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.15s;
}
.permission-item:hover {
  background: #f3f4f6;
}
.permission-item input[type="checkbox"] {
  width: 14px;
  height: 14px;
  cursor: pointer;
}
.permission-name {
  color: #1a2332;
}
.permission-slug {
  font-size: 9px;
  color: #9ca3af;
  font-family: monospace;
}

/* ============================================================
   EDIT ACTIONS
   ============================================================ */
.edit-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  padding-top: 20px;
  border-top: 1px solid #e5e7eb;
  margin-top: 20px;
}

.btn-cancel {
  padding: 8px 20px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  transition: all 0.2s;
}
.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-primary {
  padding: 8px 20px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
}
.btn-primary:hover {
  background: #047857;
}

/* ============================================================
   ANIMATIONS
   ============================================================ */
@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }
  .header-left {
    flex-wrap: wrap;
  }
  .stats-bar {
    grid-template-columns: 1fr 1fr;
  }
  .basic-info .form-row {
    grid-template-columns: 1fr;
  }
  .permission-items {
    grid-template-columns: 1fr;
  }
  .edit-actions {
    flex-direction: column;
  }
  .edit-actions .btn-save,
  .edit-actions .btn-cancel {
    width: 100%;
    text-align: center;
    justify-content: center;
  }
}
</style>