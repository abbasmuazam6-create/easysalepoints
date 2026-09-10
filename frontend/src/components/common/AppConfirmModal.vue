<template>
  <AppModal
    :model-value="modelValue"
    :title="title"
    size="sm"
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <template #body>
      <div class="text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
          <font-awesome-icon icon="fa-solid fa-triangle-exclamation" class="text-2xl text-red-600" />
        </div>
        <h3 class="mt-4 text-lg font-semibold text-gray-900">{{ title }}</h3>
        <p class="mt-2 text-sm text-gray-500">{{ message }}</p>
      </div>
    </template>
    
    <template #footer>
      <div class="flex justify-end gap-3">
        <AppButton variant="secondary" @click="handleCancel">
          {{ cancelText }}
        </AppButton>
        <AppButton variant="danger" :loading="loading" @click="handleConfirm">
          {{ confirmText }}
        </AppButton>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import AppModal from './AppModal.vue';
import AppButton from './AppButton.vue';

interface Props {
  modelValue: boolean;
  title?: string;
  message?: string;
  confirmText?: string;
  cancelText?: string;
  loading?: boolean;
  variant?: 'primary' | 'danger' | 'secondary';
}

withDefaults(defineProps<Props>(), {
  title: 'Are you sure?',
  message: 'This action cannot be undone.',
  confirmText: 'Confirm',
  cancelText: 'Cancel',
  loading: false,
  variant: 'danger',
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void;
  (e: 'confirm'): void;
  (e: 'cancel'): void;
}>();

const handleConfirm = () => {
  emit('confirm');
};

const handleCancel = () => {
  emit('cancel');
  emit('update:modelValue', false);
};
</script>

