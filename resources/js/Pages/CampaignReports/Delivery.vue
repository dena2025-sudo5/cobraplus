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
                        <h1 class="text-2xl font-bold text-gray-900">Relatório de Entregas</h1>
                        <p class="text-gray-600 mt-1">Estatísticas detalhadas de entrega e erros das mensagens</p>
                    </div>
                </div>
            </div>

            <!-- Estatísticas de Entrega -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-paper-plane text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Total Enviadas</p>
                            <p class="text-lg font-semibold text-gray-900">{{ delivery_stats?.total_sent || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-check-circle text-green-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Entregues</p>
                            <p class="text-lg font-semibold text-gray-900">{{ delivery_stats?.successful_delivery || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <i class="fas fa-times-circle text-red-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Falharam</p>
                            <p class="text-lg font-semibold text-gray-900">{{ delivery_stats?.failed_delivery || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <i class="fas fa-clock text-yellow-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Pendentes</p>
                            <p class="text-lg font-semibold text-gray-900">{{ delivery_stats?.pending_delivery || 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Taxa de Sucesso Geral -->
            <div class="bg-white rounded-lg shadow p-6 mb-8">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Taxa de Sucesso Geral</h3>
                <div class="flex items-center gap-6">
                    <div class="flex-1">
                        <div class="flex justify-between text-sm text-gray-600 mb-1">
                            <span>Taxa de Entrega</span>
                            <span>{{ delivery_stats?.success_rate || 0 }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="h-3 rounded-full bg-gradient-to-r from-green-400 to-green-600" 
                                 :style="`width: ${delivery_stats?.success_rate || 0}%`"></div>
                        </div>
                    </div>
                    <div :class="getSuccessRateClass(delivery_stats?.success_rate || 0)" 
                         class="px-4 py-2 rounded-lg text-center min-w-[100px]">
                        <div class="text-lg font-bold">{{ delivery_stats?.success_rate || 0 }}%</div>
                        <div class="text-xs opacity-75">Sucesso</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Horários de Maior Sucesso -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Horários de Maior Sucesso</h3>
                    <div class="space-y-3">
                        <div v-for="(count, hour) in props.hourly_success" :key="hour" class="flex items-center">
                            <div class="w-12 text-sm text-gray-600">{{ formatHour(hour) }}</div>
                            <div class="flex-1 mx-4">
                                <div class="bg-gray-200 rounded-full h-2">
                                    <div class="h-2 rounded-full bg-emerald-500" 
                                         :style="`width: ${getHourPercentage(count)}%`"></div>
                                </div>
                            </div>
                            <div class="w-12 text-sm font-medium text-gray-900 text-right">{{ count }}</div>
                        </div>
                    </div>
                    
                    <div v-if="Object.keys(props.hourly_success || {}).length === 0" class="text-center text-gray-500 py-8">
                        <i class="fas fa-clock text-2xl mb-2"></i>
                        <p>Nenhum dado de horário disponível ainda</p>
                    </div>
                </div>

                <!-- Gráfico de Entregas dos Últimos 7 Dias -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Entregas dos Últimos 7 Dias</h3>
                    <div class="h-64">
                        <canvas ref="deliveryChart" class="w-full h-full"></canvas>
                    </div>
                    <!-- Dados simulados para visualização -->
                    <div class="flex justify-between text-sm text-gray-600 mt-4">
                        <span v-for="(value, index) in delivery_chart?.data || []" :key="index" class="text-center">
                            <div class="font-medium">{{ value }}</div>
                            <div>{{ delivery_chart?.labels?.[index] || '' }}</div>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Tipos de Erro Mais Comuns -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Top 10 Tipos de Erro</h3>
                <div class="space-y-4">
                    <div v-for="error in error_types" :key="error.error_message"
                         class="flex items-center justify-between p-4 bg-red-50 rounded-lg border border-red-100">
                        <div class="flex-1">
                            <div class="font-medium text-gray-900">{{ getErrorTitle(error.error_message) }}</div>
                            <div class="text-sm text-gray-600 mt-1">{{ error.error_message }}</div>
                        </div>
                        <div class="text-right ml-4">
                            <div class="text-lg font-bold text-red-600">{{ error.count }}</div>
                            <div class="text-xs text-gray-500">ocorrências</div>
                        </div>
                    </div>
                </div>

                <div v-if="(!error_types || error_types.length === 0)" class="text-center text-gray-500 py-8">
                    <i class="fas fa-check-circle text-green-500 text-3xl mb-3"></i>
                    <h4 class="font-medium text-gray-900 mb-1">Excelente!</h4>
                    <p>Nenhum erro registrado até o momento</p>
                </div>
            </div>

            <!-- Dicas para Melhorar Taxa de Entrega -->
            <div class="mt-8 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-6 border border-blue-200">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
                    Dicas para Melhorar a Taxa de Entrega
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-clock text-green-600 mt-1"></i>
                            <div>
                                <h4 class="font-medium text-gray-900">Horário Ideal</h4>
                                <p class="text-sm text-gray-600">Envie mensagens entre 9h e 18h para melhor taxa de entrega</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <i class="fas fa-mobile-alt text-green-600 mt-1"></i>
                            <div>
                                <h4 class="font-medium text-gray-900">Números Válidos</h4>
                                <p class="text-sm text-gray-600">Mantenha sua lista de contatos atualizada e validada</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-shield-alt text-green-600 mt-1"></i>
                            <div>
                                <h4 class="font-medium text-gray-900">Evite Spam</h4>
                                <p class="text-sm text-gray-600">Não envie muitas mensagens seguidas para o mesmo contato</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <i class="fas fa-check-double text-green-600 mt-1"></i>
                            <div>
                                <h4 class="font-medium text-gray-900">Conteúdo Relevante</h4>
                                <p class="text-sm text-gray-600">Personalize as mensagens com dados do cliente</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { ref, onMounted } from 'vue'

const props = defineProps({
    delivery_stats: Object,
    hourly_success: Object,
    error_types: Array,
    delivery_chart: Object
})

const deliveryChart = ref(null)

onMounted(() => {
    // Aqui seria implementado o gráfico com Chart.js ou similar
    // Por simplicidade, deixando preparado para implementação futura
})

const formatHour = (hour) => {
    return `${hour}:00`
}

const getHourPercentage = (count) => {
    // Calcular percentual baseado no maior valor
    const hourlyData = props.hourly_success || {}
    const values = Object.values(hourlyData)
    const maxCount = values.length > 0 ? Math.max(...values) : 0
    return maxCount > 0 ? (count / maxCount) * 100 : 0
}

const getSuccessRateClass = (rate) => {
    if (rate >= 90) return 'bg-emerald-100 text-emerald-800'
    if (rate >= 70) return 'bg-green-100 text-green-800'
    if (rate >= 50) return 'bg-yellow-100 text-yellow-800'
    return 'bg-red-100 text-red-800'
}

const getErrorTitle = (errorMessage) => {
    // Extrair título mais amigável da mensagem de erro
    if (errorMessage?.includes('timeout')) return 'Timeout de Conexão'
    if (errorMessage?.includes('invalid')) return 'Número Inválido'
    if (errorMessage?.includes('blocked')) return 'Número Bloqueado'
    if (errorMessage?.includes('quota')) return 'Cota Excedida'
    if (errorMessage?.includes('network')) return 'Erro de Rede'
    return 'Erro Desconhecido'
}
</script>