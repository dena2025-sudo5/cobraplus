<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">{{ campaign?.name }}</h1>
                        <p v-if="campaign?.description" class="text-gray-600 mt-1">{{ campaign.description }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
                        <a :href="`/campaigns/${campaign?.id}/edit`"
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-edit mr-2"></i>Editar
                        </a>
                        <button @click="executeCampaign"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-play mr-2"></i>Executar Agora
                        </button>
                    </div>
                </div>

                <!-- Badges de status -->
                <div class="flex flex-wrap gap-2">
                    <span :class="getStatusBadgeClass(campaign?.status)">
                        {{ getStatusLabel(campaign?.status) }}
                    </span>
                    <span :class="getTypeBadgeClass(campaign?.type)">
                        {{ getTypeLabel(campaign?.type) }}
                    </span>
                    <span class="px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full">
                        {{ getTriggerLabel(campaign?.trigger_type) }}
                    </span>
                </div>
            </div>

            <!-- Estatísticas da campanha -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-rocket text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Total de Execuções</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.total_executions || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <i class="fas fa-clock text-yellow-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Agendadas</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.pending_executions || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-check text-green-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Executadas</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.successful_executions || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <i class="fas fa-times text-red-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Falhadas</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.failed_executions || 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Configurações da Campanha -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Configurações</h3>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Tipo de gatilho:</span>
                            <span class="font-medium">{{ getTriggerLabel(campaign?.trigger_type) }}</span>
                        </div>
                        
                        <div v-if="campaign?.trigger_days !== null" class="flex justify-between">
                            <span class="text-gray-500">Dias do vencimento:</span>
                            <span class="font-medium">{{ campaign.trigger_days > 0 ? '+' : '' }}{{ campaign.trigger_days }} dias</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Horário de disparo:</span>
                            <span class="font-medium">{{ campaign?.trigger_time }}</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Máximo de tentativas:</span>
                            <span class="font-medium">{{ campaign?.max_attempts }}</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Intervalo entre tentativas:</span>
                            <span class="font-medium">{{ campaign?.interval_hours }}h</span>
                        </div>
                        
                        <div class="border-t pt-4">
                            <p class="text-gray-500 text-sm mb-2">Enviar para:</p>
                            <div class="space-y-1">
                                <div v-if="campaign?.send_to_pending" class="flex items-center text-sm">
                                    <i class="fas fa-check text-green-600 mr-2"></i>
                                    Contas pendentes
                                </div>
                                <div v-if="campaign?.send_to_overdue" class="flex items-center text-sm">
                                    <i class="fas fa-check text-green-600 mr-2"></i>
                                    Contas vencidas
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Templates -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Templates de Mensagens</h3>
                    
                    <div v-if="campaign?.templates?.length > 0" class="space-y-4">
                        <div v-for="template in campaign.templates" :key="template.id"
                             class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="font-medium text-gray-900">{{ template.name }}</h4>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                        {{ template.attempt_number }}ª tentativa
                                    </span>
                                    <span v-if="template.message_type === 'media'" 
                                          class="px-2 py-1 text-xs font-medium bg-purple-100 text-purple-800 rounded-full">
                                        Com mídia
                                    </span>
                                </div>
                            </div>
                            
                            <div class="bg-gray-50 rounded-md p-3">
                                <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ template.message }}</p>
                            </div>
                            
                            <div v-if="template.media_url" class="mt-2">
                                <p class="text-xs text-gray-500">Mídia: 
                                    <a :href="template.media_url" target="_blank" class="text-blue-600 hover:underline">
                                        {{ template.media_url }}
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div v-else class="text-center py-8 text-gray-500">
                        <i class="fas fa-comment-dots text-2xl mb-2"></i>
                        <p>Nenhum template configurado</p>
                    </div>
                </div>
            </div>

            <!-- Execuções Recentes -->
            <div class="mt-8 bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900">Execuções Recentes</h3>
                    <a :href="`/campaigns/${campaign?.id}/messages`"
                       class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">
                        Ver todas as mensagens →
                    </a>
                </div>

                <div v-if="campaign?.executions?.length > 0" class="divide-y divide-gray-200">
                    <div v-for="execution in campaign.executions.slice(0, 5)" :key="execution.id"
                         class="p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h4 class="font-medium text-gray-900">{{ execution.customer?.name }}</h4>
                                    <span :class="getExecutionStatusClass(execution.status)">
                                        {{ getExecutionStatusLabel(execution.status) }}
                                    </span>
                                </div>
                                
                                <p class="text-sm text-gray-600 mb-1">
                                    {{ execution.financial_transaction?.description }}
                                </p>
                                
                                <div class="text-xs text-gray-500">
                                    Agendado para: {{ formatDate(execution.scheduled_at) }}
                                    <span v-if="execution.executed_at"> • Executado: {{ formatDate(execution.executed_at) }}</span>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <p class="text-sm font-medium text-gray-900">
                                    {{ execution.attempt_number }}ª tentativa
                                </p>
                                <p v-if="execution.financial_transaction?.amount" class="text-sm text-gray-600">
                                    R$ {{ formatCurrency(execution.financial_transaction.amount) }}
                                </p>
                            </div>
                        </div>
                        
                        <div v-if="execution.error_message" class="mt-2 p-2 bg-red-50 rounded border border-red-200">
                            <p class="text-sm text-red-700">{{ execution.error_message }}</p>
                        </div>
                    </div>
                </div>

                <div v-else class="p-12 text-center text-gray-500">
                    <i class="fas fa-history text-3xl mb-2"></i>
                    <p>Nenhuma execução encontrada</p>
                </div>
            </div>
        </div>

        <!-- Toast -->
        <div v-show="$page.props.flash?.success" 
             class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-300 transform z-50">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                {{ $page.props.flash?.success }}
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { router } from '@inertiajs/vue3'

