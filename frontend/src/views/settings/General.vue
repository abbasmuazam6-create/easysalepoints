<template>
  <div class="general-settings">
    <!-- Header -->
    <div class="settings-header">
      <div class="header-left">
        <h3>⚙️ General Settings</h3>
        <p class="header-subtitle">Manage your shop information and branding</p>
      </div>
    </div>

    <!-- Settings Form -->
    <form @submit.prevent="saveSettings" class="settings-form">
      <fieldset :disabled="!canEdit" style="border: 0; padding: 0; margin: 0; min-width: 0">
      <!-- Logo & Shop Info in One Row -->
      <div class="form-section">
        <div class="form-row">
          <!-- Logo -->
          <div class="form-group logo-group">
            <label class="form-label">Logo</label>
            <div class="logo-upload-container">
              <div v-if="form.logo" class="logo-preview-wrapper">
                <div class="logo-preview">
                  <img :src="getLogoUrl(form.logo)" alt="Shop Logo" class="logo-image" />
                </div>
                <button type="button" class="btn-remove-logo" @click="removeLogo">✕</button>
              </div>
              <div v-else class="logo-upload-area" @click="triggerFileInput">
                <span class="upload-icon">📤</span>
                <span class="upload-text">Upload</span>
              </div>
              <input type="file" ref="logoInput" class="logo-file-input" accept="image/*" @change="handleLogoUpload" />
            </div>
            <span v-if="logoError" class="error-text">{{ logoError }}</span>
          </div>

          <!-- Shop Name -->
          <div class="form-group">
            <label class="form-label">Shop Name <span class="required">*</span></label>
            <input 
              v-model="form.name" 
              type="text" 
              class="form-input" 
              :class="{ 'input-error': errors.name }"
              placeholder="Shop name..." 
              required 
            />
            <span v-if="errors.name" class="error-text">{{ errors.name }}</span>
          </div>
        </div>

        <div class="form-row">
          <!-- Phone -->
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input 
              v-model="form.phone" 
              type="text" 
              class="form-input" 
              placeholder="Phone number..." 
            />
          </div>

          <!-- Address -->
          <div class="form-group">
            <label class="form-label">Address</label>
            <input 
              v-model="form.address" 
              type="text" 
              class="form-input" 
              placeholder="Shop address..." 
            />
          </div>
        </div>
      </div>

      </fieldset>

      <!-- Actions -->
      <div class="form-actions">
        <span v-if="!canEdit" class="readonly-note">You can view these details. Ask your shop admin to change them.</span>
        <button v-else type="submit" class="btn-save" :disabled="saving">
          <span v-if="saving" class="spinner"></span>
          {{ saving ? 'Saving...' : '💾 Save' }}
        </button>
      </div>

      <!-- Message -->
      <div v-if="message" class="toast-message" :class="messageType">
        {{ message }}
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import api from '@/api';
import { usePermissions } from '@/composables/usePermissions';

// Shop admins (shop-settings.edit) and super admins can change the current shop's details
const { can } = usePermissions();
const canEdit = computed(() => can('shop-settings.edit'));

const toastStore = useToastStore();
const { showToast } = toastStore;
const shopStore = useShopStore();

const saving = ref(false);
const logoInput = ref<HTMLInputElement | null>(null);
const logoError = ref('');
const message = ref('');
const messageType = ref('success');

const form = ref({
  name: '',
  phone: '',
  address: '',
  logo: null as string | null,
  email: '',
});

const errors = ref({
  name: '',
});

function getLogoUrl(path: string): string {
  if (!path) return '';
  if (path.startsWith('http')) return path;
  return `/storage/${path}`;
}

function triggerFileInput() {
  logoInput.value?.click();
}

async function handleLogoUpload(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  if (file.size > 2 * 1024 * 1024) {
    logoError.value = 'Max 2MB';
    return;
  }
  if (!file.type.startsWith('image/')) {
    logoError.value = 'Invalid image';
    return;
  }
  logoError.value = '';

  const formData = new FormData();
  formData.append('logo', file);

  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) {
      showToast('No shop selected', 'error');
      return;
    }

    const res = await api.post('/shop/logo', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    
    if (res.data.success) {
      form.value.logo = res.data.data.logo;
      showToast('Logo uploaded!', 'success');
      await shopStore.fetchShops(true);
    }
  } catch (e: any) {
    showToast(e.response?.data?.message || 'Upload failed', 'error');
  }
  input.value = '';
}

async function removeLogo() {
  if (!confirm('Remove logo?')) return;
  
  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) return;
    
    await api.delete('/shop/logo');
    form.value.logo = null;
    showToast('Logo removed', 'success');
    await shopStore.fetchShops(true);
  } catch (e: any) {
    showToast(e.response?.data?.message || 'Failed to remove', 'error');
  }
}

