<template>
  <AppModal
    :model-value="show"
    title="Add New Supplier"
    size="sm"
    @close="close"
    @update:model-value="close"
  >
    <template #body>
      <form @submit.prevent="handleSubmit" class="space-y-2">
        <!-- Name -->
        <div class="form-group">
          <label class="form-label">Supplier Name <span class="text-red-500">*</span></label>
          <input
            v-model="form.name"
            type="text"
            class="form-input"
            :class="{ 'border-red-500': errors.name }"
            placeholder="Enter supplier name"
            @focus="errors.name = ''"
          />
          <span v-if="errors.name" class="error-text">{{ errors.name }}</span>
        </div>

        <!-- Contact Person -->
        <div class="form-group">
          <label class="form-label">Contact Person</label>
          <input
            v-model="form.contact_person"
            type="text"
            class="form-input"
            placeholder="Enter contact person"
          />
        </div>

        <!-- Phone -->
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

        <!-- Address -->
        <div class="form-group">
          <label class="form-label">Address <span class="text-red-500">*</span></label>
          <input
            v-model="form.address"
            type="text"
            class="form-input"
            :class="{ 'border-red-500': errors.address }"
            placeholder="Enter address"
            @focus="errors.address = ''"
          />
          <span v-if="errors.address" class="error-text">{{ errors.address }}</span>
        </div>

        <!-- Status -->
        <div class="form-check">
          <input
            v-model="form.is_active"
            type="checkbox"
            id="supplierActive"
          />
          <label for="supplierActive">Active</label>
        </div>

        <!-- Error Message -->
        <div v-if="error" class="error-message">
          {{ error }}
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-2 pt-2 border-t border-gray-200">
          <button
            type="button"
            @click="close"
            class="btn-cancel"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="loading"
            class="btn-save"
          >
            {{ loading ? 'Adding...' : 'Add Supplier' }}
          </button>
        </div>
      </form>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import { useToastStore } from '@/stores/toast';

