<template>
  <div 
    class="fixed z-50 pointer-events-none"
    :class="containerClasses"
  >
    <div class="flex flex-col pointer-events-auto">
      <TransitionGroup name="toast-list">
        <Toast
          v-for="toast in toasts"
          :key="toast.id"
          :message="toast.message"
          :type="toast.type"
          :upgrade-url="toast.upgradeUrl"
          :on-dismiss="() => removeToast(toast.id)"
        />
      </TransitionGroup>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useToast } from '@/Composables/useToast';
import Toast from '@/Components/Toast.vue';

const { toasts, removeToast } = useToast();

const containerClasses = computed(() => {
  return 'top-4 left-4 md:left-auto md:right-4 md:w-auto';
});
</script>

<style scoped>
.toast-list-move,
.toast-list-enter-active,
.toast-list-leave-active {
  transition: all 0.3s ease;
}

.toast-list-enter-from {
  opacity: 0;
  transform: translateX(100%);
}

.toast-list-leave-to {
  opacity: 0;
  transform: translateX(100%);
}

.toast-list-leave-active {
  position: absolute;
  width: 100%;
}
</style>
