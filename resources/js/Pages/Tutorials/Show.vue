<template>
    <DesktopLayout>
        <div class="bg-gradient-to-br from-indigo-50 to-blue-50 min-h-screen py-6">
            <div class="max-w-6xl mx-auto px-4">
                <!-- Breadcrumb -->
                <div class="mb-6">
                    <Link href="/tutorials" class="text-blue-600 hover:text-blue-800 text-sm">
                        <i class="fas fa-arrow-left mr-2"></i>Voltar aos Tutoriais
                    </Link>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Player Principal -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                            <!-- Video Player -->
                            <div class="aspect-video bg-gray-900 relative">
                                <!-- Upload Local -->
                                <video 
                                    v-if="tutorial.type === 'upload' && tutorial.video_path"
                                    ref="videoPlayer"
                                    :src="tutorial.video_path"
                                    controls
                                    @timeupdate="updateProgress"
                                    @ended="markAsCompleted"
                                    class="w-full h-full"
                                    preload="metadata"
                                >
                                    Seu navegador não suporta o elemento de vídeo.
                                </video>
                                
                                <!-- YouTube Player com Controles Customizados -->
                                <div v-else-if="tutorial.type === 'youtube' && tutorial.video_url" 
                                     class="w-full h-full relative overflow-hidden group"
                                     style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);"
                                     @mouseenter="showControls = true"
                                     @mouseleave="showControls = false">
                                    <iframe 
                                        ref="youtubePlayer"
                                        :src="getEnableAPIYouTubeEmbedUrl(tutorial.video_url)"
                                        frameborder="0"
                                        allow="autoplay; encrypted-media"
                                        allowfullscreen
                                        class="w-full h-full"
                                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                                        @load="onVideoLoad"
                                        title="Tutorial Video Player"
                                    ></iframe>
                                    
                                    <!-- Overlay para bloquear apenas elementos específicos do YouTube -->
                                    <div class="absolute inset-0 pointer-events-none z-10">
                                        <!-- Bloquear logo do YouTube (canto superior direito) -->
                                        <div class="absolute top-2 right-2 w-20 h-8 bg-black/5"></div>
                                        <!-- Bloquear "Watch on YouTube" (canto inferior direito) -->
                                        <div class="absolute bottom-2 right-2 w-32 h-8 bg-black/5"></div>
                                        <!-- Bloquear título do vídeo (área superior) -->
                                        <div class="absolute top-0 left-0 right-0 h-12 bg-gradient-to-b from-black/10 to-transparent"></div>
                                    </div>
                                    
                                    <!-- Interface de Controles Customizada -->
                                    <div class="absolute inset-0 z-20" 
                                         :class="{ 'pointer-events-none': isPlaying }"
                                         style="background: transparent;">
                                        
                                        <!-- Botão Play Central (quando vídeo pausado) -->
                                        <div v-if="!isPlaying" 
                                             class="absolute inset-0 flex items-center justify-center bg-black/20 cursor-pointer transition-opacity"
                                             style="pointer-events: auto;"
                                             @click="playVideo">
                                            <div class="bg-white/95 hover:bg-white rounded-full p-6 shadow-2xl transform hover:scale-110 transition-all duration-300">
                                                <i class="fas fa-play text-4xl text-blue-600 ml-2"></i>
                                            </div>
                                        </div>
                                        
                                        <!-- Controles Inferiores -->
                                        <div v-show="showControls || !isPlaying" 
                                             class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/80 to-transparent p-4 transition-opacity duration-300"
                                             style="pointer-events: auto;">
                                            <div class="flex items-center justify-between">
                                                <!-- Controles de Reprodução -->
                                                <div class="flex items-center space-x-4">
                                                    <button @click="togglePlayPause" 
                                                            class="text-white hover:text-blue-400 transition-colors">
                                                        <i :class="isPlaying ? 'fas fa-pause' : 'fas fa-play'" class="text-2xl"></i>
                                                    </button>
                                                    
                                                    <!-- Título do Tutorial -->
                                                    <div class="text-white">
                                                        <span class="text-sm font-medium">{{ tutorial.title }}</span>
                                                    </div>
                                                </div>
                                                
                                                <!-- Controles da Direita -->
                                                <div class="flex items-center space-x-3">
                                                    <!-- Botão Tela Cheia -->
                                                    <button @click="toggleFullscreen" 
                                                            class="text-white hover:text-blue-400 transition-colors">
                                                        <i class="fas fa-expand text-xl"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Badge do Site -->
                                        <div class="absolute top-4 left-4">
                                            <div class="bg-blue-600/90 backdrop-blur-sm px-3 py-1 rounded-lg border border-blue-400/30">
                                                <span class="text-white text-xs font-bold">CobraPLus</span>
                                            </div>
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
                                
                                <!-- Sem vídeo - Mensagem estilizada -->
                                <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">
                                    <div class="text-center p-8">
                                        <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-full shadow-lg mb-6">
                                            <i class="fas fa-video-slash text-gray-400 text-3xl"></i>
                                        </div>
                                        <h3 class="text-xl font-semibold text-gray-700 mb-3">Sem vídeo</h3>
                                        <p class="text-gray-500 text-base mb-4 max-w-md">
                                            Este tutorial ainda não possui conteúdo de vídeo configurado.
                                        </p>
                                        <div class="text-sm text-gray-400">
                                            Entre em contato com o administrador para mais informações.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Informações do Vídeo -->
                            <div class="p-6">
                                <div class="flex items-start justify-between mb-4">
                                    <div class="flex-1">
                                        <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ tutorial.title }}</h1>
                                        <div class="flex items-center space-x-4 text-sm text-gray-500 mb-3">
                                            <span v-if="tutorial.category" class="inline-flex px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-medium">
                                                {{ tutorial.category }}
                                            </span>
                                            <span v-if="tutorial.formatted_duration">
                                                <i class="fas fa-clock mr-1"></i>{{ tutorial.formatted_duration }}
                                            </span>
                                            <span>
                                                <i class="fas fa-eye mr-1"></i>{{ tutorial.views_count }} visualizações
                                            </span>
                                        </div>
                                        <p class="text-gray-700 leading-relaxed">{{ tutorial.description }}</p>
                                    </div>
                                </div>
                                
                                <!-- Progresso do Usuário -->
                                <div v-if="userView.watch_time_seconds > 0 || userView.completed" class="mb-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-medium text-gray-700">Seu progresso</span>
                                        <span class="text-sm text-gray-500">
                                            {{ userView.completed ? 'Concluído' : `${userView.progress_percentage}%` }}
                                        </span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div 
                                            class="bg-blue-500 h-2 rounded-full transition-all duration-300"
                                            :style="`width: ${userView.completed ? 100 : userView.progress_percentage}%`"
                                        ></div>
                                    </div>
                                </div>
                                
                                <!-- Reações -->
                                <div class="flex items-center space-x-4 pt-4 border-t border-gray-200">
                                    <button 
                                        @click="addReaction('like')"
                                        :class="userView.reaction === 'like' ? 'text-green-600 bg-green-50' : 'text-gray-500 hover:text-green-600 hover:bg-green-50'"
                                        class="flex items-center space-x-2 px-3 py-2 rounded-lg transition-colors"
                                    >
                                        <i class="fas fa-thumbs-up"></i>
                                        <span>{{ tutorial.likes_count }}</span>
                                    </button>
                                    
                                    <button 
                                        @click="addReaction('dislike')"
                                        :class="userView.reaction === 'dislike' ? 'text-red-600 bg-red-50' : 'text-gray-500 hover:text-red-600 hover:bg-red-50'"
                                        class="flex items-center space-x-2 px-3 py-2 rounded-lg transition-colors"
                                    >
                                        <i class="fas fa-thumbs-down"></i>
                                        <span>{{ tutorial.dislikes_count }}</span>
                                    </button>
                                    
                                    <div class="flex-1"></div>
                                    
                                    <div v-if="userView.completed" class="flex items-center text-green-600 text-sm font-medium">
                                        <i class="fas fa-check-circle mr-2"></i>
                                        Concluído
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <!-- Comentários -->
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                <i class="fas fa-comments mr-2"></i>Comentários e Dúvidas
                            </h3>
                            
                            <!-- Adicionar Comentário -->
                            <form @submit.prevent="addComment" class="mb-6">
                                <textarea 
                                    v-model="newComment"
                                    rows="3"
                                    placeholder="Deixe sua dúvida ou comentário..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"
                                    maxlength="1000"
                                ></textarea>
                                <div class="flex items-center justify-between mt-2">
                                    <span class="text-xs text-gray-500">{{ newComment.length }}/1000</span>
                                    <button 
                                        type="submit"
                                        :disabled="!newComment.trim() || submitting"
                                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <span v-if="submitting">Enviando...</span>
                                        <span v-else>Comentar</span>
                                    </button>
                                </div>
                            </form>
                            
                            <!-- Lista de Comentários -->
                            <div class="space-y-4">
                                <div v-for="comment in comments" :key="comment.id" class="border-b border-gray-100 pb-4 last:border-b-0">
                                    <div class="flex items-start space-x-3">
                                        <div class="w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center text-sm font-medium">
                                            {{ comment.user.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-center space-x-2 mb-1">
                                                <span class="font-medium text-gray-900 text-sm">{{ comment.user.name }}</span>
                                                <span class="text-xs text-gray-500">{{ formatDate(comment.created_at) }}</span>
                                            </div>
                                            <p class="text-gray-700 text-sm leading-relaxed">{{ comment.comment }}</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div v-if="!comments.length" class="text-center py-8 text-gray-500">
                                    <i class="fas fa-comment text-2xl mb-2"></i>
                                    <p class="text-sm">Seja o primeiro a comentar!</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tutorial Stats -->
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Estatísticas</h3>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Visualizações</span>
                                    <span class="font-medium">{{ tutorial.views_count }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Likes</span>
                                    <span class="font-medium text-green-600">{{ tutorial.likes_count }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-600">Dislikes</span>
                                    <span class="font-medium text-red-600">{{ tutorial.dislikes_count }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, nextTick } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    tutorial: Object,
    userView: Object,
    comments: Array
})

const videoPlayer = ref(null)
const newComment = ref('')
const submitting = ref(false)
const videoStarted = ref(false)

// Progress tracking para vídeos locais
const updateProgress = () => {
    if (!videoPlayer.value) return
    
    const currentTime = Math.floor(videoPlayer.value.currentTime)
    const duration = Math.floor(videoPlayer.value.duration) || props.tutorial.duration_seconds
    
    if (currentTime > 0) {
        const completed = duration > 0 && currentTime >= duration * 0.9 // 90% do vídeo
        
        axios.post(`/tutorials/${props.tutorial.id}/progress`, {
            watch_time_seconds: currentTime,
            completed: completed
        }).catch(error => {
            console.error('Erro ao atualizar progresso:', error)
        })
    }
}

const markAsCompleted = () => {
    if (!props.tutorial.duration_seconds) return
    
    axios.post(`/tutorials/${props.tutorial.id}/progress`, {
        watch_time_seconds: props.tutorial.duration_seconds,
        completed: true
    }).then(() => {
        // Recarregar a página para atualizar o status
        router.reload()
    }).catch(error => {
        console.error('Erro ao marcar como concluído:', error)
    })
}

const addReaction = (reaction) => {
    const currentReaction = props.userView.reaction
    const newReaction = currentReaction === reaction ? null : reaction
    
    axios.post(`/tutorials/${props.tutorial.id}/reaction`, {
        reaction: newReaction
    }).then(response => {
        // Atualizar counts localmente
        router.reload({ only: ['tutorial', 'userView'] })
    }).catch(error => {
        console.error('Erro ao adicionar reação:', error)
    })
}

const addComment = () => {
    if (!newComment.value.trim()) return
    
    submitting.value = true
    
    axios.post(`/tutorials/${props.tutorial.id}/comment`, {
        comment: newComment.value.trim()
    }).then(response => {
        newComment.value = ''
        router.reload({ only: ['comments'] })
    }).catch(error => {
        console.error('Erro ao adicionar comentário:', error)
    }).finally(() => {
        submitting.value = false
    })
}

// Função para YouTube com API habilitada para controles customizados
const getEnableAPIYouTubeEmbedUrl = (url) => {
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
        // Parâmetros otimizados para controle via API
        const params = [
            'enablejsapi=1',            // HABILITAR API JavaScript para controle
            'rel=0',                    // Não mostrar vídeos relacionados
            'modestbranding=1',         // Minimizar branding do YouTube
            'showinfo=0',               // Ocultar informações do vídeo
            'controls=0',               // DESABILITAR controles do YouTube (usamos os nossos)
            'iv_load_policy=3',         // Ocultar anotações
            'cc_load_policy=0',         // Legendas opcionais
            'playsinline=1',            // Play inline em mobile
            'fs=0',                     // Desabilitar fullscreen do YouTube (usamos o nosso)
            'disablekb=1',              // Desabilitar atalhos de teclado
            'hl=pt',                    // Interface em português
            'origin=' + encodeURIComponent(window.location.origin)
        ].join('&')
        
        return `https://www.youtube-nocookie.com/embed/${videoId}?${params}`
    }
    
    return url
}

// Funções legacy para compatibilidade
const getCleanYouTubeEmbedUrl = (url) => {
    return getEnableAPIYouTubeEmbedUrl(url)
}

const getCustomYouTubeEmbedUrl = (url) => {
    return getEnableAPIYouTubeEmbedUrl(url)
}

const getUltraSecureYouTubeEmbedUrl = (url) => {
    return getEnableAPIYouTubeEmbedUrl(url)
}

// Função legacy para compatibilidade
const getYouTubeEmbedUrl = (url) => {
    return getCustomYouTubeEmbedUrl(url)
}

const getVimeoEmbedUrl = (url) => {
    const videoId = extractVimeoVideoId(url)
    return videoId ? `https://player.vimeo.com/video/${videoId}` : url
}

const extractYouTubeVideoId = (url) => {
    const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/
    const match = url.match(regExp)
    return (match && match[2].length === 11) ? match[2] : null
}

const extractVimeoVideoId = (url) => {
    const regExp = /vimeo\.com\/(\d+)/
    const match = url.match(regExp)
    return match ? match[1] : null
}

// Controles avançados do player com API do YouTube
const isPlaying = ref(false)
const showControls = ref(false)
const youtubePlayer = ref(null)
let player = null

const onVideoLoad = () => {
    console.log('🎥 Player carregado com sucesso')
    
    // Configurar comunicação com a API do YouTube
    setupYouTubeAPI()
}

const setupYouTubeAPI = () => {
    // Listener para mensagens da API do YouTube
    window.addEventListener('message', (event) => {
        if (event.origin !== 'https://www.youtube-nocookie.com') return
        
        try {
            const data = JSON.parse(event.data)
            if (data.event === 'video-progress') {
                // Atualizar estado do player baseado no progresso
                updatePlayerState(data.info)
            }
        } catch (e) {
            // Ignorar mensagens que não são JSON válido
        }
    })
}

const playVideo = () => {
    if (youtubePlayer.value) {
        // Enviar comando de play para o iframe
        youtubePlayer.value.contentWindow.postMessage('{"event":"command","func":"playVideo","args":""}', '*')
        isPlaying.value = true
        videoStarted.value = true
    }
}

const pauseVideo = () => {
    if (youtubePlayer.value) {
        youtubePlayer.value.contentWindow.postMessage('{"event":"command","func":"pauseVideo","args":""}', '*')
        isPlaying.value = false
    }
}

const togglePlayPause = () => {
    if (isPlaying.value) {
        pauseVideo()
    } else {
        playVideo()
    }
}

const toggleFullscreen = () => {
    const playerContainer = youtubePlayer.value?.closest('.relative')
    
    if (playerContainer) {
        if (!document.fullscreenElement) {
            playerContainer.requestFullscreen().catch(() => {
                // Fallback para navegadores que não suportam fullscreen
                console.log('Fullscreen não suportado')
            })
        } else {
            document.exitFullscreen()
        }
    }
}

const updatePlayerState = (info) => {
    // Atualizar estado baseado nas informações do player
    if (info && typeof info.playerState !== 'undefined') {
        isPlaying.value = info.playerState === 1 // 1 = playing
    }
}

const startVideo = () => {
    playVideo()
}

const handleOverlayClick = (event) => {
    // Método mantido para compatibilidade
    event.preventDefault()
    event.stopPropagation()
}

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
</script>