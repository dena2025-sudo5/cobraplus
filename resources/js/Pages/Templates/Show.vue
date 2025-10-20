<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">{{ template?.name }}</h1>
                        <p v-if="template?.category" class="text-gray-600 mt-1">{{ template.category }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
                        <a :href="`/templates/${template?.id}/edit`"
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-edit mr-2"></i>Editar
                        </a>
                        <button @click="duplicateTemplate"
                                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-copy mr-2"></i>Duplicar
                        </button>
                    </div>
                </div>

                <!-- Badges de informação -->
                <div class="flex flex-wrap gap-2">
                    <span v-if="template?.is_default" 
                          class="px-3 py-1 text-sm font-medium bg-yellow-100 text-yellow-800 rounded-full">
                        Template Padrão
                    </span>
                    <span :class="getMessageTypeClass(template?.message_type)">
                        {{ getMessageTypeLabel(template?.message_type) }}
                    </span>
                    <span class="px-3 py-1 text-sm font-medium bg-blue-100 text-blue-800 rounded-full">
                        {{ template?.attempt_number }}ª tentativa
                    </span>
                    <span v-if="template?.campaign" 
                          class="px-3 py-1 text-sm font-medium bg-purple-100 text-purple-800 rounded-full">
                        {{ template.campaign.name }}
                    </span>
                </div>
            </div>

            <!-- Estatísticas do template -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-paper-plane text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Vezes Usado</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.times_used || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-percentage text-green-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Taxa de Sucesso</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.success_rate || 0 }}%</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <i class="fas fa-envelope text-yellow-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Total de Mensagens</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.total_messages || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-100 rounded-lg">
                            <i class="fas fa-clock text-purple-600"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-500">Last Used</p>
                            <p class="text-lg font-semibold text-gray-900">{{ stats?.last_used || 'Nunca' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Conteúdo do Template -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Conteúdo da Mensagem</h3>
                    
                    <div class="space-y-4">
                        <div v-if="template?.media_url" class="mb-4">
                            <p class="text-sm font-medium text-gray-700 mb-2">Mídia:</p>
                            <div class="p-3 bg-gray-50 rounded-lg border">
                                <div class="flex items-center">
                                    <i class="fas fa-link text-gray-400 mr-2"></i>
                                    <a :href="template.media_url" target="_blank" 
                                       class="text-blue-600 hover:underline text-sm break-all">
                                        {{ template.media_url }}
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-2">Template Original:</p>
                            <div class="p-4 bg-gray-50 rounded-lg border">
                                <p class="text-sm text-gray-800 whitespace-pre-wrap font-mono">{{ template?.message }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-2">Preview com Dados de Exemplo:</p>
                            <div class="p-4 bg-emerald-50 rounded-lg border border-emerald-200">
                                <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ previewMessage }}</p>
                            </div>
                            <p class="text-xs text-gray-500 mt-2">
                                *Preview usando dados de exemplo. Na prática, as variáveis serão substituídas pelos dados reais dos clientes.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Informações Técnicas -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Informações Técnicas</h3>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-500">ID do Template:</span>
                            <span class="font-medium">{{ template?.id }}</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Campanha vinculada:</span>
                            <span class="font-medium">
                                {{ template?.campaign?.name || 'Template independente' }}
                            </span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Tipo de mensagem:</span>
                            <span class="font-medium">{{ getMessageTypeLabel(template?.message_type) }}</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Número da tentativa:</span>
                            <span class="font-medium">{{ template?.attempt_number }}ª tentativa</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Template padrão:</span>
                            <span class="font-medium">{{ template?.is_default ? 'Sim' : 'Não' }}</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Criado em:</span>
                            <span class="font-medium">{{ formatDate(template?.created_at) }}</span>
                        </div>
                        
                        <div class="flex justify-between">
                            <span class="text-gray-500">Última modificação:</span>
                            <span class="font-medium">{{ formatDate(template?.updated_at) }}</span>
                        </div>

                        <div v-if="template?.tags" class="border-t pt-4">
                            <p class="text-gray-500 text-sm mb-2">Tags:</p>
                            <div class="flex flex-wrap gap-1">
                                <span v-for="tag in template.tags.split(',')" :key="tag.trim()"
                                      class="px-2 py-1 text-xs bg-gray-100 text-gray-700 rounded">
                                    {{ tag.trim() }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Variáveis Disponíveis -->
            <div class="mt-8 bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Variáveis Disponíveis</h3>
                <p class="text-gray-600 mb-4">Estas variáveis podem ser usadas no template e serão substituídas automaticamente:</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="(description, variable) in availableVariables" :key="variable"
                         class="p-3 border border-gray-200 rounded-lg">
                        <code class="text-emerald-600 font-mono text-sm font-semibold">{{ variable }}</code>
                        <p class="text-xs text-gray-600 mt-1">{{ description }}</p>
                        <p class="text-xs text-blue-600 mt-1">
                            <i class="fas fa-arrow-right mr-1"></i>
                            {{ getSampleValue(variable) }}
                        </p>
                    </div>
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
import { computed } from 'vue'

const props = defineProps({
    template: Object,
    stats: Object,
    company_name: String
})

const availableVariables = {
    '{{nome}}': 'Nome completo do cliente',
    '{{primeiro_nome}}': 'Primeiro nome do cliente',
    '{{empresa}}': 'Nome da empresa',
    '{{telefone}}': 'Telefone do cliente',
    '{{email}}': 'E-mail do cliente',
    '{{valor}}': 'Valor da mensalidade/cobrança',
    '{{vencimento}}': 'Data de vencimento',
    '{{dias_atraso}}': 'Dias em atraso',
    '{{descricao}}': 'Descrição da transação'
}

const sampleData = {
    '{{nome}}': 'João Silva',
    '{{primeiro_nome}}': 'João',
    '{{empresa}}': props.company_name || 'CobraPLus Demo',
    '{{telefone}}': '(11) 99999-9999',
    '{{email}}': 'joao@exemplo.com',
    '{{valor}}': 'R$ 150,00',
    '{{vencimento}}': '25/07/2025',
    '{{dias_atraso}}': '3',
    '{{descricao}}': 'Mensalidade do plano profissional'
}

const previewMessage = computed(() => {
    let message = template.value?.message || ''
    
    Object.keys(sampleData).forEach(variable => {
        message = message.replace(new RegExp(variable.replace(/[{}]/g, '\\$&'), 'g'), sampleData[variable])
    })
    
    return message
})

const getMessageTypeClass = (type) => {
    const classes = {
        'text': 'px-3 py-1 text-sm font-medium bg-green-100 text-green-800 rounded-full',
        'media': 'px-3 py-1 text-sm font-medium bg-purple-100 text-purple-800 rounded-full'
    }
    return classes[type] || 'px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getMessageTypeLabel = (type) => {
    const labels = { 'text': 'Apenas Texto', 'media': 'Com Mídia' }
    return labels[type] || type
}

const getSampleValue = (variable) => {
    return sampleData[variable] || 'Exemplo'
}

const duplicateTemplate = () => {
    if (confirm(`Duplicar o template "${template.value.name}"?`)) {
        router.post(`/templates/${template.value.id}/duplicate`)
    }
}

const formatDate = (dateString) => {
    if (!dateString) return '-'
    return new Date(dateString).toLocaleString('pt-BR')
}
</script>