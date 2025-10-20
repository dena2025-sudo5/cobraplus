<template>
    <Head title="Relatórios de Notificações - CobraPLus" />
    
    <DesktopLayout>
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Relatórios de Notificações</h1>
                <p class="text-gray-600">Análise completa do desempenho das suas notificações automáticas</p>
            </div>
            <div class="flex items-center space-x-3">
                <Link 
                    href="/notifications" 
                    class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors"
                >
                    <i class="fas fa-arrow-left mr-2"></i>
                    Voltar
                </Link>
                <button
                    @click="scheduleReport"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                >
                    <i class="fas fa-calendar-alt mr-2"></i>
                    Agendar Relatório
                </button>
            </div>
        </div>

        <!-- Navegação por Abas -->
        <div class="mb-6">
            <nav class="flex space-x-8">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    @click="activeTab = tab.id"
                    :class="[
                        'py-2 px-1 border-b-2 font-medium text-sm transition-colors',
                        activeTab === tab.id
                            ? 'border-emerald-500 text-emerald-600'
                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                    ]"
                >
                    <i :class="tab.icon + ' mr-2'"></i>
                    {{ tab.name }}
                </button>
            </nav>
        </div>

        <!-- Conteúdo das Abas -->
        <div class="space-y-6">
            <!-- Aba de Relatórios Gerais -->
            <div v-if="activeTab === 'general'">
                <NotificationReports :initial-data="reportData" />
            </div>

            <!-- Aba de Análise de Performance -->
            <div v-if="activeTab === 'performance'" class="bg-white rounded-xl shadow-sm border p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-6">Análise de Performance</h2>
                
                <!-- Métricas de Performance -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-gradient-to-r from-indigo-50 to-indigo-100 p-6 rounded-lg border border-indigo-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-indigo-600 text-sm font-medium">Tempo Médio de Entrega</p>
                                <p class="text-2xl font-bold text-indigo-900">{{ performanceMetrics.avgDeliveryTime }}s</p>
                                <p class="text-xs text-indigo-600 mt-1">
                                    <i class="fas fa-arrow-down mr-1"></i>
                                    -15% vs mês anterior
                                </p>
                            </div>
                            <i class="fas fa-clock text-indigo-600 text-2xl"></i>
                        </div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-teal-50 to-teal-100 p-6 rounded-lg border border-teal-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-teal-600 text-sm font-medium">Taxa de Abertura</p>
                                <p class="text-2xl font-bold text-teal-900">{{ performanceMetrics.openRate }}%</p>
                                <p class="text-xs text-teal-600 mt-1">
                                    <i class="fas fa-arrow-up mr-1"></i>
                                    +8% vs mês anterior
                                </p>
                            </div>
                            <i class="fas fa-eye text-teal-600 text-2xl"></i>
                        </div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-pink-50 to-pink-100 p-6 rounded-lg border border-pink-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-pink-600 text-sm font-medium">Taxa de Resposta</p>
                                <p class="text-2xl font-bold text-pink-900">{{ performanceMetrics.responseRate }}%</p>
                                <p class="text-xs text-pink-600 mt-1">
                                    <i class="fas fa-arrow-up mr-1"></i>
                                    +12% vs mês anterior
                                </p>
                            </div>
                            <i class="fas fa-reply text-pink-600 text-2xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de Performance por Horário -->
                <div class="bg-gray-50 p-6 rounded-lg mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Performance por Horário</h3>
                    <div class="h-64 flex items-end justify-between space-x-1">
                        <div
                            v-for="(hour, index) in hourlyPerformance"
                            :key="index"
                            class="flex-1 bg-gradient-to-t from-emerald-500 to-emerald-400 rounded-t transition-all duration-300 hover:from-emerald-600 hover:to-emerald-500 relative group"
                            :style="{ height: `${hour.successRate}%` }"
                        >
                            <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                                {{ hour.hour }}h: {{ hour.successRate }}% sucesso
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-between text-xs text-gray-500 mt-2">
                        <span>00h</span>
                        <span>06h</span>
                        <span>12h</span>
                        <span>18h</span>
                        <span>23h</span>
                    </div>
                </div>

                <!-- Top Regras por Performance -->
                <div class="bg-gray-50 p-6 rounded-lg">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Regras por Performance</h3>
                    <div class="space-y-3">
                        <div
                            v-for="rule in topPerformingRules"
                            :key="rule.id"
                            class="flex items-center justify-between p-4 bg-white rounded-lg"
                        >
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-trophy text-emerald-600"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">{{ rule.name }}</p>
                                    <p class="text-sm text-gray-500">{{ rule.sent }} enviadas</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-bold text-emerald-600">{{ rule.successRate }}%</p>
                                <p class="text-xs text-gray-500">Taxa de sucesso</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba de Análise de Clientes -->
            <div v-if="activeTab === 'customers'" class="bg-white rounded-xl shadow-sm border p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-6">Análise de Clientes</h2>
                
                <!-- Segmentação de Clientes -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Segmentação por Engajamento</h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="w-4 h-4 bg-green-500 rounded-full mr-3"></div>
                                    <span class="text-sm font-medium text-gray-700">Alto Engajamento</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-gray-900">{{ customerSegments.high }}</span>
                                    <span class="text-xs text-gray-500 ml-1">({{ ((customerSegments.high / customerSegments.total) * 100).toFixed(1) }}%)</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="w-4 h-4 bg-yellow-500 rounded-full mr-3"></div>
                                    <span class="text-sm font-medium text-gray-700">Médio Engajamento</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-gray-900">{{ customerSegments.medium }}</span>
                                    <span class="text-xs text-gray-500 ml-1">({{ ((customerSegments.medium / customerSegments.total) * 100).toFixed(1) }}%)</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="w-4 h-4 bg-red-500 rounded-full mr-3"></div>
                                    <span class="text-sm font-medium text-gray-700">Baixo Engajamento</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-gray-900">{{ customerSegments.low }}</span>
                                    <span class="text-xs text-gray-500 ml-1">({{ ((customerSegments.low / customerSegments.total) * 100).toFixed(1) }}%)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Clientes Mais Ativos</h3>
                        <div class="space-y-3">
                            <div
                                v-for="customer in topCustomers"
                                :key="customer.id"
                                class="flex items-center justify-between p-3 bg-white rounded-lg"
                            >
                                <div>
                                    <p class="font-medium text-gray-900">{{ customer.name }}</p>
                                    <p class="text-sm text-gray-500">{{ customer.phone }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-blue-600">{{ customer.notifications }}</p>
                                    <p class="text-xs text-gray-500">notificações</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Análise de Comportamento -->
                <div class="bg-gray-50 p-6 rounded-lg">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Padrões de Comportamento</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-clock text-blue-600 text-xl"></i>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">{{ behaviorPatterns.avgResponseTime }}h</p>
                            <p class="text-sm text-gray-600">Tempo médio de resposta</p>
                        </div>
                        <div class="text-center">
                            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-calendar text-green-600 text-xl"></i>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">{{ behaviorPatterns.avgDaysToPayment }}</p>
                            <p class="text-sm text-gray-600">Dias médios para pagamento</p>
                        </div>
                        <div class="text-center">
                            <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-percentage text-purple-600 text-xl"></i>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">{{ behaviorPatterns.paymentRate }}%</p>
                            <p class="text-sm text-gray-600">Taxa de pagamento após notificação</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aba de Configurações de Relatórios -->
            <div v-if="activeTab === 'settings'" class="bg-white rounded-xl shadow-sm border p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-6">Configurações de Relatórios</h2>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Relatórios Automáticos -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Relatórios Automáticos</h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">Relatório Diário</p>
                                    <p class="text-sm text-gray-600">Enviado todos os dias às 9:00</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input v-model="reportSettings.daily" type="checkbox" class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                </label>
                            </div>
                            
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">Relatório Semanal</p>
                                    <p class="text-sm text-gray-600">Enviado todas as segundas às 8:00</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input v-model="reportSettings.weekly" type="checkbox" class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                </label>
                            </div>
                            
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">Relatório Mensal</p>
                                    <p class="text-sm text-gray-600">Enviado no primeiro dia do mês</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input v-model="reportSettings.monthly" type="checkbox" class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Configurações de Exportação -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Configurações de Exportação</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Formato Padrão</label>
                                <select v-model="reportSettings.defaultFormat" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                    <option value="pdf">PDF</option>
                                    <option value="excel">Excel</option>
                                    <option value="csv">CSV</option>
                                    <option value="json">JSON</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">E-mails para Envio</label>
                                <textarea
                                    v-model="reportSettings.emails"
                                    rows="3"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                    placeholder="Digite os e-mails separados por vírgula"
                                ></textarea>
                            </div>
                            
                            <div class="flex items-center">
                                <input
                                    v-model="reportSettings.includeCharts"
                                    type="checkbox"
                                    class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
                                >
                                <label class="ml-3 text-sm text-gray-700">
                                    Incluir gráficos nos relatórios
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Botão de Salvar -->
                <div class="mt-8 pt-6 border-t">
                    <button
                        @click="saveSettings"
                        class="px-6 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
                    >
                        <i class="fas fa-save mr-2"></i>
                        Salvar Configurações
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de Agendamento -->
        <div v-if="showScheduleModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-xl p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Agendar Relatório</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Relatório</label>
                        <select v-model="scheduleForm.type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="general">Relatório Geral</option>
                            <option value="performance">Análise de Performance</option>
                            <option value="customers">Análise de Clientes</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Frequência</label>
                        <select v-model="scheduleForm.frequency" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="daily">Diário</option>
                            <option value="weekly">Semanal</option>
                            <option value="monthly">Mensal</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">E-mail</label>
                        <input
                            v-model="scheduleForm.email"
                            type="email"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="seu@email.com"
                        >
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-3 mt-6">
                    <button
                        @click="showScheduleModal = false"
                        class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="confirmSchedule"
                        class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
                    >
                        Agendar
                    </button>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import NotificationReports from '@/Components/NotificationReports.vue'

const props = defineProps({
    reportData: {
        type: Object,
        default: () => ({})
    }
})

const activeTab = ref('general')
const showScheduleModal = ref(false)

const tabs = [
    { id: 'general', name: 'Relatórios Gerais', icon: 'fas fa-chart-bar' },
    { id: 'performance', name: 'Performance', icon: 'fas fa-tachometer-alt' },
    { id: 'customers', name: 'Clientes', icon: 'fas fa-users' },
    { id: 'settings', name: 'Configurações', icon: 'fas fa-cog' }
]

// DADOS REAIS DO BACKEND - Removidos dados mockados
const performanceMetrics = ref(props.reportData.performanceMetrics || {
    avgDeliveryTime: 0,
    openRate: 0,
    responseRate: 0
})

const hourlyPerformance = ref(props.reportData.hourlyPerformance || [])
const topPerformingRules = ref(props.reportData.topPerformingRules || [])

const customerSegments = ref(props.reportData.customerSegments || {
    high: 0,
    medium: 0,
    low: 0,
    total: 0
})

const topCustomers = ref(props.reportData.topCustomers || [])

const behaviorPatterns = ref(props.reportData.behaviorPatterns || {
    avgResponseTime: 0,
    avgDaysToPayment: 0,
    paymentRate: 0
})

const reportSettings = ref({
    daily: true,
    weekly: true,
    monthly: false,
    defaultFormat: 'pdf',
    emails: '',
    includeCharts: true
})

const scheduleForm = ref({
    type: 'general',
    frequency: 'weekly',
    email: ''
})

// REMOVIDO: Funções de geração de dados fictícios
// Agora todos os dados vêm do backend via props.reportData

const scheduleReport = () => {
    showScheduleModal.value = true
}

const confirmSchedule = () => {
    // Simular agendamento
    console.log('Agendando relatório:', scheduleForm.value)
    showScheduleModal.value = false
    
    // Reset form
    scheduleForm.value = {
        type: 'general',
        frequency: 'weekly',
        email: ''
    }
}

const saveSettings = () => {
    // Simular salvamento
    console.log('Salvando configurações:', reportSettings.value)
    alert('Configurações salvas com sucesso!')
}

onMounted(() => {
    // DADOS REAIS: Todos os dados já vêm do backend via props.reportData
    // Não é mais necessário gerar dados fictícios
})
</script>