defineProps({
    campaign: Object,
    stats: Object
})

const getStatusBadgeClass = (status) => {
    const classes = {
        'ativa': 'px-3 py-1 text-sm font-medium bg-green-100 text-green-800 rounded-full',
        'inativa': 'px-3 py-1 text-sm font-medium bg-red-100 text-red-800 rounded-full',
        'pausada': 'px-3 py-1 text-sm font-medium bg-yellow-100 text-yellow-800 rounded-full'
    }
    return classes[status] || 'px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getStatusLabel = (status) => {
    const labels = { 'ativa': 'Ativa', 'inativa': 'Inativa', 'pausada': 'Pausada' }
    return labels[status] || status
}

const getTypeBadgeClass = (type) => {
    const classes = {
        'cobranca': 'px-3 py-1 text-sm font-medium bg-red-100 text-red-800 rounded-full',
        'marketing': 'px-3 py-1 text-sm font-medium bg-blue-100 text-blue-800 rounded-full',
        'lembrete': 'px-3 py-1 text-sm font-medium bg-orange-100 text-orange-800 rounded-full',
        'follow_up': 'px-3 py-1 text-sm font-medium bg-purple-100 text-purple-800 rounded-full'
    }
    return classes[type] || 'px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getTypeLabel = (type) => {
    const labels = { 'cobranca': 'Cobrança', 'marketing': 'Marketing', 'lembrete': 'Lembrete', 'follow_up': 'Follow-up' }
    return labels[type] || type
}

const getTriggerLabel = (trigger) => {
    const labels = { 'manual': 'Manual', 'vencimento': 'Por Vencimento', 'atraso': 'Por Atraso', 'agendado': 'Agendado' }
    return labels[trigger] || trigger
}

const getExecutionStatusClass = (status) => {
    const classes = {
        'agendada': 'px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full',
        'executada': 'px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full',
        'falhada': 'px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full',
        'cancelada': 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
    }
    return classes[status] || 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getExecutionStatusLabel = (status) => {
    const labels = { 'agendada': 'Agendada', 'executada': 'Executada', 'falhada': 'Falhada', 'cancelada': 'Cancelada' }
    return labels[status] || status
}

const executeCampaign = () => {
    if (confirm('Executar esta campanha agora para todos os clientes elegíveis?')) {
        router.post(`/campaigns/${campaign.value.id}/execute`, {
            send_immediately: true
        })
    }
}

const formatDate = (dateString) => {
    if (!dateString) return '-'
    return new Date(dateString).toLocaleString('pt-BR')
}

const formatCurrency = (value) => {
    return Number(value).toLocaleString('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    })
}
</script>