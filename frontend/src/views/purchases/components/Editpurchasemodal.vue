<template>
  <!--
    Teleport to <body> so this modal's stacking/overflow is never affected
    by whatever container (tab panel, card, etc.) it happens to be opened
    from.
  -->
  <Teleport to="body">
    <div class="epm-overlay" role="presentation">
      <div
        class="epm-panel"
        role="dialog"
        aria-modal="true"
        :aria-label="`Edit Purchase #${purchaseId}`"
      >
        <div class="epm-header">
          <span class="epm-header-title">✏️ Edit Purchase</span>
          <button class="epm-close-btn" @click="handleClose" aria-label="Close">
            ✕ Close
          </button>
        </div>

        <div class="epm-body">
          <!--
            Key forces a fresh CreatePurchase instance per purchaseId.
            Combined with the parent using v-if to mount/unmount this
            whole modal, this guarantees there is never a stale instance
            left over from a previous edit session — the exact class of
            bug we fixed on the route-based version of this screen.
          -->
          <CreatePurchase
            :key="purchaseId"
            :edit-mode="true"
            :purchase-id="purchaseId"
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
// Adjust this import path to wherever Create.vue actually lives in your project.
import CreatePurchase from '@/views/purchases/Create.vue';

interface Props {
  purchaseId: number;
  /**
   * Whether clicking the dark backdrop closes the modal. Defaults to
   * false — a purchase form can hold a lot of unsaved input, so an
   * accidental outside-click shouldn't be able to discard it silently.
   * Flip to true if you'd rather have that convenience.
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
  // Prevent the page behind the modal from scrolling while it's open.
  document.body.style.overflow = 'hidden';
});

onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleEscape);
  document.body.style.overflow = '';
});
</script>

<style scoped>
.epm-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 16px;
}

.epm-panel {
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

.epm-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 16px;
  border-bottom: 1px solid #e5e7eb;
  flex-shrink: 0;
  background: #f9fafb;
}

.epm-header-title {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.epm-close-btn {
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

.epm-close-btn:hover {
  background: #f3f4f6;
}

.epm-body {
  flex: 1;
  overflow: hidden;
  min-height: 0;
}

/*
  CreatePurchase's own root element uses height: 100% and manages its
  own internal scrolling, so it will correctly fill this container
  without needing any special sizing here.
*/

@media (max-width: 768px) {
  .epm-overlay {
    padding: 0;
  }

  .epm-panel {
    width: 100vw;
    height: 100vh;
    max-width: none;
    border-radius: 0;
  }
}
</style>