<template>
  <div
    class="pointer-events-auto rounded-xl shadow-lg p-4 border transition-all"
    :class="[
      typeClasses[notification.type],
      { 'animate-slide-in': isVisible }
    ]"
  >
    <div class="flex items-start gap-3">
      <!-- Icon -->
      <div class="flex-shrink-0 mt-0.5">
        <font-awesome-icon :icon="iconClasses[notification.type]" class="text-lg" />
      </div>

      <!-- Message -->
      <div class="flex-1 min-w-0">
        <p class="text-sm font-medium" :class="textClasses[notification.type]">
          {{ notification.message }}
        </p>
      </div>

      <!-- Close button -->
      <button
        @click="$emit('close')"
        class="flex-shrink-0 rounded-lg p-1 hover:bg-black/10 transition-colors"
      >
        <font-awesome-icon icon="fa-solid fa-xmark" class="text-sm" />
      </button>
    </div>

    <!-- Progress bar -->
    <div
      v-if="notification.duration"
      class="mt-2 h-0.5 rounded-full overflow-hidden bg-black/10"
    >
      <div
        class="h-full transition-all duration-[5000ms] linear"
        :class="progressClasses[notification.type]"
        :style="{ width: progress + '%' }"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import type { Notification } from '@/composables/useNotification';

interface Props {
  notification: Notification;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'close'): void;
}>();

const isVisible = ref(false);
const progress = ref(100);

const typeClasses = {
  success: 'bg-emerald-50 border-emerald-200',
  error: 'bg-red-50 border-red-200',
  warning: 'bg-yellow-50 border-yellow-200',
  info: 'bg-blue-50 border-blue-200',
};

const textClasses = {
  success: 'text-emerald-800',
  error: 'text-red-800',
  warning: 'text-yellow-800',
  info: 'text-blue-800',
};

const iconClasses = {
  success: ['fa-regular', 'fa-circle-check'],
  error: ['fa-regular', 'fa-circle-xmark'],
  warning: ['fa-regular', 'fa-triangle-exclamation'],
  info: ['fa-regular', 'fa-circle-info'],
};

const progressClasses = {
  success: 'bg-emerald-500',
  error: 'bg-red-500',
  warning: 'bg-yellow-500',
  info: 'bg-blue-500',
};

let progressInterval: number | null = null;

onMounted(() => {
  isVisible.value = true;

  if (props.notification.duration) {
    const step = 100 / (props.notification.duration / 16);
    progressInterval = window.setInterval(() => {
      progress.value = Math.max(0, progress.value - step);
    }, 16);
  }
});

onUnmounted(() => {
  if (progressInterval) {
    clearInterval(progressInterval);
  }
});
</script>

<style>@reference "tailwindcss";
@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.animate-slide-in {
  animation: slideIn 0.3s ease forwards;
}
</style>

