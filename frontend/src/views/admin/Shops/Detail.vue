<template>
  <div class="shop-detail">
    <!-- Page Header -->
    <div class="page-header">
      <div class="header-left">
        <button class="btn-back" @click="goBack" title="Back to Shops">
          <font-awesome-icon icon="fa-solid fa-arrow-left" />
        </button>
        <div>
          <h2>{{ shop?.name || 'Shop Details' }}</h2>
          <span v-if="shop" class="shop-status-badge" :class="shop.is_active ? 'active' : 'inactive'">
            {{ shop.is_active ? 'Active' : 'Inactive' }}
          </span>
        </div>
      </div>
      <div class="header-actions">
        <button class="btn-refresh" @click="refreshData" :disabled="loading">
          <font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'spin': loading }" />
          <span>{{ loading ? 'Refreshing...' : 'Refresh' }}</span>
        </button>
        <button class="btn-primary" @click="saveShop" :disabled="saving">
          <font-awesome-icon icon="fa-solid fa-save" />
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <LoadingSpinner v-if="loading" />

    <!-- Error State -->
    <div v-else-if="!shop" class="empty-state">
      <div class="empty-icon">Shop not found</div>
      <h4>Shop not found</h4>
      <p>The shop you're looking for doesn't exist or has been deleted.</p>
      <button class="btn-primary" @click="loadData">Retry</button>
    </div>

    <!-- Shop Content -->
    <div v-else class="shop-content">
      <!-- Tabs -->
      <div class="tabs-bar">
        <button 
          v-for="tab in tabs" 
          :key="tab.key" 
          class="tab-btn" 
          :class="{ active: activeTab === tab.key }" 
          @click="activeTab = tab.key"
        >
          <font-awesome-icon :icon="tab.icon" />
          <span>{{ tab.label }}</span>
        </button>
      </div>

      <div class="tab-content">
        <!-- Tab 1: Basic Info -->
        <div v-if="activeTab === 'basic'" class="tab-panel">
          <h3>Basic Information</h3>
          
          <div class="form-group">
            <label>Shop Name <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" />
          </div>

          <div class="form-group">
            <label>Shop Logo</label>
            <div class="logo-upload-container">
              <div v-if="form.logo" class="logo-preview">
                <img :src="getLogoUrl(form.logo)" class="logo-image" />
                <button class="remove-logo-btn" @click="removeLogo">
                  <font-awesome-icon icon="fa-solid fa-times" />
                </button>
              </div>
              <div v-else class="logo-upload-area" @click="triggerFileInput">
                <font-awesome-icon icon="fa-solid fa-cloud-upload-alt" />
                <span>Click to upload logo</span>
              </div>
              <input type="file" ref="logoInput" class="logo-file-input" accept="image/*" @change="handleLogoUpload" />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Shop Type <span class="required">*</span></label>
              <select v-model="form.shop_type_id" class="form-input">
                <option :value="null">Select Type</option>
                <option v-for="type in shopTypes" :key="type.id" :value="type.id">{{ type.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label>Status</label>
              <select v-model="form.is_active" class="form-input">
                <option :value="true">Active</option>
                <option :value="false">Inactive</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Email</label>
              <input v-model="form.email" class="form-input" type="email" />
            </div>
            <div class="form-group">
              <label>Phone</label>
              <input v-model="form.phone" class="form-input" />
            </div>
          </div>

          <div class="form-group">
            <label>Address</label>
            <textarea v-model="form.address" class="form-input" rows="2"></textarea>
          </div>
        </div>

        <!-- Tab 2: Owner -->
        <div v-if="activeTab === 'owner'" class="tab-panel">
          <h3>Assign Owner</h3>
          <div class="form-group">
            <label>Select Owner</label>
            <select v-model="form.owner_id" class="form-input">
              <option :value="null">None</option>
              <option v-for="user in allUsers" :key="user.id" :value="user.id">{{ user.name }}</option>
            </select>
          </div>
        </div>

        <!-- Tab 3: Modules -->
        <div v-if="activeTab === 'modules'" class="tab-panel">
          <div class="section-header">
            <h3>Shop Modules</h3>
            <span class="module-count">{{ enabledCount }} / {{ modules.length }} enabled</span>
          </div>
          <p class="text-muted">Enable or disable modules for this shop. Disabled modules will be hidden from the sidebar.</p>

          <div v-if="modules.length === 0" class="empty-state-small">No modules available.</div>
          <div v-else class="modules-grid">
            <div v-for="module in modules" :key="module.id" class="module-card" :class="{ disabled: !module.enabled }">
              <div class="module-info">
                <span class="module-icon">{{ module.icon }}</span>
                <span class="module-name">{{ module.name }}</span>
              </div>
              <div class="module-toggle">
                <label class="toggle-switch">
                  <input type="checkbox" v-model="module.enabled" @change="toggleModule(module)" />
                  <span class="toggle-slider"></span>
                </label>
                <span class="toggle-label" :class="module.enabled ? 'enabled' : 'disabled'">
                  {{ module.enabled ? 'ON' : 'OFF' }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 4: Users -->
        <div v-if="activeTab === 'users'" class="tab-panel">
          <div class="section-header">
            <h3>Assigned Users</h3>
            <div style="display: flex; gap: 8px">
              <button class="btn-primary" @click="openUserForm()">
                <font-awesome-icon icon="fa-solid fa-user-plus" />
                New User
              </button>
              <button class="btn-cancel" @click="openAssignUserModal">
                <font-awesome-icon icon="fa-solid fa-link" />
                Add Existing User
              </button>
            </div>
          </div>
          <div v-if="shopAssignments.length === 0" class="empty-state-small">No users assigned</div>
          <table v-else class="data-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="a in shopAssignments" :key="a.id">
                <td>{{ a.user?.name }}</td>
                <td>{{ a.user?.email }}</td>
                <td><span class="role-badge">{{ a.role?.name }}</span></td>
                <td>
                  <span class="status-badge" :class="a.is_active ? 'active' : 'inactive'">
                    {{ a.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td>
                  <div class="action-buttons">
                    <button class="action-btn" @click="openUserForm(a)" title="Edit user">
                      <font-awesome-icon icon="fa-solid fa-pen" />
                    </button>
                    <button class="action-btn" @click="toggleAssignment(a)" title="Toggle Status">
                      <font-awesome-icon icon="fa-solid fa-toggle-on" />
                    </button>
                    <button class="action-btn danger" @click="removeAssignment(a)" title="Remove">
                      <font-awesome-icon icon="fa-solid fa-trash" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Assign User Modal -->
    <AppModal
      v-model="showAssignUserModal"
      title="Assign User"
      size="md"
      @close="closeAssignUserModal"
    >
      <template #body>
        <form @submit.prevent="assignUser">
          <div class="form-group">
            <label>User <span class="required">*</span></label>
            <select v-model="selectedUserId" class="form-input" required>
              <option :value="null">Select user</option>
              <option v-for="u in availableUsers" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
          </div>
          <div class="form-group">
            <label>Role <span class="required">*</span></label>
            <select v-model="selectedRoleId" class="form-input" required>
              <option :value="null">Select role</option>
              <option v-for="r in shopRoles" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="closeAssignUserModal">Cancel</button>
            <button type="submit" class="btn-save" :disabled="assigning">
              <font-awesome-icon icon="fa-solid fa-user-plus" />
              {{ assigning ? 'Assigning...' : 'Assign' }}
            </button>
          </div>
        </form>
      </template>
    </AppModal>

    <!-- New / Edit User Modal -->
    <AppModal v-model="showUserForm" :title="userForm.id ? 'Edit User' : 'New User for ' + (shop?.name || 'this shop')" size="md">
      <template #body>
        <form @submit.prevent="saveUserForm">
          <div class="form-group">
            <label>Name <span class="required">*</span></label>
            <input v-model="userForm.name" class="form-input" required />
          </div>
          <div class="form-group">
            <label>Email (used to log in) <span class="required">*</span></label>
            <input v-model="userForm.email" type="email" class="form-input" required autocomplete="off" />
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input v-model="userForm.phone" class="form-input" />
          </div>
          <div class="form-group">
            <label>{{ userForm.id ? 'New password (leave empty to keep the current one)' : 'Password' }} <span v-if="!userForm.id" class="required">*</span></label>
            <input v-model="userForm.password" type="password" class="form-input" :required="!userForm.id" minlength="6" autocomplete="new-password" />
          </div>
          <div class="form-group">
            <label>Role in this shop <span class="required">*</span></label>
            <select v-model="userForm.role_id" class="form-input" required>
              <option :value="null">Select role</option>
              <option v-for="r in shopRoles" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
          </div>
          <div class="form-group">
            <label style="display: flex; align-items: center; gap: 6px; font-weight: 500">
              <input v-model="userForm.is_active" type="checkbox" /> Can use this shop (active)
            </label>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="showUserForm = false">Cancel</button>
            <button type="submit" class="btn-save" :disabled="savingUser">
              <font-awesome-icon icon="fa-solid fa-floppy-disk" />
              {{ savingUser ? 'Saving...' : userForm.id ? 'Save changes' : 'Create user' }}
            </button>
          </div>
        </form>
      </template>
    </AppModal>

    <!-- Confirm Modal -->
    <ConfirmModal
      v-model="showConfirmModal"
      :title="confirmTitle"
      :message="confirmMessage"
      confirm-text="Confirm"
      cancel-text="Cancel"
      :variant="confirmVariant"
      icon="fa-solid fa-exclamation-triangle"
      @confirm="executeConfirm"
      @cancel="cancelConfirm"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import api from '@/api';

const router = useRouter();
const route = useRoute();
const toastStore = useToastStore();
const { showToast } = toastStore;
const shopStore = useShopStore();

// ============================================================
// ALL AVAILABLE MODULES (from sidebar)
// ============================================================
const ALL_MODULES = [
  { id: 'dashboard', name: 'Dashboard', icon: '📊' },
  { id: 'pos', name: 'Point of Sale', icon: '🛒' },
  { id: 'products', name: 'Products', icon: '📦' },
  { id: 'customers', name: 'Customers', icon: '👤' },
  { id: 'suppliers', name: 'Suppliers', icon: '🏭' },
  { id: 'purchases', name: 'Purchases', icon: '📥' },
  { id: 'sales', name: 'Sales', icon: '💰' },
  { id: 'expenses', name: 'Expenses', icon: '💸' },
  { id: 'payments', name: 'Payments', icon: '💳' },
  { id: 'reports', name: 'Reports', icon: '📊' },
  { id: 'settings', name: 'Settings', icon: '⚙️' },
];

// ============================================================
// STATE
// ============================================================
const loading = ref(false);
const saving = ref(false);
const assigning = ref(false);
const shop = ref<any>(null);
const shopAssignments = ref<any[]>([]);
const shopTypes = ref<any[]>([]);
const allUsers = ref<any[]>([]);
const shopRoles = ref<any[]>([]);
const availableUsers = ref<any[]>([]);
const modules = ref<any[]>([]);
const activeTab = ref('basic');
const showAssignUserModal = ref(false);
const showConfirmModal = ref(false);
const selectedUserId = ref<number | null>(null);
const selectedRoleId = ref<number | null>(null);
const logoInput = ref<HTMLInputElement | null>(null);

// Confirm Modal state
const confirmTitle = ref('Confirm');
const confirmMessage = ref('Are you sure?');
const confirmVariant = ref<'info' | 'warning' | 'danger' | 'success'>('warning');
let confirmAction: (() => Promise<void>) | null = null;

const tabs = [
  { key: 'basic', label: 'Basic Info', icon: 'fa-solid fa-info-circle' },
  { key: 'owner', label: 'Owner', icon: 'fa-solid fa-user' },
  { key: 'modules', label: 'Modules', icon: 'fa-solid fa-cubes' },
  { key: 'users', label: 'Users', icon: 'fa-solid fa-users' },
];

const form = ref({
  name: '',
  shop_type_id: null as number | null,
  email: '',
  phone: '',
  address: '',
  logo: null as string | null,
  owner_id: null as number | null,
  is_active: true,
});

// ============================================================
// COMPUTED
// ============================================================
const shopId = computed(() => {
  const id = route.params.id;
  return id ? parseInt(id as string) : null;
});

const enabledCount = computed(() => {
  return modules.value.filter(m => m.enabled).length;
});

// ============================================================
// METHODS
// ============================================================
function getLogoUrl(path: string): string {
  return path ? `/storage/${path}` : '';
}

function triggerFileInput() {
  logoInput.value?.click();
}

async function handleLogoUpload(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  const formData = new FormData();
  formData.append('logo', file);

  try {
    const res = await api.post(`/admin/shops/${shop.value.id}/logo`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    if (res.data.success) {
      form.value.logo = res.data.data.logo;
      showToast('Logo uploaded successfully!', 'success');
      await loadData();
    }
  } catch (e: any) {
    showToast(e.message || 'Upload failed', 'error');
  }
  input.value = '';
}

async function removeLogo() {
  confirmTitle.value = 'Remove Logo';
  confirmMessage.value = 'Are you sure you want to remove the shop logo?';
  confirmVariant.value = 'warning';
  confirmAction = async () => {
    try {
      await api.delete(`/admin/shops/${shop.value.id}/logo`);
      form.value.logo = null;
      showToast('Logo removed successfully', 'success');
      await loadData();
    } catch (e: any) {
      showToast(e.message || 'Failed to remove logo', 'error');
    }
  };
  showConfirmModal.value = true;
}

function goBack() {
  router.push('/admin/shops');
}

async function refreshData() {
  await loadData();
  showToast('Data refreshed!', 'success');
}

// ============================================================
// LOAD DATA
// ============================================================
async function loadData() {
  if (loading.value) return;
  loading.value = true;

  try {
    const id = shopId.value;
    if (!id) {
      showToast('Invalid shop ID', 'error');
      return;
    }

    const res = await api.get(`/admin/shops/${id}`);
    shop.value = res.data.data;

    form.value = {
      name: shop.value.name || '',
      shop_type_id: shop.value.shop_type_id || null,
      email: shop.value.email || '',
      phone: shop.value.phone || '',
      address: shop.value.address || '',
      logo: shop.value.logo || null,
      owner_id: shop.value.owner_id || null,
      is_active: shop.value.is_active ?? true,
    };

    // Load assignments
    shopAssignments.value = shop.value.shop_assignments || [];

    // Load modules from localStorage (shop settings)
    const savedModules = localStorage.getItem(`shop_modules_${id}`);
    if (savedModules) {
      const parsed = JSON.parse(savedModules);
      modules.value = ALL_MODULES.map(m => ({
        ...m,
        enabled: parsed.includes(m.id),
      }));
    } else {
      // Default: all enabled
      modules.value = ALL_MODULES.map(m => ({ ...m, enabled: true }));
    }

    await Promise.all([loadShopTypes(), loadAllUsers(), loadShopRoles()]);

    const assignedIds = shopAssignments.value.map(a => a.user_id);
    availableUsers.value = allUsers.value.filter((u: any) => !assignedIds.includes(u.id));

  } catch (e: any) {
    showToast(e.message || 'Failed to load shop data', 'error');
  } finally {
    loading.value = false;
  }
}

async function loadShopTypes() {
  try {
    const res = await api.get('/admin/shop-types');
    shopTypes.value = res.data?.data || [];
  } catch (e) {
    shopTypes.value = [];
  }
}

async function loadAllUsers() {
  try {
    const res = await api.get('/admin/users');
    allUsers.value = res.data?.data?.data || [];
  } catch (e) {
    allUsers.value = [];
  }
}

async function loadShopRoles() {
  try {
    const res = await api.get('/admin/shop-roles');
    shopRoles.value = res.data?.data || [];
  } catch (e) {
    shopRoles.value = [
      { id: 2, name: 'Shop Admin' },
      { id: 3, name: 'Manager' },
      { id: 4, name: 'Cashier' },
      { id: 5, name: 'Viewer' },
    ];
  }
}

// ============================================================
// TOGGLE MODULE
// ============================================================
async function toggleModule(module: any) {
  const id = shopId.value;
  if (!id) return;

  // Save to localStorage
  const enabledModules = modules.value.filter(m => m.enabled).map(m => m.id);
  localStorage.setItem(`shop_modules_${id}`, JSON.stringify(enabledModules));

  try {
    await api.post('/admin/shops/update-modules', {
      shop_id: id,
      modules: enabledModules,
    });
    showToast(`Module ${module.enabled ? 'enabled' : 'disabled'}`, 'success');
    await shopStore.fetchShops(true);
  } catch (e: any) {
    // Revert if API fails
    module.enabled = !module.enabled;
    showToast(e.message || 'Failed to update module', 'error');
  }
}

// ============================================================
// SHOP SAVE
// ============================================================
async function saveShop() {
  if (!form.value.name || !form.value.shop_type_id) {
    showToast('Name and Type are required', 'warning');
    return;
  }

  saving.value = true;
  try {
    await api.put(`/admin/shops/${shop.value.id}`, form.value);
    showToast('Shop updated successfully!', 'success');
    await loadData();
  } catch (e: any) {
    showToast(e.message || 'Failed to save shop', 'error');
  } finally {
    saving.value = false;
  }
}

// ============================================================
// USER ASSIGNMENT
// ============================================================
// ============================================================
// NEW / EDIT USER (from the shop page: account + role in this shop in one step)
// ============================================================
const showUserForm = ref(false);
const savingUser = ref(false);
const blankUser = () => ({ id: null as number | null, name: '', email: '', phone: '', password: '', role_id: null as number | null, is_active: true });
const userForm = ref(blankUser());

function openUserForm(a?: any) {
  userForm.value = a
    ? { id: a.user_id ?? a.user?.id, name: a.user?.name || '', email: a.user?.email || '', phone: a.user?.phone || '', password: '', role_id: a.role_id ?? a.role?.id ?? null, is_active: !!a.is_active }
    : blankUser();
  showUserForm.value = true;
}

function firstError(e: any, fallback: string) {
  const errors = e?.response?.data?.errors;
  if (errors) return String((Object.values(errors)[0] as any)?.[0] || fallback);
  return e?.response?.data?.message || fallback;
}

async function saveUserForm() {
  if (!shop.value) return;
  savingUser.value = true;
  try {
    const f = userForm.value;
    let userId = f.id;
    if (userId) {
      const payload: Record<string, any> = { name: f.name, email: f.email, phone: f.phone || null };
      if (f.password) payload.password = f.password;
      await api.put(`/admin/users/${userId}`, payload);
    } else {
      const res = await api.post('/admin/users', { name: f.name, email: f.email, phone: f.phone || null, password: f.password, role: 'regular', is_active: true });
      userId = res.data?.data?.id;
    }
    // Role in this shop (creates or updates the assignment)
    await api.post(`/admin/users/${userId}/assign-shop`, { shop_id: shop.value.id, role_id: f.role_id, is_active: f.is_active });
    showToast(f.id ? 'User updated' : 'User created and added to this shop', 'success');
    showUserForm.value = false;
    await loadData();
  } catch (e: any) {
    showToast(firstError(e, 'Could not save the user'), 'error');
  } finally {
    savingUser.value = false;
  }
}

function openAssignUserModal() {
  selectedUserId.value = null;
  selectedRoleId.value = null;
  showAssignUserModal.value = true;
}

function closeAssignUserModal() {
  showAssignUserModal.value = false;
}

async function assignUser() {
  if (!selectedUserId.value || !selectedRoleId.value) {
    showToast('Select user and role', 'warning');
    return;
  }

  assigning.value = true;
  try {
    await api.post(`/admin/users/${selectedUserId.value}/assign-shop`, {
      shop_id: shop.value.id,
      role_id: selectedRoleId.value,
      is_active: true,
    });
    showToast('User assigned successfully!', 'success');
    closeAssignUserModal();
    await loadData();
  } catch (e: any) {
    showToast(e.message || 'Failed to assign user', 'error');
  } finally {
    assigning.value = false;
  }
}

async function toggleAssignment(a: any) {
  try {
    await api.post(`/admin/users/${a.user_id}/toggle-shop/${shop.value.id}`);
    showToast('User status toggled', 'success');
    await loadData();
  } catch (e: any) {
    showToast(e.message || 'Failed to toggle status', 'error');
  }
}

function removeAssignment(a: any) {
  confirmTitle.value = 'Remove User';
  confirmMessage.value = `Are you sure you want to remove "${a.user?.name}" from this shop?`;
  confirmVariant.value = 'danger';
  confirmAction = async () => {
    try {
      await api.delete(`/admin/users/${a.user_id}/remove-shop/${shop.value.id}`);
      showToast('User removed successfully', 'success');
      await loadData();
    } catch (e: any) {
      showToast(e.message || 'Failed to remove user', 'error');
    }
  };
  showConfirmModal.value = true;
}

// ============================================================
// CONFIRM MODAL
// ============================================================
async function executeConfirm() {
  if (confirmAction) {
    await confirmAction();
    confirmAction = null;
  }
  showConfirmModal.value = false;
}

function cancelConfirm() {
  confirmAction = null;
  showConfirmModal.value = false;
}

// ============================================================
// LIFECYCLE
// ============================================================
watch(() => route.params.id, () => loadData());

onMounted(() => {
  loadData();
});
</script>

<style scoped>
/* ============================================================
   STYLES
   ============================================================ */
.shop-detail { padding: 0; }

/* Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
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

.shop-status-badge {
  font-size: 11px;
  font-weight: 500;
  padding: 2px 12px;
  border-radius: 10px;
  display: inline-block;
}
.shop-status-badge.active {
  background: #d1fae5;
  color: #065f46;
}
.shop-status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.header-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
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

.btn-primary {
  padding: 8px 20px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}
.btn-primary:hover:not(:disabled) {
  background: #047857;
}
.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Loading & Empty States */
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
.empty-state-small {
  padding: 16px;
  text-align: center;
  color: #6b7280;
  font-size: 13px;
}

.shop-content {
  background: white;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  overflow: hidden;
}

/* Tabs */
.tabs-bar {
  display: flex;
  background: #f9fafb;
  border-bottom: 1px solid #e5e7eb;
  padding: 0 16px;
  gap: 4px;
  overflow-x: auto;
}
.tab-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 13px;
  color: #6b7280;
  border-bottom: 2px solid transparent;
  white-space: nowrap;
  transition: all 0.2s;
}
.tab-btn:hover {
  color: #1a2332;
  background: #f3f4f6;
}
.tab-btn.active {
  color: #059669;
  border-bottom-color: #059669;
}

.tab-content {
  padding: 20px;
}
.tab-panel h3 {
  font-size: 16px;
  font-weight: 600;
  color: #1a2332;
  margin: 0 0 16px 0;
}

/* Form */
.form-group {
  margin-bottom: 14px;
}
.form-group label {
  display: block;
  font-size: 12px;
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
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
textarea.form-input {
  resize: vertical;
  min-height: 60px;
}

/* Logo */
.logo-upload-container {
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}
.logo-preview {
  position: relative;
  display: inline-block;
}
.logo-image {
  width: 80px;
  height: 80px;
  object-fit: cover;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}
.remove-logo-btn {
  position: absolute;
  top: -8px;
  right: -8px;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: #ef4444;
  color: white;
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
}
.remove-logo-btn:hover {
  background: #dc2626;
}
.logo-upload-area {
  width: 80px;
  height: 80px;
  border: 2px dashed #d1d5db;
  border-radius: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 11px;
  color: #9ca3af;
  gap: 4px;
  transition: all 0.2s;
}
.logo-upload-area:hover {
  border-color: #059669;
  background: #f0fdf4;
}
.logo-file-input {
  display: none;
}

/* Section Header */
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  flex-wrap: wrap;
  gap: 8px;
}
.section-header h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}
.module-count {
  font-size: 12px;
  background: #e5e7eb;
  padding: 2px 12px;
  border-radius: 10px;
  color: #4b5563;
}
.text-muted {
  color: #6b7280;
  font-size: 13px;
  margin-bottom: 12px;
}

/* Modules Grid */
.modules-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 10px;
  margin: 12px 0;
}
.module-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  transition: all 0.2s;
}
.module-card.disabled {
  opacity: 0.5;
  background: #f3f4f6;
}
.module-info {
  display: flex;
  align-items: center;
  gap: 10px;
}
.module-icon {
  font-size: 20px;
}
.module-name {
  font-size: 13px;
  font-weight: 500;
}

.module-toggle {
  display: flex;
  align-items: center;
  gap: 8px;
}

.toggle-switch {
  position: relative;
  width: 36px;
  height: 20px;
}
.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}
.toggle-slider {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: #d1d5db;
  border-radius: 20px;
  cursor: pointer;
  transition: 0.3s;
}
.toggle-slider::before {
  content: '';
  position: absolute;
  height: 14px;
  width: 14px;
  left: 3px;
  bottom: 3px;
  background: white;
  border-radius: 50%;
  transition: 0.3s;
}
.toggle-switch input:checked + .toggle-slider {
  background: #059669;
}
.toggle-switch input:checked + .toggle-slider::before {
  transform: translateX(16px);
}

.toggle-label {
  font-size: 11px;
  font-weight: 600;
  min-width: 32px;
}
.toggle-label.enabled {
  color: #059669;
}
.toggle-label.disabled {
  color: #9ca3af;
}

/* Users Table */
.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.data-table th {
  text-align: left;
  padding: 8px 12px;
  background: #f9fafb;
  font-size: 11px;
  text-transform: uppercase;
  color: #4b5563;
  border-bottom: 2px solid #e5e7eb;
}
.data-table td {
  padding: 8px 12px;
  border-bottom: 1px solid #f3f4f6;
}
.data-table tr:hover {
  background: #f9fafb;
}

.role-badge {
  background: #e0e7ff;
  color: #1e40af;
  padding: 2px 10px;
  border-radius: 4px;
  font-size: 11px;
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

.action-buttons {
  display: flex;
  gap: 4px;
}
.action-btn {
  padding: 4px 8px;
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 13px;
  border-radius: 4px;
  transition: all 0.2s;
}
.action-btn:hover {
  background: #f3f4f6;
}
.action-btn.danger:hover {
  background: #fee2e2;
  color: #ef4444;
}

/* Modal Actions */
.modal-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  margin-top: 16px;
}

.btn-cancel {
  padding: 8px 18px;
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

.btn-save {
  padding: 8px 18px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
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
.spin {
  animation: spin 1s linear infinite;
}
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 768px) {
  .form-row {
    grid-template-columns: 1fr;
    gap: 0;
  }
  .modules-grid {
    grid-template-columns: 1fr;
  }
  .page-header {
    flex-direction: column;
    align-items: stretch;
  }
  .header-actions {
    flex-wrap: wrap;
  }
  .tabs-bar {
    padding: 0 8px;
  }
  .tab-btn {
    padding: 8px 12px;
    font-size: 12px;
  }
  .tab-btn span:last-child {
    display: none;
  }
}
</style>