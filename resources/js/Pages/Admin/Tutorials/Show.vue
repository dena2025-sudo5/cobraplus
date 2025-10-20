<template>
    <DesktopLayout>
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 min-h-screen py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-8">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900">
                                <i class="fas fa-play-circle text-blue-600 mr-3"></i>
                                Detalhes do Tutorial
                            </h1>
                            <p class="mt-2 text-gray-600">Visualização administrativa do tutorial</p>
                        </div>
                        
                        <div class="flex space-x-3">
                            <Link :href="`/admin/tutorials/${tutorial.id}/edit`" 
                                  class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                                <i class="fas fa-edit mr-2"></i>Editar
                            </Link>
                            <Link href="/admin/tutorials" 
                                  class="inline-flex items-center px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Voltar
                            </Link>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Player Principal -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
                            <!-- Player de Vídeo -->
                            <div class="aspect-video bg-gray-900 relative">
                                <!-- Upload Local -->
                                <video 
                                    v-if="tutorial.type === 'upload' && tutorial.video_path"
                                    ref="videoPlayer"
                                    :src="tutorial.video_path"
                                    controls
                                    class="w-full h-full"
                                    preload="metadata"
                                >
                                    Seu navegador não suporta o elemento de vídeo.
                                </video>
                                
                                <!-- YouTube Player com Controles (Admin Preview) -->
                                <div v-else-if="tutorial.type === 'youtube' && tutorial.video_url" 
                                     class="w-full h-full relative overflow-hidden"
                                     style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                    <iframe 
                                        :src="getCleanYouTubeEmbedUrl(tutorial.video_url)"
                                        frameborder="0"
                                        allow="autoplay; encrypted-media"
                                        allowfullscreen
                                        class="w-full h-full"
                                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                                        title="Tutorial Video Player"
                                    ></iframe>
                                    
                                    <!-- Overlay discreto para mascarar apenas elementos críticos -->
                                    <div class="absolute inset-0 pointer-events-none z-10">
                                        <div class="absolute top-2 right-2 w-20 h-8 bg-black/5"></div>
                                        <div class="absolute bottom-2 right-2 w-32 h-8 bg-black/5"></div>
                                    </div>
                                    
                                    <!-- Preview administrativo -->
                                    <div class="absolute top-3 left-3 z-20">
                                        <div class="bg-orange-600/90 backdrop-blur-sm px-2 py-1 rounded text-white text-xs font-medium">
                                            Admin Preview
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Vimeo -->
                                <iframe 
                                    v-else-if="tutorial.type === 'vimeo' && tutorial.video_url"
                                    :src="getVimeoEmbedUrl(tutorial.video_url)"
                                    frameborder="0"
                                    allow="autoplay; fullscreen; picture-in-picture"
                                    allowfullscreen
                                    class="w-full h-full"
                                ></iframe>
                                
                                <!-- Sem vídeo -->
                                <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">
                                    <div class="text-center p-8">
                                        <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-full shadow-lg mb-6">
                                            <i class="fas fa-video-slash text-gray-400 text-3xl"></i>
                                        </div>
                                        <h3 class="text-xl font-semibold text-gray-700 mb-3">Sem vídeo configurado</h3>
                                        <p class="text-gray-500 text-base">
                                            Este tutorial ainda não possui conteúdo de vídeo.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Informações do Vídeo -->
                            <div class="p-6">
                                <div class="flex items-start justify-between mb-4">
                                    <div class="flex-1">
                                        <h1 class="text-2xl font-bold text-gray-900 mb-3">{{ tutorial.title }}</h1>
                                        
                                        <div class="flex items-center space-x-4 text-sm text-gray-500 mb-4">
                                            <span v-if="tutorial.category" class="inline-flex px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-medium">
                                                {{ tutorial.category }}
                                            </span>
                                            <span v-if="tutorial.formatted_duration" class="flex items-center">
                                                <i class="fas fa-clock mr-1"></i>{{ tutorial.formatted_duration }}
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-eye mr-1"></i>{{ tutorial.views_count }} visualizações
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-calendar mr-1"></i>{{ formatDate(tutorial.created_at) }}
                                            </span>
                                        </div>
                                        
                                        <p class="text-gray-700 leading-relaxed">{{ tutorial.description }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar - Informações Administrativas -->
                    <div class="space-y-6">
                        <!-- Estatísticas -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-chart-bar mr-2"></i>Estatísticas
                            </h3>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Total de Visualizações</span>
                                    <span class="font-semibold text-lg">{{ tutorial.views_count }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Usuários que Concluíram</span>
                                    <span class="font-semibold text-lg text-green-600">{{ tutorial.completed_views_count || 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Likes</span>
                                    <span class="font-semibold text-lg text-green-600">{{ tutorial.likes_count || 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Dislikes</span>
                                    <span class="font-semibold text-lg text-red-600">{{ tutorial.dislikes_count || 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Taxa de Conclusão</span>
                                    <span class="font-semibold text-lg">{{ completionRate }}%</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Detalhes Técnicos -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-cog mr-2"></i>Detalhes Técnicos
                            </h3>
                            <div class="space-y-3">
                                <div>
                                    <label class="text-sm font-medium text-gray-500">ID do Tutorial</label>
                                    <p class="text-gray-900">#{{ tutorial.id }}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Tipo de Vídeo</label>
                                    <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium ml-2"
                                          :class="{
                                              'bg-blue-100 text-blue-800': tutorial.type === 'youtube',
                                              'bg-purple-100 text-purple-800': tutorial.type === 'vimeo',
                                              'bg-gray-100 text-gray-800': tutorial.type === 'upload'
                                          }">
                                        {{ getTypeLabel(tutorial.type) }}
                                    </span>
                                </div>
                                <div v-if="tutorial.video_url">
                                    <label class="text-sm font-medium text-gray-500">URL do Vídeo</label>
                                    <p class="text-gray-900 text-sm break-all">{{ tutorial.video_url }}</p>
                                </div>
                                <div v-if="tutorial.video_path">
                                    <label class="text-sm font-medium text-gray-500">Arquivo Local</label>
                                    <p class="text-gray-900 text-sm">{{ tutorial.video_path }}</p>
                                </div>
                                <div v-if="tutorial.duration_seconds">
                                    <label class="text-sm font-medium text-gray-500">Duração</label>
                                    <p class="text-gray-900">{{ tutorial.formatted_duration }}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Ordem de Exibição</label>
                                    <p class="text-gray-900">{{ tutorial.order || 'Não definida' }}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Status</label>
                                    <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium ml-2"
                                          :class="{
                                              'bg-green-100 text-green-800': tutorial.is_published,
                                              'bg-yellow-100 text-yellow-800': !tutorial.is_published
                                          }">
                                        {{ tutorial.is_published ? 'Publicado' : 'Rascunho' }}
                                    </span>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Criado em</label>
                                    <p class="text-gray-900">{{ formatDate(tutorial.created_at) }}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-gray-500">Última atualização</label>
                                    <p class="text-gray-900">{{ formatDate(tutorial.updated_at) }}</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Thumbnail -->
                        <div v-if="tutorial.thumbnail_url" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-image mr-2"></i>Thumbnail
                            </h3>
                            <div class="aspect-video rounded-lg overflow-hidden bg-gray-100">
                                <img :src="tutorial.thumbnail_url" 
                                     :alt="tutorial.title"
                                     class="w-full h-full object-cover">
                            </div>
                        </div>
                        
                        <!-- Ações Administrativas -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-tools mr-2"></i>Ações
                            </h3>
                            <div class="space-y-3">
                                <Link :href="`/admin/tutorials/${tutorial.id}/edit`" 
                                      class="w-full inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                                    <i class="fas fa-edit mr-2"></i>Editar Tutorial
                                </Link>
                                
                                <button @click="confirmDelete" 
                                        class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors">
                                    <i class="fas fa-trash mr-2"></i>Excluir Tutorial
                                </button>
                                
                                <Link :href="`/tutorials/${tutorial.id}`" 
                                      class="w-full inline-flex items-center justify-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors">
                                    <i class="fas fa-eye mr-2"></i>Ver como Usuário
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Modal de Confirmação -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                <div class="flex items-center mb-4">
                    <i class="fas fa-exclamation-triangle text-red-500 text-2xl mr-3"></i>
                    <h3 class="text-lg font-semibold text-gray-900">Confirmar Exclusão</h3>
                </div>
                <p class="text-gray-600 mb-6">
                    Tem certeza que deseja excluir o tutorial "{{ tutorial.title }}"? Esta ação não pode ser desfeita.
                </p>
                <div class="flex space-x-3">
                    <button @click="showDeleteModal = false" 
                            class="flex-1 px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg transition-colors">
                        Cancelar
                    </button>
                    <button @click="deleteTutorial" 
                            class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                        Excluir
                    </button>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    tutorial: Object
})

const showDeleteModal = ref(false)

// Função para YouTube limpo e funcional
const getCleanYouTubeEmbedUrl = (url) => {
    if (!url) return ''
    
    let videoId = ''
    
    // Extrair ID do vídeo de diferentes formatos de URL do YouTube
    if (url.includes('youtube.com/watch?v=')) {
        videoId = url.split('v=')[1].split('&')[0]
    } else if (url.includes('youtu.be/')) {
        videoId = url.split('youtu.be/')[1].split('?')[0]
    } else if (url.includes('youtube.com/embed/')) {
        videoId = url.split('/embed/')[1].split('?')[0]
    }
    
    if (videoId) {
        // Parâmetros equilibrados: funcionais mas discretos
        const params = [
            'rel=0',                    // Não mostrar vídeos relacionados
            'modestbranding=1',         // Minimizar branding do YouTube
            'autohide=1',               // Esconder controles automaticamente
            'showinfo=0',               // Ocultar informações do vídeo
            'controls=1',               // Manter controles básicos
            'iv_load_policy=3',         // Ocultar anotações
            'cc_load_policy=0',         // Legendas opcionais
            'playsinline=1',            // Play inline em mobile
            'hl=pt'                     // Interface em português
        ].join('&')
        
        return `https://www.youtube-nocookie.com/embed/${videoId}?${params}`
    }
    
    return url
}

const getVimeoEmbedUrl = (url) => {
    const videoId = extractVimeoVideoId(url)
    return videoId ? `https://player.vimeo.com/video/${videoId}` : url
}

const extractVimeoVideoId = (url) => {
    const regExp = /vimeo\.com\/(\d+)/
    const match = url.match(regExp)
    return match ? match[1] : null
}

const getTypeLabel = (type) => {
    const labels = {
        'youtube': 'YouTube',
        'vimeo': 'Vimeo',
        'upload': 'Upload Local'
    }
    return labels[type] || type
}

const completionRate = computed(() => {
    if (!props.tutorial.views_count || props.tutorial.views_count === 0) return 0
    const completed = props.tutorial.completed_views_count || 0
    return Math.round((completed / props.tutorial.views_count) * 100)
})

const formatDate = (dateString) => {
    const date = new Date(dateString)
    return date.toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}

const confirmDelete = () => {
    showDeleteModal.value = true
}

const deleteTutorial = () => {
    router.delete(`/admin/tutorials/${props.tutorial.id}`, {
        onSuccess: () => {
            router.visit('/admin/tutorials')
        }
    })
}
</script>