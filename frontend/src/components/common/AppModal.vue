<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-show="modelValue"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none"
      >
        <!-- Modal container -->
        <div
          class="relative bg-white rounded-xl shadow-2xl max-h-[90vh] w-full pointer-events-auto"
          :class="sizeClasses[size]"
        >
          <!-- Header -->
          <div
            v-if="$slots.header || title"
            class="flex items-center justify-between px-4 py-2.5 border-b border-emerald-200 bg-emerald-50 rounded-t-xl"
          >
            <div class="flex-1">
              <h3 v-if="title" class="text-sm font-semibold text-emerald-900">{{ title }}</h3>
              <slot name="header" />
            </div>
            <button
              @click="handleCloseButton"
              class="ml-3 rounded-lg p-1 text-gray-400 hover:bg-gray-200 hover:text-gray-600 transition-colors"
            >
              <font-awesome-icon icon="fa-solid fa-xmark" class="text-lg" />
            </button>
          </div>

          <!-- Body -->
          <div class="overflow-y-auto px-4 py-3" :class="{ 'max-h-[60vh]': !$slots.footer }">
            <slot name="body">
              <slot />
            </slot>
          </div>

          <!-- Footer -->
          <div v-if="$slots.footer" class="border-t border-gray-200 px-4 py-2.5 bg-gray-50 rounded-b-xl">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
type ModalSize = 'xs' | 'sm' | 'md' | 'lg' | 'xl' | 'full';

interface Props {
  modelValue: boolean;
  title?: string;
  size?: ModalSize;
  persistent?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  size: 'sm',  // ✅ Changed default from 'md' to 'sm'
  persistent: false,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void;
  (e: 'close'): void;
}>();

const sizeClasses: Record<ModalSize, string> = {
  xs: 'max-w-sm',      // ~384px
  sm: 'max-w-md',      // ~448px  ✅ New default
  md: 'max-w-lg',      // ~512px
  lg: 'max-w-2xl',     // ~672px
  xl: 'max-w-4xl',     // ~896px
  full: 'max-w-7xl',   // ~1280px
};

const handleCloseButton = () => {
  emit('update:modelValue', false);
  emit('close');
};
</script>

<style>
.modal-enter-active,
.modal-leave-active {
  transition: all 0.2s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
  transform: scale(0.95);
}
</style>