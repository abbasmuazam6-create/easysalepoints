<template>
  <Teleport to="body">
    <div class="esm-overlay" role="presentation">
      <div
        class="esm-panel"
        role="dialog"
        aria-modal="true"
        :aria-label="`Edit Sale #${saleId}`"
      >
        <div class="esm-header">
          <span class="esm-header-title">✏️ Edit Sale</span>
          <button class="esm-close-btn" @click="handleClose" aria-label="Close">
            ✕ Close
          </button>
        </div>

        <div class="esm-body">
          <!--
            Key forces a fresh SalePOS instance per saleId. Combined with
            the parent using v-if to mount/unmount this whole modal, this
            guarantees there is never a stale instance left over from a
            previous edit session.
          -->
          <SalePOS
            :key="saleId"
            :sale-id="saleId"
            :embedded="true"
            @close="handleClose"
            @saved="handleSaved"
          />
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { onMounted, onBeforeUnmount } from 'vue';
// Adjust this import path to wherever SalePOS.vue actually lives in your project.
import SalePOS from '@/views/sales/POS.vue';

interface Props {
  saleId: number;
  /**
   * Whether clicking the dark backdrop closes the modal. Defaults to
   * false — a sale form can hold a lot of unsaved input, so an
   * accidental outside-click shouldn't be able to discard it silently.
   */
  closeOnBackdrop?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  closeOnBackdrop: false,
});

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'saved', data: any): void;
}>();

function handleClose() {
  emit('close');
}

function handleSaved(data: any) {
  emit('saved', data);
}

function handleEscape(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    handleClose();
  }
}

onMounted(() => {
  document.addEventListener('keydown', handleEscape);
  document.body.style.overflow = 'hidden';
});

onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleEscape);
  document.body.style.overflow = '';
});
</script>

<style scoped>
.esm-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 16px;
}

.esm-panel {
  position: relative;
  background: white;
  border-radius: 10px;
  width: 96vw;
  height: 94vh;
  max-width: 1600px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.esm-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 16px;
  border-bottom: 1px solid #e5e7eb;
  flex-shrink: 0;
  background: #f9fafb;
}

.esm-header-title {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.esm-close-btn {
  padding: 5px 12px;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  color: #4b5563;
  cursor: pointer;
  transition: background 0.15s;
}

.esm-close-btn:hover {
  background: #f3f4f6;
}

.esm-body {
  flex: 1;
  overflow: hidden;
  min-height: 0;
}

@media (max-width: 768px) {
  .esm-overlay {
    padding: 0;
  }

  .esm-panel {
    width: 100vw;
    height: 100vh;
    max-width: none;
    border-radius: 0;
  }
}
</style>