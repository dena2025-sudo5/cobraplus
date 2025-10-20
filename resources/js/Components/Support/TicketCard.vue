<script setup>
import { Link } from '@inertiajs/vue3';
import TicketStatusBadge from './TicketStatusBadge.vue';
import TicketPriorityBadge from './TicketPriorityBadge.vue';
import TicketCategoryBadge from './TicketCategoryBadge.vue';

defineProps({
    ticket: {
        type: Object,
        required: true
    },
    showTeam: {
        type: Boolean,
        default: false
    },
    routeName: {
        type: String,
        default: 'support.show'
    }
});

const formatDate = (date) => {
    return new Date(date).toLocaleString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const formatRelativeTime = (date) => {
    const now = new Date();
    const then = new Date(date);
    const diffInMs = now - then;
    const diffInMinutes = Math.floor(diffInMs / 60000);
    const diffInHours = Math.floor(diffInMinutes / 60);
    const diffInDays = Math.floor(diffInHours / 24);

    if (diffInMinutes < 1) return 'agora mesmo';
    if (diffInMinutes < 60) return `${diffInMinutes} min atrás`;
    if (diffInHours < 24) return `${diffInHours}h atrás`;
    if (diffInDays < 7) return `${diffInDays}d atrás`;
    return formatDate(date);
};
</script>

<template>
    <Link
        :href="route(routeName, ticket.id)"
        class="block bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md hover:border-indigo-300 transition-all"
    >
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-2">
                    <h3 class="text-lg font-semibold text-gray-900 truncate">
                        {{ ticket.subject }}
                    </h3>
                </div>

                <p class="text-sm text-gray-600 line-clamp-2 mb-3">
                    {{ ticket.description }}
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <TicketStatusBadge :status="ticket.status" size="sm" />
                    <TicketPriorityBadge :priority="ticket.priority" size="sm" />
                    <TicketCategoryBadge 
                        v-if="ticket.category"
                        :category="ticket.category"
                        size="sm"
                    />
                    <span v-if="showTeam && ticket.team" class="text-xs text-gray-500">
                        <i class="fas fa-building mr-1"></i>{{ ticket.team.name }}
                    </span>
                </div>
            </div>

            <div class="flex-shrink-0 text-right">
                <div class="text-xs text-gray-500 mb-1">
                    {{ formatRelativeTime(ticket.last_activity_at || ticket.created_at) }}
                </div>
                <div v-if="ticket.opener" class="text-xs text-gray-600">
                    <i class="fas fa-user mr-1"></i>{{ ticket.opener.name }}
                </div>
                <div v-if="ticket.assignee" class="text-xs text-indigo-600 mt-1">
                    <i class="fas fa-user-check mr-1"></i>{{ ticket.assignee.name }}
                </div>
            </div>
        </div>
    </Link>
</template>