const props = defineProps<{
  show: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const toastStore = useToastStore();
const { showToast } = toastStore;

const loading = ref(false);
const error = ref('');

const form = ref({
  name: '',
  contact_person: '',
  phone: '',
  address: '',
  is_active: true,
});

const errors = ref<Record<string, string>>({
  name: '',
  phone: '',
  address: '',
});

function close() {
  error.value = '';
  errors.value = { name: '', phone: '', address: '' };
  resetForm();
  emit('close');
}

function resetForm() {
  form.value = {
    name: '',
    contact_person: '',
    phone: '',
    address: '',
    is_active: true,
  };
}

// ============================================================
// ✅ VALIDATE WITH FRIENDLY MESSAGES
// ============================================================
function validateForm(): boolean {
  let isValid = true;
  errors.value = { name: '', phone: '', address: '' };

  // ✅ Validate Name
  if (!form.value.name.trim()) {
    errors.value.name = 'Please enter the supplier name';
    isValid = false;
  }

  // ✅ Validate Phone
  if (!form.value.phone.trim()) {
    errors.value.phone = 'Please enter the phone number';
    isValid = false;
  }

  // ✅ Validate Address
  if (!form.value.address.trim()) {
    errors.value.address = 'Please enter the supplier address';
    isValid = false;
  }

  return isValid;
}

// ============================================================
// ✅ SUBMIT - With user-friendly toast messages
// ============================================================
async function handleSubmit() {
  // ✅ Clear previous errors
  error.value = '';
  
  // ✅ Validate with friendly messages
  if (!validateForm()) {
    const firstError = errors.value.name || errors.value.phone || errors.value.address;
    showToast(firstError, 'error');
    return;
  }

  loading.value = true;

  try {
    // ✅ Build payload - ensure empty strings for optional fields
    const payload = {
      name: form.value.name.trim(),
      contact_person: form.value.contact_person.trim() || '',
      phone: form.value.phone.trim(),
      address: form.value.address.trim(),
      is_active: form.value.is_active ? 1 : 0,
    };
    
    // ✅ Emit save event to parent
    emit('save', payload);
  } catch (err: any) {
    console.error('❌ Supplier save error:', err);
    
    // ✅ Handle different error types with user-friendly messages
    const response = err.response;
    const status = response?.status;
    const data = response?.data;
    
    // ✅ Handle validation errors (422)
    if (status === 422 && data?.errors) {
      const fieldErrors = data.errors;
      const fieldNames: Record<string, string> = {
        name: 'supplier name',
        contact_person: 'contact person',
        phone: 'phone number',
        address: 'address',
        email: 'email',
      };
      
      const firstField = Object.keys(fieldErrors)[0];
      const fieldName = fieldNames[firstField] || firstField;
      const errorMsg = fieldErrors[firstField][0];
      
      let friendlyMsg = errorMsg
        .replace(/^The /, 'Please enter the ')
        .replace(/ field is required\.?$/, '')
        .replace(/ is required\.?$/, '');
      
      showToast(friendlyMsg, 'error');
    } 
    // ✅ Handle database null constraint errors
    else if (data?.message?.includes('null value in column "phone"')) {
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
          contact_person: 'contact person',
          tax_number: 'tax number',
          name: 'supplier name',
          address: 'address',
        };
        const friendlyName = friendlyNames[column] || column;
        showToast(`Please enter the ${friendlyName}`, 'error');
      } else {
        showToast('Please fill in all required fields', 'error');
      }
    }
    // ✅ Handle duplicate entry (unique constraint)
    else if (data?.message?.includes('Duplicate entry') || data?.message?.includes('already exists')) {
      showToast('A supplier with this name already exists. Please use a different name.', 'error');
    }
    // ✅ Handle other errors
    else if (data?.message) {
      let msg = data.message;
      if (msg.includes('SQL') || msg.includes('DB::') || msg.includes('null value')) {
        msg = 'Please fill in all required fields.';
      }
      showToast(msg, 'error');
    } else {
      showToast('Failed to add supplier. Please try again.', 'error');
    }
    
    error.value = 'Please fix the errors above.';
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
/* ============================================================
   FORM - Consistent with app design
   ============================================================ */
.form-group {
  margin-bottom: 0;
}

.form-label {
  display: block;
  font-size: 10px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 2px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.text-red-500 {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  transition: all 0.2s;
  background: #ffffff;
  height: 28px;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.form-input::placeholder {
  color: #9ca3af;
  font-size: 11px;
}

/* ✅ Error state */
.form-input.border-red-500 {
  border-color: #ef4444;
}

.form-input.border-red-500:focus {
  box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.1);
}

/* ✅ Error text */
.error-text {
  display: block;
  color: #ef4444;
  font-size: 10px;
  margin-top: 1px;
}

/* ============================================================
   CHECKBOX
   ============================================================ */
.form-check {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 2px;
}

.form-check input[type="checkbox"] {
  width: 14px;
  height: 14px;
  cursor: pointer;
  accent-color: #059669;
}

.form-check label {
  cursor: pointer;
  font-size: 11px;
  color: #4b5563;
}

/* ============================================================
   ERROR MESSAGE
   ============================================================ */
.error-message {
  color: #dc2626;
  font-size: 11px;
  background: #fef2f2;
  padding: 6px 10px;
  border-radius: 4px;
  border: 1px solid #fecaca;
}

/* ============================================================
   BUTTONS - Consistent with app design
   ============================================================ */
.btn-cancel {
  padding: 4px 14px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  color: #374151;
  transition: all 0.2s;
  height: 30px;
}

.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 4px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  transition: all 0.2s;
  height: 30px;
}

.btn-save:hover:not(:disabled) {
  background: #047857;
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* ============================================================
   SPACING
   ============================================================ */
.space-y-2 > * + * {
  margin-top: 6px;
}

.space-y-2 > .form-check {
  margin-top: 4px;
}

.pt-2 {
  padding-top: 6px;
}

.border-t {
  border-top: 1px solid #e5e7eb;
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