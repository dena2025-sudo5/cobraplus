<template>
    <DesktopLayout title="Relatórios">
        <div class="py-6 sm:py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="sm:flex sm:items-center sm:justify-between mb-8">
                    <div>
                        <p class="mt-1 text-sm text-gray-500">
                            Análise completa dos dados do seu negócio
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-0 flex space-x-3">
                        <AdvancedFilterPanel
                            report-type="overview"
                            :filters="filters"
                            :show-category="false"
                            @filters-applied="applyFilters"
                        />
                        <ExportButton
                            report-type="overview"
                            :filters="filters"
                            @export-start="onExportStart"
                            @export-success="onExportSuccess"
                            @export-error="onExportError"
                        />
                    </div>
                </div>

                <!-- Resumo Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Vendas -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-chart-line text-blue-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Total de Vendas</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ salesReport?.total_sales || 0 }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4">
                                <div class="text-sm text-gray-500">
                                    Receita: 
                                    <span class="font-medium text-green-600">
                                        {{ formatMoney(salesReport?.total_revenue || 0) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financeiro -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-dollar-sign text-green-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">A Receber</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(financialReport?.total_receivables || 0) }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4">
                                <div class="text-sm text-gray-500">
                                    Recebido: 
                                    <span class="font-medium text-green-600">
                                        {{ formatMoney(financialReport?.paid_receivables || 0) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Produtos -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-boxes text-purple-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Top Produto</p>
                                    <p class="text-lg font-bold text-gray-900 truncate">
                                        {{ topProducts?.[0]?.name || 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4">
                                <div class="text-sm text-gray-500">
                                    Vendido: 
                                    <span class="font-medium text-purple-600">
                                        {{ topProducts?.[0]?.total_quantity || 0 }}x
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Clientes -->
                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-users text-orange-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Top Cliente</p>
                                    <p class="text-lg font-bold text-gray-900 truncate">
                                        {{ topCustomers?.[0]?.name || 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4">
                                <div class="text-sm text-gray-500">
                                    Gastou: 
                                    <span class="font-medium text-orange-600">
                                        {{ formatMoney(topCustomers?.[0]?.total_spent || 0) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Seções de Relatórios -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Top Produtos -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">Top Produtos</h3>
                                <Link 
                                    href="/reports/products"
                                    class="text-emerald-600 hover:text-emerald-500 text-sm font-medium"
                                >
                                    Ver todos
                                </Link>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div 
                                    v-for="(product, index) in topProducts?.slice(0, 5) || []" 
                                    :key="product.id"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-gray-50 rounded-lg gap-2"
                                >
                                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                                        <div class="flex-shrink-0">
                                            <span class="inline-flex items-center justify-center w-8 h-8 bg-purple-100 text-purple-600 text-sm font-medium rounded-full">
                                                {{ index + 1 }}
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-medium text-gray-900 truncate">{{ product.name }}</p>
                                            <p class="text-sm text-gray-500 truncate">{{ product.category?.name }}</p>
                                        </div>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="font-medium text-gray-900">
                                            {{ formatMoney(product.total_revenue) }}
                                        </p>
                                        <p class="text-sm text-gray-500">{{ product.sales_count }} vendas</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="!topProducts || topProducts.length === 0" class="text-center py-8 text-gray-500">
                                <i class="fas fa-chart-bar text-4xl mb-4"></i>
                                <p>Nenhum dado de produtos disponível</p>
                            </div>
                        </div>
                    </div>

                    <!-- Top Clientes -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">Top Clientes</h3>
                                <Link 
                                    href="/reports/customers"
                                    class="text-emerald-600 hover:text-emerald-500 text-sm font-medium"
                                >
                                    Ver todos
                                </Link>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div 
                                    v-for="(customer, index) in topCustomers?.slice(0, 5) || []" 
                                    :key="customer.id"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-gray-50 rounded-lg gap-2"
                                >
                                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                                        <div class="flex-shrink-0">
                                            <span class="inline-flex items-center justify-center w-8 h-8 bg-orange-100 text-orange-600 text-sm font-medium rounded-full">
                                                {{ index + 1 }}
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-medium text-gray-900 truncate">{{ customer.name }}</p>
                                            <p class="text-sm text-gray-500 truncate">{{ customer.email || customer.phone }}</p>
                                        </div>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="font-medium text-gray-900">
                                            {{ formatMoney(customer.total_spent) }}
                                        </p>
                                        <p class="text-sm text-gray-500">{{ customer.sales_count }} compras</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="!topCustomers || topCustomers.length === 0" class="text-center py-8 text-gray-500">
                                <i class="fas fa-users text-4xl mb-4"></i>
                                <p>Nenhum dado de clientes disponível</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ações Rápidas -->
                <div class="mt-8 bg-white shadow-sm rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Relatórios Detalhados</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <Link
                                href="/reports/sales"
                                class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors group"
                            >
                                <i class="fas fa-chart-line text-blue-600 text-xl mr-3"></i>
                                <div>
                                    <p class="font-medium text-gray-900 group-hover:text-blue-600">Vendas</p>
                                    <p class="text-sm text-gray-500">Relatório completo de vendas</p>
                                </div>
                            </Link>

                            <Link
                                href="/reports/financial"
                                class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors group"
                            >
                                <i class="fas fa-dollar-sign text-green-600 text-xl mr-3"></i>
                                <div>
                                    <p class="font-medium text-gray-900 group-hover:text-green-600">Financeiro</p>
                                    <p class="text-sm text-gray-500">Contas a receber e pagar</p>
                                </div>
                            </Link>

                            <Link
                                href="/reports/products"
                                class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors group"
                            >
                                <i class="fas fa-boxes text-purple-600 text-xl mr-3"></i>
                                <div>
                                    <p class="font-medium text-gray-900 group-hover:text-purple-600">Produtos</p>
                                    <p class="text-sm text-gray-500">Performance e estoque</p>
                                </div>
                            </Link>

                            <Link
                                href="/reports/customers"
                                class="flex items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors group"
                            >
                                <i class="fas fa-users text-orange-600 text-xl mr-3"></i>
                                <div>
                                    <p class="font-medium text-gray-900 group-hover:text-orange-600">Clientes</p>
                                    <p class="text-sm text-gray-500">Análise de comportamento</p>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import AdvancedFilterPanel from '@/Components/Reports/AdvancedFilterPanel.vue'
import ExportButton from '@/Components/Reports/ExportButton.vue'

// Props
const props = defineProps({
    salesReport: {
        type: Object,
        default: () => ({})
    },
    financialReport: {
        type: Object,
        default: () => ({})
    },
    topProducts: {
        type: Array,
        default: () => []
    },
    topCustomers: {
        type: Array,
        default: () => []
    }
})

// State
const filters = ref({
    period: '30',
    date_from: '',
    date_to: '',
    status: []
})

// Methods
const formatMoney = (value) => {
    if (!value) return 'R$ 0,00'
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value)
}

const applyFilters = (newFilters) => {
    filters.value = { ...newFilters }
    
    // Recarregar dados com filtros
    router.get(route('reports.index'), newFilters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

const onExportStart = (data) => {
    console.log('Iniciando exportação:', data)
}

const onExportSuccess = (data) => {
    console.log('Exportação concluída:', data)
}

const onExportError = (data) => {
    console.error('Erro na exportação:', data)
}
</script>