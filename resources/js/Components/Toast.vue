<template>
  <div
    role="status"
    aria-live="polite"
    :aria-label="message"
    @mouseenter="pauseTimer"
    @mouseleave="resumeTimer"
    class="toast-wrapper mb-3 animate-toast-in"
    :class="{ 'animate-toast-out': isLeaving }"
  >
    <div 
      class="flex items-start gap-3 p-4 rounded-xl shadow-lg border backdrop-blur-sm transition-all duration-200 hover:shadow-xl"
      :class="toastClasses"
    >
      <div class="flex-shrink-0 mt-0.5">
        <div 
          class="w-6 h-6 rounded-full flex items-center justify-center"
          :class="iconBgClasses"
        >
          <i :class="iconClasses" class="text-sm"></i>
        </div>
      </div>
      
      <div class="flex-1 min-w-0">
        <p class="text-sm font-medium leading-relaxed" :class="textClasses">
          {{ message }}
        </p>
      </div>
      
      <div class="flex items-center gap-2 flex-shrink-0">
        <a
          v-if="upgradeUrl"
          :href="upgradeUrl"
          class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200 hover:scale-105 focus:outline-none focus:ring-2 focus:ring-offset-2"
          :class="upgradeButtonClasses"
        >
          Fazer Upgrade
        </a>
        
        <button
          @click="dismiss"
          class="p-1 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-offset-1"
          :class="closeButtonClasses"
          aria-label="Fechar notificação"
        >
          <i class="fas fa-times text-sm"></i>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  message: {
    type: String,
    required: true
  },
  type: {
    type: String,
    default: 'info',
    validator: (value) => ['success', 'error', 'info'].includes(value)
  },
  upgradeUrl: {
    type: String,
    default: null
  },
  onDismiss: {
    type: Function,
    required: true
  }
});

const isLeaving = ref(false);
const isPaused = ref(false);
let timer = null;
let remainingTime = 7000;
let startTime = null;

const toastClasses = computed(() => {
  const classes = {
    success: 'bg-emerald-50/95 border-emerald-200',
    error: 'bg-red-50/95 border-red-200',
    info: 'bg-blue-50/95 border-blue-200'
  };
  return classes[props.type] || classes.info;
});

const iconBgClasses = computed(() => {
  const classes = {
    success: 'bg-emerald-100',
    error: 'bg-red-100',
    info: 'bg-blue-100'
  };
  return classes[props.type] || classes.info;
});

const iconClasses = computed(() => {
  const icons = {
    success: 'fas fa-check text-emerald-600',
    error: 'fas fa-exclamation-triangle text-red-600',
    info: 'fas fa-info-circle text-blue-600'
  };
  return icons[props.type] || icons.info;
});

const textClasses = computed(() => {
  const classes = {
    success: 'text-emerald-800',
    error: 'text-red-800',
    info: 'text-blue-800'
  };
  return classes[props.type] || classes.info;
});

const upgradeButtonClasses = computed(() => {
  const classes = {
    success: 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500',
    error: 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
    info: 'bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500'
  };
  return classes[props.type] || classes.info;
});

const closeButtonClasses = computed(() => {
  const classes = {
    success: 'text-emerald-600 hover:bg-emerald-100 focus:ring-emerald-500',
    error: 'text-red-600 hover:bg-red-100 focus:ring-red-500',
    info: 'text-blue-600 hover:bg-blue-100 focus:ring-blue-500'
  };
  return classes[props.type] || classes.info;
});

const startTimer = () => {
  startTime = Date.now();
  timer = setTimeout(() => {
    dismiss();
  }, remainingTime);
};

const pauseTimer = () => {
  if (timer && !isPaused.value) {
    clearTimeout(timer);
    remainingTime -= Date.now() - startTime;
    isPaused.value = true;
  }
};

const resumeTimer = () => {
  if (isPaused.value) {
    isPaused.value = false;
    startTimer();
  }
};

const dismiss = () => {
  isLeaving.value = true;
  setTimeout(() => {
    props.onDismiss();
  }, 300);
};

onMounted(() => {
  startTimer();
});

onUnmounted(() => {
  if (timer) {
    clearTimeout(timer);
  }
});
</script>

<style scoped>
@keyframes toast-in {
  from {
    opacity: 0;
    transform: translateX(100%);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes toast-out {
  from {
    opacity: 1;
    transform: translateX(0);
  }
  to {
    opacity: 0;
    transform: translateX(100%);
  }
}

.animate-toast-in {
  animation: toast-in 0.3s ease-out forwards;
}

.animate-toast-out {
  animation: toast-out 0.3s ease-in forwards;
}

.toast-wrapper {
  width: 100%;
  max-width: 28rem;
}

@media (max-width: 640px) {
  .toast-wrapper {
    max-width: 100%;
  }
}
</style>
