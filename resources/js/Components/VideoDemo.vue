<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    videoUrl: {
        type: String,
        required: true,
    },
    thumbnailUrl: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        default: 'Vídeo Demonstração',
    },
    // Permite controlar se os controles da plataforma devem aparecer
    hideControls: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['open', 'close', 'loaded']);

// Reactive state
const isModalOpen = ref(false);
const isLoading = ref(false);
const videoLoaded = ref(false);
const modalRef = ref(null);
const videoRef = ref(null);
const thumbnailRef = ref(null);
const playButtonRef = ref(null);

// Computed properties
const videoType = computed(() => {
    if (props.videoUrl.includes('youtube.com') || props.videoUrl.includes('youtu.be')) {
        return 'youtube';
    } else if (props.videoUrl.includes('vimeo.com')) {
        return 'vimeo';
    } else {
        return 'video';
    }
});

const embedUrl = computed(() => {
    if (videoType.value === 'youtube') {
        const videoId = extractYouTubeId(props.videoUrl);
        // Usar domínio nocookie para privacidade e ocultar controles
        // Parâmetros: controls=0, modestbranding=1, rel=0, playsinline=1, fs=0, iv_load_policy=3, disablekb=1
        const base = `https://www.youtube-nocookie.com/embed/${videoId}`;
        const params = new URLSearchParams({
            autoplay: '1',
            rel: '0',
            playsinline: '1',
            modestbranding: '1',
            fs: props.hideControls ? '0' : '1',
            iv_load_policy: '3',
            disablekb: props.hideControls ? '1' : '0',
            controls: props.hideControls ? '0' : '1',
        });
        return `${base}?${params.toString()}`;
    } else if (videoType.value === 'vimeo') {
        const videoId = extractVimeoId(props.videoUrl);
        // Configuração minimalista - apenas play/pause
        const base = `https://player.vimeo.com/video/${videoId}`;
        const params = new URLSearchParams({ 
            autoplay: '1', 
            title: '0', 
            byline: '0', 
            portrait: '0',
            badge: '0',
            autopause: '0'
        });
        return `${base}?${params.toString()}`;
    } else {
        return props.videoUrl;
    }
});

// Utility functions
function extractYouTubeId(url) {
    const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
    const match = url.match(regExp);
    return (match && match[2].length === 11) ? match[2] : null;
}

function extractVimeoId(url) {
    const regExp = /(?:vimeo)\.com.*(?:videos|video|channels|)\/([\d]+)/i;
    const match = url.match(regExp);
    return match ? match[1] : null;
}

// Modal functions
function openModal() {
    isModalOpen.value = true;
    isLoading.value = true;
    document.body.style.overflow = 'hidden';
    emit('open');
    
    nextTick(() => {
        setupFocusTrap();
        if (videoRef.value) {
            videoRef.value.addEventListener('load', onVideoLoad);
            videoRef.value.addEventListener('loadeddata', onVideoLoad);
        }
    });
}

function closeModal() {
    isModalOpen.value = false;
    isLoading.value = false;
    videoLoaded.value = false;
    document.body.style.overflow = null;
    emit('close');
    
    // Reset video
    if (videoRef.value) {
        videoRef.value.removeEventListener('load', onVideoLoad);
        videoRef.value.removeEventListener('loadeddata', onVideoLoad);
    }
}

function onVideoLoad() {
    isLoading.value = false;
    videoLoaded.value = true;
    emit('loaded');
}

// Keyboard navigation
function handleKeyDown(event) {
    if (event.key === 'Escape' && isModalOpen.value) {
        event.preventDefault();
        closeModal();
    } else if (event.key === 'Enter' || event.key === ' ') {
        if (event.target === thumbnailRef.value || event.target === playButtonRef.value) {
            event.preventDefault();
            openModal();
        }
    }
}

// Focus trap
function setupFocusTrap() {
    const modal = modalRef.value;
    if (!modal) return;
    
    const focusableElements = modal.querySelectorAll(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
    );
    
    const firstElement = focusableElements[0];
    const lastElement = focusableElements[focusableElements.length - 1];
    
    function trapTab(event) {
        if (event.key === 'Tab') {
            if (event.shiftKey) {
                if (document.activeElement === firstElement) {
                    event.preventDefault();
                    lastElement?.focus();
                }
            } else {
                if (document.activeElement === lastElement) {
                    event.preventDefault();
                    firstElement?.focus();
                }
            }
        }
    }
    
    modal.addEventListener('keydown', trapTab);
    firstElement?.focus();
}

