<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">WhatsApp</h1>
                        <p class="text-gray-600 mt-1">Gerencie sua conexão e teste mensagens</p>
                    </div>
                    <div class="mt-4 sm:mt-0 flex items-center space-x-3">
                        <div v-if="connectionStatus" :class="getStatusClass(connectionStatus)" 
                             class="px-3 py-1 rounded-full text-sm font-medium">
                            <i :class="getStatusIcon(connectionStatus)" class="mr-2"></i>
                            {{ getStatusText(connectionStatus) }}
                        </div>
                        <button @click="testConnection" 
                                :disabled="isLoading"
                                class="bg-emerald-600 hover:bg-emerald-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors">
                            <i v-if="isLoading" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-plug mr-2"></i>
                            Testar Conexão
                        </button>
                    </div>
                </div>
                
                <!-- Abas -->
                <div class="border-b border-gray-200 mb-8">
                    <nav class="-mb-px flex space-x-8">
                        <button
                            @click="activeTab = 'connection'"
                            :class="[
                                'whitespace-nowrap pb-2 px-1 border-b-2 font-medium text-sm',
                                activeTab === 'connection' ? 'border-emerald-500 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                            ]"
                        >
                            <i class="fas fa-plug mr-2"></i>
                            Conexão
                        </button>
                        <button
                            @click="activeTab = 'tests'"
                            :class="[
                                'whitespace-nowrap pb-2 px-1 border-b-2 font-medium text-sm',
                                activeTab === 'tests' ? 'border-emerald-500 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                            ]"
                        >
                            <i class="fas fa-paper-plane mr-2"></i>
                            Teste de Mensagens
                        </button>
                    </nav>
                </div>
            </div>

            <!-- Aba de Conexão -->
            <div v-show="activeTab === 'connection'" class="max-w-2xl mx-auto">
                <!-- Status e QR Code -->
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <div class="flex items-center mb-6">
                        <div class="p-3 bg-blue-100 rounded-lg mr-4">
                            <i class="fas fa-qrcode text-blue-600 text-2xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Sua Instância WhatsApp</h3>
                            <p class="text-gray-600">Conecte sua conta pessoal escaneando o QR Code</p>
                        </div>
                    </div>

                    <!-- QR Code Area -->
                    <div class="text-center mb-6">
                        <div v-if="currentQrCode" class="inline-block p-4 bg-white border-2 border-gray-200 rounded-lg">
                            <img :src="currentQrCode" alt="QR Code WhatsApp" class="w-64 h-64 mx-auto">
                            <p class="text-sm text-gray-600 mt-2">Escaneie com seu WhatsApp</p>
                            <div v-if="isPolling" class="mt-2 text-xs text-blue-600">
                                <i class="fas fa-sync fa-spin mr-1"></i>
                                Buscando QR Code... (a cada 30s)
                            </div>
                            <div v-if="isCheckingConnection" class="mt-2 text-xs text-green-600">
                                <i class="fas fa-search fa-spin mr-1"></i>
                                Aguardando você escanear... (verificando automaticamente)
                            </div>
                        </div>
                        <div v-else-if="connectionStatus === 'connected' || connectionStatus === 'open'" class="p-8 bg-green-50 rounded-lg">
                            <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                            <h4 class="text-lg font-semibold text-green-800">WhatsApp Conectado!</h4>
                            <p class="text-green-600">Sua conta está conectada e pronta para uso</p>
                        </div>
                        <div v-else-if="!hasGlobalConfig" class="p-8 bg-yellow-50 rounded-lg">
                            <i class="fas fa-exclamation-triangle text-yellow-500 text-4xl mb-4"></i>
                            <h4 class="text-lg font-semibold text-yellow-800">Configuração Necessária</h4>
                            <p class="text-yellow-700">O administrador precisa configurar a API Evolution em "Configurações > WhatsApp" primeiro</p>
                        </div>
                        <div v-else class="p-8 bg-gray-50 rounded-lg">
                            <i class="fas fa-mobile-alt text-gray-400 text-4xl mb-4"></i>
                            <h4 class="text-lg font-semibold text-gray-700">Aguardando Conexão</h4>
                            <p class="text-gray-600 mb-2">Clique no botão abaixo para gerar seu QR Code pessoal</p>
                            <p v-if="instanceName" class="text-sm text-gray-500 mb-4">Instância: {{ instanceName }}</p>
                            <button @click="generateQRCode" 
                                    :disabled="isLoading || !hasGlobalConfig || isPolling"
                                    class="mt-4 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors">
                                <i v-if="isLoading || isPolling" class="fas fa-spinner fa-spin mr-2"></i>
                                <i v-else class="fas fa-qrcode mr-2"></i>
                                {{ isPolling ? 'Aguardando QR Code...' : 'Gerar QR Code' }}
                            </button>
                        </div>
                    </div>

                    <!-- Info da Conta Conectada -->
                    <div v-if="accountInfo && (accountInfo.phone || accountInfo.name) && (connectionStatus === 'connected' || connectionStatus === 'open')" class="bg-gray-50 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-900 mb-2">Sua Conta WhatsApp:</h4>
                        <div class="space-y-1 text-sm text-gray-600">
                            <p><strong>Número:</strong> {{ accountInfo?.phone || 'Não disponível' }}</p>
                            <p><strong>Nome:</strong> {{ accountInfo?.name || 'Não disponível' }}</p>
                            <p v-if="instanceName"><strong>Instância:</strong> {{ instanceName }}</p>
                            <p><strong>Status:</strong> 
                                <span class="text-green-600 font-medium">Conectado</span>
                            </p>
                        </div>
                        <button @click="disconnectWhatsApp" 
                                class="mt-3 text-red-600 hover:text-red-800 text-sm font-medium">
                            <i class="fas fa-sign-out-alt mr-1"></i>
                            Desconectar WhatsApp
                        </button>
                    </div>
                </div>
            </div>

            <!-- Aba de Testes de Mensagens -->
            <div v-show="activeTab === 'tests'" class="max-w-4xl mx-auto">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Teste de Mensagem de Texto -->
                    <div class="bg-white rounded-lg shadow-lg p-6">
                        <div class="flex items-center mb-6">
                            <div class="p-3 bg-green-100 rounded-lg mr-4">
                                <i class="fas fa-comment text-green-600 text-2xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Teste de Mensagem de Texto</h3>
                                <p class="text-gray-600">Envie uma mensagem de texto para testar a conectividade</p>
                            </div>
                        </div>

                        <form @submit.prevent="sendTestMessage" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Número de Telefone
                                </label>
                                <input
                                    v-model="testMessage.phone"
                                    type="text"
                                    placeholder="55 (11) 99999-9999"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                    :disabled="isSendingTest"
                                    required
                                />
                                <p class="text-xs text-gray-500 mt-1">Digite com DDD, incluindo o código do país (55)</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Mensagem
                                </label>
                                <textarea
                                    v-model="testMessage.text"
                                    rows="4"
                                    placeholder="Digite sua mensagem de teste aqui..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                    :disabled="isSendingTest"
                                    required
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                :disabled="isSendingTest || (connectionStatus !== 'connected' && connectionStatus !== 'open')"
                                class="w-full bg-green-600 hover:bg-green-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors"
                            >
                                <i v-if="isSendingTest" class="fas fa-spinner fa-spin mr-2"></i>
                                <i v-else class="fas fa-paper-plane mr-2"></i>
                                {{ isSendingTest ? 'Enviando...' : 'Enviar Mensagem de Texto' }}
                            </button>

                            <p v-if="connectionStatus !== 'connected' && connectionStatus !== 'open'" class="text-sm text-yellow-600 text-center">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                WhatsApp deve estar conectado para enviar mensagens de teste
                            </p>
                        </form>
                    </div>

                    <!-- Teste de Imagem/Documento -->
                    <div class="bg-white rounded-lg shadow-lg p-6">
                        <div class="flex items-center mb-6">
                            <div class="p-3 bg-blue-100 rounded-lg mr-4">
                                <i class="fas fa-file-image text-blue-600 text-2xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Teste de Imagem/Documento</h3>
                                <p class="text-gray-600">Envie uma imagem ou documento para teste</p>
                            </div>
                        </div>

                        <form @submit.prevent="sendTestFile" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Número de Telefone
                                </label>
                                <input
                                    v-model="testFile.phone"
                                    type="text"
                                    placeholder="55 (11) 99999-9999"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                    :disabled="isSendingFile"
                                    required
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Arquivo (Imagem/Documento)
                                </label>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    @change="handleFileChange"
                                    accept="image/*,.pdf,.doc,.docx,.txt"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                    :disabled="isSendingFile"
                                    required
                                />
                                <p class="text-xs text-gray-500 mt-1">Suporte: Imagens (JPG, PNG), PDF, DOC, TXT (máx. 5MB)</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Legenda (Opcional)
                                </label>
                                <textarea
                                    v-model="testFile.caption"
                                    rows="3"
                                    placeholder="Digite uma legenda para o arquivo..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                    :disabled="isSendingFile"
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                :disabled="isSendingFile || (connectionStatus !== 'connected' && connectionStatus !== 'open') || !selectedFile"
                                class="w-full bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors"
                            >
                                <i v-if="isSendingFile" class="fas fa-spinner fa-spin mr-2"></i>
                                <i v-else class="fas fa-upload mr-2"></i>
                                {{ isSendingFile ? 'Enviando...' : 'Enviar Arquivo' }}
                            </button>

                            <p v-if="connectionStatus !== 'connected' && connectionStatus !== 'open'" class="text-sm text-yellow-600 text-center">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                WhatsApp deve estar conectado para enviar arquivos de teste
                            </p>
                        </form>
                    </div>
                </div>

                <!-- Log de Testes -->
                <div v-if="testLogs.length > 0" class="mt-8 bg-white rounded-lg shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-history mr-2"></i>
                        Histórico de Testes
                    </h3>
                    <div class="space-y-3 max-h-64 overflow-y-auto">
                        <div
                            v-for="(log, index) in testLogs.slice().reverse()"
                            :key="index"
                            :class="[
                                'p-3 rounded-lg border-l-4',
                                log.success ? 'bg-green-50 border-green-400' : 'bg-red-50 border-red-400'
                            ]"
                        >
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center mb-1">
                                        <i :class="log.success ? 'fas fa-check-circle text-green-600' : 'fas fa-times-circle text-red-600'" class="mr-2"></i>
                                        <span class="font-medium text-sm">{{ log.type }}</span>
                                        <span class="text-xs text-gray-500 ml-2">{{ formatTime(log.timestamp) }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700">{{ log.message }}</p>
                                    <p class="text-xs text-gray-500">Para: {{ log.phone }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button @click="clearTestLogs" class="mt-3 text-sm text-gray-500 hover:text-red-600">
                        <i class="fas fa-trash mr-1"></i>
                        Limpar Histórico
                    </button>
                </div>
            </div>

            <!-- Informações Importantes -->
            <div class="mt-8 bg-blue-50 rounded-lg p-6">
                <div class="flex items-start">
                    <div class="p-2 bg-blue-100 rounded-lg mr-4">
                        <i class="fas fa-info-circle text-blue-600"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-blue-900 mb-3">Informações Importantes</h3>
                        <div class="space-y-3 text-sm text-blue-800">
                            <div class="flex items-start">
                                <span class="bg-blue-200 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold mr-3 mt-0.5">1</span>
                                <div>
                                    <strong>Instância Pessoal</strong>
                                    <p>Cada usuário conecta sua própria conta WhatsApp de forma independente</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <span class="bg-blue-200 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold mr-3 mt-0.5">2</span>
                                <div>
                                    <strong>Configurações Globais</strong>
                                    <p>A API Evolution foi configurada globalmente pelo administrador em "Configurações > WhatsApp"</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <span class="bg-blue-200 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold mr-3 mt-0.5">3</span>
                                <div>
                                    <strong>QR Code Único</strong>
                                    <p>Seu QR Code é único e conecta especificamente à sua conta WhatsApp</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <span class="bg-blue-200 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center text-xs font-bold mr-3 mt-0.5">4</span>
                                <div>
                                    <strong>Uso em Campanhas</strong>
                                    <p>Após conectar, você pode usar seu WhatsApp nas campanhas automáticas</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toast Success (Sistema + Flash) -->
        <div v-show="showSuccessToast || $page.props.flash?.success" 
             class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-300 transform z-50 slide-in-right">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span>{{ toastMessage || $page.props.flash?.success }}</span>
                <button @click="showSuccessToast = false" class="ml-3 text-green-200 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Toast Error (Sistema + Flash) -->
        <div v-show="showErrorToast || $page.props.flash?.error" 
             class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-300 transform z-50 slide-in-right">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span>{{ toastMessage || $page.props.flash?.error }}</span>
                <button @click="showErrorToast = false" class="ml-3 text-red-200 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Modal de Confirmação de Desconexão -->
        <div v-show="showDisconnectModal" 
             class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 modal-overlay"
             @click.self="cancelDisconnect">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 transform transition-all duration-300 modal-content">
                <!-- Header -->
                <div class="px-6 py-4 border-b border-gray-200 flex items-center">
                    <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center mr-3">
                        <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">Confirmar Desconexão</h3>
                </div>
                
                <!-- Body -->
                <div class="px-6 py-4">
                    <p class="text-gray-700 leading-relaxed">
                        <strong>Desconectar WhatsApp?</strong>
                    </p>
                    <p class="text-gray-600 mt-2">
                        Você precisará escanear o QR Code novamente para reconectar sua conta.
                    </p>
                </div>
                
                <!-- Footer -->
                <div class="px-6 py-4 border-t border-gray-200 flex justify-end space-x-3">
                    <button @click="cancelDisconnect"
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors duration-200 font-medium">
                        <i class="fas fa-times mr-2"></i>
                        Cancelar
                    </button>
                    <button @click="confirmDisconnect"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors duration-200 font-medium">
                        <i class="fas fa-unlink mr-2"></i>
                        Desconectar
                    </button>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<style scoped>
/* Animação para toast */
.slide-in-right {
    animation: slideInRight 0.3s ease-out;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Animações para modal */
.modal-overlay {
    animation: fadeIn 0.2s ease-out;
}

.modal-content {
    animation: slideUp 0.3s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes slideUp {
    from {
        transform: translateY(30px) scale(0.95);
        opacity: 0;
    }
    to {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}
</style>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { router } from '@inertiajs/vue3'
import { ref, onMounted, onUnmounted } from 'vue'

const props = defineProps({
    hasGlobalConfig: {
        type: Boolean,
        default: false
    },
    connectionStatus: {
        type: String,
        default: 'disconnected'
    },
    accountInfo: {
        type: Object,
        default: () => ({})
    },
    instanceName: {
        type: String,
        default: ''
    },
    error: {
        type: String,
        default: ''
    },
    qrCode: {
        type: String,
        default: null
    }
})

const isLoading = ref(false)
const connectedAccount = ref(props.accountInfo || {})
const connectionStatus = ref(props.connectionStatus || 'disconnected')

// 🔗 SISTEMA DE ABAS
const activeTab = ref('connection')

// 🧪 SISTEMA DE TESTES DE MENSAGENS
const isSendingTest = ref(false)
const isSendingFile = ref(false)
const selectedFile = ref(null)

// Dados do teste de mensagem
const testMessage = ref({
    phone: '',
    text: 'Olá! Este é um teste de mensagem do CobraPLus. Se você recebeu esta mensagem, a integração WhatsApp está funcionando perfeitamente!'
})

// Dados do teste de arquivo
const testFile = ref({
    phone: '',
    caption: 'Teste de envio de arquivo via CobraPLus'
})

// Log de testes
const testLogs = ref([])

// 📡 SISTEMA DE POLLING PARA QR CODE E VERIFICAÇÃO DE STATUS
const currentQrCode = ref(props.qrCode || null)
const pollingInterval = ref(null)
const statusCheckInterval = ref(null)
const isPolling = ref(false)
const isCheckingConnection = ref(false)

// 🎉 SISTEMA DE NOTIFICAÇÕES TOAST
const showSuccessToast = ref(false)
const showErrorToast = ref(false)
const toastMessage = ref('')

// 🔔 MODAL DE CONFIRMAÇÃO DE DESCONEXÃO
const showDisconnectModal = ref(false)

const displaySuccessToast = (message) => {
    toastMessage.value = message
    showSuccessToast.value = true
    
    // Auto-hide após 5 segundos
    setTimeout(() => {
        showSuccessToast.value = false
    }, 5000)
}

const displayErrorToast = (message) => {
    toastMessage.value = message
    showErrorToast.value = true
    
    // Auto-hide após 5 segundos
    setTimeout(() => {
        showErrorToast.value = false
    }, 5000)
}

const testConnection = async () => {
    isLoading.value = true
    try {
        router.post(route('admin.whatsapp.test'), {}, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                connectionStatus.value = page.props?.connectionStatus || 'disconnected'
                if (page.props?.accountInfo) {
                    connectedAccount.value = page.props.accountInfo || {}
                }
            },
            onError: (errors) => {
                console.error('Erro ao testar conexão:', errors)
                displayErrorToast('Erro ao testar conexão. Verifique as configurações.')
            },
            onFinish: () => {
                isLoading.value = false
            }
        })
    } catch (error) {
        isLoading.value = false
    }
}

// 📡 FUNÇÃO DE POLLING PARA QR CODE
const startPolling = () => {
    isPolling.value = true
    
    // Primeiro check imediato
    checkQRCode()
    
    // Polling a cada 30 segundos
    pollingInterval.value = setInterval(() => {
        checkQRCode()
    }, 30000)
}

const stopPolling = () => {
    if (pollingInterval.value) {
        clearInterval(pollingInterval.value)
        pollingInterval.value = null
    }
    isPolling.value = false
}

const startConnectionCheck = () => {
    isCheckingConnection.value = true
    
    // Primeiro check imediato após 10 segundos
    setTimeout(() => {
        checkConnectionStatus()
    }, 10000)
    
    // Verificação a cada 15 segundos
    statusCheckInterval.value = setInterval(() => {
        checkConnectionStatus()
    }, 15000)
}

const stopConnectionCheck = () => {
    if (statusCheckInterval.value) {
        clearInterval(statusCheckInterval.value)
        statusCheckInterval.value = null
    }
    isCheckingConnection.value = false
}

const checkConnectionStatus = async () => {
    try {
        const response = await fetch('/admin/whatsapp/status', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        
        const data = await response.json()
        
        // Se conectou com sucesso, para tudo e celebra!
        if (data.status === 'connected' || data.connected === true) {
            // Para todos os intervalos
            stopPolling()
            stopConnectionCheck()
            
            // 🔄 RECARREGA A PÁGINA PARA MOSTRAR STATUS CONECTADO
            reloadPageData('🎉 WhatsApp conectado com sucesso! Sua conta está pronta para uso.')
            
        } else if (data.status === 'open') {
            stopPolling()
            stopConnectionCheck()
            
            // 🔄 RECARREGA A PÁGINA PARA MOSTRAR STATUS CONECTADO
            reloadPageData('✅ WhatsApp conectado! Sua instância está ativa.')
        }
        
    } catch (error) {
        // Erro na verificação de status
    }
}

const checkQRCode = async () => {
    try {
        const response = await fetch('/admin/whatsapp/qr-polling', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        
        const data = await response.json()
        
        if (data.success && data.connected === true) {
            // Para todos os intervalos
            stopPolling()
            stopConnectionCheck()
            
            // Recarrega a página para mostrar status conectado
            reloadPageData('🎉 WhatsApp conectado com sucesso! Sua conta está pronta para uso.')
            
        } else if (data.success && data.has_qr_code && data.qr_code) {
            currentQrCode.value = data.qr_code
            
            // Para o polling de QR Code
            stopPolling()
            
            // Inicia verificação automática de conexão
            startConnectionCheck()
            
        } else if (!data.success) {
            stopPolling()
        }
        
    } catch (error) {
        stopPolling()
    }
}

const generateQRCode = async () => {
    isLoading.value = true
    currentQrCode.value = null // Limpa QR anterior
    
    try {
        router.post(route('admin.whatsapp.qr'), {}, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                // Se já veio QR Code na resposta, usa ele e inicia verificação
                if (page.props?.qrCode) {
                    currentQrCode.value = page.props.qrCode
                    startConnectionCheck() // Inicia verificação automática
                } else {
                    // Se não veio QR Code, inicia polling
                    startPolling()
                }
            },
            onError: (errors) => {
                console.error('Erro ao gerar QR Code:', errors)
                displayErrorToast('Erro ao gerar QR Code. Tente novamente.')
            },
            onFinish: () => {
                isLoading.value = false
            }
        })
    } catch (error) {
        console.error('Erro inesperado:', error)
        displayErrorToast('Erro inesperado ao gerar QR Code.')
        isLoading.value = false
    }
}

const disconnectWhatsApp = async () => {
    showDisconnectModal.value = true
}

const confirmDisconnect = () => {
    showDisconnectModal.value = false
    router.post(route('admin.whatsapp.disconnect'), {}, {
        preserveState: false,
        preserveScroll: false,
        onSuccess: () => {
            stopPolling()
            stopConnectionCheck()
            currentQrCode.value = null
        }
    })
}

const cancelDisconnect = () => {
    showDisconnectModal.value = false
}

const getStatusClass = (status) => {
    const classes = {
        'connected': 'bg-green-100 text-green-800',
        'open': 'bg-green-100 text-green-800',
        'connecting': 'bg-blue-100 text-blue-800',
        'pairing': 'bg-yellow-100 text-yellow-800',
        'disconnected': 'bg-red-100 text-red-800',
        'close': 'bg-red-100 text-red-800',
        'closed': 'bg-red-100 text-red-800',
        'error': 'bg-yellow-100 text-yellow-800',
        'unknown': 'bg-gray-100 text-gray-800'
    }
    return classes[status] || 'bg-gray-100 text-gray-800'
}

const getStatusIcon = (status) => {
    const icons = {
        'connected': 'fas fa-check-circle',
        'open': 'fas fa-check-circle',
        'connecting': 'fas fa-spinner fa-spin',
        'pairing': 'fas fa-clock',
        'disconnected': 'fas fa-times-circle',
        'close': 'fas fa-times-circle',
        'closed': 'fas fa-times-circle',
        'error': 'fas fa-exclamation-triangle',
        'unknown': 'fas fa-question-circle'
    }
    return icons[status] || 'fas fa-question-circle'
}

const getStatusText = (status) => {
    const texts = {
        'connected': 'Conectado',
        'open': 'Conectado',
        'connecting': 'Conectando...',
        'pairing': 'Aguardando Pareamento',
        'disconnected': 'Desconectado',
        'close': 'Desconectado',
        'closed': 'Desconectado',
        'error': 'Erro na Conexão',
        'unknown': 'Status Desconhecido'
    }
    return texts[status] || 'Status Desconhecido'
}

// 🔄 FUNÇÃO PARA RECARREGAR DADOS DA PÁGINA
const reloadPageData = (successMessage) => {
    router.visit('/admin/whatsapp', {
        method: 'get',
        preserveState: false,
        preserveScroll: false,
        onSuccess: (page) => {
            // Atualiza dados locais
            connectionStatus.value = page.props?.connectionStatus || 'connected'
            connectedAccount.value = page.props?.accountInfo || {}
            currentQrCode.value = null // Remove QR Code
            
            // Mostra toast de sucesso
            displaySuccessToast(successMessage)
        },
        onError: () => {
            displayErrorToast('Erro ao atualizar dados da conexão')
        }
    })
}

// 🧪 MÉTODOS DE TESTE DE MENSAGENS
const sendTestMessage = async () => {
    if (connectionStatus.value !== 'connected' && connectionStatus.value !== 'open') {
        displayErrorToast('WhatsApp deve estar conectado para enviar mensagens de teste')
        return
    }

    if (!testMessage.value.phone || !testMessage.value.text) {
        displayErrorToast('Preencha o número de telefone e a mensagem')
        return
    }

    isSendingTest.value = true

    try {
        const formData = new FormData()
        formData.append('phone', testMessage.value.phone)
        formData.append('text', testMessage.value.text)

        const response = await window.axios.post('/admin/whatsapp/test-message', formData, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })

        const data = response.data

        if (data.success) {
            displaySuccessToast('Mensagem de teste enviada com sucesso!')
            
            // Adicionar ao log
            addTestLog('Mensagem de Texto', testMessage.value.phone, 'Enviada com sucesso', true)
            
            // Limpar campos
            testMessage.value.phone = ''
            testMessage.value.text = 'Olá! Este é um teste de mensagem do CobraPLus. Se você recebeu esta mensagem, a integração WhatsApp está funcionando perfeitamente!'
        } else {
            displayErrorToast(data.message || 'Erro ao enviar mensagem de teste')
            addTestLog('Mensagem de Texto', testMessage.value.phone, data.message || 'Erro desconhecido', false)
        }
    } catch (error) {
        displayErrorToast('Erro ao enviar mensagem de teste')
        addTestLog('Mensagem de Texto', testMessage.value.phone, 'Erro de conexão', false)
    } finally {
        isSendingTest.value = false
    }
}

const sendTestFile = async () => {
    if (connectionStatus.value !== 'connected' && connectionStatus.value !== 'open') {
        displayErrorToast('WhatsApp deve estar conectado para enviar arquivos de teste')
        return
    }

    if (!testFile.value.phone || !selectedFile.value) {
        displayErrorToast('Preencha o número de telefone e selecione um arquivo')
        return
    }

    // Verificar tamanho do arquivo (máx. 5MB)
    if (selectedFile.value.size > 5 * 1024 * 1024) {
        displayErrorToast('Arquivo muito grande. Máximo permitido: 5MB')
        return
    }

    isSendingFile.value = true

    try {
        const formData = new FormData()
        formData.append('phone', testFile.value.phone)
        formData.append('file', selectedFile.value)
        formData.append('caption', testFile.value.caption || '')

        const response = await window.axios.post('/admin/whatsapp/test-file', formData, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })

        const data = response.data

        if (data.success) {
            displaySuccessToast('Arquivo de teste enviado com sucesso!')
            
            // Adicionar ao log
            addTestLog('Envio de Arquivo', testFile.value.phone, `${selectedFile.value.name} enviado com sucesso`, true)
            
            // Limpar campos
            testFile.value.phone = ''
            testFile.value.caption = 'Teste de envio de arquivo via CobraPLus'
            selectedFile.value = null
            
            // Limpar input de arquivo usando ref
            const fileInput = document.querySelector('input[type="file"]')
            if (fileInput) {
                fileInput.value = ''
            }
        } else {
            displayErrorToast(data.message || 'Erro ao enviar arquivo de teste')
            addTestLog('Envio de Arquivo', testFile.value.phone, data.message || 'Erro desconhecido', false)
        }
    } catch (error) {
        displayErrorToast('Erro ao enviar arquivo de teste')
        addTestLog('Envio de Arquivo', testFile.value.phone, 'Erro de conexão', false)
    } finally {
        isSendingFile.value = false
    }
}

const handleFileChange = (event) => {
    const file = event.target.files[0]
    if (file) {
        selectedFile.value = file
    }
}

const addTestLog = (type, phone, message, success) => {
    testLogs.value.push({
        type,
        phone,
        message,
        success,
        timestamp: new Date()
    })

    // Manter apenas os últimos 20 logs
    if (testLogs.value.length > 20) {
        testLogs.value = testLogs.value.slice(-20)
    }
}

const clearTestLogs = () => {
    testLogs.value = []
    displaySuccessToast('Histórico de testes limpo!')
}

const formatTime = (timestamp) => {
    // Usar Intl.DateTimeFormat para obter horário correto em Brasília
    const date = new Date(timestamp);
    return new Intl.DateTimeFormat('pt-BR', {
        timeZone: 'America/Sao_Paulo',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    }).format(date);
}

onMounted(() => {
    // Inicializa QR Code se já existe
    if (props.qrCode) {
        currentQrCode.value = props.qrCode
    }
})

// Limpar todos os intervalos quando componente for desmontado
onUnmounted(() => {
    stopPolling()
    stopConnectionCheck()
})
</script>