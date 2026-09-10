<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="modelValue"
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
        @click="handleOverlayClick"
      >
        <!-- Backdrop - NO blur, only dark overlay -->
        <div class="absolute inset-0 bg-black/40" />
        
        <!-- Modal Container -->
        <div
          class="relative w-full max-w-md bg-white rounded-xl shadow-2xl pointer-events-auto"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="title ? 'confirm-title' : undefined"
        >
          <!-- Header -->
          <div class="flex items-center gap-3 px-6 py-4 border-b" :class="headerClass">
            <!-- Icon -->
            <div 
              class="flex items-center justify-center w-10 h-10 rounded-full flex-shrink-0"
              :class="iconBackgroundClass"
            >
              <font-awesome-icon 
                :icon="computedIcon" 
                class="text-lg"
                :class="iconColorClass"
              />
            </div>
            
            <!-- Title -->
            <h3 
              id="confirm-title"
              class="text-base font-semibold text-gray-900"
            >
              {{ title || defaultTitle }}
            </h3>
          </div>

          <!-- Body -->
          <div class="px-6 py-4">
            <p class="text-sm text-gray-600 leading-relaxed">
              {{ message || defaultMessage }}
            </p>
          </div>

          <!-- Footer -->
          <div class="flex items-center justify-end gap-3 px-6 py-4 bg-gray-50 rounded-b-xl border-t border-gray-100">
            <button
              type="button"
              class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-gray-400 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-400"
              @click="handleCancel"
              :disabled="loading"
            >
              {{ cancelText }}
            </button>
            
            <button
              type="button"
              class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
              :class="confirmButtonClass"
              @click="handleConfirm"
              :disabled="loading"
            >
              <span class="flex items-center gap-2">
                <font-awesome-icon 
                  v-if="loading" 
                  icon="fa-solid fa-spinner" 
                  class="animate-spin text-sm"
                />
                {{ confirmText }}
              </span>
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { computed } from 'vue';

type Variant = 'danger' | 'warning' | 'primary' | 'success' | 'info';

interface Props {
  modelValue: boolean;
  title?: string;
  message?: string;
  confirmText?: string;
  cancelText?: string;
  variant?: Variant;
  icon?: string;
  loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  confirmText: 'Confirm',
  cancelText: 'Cancel',
  loading: false,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void;
  (e: 'confirm'): void;
  (e: 'cancel'): void;
}>();

// Computed defaults
const defaultTitle = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'Delete Confirmation',
    warning: 'Warning',
    primary: 'Confirm Action',
    success: 'Success',
    info: 'Information',
  };
  return map[props.variant] || 'Confirm';
});

const defaultMessage = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'Are you sure you want to delete this? This action cannot be undone.',
    warning: 'Please confirm this action before proceeding.',
    primary: 'Are you sure you want to proceed with this action?',
    success: 'This action will be completed successfully.',
    info: 'Please review the information below.',
  };
  return map[props.variant] || 'Are you sure?';
});

const defaultIcon = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'fa-solid fa-triangle-exclamation',
    warning: 'fa-solid fa-circle-exclamation',
    primary: 'fa-solid fa-circle-check',
    success: 'fa-solid fa-circle-check',
    info: 'fa-solid fa-circle-info',
  };
  return map[props.variant] || 'fa-solid fa-circle-question';
});

// Computed icon
const computedIcon = computed(() => props.icon || defaultIcon.value);

// Header styles
const headerClass = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'border-red-200 bg-red-50',
    warning: 'border-amber-200 bg-amber-50',
    primary: 'border-emerald-200 bg-emerald-50',
    success: 'border-green-200 bg-green-50',
    info: 'border-blue-200 bg-blue-50',
  };
  return map[props.variant] || 'border-gray-200 bg-gray-50';
});

// Icon background
const iconBackgroundClass = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'bg-red-100',
    warning: 'bg-amber-100',
    primary: 'bg-emerald-100',
    success: 'bg-green-100',
    info: 'bg-blue-100',
  };
  return map[props.variant] || 'bg-gray-100';
});

// Icon color
const iconColorClass = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'text-red-600',
    warning: 'text-amber-600',
    primary: 'text-emerald-600',
    success: 'text-green-600',
    info: 'text-blue-600',
  };
  return map[props.variant] || 'text-gray-600';
});

// Confirm button styles
const confirmButtonClass = computed(() => {
  const map: Record<Variant, string> = {
    danger: 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
    warning: 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500',
    primary: 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500',
    success: 'bg-green-600 hover:bg-green-700 focus:ring-green-500',
    info: 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500',
  };
  return map[props.variant] || 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500';
});

// Handlers
function handleOverlayClick() {
  // Overlay click does nothing (persistent behavior)
  // This matches your requirement #6
}

function handleCancel() {
  if (props.loading) return;
  emit('cancel');
  emit('update:modelValue', false);
}

function handleConfirm() {
  if (props.loading) return;
  emit('confirm');
  // Don't close automatically - parent should close when async operation completes
  // But if not loading, close after emit
  if (!props.loading) {
    emit('update:modelValue', false);
  }
}

// Close modal externally (can be called from parent)
function close() {
  emit('update:modelValue', false);
}

// Expose close method for parent components
defineExpose({
  close,
});
</script>

<style scoped>
/* Same animation as AppModal */
.modal-enter-active,
.modal-leave-active {
  transition: all 0.2s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
  transform: scale(0.95);
}

/* Ensure backdrop is behind everything */
.fixed {
  position: fixed;
}

/* Loading spinner animation */
@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.animate-spin {
  animation: spin 1s linear infinite;
}
</style>