async function loadSettings() {
  try {
    const shop = shopStore.currentShop;
    if (shop) {
      form.value.name = shop.name || '';
      form.value.phone = shop.phone || '';
      form.value.address = shop.address || '';
      form.value.logo = shop.logo || null;
      form.value.email = shop.email || '';
    }
  } catch (e: any) {
    showToast(e.message || 'Failed to load', 'error');
  }
}

async function saveSettings() {
  errors.value.name = '';
  if (!form.value.name.trim()) {
    errors.value.name = 'Shop name is required';
    showToast('Shop name is required', 'warning');
    return;
  }

  saving.value = true;
  message.value = '';
  
  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) {
      showToast('No shop selected', 'error');
      return;
    }

    await api.put('/shop/profile', {
      name: form.value.name.trim(),
      phone: form.value.phone || '',
      address: form.value.address || '',
      email: form.value.email || '',
    });

    message.value = 'Settings saved!';
    messageType.value = 'success';
    showToast('Settings saved!', 'success');
    
    await shopStore.fetchShops(true);
    
    setTimeout(() => {
      message.value = '';
    }, 3000);
  } catch (e: any) {
    const errMsg = e.response?.data?.message || 'Failed to save';
    message.value = errMsg;
    messageType.value = 'error';
    showToast(errMsg, 'error');
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadSettings();
});
</script>

<style scoped>
.general-settings {
  padding: 20px 28px;
  min-height: 100%;
  max-width: 100%;
}

/* Header */
.settings-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 1px solid #e5e7eb;
}

.header-left h3 {
  font-size: 18px;
  font-weight: 700;
  color: #1a2332;
  margin: 0 0 2px 0;
}

.header-subtitle {
  font-size: 12px;
  color: #6b7280;
  margin: 0;
}

/* Form */
.settings-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
  width: 100%;
}

.form-section {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 18px 22px;
  width: 100%;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

/* Logo Group */
.logo-group {
  max-width: 200px;
}

.logo-upload-container {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo-preview-wrapper {
  display: flex;
  align-items: center;
  gap: 8px;
}

.logo-preview {
  width: 56px;
  height: 56px;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e5e7eb;
  background: #f9fafb;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.logo-image {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.btn-remove-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  background: #fee2e2;
  color: #dc2626;
  border: none;
  border-radius: 50%;
  cursor: pointer;
  font-size: 10px;
  transition: all 0.2s;
  flex-shrink: 0;
}

.btn-remove-logo:hover {
  background: #fecaca;
}

.logo-upload-area {
  width: 56px;
  height: 56px;
  border: 2px dashed #d1d5db;
  border-radius: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s;
  background: #fafafa;
  flex-shrink: 0;
}

.logo-upload-area:hover {
  border-color: #059669;
  background: #f0fdf4;
}

.upload-icon {
  font-size: 18px;
  line-height: 1;
}

.upload-text {
  font-size: 8px;
  font-weight: 500;
  color: #6b7280;
}

.logo-file-input {
  display: none;
}

/* Form Inputs */
.form-group {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.form-label {
  font-size: 11px;
  font-weight: 600;
  color: #374151;
  letter-spacing: 0.3px;
}

.required {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  transition: all 0.2s;
  background: white;
  height: 34px;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.08);
}

.form-input::placeholder {
  color: #9ca3af;
  font-size: 11px;
}

.form-input.input-error {
  border-color: #ef4444;
}

.error-text {
  font-size: 10px;
  color: #ef4444;
}

/* Actions */
.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 12px;
  border-top: 1px solid #e5e7eb;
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
  display: flex;
  align-items: center;
  gap: 6px;
  height: 32px;
}

.btn-save:hover:not(:disabled) {
  background: #047857;
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinner {
  display: inline-block;
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Toast */
.toast-message {
  padding: 8px 14px;
  border-radius: 4px;
  font-size: 12px;
  margin-top: 8px;
}

.toast-message.success {
  background: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.toast-message.error {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

/* Responsive */
@media (max-width: 768px) {
  .general-settings {
    padding: 12px 16px;
  }

  .form-row {
    grid-template-columns: 1fr;
    gap: 12px;
  }

  .form-section {
    padding: 14px 16px;
  }

  .logo-group {
    max-width: 100%;
  }

  .form-actions {
    justify-content: stretch;
  }

  .btn-save {
    width: 100%;
    justify-content: center;
  }
}
.readonly-note { font-size: 13px; color: #6b7280; }
</style>