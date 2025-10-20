<template>
    <Head title="Detalhes da Regra - CobraPLus" />
    
    <DesktopLayout>
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900">{{ rule.name }}</h1>
                <p class="text-sm sm:text-base text-gray-600">Detalhes e histórico da regra de notificação</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <Link 
                    :href="`/notifications/${rule.id}/edit`"
                    class="bg-emerald-600 text-white px-3 sm:px-4 py-2 rounded-lg hover:bg-emerald-700 transition-colors text-sm sm:text-base"
                >
                    <i class="fas fa-edit mr-2"></i>
                    Editar
                </Link>
                <Link 
                    href="/notifications" 
                    class="text-gray-600 hover:text-gray-800 transition-colors text-sm sm:text-base px-3 sm:px-4 py-2"
                >
                    <i class="fas fa-arrow-left mr-2"></i>
                    Voltar
                </Link>
            </div>
        </div>

        <!-- Informações da Regra -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Card Principal -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Configurações da Regra</h2>
                    <div class="flex items-center">
                        <button 
                            @click="toggleRule"
                            :class="rule.is_active ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-400 hover:bg-gray-500'"
                            class="px-3 py-1 text-white text-sm rounded-md transition-colors mr-3"
                        >
                            {{ rule.is_active ? 'Ativa' : 'Inativa' }}
                        </button>
                        <i 
                            :class="rule.is_active ? 'text-green-600' : 'text-gray-400'"
                            class="fas fa-bell text-xl"
                        ></i>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo do Gatilho</label>
                            <p class="text-sm text-gray-900 bg-gray-50 p-2 rounded">{{ getTriggerTypeLabel }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Frequência</label>
                            <p class="text-sm text-gray-900 bg-gray-50 p-2 rounded">{{ rule.frequency === 'daily' ? 'Diário' : 'Uma vez' }}</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Template da Mensagem</label>
                        <div class="bg-gray-50 p-4 rounded-lg border">
                            <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ rule.message_template }}</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Preview da Mensagem</label>
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ getPreviewMessage }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="space-y-4">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Estatísticas</h3>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Total Enviado</span>
                            <span class="text-xl font-bold text-gray-900">{{ stats.total_sent || 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Entregues</span>
                            <span class="text-xl font-bold text-green-600">{{ stats.delivered || 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Falhas</span>
                            <span class="text-xl font-bold text-red-600">{{ stats.failed || 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">Taxa de Sucesso</span>
                            <span class="text-xl font-bold text-blue-600">{{ stats.success_rate || 0 }}%</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Informações</h3>
                    <div class="space-y-3 text-sm">
                        <div>
                            <span class="text-gray-600">Criada em:</span>
                            <p class="text-gray-900 font-medium">{{ formatDate(rule.created_at) }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600">Última execução:</span>
                            <p class="text-gray-900 font-medium">{{ rule.last_execution_at ? formatDate(rule.last_execution_at) : 'Nunca executada' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-600">Próxima execução:</span>
                            <p class="text-gray-900 font-medium">{{ rule.next_execution_at ? formatDate(rule.next_execution_at) : 'Não agendada' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Histórico de Execuções -->
        <div class="bg-white rounded-xl shadow-sm border">
            <div class="p-4 sm:p-6 border-b">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-base sm:text-lg font-semibold text-gray-900">Histórico de Execuções</h2>
                        <p class="text-sm text-gray-600">Últimas mensagens enviadas por esta regra</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button 
                            @click="clearHistory"
                            :disabled="clearing || !histories || histories.length === 0"
                            class="bg-red-600 text-white px-3 sm:px-4 py-2 rounded-lg hover:bg-red-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed text-sm sm:text-base"
                        >
                            <i v-if="clearing" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-trash mr-2"></i>
                            {{ clearing ? 'Limpando...' : 'Limpar Histórico' }}
                        </button>
                        <button 
                            @click="executeRule"
                            :disabled="executing || !rule.is_active"
                            class="bg-blue-600 text-white px-3 sm:px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed text-sm sm:text-base"
                        >
                            <i v-if="executing" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-play mr-2"></i>
                            {{ executing ? 'Executando...' : 'Executar Agora' }}
                        </button>
                    </div>
                </div>
            </div>
            
            <div v-if="histories && histories.length > 0" class="divide-y">
                <div 
                    v-for="history in histories" 
                    :key="history.id"
                    class="p-4 sm:p-6 hover:bg-gray-50 transition-colors"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-0">
                        <div class="flex items-center space-x-3 sm:space-x-4">
                            <div 
                                :class="getStatusColor(history.status)"
                                class="w-2 h-2 sm:w-3 sm:h-3 rounded-full flex-shrink-0"
                            ></div>
                            
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-gray-900 truncate">{{ history.customer_name }}</h3>
                                <p class="text-xs sm:text-sm text-gray-600 break-all">{{ history.customer_phone }}</p>
                            </div>
                        </div>
                        
                        <div class="text-left sm:text-right">
                            <p class="text-xs sm:text-sm font-medium text-gray-900">{{ formatDate(history.sent_at) }}</p>
                            <p class="text-xs text-gray-500">{{ getStatusLabel(history.status) }}</p>
                        </div>
                    </div>
                    
                    <div class="mt-3 p-3 bg-gray-50 rounded-lg overflow-x-auto">
                        <p class="text-xs sm:text-sm text-gray-800 whitespace-pre-wrap break-words">{{ history.message_content }}</p>
                    </div>
                    
                    <div v-if="history.error_message" class="mt-2 p-3 bg-red-50 rounded-lg border border-red-200">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-exclamation-circle text-red-600 mt-0.5 flex-shrink-0"></i>
                            <div class="flex-1 min-w-0">
                                <strong class="text-xs sm:text-sm text-red-700 block mb-1">Erro:</strong>
                                <div 
                                    :style="expandedErrors[history.id] ? '' : 'max-height: 3rem; overflow: hidden;'"
                                    class="text-xs sm:text-sm text-red-600 break-words overflow-x-auto transition-all duration-200"
                                >
                                    {{ history.error_message }}
                                </div>
                                <button
                                    v-if="history.error_message && history.error_message.length > 100"
                                    @click="toggleErrorExpansion(history.id)"
                                    class="text-xs text-red-700 hover:text-red-800 underline mt-1 font-medium"
                                >
                                    {{ expandedErrors[history.id] ? 'Ver menos' : 'Ver mais' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div v-else class="p-12 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-history text-gray-400 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Nenhuma execução encontrada</h3>
                <p class="text-gray-600 mb-4">Esta regra ainda não foi executada ou não há histórico disponível</p>
                <button 
                    @click="executeRule"
                    :disabled="!rule.is_active"
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50"
                >
                    <i class="fas fa-play mr-2"></i>
                    Executar Primeira Vez
                </button>
            </div>
        </div>

        <!-- Toast de Feedback -->
        <div 
            v-show="showToast && flashMessage" 
            class="fixed top-4 right-4 bg-green-500 text-white p-4 rounded-lg shadow-lg transition-all duration-300 z-50"
        >
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                {{ flashMessage }}
                <button @click="showToast = false" class="ml-4 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, computed, onMounted, reactive } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    rule: {
        type: Object,
        required: true
    },
    histories: {
        type: Array,
        default: () => []
    },
    stats: {
        type: Object,
        default: () => ({ total_sent: 0, delivered: 0, failed: 0, success_rate: 0 })
    }
})

const executing = ref(false)
const clearing = ref(false)
const showToast = ref(false)
const flashMessage = ref('')
const expandedErrors = reactive({})

const page = usePage()

const getTriggerTypeLabel = computed(() => {
    const types = {
        'before_due': `${props.rule.days_offset} dias antes do vencimento`,
        'on_due': 'No dia do vencimento',
        'after_due': `${props.rule.days_offset} dias após o vencimento`
    }
    return types[props.rule.trigger_type] || 'Não definido'
})

const getPreviewMessage = computed(() => {
    let preview = props.rule.message_template || ''
    const sampleData = {
        '{{nome}}': 'João Silva',
        '{{vencimento}}': '15/08/2025',
        '{{valor}}': 'R$ 299,90',
        '{{produto}}': 'Assinatura Mensal',
        '{{empresa}}': 'CobraPLus',
        '{{telefone}}': '(11) 99999-9999',
        '{{dias_atraso}}': '2'
    }
    
    Object.entries(sampleData).forEach(([variable, value]) => {
        preview = preview.replace(new RegExp(variable.replace(/[{}]/g, '\\$&'), 'g'), value)
    })
    
    return preview
})

const getStatusColor = (status) => {
    const colors = {
        'sent': 'bg-blue-500',
        'delivered': 'bg-green-500',
        'read': 'bg-emerald-500',
        'failed': 'bg-red-500'
    }
    return colors[status] || 'bg-gray-400'
}

const getStatusLabel = (status) => {
    const labels = {
        'sent': 'Enviado',
        'delivered': 'Entregue',
        'read': 'Lido',
        'failed': 'Falhou'
    }
    return labels[status] || 'Desconhecido'
}

const formatDate = (dateString) => {
    if (!dateString) return 'N/A'
    const date = new Date(dateString)
    return date.toLocaleString('pt-BR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    })
}

onMounted(() => {
    // Verificar flash messages
    if (page.props.flash?.success) {
        flashMessage.value = page.props.flash.success
        showToast.value = true
        setTimeout(() => showToast.value = false, 4000)
    }
})

const toggleRule = async () => {
    try {
        await router.post(`/notifications/${props.rule.id}/toggle`, {}, {
            onSuccess: (response) => {
                props.rule.is_active = !props.rule.is_active
            }
        })
    } catch (error) {
        console.error('Erro ao alterar status da regra:', error)
    }
}

const executeRule = async () => {
    executing.value = true
    try {
        await router.post('/notifications/execute-rules', {
            rule_id: props.rule.id
        }, {
            onSuccess: (response) => {
                router.reload()
            }
        })
    } finally {
        executing.value = false
    }
}

const clearHistory = async () => {
    if (!confirm('Tem certeza que deseja limpar todo o histórico desta regra? Esta ação não pode ser desfeita.')) {
        return
    }
    
    clearing.value = true
    try {
        await router.delete(`/notifications/${props.rule.id}/clear-history`, {
            onSuccess: (response) => {
                flashMessage.value = 'Histórico limpo com sucesso!'
                showToast.value = true
                setTimeout(() => showToast.value = false, 4000)
                router.reload()
            },
            onError: (errors) => {
                flashMessage.value = 'Erro ao limpar histórico'
                showToast.value = true
                setTimeout(() => showToast.value = false, 4000)
            }
        })
    } finally {
        clearing.value = false
    }
}

const toggleErrorExpansion = (historyId) => {
    expandedErrors[historyId] = !expandedErrors[historyId]
}
</script>