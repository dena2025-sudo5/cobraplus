<template>
    <DesktopLayout>
        <div class="bg-gradient-to-br from-indigo-50 to-blue-50 min-h-screen py-6">
            <div class="max-w-7xl mx-auto px-4">
                <!-- Header -->
                <div class="text-center mb-8">
                    <h1 class="text-4xl font-bold text-gray-900 mb-4">Centro de Aprendizado</h1>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        Aprenda a usar todas as funcionalidades da plataforma com nossos tutoriais em vídeo
                    </p>
                </div>

                <!-- Filtros -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                        <div class="flex-1 md:mr-4">
                            <input 
                                type="text" 
                                v-model="filters.search"
                                @input="filterTutorials"
                                placeholder="Buscar tutoriais..."
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                        </div>
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                            <div class="relative">
                                <select 
                                    v-model="filters.category"
                                    @change="filterTutorials"
                                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none bg-white"
                                >
                                    <option value="">Todas as categorias</option>
                                    <option v-for="category in categories" :key="category" :value="category">
                                        {{ category }}
                                    </option>
                                </select>
                                <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            </div>
                            <button 
                                @click="clearFilters"
                                class="px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                            >
                                Limpar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Grid de Tutoriais -->
                <div v-if="filteredTutorials.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="tutorial in filteredTutorials" :key="tutorial.id" 
                         class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow cursor-pointer"
                         @click="openTutorial(tutorial.id)">
                        
                        <!-- Thumbnail -->
                        <div class="relative aspect-video bg-gray-100">
                            <img v-if="tutorial.thumbnail_url" 
                                 :src="tutorial.thumbnail_url" 
                                 :alt="tutorial.title"
                                 class="w-full h-full object-cover">
                            <div v-else class="w-full h-full bg-gradient-to-br from-blue-400 to-indigo-500 flex items-center justify-center">
                                <i class="fas fa-play text-white text-3xl"></i>
                            </div>
                            
                            <!-- Overlay de Play -->
                            <div class="absolute inset-0 bg-black bg-opacity-0 hover:bg-opacity-20 transition-all duration-200 flex items-center justify-center">
                                <div class="bg-white bg-opacity-90 rounded-full p-3 transform scale-0 hover:scale-100 transition-transform duration-200">
                                    <i class="fas fa-play text-blue-600 text-xl ml-1"></i>
                                </div>
                            </div>
                            
                            <!-- Duração -->
                            <div v-if="tutorial.formatted_duration" 
                                 class="absolute bottom-2 right-2 bg-black bg-opacity-75 text-white text-xs px-2 py-1 rounded">
                                {{ tutorial.formatted_duration }}
                            </div>
                            
                            <!-- Status de Progresso -->
                            <div v-if="tutorial.completed" 
                                 class="absolute top-2 right-2 bg-green-500 text-white text-xs px-2 py-1 rounded-full">
                                <i class="fas fa-check mr-1"></i>Assistido
                            </div>
                            <div v-else-if="tutorial.progress_percentage > 0" 
                                 class="absolute top-2 right-2 bg-blue-500 text-white text-xs px-2 py-1 rounded-full">
                                {{ tutorial.progress_percentage }}%
                            </div>
                        </div>
                        
                        <!-- Conteúdo -->
                        <div class="p-4">
                            <div class="flex items-start justify-between mb-2">
                                <h3 class="text-lg font-semibold text-gray-900 line-clamp-2">{{ tutorial.title }}</h3>
                                <div v-if="tutorial.category" 
                                     class="ml-2 flex-shrink-0 inline-flex px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                    {{ tutorial.category }}
                                </div>
                            </div>
                            
                            <p class="text-gray-600 text-sm line-clamp-2 mb-3">{{ tutorial.description }}</p>
                            
                            <!-- Estatísticas -->
                            <div class="flex items-center justify-between text-xs text-gray-500">
                                <div class="flex items-center space-x-3">
                                    <span>
                                        <i class="fas fa-eye mr-1"></i>{{ tutorial.views_count }}
                                    </span>
                                    <span v-if="tutorial.likes_count > 0 || tutorial.dislikes_count > 0">
                                        <i class="fas fa-thumbs-up mr-1 text-green-500"></i>{{ tutorial.likes_count }}
                                        <i class="fas fa-thumbs-down ml-2 mr-1 text-red-500"></i>{{ tutorial.dislikes_count }}
                                    </span>
                                </div>
                                
                                <!-- Barra de Progresso -->
                                <div v-if="tutorial.progress_percentage > 0" class="w-16 bg-gray-200 rounded-full h-1">
                                    <div class="bg-blue-500 h-1 rounded-full" :style="`width: ${tutorial.progress_percentage}%`"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estado vazio -->
                <div v-else class="text-center py-16">
                    <div class="max-w-md mx-auto">
                        <i class="fas fa-search text-gray-300 text-6xl mb-4"></i>
                        <h3 class="text-xl font-medium text-gray-900 mb-2">Nenhum tutorial encontrado</h3>
                        <p class="text-gray-500 mb-6">
                            Não encontramos tutoriais que correspondam aos seus critérios de busca.
                        </p>
                        <button 
                            @click="clearFilters"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors"
                        >
                            Ver Todos os Tutoriais
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    tutorials: Array,
    categories: Array,
    filters: Object
})

const filters = reactive({
    search: props.filters?.search || '',
    category: props.filters?.category || ''
})

const filteredTutorials = computed(() => {
    let filtered = props.tutorials || []
    
    if (filters.search) {
        filtered = filtered.filter(tutorial => 
            tutorial.title.toLowerCase().includes(filters.search.toLowerCase()) ||
            tutorial.description.toLowerCase().includes(filters.search.toLowerCase())
        )
    }
    
    if (filters.category) {
        filtered = filtered.filter(tutorial => tutorial.category === filters.category)
    }
    
    return filtered
})

const filterTutorials = () => {
    router.get('/tutorials', filters, {
        preserveState: true,
        replace: true
    })
}

const clearFilters = () => {
    filters.search = ''
    filters.category = ''
    filterTutorials()
}

const openTutorial = (id) => {
    router.visit(`/tutorials/${id}`)
}
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>