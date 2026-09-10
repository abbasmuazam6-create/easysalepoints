<template>
  <AppModal
    :model-value="show"
    :title="editData ? 'Edit Demand' : 'Add Demand'"
    size="md"
    @close="close"
  >
    <template #body>
      <form @submit.prevent="save" class="space-y-3">
        <div class="form-group">
          <label class="form-label">Product *</label>
          <input
            v-model="form.product"
            type="text"
            class="form-control"
            placeholder="Enter product name"
            required
          />
        </div>

        <div class="form-group">
          <label class="form-label">Category</label>
          <select v-model="form.category_id" class="form-control">
            <option :value="null">Select Category</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
            </option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Customer</label>
          <input
            v-model="form.customer"
            type="text"
            class="form-control"
            placeholder="Customer name"
          />
        </div>

        <div class="form-group">
          <label class="form-label">Notes</label>
          <textarea
            v-model="form.notes"
            class="form-control"
            rows="2"
            placeholder="Additional notes"
          />
        </div>
      </form>
    </template>

    <template #footer>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn-cancel" @click="close">Cancel</button>
        <button type="button" class="btn-save" @click="save" :disabled="saving">
          {{ saving ? 'Saving...' : (editData ? 'Update' : 'Add') }}
        </button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import AppModal from '@/components/common/AppModal.vue';

const props = defineProps<{
  show: boolean;
  editData: any;
  categories: any[];
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const saving = ref(false);
const form = ref({
  product: '',
  category_id: null as number | null,
  customer: '',
  notes: '',
});

watch(() => props.editData, (data) => {
  if (data) {
    form.value = {
      product: data.product || '',
      category_id: data.category_id || null,
      customer: data.customer || '',
      notes: data.notes || '',
    };
  } else {
    form.value = {
      product: '',
      category_id: null,
      customer: '',
      notes: '',
    };
  }
}, { immediate: true });

watch(() => props.show, (val) => {
  if (!val) {
    form.value = {
      product: '',
      category_id: null,
      customer: '',
      notes: '',
    };
  }
});

function close() {
  emit('close');
}

function save() {
  if (!form.value.product.trim()) {
    return;
  }
  emit('save', form.value);
}
</script>

<style scoped>
.space-y-3 > * + * {
  margin-top: 8px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.form-label {
  font-size: 10px;
  font-weight: 600;
  color: #4b5563;
}

.form-control {
  padding: 5px 10px;
  font-size: 11px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  outline: none;
  transition: border-color 0.2s;
  background: #fff;
}

.form-control:focus {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.08);
}

textarea.form-control {
  resize: vertical;
  min-height: 40px;
}

.btn-cancel {
  padding: 4px 14px;
  font-size: 10px;
  font-weight: 500;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: #fff;
  color: #4b5563;
  cursor: pointer;
}

.btn-cancel:hover {
  background: #f3f4f6;
}

.btn-save {
  padding: 4px 16px;
  font-size: 10px;
  font-weight: 500;
  border: none;
  border-radius: 4px;
  background: #059669;
  color: #fff;
  cursor: pointer;
}

.btn-save:hover {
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