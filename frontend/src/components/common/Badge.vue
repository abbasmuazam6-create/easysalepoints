<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
    :class="variantClasses[variant]"
  >
    <font-awesome-icon v-if="icon" :icon="icon" class="mr-1 h-3 w-3" />
    <slot>{{ text }}</slot>
  </span>
</template>

<script setup lang="ts">
type Variant = 'success' | 'danger' | 'warning' | 'info' | 'gray';

interface Props {
  variant?: Variant;
  text?: string;
  icon?: string | string[];
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'gray',
});

const variantClasses: Record<Variant, string> = {
  success: 'bg-emerald-100 text-emerald-800',
  danger: 'bg-red-100 text-red-800',
  warning: 'bg-yellow-100 text-yellow-800',
  info: 'bg-blue-100 text-blue-800',
  gray: 'bg-gray-100 text-gray-800',
};
</script>

