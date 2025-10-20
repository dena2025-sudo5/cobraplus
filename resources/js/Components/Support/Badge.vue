<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'default',
        validator: (value) => ['default', 'primary', 'success', 'warning', 'danger', 'info'].includes(value)
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value)
    }
});

const badgeClasses = computed(() => {
    const variants = {
        default: 'bg-gray-100 text-gray-800 border-gray-300',
        primary: 'bg-blue-100 text-blue-800 border-blue-300',
        success: 'bg-green-100 text-green-800 border-green-300',
        warning: 'bg-yellow-100 text-yellow-800 border-yellow-300',
        danger: 'bg-red-100 text-red-800 border-red-300',
        info: 'bg-indigo-100 text-indigo-800 border-indigo-300'
    };

    const sizes = {
        sm: 'text-xs px-2 py-0.5',
        md: 'text-sm px-2.5 py-1',
        lg: 'text-base px-3 py-1.5'
    };

    return `${variants[props.variant]} ${sizes[props.size]} inline-flex items-center gap-1 rounded-full font-medium border`;
});
</script>

<template>
    <span :class="badgeClasses">
        <slot />
    </span>
</template>
