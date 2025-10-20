<script setup>
import { computed } from 'vue';
import Badge from './Badge.vue';

const props = defineProps({
    priority: {
        type: String,
        required: true
    },
    size: {
        type: String,
        default: 'md'
    }
});

const priorityConfig = computed(() => {
    const configs = {
        low: {
            variant: 'default',
            icon: 'fa-arrow-down',
            label: 'Baixa'
        },
        medium: {
            variant: 'info',
            icon: 'fa-minus',
            label: 'Média'
        },
        high: {
            variant: 'warning',
            icon: 'fa-arrow-up',
            label: 'Alta'
        },
        urgent: {
            variant: 'danger',
            icon: 'fa-exclamation-triangle',
            label: 'Urgente'
        }
    };

    return configs[props.priority] || configs.medium;
});
</script>

<template>
    <Badge :variant="priorityConfig.variant" :size="size">
        <i class="fas" :class="priorityConfig.icon"></i>
        {{ priorityConfig.label }}
    </Badge>
</template>
