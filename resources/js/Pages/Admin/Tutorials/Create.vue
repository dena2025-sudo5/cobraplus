<template>
    <DesktopLayout>
        <div class="bg-gradient-to-br from-slate-50 to-blue-50 min-h-screen py-6">
            <div class="max-w-4xl mx-auto px-4">
                <!-- Header -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Novo Tutorial</h1>
                        <p class="text-gray-600 mt-2">Crie um novo vídeo tutorial para a plataforma</p>
                    </div>
                    <Link href="/admin/tutorials" 
                          class="text-gray-600 hover:text-gray-900 transition-colors inline-flex items-center space-x-2">
                        <i class="fas fa-arrow-left"></i>
                        <span>Voltar</span>
                    </Link>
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
                                    placeholder="Ex: Como criar uma campanha WhatsApp"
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
                                    placeholder="Descreva brevemente o conteúdo do tutorial..."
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
                                    placeholder="Ex: Configurações, Campanhas, Relatórios"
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
                                    placeholder="0"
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
                                    placeholder="120"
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
                                    Arquivo de Vídeo *
                                </label>
                                <input 
                                    type="file" 
                                    @change="handleVideoFile"
                                    accept="video/mp4,video/avi,video/quicktime,video/x-msvideo"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                >
                                <p class="text-xs text-gray-500 mt-1">
                                    Formatos aceitos: MP4, AVI, MOV. Tamanho máximo: 8MB
                                </p>
                                <div class="mt-2 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                                    <p class="text-sm text-yellow-700">
                                        <i class="fas fa-lightbulb mr-2"></i>
                                        <strong>Dica:</strong> Para vídeos maiores que 8MB, use YouTube ou Vimeo e cole o link na opção correspondente.
                                    </p>
                                </div>
                                <div v-if="videoUploadError" class="mt-2 p-3 bg-red-50 border border-red-200 rounded-lg">
                                    <p class="text-sm text-red-600">
                                        <i class="fas fa-exclamation-triangle mr-2"></i>
                                        {{ videoUploadError }}
                                    </p>
                                </div>
                                <div v-if="videoUploadInfo" class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                    <p class="text-sm text-blue-600">
                                        <i class="fas fa-info-circle mr-2"></i>
                                        {{ videoUploadInfo }}
                                    </p>
                                </div>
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
                            </div>
                        </div>

                        <!-- Thumbnail -->
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Imagem de Capa (Thumbnail)
                            </label>
                            <input 
                                type="file" 
                                @change="handleThumbnail"
                                accept="image/jpeg,image/png,image/jpg"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            >
                            <p class="text-xs text-gray-500 mt-1">
                                Formatos aceitos: JPG, PNG. Tamanho máximo: 2MB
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
                            <span v-if="processing">Criando...</span>
                            <span v-else>Criar Tutorial</span>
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
    categories: Array
})

const form = reactive({
    title: '',
    description: '',
    type: 'upload',
    video_url: '',
    video_file: null,
    thumbnail: null,
    category: '',
    sort_order: null,
    status: 'active',
    duration_seconds: null
})

const processing = ref(false)
const videoUploadError = ref('')
const videoUploadInfo = ref('')

const handleVideoFile = (event) => {
    const file = event.target.files[0]
    videoUploadError.value = ''
    videoUploadInfo.value = ''
    
    if (file) {
        // Verificar tamanho do arquivo - LIMITE REPLIT: 8MB máximo
        const maxSize = 8 * 1024 * 1024 // 8MB devido ao limite do Replit
        if (file.size > maxSize) {
            videoUploadError.value = `Arquivo muito grande! O tamanho é ${(file.size / 1024 / 1024).toFixed(1)}MB. O Replit tem limite de 8MB para upload. Use YouTube ou Vimeo para vídeos maiores.`
            event.target.value = ''
            form.video_file = null
            return
        }
        
        // Verificar formato
        const allowedTypes = ['video/mp4', 'video/avi', 'video/quicktime', 'video/x-msvideo']
        if (!allowedTypes.includes(file.type)) {
            videoUploadError.value = 'Formato não suportado. Use apenas MP4, AVI ou MOV.'
            event.target.value = ''
            form.video_file = null
            return
        }
        
        // Sucesso
        form.video_file = file
        videoUploadInfo.value = `Arquivo selecionado: ${file.name} (${(file.size / 1024 / 1024).toFixed(1)}MB)`
    }
}

const handleThumbnail = (event) => {
    const file = event.target.files[0]
    
    if (file) {
        // Verificar tamanho (2MB máximo)
        if (file.size > 2 * 1024 * 1024) {
            alert('Imagem muito grande! Máximo 2MB permitido.')
            event.target.value = ''
            return
        }
        
        form.thumbnail = file
    }
}

const submitForm = () => {
    // Verificações finais antes do envio
    if (form.type === 'upload' && !form.video_file) {
        videoUploadError.value = 'Por favor, selecione um arquivo de vídeo.'
        return
    }
    
    if (videoUploadError.value) {
        videoUploadError.value = 'Por favor, corrija os erros antes de continuar.'
        return
    }
    
    processing.value = true
    
    const formData = new FormData()
    
    // Adicionar campos de texto
    Object.keys(form).forEach(key => {
        if (form[key] !== null && form[key] !== '' && key !== 'video_file' && key !== 'thumbnail') {
            formData.append(key, form[key])
        }
    })
    
    // Adicionar arquivos
    if (form.video_file) {
        formData.append('video_file', form.video_file)
    }
    if (form.thumbnail) {
        formData.append('thumbnail', form.thumbnail)
    }
    
    router.post('/admin/tutorials', formData, {
        onSuccess: () => {
            videoUploadInfo.value = 'Tutorial criado com sucesso!'
        },
        onError: (errors) => {
            console.error('Erro ao criar tutorial:', errors)
            if (errors.video_file) {
                videoUploadError.value = errors.video_file[0] || 'Erro no upload do vídeo'
            }
        },
        onFinish: () => {
            processing.value = false
        }
    })
}
</script>