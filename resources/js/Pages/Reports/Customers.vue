<template>
    <DesktopLayout title="Relatório de Clientes">
        <div class="py-6 sm:py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="sm:flex sm:items-center sm:justify-between mb-8">
                    <div>
                        <p class="mt-1 text-sm text-gray-500">
                            Análise de comportamento e performance dos clientes
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-0 flex space-x-3">
                        <AdvancedFilterPanel
                            report-type="customers"
                            :filters="filters"
                            :show-category="false"
                            @filters-applied="applyFilters"
                        />
                        <ExportButton
                            report-type="customers"
                            :filters="filters"
                            @export-start="onExportStart"
                            @export-success="onExportSuccess"
                            @export-error="onExportError"
                        />
                    </div>
                </div>

                <!-- Top Clientes -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200 mb-8">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Top Clientes por Valor Gasto</h3>
                    </div>
                    <div class="p-6">
                        <div v-if="topCustomers && topCustomers.length > 0" class="space-y-4">
                            <div 
                                v-for="(customer, index) in topCustomers" 
                                :key="customer.id"
                                class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors"
                            >
                                <div class="flex items-center space-x-4 mb-4 sm:mb-0">
                                    <div class="flex-shrink-0">
                                        <span 
                                            :class="[
                                                'inline-flex items-center justify-center w-12 h-12 rounded-full text-white font-bold',
                                                index === 0 ? 'bg-gradient-to-br from-yellow-400 to-yellow-600' : 
                                                index === 1 ? 'bg-gradient-to-br from-gray-400 to-gray-500' :
                                                index === 2 ? 'bg-gradient-to-br from-yellow-600 to-yellow-700' : 'bg-gradient-to-br from-gray-300 to-gray-400'
                                            ]"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-gray-900 truncate">{{ customer.name }}</p>
                                        <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 text-sm text-gray-500">
                                            <span v-if="customer.email" class="truncate">
                                                <i class="fas fa-envelope mr-1"></i>
                                                {{ customer.email }}
                                            </span>
                                            <span v-if="customer.phone" class="truncate">
                                                <i class="fas fa-phone mr-1"></i>
                                                {{ customer.phone }}
                                            </span>
                                        </div>
                                        <div class="mt-1">
                                            <span 
                                                :class="[
                                                    'inline-block px-2 py-1 rounded-full text-xs font-medium',
                                                    customer.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                                                ]"
                                            >
                                                {{ customer.status === 'active' ? 'Ativo' : 'Inativo' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="w-full sm:w-auto">
                                    <div class="flex items-center justify-between sm:justify-end sm:space-x-6">
                                        <div class="text-center">
                                            <p class="text-base sm:text-lg font-bold text-gray-900">{{ customer.sales_count || 0 }}</p>
                                            <p class="text-xs text-gray-500">Compras</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-sm sm:text-lg font-bold text-emerald-600">
                                                {{ formatMoney(customer.total_spent || 0) }}
                                            </p>
                                            <p class="text-xs text-gray-500">Total Gasto</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-sm sm:text-lg font-bold text-blue-600">
                                                {{ formatMoney(getAverageTicket(customer)) }}
                                            </p>
                                            <p class="text-xs text-gray-500">Ticket Médio</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div v-else class="text-center py-12 text-gray-500">
                            <i class="fas fa-users text-5xl mb-4"></i>
                            <p class="text-lg mb-2">Nenhum cliente com compras ainda</p>
                            <p class="text-sm">Os clientes aparecerão aqui quando realizarem compras</p>
                        </div>
                    </div>
                </div>

                <!-- Crescimento de Clientes -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Novos Clientes por Mês -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Novos Clientes por Mês</h3>
                        </div>
                        <div class="p-6">
                            <div v-if="newCustomersData && newCustomersData.length > 0" class="space-y-3">
                                <div 
                                    v-for="month in newCustomersData" 
                                    :key="month.period"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-blue-50 rounded-lg gap-2"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 truncate">{{ month.period }}</p>
                                        <p class="text-sm text-gray-600">Novos clientes cadastrados</p>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="text-xl sm:text-2xl font-bold text-blue-600">{{ month.count }}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-else class="text-center py-8 text-gray-500">
                                <i class="fas fa-user-plus text-4xl mb-4"></i>
                                <p>Nenhum cliente novo nos últimos meses</p>
                            </div>
                        </div>
                    </div>

                    <!-- Clientes Inativos -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">Clientes sem Compras</h3>
                                <span 
                                    :class="[
                                        'px-2 py-1 rounded-full text-xs font-medium',
                                        inactiveCustomers?.length > 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'
                                    ]"
                                >
                                    {{ inactiveCustomers?.length || 0 }} clientes
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            <div v-if="inactiveCustomers && inactiveCustomers.length > 0" class="space-y-3">
                                <div 
                                    v-for="customer in inactiveCustomers.slice(0, 6)" 
                                    :key="customer.id"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-red-50 rounded-lg border-l-4 border-red-400 gap-2"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 truncate">{{ customer.name }}</p>
                                        <p class="text-sm text-gray-600 truncate">
                                            <i class="fas fa-calendar mr-1"></i>
                                            Cadastrado: {{ formatDate(customer.created_at) }}
                                        </p>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <span class="px-2 py-1 bg-red-100 text-red-700 text-xs rounded-full font-medium">
                                            Sem compras
                                        </span>
                                    </div>
                                </div>
                                
                                <div v-if="inactiveCustomers.length > 6" class="text-center pt-3">
                                    <p class="text-sm text-gray-500">
                                        + {{ inactiveCustomers.length - 6 }} outros clientes sem compras
                                    </p>
                                </div>
                            </div>
                            
                            <div v-else class="text-center py-8 text-gray-500">
                                <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                                <p class="text-green-600 font-medium">Todos os clientes fizeram pelo menos uma compra!</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estatísticas Gerais -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Estatísticas Gerais de Clientes</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-blue-100 text-blue-600 rounded-full">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                                <h4 class="text-2xl font-bold text-gray-900">{{ getTotalCustomers() }}</h4>
                                <p class="text-sm text-gray-500">Total de Clientes</p>
                            </div>

                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-green-100 text-green-600 rounded-full">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                </div>
                                <h4 class="text-2xl font-bold text-gray-900">{{ getActiveCustomers() }}</h4>
                                <p class="text-sm text-gray-500">Com Compras</p>
                            </div>

                            <div class="text-center p-4 bg-yellow-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-yellow-100 text-yellow-600 rounded-full">
                                        <i class="fas fa-chart-bar"></i>
                                    </div>
                                </div>
                                <h4 class="text-2xl font-bold text-gray-900">{{ formatMoney(getAverageCustomerValue()) }}</h4>
                                <p class="text-sm text-gray-500">Valor Médio por Cliente</p>
                            </div>

                            <div class="text-center p-4 bg-purple-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-purple-100 text-purple-600 rounded-full">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                </div>
                                <h4 class="text-2xl font-bold text-gray-900">{{ getRetentionRate() }}%</h4>
                                <p class="text-sm text-gray-500">Taxa de Retenção</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'
import { ref } from 'vue'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import AdvancedFilterPanel from '@/Components/Reports/AdvancedFilterPanel.vue'
import ExportButton from '@/Components/Reports/ExportButton.vue'
import { router } from '@inertiajs/vue3'

// Props
const props = defineProps({
    topCustomers: {
        type: Array,
        default: () => []
    },
    newCustomersData: {
        type: Array,
        default: () => []
    },
    inactiveCustomers: {
        type: Array,
        default: () => []
    }
})

// Filters state
const filters = ref({
    status: '',
    has_sales: '',
    segment: '',
    date_from: '',
    date_to: ''
})

// Methods
const formatMoney = (value) => {
    if (!value || isNaN(value)) return 'R$ 0,00'
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value)
}

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('pt-BR')
}

