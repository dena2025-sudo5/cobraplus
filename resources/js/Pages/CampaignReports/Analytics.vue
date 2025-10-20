<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center gap-4 mb-4">
                    <a href="/campaign-reports" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Analytics Avançado</h1>
                        <p class="text-gray-600 mt-1">Insights estratégicos e tendências das suas campanhas</p>
                    </div>
                </div>
            </div>

            <!-- Métricas de Engajamento -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-chart-line text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Média Msg/Campanha</p>
                            <p class="text-lg font-semibold text-gray-900">{{ Math.round(props.engagement_data?.avg_messages_per_campaign || 0) }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-clock text-green-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Hora Mais Ativa</p>
                            <p class="text-lg font-semibold text-gray-900">{{ formatHour(props.engagement_data?.most_active_hour) }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-100 rounded-lg">
                            <i class="fas fa-calendar-alt text-purple-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Melhor Dia</p>
                            <p class="text-lg font-semibold text-gray-900">{{ props.engagement_data?.best_day_of_week || 'Segunda' }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <i class="fas fa-sync text-yellow-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Ciclo de Vida</p>
                            <p class="text-lg font-semibold text-gray-900">{{ getTotalLifecycle() }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Tendências Mensais -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Tendências dos Últimos 12 Meses</h3>
                    <div class="h-64">
                        <canvas ref="trendsChart" class="w-full h-full"></canvas>
                    </div>
                    
                    <!-- Dados simulados para visualização -->
                    <div class="flex justify-between text-sm text-gray-600 mt-4 overflow-x-auto">
                        <div v-for="(value, index) in props.monthly_trends?.data || []" :key="index" class="text-center min-w-[60px]">
                            <div class="font-medium">{{ value }}</div>
                            <div class="text-xs">{{ props.monthly_trends?.labels?.[index] || '' }}</div>
                        </div>
                    </div>

                    <div v-if="(!props.monthly_trends?.data || props.monthly_trends.data.length === 0)" class="flex flex-col items-center justify-center h-32 text-gray-500">
                        <i class="fas fa-chart-area text-2xl mb-2"></i>
                        <p>Dados insuficientes para gráfico mensal</p>
                    </div>
                </div>

                <!-- Ciclo de Vida das Campanhas -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Ciclo de Vida das Campanhas</h3>
                    <div class="space-y-4">
                        <div v-for="(count, status) in props.engagement_data?.campaign_lifecycle || {}" :key="status"
                             class="flex items-center justify-between p-3 rounded-lg"
                             :class="getLifecycleClass(status)">
                            <div class="flex items-center gap-3">
                                <div class="w-3 h-3 rounded-full" :class="getLifecycleColor(status)"></div>
                                <span class="font-medium">{{ getLifecycleLabel(status) }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-lg">{{ count }}</span>
                                <span class="text-xs text-gray-500">campanhas</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="Object.keys(props.engagement_data?.campaign_lifecycle || {}).length === 0" 
                         class="flex flex-col items-center justify-center h-32 text-gray-500">
                        <i class="fas fa-recycle text-2xl mb-2"></i>
                        <p>Nenhuma campanha criada ainda</p>
                    </div>
                </div>
            </div>

            <!-- Comparação por Tipo de Campanha -->
            <div class="bg-white rounded-lg shadow p-6 mb-8">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Comparação por Tipo de Campanha</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Tipo
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Total Campanhas
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Total Execuções
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Taxa Média de Sucesso
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Performance
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="comparison in props.type_comparison" :key="comparison.type" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-3 h-3 rounded-full" :class="getCampaignTypeColor(comparison.type)"></div>
                                        <span class="font-medium text-gray-900">{{ getCampaignTypeLabel(comparison.type) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ comparison.total_campaigns }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ comparison.total_executions }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div :class="getSuccessRateClass(comparison.avg_success_rate)" 
                                         class="px-2 py-1 rounded-full text-xs font-medium text-center">
                                        {{ comparison.avg_success_rate }}%
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                                            <div class="h-2 rounded-full" 
                                                 :class="getPerformanceBarClass(comparison.avg_success_rate)"
                                                 :style="`width: ${comparison.avg_success_rate}%`"></div>
                                        </div>
                                        <span class="text-xs text-gray-500">{{ getPerformanceLabel(comparison.avg_success_rate) }}</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="(!props.type_comparison || props.type_comparison.length === 0)" class="text-center text-gray-500 py-8">
                    <i class="fas fa-chart-pie text-2xl mb-2"></i>
                    <p>Nenhum dado de comparação disponível ainda</p>
                </div>
            </div>

            <!-- Insights e Recomendações -->
            <div class="bg-gradient-to-r from-emerald-50 to-teal-50 rounded-lg p-6 border border-emerald-200">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    <i class="fas fa-brain text-emerald-600 mr-2"></i>
                    Insights e Recomendações Estratégicas
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Insights baseados nos dados -->
                    <div class="space-y-4">
                        <div class="bg-white rounded-lg p-4 border border-emerald-100">
                            <h4 class="font-medium text-gray-900 mb-2">
                                <i class="fas fa-trending-up text-green-600 mr-2"></i>
                                Otimização de Horários
                            </h4>
                            <p class="text-sm text-gray-600">
                                Suas campanhas têm melhor performance às {{ formatHour(props.engagement_data?.most_active_hour) }}. 
                                Considere agendar mais campanhas nesse horário.
                            </p>
                        </div>

                        <div class="bg-white rounded-lg p-4 border border-emerald-100">
                            <h4 class="font-medium text-gray-900 mb-2">
                                <i class="fas fa-bullseye text-blue-600 mr-2"></i>
                                Foco em Tipos Eficazes
                            </h4>
                            <p class="text-sm text-gray-600">
                                {{ getBestPerformingType() }} têm a melhor taxa de sucesso. 
                                Concentre esforços nesse tipo de campanha.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="bg-white rounded-lg p-4 border border-emerald-100">
                            <h4 class="font-medium text-gray-900 mb-2">
                                <i class="fas fa-calendar-check text-purple-600 mr-2"></i>
                                Planejamento Semanal
                            </h4>
                            <p class="text-sm text-gray-600">
                                {{ props.engagement_data?.best_day_of_week || 'Segunda-feira' }} é seu melhor dia. 
                                Programe suas campanhas mais importantes para esse dia.
                            </p>
                        </div>

                        <div class="bg-white rounded-lg p-4 border border-emerald-100">
                            <h4 class="font-medium text-gray-900 mb-2">
                                <i class="fas fa-chart-line text-yellow-600 mr-2"></i>
                                Volume Ideal
                            </h4>
                            <p class="text-sm text-gray-600">
                                Sua média é {{ Math.round(props.engagement_data?.avg_messages_per_campaign || 0) }} mensagens por campanha. 
                                Mantenha esse volume para resultados consistentes.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { ref, onMounted, nextTick } from 'vue'
import { Chart, registerables } from 'chart.js'

// Registrar todos os componentes do Chart.js
Chart.register(...registerables)

const props = defineProps({
    engagement_data: Object,
    monthly_trends: Object,
    type_comparison: Array
})

const trendsChart = ref(null)
let chartInstance = null

onMounted(() => {
    nextTick(() => {
        createTrendsChart()
    })
})

const createTrendsChart = () => {
    if (!trendsChart.value) return
    
    // Destruir gráfico anterior se existir
    if (chartInstance) {
        chartInstance.destroy()
    }
    
    const ctx = trendsChart.value.getContext('2d')
    const trendsData = props.monthly_trends || { labels: [], data: [] }
    
    // Verificar se há dados válidos
    if (!trendsData.data || trendsData.data.length === 0) {
        return
    }
    
    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trendsData.labels || [],
            datasets: [{
                label: 'Mensagens Enviadas',
                data: trendsData.data || [],
                borderColor: 'rgb(16, 185, 129)',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: 'rgb(16, 185, 129)',
                pointBorderColor: 'white',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderColor: 'rgb(16, 185, 129)',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    ticks: {
                        color: '#6B7280'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    ticks: {
                        color: '#6B7280'
                    }
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            }
        }
    })
}

const formatHour = (hour) => {
    if (!hour) return '9h'
    return `${hour}h`
}

const getTotalLifecycle = () => {
    const lifecycle = props.engagement_data?.campaign_lifecycle || {}
    return Object.values(lifecycle).reduce((sum, count) => sum + count, 0)
}

const getLifecycleLabel = (status) => {
    const labels = {
        'ativa': 'Ativas',
        'pausada': 'Pausadas',
        'executada': 'Executadas',
        'rascunho': 'Rascunhos'
    }
    return labels[status] || status
}

const getLifecycleColor = (status) => {
    const colors = {
        'ativa': 'bg-green-500',
        'pausada': 'bg-yellow-500',
        'executada': 'bg-blue-500',
        'rascunho': 'bg-gray-500'
    }
    return colors[status] || 'bg-gray-500'
}

const getLifecycleClass = (status) => {
    const classes = {
        'ativa': 'bg-green-50 border border-green-200',
        'pausada': 'bg-yellow-50 border border-yellow-200',
        'executada': 'bg-blue-50 border border-blue-200',
        'rascunho': 'bg-gray-50 border border-gray-200'
    }
    return classes[status] || 'bg-gray-50 border border-gray-200'
}

const getCampaignTypeLabel = (type) => {
    const labels = {
        'cobranca': 'Cobrança',
        'marketing': 'Marketing', 
        'lembrete': 'Lembrete',
        'follow_up': 'Follow-up'
    }
    return labels[type] || type
}

const getCampaignTypeColor = (type) => {
    const colors = {
        'cobranca': 'bg-red-500',
        'marketing': 'bg-blue-500',
        'lembrete': 'bg-yellow-500',
        'follow_up': 'bg-green-500'
    }
    return colors[type] || 'bg-gray-500'
}

const getSuccessRateClass = (rate) => {
    if (rate >= 80) return 'bg-green-100 text-green-800'
    if (rate >= 60) return 'bg-yellow-100 text-yellow-800'
    return 'bg-red-100 text-red-800'
}

const getPerformanceBarClass = (rate) => {
    if (rate >= 80) return 'bg-green-500'
    if (rate >= 60) return 'bg-yellow-500'
    return 'bg-red-500'
}

const getPerformanceLabel = (rate) => {
    if (rate >= 80) return 'Excelente'
    if (rate >= 60) return 'Boa'
    if (rate >= 40) return 'Regular'
    return 'Baixa'
}

const getBestPerformingType = () => {
    if (!props.type_comparison || props.type_comparison.length === 0) return 'Campanhas de cobrança'
    
    const best = props.type_comparison.reduce((prev, current) => 
        (prev.avg_success_rate > current.avg_success_rate) ? prev : current
    )
    
    return getCampaignTypeLabel(best.type)
}
</script>