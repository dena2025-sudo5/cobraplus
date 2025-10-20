<template>
    <Head title="Notificações Automáticas - CobraPLus" />
    
    <DesktopLayout>
        <!-- Header -->
        <div class="mb-6">
            <!-- Título -->
            <div class="mb-4">
                <h1 class="text-2xl font-bold text-gray-900">Notificações Automáticas</h1>
                <p class="text-gray-600">Configure envios automáticos de WhatsApp para cobranças</p>
            </div>
            
            <!-- Botões Responsivos -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
                <!-- Botão Relatórios -->
                <Link 
                    href="/notifications/reports" 
                    class="w-full sm:w-auto text-gray-700 bg-gray-100 px-4 py-3 sm:py-2 rounded-lg hover:bg-gray-200 transition-colors text-center font-medium order-1 sm:order-4"
                >
                    <i class="fas fa-chart-line mr-2"></i>
                    Relatórios
                </Link>
                
                <!-- Botão Nova Regra - Prioridade em mobile -->
                <Link 
                    href="/notifications/create" 
                    class="w-full sm:w-auto bg-emerald-600 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-emerald-700 transition-colors text-center font-medium order-2 sm:order-3"
                >
                    <i class="fas fa-plus mr-2"></i>
                    Nova Regra
                </Link>
                
                <!-- Botão Executar Agora -->
                <button 
                    @click="executeRules"
                    class="w-full sm:w-auto bg-blue-600 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-blue-700 transition-colors font-medium order-3 sm:order-2"
                    :disabled="executing"
                >
                    <i v-if="executing" class="fas fa-spinner fa-spin mr-2"></i>
                    <i v-else class="fas fa-play mr-2"></i>
                    {{ executing ? 'Executando...' : 'Executar Agora' }}
                </button>
                
                <!-- Botão Apagar Todas - Último em mobile por ser perigoso -->
                <button 
                    v-if="rules.data && rules.data.length > 0"
                    @click="confirmDeleteAll"
                    class="w-full sm:w-auto bg-red-600 text-white px-4 py-3 sm:py-2 rounded-lg hover:bg-red-700 transition-colors font-medium order-4 sm:order-1"
                    :disabled="deleting"
                >
                    <i v-if="deleting" class="fas fa-spinner fa-spin mr-2"></i>
                    <i v-else class="fas fa-trash mr-2"></i>
                    <span class="sm:hidden">Apagar Todas as Regras</span>
                    <span class="hidden sm:inline">{{ deleting ? 'Apagando...' : 'Apagar Todas' }}</span>
                </button>
            </div>
        </div>

        <!-- Dashboard de Monitoramento em Tempo Real -->
        <div class="mb-8">
            <NotificationMonitoringDashboard :initial-metrics="stats" />
        </div>

        <!-- Dashboard de Estatísticas Avançado -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total de Regras -->
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-6 rounded-xl shadow-sm border border-blue-200 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-600">Total de Regras</p>
                        <p class="text-3xl font-bold text-blue-900 mt-1">{{ stats.total_rules || 0 }}</p>
                        <p class="text-xs text-blue-500 mt-1">{{ stats.inactive_rules || 0 }} inativas</p>
                    </div>
                    <div class="w-14 h-14 bg-blue-500 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-bell text-white text-xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Regras Ativas -->
            <div class="bg-gradient-to-br from-green-50 to-green-100 p-6 rounded-xl shadow-sm border border-green-200 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-green-600">Regras Ativas</p>
                        <p class="text-3xl font-bold text-green-900 mt-1">{{ stats.active_rules || 0 }}</p>
                        <p class="text-xs text-green-500 mt-1">{{ activePercentage }}% do total</p>
                    </div>
                    <div class="w-14 h-14 bg-green-500 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-check-circle text-white text-xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Mensagens Enviadas -->
            <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 p-6 rounded-xl shadow-sm border border-emerald-200 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-emerald-600">Mensagens Enviadas</p>
                        <p class="text-3xl font-bold text-emerald-900 mt-1">{{ formatNumber(stats.total_sent || 0) }}</p>
                        <p class="text-xs text-emerald-500 mt-1">{{ stats.sent_today || 0 }} hoje</p>
                    </div>
                    <div class="w-14 h-14 bg-emerald-500 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-paper-plane text-white text-xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Taxa de Sucesso -->
            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 p-6 rounded-xl shadow-sm border border-yellow-200 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-yellow-600">Taxa de Sucesso</p>
                        <p class="text-3xl font-bold text-yellow-900 mt-1">{{ stats.success_rate || 0 }}%</p>
                        <div class="w-full bg-yellow-200 rounded-full h-2 mt-2">
                            <div class="bg-yellow-500 h-2 rounded-full transition-all duration-300" :style="{ width: (stats.success_rate || 0) + '%' }"></div>
                        </div>
                    </div>
                    <div class="w-14 h-14 bg-yellow-500 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-chart-line text-white text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dashboard de Monitoramento em Tempo Real -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Atividade Recente -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border">
                <div class="p-6 border-b">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">Atividade Recente</h3>
                        <div class="flex items-center space-x-2">
                            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span class="text-sm text-gray-500">Tempo real</span>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <div v-if="recentActivity.length > 0" class="space-y-4">
                        <div v-for="activity in recentActivity" :key="activity.id" class="flex items-center space-x-4 p-3 bg-gray-50 rounded-lg">
                            <div :class="getActivityIcon(activity.type)" class="w-10 h-10 rounded-full flex items-center justify-center">
                                <i :class="getActivityIconClass(activity.type)" class="text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900">{{ activity.description }}</p>
                                <p class="text-xs text-gray-500">{{ formatTime(activity.created_at) }}</p>
                            </div>
                            <span :class="getStatusBadge(activity.status)" class="px-2 py-1 text-xs font-medium rounded-full">
                                {{ activity.status }}
                            </span>
                        </div>
                    </div>
                    <div v-else class="text-center py-8">
                        <i class="fas fa-clock text-gray-400 text-2xl mb-2"></i>
                        <p class="text-gray-500">Nenhuma atividade recente</p>
                    </div>
                </div>
            </div>

            <!-- Estatísticas Rápidas -->
            <div class="bg-white rounded-xl shadow-sm border">
                <div class="p-6 border-b">
                    <h3 class="text-lg font-semibold text-gray-900">Estatísticas Rápidas</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Mensagens Hoje</span>
                        <span class="text-lg font-bold text-gray-900">{{ stats.sent_today || 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Falhas Hoje</span>
                        <span class="text-lg font-bold text-red-600">{{ stats.failed_today || 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Média por Hora</span>
                        <span class="text-lg font-bold text-blue-600">{{ stats.hourly_average || 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Próxima Execução</span>
                        <span class="text-sm font-medium text-emerald-600">{{ nextExecution }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de Regras -->
        <div class="bg-white rounded-xl shadow-sm border">
            <div class="p-6 border-b">
                <h2 class="text-lg font-semibold text-gray-900">Regras de Notificação</h2>
                <p class="text-gray-600">Gerencie suas regras de envio automático</p>
            </div>
            
            <div v-if="rules.data && rules.data.length > 0" class="divide-y">
                <div 
                    v-for="rule in rules.data" 
                    :key="rule.id"
                    class="p-6 hover:bg-gray-50 transition-colors"
                >
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                        <div class="flex items-center space-x-4 min-w-0 flex-1">
                            <div class="flex-shrink-0">
                                <div 
                                    :class="rule.is_active ? 'bg-green-100' : 'bg-gray-100'"
                                    class="w-12 h-12 rounded-lg flex items-center justify-center"
                                >
                                    <i 
                                        :class="rule.is_active ? 'text-green-600' : 'text-gray-400'"
                                        class="fas fa-bell"
                                    ></i>
                                </div>
                            </div>
                            
                            <div class="min-w-0 flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 truncate pr-2" :title="rule.name">{{ rule.name }}</h3>
                                <p class="text-gray-600 text-sm sm:text-base line-clamp-2">{{ rule.trigger_description }}</p>
                                <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 mt-2 space-y-1 sm:space-y-0">
                                    <span class="text-sm text-gray-500">
                                        <i class="fas fa-clock mr-1"></i>
                                        {{ rule.frequency === 'daily' ? 'Diário' : 'Uma vez' }}
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        <i class="fas fa-paper-plane mr-1"></i>
                                        {{ rule.histories_count }} envios
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-2 lg:flex-nowrap lg:space-x-2 lg:gap-0">
                            <!-- Toggle Status -->
                            <button 
                                @click="toggleRule(rule)"
                                :class="rule.is_active ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-400 hover:bg-gray-500'"
                                class="px-3 py-2 text-white text-sm rounded-md transition-colors whitespace-nowrap"
                            >
                                {{ rule.is_active ? 'Ativa' : 'Inativa' }}
                            </button>
                            
                            <!-- Ver Detalhes -->
                            <Link 
                                :href="`/notifications/${rule.id}`"
                                class="text-blue-600 hover:text-blue-700 px-3 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                <span class="hidden sm:inline">Ver Detalhes</span>
                                <span class="sm:hidden">Detalhes</span>
                            </Link>
                            
                            <!-- Editar -->
                            <Link 
                                :href="`/notifications/${rule.id}/edit`"
                                class="text-gray-600 hover:text-gray-700 px-3 py-2 text-sm"
                                title="Editar"
                            >
                                <i class="fas fa-edit"></i>
                            </Link>
                            
                            <!-- Excluir -->
                            <button 
                                @click="confirmDelete(rule)"
                                class="text-red-600 hover:text-red-700 px-3 py-2 text-sm"
                                title="Excluir"
                            >
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Preview da Mensagem -->
                    <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                        <p class="text-sm text-gray-600 mb-2">Preview da mensagem:</p>
                        <p class="text-sm text-gray-800 line-clamp-3">{{ rule.message_template }}</p>
                    </div>
                </div>
            </div>
            
            <div v-else class="p-12 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bell text-gray-400 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Nenhuma regra criada</h3>
                <p class="text-gray-600 mb-4">Crie sua primeira regra de notificação automática</p>
                <Link 
                    href="/notifications/create"
                    class="bg-emerald-600 text-white px-4 py-2 rounded-lg hover:bg-emerald-700 transition-colors"
                >
                    <i class="fas fa-plus mr-2"></i>
                    Criar Primeira Regra
                </Link>
            </div>
        </div>

        <!-- Paginação -->
        <div v-if="rules.data && rules.data.length > 0 && rules.last_page > 1" class="mt-6">
            <div class="flex items-center justify-between">
                <p class="text-sm text-gray-700">
                    Mostrando {{ rules.from }} a {{ rules.to }} de {{ rules.total }} regras
                </p>
                <div class="flex space-x-1">
                    <Link 
                        v-for="page in paginationPages" 
                        :key="page"
                        :href="`/notifications?page=${page}`"
                        :class="page === rules.current_page ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'"
                        class="px-3 py-2 text-sm border rounded-md transition-colors"
                    >
                        {{ page }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Toast local removido: usar ToastContainer global no layout -->
    </DesktopLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import NotificationMonitoringDashboard from '@/Components/NotificationMonitoringDashboard.vue'
import { formatTimeAgoBrasilia } from '@/utils/timezone.js'

const props = defineProps({
    rules: {
        type: Object,
        default: () => ({ data: [], current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
    },
    stats: {
        type: Object,
        default: () => ({ 
            total_rules: 0, 
            active_rules: 0, 
            inactive_rules: 0,
            total_sent: 0, 
            sent_today: 0,
            failed_today: 0,
            hourly_average: 0,
            success_rate: 0 
        })
    },
    recentActivity: {
        type: Array,
        default: () => []
    }
})

const executing = ref(false)
const deleting = ref(false)
// Toast local removido: feedback via ToastContainer global
const currentTime = ref(new Date())

const page = usePage()

// Computed Properties
const paginationPages = computed(() => {
    const pages = []
    const currentPage = props.rules.current_page || 1
    const lastPage = props.rules.last_page || 1
    
    for (let i = Math.max(1, currentPage - 2); i <= Math.min(lastPage, currentPage + 2); i++) {
        pages.push(i)
    }
    return pages
})

const activePercentage = computed(() => {
    if (!props.stats.total_rules || props.stats.total_rules === 0) return 0
    return Math.round((props.stats.active_rules / props.stats.total_rules) * 100)
})

const nextExecution = computed(() => {
    const now = new Date()
    const nextHour = new Date(now.getFullYear(), now.getMonth(), now.getDate(), now.getHours() + 1, 0, 0)
    return nextHour.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
})

// Utility Functions
const formatNumber = (num) => {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M'
    } else if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K'
    }
    return num.toString()
}

const formatTime = (dateString) => {
    return formatTimeAgoBrasilia(dateString, { showFull: true })
}

const getActivityIcon = (type) => {
    const icons = {
        'sent': 'bg-green-100',
        'failed': 'bg-red-100',
        'created': 'bg-blue-100',
        'updated': 'bg-yellow-100',
        'deleted': 'bg-gray-100'
    }
    return icons[type] || 'bg-gray-100'
}

const getActivityIconClass = (type) => {
    const icons = {
        'sent': 'fas fa-paper-plane text-green-600',
        'failed': 'fas fa-exclamation-triangle text-red-600',
        'created': 'fas fa-plus text-blue-600',
        'updated': 'fas fa-edit text-yellow-600',
        'deleted': 'fas fa-trash text-gray-600'
    }
    return icons[type] || 'fas fa-info text-gray-600'
}

const getStatusBadge = (status) => {
    const badges = {
        'sent': 'bg-green-100 text-green-800',
        'delivered': 'bg-green-100 text-green-800',
        'failed': 'bg-red-100 text-red-800',
        'pending': 'bg-yellow-100 text-yellow-800',
        'read': 'bg-blue-100 text-blue-800'
    }
    return badges[status] || 'bg-gray-100 text-gray-800'
}

// Flash messages serão exibidas via ToastContainer global

const executeRules = async () => {
    executing.value = true
    try {
        await router.post('/notifications/execute-rules', {}, {
            onSuccess: (response) => {
                // feedback será via flash do backend e ToastContainer global
            },
            onError: () => {
                // feedback será via flash do backend e ToastContainer global
            }
        })
    } finally {
        executing.value = false
    }
}

const toggleRule = async (rule) => {
    try {
        await router.post(`/notifications/${rule.id}/toggle`, {}, {
            onSuccess: () => {
                rule.is_active = !rule.is_active
                // feedback será via flash do backend e ToastContainer global
            }
        })
    } catch (error) {
        console.error('Erro ao alterar status da regra:', error)
    }
}

// 🗑️ SISTEMA DE DELETE INDIVIDUAL
const confirmDelete = async (rule) => {
    if (!confirm(`⚠️ ATENÇÃO: Esta ação é irreversível!

Tem certeza que deseja apagar a regra "${rule.name}"?

Isso irá apagar:
• A regra de notificação
• Todo o histórico de mensagens relacionado

Digite "CONFIRMAR" se tem certeza:`)) {
        return;
    }

    deleting.value = true;
    
    try {
        const response = await fetch(`/notifications/rules/${rule.id}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        });

        const data = await response.json();

        if (data.success) {
            // feedback será via flash do backend e ToastContainer global
            
            // Recarregar a página após 1 segundo
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            // feedback será via flash do backend e ToastContainer global
        }
    } catch (error) {
        console.error('Erro ao apagar regra:', error);
        // feedback será via flash do backend e ToastContainer global
    } finally {
        deleting.value = false;
    }
};

// 🗑️ SISTEMA DE DELETE EM MASSA
const confirmDeleteAll = async () => {
    const totalRules = props.rules?.data?.length || 0;
    
    if (!confirm(`⚠️ PERIGO: Esta ação é IRREVERSÍVEL!

Você está prestes a apagar TODAS as ${totalRules} regras de notificação!

Isso irá apagar:
• Todas as ${totalRules} regras de notificação da sua equipe
• Todo o histórico de mensagens relacionado
• Todas as configurações automáticas

Esta ação NÃO PODE ser desfeita!

Digite "APAGAR TUDO" se tem certeza absoluta:`)) {
        return;
    }

    deleting.value = true;
    
    try {
        const response = await fetch('/notifications/rules', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        });

        const data = await response.json();

        if (data.success) {
            // feedback será via flash do backend e ToastContainer global
            
            // Recarregar a página após 1.5 segundos
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            // feedback será via flash do backend e ToastContainer global
        }
    } catch (error) {
        console.error('Erro ao apagar todas as regras:', error);
        // feedback será via flash do backend e ToastContainer global
    } finally {
        deleting.value = false;
    }
};
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    line-clamp: 2;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    line-clamp: 3;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>