import { ref } from 'vue';

const notifications = ref<Array<{ id: number; message: string; type: string }>>([]);
let idCounter = 0;

export function useNotification() {
  function showNotification(message: string, type: 'success' | 'error' | 'warning' | 'info' = 'info') {
    const id = idCounter++;
    notifications.value.push({ id, message, type });
    
    // Auto remove after 3 seconds
    setTimeout(() => {
      notifications.value = notifications.value.filter(n => n.id !== id);
    }, 3000);
    
    // Also log to console for debugging
    console.log(`[${type.toUpperCase()}] ${message}`);
  }

  function removeNotification(id: number) {
    notifications.value = notifications.value.filter(n => n.id !== id);
  }

  return {
    notifications,
    showNotification,
    removeNotification,
  };
}