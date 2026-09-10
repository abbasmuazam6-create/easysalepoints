<template>
  <div v-if="show" class="modal-overlay" @click.self="close">
    <div class="modal-content">
      <div class="modal-header">
        <h4>🔄 Transfer Stock</h4>
        <button class="modal-close" @click="close">×</button>
      </div>
      <form @submit.prevent="save">
        <div class="modal-body">
          <p>Transferring <strong>{{ product?.name }}</strong></p>
          
          <div class="form-group">
            <label>From Location *</label>
            <select v-model="form.from_location_id" class="form-input" required>
              <option :value="null">Select Source Location</option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                {{ loc.name }}
              </option>
            </select>
          </div>
          
          <div class="form-group">
            <label>To Location *</label>
            <select v-model="form.to_location_id" class="form-input" required>
              <option :value="null">Select Destination Location</option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                {{ loc.name }}
              </option>
            </select>
          </div>
          
          <div class="form-group">
            <label>Quantity *</label>
            <input 
              v-model.number="form.quantity" 
              type="number" 
              class="form-input" 
              :max="product?.stock_quantity || 0" 
              min="1" 
              required 
            />
            <span class="form-hint">Available stock: {{ product?.stock_quantity || 0 }}</span>
          </div>
          
          <div class="form-group">
            <label>Notes</label>
            <textarea v-model="form.notes" class="form-input" rows="2" placeholder="Optional notes..."></textarea>
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-cancel" @click="close">Cancel</button>
          <button type="submit" class="btn-save" :disabled="saving">
            {{ saving ? 'Transferring...' : '💾 Transfer' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';

const props = defineProps<{
  show: boolean;
  product: any;
  locations: any[];
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const form = ref({
  from_location_id: null as number | null,
  to_location_id: null as number | null,
  quantity: 1,
  notes: '',
});

const saving = ref(false);

watch(() => props.product, () => {
  form.value = {
    from_location_id: null,
    to_location_id: null,
    quantity: 1,
    notes: '',
  };
}, { immediate: true });

function close() {
  emit('close');
}

async function save() {
  if (!form.value.from_location_id) {
    alert('Please select source location');
    return;
  }
  if (!form.value.to_location_id) {
    alert('Please select destination location');
    return;
  }
  if (form.value.from_location_id === form.value.to_location_id) {
    alert('Source and destination locations must be different');
    return;
  }
  if (!form.value.quantity || form.value.quantity < 1) {
    alert('Quantity must be at least 1');
    return;
  }
  if (form.value.quantity > (props.product?.stock_quantity || 0)) {
    alert('Quantity exceeds available stock');
    return;
  }

  saving.value = true;
  try {
    await emit('save', form.value);
  } finally {
    saving.value = false;
  }
}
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