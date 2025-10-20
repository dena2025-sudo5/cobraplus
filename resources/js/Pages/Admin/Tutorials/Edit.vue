<template>
    <DesktopLayout>
        <div class="bg-gradient-to-br from-slate-50 to-blue-50 min-h-screen py-6">
            <div class="max-w-4xl mx-auto px-4">
                <!-- Header -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Editar Tutorial</h1>
                        <p class="text-gray-600 mt-2">{{ tutorial.title }}</p>
                    </div>
                    <Link href="/admin/tutorials" 
                          class="text-gray-600 hover:text-gray-900 transition-colors inline-flex items-center space-x-2">
                        <i class="fas fa-arrow-left"></i>
                        <span>Voltar</span>
                    </Link>
                </div>

                <!-- Preview Atual -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Conteúdo Atual</h3>
                    <div class="flex items-start space-x-4">
                        <div class="h-32 w-48 bg-gray-100 rounded-lg flex-shrink-0 overflow-hidden">
                            <img v-if="tutorial.thumbnail_url" 
                                 :src="tutorial.thumbnail_url" 
                                 :alt="tutorial.title"
                                 class="h-32 w-48 object-cover"
                                 @error="console.log('Erro ao carregar imagem:', $event.target.src)"
                                 @load="console.log('Imagem carregada com sucesso:', $event.target.src)">
                            <div v-else class="h-32 w-48 bg-gray-200 flex items-center justify-center">
                                <i class="fas fa-video text-gray-400 text-2xl"></i>
                                <span class="text-xs text-gray-500 ml-2">Sem thumbnail</span>
                            </div>
                        </div>
                        <div class="flex-1">
                            <h4 class="font-semibold text-gray-900">{{ tutorial.title }}</h4>
                            <p class="text-sm text-gray-600 mt-1">{{ tutorial.description }}</p>
                            
                            <!-- Vídeo Atual -->
                            <div class="mt-3">
                                <div v-if="tutorial.type === 'upload' && tutorial.video_path" class="text-sm">
                                    <span class="text-gray-600">Vídeo:</span>
                                    <span class="text-green-600 ml-1">Arquivo enviado</span>
                                </div>
                                <div v-else-if="tutorial.video_url" class="text-sm">
                                    <span class="text-gray-600">Vídeo:</span>
                                    <a :href="tutorial.video_url" target="_blank" class="text-blue-600 hover:text-blue-800 ml-1 break-all">
                                        {{ tutorial.video_url }}
                                    </a>
                                </div>
                                <div v-else class="text-sm text-red-600">
                                    Nenhum vídeo configurado
                                </div>
                            </div>
                            
                            <div class="flex items-center space-x-4 mt-2 text-xs text-gray-500">
                                <span v-if="tutorial.category">
                                    <i class="fas fa-tag mr-1"></i>{{ tutorial.category }}
                                </span>
                                <span v-if="tutorial.formatted_duration">
                                    <i class="fas fa-clock mr-1"></i>{{ tutorial.formatted_duration }}
                                </span>
                                <span>
                                    <i class="fas fa-eye mr-1"></i>{{ tutorial.views_count }} visualizações
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Formulário -->
                <form @submit.prevent="submitForm" class="space-y-6">
                    <!-- Informações Básicas -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Informações Básicas</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Título do Tutorial *
                                </label>
                                <input 
                                    type="text" 
                                    v-model="form.title"
                                    required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Descrição *
                                </label>
                                <textarea 
                                    v-model="form.description"
                                    required
                                    rows="4"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                ></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Categoria
                                </label>
                                <input 
                                    type="text" 
                                    v-model="form.category"
                                    list="categories"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                                <datalist id="categories">
                                    <option v-for="category in categories" :key="category" :value="category"></option>
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Ordem de Exibição
                                </label>
                                <input 
                                    type="number" 
                                    v-model="form.sort_order"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Duração (segundos)
                                </label>
                                <input 
                                    type="number" 
                                    v-model="form.duration_seconds"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Status *
                                </label>
                                <select 
                                    v-model="form.status"
                                    required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                                    <option value="active">Ativo</option>
                                    <option value="inactive">Inativo</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Vídeo -->
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Vídeo</h3>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tipo de Vídeo *
                            </label>
                            <div class="flex space-x-4">
                                <label class="flex items-center">
                                    <input 
                                        type="radio" 
                                        v-model="form.type" 
                                        value="upload"
                                        class="mr-2"
                                    >
                                    <span>Upload de Arquivo</span>
                                </label>
                                <label class="flex items-center">
                                    <input 
                                        type="radio" 
                                        v-model="form.type" 
                                        value="youtube"
                                        class="mr-2"
                                    >
                                    <span>YouTube</span>
                                </label>
                                <label class="flex items-center">
                                    <input 
                                        type="radio" 
                                        v-model="form.type" 
                                        value="vimeo"
                                        class="mr-2"
                                    >
                                    <span>Vimeo</span>
                                </label>
                            </div>
                        </div>

                        <!-- Upload de Arquivo -->
                        <div v-if="form.type === 'upload'" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Substituir Arquivo de Vídeo
                                </label>
                                <input 
                                    type="file" 
                                    @change="handleVideoFile"
                                    accept="video/mp4,video/avi,video/quicktime,video/x-msvideo"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                                <p class="text-xs text-gray-500 mt-1">
                                    Deixe em branco para manter o arquivo atual. Formatos aceitos: MP4, AVI, MOV. Tamanho máximo: 100MB
                                </p>
                            </div>
                        </div>

                        <!-- Link Externo -->
                        <div v-else class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    URL do Vídeo *
                                </label>
                                <input 
                                    type="url" 
                                    v-model="form.video_url"
                                    :required="form.type !== 'upload'"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    :placeholder="form.type === 'youtube' ? 'https://www.youtube.com/watch?v=...' : 'https://vimeo.com/...'"
                                >
                                <!-- Preview da URL atual se não foi alterada -->
                                <div v-if="tutorial.video_url && form.video_url === tutorial.video_url" class="mt-2 p-3 bg-green-50 rounded-lg border border-green-200">
                                    <p class="text-sm text-green-700">
                                        <i class="fas fa-check mr-1"></i>URL atual carregada
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Thumbnail -->
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Substituir Imagem de Capa (Thumbnail)
                            </label>
                            
                            <!-- Preview da thumbnail atual -->
                            <div v-if="tutorial.thumbnail_url" class="mb-3 p-3 bg-gray-50 rounded-lg border">
                                <p class="text-sm text-gray-600 mb-2">Thumbnail atual:</p>
                                <img :src="tutorial.thumbnail_url" 
                                     :alt="tutorial.title"
                                     class="h-20 w-32 object-cover rounded border">
                            </div>
                            
                            <input 
                                type="file" 
                                @change="handleThumbnail"
                                accept="image/jpeg,image/png,image/jpg"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                            <p class="text-xs text-gray-500 mt-1">
                                Deixe em branco para manter a imagem atual. Formatos aceitos: JPG, PNG. Tamanho máximo: 2MB
                            </p>
                        </div>
                    </div>

                    <!-- Botões -->
                    <div class="flex items-center justify-end space-x-4">
                        <Link href="/admin/tutorials" 
                              class="px-6 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Cancelar
                        </Link>
                        <button 
                            type="submit"
                            :disabled="processing"
                            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors disabled:opacity-50"
                        >
                            <span v-if="processing">Salvando...</span>
                            <span v-else>Salvar Alterações</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    tutorial: Object,
    categories: Array
})

