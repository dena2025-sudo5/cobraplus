<script setup>
defineProps({
    category: {
        type: Object,
        required: true
    },
    size: {
        type: String,
        default: 'md'
    }
});

const getSizeClasses = (size) => {
    const sizes = {
        sm: 'text-xs px-2 py-0.5',
        md: 'text-sm px-2.5 py-1',
        lg: 'text-base px-3 py-1.5'
    };
    return sizes[size] || sizes.md;
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full font-medium border"
        :class="getSizeClasses(size)"
        :style="{ 
            backgroundColor: category.color + '20', 
            color: category.color,
            borderColor: category.color + '40'
        }"
    >
        <i class="fas fa-tag"></i>
        {{ category.name }}
    </span>
</template>
