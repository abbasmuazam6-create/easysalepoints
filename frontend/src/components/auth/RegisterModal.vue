<template>
  <Teleport to="body">
    <div 
      v-if="show" 
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm transition-opacity"
      @click.self="$emit('close')"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6 max-h-[90vh] overflow-y-auto">
        <!-- Header -->
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-gray-800">Create Account</h3>
          <button 
            @click="$emit('close')" 
            class="text-gray-400 hover:text-gray-600 transition-colors p-1 rounded hover:bg-gray-100"
          >
            <font-awesome-icon icon="fa-solid fa-xmark" class="text-lg" />
          </button>
        </div>
        
        <!-- Body -->
        <div>
          <div class="text-center mb-4">
            <div class="w-12 h-12 bg-emerald-500 rounded-xl flex items-center justify-center text-white text-xl font-bold mx-auto mb-2">
              E
            </div>
            <p class="text-xs text-gray-400">Get started with EasyShop POS</p>
          </div>

          <form @submit.prevent="handleRegister" class="space-y-3">
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Full Name</label>
              <input 
                v-model="form.name"
                type="text" 
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition-colors"
                placeholder="John Doe"
                required
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Email</label>
              <input 
                v-model="form.email"
                type="email" 
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition-colors"
                placeholder="john@example.com"
                required
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Phone</label>
              <input 
                v-model="form.phone"
                type="tel" 
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition-colors"
                placeholder="03001234567"
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Password</label>
              <input 
                v-model="form.password"
                type="password" 
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition-colors"
                placeholder="Min 8 characters"
                required
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Confirm Password</label>
              <input 
                v-model="form.password_confirmation"
                type="password" 
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition-colors"
                placeholder="Confirm your password"
                required
              />
            </div>

            <button 
              type="submit"
              :disabled="loading"
              class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-medium py-2 rounded-lg transition-colors flex items-center justify-center text-sm disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <font-awesome-icon v-if="loading" icon="fa-solid fa-spinner" spin class="mr-2" />
              {{ loading ? 'Creating account...' : 'Create Account' }}
            </button>

            <p v-if="error" class="text-red-500 text-xs text-center">{{ error }}</p>
            
            <p class="text-center text-[10px] text-gray-400">
              Already have an account? 
              <button type="button" @click="$emit('switch-to-login')" class="text-emerald-600 hover:text-emerald-700 font-medium">
                Sign In
              </button>
            </p>
          </form>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useNotification } from '@/composables/useNotification';

const props = defineProps<{ show: boolean }>();
const emit = defineEmits(['close', 'register-success', 'switch-to-login']);

const router = useRouter();
const authStore = useAuthStore();
const { success, error: notifyError } = useNotification();

const form = ref({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
});
const loading = ref(false);
const error = ref('');

async function handleRegister() {
  loading.value = true;
  error.value = '';
  
  try {
    const result = await authStore.register(form.value);
    
    if (result.success) {
      success('Account created successfully!');
      emit('register-success');
      emit('close');
      router.push('/dashboard');
    } else {
      error.value = result.message || 'Registration failed. Please try again.';
      notifyError(error.value);
    }
  } catch (err: any) {
    error.value = err.response?.data?.message || 'Registration failed. Please try again.';
    notifyError(error.value);
  } finally {
    loading.value = false;
  }
}
</script>