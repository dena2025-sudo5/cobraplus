<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6 max-w-6xl mx-auto">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Executar Campanha</h1>
                        <p class="text-gray-600 mt-2">{{ campaign?.name }}</p>
                    </div>
                    <a :href="`/campaigns/${campaign?.id}`" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Voltar
                    </a>
                </div>
            </div>

            <!-- Formulário de Execução -->
            <form @submit.prevent="submit" class="space-y-8">
                <!-- Tipo de Mensagem -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Tipo de Mensagem</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <label class="relative">
                            <input v-model="form.message_type" type="radio" value="text" 
                                   class="sr-only peer">
                            <div class="border-2 border-gray-200 rounded-lg p-4 cursor-pointer hover:border-emerald-300 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-colors">
                                <div class="text-center">
                                    <i class="fas fa-comment text-2xl text-emerald-600 mb-2"></i>
                                    <p class="font-medium text-gray-900">Texto</p>
                                    <p class="text-sm text-gray-500">Apenas mensagem de texto</p>
                                </div>
                            </div>
                        </label>

                        <label class="relative">
                            <input v-model="form.message_type" type="radio" value="image" 
                                   class="sr-only peer">
                            <div class="border-2 border-gray-200 rounded-lg p-4 cursor-pointer hover:border-emerald-300 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-colors">
                                <div class="text-center">
                                    <i class="fas fa-image text-2xl text-emerald-600 mb-2"></i>
                                    <p class="font-medium text-gray-900">Imagem</p>
                                    <p class="text-sm text-gray-500">Enviar foto com legenda</p>
                                </div>
                            </div>
                        </label>

                        <label class="relative">
                            <input v-model="form.message_type" type="radio" value="document" 
                                   class="sr-only peer">
                            <div class="border-2 border-gray-200 rounded-lg p-4 cursor-pointer hover:border-emerald-300 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-colors">
                                <div class="text-center">
                                    <i class="fas fa-file-pdf text-2xl text-emerald-600 mb-2"></i>
                                    <p class="font-medium text-gray-900">Documento</p>
                                    <p class="text-sm text-gray-500">PDF, DOC, etc.</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div v-if="form.errors.message_type" class="text-red-600 text-sm">{{ form.errors.message_type }}</div>
                </div>

                <!-- Conteúdo da Mensagem -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Conteúdo da Mensagem</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ form.message_type === 'text' ? 'Mensagem' : 'Legenda/Texto' }}
                            </label>
                            <textarea v-model="form.message_text" rows="4" required
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                      placeholder="Digite sua mensagem aqui... Use {{nome}}, {{empresa}}, {{data}} para personalizar"></textarea>
                            <div v-if="form.errors.message_text" class="text-red-600 text-sm mt-1">{{ form.errors.message_text }}</div>
                            
                            <div class="text-xs text-gray-500 mt-2">
                                <strong>Variáveis disponíveis:</strong> {{nome}}, {{empresa}}, {{email}}, {{telefone}}, {{data}}, {{hora}}
                            </div>
                        </div>

                        <!-- Upload de Arquivo -->
                        <div v-if="form.message_type !== 'text'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ form.message_type === 'image' ? 'Imagem' : 'Documento' }}
                            </label>
                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-emerald-400 transition-colors">
                                <input ref="fileInput" @change="handleFileUpload" type="file" 
                                       :accept="form.message_type === 'image' ? 'image/*' : '.pdf,.doc,.docx,.txt'"
                                       class="hidden">
                                
                                <div v-if="!selectedFile" @click="$refs.fileInput.click()" class="cursor-pointer">
                                    <i :class="form.message_type === 'image' ? 'fas fa-image' : 'fas fa-file-upload'" 
                                       class="text-4xl text-gray-400 mb-2"></i>
                                    <p class="text-gray-600">
                                        Clique para selecionar {{ form.message_type === 'image' ? 'uma imagem' : 'um documento' }}
                                    </p>
                                    <p class="text-sm text-gray-500 mt-1">
                                        {{ form.message_type === 'image' ? 'JPG, PNG, GIF (máx. 5MB)' : 'PDF, DOC, DOCX, TXT (máx. 5MB)' }}
                                    </p>
                                </div>

                                <div v-else class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i :class="form.message_type === 'image' ? 'fas fa-image' : 'fas fa-file'" 
                                           class="text-emerald-600 mr-2"></i>
                                        <span class="text-gray-900">{{ selectedFile.name }}</span>
                                    </div>
                                    <button type="button" @click="removeFile" 
                                            class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div v-if="form.errors.media_file" class="text-red-600 text-sm mt-1">{{ form.errors.media_file }}</div>

                            <!-- Caption para mídia -->
                            <div v-if="form.message_type !== 'text'" class="mt-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Legenda (opcional)</label>
                                <input v-model="form.media_caption" type="text" 
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                       placeholder="Legenda para o arquivo...">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Seleção de Clientes -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Selecionar Clientes</h3>
                        <div class="space-x-2">
                            <button type="button" @click="selectAll" 
                                    class="text-emerald-600 hover:text-emerald-800 text-sm font-medium">
                                Selecionar Todos
                            </button>
                            <button type="button" @click="deselectAll" 
                                    class="text-gray-600 hover:text-gray-800 text-sm font-medium">
                                Desmarcar Todos
                            </button>
                        </div>
                    </div>

                    <!-- Filtro de busca -->
                    <div class="mb-4">
                        <input v-model="searchTerm" type="text" placeholder="Buscar clientes..." 
                               class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <!-- Lista de clientes -->
                    <div v-if="filteredCustomers?.length > 0" class="max-h-96 overflow-y-auto border border-gray-200 rounded-lg">
                        <div v-for="customer in filteredCustomers" :key="customer.id" 
                             class="border-b border-gray-200 last:border-b-0">
                            <label class="flex items-center p-4 hover:bg-gray-50 cursor-pointer">
                                <input v-model="form.customer_ids" :value="customer.id" type="checkbox" 
                                       class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500 mr-3">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="font-medium text-gray-900">{{ customer.name }}</p>
                                            <p v-if="customer.phone" class="text-sm text-gray-600">
                                                <i class="fab fa-whatsapp mr-1"></i>{{ customer.phone }}
                                            </p>
                                            <p v-else class="text-sm text-red-600">
                                                <i class="fas fa-exclamation-triangle mr-1"></i>Telefone não informado
                                            </p>
                                        </div>
                                        <div v-if="customer.email" class="text-sm text-gray-500">
                                            {{ customer.email }}
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div v-else class="text-center py-8 text-gray-500">
                        <i class="fas fa-users text-3xl mb-2"></i>
                        <p>{{ searchTerm ? 'Nenhum cliente encontrado' : 'Nenhum cliente cadastrado' }}</p>
                    </div>

                    <div v-if="form.errors.customer_ids" class="text-red-600 text-sm mt-2">{{ form.errors.customer_ids }}</div>
                    <div v-if="form.errors.customers" class="text-red-600 text-sm mt-2">{{ form.errors.customers }}</div>
                </div>

                <!-- Resumo da Execução -->
                <div v-if="form.customer_ids?.length > 0" class="bg-emerald-50 border border-emerald-200 rounded-lg p-4">
                    <div class="flex items-center mb-2">
                        <i class="fas fa-info-circle text-emerald-600 mr-2"></i>
                        <h4 class="font-medium text-emerald-900">Resumo da Execução</h4>
                    </div>
                    <p class="text-emerald-800">
                        <strong>{{ form.customer_ids.length }}</strong> cliente(s) selecionado(s) receberão 
                        <strong>{{ getMessageTypeLabel() }}</strong>
                    </p>
                    <p class="text-sm text-emerald-700 mt-1">
                        Tempo estimado: {{ estimatedTime }} minutos (com delay de 2s entre envios)
                    </p>
                </div>

                <!-- Botões de Ação -->
                <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a :href="`/campaigns/${campaign?.id}`" 
                       class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition-colors">
                        Cancelar
                    </a>
                    <button type="submit" :disabled="form.processing || form.customer_ids?.length === 0" 
                            class="bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white px-6 py-2 rounded-lg transition-colors">
                        <i class="fab fa-whatsapp mr-2"></i>
                        {{ form.processing ? 'Enviando...' : 'Executar Campanha' }}
                    </button>
                </div>
            </form>

            <!-- Toast de Notificação -->
            <div v-show="showToast" 
                 class="fixed top-4 right-4 bg-green-500 text-white p-4 rounded-lg shadow-lg z-50 max-w-md transition-all transform"
                 :class="showToast ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span>{{ toastMessage }}</span>
                    </div>
                    <button @click="showToast = false" class="text-white hover:text-gray-200 ml-4">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    campaign: {
        type: Object,
        default: () => ({})
    },
    customers: {
        type: Array,
        default: () => []
    }
})

