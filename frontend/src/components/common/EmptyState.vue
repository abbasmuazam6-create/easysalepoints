<template>
  <div class="flex flex-col items-center justify-center py-12 text-center">
    <font-awesome-icon
      :icon="icon"
      class="mb-4 text-5xl"
      :class="iconColor || 'text-gray-300'"
    />
    <h3 class="mb-1 text-lg font-semibold text-gray-900">{{ title }}</h3>
    <p class="text-sm text-gray-500">{{ description }}</p>
    <slot name="action">
      <AppButton
        v-if="actionText"
        variant="primary"
        class="mt-4"
        @click="$emit('action')"
      >
        {{ actionText }}
      </AppButton>
    </slot>
  </div>
</template>

<script setup lang="ts">
import AppButton from './AppButton.vue';

interface Props {
  icon?: string | string[];
  iconColor?: string;
  title?: string;
  description?: string;
  actionText?: string;
}

withDefaults(defineProps<Props>(), {
  title: 'No data available',
  description: 'There is nothing to display here yet.',
});

defineEmits<{
  (e: 'action'): void;
}>();
</script>

