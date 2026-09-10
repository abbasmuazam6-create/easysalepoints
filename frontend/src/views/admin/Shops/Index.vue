<template>
  <div class="admin-shops">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Shops Management</h2>
      <span class="item-count">{{ shops.length }} shops</span>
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
      search-placeholder="Search shops by name, email, or phone..."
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
        Total: {{ shops.length }} shops
      </span>
    </div>

    <!-- Loading State -->
    <LoadingSpinner v-if="loading" />

    <!-- Empty State -->
    <div v-else-if="!shops || shops.length === 0" class="empty-state">
      <div class="empty-icon">No shops found</div>
      <h4>{{ emptyMessage }}</h4>
      <p>{{ emptySubMessage }}</p>
    </div>

    <!-- DataTable -->
    <DataTable
      v-else
      :data="shops"
      :columns="columns"
      :loading="loading"
      :selectable="true"
      :selected-ids="selectedIds"
      :show-actions="true"
      :show-total="true"
      empty-message="No shops found"
      @update:selected-ids="selectedIds = $event"
      @edit="editShop"
      @delete="confirmDelete"
    >
      <!-- Custom: Name (double-click opens in new tab) -->
      <template #col-name="{ item }">
        <div class="shop-name-cell" @dblclick="openShopTab(item)">
          <span class="shop-name">{{ item.name }}</span>
          <span class="shop-hint">(double-click to open)</span>
        </div>
      </template>

      <!-- Custom: Type -->
      <template #col-type="{ item }">
        <span class="type-badge">{{ item.shop_type?.name || '-' }}</span>
      </template>

      <!-- Custom: Email -->
      <template #col-email="{ item }">
        <span class="email-text">{{ item.email || '-' }}</span>
      </template>

      <!-- Custom: Phone -->
      <template #col-phone="{ item }">
        <span class="phone-text">{{ item.phone || '-' }}</span>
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

      <!-- Custom Actions -->
      <template #col-actions="{ item }">
        <div class="action-buttons">
          <button class="action-btn view" @click.stop="openShopTab(item)" title="Open in Tab">
            <font-awesome-icon icon="fa-solid fa-external-link-alt" />
          </button>
          <button class="action-btn edit" @click.stop="editShop(item)" title="Edit">
            <font-awesome-icon icon="fa-solid fa-pen" />
          </button>
          <button class="action-btn toggle" @click.stop="toggleShop(item)" title="Toggle Status">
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
            <strong>Total Shops</strong>
          </td>
          <td></td>
          <td></td>
          <td></td>
          <td>
            <strong>{{ shops.reduce((sum, shop) => sum + (shop.users_count || 0), 0) }}</strong>
          </td>
          <td></td>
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
      :title="editingShop ? 'Edit Shop' : 'Add Shop'"
      size="md"
      @close="closeModal"
    >
      <template #body>
        <form @submit.prevent="saveShop">
          <div class="form-group">
            <label>Name <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" required />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input v-model="form.email" type="email" class="form-input" />
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input v-model="form.phone" class="form-input" />
          </div>
          <div class="form-group">
            <label>Shop Type <span class="required">*</span></label>
            <select v-model="form.shop_type_id" class="form-input" required>
              <option :value="null">Select Type</option>
              <option
                v-for="type in shopTypes"
                :key="type.id"
                :value="type.id"
              >
                {{ type.name }}
              </option>
            </select>
          </div>
          <div class="form-group">
            <label>Address</label>
            <textarea v-model="form.address" class="form-input" rows="2"></textarea>
          </div>
          <div class="form-group">
            <label>Owner</label>
            <select v-model="form.owner_id" class="form-input">
              <option :value="null">None</option>
              <option
                v-for="user in users"
                :key="user.id"
                :value="user.id"
              >
                {{ user.name }}
              </option>
            </select>
          </div>
          <div class="form-check">
            <input type="checkbox" v-model="form.is_active" id="shopActive" />
            <label for="shopActive">Active</label>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn-cancel" @click="closeModal">
              Cancel
            </button>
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
      title="Delete Shop"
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
import { ref, onMounted, watch, onActivated, computed, markRaw } from 'vue';
import { useRouter } from 'vue-router';
import { useAdminShopStore } from '@/stores/admin/shop';
import { useAdminShopTypeStore } from '@/stores/admin/shopType';
import { useAdminUserStore } from '@/stores/admin/user';
import { useToastStore } from '@/stores/toast';
import { useAdminTabStore } from '@/stores/adminTabs';
import ActionBar from '@/components/common/ActionBar.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import DataTable from '@/components/common/DataTable.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import AppModal from '@/components/common/AppModal.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import api from '@/api';
import ShopDetail from '@/views/admin/Shops/Detail.vue';

