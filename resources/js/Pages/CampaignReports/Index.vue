<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Relatórios de Campanhas</h1>
                <p class="text-gray-600 mt-2">Análise completa da performance das suas campanhas WhatsApp</p>
            </div>

            <!-- KPIs Principais -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-bullhorn text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Total Campanhas</p>
                            <p class="text-lg font-semibold text-gray-900">{{ kpis?.total_campaigns || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-play text-green-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Ativas</p>
                            <p class="text-lg font-semibold text-gray-900">{{ kpis?.active_campaigns || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-100 rounded-lg">
                            <i class="fas fa-paper-plane text-purple-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Total Mensagens</p>
                            <p class="text-lg font-semibold text-gray-900">{{ kpis?.total_messages || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <i class="fas fa-calendar-day text-yellow-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Hoje</p>
                            <p class="text-lg font-semibold text-gray-900">{{ kpis?.messages_sent_today || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-emerald-100 rounded-lg">
                            <i class="fas fa-percentage text-emerald-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Taxa de Sucesso</p>
                            <p class="text-lg font-semibold text-gray-900">{{ kpis?.success_rate || 0 }}%</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <i class="fas fa-clock text-red-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Tempo Resposta</p>
                            <p class="text-lg font-semibold text-gray-900">{{ kpis?.avg_response_time || '0min' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Gráfico de Mensagens -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Mensagens dos Últimos 30 Dias</h3>
                    <div class="h-64 relative">
                        <canvas ref="messagesChart"></canvas>
                    </div>
                </div>

                <!-- Performance por Campanha -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Top 5 Campanhas</h3>
                    <div class="space-y-4">
                        <div v-for="campaign in campaign_performance" :key="campaign.id"
                             class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900">{{ campaign.name }}</h4>
                                <p class="text-sm text-gray-500">{{ getCampaignTypeLabel(campaign.type) }}</p>
                                <div class="flex items-center gap-4 text-xs text-gray-600 mt-1">
                                    <span>{{ campaign.total_messages }} mensagens</span>
                                    <span>{{ campaign.successful_executions }} execuções</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="flex items-center gap-2">
                                    <div :class="getSuccessRateClass(campaign.success_rate)" 
                                         class="px-2 py-1 rounded-full text-xs font-medium">
                                        {{ campaign.success_rate }}%
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Distribuição por Tipo de Campanha -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Campanhas por Tipo</h3>
                    <div class="space-y-3">
                        <div v-for="(count, type) in campaign_types" :key="type"
                             class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div :class="getCampaignTypeColor(type)" class="w-3 h-3 rounded-full mr-3"></div>
                                <span class="text-gray-700">{{ getCampaignTypeLabel(type) }}</span>
                            </div>
                            <span class="font-semibold text-gray-900">{{ count }}</span>
                        </div>
                    </div>
                </div>

                <!-- Status das Execuções -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Status das Execuções</h3>
                    <div class="space-y-3">
                        <div v-for="(count, status) in execution_status" :key="status"
                             class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div :class="getStatusColor(status)" class="w-3 h-3 rounded-full mr-3"></div>
                                <span class="text-gray-700">{{ getStatusLabel(status) }}</span>
                            </div>
                            <span class="font-semibold text-gray-900">{{ count }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Links para Relatórios Detalhados -->
            <div class="mt-8 bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Relatórios Detalhados</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="/campaign-reports/performance" 
                       class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="p-2 bg-blue-100 rounded-lg mr-4">
                            <i class="fas fa-chart-line text-blue-600"></i>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900">Performance Detalhada</h4>
                            <p class="text-sm text-gray-600">Análise completa por campanha e template</p>
                        </div>
                    </a>

                    <a href="/campaign-reports/delivery" 
                       class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="p-2 bg-green-100 rounded-lg mr-4">
                            <i class="fas fa-shipping-fast text-green-600"></i>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900">Entregas</h4>
                            <p class="text-sm text-gray-600">Estatísticas de entrega e erros</p>
                        </div>
                    </a>

                    <a href="/campaign-reports/analytics" 
                       class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="p-2 bg-purple-100 rounded-lg mr-4">
                            <i class="fas fa-analytics text-purple-600"></i>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900">Analytics Avançado</h4>
                            <p class="text-sm text-gray-600">Tendências e insights estratégicos</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { onMounted, ref } from 'vue'
import { Chart, registerables } from 'chart.js'

// Registrar componentes Chart.js
Chart.register(...registerables)

const props = defineProps({
    kpis: Object,
    campaign_performance: Array,
    messages_chart: Object,
    campaign_types: Object,
    execution_status: Object
})

const messagesChart = ref(null)
let chartInstance = null

onMounted(() => {
    createMessagesChart()
})

const createMessagesChart = () => {
    if (!props.messages_chart || !messagesChart.value) return
    
    if (chartInstance) {
        chartInstance.destroy()
    }

    const ctx = messagesChart.value.getContext('2d')
    
    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: props.messages_chart.labels || [],
            datasets: (props.messages_chart.datasets || []).map(dataset => ({
                ...dataset,
                tension: 0.3,
                fill: false,
                pointRadius: 4,
                pointHoverRadius: 6,
                borderWidth: 2
            }))
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: false
                },
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    })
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

const getStatusLabel = (status) => {
    const labels = {
        'agendada': 'Agendada',
        'executada': 'Executada',
        'falhada': 'Falhada',
        'cancelada': 'Cancelada'
    }
    return labels[status] || status
}

const getStatusColor = (status) => {
    const colors = {
        'agendada': 'bg-yellow-500',
        'executada': 'bg-green-500',
        'falhada': 'bg-red-500',
        'cancelada': 'bg-gray-500'
    }
    return colors[status] || 'bg-gray-500'
}

const getSuccessRateClass = (rate) => {
    if (rate >= 80) return 'bg-green-100 text-green-800'
    if (rate >= 60) return 'bg-yellow-100 text-yellow-800'
    return 'bg-red-100 text-red-800'
}
</script>