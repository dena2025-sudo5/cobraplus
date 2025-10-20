<template>
    <div class="bg-white rounded-xl shadow-sm border p-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Monitoramento em Tempo Real</h2>
                <p class="text-gray-600">Acompanhe o desempenho das suas notificações</p>
            </div>
            <div class="flex items-center space-x-2">
                <div class="flex items-center text-sm text-gray-600">
                    <div class="w-2 h-2 bg-green-500 rounded-full mr-2 animate-pulse"></div>
                    Atualizado {{ lastUpdate }}
                </div>
                <button
                    @click="refreshData"
                    :disabled="isRefreshing"
                    class="px-3 py-1 text-sm bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors disabled:opacity-50"
                >
                    <i :class="['fas', isRefreshing ? 'fa-spinner fa-spin' : 'fa-sync-alt']"></i>
                </button>
            </div>
        </div>

        <!-- Métricas em Tempo Real -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-gradient-to-r from-blue-50 to-blue-100 p-4 rounded-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-600 text-sm font-medium">Enviadas Hoje</p>
                        <p class="text-2xl font-bold text-blue-900">{{ formatNumber(metrics.sentToday) }}</p>
                        <p class="text-xs text-blue-600 mt-1">
                            <i class="fas fa-arrow-up mr-1"></i>
                            +{{ metrics.sentLastHour }} na última hora
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-blue-200 rounded-lg flex items-center justify-center">
                        <i class="fas fa-paper-plane text-blue-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-r from-green-50 to-green-100 p-4 rounded-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-600 text-sm font-medium">Taxa de Sucesso</p>
                        <p class="text-2xl font-bold text-green-900">{{ metrics.successRate }}%</p>
                        <p class="text-xs text-green-600 mt-1">
                            <i class="fas fa-check mr-1"></i>
                            {{ formatNumber(metrics.deliveredToday) }} entregues
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-green-200 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-r from-red-50 to-red-100 p-4 rounded-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-600 text-sm font-medium">Falhas Hoje</p>
                        <p class="text-2xl font-bold text-red-900">{{ formatNumber(metrics.failedToday) }}</p>
                        <p class="text-xs text-red-600 mt-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            {{ ((metrics.failedToday / metrics.sentToday) * 100).toFixed(1) }}% do total
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-red-200 rounded-lg flex items-center justify-center">
                        <i class="fas fa-times-circle text-red-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-r from-purple-50 to-purple-100 p-4 rounded-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-600 text-sm font-medium">Regras Ativas</p>
                        <p class="text-2xl font-bold text-purple-900">{{ metrics.activeRules }}</p>
                        <p class="text-xs text-purple-600 mt-1">
                            <i class="fas fa-cog mr-1"></i>
                            {{ metrics.totalRules }} total
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-purple-200 rounded-lg flex items-center justify-center">
                        <i class="fas fa-bell text-purple-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico de Atividade -->
        <div class="mb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Atividade das Últimas 24 Horas</h3>
            <div class="bg-gray-50 p-4 rounded-lg">
                <div class="flex items-end justify-between h-32 space-x-1">
                    <div
                        v-for="(hour, index) in hourlyActivity"
                        :key="index"
                        class="flex-1 bg-blue-500 rounded-t transition-all duration-300 hover:bg-blue-600 relative group"
                        :style="{ height: `${(hour.sent / maxHourlyActivity) * 100}%` }"
                    >
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            {{ hour.time }}: {{ hour.sent }} enviadas
                        </div>
                    </div>
                </div>
                <div class="flex justify-between text-xs text-gray-500 mt-2">
                    <span>24h atrás</span>
                    <span>12h atrás</span>
                    <span>Agora</span>
                </div>
            </div>
        </div>

        <!-- Alertas e Status -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Alertas -->
            <div>
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Alertas</h3>
                <div class="space-y-2">
                    <div
                        v-for="alert in alerts"
                        :key="alert.id"
                        :class="[
                            'p-3 rounded-lg border-l-4',
                            alert.type === 'error' ? 'bg-red-50 border-red-500' :
                            alert.type === 'warning' ? 'bg-yellow-50 border-yellow-500' :
                            'bg-blue-50 border-blue-500'
                        ]"
                    >
                        <div class="flex items-start">
                            <i :class="[
                                'fas mt-1 mr-2',
                                alert.type === 'error' ? 'fa-exclamation-circle text-red-500' :
                                alert.type === 'warning' ? 'fa-exclamation-triangle text-yellow-500' :
                                'fa-info-circle text-blue-500'
                            ]"></i>
                            <div class="flex-1">
                                <p :class="[
                                    'text-sm font-medium',
                                    alert.type === 'error' ? 'text-red-800' :
                                    alert.type === 'warning' ? 'text-yellow-800' :
                                    'text-blue-800'
                                ]">{{ alert.title }}</p>
                                <p :class="[
                                    'text-xs mt-1',
                                    alert.type === 'error' ? 'text-red-600' :
                                    alert.type === 'warning' ? 'text-yellow-600' :
                                    'text-blue-600'
                                ]">{{ alert.message }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ formatTime(alert.time) }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="alerts.length === 0" class="text-center py-4 text-gray-500">
                        <i class="fas fa-check-circle text-green-500 text-2xl mb-2"></i>
                        <p class="text-sm">Nenhum alerta no momento</p>
                    </div>
                </div>
            </div>

            <!-- Status do Sistema -->
            <div>
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Status do Sistema</h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-3 h-3 rounded-full mr-3" :class="`bg-${systemStatus.whatsapp.color}-500`"></div>
                            <span class="text-sm font-medium text-gray-700">API WhatsApp</span>
                        </div>
                        <span class="text-xs font-medium" :class="`text-${systemStatus.whatsapp.color}-600`">{{ systemStatus.whatsapp.message }}</span>
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-3 h-3 rounded-full mr-3" :class="`bg-${systemStatus.rules_processing.color}-500`"></div>
                            <span class="text-sm font-medium text-gray-700">Processamento de Regras</span>
                        </div>
                        <span class="text-xs font-medium" :class="`text-${systemStatus.rules_processing.color}-600`">{{ systemStatus.rules_processing.message }}</span>
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-3 h-3 rounded-full mr-3" :class="`bg-${systemStatus.database.color}-500`"></div>
                            <span class="text-sm font-medium text-gray-700">Base de Dados</span>
                        </div>
                        <span class="text-xs font-medium" :class="`text-${systemStatus.database.color}-600`">{{ systemStatus.database.message }}</span>
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-3 h-3 rounded-full mr-3" :class="`bg-${systemStatus.queue.color}-500`"></div>
                            <span class="text-sm font-medium text-gray-700">Fila de Envio</span>
                        </div>
                        <span class="text-xs font-medium" :class="`text-${systemStatus.queue.color}-600`">{{ systemStatus.queue.size }} pendentes</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'