// Types
interface Shop {
  id: number;
  name: string;
  email?: string;
  phone?: string;
  address?: string;
  is_active: boolean;
  shop_type_id?: number;
  shop_type?: { id: number; name: string };
  owner_id?: number;
  owner?: { id: number; name: string };
  users_count?: number;
  users?: any[];
  created_at?: string;
  roles_with_visibility?: any[];
}

// ============================================================
// STORES & ROUTER
// ============================================================
const router = useRouter();
const adminTabStore = useAdminTabStore();
const shopStore = useAdminShopStore();
const shopTypeStore = useAdminShopTypeStore();
const userStore = useAdminUserStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED STORE VALUES
// ============================================================
const shops = computed(() => shopStore.shops);
const pagination = computed(() => shopStore.pagination);
const loading = computed(() => shopStore.loading);

// ============================================================
// STATE
// ============================================================
const selectedIds = ref<number[]>([]);
const saving = ref(false);
const showModal = ref(false);
const showConfirmModal = ref(false);
const editingShop = ref<Shop | null>(null);
const deleteTarget = ref<Shop | null>(null);
const confirmMessage = ref('');
const shopTypes = ref<any[]>([]);
const users = ref<any[]>([]);
const lastUpdated = ref('');

// Filters
const filters = ref({
  search: '',
  shop_type_id: null as number | null,
  is_active: null as boolean | null,
});

// Form
const form = ref({
  name: '',
  email: '',
  phone: '',
  address: '',
  shop_type_id: null as number | null,
  owner_id: null as number | null,
  is_active: true,
});

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => {
  return [
    {
      key: 'add',
      label: 'Add Shop',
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
      key: 'shop_type_id',
      label: 'Shop Type',
      type: 'select',
      options: [
        { value: null, label: 'All Types' },
        ...shopTypes.value.map(type => ({
          value: type.id,
          label: type.name,
        })),
      ],
    },
    {
      key: 'is_active',
      label: 'Status',
      type: 'select',
      options: [
        { value: null, label: 'All Status' },
        { value: true, label: 'Active' },
        { value: false, label: 'Inactive' },
      ],
    },
  ];
});

// ============================================================
// TABLE COLUMNS
// ============================================================
const columns = computed(() => {
  return [
    { key: 'name', label: 'Name', width: '20%' },
    { key: 'type', label: 'Type', width: '12%' },
    { key: 'email', label: 'Email', width: '18%' },
    { key: 'phone', label: 'Phone', width: '12%' },
    { key: 'users', label: 'Users', width: '8%', align: 'center' },
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
    { key: 'actions', label: 'Actions', width: '20%' },
  ];
});

// ============================================================
// COMPUTED
// ============================================================
const emptyMessage = computed(() => {
  if (filters.value.search || filters.value.shop_type_id || filters.value.is_active !== null) {
    return 'No shops match your filters';
  }
  return 'No shops found';
});

const emptySubMessage = computed(() => {
  if (filters.value.search || filters.value.shop_type_id || filters.value.is_active !== null) {
    return 'Try adjusting your filters';
  }
  return 'Click "Add Shop" to create your first shop';
});

// ============================================================
// METHODS
// ============================================================
function resetForm() {
  form.value = {
    name: '',
    email: '',
    phone: '',
    address: '',
    shop_type_id: null,
    owner_id: null,
    is_active: true,
  };
  editingShop.value = null;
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
  filters.value = { search: '', shop_type_id: null, is_active: null };
  loadData();
}

// Open shop detail in new tab
function openShopTab(shop: any) {
  const id = shop.id;
  const name = shop.name || `Shop #${id}`;
  
  if (!id) {
    showToast('Invalid shop ID', 'error');
    return;
  }
  
  const tabId = `admin-shop-${id}`;
  const existingTab = adminTabStore.getTab(tabId);
  const path = `/admin/shops/${id}`;
  
  if (existingTab) {
    adminTabStore.setActiveTab(tabId);
    router.push(path);
    return;
  }
  
  adminTabStore.addTab({
    id: tabId,
    label: name,
    icon: 'fa-solid fa-store',
    component: markRaw(ShopDetail),
    path: path,
    props: { id: id },
  });
  
  router.push(path);
}

