<template>
  <div class="feed-types-page">
    <div class="page-header">
      <div>
        <h1>Feed Types</h1>
        <p class="text-muted">Manage your animal feed types</p>
      </div>
      <AppButton @click="openCreateModal" icon="➕">Add Feed Type</AppButton>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
      <SearchBar v-model="search" placeholder="Search feed types..." @search="handleSearch" />
      <AppSelect
        v-model="filterStatus"
        :options="statusOptions"
        placeholder="All Status"
        @change="handleFilter"
      />
    </div>

    <!-- Table -->
    <DataTable
      :data="filteredFeedTypes"
      :loading="loading"
      :columns="columns"
      :actions="actions"
      @edit="openEditModal"
      @delete="handleDelete"
    />

    <!-- Create/Edit Modal -->
    <AppModal
      v-model="showModal"
      :title="isEditing ? 'Edit Feed Type' : 'Add Feed Type'"
      :loading="saving"
      @confirm="saveFeedType"
      @cancel="closeModal"
    >
      <form @submit.prevent="saveFeedType">
        <FormInput
          v-model="form.name"
          label="Feed Type Name"
          required
          placeholder="Enter feed type name..."
        />
        <FormTextarea
          v-model="form.description"
          label="Description"
          placeholder="Enter description..."
          rows="3"
        />
        <div class="form-check">
          <input type="checkbox" v-model="form.is_active" id="isActive" />
          <label for="isActive">Active</label>
        </div>
      </form>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useFeedTypeStore } from '@/stores/feedType';
import { useNotification } from '@/composables/useNotification';
import type { FeedType } from '@/api/feedTypes';

const feedTypeStore = useFeedTypeStore();
const { showNotification } = useNotification();

// State
const search = ref('');
const filterStatus = ref('');
const loading = ref(false);
const saving = ref(false);
const showModal = ref(false);
const isEditing = ref(false);
const selectedId = ref<number | null>(null);

// Form
const form = ref({
  name: '',
  description: '',
  is_active: true,
});

// Columns
const columns = [
  { key: 'name', label: 'Name', sortable: true },
  { key: 'description', label: 'Description' },
  { key: 'is_active', label: 'Status', render: (row: FeedType) => row.is_active ? '✅ Active' : '❌ Inactive' },
  { key: 'created_at', label: 'Created', render: (row: FeedType) => new Date(row.created_at).toLocaleDateString() },
];

const actions = [
  { label: 'Edit', icon: '✏️', action: 'edit' },
  { label: 'Delete', icon: '🗑️', action: 'delete' },
];

// Options
const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
];

// Computed
const filteredFeedTypes = computed(() => {
  let data = feedTypeStore.feedTypes;

  if (search.value) {
    const q = search.value.toLowerCase();
    data = data.filter((f) => f.name.toLowerCase().includes(q) || f.description?.toLowerCase().includes(q));
  }

  if (filterStatus.value === 'active') {
    data = data.filter((f) => f.is_active);
  } else if (filterStatus.value === 'inactive') {
    data = data.filter((f) => !f.is_active);
  }

  return data;
});

// Methods
const loadData = async () => {
  loading.value = true;
  try {
    await feedTypeStore.fetchFeedTypes();
  } finally {
    loading.value = false;
  }
};

const openCreateModal = () => {
  isEditing.value = false;
  selectedId.value = null;
  form.value = {
    name: '',
    description: '',
    is_active: true,
  };
  showModal.value = true;
};

const openEditModal = (id: number) => {
  const feedType = feedTypeStore.feedTypes.find((f) => f.id === id);
  if (!feedType) return;

  isEditing.value = true;
  selectedId.value = id;
  form.value = {
    name: feedType.name,
    description: feedType.description || '',
    is_active: feedType.is_active,
  };
  showModal.value = true;
};

const saveFeedType = async () => {
  saving.value = true;
  try {
    if (isEditing.value && selectedId.value) {
      await feedTypeStore.updateFeedType(selectedId.value, form.value);
      showNotification('Feed type updated successfully!', 'success');
    } else {
      await feedTypeStore.createFeedType(form.value);
      showNotification('Feed type created successfully!', 'success');
    }
    showModal.value = false;
    await loadData();
  } catch (error: any) {
    showNotification(error.message || 'Failed to save feed type', 'error');
  } finally {
    saving.value = false;
  }
};

const handleDelete = async (id: number) => {
  if (!confirm('Are you sure you want to delete this feed type?')) return;
  try {
    await feedTypeStore.deleteFeedType(id);
    showNotification('Feed type deleted successfully!', 'success');
    await loadData();
  } catch (error: any) {
    showNotification(error.message || 'Failed to delete feed type', 'error');
  }
};

const closeModal = () => {
  showModal.value = false;
};

const handleSearch = () => {
  // Search is handled by computed property
};

const handleFilter = () => {
  // Filter is handled by computed property
};

// Lifecycle
onMounted(() => {
  loadData();
});
</script>

<style scoped>
.feed-types-page {
  padding: 24px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.page-header h1 {
  font-size: 24px;
  font-weight: 600;
  color: #1a2332;
}

.page-header .text-muted {
  color: #6b7280;
  margin-top: 4px;
}

.filters-bar {
  display: flex;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.filters-bar .search-bar {
  flex: 1;
  min-width: 200px;
}

.filters-bar select {
  min-width: 150px;
}

.form-check {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 8px;
}

.form-check input[type="checkbox"] {
  width: 18px;
  height: 18px;
  cursor: pointer;
}

.form-check label {
  cursor: pointer;
  font-size: 14px;
  color: #4b5563;
}
</style>