const page = usePage()
const searchTerm = ref('')
const selectedFile = ref(null)
const fileInput = ref(null)
const showToast = ref(false)
const toastMessage = ref('')

const form = useForm({
    message_type: 'text',
    message_text: '',
    media_file: null,
    media_caption: '',
    customer_ids: []
})

const filteredCustomers = computed(() => {
    if (!searchTerm.value) return props.customers
    
    return props.customers?.filter(customer => 
        customer.name?.toLowerCase().includes(searchTerm.value.toLowerCase()) ||
        customer.email?.toLowerCase().includes(searchTerm.value.toLowerCase()) ||
        customer.phone?.includes(searchTerm.value)
    ) || []
})

const estimatedTime = computed(() => {
    const count = form.customer_ids?.length || 0
    return Math.ceil(count * 2 / 60) // 2 segundos por envio
})

const selectAll = () => {
    form.customer_ids = filteredCustomers.value?.map(c => c.id) || []
}

const deselectAll = () => {
    form.customer_ids = []
}

const handleFileUpload = (event) => {
    const file = event.target.files[0]
    if (file) {
        selectedFile.value = file
        form.media_file = file
    }
}

const removeFile = () => {
    selectedFile.value = null
    form.media_file = null
    if (fileInput.value) {
        fileInput.value.value = ''
    }
}

const getMessageTypeLabel = () => {
    switch (form.message_type) {
        case 'text': return 'mensagem de texto'
        case 'image': return 'imagem'
        case 'document': return 'documento'
        default: return 'mensagem'
    }
}

const submit = () => {
    form.post(`/campaigns/${props.campaign?.id}/execute`, {
        onSuccess: () => {
            toastMessage.value = 'Campanha executada com sucesso!'
            showToast.value = true
            setTimeout(() => showToast.value = false, 4000)
        },
        onError: () => {
            toastMessage.value = 'Erro ao executar campanha. Verifique os dados.'
            showToast.value = true
            setTimeout(() => showToast.value = false, 4000)
        }
    })
}

// Verificar flash messages
onMounted(() => {
    if (page.props?.flash?.success) {
        toastMessage.value = page.props.flash.success
        showToast.value = true
        setTimeout(() => showToast.value = false, 4000)
    }
})
</script>