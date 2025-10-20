<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Templates de Mensagens</h1>
                        <p class="text-gray-600 mt-1">Crie e gerencie templates reutilizáveis para suas campanhas WhatsApp</p>
                    </div>
                    <a href="/templates/create"
                       class="mt-4 sm:mt-0 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Novo Template
                    </a>
                </div>

                <!-- Estatísticas -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <i class="fas fa-comment-dots text-blue-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Total de Templates</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.total_templates || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-green-100 rounded-lg">
                                <i class="fas fa-font text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Apenas Texto</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.text_templates || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-purple-100 rounded-lg">
                                <i class="fas fa-image text-purple-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Com Mídia</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.media_templates || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="flex items-center">
                            <div class="p-2 bg-yellow-100 rounded-lg">
                                <i class="fas fa-star text-yellow-600"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Templates Padrão</p>
                                <p class="text-lg font-semibold text-gray-900">{{ stats?.default_templates || 0 }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de Templates -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center">
                        <h3 class="text-lg font-medium text-gray-900">Seus Templates</h3>
                        <div class="mt-4 sm:mt-0 flex items-center space-x-3">
                            <div class="relative">
                                <input type="text" v-model="searchTerm" 
                                       placeholder="Buscar templates..."
                                       class="pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500">
                                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                            </div>
                            <select v-model="filterType" 
                                    class="border border-gray-300 rounded-md px-3 py-2 focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="">Todos os tipos</option>
                                <option value="text">Apenas texto</option>
                                <option value="media">Com mídia</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div v-if="filteredTemplates?.data?.length > 0" class="divide-y divide-gray-200">
                    <div v-for="template in filteredTemplates.data" :key="template.id"
                         class="p-6 hover:bg-gray-50 transition-colors">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h4 class="text-lg font-medium text-gray-900">{{ template.name }}</h4>
                                    <div class="flex items-center gap-2">
                                        <span v-if="template.is_default" 
                                              class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">
                                            Padrão
                                        </span>
                                        <span :class="getMessageTypeClass(template.message_type)">
                                            {{ getMessageTypeLabel(template.message_type) }}
                                        </span>
                                        <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                            {{ template.attempt_number }}ª tentativa
                                        </span>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <p class="text-sm text-gray-600 mb-2">{{ template.category || 'Geral' }}</p>
                                    <div class="bg-gray-50 rounded-md p-3 max-w-2xl">
                                        <p class="text-sm text-gray-800 whitespace-pre-wrap line-clamp-3">{{ template.message }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-4 text-sm text-gray-500">
                                    <span v-if="template.campaign">
                                        <i class="fas fa-bullhorn mr-1"></i>
                                        {{ template.campaign.name }}
                                    </span>
                                    <span>
                                        <i class="fas fa-calendar mr-1"></i>
                                        {{ formatDate(template.created_at) }}
                                    </span>
                                    <span v-if="template.tags">
                                        <i class="fas fa-tags mr-1"></i>
                                        {{ template.tags }}
                                    </span>
                                </div>
                            </div>

                            <div class="ml-4 flex items-center space-x-2">
                                <a :href="`/templates/${template.id}`"
                                   class="text-gray-400 hover:text-gray-600 transition-colors" title="Ver detalhes">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a :href="`/templates/${template.id}/edit`"
                                   class="text-blue-400 hover:text-blue-600 transition-colors" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button @click="duplicateTemplate(template)"
                                        class="text-green-400 hover:text-green-600 transition-colors" title="Duplicar">
                                    <i class="fas fa-copy"></i>
                                </button>
                                <button @click="deleteTemplate(template)"
                                        class="text-red-400 hover:text-red-600 transition-colors" title="Excluir">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="p-12 text-center text-gray-500">
                    <i class="fas fa-comment-dots text-4xl mb-4"></i>
                    <h3 class="text-lg font-medium mb-2">Nenhum template encontrado</h3>
                    <p class="mb-4">Crie seu primeiro template para começar a automatizar suas mensagens.</p>
                    <a href="/templates/create"
                       class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Criar Template
                    </a>
                </div>

                <!-- Paginação -->
                <div v-if="props.templates?.links && props.templates.data.length > 0" 
                     class="px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Mostrando {{ props.templates.from }} até {{ props.templates.to }} de {{ props.templates.total }} templates
                        </div>
                        <div class="flex space-x-1">
                            <template v-for="link in props.templates.links" :key="link.label">
                                <a v-if="link.url" :href="link.url"
                                   :class="[
                                       'px-3 py-2 text-sm rounded-md transition-colors',
                                       link.active 
                                           ? 'bg-emerald-600 text-white' 
                                           : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'
                                   ]"
                                   v-html="link.label">
                                </a>
                                <span v-else 
                                      class="px-3 py-2 text-sm text-gray-300"
                                      v-html="link.label">
                                </span>
                            </template>
                        </div>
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
import { ref, computed } from 'vue'
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'

const props = defineProps({
    templates: {
        type: Object,
        default: () => ({ data: [], links: [] })
    },
    stats: {
        type: Object,
        default: () => ({})
    }
})

const searchTerm = ref('')
const filterType = ref('')

const filteredTemplates = computed(() => {
    if (!searchTerm.value && !filterType.value) {
        return props.templates
    }

    let filtered = props.templates?.data || []

    if (searchTerm.value) {
        const search = searchTerm.value.toLowerCase()
        filtered = filtered.filter(template => 
            template.name.toLowerCase().includes(search) ||
            template.message.toLowerCase().includes(search) ||
            (template.campaign?.name || '').toLowerCase().includes(search) ||
            (template.category || '').toLowerCase().includes(search)
        )
    }

    if (filterType.value) {
        filtered = filtered.filter(template => template.message_type === filterType.value)
    }

    return {
        ...props.templates,
        data: filtered
    }
})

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

const duplicateTemplate = (template) => {
    if (confirm(`Duplicar o template "${template.name}"?`)) {
        router.post(`/templates/${template.id}/duplicate`)
    }
}

const deleteTemplate = (template) => {
    if (confirm(`Excluir o template "${template.name}"? Esta ação não pode ser desfeita.`)) {
        router.delete(`/templates/${template.id}`)
    }
}

const formatDate = (dateString) => {
    if (!dateString) return '-'
    try {
        // Usa utilitários de data para padronizar
        if (typeof dateString === 'string' && dateString.match(/^\d{4}-\d{2}-\d{2}$/)) {
            return formatDateOnlyBR(dateString)
        }
        return formatDateTimeBR(dateString, { showTime: false })
    } catch (error) {
        return 'Data inválida'
    }
}
</script>

<style>
.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>