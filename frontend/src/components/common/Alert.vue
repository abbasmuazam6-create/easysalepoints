<template>
  <div
    class="rounded-lg p-4"
    :class="[
      variantClasses[variant],
      { 'border border-gray-200': variant === 'gray' }
    ]"
  >
    <div class="flex items-start gap-3">
      <font-awesome-icon
        :icon="iconClasses[variant]"
        class="mt-0.5 text-lg"
        :class="iconColorClasses[variant]"
      />
      <div class="flex-1">
        <h4 v-if="title" class="text-sm font-semibold" :class="titleColorClasses[variant]">
          {{ title }}
        </h4>
        <p class="text-sm" :class="textColorClasses[variant]">
          <slot>{{ message }}</slot>
        </p>
      </div>
      <button
        v-if="dismissible"
        class="rounded-lg p-1 hover:bg-black/5"
        @click="$emit('dismiss')"
      >
        <font-awesome-icon icon="fa-solid fa-xmark" class="text-sm" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
type Variant = 'success' | 'danger' | 'warning' | 'info' | 'gray';

interface Props {
  variant?: Variant;
  message?: string;
  title?: string;
  dismissible?: boolean;
}

withDefaults(defineProps<Props>(), {
  variant: 'info',
  dismissible: false,
});

defineEmits<{
  (e: 'dismiss'): void;
}>();

const variantClasses: Record<Variant, string> = {
  success: 'bg-emerald-50',
  danger: 'bg-red-50',
  warning: 'bg-yellow-50',
  info: 'bg-blue-50',
  gray: 'bg-gray-50',
};

const iconClasses: Record<Variant, string[]> = {
  success: ['fa-regular', 'fa-circle-check'],
  danger: ['fa-regular', 'fa-circle-xmark'],
  warning: ['fa-regular', 'fa-triangle-exclamation'],
  info: ['fa-regular', 'fa-circle-info'],
  gray: ['fa-regular', 'fa-circle-info'],
};

const iconColorClasses: Record<Variant, string> = {
  success: 'text-emerald-500',
  danger: 'text-red-500',
  warning: 'text-yellow-500',
  info: 'text-blue-500',
  gray: 'text-gray-500',
};

const titleColorClasses: Record<Variant, string> = {
  success: 'text-emerald-800',
  danger: 'text-red-800',
  warning: 'text-yellow-800',
  info: 'text-blue-800',
  gray: 'text-gray-800',
};

const textColorClasses: Record<Variant, string> = {
  success: 'text-emerald-700',
  danger: 'text-red-700',
  warning: 'text-yellow-700',
  info: 'text-blue-700',
  gray: 'text-gray-700',
};
</script>