const props = defineProps({
    initialMetrics: {
        type: Object,
        default: () => ({})
    }
})

const metrics = ref({
    sentToday: 0,
    sentLastHour: 0,
    successRate: 0,
    deliveredToday: 0,
    failedToday: 0,
    activeRules: 0,
    totalRules: 0,
    queueSize: 0,
    ...props.initialMetrics
})

const hourlyActivity = ref([])
const alerts = ref([])
const systemStatus = ref({
    whatsapp: { status: 'loading', message: 'Verificando...', color: 'gray' },
    database: { status: 'loading', message: 'Verificando...', color: 'gray' },
    rules_processing: { status: 'loading', message: 'Verificando...', color: 'gray' },
    queue: { status: 'loading', message: 'Verificando...', color: 'gray', size: 0 }
})
const isRefreshing = ref(false)
const lastUpdate = ref('agora')
const refreshInterval = ref(null)

const maxHourlyActivity = computed(() => {
    return Math.max(...hourlyActivity.value.map(h => h.sent), 1)
})

const formatNumber = (num) => {
    return new Intl.NumberFormat('pt-BR').format(num || 0)
}

const formatTime = (time) => {
    // Usar Intl.DateTimeFormat para obter horário correto em Brasília
    const date = new Date(time);
    return new Intl.DateTimeFormat('pt-BR', {
        timeZone: 'America/Sao_Paulo',
        hour: '2-digit',
        minute: '2-digit'
    }).format(date);
}