async function loadShopTypes() {
  try {
    const response = await api.get('/admin/shop-types', {
      params: { is_active: true }
    });
    if (response.data?.data?.data) {
      shopTypes.value = response.data.data.data;
    } else if (response.data?.data) {
      shopTypes.value = Array.isArray(response.data.data) ? response.data.data : [];
    } else {
      shopTypes.value = [];
    }
  } catch (error) {
    console.error('Error loading shop types:', error);
    shopTypes.value = [];
  }
}

async function loadUsers() {
  try {
    const response = await api.get('/admin/users', {
      params: { is_active: true }
    });
    if (response.data?.data?.data) {
      users.value = response.data.data.data;
    } else if (response.data?.data) {
      users.value = Array.isArray(response.data.data) ? response.data.data : [];
    } else {
      users.value = [];
    }
  } catch (error) {
    console.error('Error loading users:', error);
    users.value = [];
  }
}

async function loadData() {
  try {
    await shopStore.fetchShops(filters.value);
    await Promise.all([loadShopTypes(), loadUsers()]);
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
  await shopStore.fetchShops({ ...filters.value, page });
}

function openCreateModal() {
  resetForm();
  showModal.value = true;
}

function editShop(shop: any) {
  editingShop.value = shop;
  form.value = { ...shop };
  showModal.value = true;
}

async function saveShop() {
  if (!form.value.name) {
    showToast('Name is required', 'warning');
    return;
  }
  if (!form.value.shop_type_id) {
    showToast('Shop type is required', 'warning');
    return;
  }

  saving.value = true;
  try {
    const shopData = {
      name: form.value.name,
      shop_type_id: form.value.shop_type_id,
      email: form.value.email || null,
      phone: form.value.phone || null,
      address: form.value.address || null,
      owner_id: form.value.owner_id || null,
      is_active: form.value.is_active ?? true,
      business_type: 'retail',
      currency: 'PKR',
    };
    
    if (editingShop.value) {
      await shopStore.updateShop(editingShop.value.id, shopData);
      showToast('Shop updated successfully!', 'success');
    } else {
      await shopStore.createShop(shopData);
      showToast('Shop created successfully!', 'success');
    }
    closeModal();
    await loadData();
  } catch (error: any) {
    const message = error.response?.data?.errors 
      ? Object.values(error.response.data.errors).flat().join(', ')
      : error.response?.data?.message || 'Failed to save shop';
    showToast(message, 'error');
  } finally {
    saving.value = false;
  }
}

function closeModal() {
  showModal.value = false;
  resetForm();
}

async function toggleShop(shop: any) {
  try {
    await shopStore.toggleShopStatus(shop.id);
    showToast(`Shop ${shop.is_active ? 'deactivated' : 'activated'} successfully!`, 'success');
    await loadData();
  } catch (error: any) {
    showToast(error.message || 'Failed to toggle status', 'error');
  }
}

function confirmDelete(shop: any) {
  deleteTarget.value = shop;
  confirmMessage.value = `Are you sure you want to delete "${shop.name}"? This action cannot be undone.`;
  showConfirmModal.value = true;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await shopStore.deleteShop(deleteTarget.value.id);
    showToast('Shop deleted successfully!', 'success');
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
// WATCHERS
// ============================================================
watch(() => router.currentRoute.value.path, (newPath) => {
  if (newPath === '/admin/shops') {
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
.admin-shops { padding: 0; }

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

/* Shop Name */
.shop-name-cell {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}
.shop-name {
  font-weight: 500;
  color: #1a2332;
}
.shop-hint {
  font-size: 9px;
  color: #9ca3af;
  font-style: italic;
}

.type-badge {
  display: inline-block;
  padding: 2px 10px;
  background: #e0e7ff;
  color: #1e40af;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 500;
}

.email-text, .phone-text {
  color: #4b5563;
  font-size: 12px;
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
.action-btn.view:hover {
  background: #dbeafe;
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

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.4);
  z-index: 99999;
  display: flex;
  justify-content: center;
  align-items: center;
}
.modal-content {
  background: white;
  border-radius: 8px;
  padding: 20px 24px;
  max-width: 600px;
  width: 95%;
  max-height: 90vh;
  overflow-y: auto;
}
.view-modal {
  max-width: 800px !important;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.modal-header h4 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}
.modal-close {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #9ca3af;
}
.modal-close:hover {
  color: #ef4444;
}
.modal-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  margin-top: 16px;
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

/* Responsive */
@media (max-width: 768px) {
  .view-grid {
    grid-template-columns: 1fr;
  }
  .modal-content {
    padding: 16px;
  }
}
</style>