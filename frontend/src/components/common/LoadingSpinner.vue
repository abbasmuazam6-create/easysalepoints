<template>
  <div class="flex flex-col items-center justify-center" :class="sizeClasses[size]">
    <!-- Logo with spinning ring -->
    <div v-if="logo" class="relative" :class="containerSizeClasses[size]">
      <!-- Spinning ring background -->
      <div
        class="absolute inset-0 rounded-full border-4 border-emerald-200"
        :class="ringBorderSize[size]"
      ></div>
      <!-- Spinning ring top (animated) -->
      <div
        class="absolute inset-0 rounded-full border-t-4 border-emerald-600 animate-spin"
        :class="ringBorderSize[size]"
        style="border-right-color: transparent; border-bottom-color: transparent; border-left-color: transparent;"
      ></div>
      <!-- Logo image -->
      <img
        :src="logo"
        alt="Shop Logo"
        class="rounded-full object-contain p-1 relative z-10 bg-white"
        :class="logoSizeClasses[size]"
        @error="handleImageError"
      />
    </div>

    <!-- Fallback spinner (if no logo) -->
    <font-awesome-icon
      v-else
      icon="fa-solid fa-spinner"
      spin
      class="text-emerald-500"
      :class="sizeIconClasses[size]"
    />

    <!-- Optional text -->
    <span v-if="text" class="mt-3 text-gray-500" :class="textSizeClasses[size]">
      {{ text }}
    </span>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';

type Size = 'xs' | 'sm' | 'md' | 'lg' | 'xl';

interface Props {
  size?: Size;
  text?: string;
  logo?: string;
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md',
});

const emit = defineEmits<{
  (e: 'error'): void;
}>();

const hasError = ref(false);

const sizeClasses: Record<Size, string> = {
  xs: 'h-4',
  sm: 'h-6',
  md: 'h-8',
  lg: 'h-12',
  xl: 'h-16',
};

const containerSizeClasses: Record<Size, string> = {
  xs: 'w-8 h-8',
  sm: 'w-12 h-12',
  md: 'w-16 h-16',
  lg: 'w-20 h-20',
  xl: 'w-24 h-24',
};

const logoSizeClasses: Record<Size, string> = {
  xs: 'w-6 h-6',
  sm: 'w-10 h-10',
  md: 'w-14 h-14',
  lg: 'w-18 h-18',
  xl: 'w-22 h-22',
};

const ringBorderSize: Record<Size, string> = {
  xs: 'border-2',
  sm: 'border-3',
  md: 'border-4',
  lg: 'border-4',
  xl: 'border-4',
};

const sizeIconClasses: Record<Size, string> = {
  xs: 'text-sm',
  sm: 'text-lg',
  md: 'text-2xl',
  lg: 'text-3xl',
  xl: 'text-4xl',
};

const textSizeClasses: Record<Size, string> = {
  xs: 'text-xs',
  sm: 'text-sm',
  md: 'text-sm',
  lg: 'text-base',
  xl: 'text-lg',
};

// If image fails to load, emit error and show fallback
const handleImageError = () => {
  hasError.value = true;
  emit('error');
};
</script>