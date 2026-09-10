<template>
  <AppModal
    :show="show"
    title="Edit Supplier"
    size="lg"
    @close="close"
  >
    <template #body>
      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <!-- Name -->
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Supplier Name *</label>
            <input
              v-model="form.name"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
              required
            />
          </div>

          <!-- Company Name -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
            <input
              v-model="form.company_name"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Contact Person -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label>
            <input
              v-model="form.contact_person"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Phone -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
            <input
              v-model="form.phone"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Email -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input
              v-model="form.email"
              type="email"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Address -->
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
            <input
              v-model="form.address"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Tax Number -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tax Number</label>
            <input
              v-model="form.tax_number"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Opening Balance -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Opening Balance</label>
            <input
              v-model.number="form.opening_balance"
              type="number"
              step="0.01"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
            />
          </div>

          <!-- Status -->
          <div class="col-span-2">
            <label class="flex items-center gap-2">
              <input
                v-model="form.is_active"
                type="checkbox"
                class="w-4 h-4 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
              />
              <span class="text-sm text-gray-700">Active</span>
            </label>
          </div>
        </div>

        <!-- Error Message -->
        <div v-if="error" class="text-red-600 text-sm bg-red-50 p-3 rounded-lg">
          {{ error }}
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-3 pt-4 border-t">
          <button
            type="button"
            @click="close"
            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="loading"
            class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ loading ? 'Saving...' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import AppModal from '@/components/common/AppModal.vue';

const props = defineProps<{
  show: boolean;
  supplier: any | null;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const loading = ref(false);
const error = ref('');

const form = ref({
  id: null as number | null,
  name: '',
  company_name: '',
  contact_person: '',
  phone: '',
  email: '',
  address: '',
  tax_number: '',
  opening_balance: 0,
  is_active: true,
});

watch(
  () => props.supplier,
  (supplier) => {
    if (supplier) {
      form.value = {
        id: supplier.id || null,
        name: supplier.name || '',
        company_name: supplier.company_name || '',
        contact_person: supplier.contact_person || '',
        phone: supplier.phone || '',
        email: supplier.email || '',
        address: supplier.address || '',
        tax_number: supplier.tax_number || '',
        opening_balance: supplier.opening_balance || 0,
        is_active: supplier.is_active !== undefined ? supplier.is_active : true,
      };
    }
  },
  { immediate: true }
);

function close() {
  error.value = '';
  emit('close');
}

async function handleSubmit() {
  if (!form.value.name.trim()) {
    error.value = 'Supplier name is required';
    return;
  }

  loading.value = true;
  error.value = '';

  try {
    emit('save', form.value);
  } catch (err: any) {
    error.value = err.message || 'Failed to update supplier';
  } finally {
    loading.value = false;
  }
}
</script>