const form = reactive({
    title: props.tutorial.title,
    description: props.tutorial.description,
    type: props.tutorial.type,
    video_url: props.tutorial.video_url || '',
    video_file: null,
    thumbnail: null,
    category: props.tutorial.category || '',
    sort_order: props.tutorial.sort_order,
    status: props.tutorial.status,
    duration_seconds: props.tutorial.duration_seconds
})

const processing = ref(false)

const handleVideoFile = (event) => {
    form.video_file = event.target.files[0]
}

const handleThumbnail = (event) => {
    form.thumbnail = event.target.files[0]
}

const submitForm = () => {
    processing.value = true
    
    const formData = new FormData()
    formData.append('_method', 'PUT')
    
    // Adicionar campos de texto
    Object.keys(form).forEach(key => {
        if (form[key] !== null && form[key] !== '' && key !== 'video_file' && key !== 'thumbnail') {
            formData.append(key, form[key])
        }
    })
    
    // Adicionar arquivos se selecionados
    if (form.video_file) {
        formData.append('video_file', form.video_file)
    }
    if (form.thumbnail) {
        formData.append('thumbnail', form.thumbnail)
    }
    
    router.post(`/admin/tutorials/${props.tutorial.id}`, formData, {
        onSuccess: () => {
            // Redireciona automaticamente para a lista
        },
        onError: (errors) => {
            console.error('Erro ao atualizar tutorial:', errors)
        },
        onFinish: () => {
            processing.value = false
        }
    })
}
</script>