<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="btn"
    :class="[
      variantClasses[variant],
      sizeClasses[size],
      { 'opacity-50 cursor-not-allowed': disabled || loading },
      { 'relative': loading }
    ]"
    @click="$emit('click', $event)"
  >
    <span v-if="loading" class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2">
      <font-awesome-icon icon="fa-solid fa-spinner" spin />
    </span>
    
    <font-awesome-icon v-if="icon && !loading" :icon="icon" class="mr-2" />
    
    <span :class="{ 'invisible': loading }">
      <slot>Button</slot>
    </span>
  </button>
</template>

<script setup lang="ts">
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';

type Variant = 'primary' | 'secondary' | 'success' | 'danger' | 'warning' | 'info' | 'ghost';
type Size = 'xs' | 'sm' | 'md' | 'lg';

interface Props {
  variant?: Variant;
  size?: Size;
  loading?: boolean;
  disabled?: boolean;
  type?: 'button' | 'submit' | 'reset';
  icon?: string | string[];
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  size: 'md',
  loading: false,
  disabled: false,
  type: 'button',
});

defineEmits<{
  (e: 'click', event: MouseEvent): void;
}>();

const variantClasses: Record<Variant, string> = {
  primary: 'bg-emerald-600 hover:bg-emerald-700 text-white border-transparent',
  secondary: 'bg-gray-200 hover:bg-gray-300 text-gray-800 border-transparent',
  success: 'bg-green-600 hover:bg-green-700 text-white border-transparent',
  danger: 'bg-red-600 hover:bg-red-700 text-white border-transparent',
  warning: 'bg-yellow-500 hover:bg-yellow-600 text-white border-transparent',
  info: 'bg-blue-600 hover:bg-blue-700 text-white border-transparent',
  ghost: 'bg-transparent hover:bg-gray-100 text-gray-700 border-gray-300',
};

const sizeClasses: Record<Size, string> = {
  xs: 'px-1.5 py-0.5 text-[10px] rounded',
  sm: 'px-2 py-1 text-xs rounded',
  md: 'px-3 py-1.5 text-sm rounded-lg',
  lg: 'px-4 py-2 text-base rounded-xl',
};
</script>

<style>@reference "tailwindcss";
@reference "tailwindcss";

.btn {
  @apply inline-flex items-center justify-center font-medium transition-all duration-200 ease-in-out;
  @apply focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500;
  @apply disabled:opacity-50 disabled:cursor-not-allowed;
  min-width: 80px;
}
</style>

