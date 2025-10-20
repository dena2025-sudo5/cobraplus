<template>
    <DesktopLayout title="Envio de Emails para Clientes">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <p class="text-gray-600 mt-1">Envie emails personalizados para seus clientes</p>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Formulário de Envio -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-6">Compor Email</h3>
                
                <form @submit.prevent="sendEmail" class="space-y-6">
                    <!-- Seleção de Clientes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Destinatários
                        </label>
                        <div class="space-y-3">
                            <div class="flex items-center space-x-4">
                                <button
                                    type="button"
                                    @click="selectAllCustomers"
                                    class="inline-flex items-center px-3 py-1.5 border border-emerald-300 text-sm font-medium rounded-md text-emerald-700 bg-emerald-50 hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
                                >
                                    <i class="fas fa-check-double mr-1.5"></i>
                                    Selecionar Todos
                                </button>
                                <button
                                    type="button"
                                    @click="clearSelection"
                                    class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500"
                                >
                                    <i class="fas fa-times mr-1.5"></i>
                                    Limpar Seleção
                                </button>
                            </div>
                            <div class="max-h-48 overflow-y-auto border border-gray-300 rounded-lg p-4 bg-gray-50">
                                <div v-for="customer in customers" :key="customer.id" class="flex items-center space-x-3 mb-3 last:mb-0">
                                    <input
                                        type="checkbox"
                                        :id="`customer-${customer.id}`"
                                        v-model="form.customer_ids"
                                        :value="customer.id"
                                        class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
                                    >
                                    <label :for="`customer-${customer.id}`" class="text-sm text-gray-700 cursor-pointer flex-1">
                                        <span class="font-medium">{{ customer.name }}</span>
                                        <span class="text-gray-500 ml-2">({{ customer.email }})</span>
                                    </label>
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <p class="text-gray-600">
                                    <i class="fas fa-users mr-1"></i>
                                    {{ form.customer_ids.length }} cliente(s) selecionado(s)
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Tipo de Mensagem -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tag mr-1"></i>
                            Tipo de Mensagem
                        </label>
                        <select
                            v-model="form.message_type"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                        >
                            <option value="notification">📢 Notificação Geral</option>
                            <option value="payment_reminder">⏰ Lembrete de Pagamento</option>
                            <option value="payment_confirmation">✅ Confirmação de Pagamento</option>
                            <option value="overdue_notice">⚠️ Aviso de Vencimento</option>
                        </select>
                    </div>

                    <!-- Assunto -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-envelope mr-1"></i>
                            Assunto
                        </label>
                        <input
                            type="text"
                            v-model="form.subject"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                            placeholder="Digite o assunto do email"
                            required
                        >
                    </div>

                    <!-- Mensagem -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-edit mr-1"></i>
                            Mensagem
                        </label>
                        <textarea
                            v-model="form.message"
                            rows="8"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                            placeholder="Digite a mensagem do email"
                            required
                        ></textarea>
                    </div>

                    <!-- Botão de Envio -->
                    <div class="flex justify-end pt-4">
                        <button
                            type="submit"
                            :disabled="isSending || form.customer_ids.length === 0"
                            class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-lg shadow-sm text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 disabled:opacity-50 disabled:cursor-not-allowed transition duration-150 ease-in-out"
                        >
                            <svg v-if="isSending" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <i v-if="!isSending" class="fas fa-paper-plane mr-2"></i>
                            {{ isSending ? 'Enviando...' : 'Enviar Emails' }}
                        </button>
                    </div>
                            </form>
                        </div>

                <!-- Variáveis Disponíveis -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        <i class="fas fa-code mr-2"></i>
                        Variáveis Disponíveis para Personalização
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div v-for="(variables, category) in availableVariables" :key="category" class="bg-emerald-50 p-4 rounded-lg border border-emerald-200">
                            <h4 class="font-semibold text-emerald-900 mb-3 capitalize flex items-center">
                                <i class="fas fa-folder mr-2"></i>
                                {{ category }}
                            </h4>
                            <div class="space-y-2">
                                <div v-for="(description, variable) in variables" :key="variable" class="flex flex-col space-y-1">
                                    <code class="text-sm bg-white px-3 py-2 rounded-md border border-emerald-300 cursor-pointer hover:bg-emerald-100 transition duration-150 ease-in-out" @click="insertVariable(variable)">
                                        {{ variable }}
                                    </code>
                                    <span class="text-xs text-emerald-700">{{ description }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <p class="text-sm text-blue-800 flex items-start">
                            <i class="fas fa-lightbulb mr-2 mt-0.5 text-blue-600"></i>
                            <span><strong>Dica:</strong> Clique em uma variável para inseri-la na mensagem. As variáveis serão substituídas automaticamente pelos dados reais de cada cliente.</span>
                        </p>
                    </div>
                </div>

            <!-- Templates Rápidos -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-file-alt mr-2"></i>
                    Templates Rápidos
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <h4 class="font-semibold text-blue-900 mb-2 flex items-center">
                            <i class="fas fa-clock mr-2"></i>
                            Lembrete de Pagamento
                        </h4>
                        <p class="text-sm text-blue-700 mb-3">Template para cobranças pendentes</p>
                        <button
                            @click="loadTemplate('payment_reminder')"
                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out"
                        >
                            <i class="fas fa-download mr-1.5"></i>
                            Usar Template
                        </button>
                    </div>
                    <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                        <h4 class="font-semibold text-green-900 mb-2 flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            Confirmação de Pagamento
                        </h4>
                        <p class="text-sm text-green-700 mb-3">Template para confirmar recebimentos</p>
                        <button
                            @click="loadTemplate('payment_confirmation')"
                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150 ease-in-out"
                        >
                            <i class="fas fa-download mr-1.5"></i>
                            Usar Template
                        </button>
                    </div>
                    <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                        <h4 class="font-semibold text-red-900 mb-2 flex items-center">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            Aviso de Vencimento
                        </h4>
                        <p class="text-sm text-red-700 mb-3">Template para pagamentos em atraso</p>
                        <button
                            @click="loadTemplate('overdue_notice')"
                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition duration-150 ease-in-out"
                        >
                            <i class="fas fa-download mr-1.5"></i>
                            Usar Template
                        </button>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <h4 class="font-semibold text-gray-900 mb-2 flex items-center">
                            <i class="fas fa-bell mr-2"></i>
                            Notificação Geral
                        </h4>
                        <p class="text-sm text-gray-700 mb-3">Template para comunicações gerais</p>
                        <button
                            @click="loadTemplate('notification')"
                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md text-white bg-gray-600 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 transition duration-150 ease-in-out"
                        >
                            <i class="fas fa-download mr-1.5"></i>
                            Usar Template
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>

        <!-- Toast Notifications -->
        <div v-if="showToast" class="fixed bottom-4 right-4 z-50">
            <div :class="toastClass" class="p-4 rounded-lg shadow-lg">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg v-if="toastType === 'success'" class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <svg v-else class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium" :class="toastType === 'success' ? 'text-green-800' : 'text-red-800'">
                            {{ toastMessage }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

// Props
const props = defineProps({
    customers: Array,
    availableVariables: Object
})

// Reactive data
const form = ref({
    customer_ids: [],
    subject: '',
    message: '',
    message_type: 'notification'
})

const isSending = ref(false)
const showToast = ref(false)
const toastMessage = ref('')
const toastType = ref('success')

// Computed
const toastClass = computed(() => {
    return toastType.value === 'success' 
        ? 'bg-green-100 border border-green-400' 
        : 'bg-red-100 border border-red-400'
})

// Methods
const selectAllCustomers = () => {
    form.value.customer_ids = props.customers.map(customer => customer.id)
}

const clearSelection = () => {
    form.value.customer_ids = []
}

const insertVariable = (variable) => {
    const textarea = document.querySelector('textarea')
    const start = textarea.selectionStart
    const end = textarea.selectionEnd
    const text = form.value.message
    
    form.value.message = text.substring(0, start) + variable + text.substring(end)
    
    // Reposicionar cursor
    setTimeout(() => {
        textarea.focus()
        textarea.setSelectionRange(start + variable.length, start + variable.length)
    }, 10)
}

const loadTemplate = (type) => {
    const templates = {
        payment_reminder: {
            subject: 'Lembrete de Pagamento - {empresa}',
            message: `Olá {nome},\n\nEste é um lembrete sobre o pagamento pendente:\n\n• Valor: {valor}\n• Descrição: {descricao}\n• Vencimento: {vencimento}\n\nPor favor, efetue o pagamento o mais breve possível.\n\nAtenciosamente,\n{empresa}`,
            type: 'payment_reminder'
        },
        payment_confirmation: {
            subject: 'Confirmação de Pagamento - {empresa}',
            message: `Olá {nome},\n\nConfirmamos o recebimento do seu pagamento:\n\n• Valor: {valor}\n• Descrição: {descricao}\n• Data do Pagamento: {data_transacao}\n\nObrigado pela sua preferência!\n\nAtenciosamente,\n{empresa}`,
            type: 'payment_confirmation'
        },
        overdue_notice: {
            subject: 'Aviso de Vencimento - {empresa}',
            message: `Olá {nome},\n\nInformamos que o pagamento abaixo está em atraso:\n\n• Valor: {valor}\n• Descrição: {descricao}\n• Vencimento: {vencimento}\n\nPor favor, regularize sua situação o mais breve possível.\n\nAtenciosamente,\n{empresa}`,
            type: 'overdue_notice'
        },
        notification: {
            subject: 'Comunicado - {empresa}',
            message: `Olá {nome},\n\nEsperamos que esteja bem!\n\nGostaríamos de informar que...\n\n[Digite sua mensagem aqui]\n\nAtenciosamente,\n{empresa}`,
            type: 'notification'
        }
    }
    
    const template = templates[type]
    if (template) {
        form.value.subject = template.subject
        form.value.message = template.message
        form.value.message_type = template.type
    }
}

const sendEmail = async () => {
    if (form.value.customer_ids.length === 0) {
        showToastMessage('Selecione pelo menos um cliente', 'error')
        return
    }
    
    isSending.value = true
    
    try {
        router.post('/marketing/customer-emails/send', form.value, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                const result = page.props.flash?.result || { success: true, message: 'Email enviado com sucesso!' }
                
                if (result.success) {
                    showToastMessage(
                        result.total 
                            ? `Emails enviados: ${result.sent}/${result.total}` 
                            : result.message,
                        'success'
                    )
                    
                    // Limpar formulário
                    form.value.customer_ids = []
                    form.value.subject = ''
                    form.value.message = ''
                    form.value.message_type = 'notification'
                } else {
                    showToastMessage(result.message || 'Erro ao enviar email', 'error')
                }
                
                isSending.value = false
            },
            onError: (errors) => {
                showToastMessage(Object.values(errors).join(', '), 'error')
                isSending.value = false
            }
        })
    } catch (error) {
        showToastMessage('Erro ao enviar email: ' + error.message, 'error')
    } finally {
        isSending.value = false
    }
}

const showToastMessage = (message, type = 'success') => {
    toastMessage.value = message
    toastType.value = type
    showToast.value = true
    
    setTimeout(() => {
        showToast.value = false
    }, 5000)
}

// Lifecycle
onMounted(() => {
    // Verificar se há mensagem flash
    const flashMessage = document.querySelector('meta[name="flash-message"]')
    if (flashMessage) {
        showToastMessage(flashMessage.getAttribute('content'), 'success')
    }
})
</script>