<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header com estatísticas -->
            <div class="mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">Campanhas WhatsApp</h1>
                    <a href="/campaigns/create" 
                       class="mt-4 sm:mt-0 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Nova Campanha
                    </a>
                </div>

                <!-- Cards de estatísticas -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <i class="fas fa-bullhorn text-blue-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Total de Campanhas</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.total_campaigns || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-green-100 rounded-lg">
                                <i class="fas fa-play text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Campanhas Ativas</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.active_campaigns || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-purple-100 rounded-lg">
                                <i class="fas fa-rocket text-purple-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Execuções</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.total_executions || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-indigo-100 rounded-lg">
                                <i class="fab fa-whatsapp text-indigo-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Mensagens Enviadas</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.messages_sent || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-emerald-100 rounded-lg">
                                <i class="fas fa-chart-line text-emerald-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Taxa de Sucesso</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.success_rate || 0 }}%</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Abas de navegação -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8 px-6" aria-label="Tabs">
                        <button @click="activeTab = 'executions'"
                                :class="[
                                    activeTab === 'executions' 
                                        ? 'border-emerald-500 text-emerald-600' 
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                    'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm'
                                ]">
                            <i class="fas fa-paper-plane mr-2"></i>Envios em Massa
                            <span class="ml-2 bg-emerald-100 text-emerald-800 py-1 px-2 rounded-full text-xs font-medium">
                                {{ stats?.total_executions || 0 }}
                            </span>
                        </button>
                        
                        <button @click="activeTab = 'campaigns'"
                                :class="[
                                    activeTab === 'campaigns' 
                                        ? 'border-emerald-500 text-emerald-600' 
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                    'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm'
                                ]">
                            <i class="fas fa-bullhorn mr-2"></i>Campanhas Automatizadas
                            <span class="ml-2 bg-gray-100 text-gray-800 py-1 px-2 rounded-full text-xs font-medium">
                                {{ stats?.total_campaigns || 0 }}
                            </span>
                        </button>
                    </nav>
                </div>

                <!-- Conteúdo da aba Execuções em Massa -->
                <div v-if="activeTab === 'executions'">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center">
                            <div>
                                <h2 class="text-lg font-medium text-gray-900">Execuções em Massa WhatsApp</h2>
                                <p class="text-sm text-gray-600 mt-1">Campanhas enviadas através do sistema de envio em massa</p>
                            </div>
                            <!-- 🗑️ BOTÃO APAGAR TODAS AS CAMPANHAS -->
                            <button 
                                v-if="executions?.data?.length > 0"
                                @click="showDeleteAllModal = true"
                                class="mt-3 sm:mt-0 inline-flex items-center px-3 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-md transition-colors">
                                <i class="fas fa-trash mr-2"></i>Apagar Todas
                            </button>
                        </div>
                    </div>

                    <div v-if="executions?.data?.length > 0" class="divide-y divide-gray-200">
                        <div v-for="execution in executions.data" :key="execution.id" 
                             class="p-6 hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center">
                                <div class="flex-1">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900">
                                                <i class="fas fa-paper-plane text-emerald-600 mr-2"></i>
                                                Envio em Massa #{{ execution.id }}
                                            </h3>
                                            <p class="text-gray-600 mt-1">
                                                <strong>Tipo:</strong> 
                                                <span v-if="execution.message_type === 'text'" class="text-blue-600">
                                                    <i class="fas fa-comment mr-1"></i>Mensagem de Texto
                                                </span>
                                                <span v-else-if="execution.message_type === 'image'" class="text-green-600">
                                                    <i class="fas fa-image mr-1"></i>Imagem
                                                </span>
                                                <span v-else-if="execution.message_type === 'document'" class="text-purple-600">
                                                    <i class="fas fa-file-pdf mr-1"></i>Documento
                                                </span>
                                            </p>
                                            
                                            <div class="flex flex-wrap gap-2 mt-3">
                                                <span :class="getExecutionStatusBadgeClass(execution.status)">
                                                    {{ getExecutionStatusLabel(execution.status) }}
                                                </span>
                                                <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    {{ formatDate(execution.created_at) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                                        <div class="text-sm">
                                            <span class="text-gray-500">Enviadas:</span>
                                            <span class="font-medium ml-1 text-green-600">{{ execution.messages_sent || 0 }}</span>
                                        </div>
                                        <div class="text-sm">
                                            <span class="text-gray-500">Falharam:</span>
                                            <span class="font-medium ml-1 text-red-600">{{ execution.messages_failed || 0 }}</span>
                                        </div>
                                        <div class="text-sm">
                                            <span class="text-gray-500">Progresso:</span>
                                            <span class="font-medium ml-1">{{ execution.progress_percentage || 0 }}%</span>
                                        </div>
                                        <div class="text-sm">
                                            <span class="text-gray-500">Total:</span>
                                            <span class="font-medium ml-1">{{ (execution.messages_sent || 0) + (execution.messages_failed || 0) }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Ações -->
                                <div class="flex flex-col sm:flex-row gap-2 mt-4 lg:mt-0 lg:ml-6">
                                    <a :href="`/campaigns/executions/${execution.id}/status`" 
                                       class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                        <i class="fas fa-chart-line mr-2"></i>Ver Detalhes
                                    </a>
                                    <button @click="confirmResendExecution(execution)"
                                            class="inline-flex items-center px-3 py-2 border border-emerald-300 shadow-sm text-sm leading-4 font-medium rounded-md text-emerald-700 bg-white hover:bg-emerald-50">
                                        <i class="fas fa-redo mr-2"></i>Reenviar
                                    </button>
                                    <!-- 🗑️ BOTÃO APAGAR INDIVIDUAL -->
                                    <button @click="confirmDeleteExecution(execution)"
                                            class="inline-flex items-center px-3 py-2 border border-red-300 shadow-sm text-sm leading-4 font-medium rounded-md text-red-700 bg-white hover:bg-red-50">
                                        <i class="fas fa-trash mr-2"></i>Apagar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-12 text-center">
                        <i class="fas fa-paper-plane text-gray-400 text-4xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma execução encontrada</h3>
                        <p class="text-gray-500 mb-6">Crie sua primeira campanha de envio em massa via WhatsApp</p>
                        <a href="/campaigns/bulk/create" 
                           class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors">
                            <i class="fas fa-plus mr-2"></i>Criar Envio em Massa
                        </a>
                    </div>

                    <!-- Paginação das execuções -->
                    <div v-if="executions?.links" class="px-6 py-4 border-t border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-700">
                                Mostrando {{ executions.from || 0 }} até {{ executions.to || 0 }} de {{ executions.total || 0 }} execuções
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conteúdo da aba Campanhas Automatizadas -->
                <div v-if="activeTab === 'campaigns'">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                            <div>
                                <h2 class="text-lg font-medium text-gray-900">Campanhas Automatizadas</h2>
                                <p class="text-sm text-gray-600 mt-1">Campanhas de cobrança automática baseadas em triggers</p>
                            </div>
                            <!-- 🗑️ BOTÃO APAGAR TODAS AS CAMPANHAS AUTOMATIZADAS -->
                            <button 
                                v-if="campaigns?.data?.length > 0"
                                @click="showDeleteAllCampaignsModal = true"
                                class="inline-flex items-center px-3 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-md transition-colors">
                                <i class="fas fa-trash mr-2"></i>Apagar Todas
                            </button>
                        </div>

                        <!-- Filtros -->
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button
                                @click="filterStatus = ''; filterCampaigns()"
                                :class="[
                                    !filterStatus ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                    'px-4 py-2 rounded-full text-sm font-medium transition-colors'
                                ]">
                                Todas
                            </button>
                            <button
                                @click="filterStatus = 'ativa'; filterCampaigns()"
                                :class="[
                                    filterStatus === 'ativa' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                    'px-4 py-2 rounded-full text-sm font-medium transition-colors'
                                ]">
                                Ativas
                            </button>
                            <button
                                @click="filterStatus = 'inativa'; filterCampaigns()"
                                :class="[
                                    filterStatus === 'inativa' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                    'px-4 py-2 rounded-full text-sm font-medium transition-colors'
                                ]">
                                Inativas
                            </button>
                            <div class="border-l border-gray-300 mx-2"></div>
                            <button
                                @click="filterType = 'cobranca'; filterCampaigns()"
                                :class="[
                                    filterType === 'cobranca' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                    'px-4 py-2 rounded-full text-sm font-medium transition-colors'
                                ]">
                                Cobrança
                            </button>
                            <button
                                @click="filterType = 'lembrete'; filterCampaigns()"
                                :class="[
                                    filterType === 'lembrete' ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                    'px-4 py-2 rounded-full text-sm font-medium transition-colors'
                                ]">
                                Lembrete
                            </button>
                            <button
                                v-if="filterStatus || filterType"
                                @click="resetFilters()"
                                class="px-3 py-2 rounded-full text-sm font-medium bg-red-100 text-red-700 hover:bg-red-200 transition-colors">
                                <i class="fas fa-times mr-1"></i>Limpar
                            </button>
                        </div>
                    </div>

                <div v-if="campaigns?.data?.length > 0" class="divide-y divide-gray-200">
                    <div v-for="campaign in campaigns.data" :key="campaign.id" 
                         class="p-6 hover:bg-gray-50 transition-colors">
                        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center">
                            <div class="flex-1">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">{{ campaign.name }}</h3>
                                        <p v-if="campaign.description" class="text-gray-600 mt-1">{{ campaign.description }}</p>
                                        
                                        <div class="flex flex-wrap gap-2 mt-3">
                                            <span :class="getStatusBadgeClass(campaign.status)">
                                                {{ getStatusLabel(campaign.status) }}
                                            </span>
                                            <span :class="getTypeBadgeClass(campaign.type)">
                                                {{ getTypeLabel(campaign.type) }}
                                            </span>
                                            <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                                                {{ getTriggerLabel(campaign.trigger_type) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                                    <div class="text-sm">
                                        <span class="text-gray-500">Templates:</span>
                                        <span class="font-medium ml-1">{{ campaign.templates_count || 0 }}</span>
                                    </div>
                                    <div class="text-sm">
                                        <span class="text-gray-500">Execuções:</span>
                                        <span class="font-medium ml-1">{{ campaign.executions_count || 0 }}</span>
                                    </div>
                                    <div class="text-sm">
                                        <span class="text-gray-500">Max Tentativas:</span>
                                        <span class="font-medium ml-1">{{ campaign.max_attempts }}</span>
                                    </div>
                                    <div class="text-sm">
                                        <span class="text-gray-500">Intervalo:</span>
                                        <span class="font-medium ml-1">{{ campaign.interval_hours }}h</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Ações -->
                            <div class="flex flex-col sm:flex-row gap-2 mt-4 lg:mt-0 lg:ml-6">
                                <a :href="`/campaigns/${campaign.id}/edit`"
                                   class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                    <i class="fas fa-edit mr-2"></i>Editar
                                </a>
                                <button 
                                    v-if="campaign.status === 'ativa'" 
                                    @click="toggleCampaignStatus(campaign, false)"
                                    class="inline-flex items-center px-3 py-2 border border-orange-300 shadow-sm text-sm leading-4 font-medium rounded-md text-orange-700 bg-white hover:bg-orange-50">
                                    <i class="fas fa-pause mr-2"></i>Desativar
                                </button>
                                <button 
                                    v-else 
                                    @click="toggleCampaignStatus(campaign, true)"
                                    class="inline-flex items-center px-3 py-2 border border-green-300 shadow-sm text-sm leading-4 font-medium rounded-md text-green-700 bg-white hover:bg-green-50">
                                    <i class="fas fa-play mr-2"></i>Ativar
                                </button>
                                <!-- 🗑️ BOTÃO APAGAR CAMPANHA INDIVIDUAL -->
                                <button @click="confirmDeleteCampaign(campaign)"
                                        class="inline-flex items-center px-3 py-2 border border-red-300 shadow-sm text-sm leading-4 font-medium rounded-md text-red-700 bg-white hover:bg-red-50">
                                    <i class="fas fa-trash mr-2"></i>Apagar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="p-12 text-center">
                    <i class="fas fa-bullhorn text-gray-400 text-4xl mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma campanha encontrada</h3>
                    <p class="text-gray-500 mb-6">Crie sua primeira campanha de cobrança automática via WhatsApp</p>
                    <a href="/campaigns/create" 
                       class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Criar primeira campanha
                    </a>
                </div>

                <!-- Paginação -->
                <div v-if="campaigns?.links" class="px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Mostrando {{ campaigns.from || 0 }} até {{ campaigns.to || 0 }} de {{ campaigns.total || 0 }} resultados
                        </div>
                        <div class="flex space-x-1">
                            <template v-for="link in campaigns.links" :key="link.label">
                                <button v-if="link.url"
                                        @click="router.get(link.url)"
                                        :class="[
                                            'px-3 py-2 text-sm rounded-md',
                                            link.active 
                                                ? 'bg-emerald-600 text-white' 
                                                : 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-300'
                                        ]"
                                        v-html="link.label">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                </div> <!-- 🔧 FECHAR ABA CAMPANHAS AUTOMATIZADAS -->
            </div> <!-- 🔧 FECHAR CONTAINER PRINCIPAL DAS ABAS -->
        </div>

        <!-- 🗑️ MODAL DELETE EXECUÇÃO INDIVIDUAL -->
        <div v-if="showDeleteExecutionModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mt-5">Apagar Execução</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">
                            Tem certeza que deseja apagar a execução <strong>#{{ executionToDelete?.id }}</strong>?
                            <br><br>Esta ação não poderá ser desfeita e todos os dados relacionados serão removidos permanentemente.
                        </p>
                    </div>
                    <div class="flex gap-3 px-4 py-3">
                        <button @click="showDeleteExecutionModal = false"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-900 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-300">
                            Cancelar
                        </button>
                        <button @click="deleteExecution"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-50">
                            <span v-if="isDeleting">
                                <i class="fas fa-spinner fa-spin mr-2"></i>Apagando...
                            </span>
                            <span v-else>
                                <i class="fas fa-trash mr-2"></i>Apagar
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔁 MODAL REENVIAR EXECUÇÃO -->
        <div v-if="showResendModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-16 mx-auto p-5 border w-full max-w-xl shadow-lg rounded-md bg-white">
                <div class="mt-2">
                    <h3 class="text-lg font-medium text-gray-900">Reenviar Execução #{{ executionToResend?.id }}</h3>
                    <p class="text-sm text-gray-500 mt-1">Crie uma nova execução baseada nesta, selecionando o escopo do reenvio.</p>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Escopo do Reenvio</label>
                            <select v-model="resendForm.scope" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="failed">Apenas falhas</option>
                                <option value="pending">Apenas pendentes</option>
                                <option value="all">Todos os contatos</option>
                            </select>
                        </div>

                        <div class="flex items-center">
                            <input id="dedupPhone" type="checkbox" v-model="resendForm.deduplicate_phone" class="h-4 w-4 text-emerald-600 border-gray-300 rounded" />
                            <label for="dedupPhone" class="ml-2 text-sm text-gray-700">Evitar duplicados por telefone</label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex items-center">
                                <input id="sendNow" type="checkbox" v-model="resendForm.send_immediately" class="h-4 w-4 text-emerald-600 border-gray-300 rounded" />
                                <label for="sendNow" class="ml-2 text-sm text-gray-700">Enviar imediatamente</label>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Agendar para</label>
                                <input type="datetime-local" v-model="resendForm.scheduled_at" :disabled="resendForm.send_immediately" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" />
                                <p class="text-xs text-gray-500 mt-1">Defina data/hora quando não enviar imediatamente.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <button @click="closeResendModal" class="px-4 py-2 bg-white text-gray-700 hover:bg-gray-50 rounded-md border">Cancelar</button>
                        <button @click="performResend" :disabled="isResending" class="px-4 py-2 bg-emerald-600 text-white hover:bg-emerald-700 rounded-md">
                            <i class="fas fa-paper-plane mr-2"></i>{{ isResending ? 'Processando...' : 'Criar Reenvio' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🗑️ MODAL DELETE TODAS AS EXECUÇÕES -->
        <div v-if="showDeleteAllModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mt-5">Apagar Todas as Execuções</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">
                            Tem certeza que deseja apagar <strong>TODAS</strong> as execuções de campanhas?
                            <br><br><strong class="text-red-600">ATENÇÃO:</strong> Esta ação é irreversível e apagará permanentemente todas as execuções e seus dados relacionados.
                        </p>
                    </div>
                    <div class="flex gap-3 px-4 py-3">
                        <button @click="showDeleteAllModal = false"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-900 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-300">
                            Cancelar
                        </button>
                        <button @click="deleteAllExecutions"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-50">
                            <span v-if="isDeleting">
                                <i class="fas fa-spinner fa-spin mr-2"></i>Apagando...
                            </span>
                            <span v-else>
                                <i class="fas fa-trash mr-2"></i>Apagar Todas
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🗑️ MODAL DELETE CAMPANHA INDIVIDUAL -->
        <div v-if="showDeleteCampaignModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mt-5">Apagar Campanha Automatizada</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">
                            Tem certeza que deseja apagar a campanha <strong>"{{ campaignToDelete?.name }}"</strong>?
                            <br><br>Esta ação irá apagar:
                            <br>• A campanha automatizada
                            <br>• Todos os templates relacionados  
                            <br>• Todo o histórico de execuções
                            <br><br><strong class="text-red-600">Esta ação não pode ser desfeita!</strong>
                        </p>
                    </div>
                    <div class="flex gap-3 px-4 py-3">
                        <button @click="showDeleteCampaignModal = false"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-900 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-300">
                            Cancelar
                        </button>
                        <button @click="deleteCampaign"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-50">
                            <span v-if="isDeleting">
                                <i class="fas fa-spinner fa-spin mr-2"></i>Apagando...
                            </span>
                            <span v-else>
                                <i class="fas fa-trash mr-2"></i>Apagar
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🗑️ MODAL DELETE TODAS AS CAMPANHAS AUTOMATIZADAS -->
        <div v-if="showDeleteAllCampaignsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mt-5">Apagar Todas as Campanhas</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">
                            <strong class="text-red-600">⚠️ PERIGO EXTREMO!</strong>
                            <br><br>Você está prestes a apagar <strong>TODAS as {{ campaigns?.data?.length || 0 }} campanhas automatizadas</strong> da sua equipe!
                            <br><br>Esta ação irá apagar permanentemente:
                            <br>• Todas as campanhas automatizadas
                            <br>• Todos os templates e configurações
                            <br>• Todo o histórico de execuções
                            <br>• Todas as automações configuradas
                            <br><br><strong class="text-red-600">ESTA AÇÃO É IRREVERSÍVEL!</strong>
                        </p>
                    </div>
                    <div class="flex gap-3 px-4 py-3">
                        <button @click="showDeleteAllCampaignsModal = false"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-900 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-300">
                            Cancelar
                        </button>
                        <button @click="deleteAllCampaigns"
                                :disabled="isDeleting"
                                class="flex-1 px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-50">
                            <span v-if="isDeleting">
                                <i class="fas fa-spinner fa-spin mr-2"></i>Apagando...
                            </span>
                            <span v-else>
                                <i class="fas fa-trash mr-2"></i>APAGAR TODAS
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🔔 TOAST PERSONALIZADO -->
        <div v-if="toast.show" 
             :class="['fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg transition-all duration-300 transform z-50',
                      toast.type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white']">
            <div class="flex items-center">
                <i :class="toast.type === 'success' ? 'fas fa-check-circle mr-2' : 'fas fa-exclamation-circle mr-2'"></i>
                {{ toast.message }}
            </div>
        </div>

        <!-- Toast de notificação (flash messages) -->
        <div v-show="$page.props.flash?.success" 
             data-flash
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
import { ref } from 'vue'

// 🔧 ESTADO DAS ABAS
const activeTab = ref('executions') // Começar na aba de execuções

// 🔍 ESTADOS DOS FILTROS
const filterStatus = ref('')
const filterType = ref('')

// 🗑️ ESTADOS DOS MODAIS DE DELETE (EXECUÇÕES)
const showDeleteAllModal = ref(false)
const showDeleteExecutionModal = ref(false)
const executionToDelete = ref(null)

// 🗑️ ESTADOS DOS MODAIS DE DELETE (CAMPANHAS AUTOMATIZADAS)
const showDeleteCampaignModal = ref(false)
const showDeleteAllCampaignsModal = ref(false)
const campaignToDelete = ref(null)

const isDeleting = ref(false)
const toast = ref({ show: false, message: '', type: 'success' })

// 🔁 ESTADOS DO MODAL DE REENVIO
const showResendModal = ref(false)
const executionToResend = ref(null)
const isResending = ref(false)
const resendForm = ref({
    scope: 'failed',
    deduplicate_phone: true,
    send_immediately: true,
    scheduled_at: ''
})

defineProps({
    campaigns: Object,
    executions: Object, // 🔧 ADICIONAR EXECUÇÕES
    stats: Object
})

const getStatusBadgeClass = (status) => {
    const classes = {
        'ativa': 'px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full',
        'inativa': 'px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full',
        'pausada': 'px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full'
    }
    return classes[status] || 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getStatusLabel = (status) => {
    const labels = {
        'ativa': 'Ativa',
        'inativa': 'Inativa',
        'pausada': 'Pausada'
    }
    return labels[status] || status
}

const getTypeBadgeClass = (type) => {
    const classes = {
        'cobranca': 'px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full',
        'marketing': 'px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full',
        'lembrete': 'px-2 py-1 text-xs font-medium bg-orange-100 text-orange-800 rounded-full',
        'follow_up': 'px-2 py-1 text-xs font-medium bg-purple-100 text-purple-800 rounded-full'
    }
    return classes[type] || 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getTypeLabel = (type) => {
    const labels = {
        'cobranca': 'Cobrança',
        'marketing': 'Marketing',
        'lembrete': 'Lembrete',
        'follow_up': 'Follow-up'
    }
    return labels[type] || type
}

const getTriggerLabel = (trigger) => {
    const labels = {
        'manual': 'Manual',
        'vencimento': 'Vencimento',
        'atraso': 'Atraso',
        'agendado': 'Agendado'
    }
    return labels[trigger] || trigger
}

const executeCampaign = (campaign) => {
    if (confirm('Tem certeza que deseja executar esta campanha agora?')) {
        router.post(`/campaigns/${campaign.id}/execute`, {
            send_immediately: true
        })
    }
}

// 🔧 FUNÇÕES PARA EXECUÇÕES EM MASSA
const getExecutionStatusBadgeClass = (status) => {
    const classes = {
        'aguardando': 'px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full',
        'executando': 'px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full',
        'concluida': 'px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full',
        'falhou': 'px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full'
    }
    return classes[status] || 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getExecutionStatusLabel = (status) => {
    const labels = {
        'aguardando': 'Aguardando',
        'executando': 'Executando...',
        'concluida': 'Concluída',
        'falhou': 'Falhou'
    }
    return labels[status] || status
}

const formatDate = (dateString) => {
    if (!dateString) return 'N/A'
    try {
        const date = new Date(dateString)
        return date.toLocaleDateString('pt-BR') + ' às ' + date.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
    } catch (e) {
        return dateString
    }
}

// 🗑️ FUNÇÕES PARA APAGAR EXECUÇÕES
const confirmDeleteExecution = (execution) => {
    executionToDelete.value = execution
    showDeleteExecutionModal.value = true
}

const deleteExecution = async () => {
    if (!executionToDelete.value) return
    
    isDeleting.value = true
    
    try {
        const response = await fetch(`/campaigns/executions/${executionToDelete.value.id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Content-Type': 'application/json'
            }
        })
        
        const data = await response.json()
        
        if (data.success) {
            showToast('Execução apagada com sucesso!', 'success')
            // Recarregar página para atualizar lista
            setTimeout(() => {
                router.reload()
            }, 1000)
        } else {
            showToast(data.message || 'Erro ao apagar execução', 'error')
        }
    } catch (error) {
        console.error('Erro ao deletar execução:', error)
        showToast('Erro ao apagar execução', 'error')
    } finally {
        isDeleting.value = false
        showDeleteExecutionModal.value = false
        executionToDelete.value = null
    }
}

const deleteAllExecutions = async () => {
    isDeleting.value = true
    
    try {
        const response = await fetch('/campaigns/executions', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Content-Type': 'application/json'
            }
        })
        
        const data = await response.json()
        
        if (data.success) {
            showToast(data.message, 'success')
            // Recarregar página para atualizar lista
            setTimeout(() => {
                router.reload()
            }, 1000)
        } else {
            showToast(data.message || 'Erro ao apagar execuções', 'error')
        }
    } catch (error) {
        console.error('Erro ao deletar todas as execuções:', error)
        showToast('Erro ao apagar execuções', 'error')
    } finally {
        isDeleting.value = false
        showDeleteAllModal.value = false
    }
}

// 🗑️ FUNÇÕES PARA APAGAR CAMPANHAS AUTOMATIZADAS
const confirmDeleteCampaign = (campaign) => {
    campaignToDelete.value = campaign
    showDeleteCampaignModal.value = true
}

const deleteCampaign = async () => {
    if (!campaignToDelete.value) return
    
    isDeleting.value = true
    
    try {
        const response = await fetch(`/campaigns/${campaignToDelete.value.id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Content-Type': 'application/json'
            }
        })
        
        const data = await response.json()
        
        if (data.success) {
            showToast('Campanha automatizada apagada com sucesso!', 'success')
            // Recarregar página para atualizar lista
            setTimeout(() => {
                router.reload()
            }, 1000)
        } else {
            showToast(data.message || 'Erro ao apagar campanha', 'error')
        }
    } catch (error) {
        console.error('Erro ao deletar campanha:', error)
        showToast('Erro ao apagar campanha', 'error')
    } finally {
        isDeleting.value = false
        showDeleteCampaignModal.value = false
        campaignToDelete.value = null
    }
}

const deleteAllCampaigns = async () => {
    isDeleting.value = true
    
    try {
        const response = await fetch('/campaigns/all-campaigns', {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Content-Type': 'application/json'
            }
        })
        
        const data = await response.json()
        
        if (data.success) {
            showToast(data.message, 'success')
            // Recarregar página para atualizar lista
            setTimeout(() => {
                router.reload()
            }, 1000)
        } else {
            showToast(data.message || 'Erro ao apagar campanhas', 'error')
        }
    } catch (error) {
        console.error('Erro ao deletar todas as campanhas:', error)
        showToast('Erro ao apagar campanhas', 'error')
    } finally {
        isDeleting.value = false
        showDeleteAllCampaignsModal.value = false
    }
}

import { useToast } from '@/Composables/useToast'
const { addToast } = useToast()

const showToast = (message, type = 'success') => {
    addToast(message, type)
}

// Auto-hide toast flash messages
// Flash será tratado pelo ToastContainer global no layout

// 🔁 REENVIO: Abrir modal
const confirmResendExecution = (execution) => {
    executionToResend.value = execution
    const failedCount = execution.messages_failed || 0
    resendForm.value.scope = failedCount > 0 ? 'failed' : 'all'
    resendForm.value.send_immediately = true
    resendForm.value.scheduled_at = ''
    showResendModal.value = true
}

// 🔁 REENVIO: Fechar modal
const closeResendModal = () => {
    showResendModal.value = false
    executionToResend.value = null
}

// 🔁 REENVIO: Executar chamada ao endpoint
const performResend = async () => {
    if (!executionToResend.value) return

    if (!resendForm.value.send_immediately && !resendForm.value.scheduled_at) {
        showToast('Defina a data/hora ou marque Enviar imediatamente', 'error')
        return
    }

    isResending.value = true
    try {
        const payload = {
            scope: resendForm.value.scope,
            deduplicate_phone: !!resendForm.value.deduplicate_phone,
            send_immediately: !!resendForm.value.send_immediately,
            scheduled_at: resendForm.value.send_immediately ? null : resendForm.value.scheduled_at
        }

        const response = await fetch(`/campaigns/executions/${executionToResend.value.id}/resend`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })

        const data = await response.json()
        if (data.success) {
            showToast(data.message || 'Reenvio criado com sucesso!', 'success')
            const newId = data.new_execution_id || data.execution_id || data.id
            if (newId) {
                setTimeout(() => {
                    router.visit(`/campaigns/executions/${newId}/status`)
                }, 800)
            } else {
                setTimeout(() => router.reload(), 800)
            }
        } else {
            showToast(data.message || 'Erro ao criar reenvio', 'error')
        }
    } catch (error) {
        console.error('Erro ao reenviar execução:', error)
        showToast('Erro ao criar reenvio', 'error')
    } finally {
        isResending.value = false
        closeResendModal()
    }
}

// 🔍 FILTROS DE CAMPANHAS
const filterCampaigns = () => {
    router.get('/campaigns', {
        status: filterStatus.value,
        type: filterType.value
    }, {
        preserveState: true,
        replace: true
    })
}

const resetFilters = () => {
    filterStatus.value = ''
    filterType.value = ''
    filterCampaigns()
}

// ⚡ ATIVAR/DESATIVAR CAMPANHA
const toggleCampaignStatus = async (campaign, activate) => {
    try {
        const endpoint = activate ? `/campaigns/${campaign.id}/activate` : `/campaigns/${campaign.id}/deactivate`
        
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Content-Type': 'application/json'
            }
        })
        
        const data = await response.json()
        
        if (data.success) {
            showToast(data.message || `Campanha ${activate ? 'ativada' : 'desativada'} com sucesso!`, 'success')
            router.reload({ only: ['campaigns', 'stats'] })
        } else {
            showToast(data.message || 'Erro ao atualizar status da campanha', 'error')
        }
    } catch (error) {
        console.error('Erro ao alterar status da campanha:', error)
        showToast('Erro ao alterar status da campanha', 'error')
    }
}
</script>