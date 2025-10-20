<template>
  <div class="relative inline-block">
    <div
      @mouseenter="showTooltip"
      @mouseleave="hideTooltip"
      @click="toggleTooltip"
      class="cursor-help"
    >
      <slot></slot>
    </div>

    <Transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 translate-y-1"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition ease-in duration-150"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-1"
    >
      <div
        v-if="isVisible"
        :class="tooltipClasses"
        class="min-w-[220px] sm:min-w-[260px] bg-white rounded-lg shadow-xl border border-gray-200"
        @click.stop
      >
        <div class="p-4 break-words">
          <div v-if="title" class="flex items-center justify-between mb-3 pb-3 border-b border-gray-200">
            <h4 class="text-sm font-semibold text-gray-900">{{ title }}</h4>
            <button
              v-if="isMobile"
              @click="hideTooltip"
              class="text-gray-400 hover:text-gray-600 transition-colors"
            >
              <i class="fas fa-times text-xs"></i>
            </button>
          </div>

          <div class="space-y-2 max-h-64 overflow-y-auto">
            <slot name="content"></slot>
          </div>
        </div>
      </div>
    </Transition>

    <div
      v-if="isVisible && isMobile"
      class="fixed inset-0 bg-black bg-opacity-25 z-40"
      @click="hideTooltip"
    ></div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  title: {
    type: String,
    default: ''
  },
  position: {
    type: String,
    default: 'bottom',
    validator: (value) => ['top', 'bottom', 'left', 'right'].includes(value)
  }
});

const isVisible = ref(false);
const isMobile = ref(false);

const tooltipClasses = computed(() => {
  const positions = {
    bottom: 'absolute top-full left-1/2 -translate-x-1/2 mt-2',
    top: 'absolute bottom-full left-1/2 -translate-x-1/2 mb-2',
    left: 'absolute right-full top-1/2 -translate-y-1/2 mr-2',
    right: 'absolute left-full top-1/2 -translate-y-1/2 ml-2'
  };
  
  if (isMobile.value) {
    return 'fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[min(360px,calc(100vw-2rem))] max-w-[90vw] z-50';
  }
  
  return positions[props.position] || positions.bottom;
});

const checkMobile = () => {
  isMobile.value = window.innerWidth < 768;
};

const showTooltip = () => {
  if (!isMobile.value) {
    isVisible.value = true;
  }
};

const hideTooltip = () => {
  isVisible.value = false;
};

const toggleTooltip = () => {
  if (isMobile.value) {
    isVisible.value = !isVisible.value;
  }
};

onMounted(() => {
  checkMobile();
  window.addEventListener('resize', checkMobile);
});

onUnmounted(() => {
  window.removeEventListener('resize', checkMobile);
});
</script>
