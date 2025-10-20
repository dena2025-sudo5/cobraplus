<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center gap-4 mb-4">
                    <a href="/campaigns" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Status da Execução</h1>
                        <p class="text-gray-600 mt-1">{{ execution.campaign_name || 'Campanha em Massa' }}</p>
                    </div>
                </div>
            </div>

            <!-- Status da Execução -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-gray-900">{{ stats.total }}</div>
                        <div class="text-sm text-gray-500">Total de Contatos</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-green-600">{{ stats.sent }}</div>
                        <div class="text-sm text-gray-500">Enviadas</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-red-600">{{ stats.failed }}</div>
                        <div class="text-sm text-gray-500">Falharam</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-yellow-600">{{ stats.pending }}</div>
                        <div class="text-sm text-gray-500">Pendentes</div>
                    </div>
                </div>

                <!-- Barra de Progresso -->
                <div class="mb-4">
                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                        <span>Progresso</span>
                        <span>{{ execution.progress_percentage }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div 
                            class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                            :style="{ width: execution.progress_percentage + '%' }"
                        ></div>
                    </div>
                </div>

                <!-- Status Badge -->
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-gray-600">Status:</span>
                    <span 
                        class="px-3 py-1 rounded-full text-sm font-medium"
                        :class="getStatusColor(execution.status)"
                    >
                        {{ getStatusLabel(execution.status) }}
                    </span>
                </div>
            </div>

            <!-- Detalhes da Execução -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Detalhes da Execução</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <span class="text-sm font-medium text-gray-600">Iniciado em:</span>
                        <p class="text-sm text-gray-900">{{ formatDateTime(execution.started_at) }}</p>
                    </div>
                    <div v-if="execution.finished_at">
                        <span class="text-sm font-medium text-gray-600">Finalizado em:</span>
                        <p class="text-sm text-gray-900">{{ formatDateTime(execution.finished_at) }}</p>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-600">Tipo de Mensagem:</span>
                        <p class="text-sm text-gray-900">{{ getMessageType(execution.message_type) }}</p>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-gray-600">Delay entre Mensagens:</span>
                        <p class="text-sm text-gray-900">{{ execution.delay_between_messages || 2 }}s</p>
                    </div>
                </div>
            </div>

            <!-- Lista de Contatos -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Contatos Processados</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Contato
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Telefone
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Enviado em
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Erro
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="contact in contacts" :key="contact.id">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ contact.name }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ contact.phone }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span 
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                        :class="getContactStatusColor(contact.status)"
                                    >
                                        {{ getContactStatusLabel(contact.status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ contact.sent_at ? formatDateTime(contact.sent_at) : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">
                                    {{ contact.error_message || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Botões de Ação -->
            <div class="mt-6 flex justify-end space-x-4">
                <a 
                    href="/campaigns" 
                    class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50"
                >
                    Voltar às Campanhas
                </a>
                <button 
                    v-if="execution.status === 'executada'"
                    @click="reloadStatus"
                    class="px-4 py-2 bg-blue-600 border border-transparent rounded-md text-sm font-medium text-white hover:bg-blue-700"
                >
                    Atualizar Status
                </button>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    execution: {
        type: Object,
        required: true
    },
    contacts: {
        type: Array,
        default: () => []
    },
    stats: {
        type: Object,
        default: () => ({})
    }
})

const reloadStatus = () => {
    router.reload({ only: ['execution', 'contacts', 'stats'] })
}

const formatDateTime = (dateTime) => {
    if (!dateTime) return '-'
    return new Date(dateTime).toLocaleString('pt-BR')
}

const getStatusLabel = (status) => {
    const labels = {
        'agendada': 'Agendada',
        'executando': 'Executando',
        'executada': 'Executada',
        'falhada': 'Falhada',
        'cancelada': 'Cancelada'
    }
    return labels[status] || status
}

const getStatusColor = (status) => {
    const colors = {
        'agendada': 'bg-yellow-100 text-yellow-800',
        'executando': 'bg-blue-100 text-blue-800',
        'executada': 'bg-green-100 text-green-800',
        'falhada': 'bg-red-100 text-red-800',
        'cancelada': 'bg-gray-100 text-gray-800'
    }
    return colors[status] || 'bg-gray-100 text-gray-800'
}

const getContactStatusLabel = (status) => {
    const labels = {
        'pending': 'Pendente',
        'sent': 'Enviado',
        'failed': 'Falhou'
    }
    return labels[status] || status
}

const getContactStatusColor = (status) => {
    const colors = {
        'pending': 'bg-yellow-100 text-yellow-800',
        'sent': 'bg-green-100 text-green-800',
        'failed': 'bg-red-100 text-red-800'
    }
    return colors[status] || 'bg-gray-100 text-gray-800'
}

const getMessageType = (type) => {
    const types = {
        'text': 'Texto',
        'image': 'Imagem',
        'document': 'Documento'
    }
    return types[type] || type
}
</script>