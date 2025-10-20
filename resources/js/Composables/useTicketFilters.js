import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useTicketFilters(initialFilters = {}) {
    const filters = ref({
        status: initialFilters.status || '',
        priority: initialFilters.priority || '',
        search: initialFilters.search || '',
        team_id: initialFilters.team_id || '',
        assigned: initialFilters.assigned || ''
    });

    const applyFilters = (preserveScroll = true) => {
        const params = {};
        
        Object.keys(filters.value).forEach(key => {
            if (filters.value[key]) {
                params[key] = filters.value[key];
            }
        });

        router.get(route(route().current()), params, {
            preserveState: true,
            preserveScroll,
            only: ['tickets', 'filters']
        });
    };

    const resetFilters = () => {
        filters.value = {
            status: '',
            priority: '',
            search: '',
            team_id: '',
            assigned: ''
        };
        applyFilters();
    };

    const setFilter = (key, value) => {
        filters.value[key] = value;
        applyFilters();
    };

    watch(() => filters.value.search, (newValue) => {
        if (newValue.length >= 3 || newValue.length === 0) {
            applyFilters();
        }
    });

    return {
        filters,
        applyFilters,
        resetFilters,
        setFilter
    };
}
