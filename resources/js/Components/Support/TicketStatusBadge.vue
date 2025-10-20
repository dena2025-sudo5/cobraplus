<script setup>
import { computed } from 'vue';
import Badge from './Badge.vue';

const props = defineProps({
    status: {
        type: String,
        required: true
    },
    size: {
        type: String,
        default: 'md'
    }
});

const statusConfig = computed(() => {
    const configs = {
        open: {
            variant: 'info',
            icon: 'fa-envelope-open',
            label: 'Aberto'
        },
        in_progress: {
            variant: 'primary',
            icon: 'fa-spinner',
            label: 'Em Progresso'
        },
        waiting_customer: {
            variant: 'warning',
            icon: 'fa-clock',
            label: 'Aguardando Cliente'
        },
        resolved: {
            variant: 'success',
            icon: 'fa-check-circle',
            label: 'Resolvido'
        },
        closed: {
            variant: 'default',
            icon: 'fa-times-circle',
            label: 'Fechado'
        }
    };

    return configs[props.status] || configs.open;
});
</script>

<template>
    <Badge :variant="statusConfig.variant" :size="size">
        <i class="fas" :class="statusConfig.icon"></i>
        {{ statusConfig.label }}
    </Badge>
</template>
