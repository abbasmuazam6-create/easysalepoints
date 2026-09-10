<template>
  <div v-if="show" class="modal-overlay" @click.self="close">
    <div class="modal-content">
      <button class="modal-close" @click="close">×</button>
      
      <div class="modal-header">
        <h4>LOGIN</h4>
      </div>
      
      <form @submit.prevent="handleLogin">
        <div class="form-group">
          <label>Email Address</label>
          <input 
            v-model="form.email" 
            type="email" 
            class="form-input" 
            placeholder="Enter your email"
            required 
          />
        </div>
        
        <div class="form-group">
          <label>Password</label>
          <input 
            v-model="form.password" 
            type="password" 
            class="form-input" 
            placeholder="Enter your password"
            required 
          />
        </div>
        
        <div v-if="error" class="error-message">
          {{ error }}
        </div>
        
        <button type="submit" class="btn-login" :disabled="loading">
          {{ loading ? 'Logging in...' : 'Login' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const authStore = useAuthStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const props = defineProps<{
  show: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:show', value: boolean): void;
  (e: 'close'): void;
}>();

const form = ref({
  email: '',
  password: '',
});
const loading = ref(false);
const error = ref('');

function close() {
  emit('update:show', false);
  emit('close');
  form.value = { email: '', password: '' };
  error.value = '';
}

async function handleLogin() {
  if (!form.value.email) {
    error.value = 'Email is required';
    return;
  }
  if (!form.value.password) {
    error.value = 'Password is required';
    return;
  }
  
  loading.value = true;
  error.value = '';
  
  try {
    const result = await authStore.login({
      email: form.value.email.trim(),
      password: form.value.password
    });
    
    if (result.success) {
      showToast('Login successful!', 'success');
      close();
      await router.push('/dashboard');
    } else {
      error.value = result.message || 'Login failed';
      showToast(error.value, 'error');
    }
  } catch (err: any) {
    error.value = err.message || 'Login failed';
    showToast(error.value, 'error');
  } finally {
    loading.value = false;
  }
}

watch(() => props.show, (val) => {
  if (val) {
    form.value = { email: '', password: '' };
    error.value = '';
  }
});
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  z-index: 9999;
  display: flex;
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: white;
  border-radius: 12px;
  padding: 32px 32px 28px;
  max-width: 400px;
  width: 95%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  position: relative;
}

.modal-close {
  position: absolute;
  top: 12px;
  right: 16px;
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #94a3b8;
  transition: color 0.2s;
  line-height: 1;
}
.modal-close:hover {
  color: #ef4444;
}

.modal-header {
  text-align: center;
  margin-bottom: 28px;
}

.modal-header h4 {
  margin: 0;
  font-size: 26px;
  font-weight: 700;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  color: #0f172a;
  letter-spacing: 0.02em;
}

.form-group {
  margin-bottom: 18px;
}

.form-group label {
  display: block;
  font-size: 14px;
  font-weight: 400;
  font-family: 'Times New Roman', Times, serif;
  color: #334155;
  margin-bottom: 5px;
  letter-spacing: 0.01em;
}

.form-input {
  width: 100%;
  padding: 9px 14px;
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  transition: all 0.2s;
  background: #fafbfc;
  color: #0f172a;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.08);
  background: white;
}

.form-input::placeholder {
  color: #94a3b8;
  font-size: 13px;
}

.error-message {
  padding: 10px 14px;
  background: #fef2f2;
  color: #dc2626;
  border-radius: 8px;
  font-size: 13px;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  margin-bottom: 16px;
  border: 1px solid #fecaca;
}

.btn-login {
  width: 100%;
  padding: 11px 24px;
  background: linear-gradient(135deg, #059669, #10b981);
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  transition: all 0.3s ease;
  margin-top: 4px;
  box-shadow: 0 4px 15px rgba(5, 150, 105, 0.3);
}

.btn-login:hover:not(:disabled) {
  background: linear-gradient(135deg, #047857, #059669);
  transform: translateY(-1px);
  box-shadow: 0 6px 25px rgba(5, 150, 105, 0.4);
}

.btn-login:active:not(:disabled) {
  transform: scale(0.98);
}

.btn-login:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}
</style>