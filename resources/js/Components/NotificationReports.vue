<template>
    <div class="bg-white rounded-xl shadow-sm border p-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Relatórios de Notificações</h2>
                <p class="text-gray-600">Análise detalhada do desempenho das suas notificações</p>
            </div>
            <div class="flex items-center space-x-3">
                <button
                    @click="exportReport"
                    class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
                >
                    <i class="fas fa-download mr-2"></i>
                    Exportar
                </button>
                <button
                    @click="refreshReports"
                    :disabled="isLoading"
                    class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors disabled:opacity-50"
                >
                    <i :class="['fas', isLoading ? 'fa-spinner fa-spin' : 'fa-sync-alt', 'mr-2']"></i>
                    Atualizar
                </button>
            </div>
        </div>

        <!-- Filtros -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 p-4 bg-gray-50 rounded-lg">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Período</label>
                <select v-model="filters.period" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="today">Hoje</option>
                    <option value="week">Última Semana</option>
                    <option value="month">Último Mês</option>
                    <option value="quarter">Último Trimestre</option>
                    <option value="custom">Personalizado</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select v-model="filters.status" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="all">Todos</option>
                    <option value="sent">Enviadas</option>
                    <option value="delivered">Entregues</option>
                    <option value="failed">Falharam</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Regra</label>
                <select v-model="filters.rule" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="all">Todas as Regras</option>
                    <option v-for="rule in availableRules" :key="rule.id" :value="rule.id">
                        {{ rule.name }}
                    </option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo</label>
                <select v-model="filters.type" @change="applyFilters" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="all">Todos os Tipos</option>
                    <option value="before_due">Antes do Vencimento</option>
                    <option value="on_due">No Vencimento</option>
                    <option value="after_due">Após Vencimento</option>
                </select>
            </div>
        </div>

        <!-- Métricas Resumidas -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-600 text-sm font-medium">Total Enviadas</p>
                        <p class="text-2xl font-bold text-blue-900">{{ formatNumber(reportMetrics.totalSent) }}</p>
                    </div>
                    <i class="fas fa-paper-plane text-blue-600 text-xl"></i>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-600 text-sm font-medium">Entregues</p>
                        <p class="text-2xl font-bold text-green-900">{{ formatNumber(reportMetrics.delivered) }}</p>
                    </div>
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
            
            <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-600 text-sm font-medium">Falharam</p>
                        <p class="text-2xl font-bold text-red-900">{{ formatNumber(reportMetrics.failed) }}</p>
                    </div>
                    <i class="fas fa-times-circle text-red-600 text-xl"></i>
                </div>
            </div>
            
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-600 text-sm font-medium">Taxa de Sucesso</p>
                        <p class="text-2xl font-bold text-purple-900">{{ reportMetrics.successRate }}%</p>
                    </div>
                    <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                </div>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-600 text-sm font-medium">Clientes Únicos</p>
                        <p class="text-2xl font-bold text-yellow-900">{{ formatNumber(reportMetrics.uniqueCustomers) }}</p>
                    </div>
                    <i class="fas fa-users text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Gráfico de Tendência -->
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Tendência de Envios</h3>
                <div class="h-64 flex items-end justify-between space-x-1">
                    <div
                        v-for="(day, index) in trendData"
                        :key="index"
                        class="flex-1 bg-emerald-500 rounded-t transition-all duration-300 hover:bg-emerald-600 relative group"
                        :style="{ height: `${(day.sent / maxTrendValue) * 100}%` }"
                    >
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            {{ day.date }}: {{ day.sent }} enviadas
                        </div>
                    </div>
                </div>
                <div class="flex justify-between text-xs text-gray-500 mt-2">
                    <span>{{ trendData[0]?.date }}</span>
                    <span>{{ trendData[Math.floor(trendData.length / 2)]?.date }}</span>
                    <span>{{ trendData[trendData.length - 1]?.date }}</span>
                </div>
            </div>

            <!-- Gráfico de Status -->
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Distribuição por Status</h3>
                <div class="flex items-center justify-center h-64">
                    <div class="relative w-48 h-48">
                        <!-- Simulação de gráfico de pizza -->
                        <div class="w-full h-full rounded-full" :style="{ background: `conic-gradient(#10b981 0deg ${deliveredAngle}deg, #ef4444 ${deliveredAngle}deg ${deliveredAngle + failedAngle}deg, #6b7280 ${deliveredAngle + failedAngle}deg 360deg)` }"></div>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <div class="bg-white rounded-full w-24 h-24 flex items-center justify-center">
                                <div class="text-center">
                                    <p class="text-lg font-bold text-gray-900">{{ reportMetrics.successRate }}%</p>
                                    <p class="text-xs text-gray-600">Sucesso</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-center space-x-4 mt-4">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                        <span class="text-sm text-gray-600">Entregues ({{ reportMetrics.delivered }})</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                        <span class="text-sm text-gray-600">Falharam ({{ reportMetrics.failed }})</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-gray-500 rounded-full mr-2"></div>
                        <span class="text-sm text-gray-600">Pendentes ({{ reportMetrics.pending }})</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Detalhes -->
        <div class="bg-gray-50 p-4 rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Detalhes por Regra</h3>
                <div class="flex items-center space-x-2">
                    <input
                        v-model="searchTerm"
                        type="text"
                        placeholder="Buscar regra..."
                        class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    />
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-white">
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Regra</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enviadas</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Entregues</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Falharam</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Taxa de Sucesso</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Última Execução</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="rule in filteredRuleDetails"
                            :key="rule.id"
                            class="bg-white hover:bg-gray-50 transition-colors"
                        >
                            <td class="px-4 py-4">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ rule.name }}</p>
                                    <p class="text-xs text-gray-500">{{ rule.description }}</p>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <span :class="[
                                    'px-2 py-1 text-xs font-medium rounded-full',
                                    rule.trigger_type === 'before_due' ? 'bg-blue-100 text-blue-800' :
                                    rule.trigger_type === 'on_due' ? 'bg-yellow-100 text-yellow-800' :
                                    'bg-red-100 text-red-800'
                                ]">
                                    {{ getTriggerTypeLabel(rule.trigger_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-900">{{ formatNumber(rule.sent) }}</td>
                            <td class="px-4 py-4 text-sm text-green-600 font-medium">{{ formatNumber(rule.delivered) }}</td>
                            <td class="px-4 py-4 text-sm text-red-600 font-medium">{{ formatNumber(rule.failed) }}</td>
                            <td class="px-4 py-4">
                                <div class="flex items-center">
                                    <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                                        <div 
                                            class="bg-green-500 h-2 rounded-full transition-all duration-300" 
                                            :style="{ width: rule.success_rate + '%' }"
                                        ></div>
                                    </div>
                                    <span class="text-sm font-medium text-gray-900">{{ rule.success_rate }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-500">{{ formatDateTime(rule.last_execution) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div v-if="filteredRuleDetails.length === 0" class="text-center py-8 text-gray-500">
                <i class="fas fa-search text-2xl mb-2"></i>
                <p class="text-sm">Nenhuma regra encontrada com os filtros aplicados</p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'

const props = defineProps({
    initialData: {
        type: Object,
        default: () => ({})
    }
})

const isLoading = ref(false)
const searchTerm = ref('')

const filters = ref({
    period: 'month',
    status: 'all',
    rule: 'all',
    type: 'all'
})

const reportMetrics = ref({
    totalSent: 1250,
    delivered: 1180,
    failed: 70,
    pending: 15,
    successRate: 94.4,
    uniqueCustomers: 340
})

const availableRules = ref([
    { id: 1, name: 'Lembrete 3 dias antes' },
    { id: 2, name: 'Aviso no vencimento' },
    { id: 3, name: 'Cobrança após vencimento' },
    { id: 4, name: 'Segunda cobrança' }
])

const trendData = ref([])
const ruleDetails = ref([])

const maxTrendValue = computed(() => {
    return Math.max(...trendData.value.map(d => d.sent), 1)
})

const deliveredAngle = computed(() => {
    const total = reportMetrics.value.totalSent
    return total > 0 ? (reportMetrics.value.delivered / total) * 360 : 0
})

const failedAngle = computed(() => {
    const total = reportMetrics.value.totalSent
    return total > 0 ? (reportMetrics.value.failed / total) * 360 : 0
})

const filteredRuleDetails = computed(() => {
    let filtered = ruleDetails.value
    
    if (searchTerm.value) {
        filtered = filtered.filter(rule => 
            rule.name.toLowerCase().includes(searchTerm.value.toLowerCase())
        )
    }
    
    if (filters.value.rule !== 'all') {
        filtered = filtered.filter(rule => rule.id === parseInt(filters.value.rule))
    }
    
    if (filters.value.type !== 'all') {
        filtered = filtered.filter(rule => rule.trigger_type === filters.value.type)
    }
    
    return filtered
})

const formatNumber = (num) => {
    return new Intl.NumberFormat('pt-BR').format(num || 0)
}

const formatDateTime = (dateTime) => {
    if (!dateTime) return 'Nunca'
    return new Date(dateTime).toLocaleString('pt-BR')
}

const getTriggerTypeLabel = (type) => {
    const labels = {
        'before_due': 'Antes do Vencimento',
        'on_due': 'No Vencimento',
        'after_due': 'Após Vencimento'
    }
    return labels[type] || type
}

const generateTrendData = () => {
    const data = []
    const today = new Date()
    
    for (let i = 29; i >= 0; i--) {
        const date = new Date(today.getTime() - (i * 24 * 60 * 60 * 1000))
        data.push({
            date: date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' }),
            sent: Math.floor(Math.random() * 100) + 20
        })
    }
    
    return data
}

const generateRuleDetails = () => {
    return [
        {
            id: 1,
            name: 'Lembrete 3 dias antes',
            description: 'Notificação enviada 3 dias antes do vencimento',
            trigger_type: 'before_due',
            sent: 450,
            delivered: 425,
            failed: 25,
            success_rate: 94.4,
            last_execution: new Date(Date.now() - 2 * 60 * 60 * 1000)
        },
        {
            id: 2,
            name: 'Aviso no vencimento',
            description: 'Notificação enviada no dia do vencimento',
            trigger_type: 'on_due',
            sent: 380,
            delivered: 360,
            failed: 20,
            success_rate: 94.7,
            last_execution: new Date(Date.now() - 4 * 60 * 60 * 1000)
        },
        {
            id: 3,
            name: 'Cobrança após vencimento',
            description: 'Primeira cobrança após o vencimento',
            trigger_type: 'after_due',
            sent: 280,
            delivered: 255,
            failed: 25,
            success_rate: 91.1,
            last_execution: new Date(Date.now() - 6 * 60 * 60 * 1000)
        },
        {
            id: 4,
            name: 'Segunda cobrança',
            description: 'Segunda tentativa de cobrança',
            trigger_type: 'after_due',
            sent: 140,
            delivered: 120,
            failed: 20,
            success_rate: 85.7,
            last_execution: new Date(Date.now() - 8 * 60 * 60 * 1000)
        }
    ]
}

const applyFilters = () => {
    // Simular aplicação de filtros
    console.log('Aplicando filtros:', filters.value)
    refreshReports()
}

const refreshReports = async () => {
    isLoading.value = true
    
    try {
        // Simular chamada à API
        await new Promise(resolve => setTimeout(resolve, 1000))
        
        // Atualizar dados
        trendData.value = generateTrendData()
        ruleDetails.value = generateRuleDetails()
        
    } catch (error) {
        console.error('Erro ao atualizar relatórios:', error)
    } finally {
        isLoading.value = false
    }
}

const exportReport = () => {
    // Simular exportação
    const data = {
        metrics: reportMetrics.value,
        trend: trendData.value,
        rules: filteredRuleDetails.value,
        filters: filters.value,
        exportDate: new Date().toISOString()
    }
    
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `relatorio-notificacoes-${new Date().toISOString().split('T')[0]}.json`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    URL.revokeObjectURL(url)
}

onMounted(() => {
    trendData.value = generateTrendData()
    ruleDetails.value = generateRuleDetails()
})
</script>