<template>
    <DesktopLayout>
        <div class="bg-gradient-to-br from-slate-50 to-blue-50 min-h-screen py-6">
            <div class="max-w-7xl mx-auto px-4">
                <!-- Header -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Gerenciar Tutoriais</h1>
                        <p class="text-gray-600 mt-2">Gerencie os vídeos tutoriais da plataforma</p>
                    </div>
                    <Link href="/admin/tutorials/create" 
                          class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition-colors inline-flex items-center space-x-2">
                        <i class="fas fa-plus"></i>
                        <span>Novo Tutorial</span>
                    </Link>
                </div>

                <!-- Filtros -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                            <input 
                                type="text" 
                                v-model="filters.search"
                                @input="filterTutorials"
                                placeholder="Título ou descrição..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Categoria</label>
                            <select 
                                v-model="filters.category"
                                @change="filterTutorials"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                                <option value="">Todas as categorias</option>
                                <option v-for="category in categories" :key="category" :value="category">
                                    {{ category }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select 
                                v-model="filters.status"
                                @change="filterTutorials"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                                <option value="">Todos</option>
                                <option value="active">Ativo</option>
                                <option value="inactive">Inativo</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button 
                                @click="clearFilters"
                                class="w-full px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Limpar Filtros
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Lista de Tutoriais - Desktop -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="hidden lg:block">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Tutorial
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Categoria
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Estatísticas
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Ordem
                                    </th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Ações
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="tutorial in tutorials.data" :key="tutorial.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="h-12 w-20 bg-gray-200 rounded-lg mr-4 flex-shrink-0">
                                                <img v-if="tutorial.thumbnail_url" 
                                                     :src="tutorial.thumbnail_url" 
                                                     :alt="tutorial.title"
                                                     class="h-12 w-20 object-cover rounded-lg">
                                                <div v-else class="h-12 w-20 bg-gray-200 rounded-lg flex items-center justify-center">
                                                    <i class="fas fa-video text-gray-400"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">{{ tutorial.title }}</div>
                                                <div class="text-sm text-gray-500 truncate max-w-xs">{{ tutorial.description }}</div>
                                                <div class="text-xs text-gray-400 mt-1">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    {{ tutorial.formatted_duration || '-' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span v-if="tutorial.category" 
                                              class="inline-flex px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                            {{ tutorial.category }}
                                        </span>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="tutorial.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                              class="inline-flex px-2 py-1 text-xs font-medium rounded-full">
                                            {{ tutorial.status === 'active' ? 'Ativo' : 'Inativo' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <div class="space-y-1">
                                            <div><i class="fas fa-eye text-gray-400 mr-1"></i>{{ tutorial.views_count }} visualizações</div>
                                            <div><i class="fas fa-check-circle text-gray-400 mr-1"></i>{{ tutorial.completed_views_count }} completas</div>
                                            <div><i class="fas fa-comments text-gray-400 mr-1"></i>{{ tutorial.comments_count }} comentários</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ tutorial.sort_order }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end space-x-2">
                                            <Link :href="`/admin/tutorials/${tutorial.id}`" 
                                                  class="text-blue-600 hover:text-blue-900">
                                                <i class="fas fa-eye"></i>
                                            </Link>
                                            <Link :href="`/admin/tutorials/${tutorial.id}/edit`" 
                                                  class="text-yellow-600 hover:text-yellow-900">
                                                <i class="fas fa-edit"></i>
                                            </Link>
                                            <button @click="deleteTutorial(tutorial.id)" 
                                                    class="text-red-600 hover:text-red-900">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Cards Mobile -->
                    <div class="lg:hidden divide-y divide-gray-200">
                        <div v-for="tutorial in tutorials.data" :key="tutorial.id" class="p-4">
                            <div class="flex items-start space-x-3">
                                <div class="h-16 w-24 bg-gray-200 rounded-lg flex-shrink-0">
                                    <img v-if="tutorial.thumbnail_url" 
                                         :src="tutorial.thumbnail_url" 
                                         :alt="tutorial.title"
                                         class="h-16 w-24 object-cover rounded-lg">
                                    <div v-else class="h-16 w-24 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-video text-gray-400"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-sm font-medium text-gray-900 truncate">{{ tutorial.title }}</h3>
                                        <span :class="tutorial.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                              class="inline-flex px-2 py-1 text-xs font-medium rounded-full">
                                            {{ tutorial.status === 'active' ? 'Ativo' : 'Inativo' }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-500 mt-1 truncate">{{ tutorial.description }}</p>
                                    <div class="flex items-center justify-between mt-2">
                                        <div class="text-xs text-gray-400">
                                            {{ tutorial.views_count }} visualizações
                                        </div>
                                        <div class="flex space-x-2">
                                            <Link :href="`/admin/tutorials/${tutorial.id}`" 
                                                  class="text-blue-600">
                                                <i class="fas fa-eye"></i>
                                            </Link>
                                            <Link :href="`/admin/tutorials/${tutorial.id}/edit`" 
                                                  class="text-yellow-600">
                                                <i class="fas fa-edit"></i>
                                            </Link>
                                            <button @click="deleteTutorial(tutorial.id)" 
                                                    class="text-red-600">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Estado vazio -->
                    <div v-if="!tutorials.data.length" class="text-center py-12">
                        <i class="fas fa-video text-gray-300 text-6xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhum tutorial encontrado</h3>
                        <p class="text-gray-500 mb-6">Crie seu primeiro tutorial para começar.</p>
                        <Link href="/admin/tutorials/create" 
                              class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors inline-flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Novo Tutorial</span>
                        </Link>
                    </div>
                </div>

                <!-- Paginação -->
                <div v-if="tutorials.links && tutorials.links.length > 3" class="mt-6">
                    <nav class="flex items-center justify-between">
                        <div class="flex items-center space-x-1">
                            <Link v-for="link in tutorials.links" 
                                  :key="link.label"
                                  :href="link.url"
                                  :class="[
                                      'px-3 py-2 text-sm rounded-lg transition-colors',
                                      link.active 
                                          ? 'bg-blue-600 text-white' 
                                          : link.url 
                                              ? 'text-gray-500 hover:text-gray-700 hover:bg-gray-100' 
                                              : 'text-gray-300 cursor-not-allowed'
                                  ]"
                                  v-html="link.label">
                            </Link>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    tutorials: Object,
    categories: Array,
    filters: Object
})

const filters = reactive({
    search: props.filters?.search || '',
    category: props.filters?.category || '',
    status: props.filters?.status || ''
})

const filterTutorials = () => {
    router.get('/admin/tutorials', filters, {
        preserveState: true,
        replace: true
    })
}

const clearFilters = () => {
    filters.search = ''
    filters.category = ''
    filters.status = ''
    filterTutorials()
}

const deleteTutorial = (id) => {
    if (confirm('Tem certeza que deseja excluir este tutorial?')) {
        router.delete(`/admin/tutorials/${id}`, {
            onSuccess: () => {
                // Tutorial excluído com sucesso
            }
        })
    }
}
</script>