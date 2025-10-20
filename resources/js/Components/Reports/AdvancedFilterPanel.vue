<template>
    <div class="advanced-filter-panel">
        <!-- Botão para toggle do painel -->
        <button
            @click="togglePanel"
            type="button"
            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
        >
            <i class="fas fa-filter mr-2"></i>
            Filtros Avançados
            <i :class="['fas', 'ml-2', isOpen ? 'fa-chevron-up' : 'fa-chevron-down']"></i>
        </button>

        <!-- Painel de filtros -->
        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div 
                v-if="isOpen"
                class="mt-4 p-6 bg-white border border-gray-200 rounded-lg shadow-lg"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Date Range Picker -->
                    <div v-if="showDateRange">
                        <DateRangePicker
                            v-model:date-from="localFilters.date_from"
                            v-model:date-to="localFilters.date_to"
                            @change="updateFilters"
                        />
                    </div>

                    <!-- Status Filter -->
                    <div v-if="showStatus">
                        <StatusFilter
                            v-model:selected="localFilters.status"
                            :type="reportType"
                            @change="updateFilters"
                        />
                    </div>

                    <!-- Category Filter -->
                    <div v-if="showCategory">
                        <CategoryFilter
                            v-model:selected="localFilters.category_id"
                            :categories="categories"
                            @change="updateFilters"
                        />
                    </div>

                    <!-- Período rápido -->
                    <div v-if="showPeriod">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Período
                        </label>
                        <select
                            v-model="localFilters.period"
                            @change="updateFilters"
                            class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                        >
                            <option value="">Personalizado</option>
                            <option value="7">Últimos 7 dias</option>
                            <option value="30">Últimos 30 dias</option>
                            <option value="90">Últimos 90 dias</option>
                            <option value="365">Último ano</option>
                        </select>
                    </div>

                    <!-- Filtros específicos por tipo de relatório -->
                    <div v-if="reportType === 'financial'">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Tipo de Transação
                        </label>
                        <select
                            v-model="localFilters.type"
                            @change="updateFilters"
                            class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                        >
                            <option value="">Todos os tipos</option>
                            <option value="receivable">A Receber</option>
                            <option value="payable">A Pagar</option>
                            <option value="income">Receita</option>
                            <option value="expense">Despesa</option>
                        </select>
                    </div>

                    <div v-if="reportType === 'products'">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Status do Estoque
                        </label>
                        <select
                            v-model="localFilters.stock_status"
                            @change="updateFilters"
                            class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                        >
                            <option value="">Todos</option>
                            <option value="ok">Estoque OK</option>
                            <option value="low">Estoque Baixo</option>
                            <option value="zero">Sem Estoque</option>
                        </select>
                    </div>

                    <div v-if="reportType === 'customers'">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Segmento de Cliente
                        </label>
                        <select
                            v-model="localFilters.segment"
                            @change="updateFilters"
                            class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                        >
                            <option value="">Todos os segmentos</option>
                            <option value="vip">VIP</option>
                            <option value="premium">Premium</option>
                            <option value="frequent">Frequente</option>
                            <option value="regular">Regular</option>
                            <option value="none">Sem Compras</option>
                        </select>
                    </div>

                    <!-- Busca personalizada -->
                    <div v-if="showSearch">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Buscar
                        </label>
                        <input
                            v-model="localFilters.search"
                            @input="updateFilters"
                            type="text"
                            placeholder="Digite para buscar..."
                            class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                        />
                    </div>
                </div>

                <!-- Ações do painel -->
                <div class="mt-6 flex items-center justify-between pt-4 border-t border-gray-200">
                    <div class="flex items-center space-x-3">
                        <button
                            @click="clearFilters"
                            type="button"
                            class="text-sm text-gray-600 hover:text-gray-800"
                        >
                            <i class="fas fa-eraser mr-1"></i>
                            Limpar Filtros
                        </button>
                        <span class="text-sm text-gray-500">
                            {{ activeFiltersCount }} filtro(s) ativo(s)
                        </span>
                    </div>
                    <div class="flex items-center space-x-3">
                        <button
                            @click="applyFilters"
                            type="button"
                            class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
                        >
                            <i class="fas fa-search mr-2"></i>
                            Aplicar Filtros
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import DateRangePicker from './DateRangePicker.vue'
import StatusFilter from './StatusFilter.vue'
import CategoryFilter from './CategoryFilter.vue'

const props = defineProps({
    reportType: {
        type: String,
        required: true
    },
    filters: {
        type: Object,
        default: () => ({})
    },
    categories: {
        type: Array,
        default: () => []
    },
    showDateRange: {
        type: Boolean,
        default: true
    },
    showStatus: {
        type: Boolean,
        default: true
    },
    showCategory: {
        type: Boolean,
        default: false
    },
    showPeriod: {
        type: Boolean,
        default: true
    },
    showSearch: {
        type: Boolean,
        default: true
    }
})

const emit = defineEmits(['filters-changed', 'filters-applied'])

const isOpen = ref(false)
const localFilters = ref({ ...props.filters })

// Computed
const activeFiltersCount = computed(() => {
    return Object.keys(localFilters.value).filter(key => {
        const value = localFilters.value[key]
        return value !== '' && value !== null && value !== undefined && 
               (Array.isArray(value) ? value.length > 0 : true)
    }).length
})

// Watchers
watch(() => props.filters, (newFilters) => {
    localFilters.value = { ...newFilters }
}, { deep: true })

// Methods
const togglePanel = () => {
    isOpen.value = !isOpen.value
}

const updateFilters = () => {
    emit('filters-changed', { ...localFilters.value })
}

const applyFilters = () => {
    emit('filters-applied', { ...localFilters.value })
}

const clearFilters = () => {
    localFilters.value = {}
    updateFilters()
    applyFilters()
}
</script>