// Lifecycle hooks
onMounted(() => {
    document.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeyDown);
    document.body.style.overflow = null;
});
</script>

<template>
    <!-- Video Thumbnail -->
    <div class="relative group cursor-pointer" @click="openModal">
        <!-- Thumbnail Image -->
        <div 
            ref="thumbnailRef"
            class="relative aspect-video rounded-2xl overflow-hidden shadow-xl bg-gray-100 transition-transform duration-300 group-hover:scale-105 focus:outline-none focus:ring-4 focus:ring-emerald-500 focus:ring-opacity-50"
            tabindex="0"
            role="button"
            :aria-label="`Reproduzir vídeo: ${title}`"
            @keydown="handleKeyDown"
        >
            <img 
                :src="thumbnailUrl || '/images/thumbnail-cobraplus.png'" 
                :alt="`Thumbnail do vídeo: ${title}`"
                class="w-full h-full object-cover"
                loading="lazy"
                @error="(e) => { e.target.src = '/images/thumbnail-cobraplus.png'; }"
            />
            
            <!-- Overlay -->
            <div class="absolute inset-0 bg-black bg-opacity-20 group-hover:bg-opacity-30 transition-all duration-300"></div>
            
            <!-- Play Button -->
            <div 
                ref="playButtonRef"
                class="absolute inset-0 flex items-center justify-center"
                tabindex="-1"
            >
                <div class="w-16 h-16 md:w-20 md:h-20 bg-white bg-opacity-90 rounded-full flex items-center justify-center shadow-lg transform transition-all duration-300 group-hover:scale-110 group-hover:bg-opacity-100">
                    <svg 
                        class="w-6 h-6 md:w-8 md:h-8 text-emerald-600 ml-1" 
                        fill="currentColor" 
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </div>
            </div>
        </div>
        
        <!-- Title -->
        <h3 class="mt-4 text-xl font-bold text-gray-900 text-center">{{ title }}</h3>
    </div>

    <!-- Modal -->
    <Teleport to="body">
        <Transition
            enter-active-class="ease-out duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div 
                v-if="isModalOpen"
                ref="modalRef"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                :aria-label="`Modal de vídeo: ${title}`"
            >
                <!-- Backdrop -->
                <div 
                    class="absolute inset-0 bg-black bg-opacity-80 backdrop-blur-sm"
                    @click="closeModal"
                ></div>
                
                <!-- Modal Content -->
                <Transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="ease-in duration-200"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div 
                        v-if="isModalOpen"
                        class="relative w-full max-w-4xl max-h-[80vh] bg-black rounded-2xl overflow-hidden shadow-2xl"
                    >
                        <!-- Close Button -->
                        <button
                            @click="closeModal"
                            class="absolute top-4 right-4 z-10 w-10 h-10 bg-black bg-opacity-50 text-white rounded-full hover:bg-opacity-70 transition-all duration-200 flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50"
                            aria-label="Fechar modal de vídeo"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                        
                        <!-- Loading Spinner -->
                        <div 
                            v-if="isLoading"
                            class="aspect-video flex items-center justify-center"
                        >
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                                <p class="mt-4 text-white text-sm">Carregando vídeo...</p>
                            </div>
                        </div>
                        
                        <!-- Video Content -->
                        <div 
                            v-show="!isLoading"
                            class="aspect-video"
                        >
                            <!-- YouTube/Vimeo Embed -->
                            <iframe
                                v-if="videoType === 'youtube' || videoType === 'vimeo'"
                                ref="videoRef"
                                :src="embedUrl"
                                class="w-full h-full"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope"
                                allowfullscreen
                                :title="title"
                                @load="onVideoLoad"
                            ></iframe>
                            
                            <!-- Local Video -->
                            <video
                                v-else
                                ref="videoRef"
                                :src="props.videoUrl"
                                class="w-full h-full object-contain"
                                controls
                                autoplay
                                :aria-label="title"
                                @loadeddata="onVideoLoad"
                            >
                                Seu navegador não suporta o elemento de vídeo.
                            </video>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>