<template>
  <Teleport to="body">
    <Transition name="lm">
      <div v-if="show" class="lm-overlay" @click.self="close">
        <div class="lm-card" role="dialog" aria-modal="true" aria-labelledby="lm-title">
          <!-- Brand side -->
          <div class="lm-brand">
            <img src="/logo.png" :alt="SITE.name" class="lm-logo" />
            <h3>Welcome to {{ SITE.name }}</h3>
            <p>{{ SITE.tagline }}.</p>
            <ul>
              <li><i class="fa-solid fa-cash-register"></i> Fast billing &amp; printing</li>
              <li><i class="fa-solid fa-boxes-stacked"></i> Stock, purchases &amp; khata</li>
              <li><i class="fa-solid fa-chart-line"></i> Reports &amp; day-end cash</li>
            </ul>
          </div>

          <!-- Form side -->
          <div class="lm-form">
            <button class="lm-close" aria-label="Close" @click="close"><i class="fa-solid fa-xmark"></i></button>
            <h4 id="lm-title">Sign in</h4>
            <p class="lm-sub">Use the email and password from your shop admin.</p>

            <form @submit.prevent="handleLogin">
              <label class="lm-label" for="lm-email">Email address</label>
              <div class="lm-input">
                <i class="fa-regular fa-envelope"></i>
                <input id="lm-email" v-model="form.email" type="email" placeholder="you@business.com" autocomplete="username" required />
              </div>

              <label class="lm-label" for="lm-pass">Password</label>
              <div class="lm-input">
                <i class="fa-solid fa-lock"></i>
                <input id="lm-pass" v-model="form.password" :type="showPassword ? 'text' : 'password'" placeholder="Your password" autocomplete="current-password" required />
                <button type="button" class="lm-eye" :aria-label="showPassword ? 'Hide password' : 'Show password'" @click="showPassword = !showPassword">
                  <i class="fa-regular" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
              </div>

              <div v-if="error" class="lm-error"><i class="fa-solid fa-circle-exclamation"></i> {{ error }}</div>

              <button type="submit" class="lm-submit" :disabled="loading">
                <i v-if="loading" class="fa-solid fa-circle-notch fa-spin"></i>
                {{ loading ? 'Signing in…' : 'Sign in' }}
              </button>
            </form>

            <p class="lm-legal">
              By signing in you agree to our
              <RouterLink to="/terms" @click="close">Terms</RouterLink> and
              <RouterLink to="/privacy" @click="close">Privacy Policy</RouterLink>.
            </p>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { SITE } from '@/config/site';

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
const showPassword = ref(false);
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
.lm-overlay { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .55); backdrop-filter: blur(4px); }
.lm-card { display: grid; grid-template-columns: 1fr 1.15fr; width: 100%; max-width: 760px; overflow: hidden; border-radius: 20px; background: #fff; box-shadow: 0 30px 80px rgba(2, 44, 34, .35); }
.lm-brand { position: relative; padding: 36px 30px; color: #ecfdf5; background: radial-gradient(circle at 20% 0%, #34d399 0%, transparent 45%), linear-gradient(160deg, #059669, #065f46); }
.lm-logo { width: 46px; height: 46px; padding: 6px; border-radius: 14px; background: #fff; object-fit: contain; }
.lm-brand h3 { margin: 22px 0 8px; font-size: 22px; font-weight: 900; line-height: 1.2; color: #fff; }
.lm-brand p { font-size: 13px; line-height: 1.6; color: #d1fae5; }
.lm-brand ul { margin-top: 26px; display: flex; flex-direction: column; gap: 12px; font-size: 13px; font-weight: 600; }
.lm-brand li i { width: 26px; height: 26px; margin-right: 8px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: rgba(255,255,255,.15); font-size: 12px; }
.lm-form { position: relative; padding: 36px 32px 28px; }
.lm-close { position: absolute; top: 14px; right: 14px; width: 32px; height: 32px; border-radius: 10px; color: #94a3b8; transition: .2s; }
.lm-close:hover { background: #f1f5f9; color: #0f172a; }
.lm-form h4 { font-size: 24px; font-weight: 900; color: #0f172a; letter-spacing: -.02em; }
.lm-sub { margin: 4px 0 22px; font-size: 13px; color: #64748b; }
.lm-label { display: block; margin: 0 0 6px; font-size: 12px; font-weight: 700; color: #334155; }
.lm-input { position: relative; display: flex; align-items: center; margin-bottom: 16px; border: 1.5px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: .2s; }
.lm-input:focus-within { border-color: #10b981; background: #fff; box-shadow: 0 0 0 4px rgba(16, 185, 129, .12); }
.lm-input > i { padding-left: 14px; font-size: 14px; color: #94a3b8; }
.lm-input input { flex: 1; min-width: 0; padding: 11px 12px; border: 0; outline: 0; background: transparent; font-size: 14px; color: #0f172a; }
.lm-eye { padding: 0 14px; color: #94a3b8; }
.lm-eye:hover { color: #059669; }
.lm-error { display: flex; gap: 8px; align-items: center; margin-bottom: 14px; padding: 10px 12px; border: 1px solid #fecaca; border-radius: 10px; background: #fef2f2; font-size: 13px; color: #b91c1c; }
.lm-submit { display: flex; width: 100%; align-items: center; justify-content: center; gap: 8px; padding: 12px; border-radius: 12px; background: #059669; font-size: 14px; font-weight: 800; color: #fff; box-shadow: 0 10px 24px rgba(5, 150, 105, .28); transition: .2s; }
.lm-submit:hover:not(:disabled) { background: #047857; transform: translateY(-1px); }
.lm-submit:disabled { opacity: .7; cursor: not-allowed; }
.lm-legal { margin-top: 18px; font-size: 11.5px; line-height: 1.6; text-align: center; color: #94a3b8; }
.lm-legal a { font-weight: 700; color: #059669; }
.lm-enter-active, .lm-leave-active { transition: opacity .2s ease; }
.lm-enter-active .lm-card, .lm-leave-active .lm-card { transition: transform .25s ease; }
.lm-enter-from, .lm-leave-to { opacity: 0; }
.lm-enter-from .lm-card, .lm-leave-to .lm-card { transform: translateY(14px) scale(.98); }
@media (max-width: 640px) {
  .lm-card { grid-template-columns: 1fr; max-width: 420px; }
  .lm-brand { display: none; }
  .lm-form { padding: 30px 22px 22px; }
}
</style>