const getAverageTicket = (customer) => {
    const sales = parseInt(customer.sales_count || 0)
    const spent = parseFloat(customer.total_spent || 0)
    return sales > 0 ? spent / sales : 0
}

const getTotalCustomers = () => {
    return (props.topCustomers?.length || 0) + (props.inactiveCustomers?.length || 0)
}

const getActiveCustomers = () => {
    return props.topCustomers?.length || 0
}

const getAverageCustomerValue = () => {
    if (!props.topCustomers || props.topCustomers.length === 0) return 0
    
    const total = props.topCustomers.reduce((sum, customer) => {
        return sum + parseFloat(customer.total_spent || 0)
    }, 0)
    
    return total / props.topCustomers.length
}

const getRetentionRate = () => {
    const total = getTotalCustomers()
    const active = getActiveCustomers()
    return total > 0 ? Math.round((active / total) * 100) : 0
}

const applyFilters = (newFilters) => {
    filters.value = { ...newFilters }
    
    // Recarregar dados com filtros
    router.get(route('reports.customers'), newFilters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

const onExportStart = (data) => {
    console.log('Iniciando exportação de clientes:', data)
}

const onExportSuccess = (data) => {
    console.log('Exportação de clientes concluída:', data)
}

const onExportError = (data) => {
    console.error('Erro na exportação de clientes:', data)
}
</script>