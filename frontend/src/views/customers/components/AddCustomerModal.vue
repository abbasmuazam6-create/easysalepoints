<template>
  <AppModal
    v-model="isOpen"
    title="Add Customer"
    size="sm"
    :persistent="true"
    @close="close"
  >
    <template #body>
      <form @submit.prevent="save" class="add-customer-form">
        <!-- Name - Required -->
        <div class="form-group">
          <label class="form-label">Name <span class="text-red-500">*</span></label>
          <input
            v-model="form.name"
            type="text"
            class="form-input"
            :class="{ 'border-red-500': errors.name }"
            placeholder="Enter customer name"
            @focus="errors.name = ''"
          />
          <span v-if="errors.name" class="error-text">{{ errors.name }}</span>
        </div>

        <!-- Phone - Required -->
        <div class="form-group">
          <label class="form-label">Phone <span class="text-red-500">*</span></label>
          <input
            v-model="form.phone"
            type="text"
            class="form-input"
            :class="{ 'border-red-500': errors.phone }"
            placeholder="Enter phone number"
            @focus="errors.phone = ''"
          />
          <span v-if="errors.phone" class="error-text">{{ errors.phone }}</span>
        </div>

        <!-- Address - Optional -->
        <div class="form-group">
          <label class="form-label">Address</label>
          <input
            v-model="form.address"
            type="text"
            class="form-input"
            placeholder="Enter address (optional)"
          />
        </div>

        <!-- Error Message -->
        <div v-if="error" class="error-message">
          {{ error }}
        </div>
      </form>
    </template>

    <template #footer>
      <button type="button" class="btn-cancel" @click="close">Cancel</button>
      <button type="submit" class="btn-save" :disabled="saving" @click="save">
        {{ saving ? 'Saving...' : 'Add Customer' }}
      </button>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';

const props = defineProps<{
  show: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const toastStore = useToastStore();
const shopStore = useShopStore();
const { showToast } = toastStore;

const saving = ref(false);
const error = ref('');

const form = ref({
  name: '',
  phone: '',
  address: '',
});

const errors = ref({
  name: '',
  phone: '',
});

const isOpen = computed({
  get: () => props.show,
  set: (val) => { if (!val) close(); }
});

function close() {
  error.value = '';
  errors.value = { name: '', phone: '' };
  emit('close');
  resetForm();
}

function resetForm() {
  form.value = {
    name: '',
    phone: '',
    address: '',
  };
}

// ============================================================
// ✅ VALIDATE
// ============================================================
function validate(): boolean {
  let isValid = true;
  errors.value = { name: '', phone: '' };

  // ✅ Validate Name
  if (!form.value.name.trim()) {
    errors.value.name = 'Please enter the customer name';
    isValid = false;
  }

  // ✅ Validate Phone
  if (!form.value.phone.trim()) {
    errors.value.phone = 'Please enter the phone number';
    isValid = false;
  }

  return isValid;
}

// ============================================================
// ✅ SAVE
// ============================================================
async function save() {
  // ✅ Clear previous errors
  error.value = '';

  // ✅ Validate
  if (!validate()) {
    const firstError = errors.value.name || errors.value.phone;
    showToast(firstError, 'error');
    return;
  }

  const shopId = shopStore.currentShopId;
  if (!shopId) {
    showToast('No shop selected. Please select a shop first.', 'error');
    return;
  }

  saving.value = true;

  try {
    const payload = {
      shop_id: shopId,
      name: form.value.name.trim(),
      phone: form.value.phone.trim(),
      address: form.value.address.trim() || '',
    };

    emit('save', payload);
  } catch (err: any) {
    console.error('❌ Customer save error:', err);

    const response = err.response;
    const status = response?.status;
    const data = response?.data;

    // ✅ Handle database null constraint errors
    if (data?.message?.includes('null value in column "phone"')) {
      showToast('Please enter the phone number', 'error');
    }
    // ✅ Handle other database null constraint errors
    else if (data?.message?.includes('null value in column')) {
      const match = data.message.match(/column "([^"]+)"/);
      if (match) {
        const column = match[1];
        const friendlyNames: Record<string, string> = {
          phone: 'phone number',
          email: 'email address',
          name: 'customer name',
          address: 'address',
        };
        const friendlyName = friendlyNames[column] || column;
        showToast(`Please enter the ${friendlyName}`, 'error');
      } else {
        showToast('Please fill in all required fields', 'error');
      }
    }
    // ✅ Handle duplicate entry
    else if (data?.message?.includes('Duplicate entry') || data?.message?.includes('already exists')) {
      showToast('A customer with this name already exists. Please use a different name.', 'error');
    }
    // ✅ Handle validation errors (422)
    else if (status === 422 && data?.errors) {
      const fieldErrors = data.errors;
      const firstField = Object.keys(fieldErrors)[0];
      const fieldNames: Record<string, string> = {
        name: 'customer name',
        phone: 'phone number',
        address: 'address',
      };
      const fieldName = fieldNames[firstField] || firstField;
      const errorMsg = fieldErrors[firstField][0];
      let friendlyMsg = errorMsg
        .replace(/^The /, 'Please enter the ')
        .replace(/ field is required\.?$/, '')
        .replace(/ is required\.?$/, '');
      showToast(friendlyMsg, 'error');
    }
    // ✅ Handle other errors
    else if (data?.message) {
      let msg = data.message;
      if (msg.includes('SQL') || msg.includes('DB::') || msg.includes('null value')) {
        msg = 'Please fill in all required fields.';
      }
      showToast(msg, 'error');
    } else {
      showToast('Failed to add customer. Please try again.', 'error');
    }

    error.value = 'Please fix the errors above.';
  } finally {
    saving.value = false;
  }
}

watch(() => props.show, (val) => {
  if (val) resetForm();
});
</script>

<style scoped>
.add-customer-form {
  padding: 2px 0;
}

/* ============================================================
   COMPACT FORM - Smaller fields
   ============================================================ */
.form-group {
  margin-bottom: 10px;
}

.form-group:last-of-type {
  margin-bottom: 0;
}

.form-label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 3px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.text-red-500 {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 5px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  background: #ffffff;
  transition: all 0.2s;
  height: 34px;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* Error state */
.form-input.border-red-500 {
  border-color: #ef4444;
}

.form-input.border-red-500:focus {
  box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.1);
}

/* Error text */
.error-text {
  display: block;
  color: #ef4444;
  font-size: 10px;
  margin-top: 2px;
}

/* Error message */
.error-message {
  color: #dc2626;
  font-size: 11px;
  background: #fef2f2;
  padding: 6px 10px;
  border-radius: 4px;
  border: 1px solid #fecaca;
  margin-top: 4px;
}

/* ============================================================
   FOOTER BUTTONS - Compact
   ============================================================ */
.btn-cancel {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  color: #374151;
  transition: all 0.2s;
}

.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 6px 18px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 500;
  transition: all 0.2s;
}

.btn-save:hover:not(:disabled) {
  background: #047857;
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
</style>