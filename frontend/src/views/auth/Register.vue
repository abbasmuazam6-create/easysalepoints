<template>
  <AuthLayout>
    <div class="bg-white rounded-2xl shadow-xl p-8">
      <div class="text-center mb-8">
        <h2 class="text-2xl font-bold text-gray-900">Create Account</h2>
        <p class="text-gray-500 mt-1">Get started with EasyShop POS</p>
      </div>

      <form @submit.prevent="handleRegister" class="space-y-4">
        <FormInput
          v-model="form.name"
          label="Full Name"
          placeholder="John Doe"
          :error="errors.name"
          required
        />

        <FormInput
          v-model="form.email"
          label="Email Address"
          type="email"
          placeholder="john@example.com"
          :error="errors.email"
          required
        />

        <FormInput
          v-model="form.phone"
          label="Phone Number"
          type="tel"
          placeholder="03001234567"
          :error="errors.phone"
        />

        <FormInput
          v-model="form.password"
          label="Password"
          type="password"
          placeholder="Min 8 characters"
          :error="errors.password"
          required
        />

        <FormInput
          v-model="form.password_confirmation"
          label="Confirm Password"
          type="password"
          placeholder="Confirm your password"
          :error="errors.password_confirmation"
          required
        />

        <div v-if="formError" class="text-sm text-red-600 bg-red-50 rounded-lg p-3">
          {{ formError }}
        </div>

        <AppButton type="submit" :loading="authStore.isLoading" class="w-full">
          Create Account
        </AppButton>
      </form>

      <p class="text-center text-sm text-gray-500 mt-6">
        Already have an account?
        <RouterLink to="/login" class="text-emerald-600 hover:text-emerald-700 font-medium">
          Sign In
        </RouterLink>
      </p>
    </div>
  </AuthLayout>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useNotification } from '@/composables/useNotification';
import AuthLayout from '@/components/layouts/AuthLayout.vue';
import FormInput from '@/components/forms/FormInput.vue';
import AppButton from '@/components/common/AppButton.vue';

const router = useRouter();
const authStore = useAuthStore();
const { success, error } = useNotification();

const form = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
});

const errors = reactive({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
});

const formError = ref('');

const handleRegister = async () => {
  // Clear previous errors
  Object.keys(errors).forEach(key => (errors as any)[key] = '');
  formError.value = '';

  // Validate
  if (!form.name) {
    errors.name = 'Name is required';
    return;
  }
  if (!form.email) {
    errors.email = 'Email is required';
    return;
  }
  if (!form.password) {
    errors.password = 'Password is required';
    return;
  }
  if (form.password.length < 8) {
    errors.password = 'Password must be at least 8 characters';
    return;
  }
  if (form.password !== form.password_confirmation) {
    errors.password_confirmation = 'Passwords do not match';
    return;
  }

  const result = await authStore.register(form);

  if (result.success) {
    success('Account created successfully!');
    router.push('/dashboard');
  } else {
    if (result.errors) {
      Object.assign(errors, result.errors);
    }
    formError.value = result.message || 'Registration failed. Please try again.';
    error(formError.value);
  }
};
</script>