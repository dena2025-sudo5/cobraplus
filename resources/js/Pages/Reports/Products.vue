<template>
    <DesktopLayout title="Relatório de Produtos">
        <div class="py-6 sm:py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="sm:flex sm:items-center sm:justify-between mb-8">
                    <div>
                        <p class="mt-1 text-sm text-gray-500">
                            Performance de vendas, estoque e análise de produtos
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-0 flex space-x-3">
                        <AdvancedFilterPanel
                            report-type="products"
                            :filters="filters"
                            :show-category="true"
                            :categories="categories"
                            @filters-applied="applyFilters"
                        />
                        <ExportButton
                            report-type="products"
                            :filters="filters"
                            @export-start="onExportStart"
                            @export-success="onExportSuccess"
                            @export-error="onExportError"
                        />
                    </div>
                </div>

                <!-- Top Produtos -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200 mb-8">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Top Produtos por Receita</h3>
                    </div>
                    <div class="p-6">
                        <div v-if="topProducts && topProducts.length > 0" class="space-y-4">
                            <div 
                                v-for="(product, index) in topProducts" 
                                :key="product.id"
                                class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors"
                            >
                                <div class="flex items-center space-x-4 mb-4 sm:mb-0">
                                    <div class="flex-shrink-0">
                                        <span 
                                            :class="[
                                                'inline-flex items-center justify-center w-10 h-10 rounded-full text-white font-bold text-sm',
                                                index === 0 ? 'bg-yellow-500' : 
                                                index === 1 ? 'bg-gray-400' :
                                                index === 2 ? 'bg-yellow-600' : 'bg-gray-300'
                                            ]"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-gray-900 truncate">{{ product.name }}</p>
                                        <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 text-sm text-gray-500">
                                            <span class="truncate">{{ product.category?.name }}</span>
                                            <span class="truncate">SKU: {{ product.sku }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="w-full sm:w-auto">
                                    <div class="flex items-center justify-between sm:justify-end sm:space-x-6">
                                        <div class="text-center">
                                            <p class="text-base sm:text-lg font-bold text-gray-900">{{ product.sales_count || 0 }}</p>
                                            <p class="text-xs text-gray-500">Vendas</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-base sm:text-lg font-bold text-gray-900">{{ product.total_quantity || 0 }}</p>
                                            <p class="text-xs text-gray-500">Quantidade</p>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-sm sm:text-lg font-bold text-emerald-600">
                                                {{ formatMoney(product.total_revenue || 0) }}
                                            </p>
                                            <p class="text-xs text-gray-500">Receita</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div v-else class="text-center py-12 text-gray-500">
                            <i class="fas fa-boxes text-5xl mb-4"></i>
                            <p class="text-lg mb-2">Nenhum produto vendido ainda</p>
                            <p class="text-sm">Os produtos aparecerão aqui quando realizarem vendas</p>
                        </div>
                    </div>
                </div>

                <!-- Alertas de Estoque -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Produtos com Estoque Baixo -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">Estoque Baixo</h3>
                                <span 
                                    :class="[
                                        'px-2 py-1 rounded-full text-xs font-medium',
                                        lowStockProducts?.length > 0 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'
                                    ]"
                                >
                                    {{ lowStockProducts?.length || 0 }} produtos
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            <div v-if="lowStockProducts && lowStockProducts.length > 0" class="space-y-3">
                                <div 
                                    v-for="product in lowStockProducts" 
                                    :key="product.id"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-red-50 rounded-lg border-l-4 border-red-400 gap-2"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 truncate">{{ product.name }}</p>
                                        <p class="text-sm text-gray-600 truncate">{{ product.category?.name }}</p>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="text-sm font-bold text-red-600">
                                            {{ product.stock_quantity }} unidades
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            Mín: {{ product.min_stock_level }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-else class="text-center py-8 text-gray-500">
                                <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                                <p class="text-green-600 font-medium">Todos os estoques estão adequados!</p>
                            </div>
                        </div>
                    </div>

                    <!-- Produtos sem Vendas -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">Sem Movimentação</h3>
                                <span 
                                    :class="[
                                        'px-2 py-1 rounded-full text-xs font-medium',
                                        noSalesProducts?.length > 0 ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700'
                                    ]"
                                >
                                    {{ noSalesProducts?.length || 0 }} produtos
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            <div v-if="noSalesProducts && noSalesProducts.length > 0" class="space-y-3">
                                <div 
                                    v-for="product in noSalesProducts.slice(0, 8)" 
                                    :key="product.id"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-yellow-50 rounded-lg border-l-4 border-yellow-400 gap-2"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 truncate">{{ product.name }}</p>
                                        <p class="text-sm text-gray-600 truncate">{{ product.category?.name }}</p>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="text-sm font-medium text-yellow-600">
                                            {{ formatMoney(product.price) }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            Estoque: {{ product.stock_quantity }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-else class="text-center py-8 text-gray-500">
                                <i class="fas fa-chart-line text-4xl text-green-500 mb-4"></i>
                                <p class="text-green-600 font-medium">Todos os produtos têm vendas!</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Análise de Categorias -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Performance por Categoria</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div 
                                v-for="category in getCategorySummary()" 
                                :key="category.name"
                                class="p-4 bg-gray-50 rounded-lg"
                            >
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="font-medium text-gray-900">{{ category.name }}</h4>
                                    <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-xs rounded-full font-medium">
                                        {{ category.count }} produtos
                                    </span>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">Vendas:</span>
                                        <span class="font-medium">{{ category.sales || 0 }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">Receita:</span>
                                        <span class="font-medium text-emerald-600">
                                            {{ formatMoney(category.revenue || 0) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div v-if="getCategorySummary().length === 0" class="text-center py-8 text-gray-500">
                            <i class="fas fa-tags text-4xl mb-4"></i>
                            <p>Nenhuma categoria com vendas encontrada</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref } from 'vue'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import AdvancedFilterPanel from '@/Components/Reports/AdvancedFilterPanel.vue'
import ExportButton from '@/Components/Reports/ExportButton.vue'
import { router } from '@inertiajs/vue3'

// Props
const props = defineProps({
    topProducts: {
        type: Array,
        default: () => []
    },
    lowStockProducts: {
        type: Array,
        default: () => []
    },
    noSalesProducts: {
        type: Array,
        default: () => []
    },
    categories: {
        type: Array,
        default: () => []
    }
})

// Filters state
const filters = ref({
    category_id: '',
    status: '',
    stock_status: '',
    has_sales: ''
})

// Methods
const formatMoney = (value) => {
    if (!value) return 'R$ 0,00'
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value)
}

const getCategorySummary = () => {
    if (!props.topProducts || props.topProducts.length === 0) return []
    
    const categories = {}
    
    props.topProducts.forEach(product => {
        const categoryName = product.category?.name || 'Sem categoria'
        
        if (!categories[categoryName]) {
            categories[categoryName] = {
                name: categoryName,
                count: 0,
                sales: 0,
                revenue: 0
            }
        }
        
        categories[categoryName].count++
        categories[categoryName].sales += parseInt(product.sales_count || 0)
        categories[categoryName].revenue += parseFloat(product.total_revenue || 0)
    })
    
    return Object.values(categories)
}

const applyFilters = (newFilters) => {
    filters.value = { ...newFilters }
    
    // Recarregar dados com filtros
    router.get(route('reports.products'), newFilters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

const onExportStart = (data) => {
    console.log('Iniciando exportação de produtos:', data)
}

const onExportSuccess = (data) => {
    console.log('Exportação de produtos concluída:', data)
}

const onExportError = (data) => {
    console.error('Erro na exportação de produtos:', data)
}
</script>