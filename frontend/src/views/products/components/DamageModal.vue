<template>
  <div v-if="show" class="modal-overlay" @click.self="close">
    <div class="modal-content">
      <div class="modal-header">
        <h4>⚠️ Mark as Damaged</h4>
        <button class="modal-close" @click="close">×</button>
      </div>
      <form @submit.prevent="save">
        <div class="modal-body">
          <p>Mark <strong>{{ product?.name }}</strong> as damaged?</p>

          <!-- ✅ Location Selection -->
          <div class="form-group">
            <label>Location *</label>
            <select v-model="form.location_id" class="form-input" required>
              <option :value="null">Select Location</option>
              <option 
                v-for="loc in locationOptions" 
                :key="loc.location_id" 
                :value="loc.location_id"
                :disabled="loc.quantity <= 0"
              >
                {{ loc.location_name }} ({{ loc.quantity }} units available)
              </option>
            </select>
            <span class="form-hint" v-if="locationOptions.length === 0">
              No locations found with stock. Add stock first.
            </span>
          </div>

          <div class="form-group">
            <label>Supplier</label>
            <select v-model="form.supplier_id" class="form-input">
              <option :value="null">Auto-fetch from latest purchase</option>
              <option v-for="sup in suppliers" :key="sup.id" :value="sup.id">
                {{ sup.name }}
              </option>
            </select>
          </div>

          <!-- ✅ Custom Reason Support -->
          <div class="form-group">
            <label>Reason *</label>
            <select v-model="form.reason" class="form-input" required>
              <option value="broken">Broken</option>
              <option value="expired">Expired</option>
              <option value="defective">Defective</option>
              <option value="damaged">Damaged</option>
              <option value="custom">✏️ Custom Reason</option>
            </select>
          </div>

          <!-- ✅ Custom Reason Text Input -->
          <div v-if="form.reason === 'custom'" class="form-group">
            <label>Custom Reason *</label>
            <input 
              v-model="form.custom_reason" 
              class="form-input" 
              placeholder="Enter custom reason..." 
              required 
            />
          </div>

          <div class="form-group">
            <label>Quantity *</label>
            <input 
              v-model.number="form.quantity" 
              type="number" 
              class="form-input" 
              :max="maxQuantity" 
              min="1" 
              required 
            />
            <span class="form-hint">Available stock: {{ maxQuantity }}</span>
          </div>

          <div class="form-group">
            <label>Notes</label>
            <textarea v-model="form.notes" class="form-input" rows="2" placeholder="Optional notes..."></textarea>
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-cancel" @click="close">Cancel</button>
          <button type="submit" class="btn-save" :disabled="saving">
            {{ saving ? 'Processing...' : '⚠️ Mark Damaged' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue';

const props = defineProps<{
  show: boolean;
  product: any;
  suppliers: any[];
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

// ============================================================
// STATE
// ============================================================
const form = ref({
  location_id: null as number | null,
  supplier_id: null as number | null,
  reason: 'broken',
  custom_reason: '',
  quantity: 1,
  notes: '',
});

const saving = ref(false);

// ============================================================
// COMPUTED
// ============================================================
const locationOptions = computed(() => {
  if (!props.product?.stock_by_location) return [];
  return props.product.stock_by_location;
});

const maxQuantity = computed(() => {
  if (!props.product) return 0;
  
  // ✅ If location selected, show quantity for that location
  if (form.value.location_id) {
    const loc = locationOptions.value.find(
      l => l.location_id === form.value.location_id
    );
    return loc?.quantity || 0;
  }
  
  // ✅ Show total stock if no location selected
  return props.product.stock_quantity || 0;
});

// ============================================================
// METHODS
// ============================================================
function close() {
  emit('close');
}

async function save() {
  // ✅ Validate location
  if (!form.value.location_id) {
    alert('Please select a location');
    return;
  }

  // ✅ Validate reason
  if (form.value.reason === 'custom' && !form.value.custom_reason.trim()) {
    alert('Please enter a custom reason');
    return;
  }

  // ✅ Validate quantity
  if (!form.value.quantity || form.value.quantity < 1) {
    alert('Quantity must be at least 1');
    return;
  }
  
  if (form.value.quantity > maxQuantity.value) {
    alert(`Quantity exceeds available stock (${maxQuantity.value} available)`);
    return;
  }

  saving.value = true;
  try {
    const data = {
      location_id: form.value.location_id,
      supplier_id: form.value.supplier_id,
      reason: form.value.reason === 'custom' ? form.value.custom_reason : form.value.reason,
      quantity: form.value.quantity,
      notes: form.value.notes,
    };
    await emit('save', data);
  } finally {
    saving.value = false;
  }
}

// ============================================================
// WATCHERS
// ============================================================
watch(() => props.product, () => {
  form.value = {
    location_id: null,
    supplier_id: null,
    reason: 'broken',
    custom_reason: '',
    quantity: 1,
    notes: '',
  };
}, { immediate: true });

// ✅ Reset quantity when location changes
watch(() => form.value.location_id, () => {
  form.value.quantity = 1;
});
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.4);
  z-index: 9999;
  display: flex;
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: white;
  border-radius: 12px;
  padding: 24px;
  max-width: 480px;
  width: 95%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-header h4 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #0f172a;
}

.modal-close {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #94a3b8;
}
.modal-close:hover {
  color: #dc2626;
}

.modal-body {
  margin-bottom: 16px;
}

.form-group {
  margin-bottom: 12px;
}

.form-group label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #4b5563;
  margin-bottom: 4px;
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

textarea.form-input {
  resize: vertical;
}

.form-hint {
  font-size: 11px;
  color: #6b7280;
  display: block;
  margin-top: 2px;
}

.modal-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  padding-top: 12px;
  border-top: 1px solid #e5e7eb;
}

.btn-cancel {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
}
.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 6px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
}
.btn-save:hover {
  background: #047857;
}
.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
</style>