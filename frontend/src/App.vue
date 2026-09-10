<template>
  <div>
    <router-view />
    <ToastContainer position="top-right" />
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth';
import ToastContainer from '@/components/common/ToastContainer.vue';

const authStore = useAuthStore();

onMounted(() => {
  // Check auth status when app mounts
  authStore.checkAuth();
});
</script>