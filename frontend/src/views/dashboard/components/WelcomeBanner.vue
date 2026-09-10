<template>
  <div class="welcome-banner">
    <div class="welcome-left">
      <h2>👋 Good {{ timeOfDay }}, {{ userName }}!</h2>
      <p class="date">{{ formattedDate }}</p>
    </div>
    <div class="welcome-right">
      <button class="quick-btn refresh" @click="$emit('refresh')">
        <span class="icon">⟳</span> Refresh
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();

const emit = defineEmits<{
  (e: 'refresh'): void;
}>();

const timeOfDay = computed(() => {
  const hour = new Date().getHours();
  if (hour < 12) return 'Morning';
  if (hour < 17) return 'Afternoon';
  return 'Evening';
});

const userName = computed(() => {
  return authStore.user?.name || 'User';
});

const formattedDate = computed(() => {
  return new Date().toLocaleDateString('en-US', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
});
</script>

<style scoped>
.welcome-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 24px;
  background: linear-gradient(135deg, #f0fdf4, #dcfce7);
  border-radius: 10px;
  border: 1px solid #d1fae5;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 12px;
}

.welcome-left h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #065f46;
}

.welcome-left .date {
  margin: 2px 0 0 0;
  font-size: 13px;
  color: #059669;
}

.welcome-right {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.quick-btn {
  padding: 6px 16px;
  background: white;
  border: 1px solid #d1fae5;
  border-radius: 6px;
  color: #065f46;
  cursor: pointer;
  font-size: 12px;
  display: flex;
  align-items: center;
  gap: 4px;
  transition: all 0.2s;
}

.quick-btn:hover {
  background: #f0fdf4;
  border-color: #059669;
}

.quick-btn.refresh:hover {
  background: #f0fdf4;
  transform: rotate(15deg);
}

.quick-btn .icon {
  font-size: 14px;
}

@media (max-width: 768px) {
  .welcome-banner {
    flex-direction: column;
    align-items: stretch;
    text-align: center;
  }
  .welcome-right {
    justify-content: center;
  }
}
</style>