const loadHourlyActivity = async () => {
    try {
        const response = await fetch('/api/notifications/hourly-activity', {
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            return data.activity || []
        }
    } catch (error) {
        console.error('Erro ao carregar atividade por hora:', error)
    }
    
    return []
}

const loadAlerts = async () => {
    try {
        const response = await fetch('/api/notifications/alerts', {
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            return data.alerts || []
        }
    } catch (error) {
        console.error('Erro ao carregar alertas:', error)
    }
    
    return []
}

const loadSystemStatus = async () => {
    try {
        const response = await fetch('/api/notifications/system-status', {
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            return data.status || {}
        }
    } catch (error) {
        console.error('Erro ao carregar status do sistema:', error)
    }
    
    return {}
}

const loadMetrics = async () => {
    try {
        const response = await fetch('/api/notifications/metrics', {
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            return data.metrics || {}
        }
    } catch (error) {
        console.error('Erro ao carregar métricas:', error)
    }
    
    return {}
}

const refreshData = async () => {
    isRefreshing.value = true
    
    try {
        // Carregar dados reais da API
        const [activityData, alertsData, statusData, metricsData] = await Promise.all([
            loadHourlyActivity(),
            loadAlerts(),
            loadSystemStatus(),
            loadMetrics()
        ])
        
        hourlyActivity.value = activityData
        alerts.value = alertsData
        systemStatus.value = {
            whatsapp: statusData.whatsapp || systemStatus.value.whatsapp,
            database: statusData.database || systemStatus.value.database,
            rules_processing: statusData.rules_processing || systemStatus.value.rules_processing,
            queue: statusData.queue || systemStatus.value.queue
        }
        metrics.value = {
            ...metrics.value,
            ...metricsData
        }
        
        lastUpdate.value = new Date().toLocaleTimeString('pt-BR', {
            hour: '2-digit',
            minute: '2-digit'
        })
        
    } catch (error) {
        console.error('Erro ao atualizar dados:', error)
    } finally {
        isRefreshing.value = false
    }
}

const updateLastUpdateTime = () => {
    const now = new Date()
    const diff = Math.floor((now - new Date()) / 1000)
    
    if (diff < 60) {
        lastUpdate.value = 'agora'
    } else if (diff < 3600) {
        lastUpdate.value = `${Math.floor(diff / 60)}min atrás`
    } else {
        lastUpdate.value = `${Math.floor(diff / 3600)}h atrás`
    }
}

onMounted(async () => {
    // Carregar dados iniciais
    hourlyActivity.value = await loadHourlyActivity()
    alerts.value = await loadAlerts()
    const statusData = await loadSystemStatus()
    const metricsData = await loadMetrics()
    
    systemStatus.value = {
        whatsapp: statusData.whatsapp || systemStatus.value.whatsapp,
        database: statusData.database || systemStatus.value.database,
        rules_processing: statusData.rules_processing || systemStatus.value.rules_processing,
        queue: statusData.queue || systemStatus.value.queue
    }
    
    metrics.value = {
        ...metrics.value,
        ...metricsData
    }
    
    // Configurar atualização automática a cada 30 segundos
    refreshInterval.value = setInterval(() => {
        refreshData()
    }, 30000)
    
    // Atualizar tempo da última atualização a cada minuto
    setInterval(updateLastUpdateTime, 60000)
})

onUnmounted(() => {
    if (refreshInterval.value) {
        clearInterval(refreshInterval.value)
    }
})
</script>