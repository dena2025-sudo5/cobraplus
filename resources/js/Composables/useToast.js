import { ref } from 'vue';

const toasts = ref([]);
let toastId = 0;

export function useToast() {
  const addToast = (message, type = 'info', upgradeUrl = null) => {
    const id = ++toastId;
    const toast = { id, message, type, upgradeUrl };
    
    const exists = toasts.value.some(t => 
      t.message === message && t.type === type
    );
    if (exists) return;
    
    toasts.value.push(toast);
  };
  
  const removeToast = (id) => {
    toasts.value = toasts.value.filter(t => t.id !== id);
  };
  
  const clearAll = () => {
    toasts.value = [];
  };
  
  return { toasts, addToast, removeToast, clearAll };
}
