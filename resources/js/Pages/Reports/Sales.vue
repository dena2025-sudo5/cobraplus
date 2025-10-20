<template>
    <DesktopLayout title="Relatório de Vendas">
        <div class="py-6 sm:py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="sm:flex sm:items-center sm:justify-between mb-8">
                    <div>
                        <p class="mt-1 text-sm text-gray-500">
                            Análise detalhada das vendas do período
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-0 flex space-x-3">
                        <AdvancedFilterPanel
                            report-type="sales"
                            :filters="filters"
                            :show-category="false"
                            @filters-applied="applyFilters"
                        />
                        <ExportButton
                            report-type="sales"
                            :filters="filters"
                            @export-start="onExportStart"
                            @export-success="onExportSuccess"
                            @export-error="onExportError"
                        />
                    </div>
                </div>

                <!-- Métricas Resumidas -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-shopping-cart text-blue-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Total de Vendas</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ salesData?.total_sales || 0 }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-dollar-sign text-green-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Receita Total</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(salesData?.total_revenue || 0) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-chart-bar text-yellow-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Ticket Médio</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(salesData?.average_sale || 0) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-check-circle text-purple-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Taxa Sucesso</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ calculateSuccessRate() }}%
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Vendas Mensais -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200 mb-8">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Vendas por Período</h3>
                    </div>
                    <div class="p-6">
                        <div v-if="monthlyData && monthlyData.length > 0" class="h-64">
                            <canvas ref="salesChart" class="w-full h-full"></canvas>
                        </div>
                        <div v-else class="text-center py-8 text-gray-500">
                            <i class="fas fa-chart-line text-4xl mb-4"></i>
                            <p>Nenhum dado disponível para o período selecionado</p>
                        </div>
                    </div>
                </div>

                <!-- Status de Vendas -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Status das Vendas</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div 
                                v-for="status in statusData || []" 
                                :key="status.status"
                                class="text-center p-4 bg-gray-50 rounded-lg"
                            >
                                <div class="mb-3">
                                    <div 
                                        :class="[
                                            'inline-flex items-center justify-center w-12 h-12 rounded-full',
                                            getStatusColor(status.status)
                                        ]"
                                    >
                                        <i :class="getStatusIcon(status.status)"></i>
                                    </div>
                                </div>
                                <h4 class="text-lg font-bold text-gray-900">{{ status.count }}</h4>
                                <p class="text-sm text-gray-500 mb-2">{{ getStatusLabel(status.status) }}</p>
                                <p class="text-sm font-medium text-gray-700">
                                    {{ formatMoney(status.total) }}
                                </p>
                            </div>
                        </div>
                        
                        <div v-if="!statusData || statusData.length === 0" class="text-center py-8 text-gray-500">
                            <i class="fas fa-clipboard-list text-4xl mb-4"></i>
                            <p>Nenhuma venda encontrada</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, nextTick, onMounted, onBeforeUnmount } from 'vue'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import AdvancedFilterPanel from '@/Components/Reports/AdvancedFilterPanel.vue'
import ExportButton from '@/Components/Reports/ExportButton.vue'
import { router } from '@inertiajs/vue3'
import { Chart, registerables } from 'chart.js'

Chart.register(...registerables)

// Props
const props = defineProps({
    salesData: {
        type: Object,
        default: () => ({})
    },
    monthlyData: {
        type: Array,
        default: () => []
    },
    statusData: {
        type: Array,
        default: () => []
    },
    period: {
        type: String,
        default: '30'
    }
})

// Reactive data
const selectedPeriod = ref(props.period)
const salesChart = ref(null)
let chartInstance = null

// Filters state
const filters = ref({
    period: props.period || '30',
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

const calculateSuccessRate = () => {
    const total = props.salesData?.total_sales || 0
    const completed = props.salesData?.completed_sales || 0
    return total > 0 ? Math.round((completed / total) * 100) : 0
}

const changePeriod = () => {
    router.get('/reports/sales', { period: selectedPeriod.value })
}

const applyFilters = (newFilters) => {
    filters.value = { ...newFilters }
    
    // Recarregar dados com filtros
    router.get(route('reports.sales'), newFilters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

const onExportStart = (data) => {
    console.log('Iniciando exportação de vendas:', data)
}

const onExportSuccess = (data) => {
    console.log('Exportação de vendas concluída:', data)
}

const onExportError = (data) => {
    console.error('Erro na exportação de vendas:', data)
}

const getStatusColor = (status) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-600',
        completed: 'bg-green-100 text-green-600',
        cancelled: 'bg-red-100 text-red-600'
    }
    return colors[status] || 'bg-gray-100 text-gray-600'
}

const getStatusIcon = (status) => {
    const icons = {
        pending: 'fas fa-clock',
        completed: 'fas fa-check',
        cancelled: 'fas fa-times'
    }
    return icons[status] || 'fas fa-question'
}

const getStatusLabel = (status) => {
    const labels = {
        pending: 'Pendentes',
        completed: 'Concluídas',
        cancelled: 'Canceladas'
    }
    return labels[status] || status
}

// Função para criar o gráfico
const createChart = () => {
    if (!salesChart.value || !props.monthlyData?.length) {
        return
    }
    
    // Destruir gráfico anterior se existir
    if (chartInstance) {
        chartInstance.destroy()
    }
    
    const ctx = salesChart.value.getContext('2d')
    
    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: props.monthlyData.map(item => item.period),
            datasets: [
                {
                    label: 'Quantidade de Vendas',
                    data: props.monthlyData.map(item => item.count),
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    yAxisID: 'y',
                    tension: 0.3
                },
                {
                    label: 'Receita (R$)',
                    data: props.monthlyData.map(item => item.total),
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)', 
                    yAxisID: 'y1',
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: 'Período'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Quantidade de Vendas'
                    },
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Receita (R$)'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'Evolução das Vendas'
                }
            }
        }
    })
}

onMounted(() => {
    nextTick(() => {
        createChart()
    })
})

onBeforeUnmount(() => {
    if (chartInstance) {
        chartInstance.destroy()
    }
})
</script>