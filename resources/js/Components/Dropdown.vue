<script setup>
import { computed, onMounted, onUnmounted, ref, nextTick } from 'vue';

const props = defineProps({
    align: {
        type: String,
        default: 'right',
    },
    width: {
        type: String,
        default: '48',
    },
    contentClasses: {
        type: Array,
        default: () => ['py-1', 'bg-white'],
    },
});

let open = ref(false);
let dropdownPosition = ref({});
const triggerRef = ref(null);
const dropdownRef = ref(null);

const calculatePosition = async () => {
    if (!triggerRef.value) return;
    
    await nextTick();
    const rect = triggerRef.value.getBoundingClientRect();
    const dropdownWidth = 160; // w-40 = 10rem = 160px (menor)
    const dropdownHeight = 320; // max-h-80 = 20rem = 320px (menor)
    
    let left;
    if (props.align === 'right') {
        left = rect.right - dropdownWidth;
    } else {
        left = rect.left;
    }
    
    // Ensure dropdown doesn't go off screen horizontally
    const maxLeft = window.innerWidth - dropdownWidth - 8;
    const minLeft = 8;
    left = Math.max(minLeft, Math.min(left, maxLeft));
    
    // Position dropdown at bottom of screen
    let top = window.innerHeight + window.scrollY - dropdownHeight - 16;
    
    dropdownPosition.value = {
        top: `${top}px`,
        left: `${left}px`
    };
};

const toggleDropdown = async () => {
    if (!open.value) {
        await calculatePosition();
    }
    open.value = !open.value;
};

const closeOnEscape = (e) => {
    if (open.value && e && e.key === 'Escape') {
        open.value = false;
    }
};

const closeOnClickOutside = (e) => {
    if (open.value) {
        const isClickInsideTrigger = triggerRef.value && triggerRef.value.contains(e.target);
        const isClickInsideDropdown = dropdownRef.value && dropdownRef.value.contains(e.target);
        
        if (!isClickInsideTrigger && !isClickInsideDropdown) {
            open.value = false;
        }
    }
};

onMounted(() => {
    document.addEventListener('keydown', closeOnEscape);
    document.addEventListener('click', closeOnClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.removeEventListener('click', closeOnClickOutside);
});

const widthClass = computed(() => {
    return {
        '48': 'w-40', // Menor largura
    }[props.width.toString()];
});

const alignmentClasses = computed(() => {
    if (props.align === 'left') {
        return 'ltr:origin-top-left rtl:origin-top-right start-0';
    }

    if (props.align === 'right') {
        return 'ltr:origin-top-right rtl:origin-top-left end-0';
    }

    return 'origin-top';
});
</script>

<template>
    <div class="relative">
        <div ref="triggerRef" @click.stop="toggleDropdown">
            <slot name="trigger" />
        </div>

        <transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="transform opacity-0 scale-95 translate-y-2"
            enter-to-class="transform opacity-100 scale-100 translate-y-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="transform opacity-100 scale-100 translate-y-0"
            leave-to-class="transform opacity-0 scale-95 translate-y-2"
        >
            <div
                ref="dropdownRef"
                v-show="open"
                class="fixed z-[9999] rounded-md shadow-lg border border-gray-100 dropdown-content"
                :class="[widthClass]"
                :style="dropdownPosition"
            >
                <div class="rounded-md bg-white overflow-hidden max-h-80 overflow-y-auto dropdown-scroll" :class="contentClasses">
                    <slot name="content" />
                </div>
            </div>
        </transition>
    </div>
</template>
