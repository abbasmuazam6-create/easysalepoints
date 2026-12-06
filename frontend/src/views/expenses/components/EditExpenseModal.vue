<template>
  <AppModal
    :model-value="show"
    title="Edit Expense"
    size="sm"
    @close="close"
  >
    <template #body>
      <form @submit.prevent="save" class="space-y-2">
        <div class="form-group">
          <label class="form-label">Category</label>
          <select
            v-model="form.category"
            class="form-control form-control-sm"
          >
            <option value="">Select Category</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.name">
              {{ cat.name }}
            </option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Description</label>
          <input
            v-model="form.description"
            type="text"
            class="form-control form-control-sm"
            placeholder="Enter description"
          />
        </div>

        <div class="form-group">
          <label class="form-label">Amount</label>
          <input
            v-model.number="form.amount"
            type="number"
            step="0.01"
            min="0"
            class="form-control form-control-sm"
            placeholder="Enter amount"
          />
        </div>

        <div class="form-group">
          <label class="form-label">Date</label>
          <input
            v-model="form.expense_date"
            type="date"
            class="form-control form-control-sm"
          />
        </div>

        <div class="form-group">
          <label class="form-label">Payment Method</label>
          <select
            v-model="form.payment_method"
            class="form-control form-control-sm"
          >
            <option value="">Select Payment Method</option>
            <option value="cash">Cash</option>
                  <option value="drawer_cash">Drawer cash (from till)</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="mobile">Mobile</option>
            <option value="cheque">Cheque</option>
          </select>
        </div>
      </form>
    </template>

    <template #footer>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn btn-secondary btn-sm" @click="close">Cancel</button>
        <button type="button" class="btn btn-primary btn-sm" @click="save" :disabled="loading">
          <span v-if="loading">Saving...</span>
          <span v-else>Update</span>
        </button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import api from '@/api';
import { useShopStore } from '@/stores/shop';

const props = defineProps<{
  show: boolean;
  expense: any;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const shopStore = useShopStore();
const loading = ref(false);
const categories = ref<any[]>([]);

const form = ref({
  category: '',
  description: '',
  amount: 0,
  expense_date: '',
  payment_method: '',
});

// Load categories
async function loadCategories() {
  try {
    const shopType = shopStore.currentShopType || 'auto-parts';
    const response = await api.get('/expense-categories', {
      params: {
        shop_id: shopStore.currentShopId,
        shop_type: shopType,
        active_only: true,
      }
    });
    
    if (response.data.success) {
      categories.value = Array.isArray(response.data.data) 
        ? response.data.data 
        : (response.data.data?.data || []);
    }
  } catch (error) {
    console.error('Error loading expense categories:', error);
  }
}

watch(() => props.expense, (expense) => {
  if (expense) {
    form.value = {
      category: expense.category || '',
      description: expense.description || '',
      amount: expense.amount || 0,
      expense_date: expense.expense_date || '',
      payment_method: expense.payment_method || '',
    };
  }
}, { immediate: true });

watch(() => props.show, (val) => {
  if (val) {
    loadCategories();
  }
});

function close() {
  emit('close');
}

function save() {
  emit('save', form.value);
}

onMounted(() => {
  loadCategories();
});
</script>

<style scoped>
.form-group {
  margin-bottom: 6px;
}

.form-label {
  display: block;
  font-size: 10px;
  font-weight: 600;
  color: #4b5563;
  margin-bottom: 2px;
}

.form-control-sm {
  width: 100%;
  padding: 4px 8px;
  font-size: 11px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: #ffffff;
  transition: all 0.2s;
  outline: none;
}

.form-control-sm:focus {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.12);
}

.form-control-sm::placeholder {
  color: #9ca3af;
  font-size: 10px;
}

.btn {
  padding: 4px 12px;
  font-size: 11px;
  font-weight: 500;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.2s;
  border: 1px solid transparent;
}

.btn-sm {
  padding: 3px 10px;
  font-size: 10px;
}

.btn-primary {
  background: #059669;
  color: white;
  border-color: #059669;
}

.btn-primary:hover {
  background: #047857;
  border-color: #047857;
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-secondary {
  background: #f3f4f6;
  color: #4b5563;
  border-color: #d1d5db;
}

.btn-secondary:hover {
  background: #e5e7eb;
}

.space-y-2 > * + * {
  margin-top: 4px;
}
</style>