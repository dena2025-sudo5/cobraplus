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
                        <h1 class="text-2xl font-bold text-gray-900">Performance Detalhada</h1>
                        <p class="text-gray-600 mt-1">Análise completa da performance de cada campanha e template</p>
                    </div>
                </div>
            </div>

            <!-- Performance por Campanha -->
            <div class="bg-white rounded-lg shadow mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Performance por Campanha</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Campanha
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Tipo
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Execuções
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Taxa Sucesso
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Taxa Falha
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Total Mensagens
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Templates
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="campaign in campaigns" :key="campaign.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">{{ campaign.name }}</div>
                                        <div class="text-sm text-gray-500">ID: {{ campaign.id }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getCampaignTypeClass(campaign.type)">
                                        {{ getCampaignTypeLabel(campaign.type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div>
                                        <div>✅ {{ campaign.successful_executions }}</div>
                                        <div class="text-red-600">❌ {{ campaign.failed_executions }}</div>
                                        <div class="text-gray-500">📊 {{ campaign.executions_count }} total</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div :class="getSuccessRateClass(campaign.success_rate)" 
                                         class="px-2 py-1 rounded-full text-xs font-medium text-center">
                                        {{ campaign.success_rate }}%
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div :class="getFailureRateClass(campaign.failure_rate)" 
                                         class="px-2 py-1 rounded-full text-xs font-medium text-center">
                                        {{ campaign.failure_rate }}%
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <div>📤 {{ campaign.total_messages }}</div>
                                        <div class="text-green-600">✅ {{ campaign.successful_messages }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ campaign.templates?.length || 0 }} templates
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Templates -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Top 10 Templates Mais Eficazes</h3>
                    <p class="text-sm text-gray-600 mt-1">Templates ordenados por taxa de sucesso</p>
                </div>
                <div class="divide-y divide-gray-200">
                    <div v-for="(template, index) in top_templates" :key="template.id"
                         class="px-6 py-4 hover:bg-gray-50">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start gap-4">
                                <div class="flex-shrink-0">
                                    <div :class="getRankingClass(index)" 
                                         class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold">
                                        {{ index + 1 }}
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-3 mb-2">
                                        <h4 class="text-base font-medium text-gray-900">{{ template.name }}</h4>
                                        <span :class="getMessageTypeClass(template.message_type)">
                                            {{ getMessageTypeLabel(template.message_type) }}
                                        </span>
                                        <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                            {{ template.attempt_number }}ª tentativa
                                        </span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="bg-gray-50 rounded-md p-3 max-w-2xl">
                                            <p class="text-sm text-gray-800 line-clamp-2">{{ template.message }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-4 text-sm text-gray-500">
                                        <span v-if="template.campaign">
                                            <i class="fas fa-bullhorn mr-1"></i>
                                            {{ template.campaign.name }}
                                        </span>
                                        <span>
                                            <i class="fas fa-paper-plane mr-1"></i>
                                            Usado {{ template.usage_count }} vezes
                                        </span>
                                        <span>
                                            <i class="fas fa-category mr-1"></i>
                                            {{ template.category || 'Geral' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right ml-4">
                                <div :class="getSuccessRateClass(template.success_rate)" 
                                     class="px-3 py-1 rounded-full text-sm font-medium mb-2">
                                    {{ template.success_rate }}% sucesso
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ template.usage_count }} mensagens
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="(!top_templates || top_templates.length === 0)" class="p-12 text-center text-gray-500">
                    <i class="fas fa-chart-line text-4xl mb-4"></i>
                    <h3 class="text-lg font-medium mb-2">Nenhum template com dados ainda</h3>
                    <p>Os templates aparecerão aqui conforme forem sendo utilizados nas campanhas.</p>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

defineProps({
    campaigns: Array,
    top_templates: Array
})

const getCampaignTypeLabel = (type) => {
    const labels = {
        'cobranca': 'Cobrança',
        'marketing': 'Marketing', 
        'lembrete': 'Lembrete',
        'follow_up': 'Follow-up'
    }
    return labels[type] || type
}

const getCampaignTypeClass = (type) => {
    const classes = {
        'cobranca': 'px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full',
        'marketing': 'px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full',
        'lembrete': 'px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full',
        'follow_up': 'px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full'
    }
    return classes[type] || 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getSuccessRateClass = (rate) => {
    if (rate >= 80) return 'bg-green-100 text-green-800'
    if (rate >= 60) return 'bg-yellow-100 text-yellow-800'
    return 'bg-red-100 text-red-800'
}

const getFailureRateClass = (rate) => {
    if (rate <= 10) return 'bg-green-100 text-green-800'
    if (rate <= 30) return 'bg-yellow-100 text-yellow-800'
    return 'bg-red-100 text-red-800'
}

const getRankingClass = (index) => {
    if (index === 0) return 'bg-yellow-500 text-white'  // 1º lugar
    if (index === 1) return 'bg-gray-400 text-white'   // 2º lugar  
    if (index === 2) return 'bg-yellow-600 text-white' // 3º lugar
    return 'bg-gray-200 text-gray-700'
}

const getMessageTypeClass = (type) => {
    const classes = {
        'text': 'px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full',
        'media': 'px-2 py-1 text-xs font-medium bg-purple-100 text-purple-800 rounded-full'
    }
    return classes[type] || 'px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full'
}

const getMessageTypeLabel = (type) => {
    const labels = { 'text': 'Texto', 'media': 'Mídia' }
    return labels[type] || type
}
</script>

<style>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>