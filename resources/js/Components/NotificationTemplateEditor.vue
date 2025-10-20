<template>
    <div class="bg-white rounded-xl shadow-sm border">
        <!-- Header -->
        <div class="p-6 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Editor de Template de Mensagem</h3>
            <p class="text-sm text-gray-600 mt-1">Use variáveis dinâmicas para personalizar suas mensagens</p>
        </div>

        <!-- Template Editor -->
        <div class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Editor -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Mensagem do Template
                    </label>
                    <div class="relative">
                        <textarea
                            v-model="localTemplate"
                            @input="updateTemplate"
                            class="w-full h-40 p-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 resize-none"
                            placeholder="Digite sua mensagem aqui..."
                        ></textarea>
                        <div class="absolute bottom-2 right-2 text-xs text-gray-400">
                            {{ characterCount }}/1000 caracteres
                        </div>
                    </div>
                    
                    <!-- Variáveis Disponíveis -->
                    <div class="mt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Variáveis Disponíveis</h4>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="variable in availableVariables"
                                :key="variable.key"
                                @click="insertVariable(variable.key)"
                                class="flex items-center p-2 text-left text-xs bg-gray-50 hover:bg-emerald-50 border border-gray-200 hover:border-emerald-300 rounded-lg transition-colors group"
                            >
                                <i :class="variable.icon" class="mr-2 text-gray-400 group-hover:text-emerald-600"></i>
                                <div>
                                    <div class="font-medium text-gray-900">{{ variable.key }}</div>
                                    <div class="text-gray-500">{{ variable.description }}</div>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Templates Predefinidos -->
                    <div class="mt-6">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Templates Predefinidos</h4>
                        <div class="space-y-2">
                            <button
                                v-for="template in predefinedTemplates"
                                :key="template.id"
                                @click="loadTemplate(template.content)"
                                class="w-full p-3 text-left bg-gray-50 hover:bg-blue-50 border border-gray-200 hover:border-blue-300 rounded-lg transition-colors"
                            >
                                <div class="font-medium text-gray-900 text-sm">{{ template.name }}</div>
                                <div class="text-xs text-gray-500 mt-1 line-clamp-2">{{ template.preview }}</div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Preview -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Preview da Mensagem
                    </label>
                    <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 border border-emerald-200 rounded-lg p-4">
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="flex items-center mb-3">
                                <div class="w-8 h-8 bg-emerald-500 rounded-full flex items-center justify-center">
                                    <i class="fab fa-whatsapp text-white text-sm"></i>
                                </div>
                                <div class="ml-3">
                                    <div class="text-sm font-medium text-gray-900">CobraPlus</div>
                                    <div class="text-xs text-gray-500">WhatsApp Business</div>
                                </div>
                            </div>
                            <div class="bg-emerald-500 text-white p-3 rounded-lg rounded-bl-none max-w-xs">
                                <div class="text-sm whitespace-pre-wrap">{{ previewMessage }}</div>
                                <div class="text-xs opacity-75 mt-2">{{ currentTime }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Dados de Exemplo -->
                    <div class="mt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Dados de Exemplo</h4>
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                            <div class="grid grid-cols-1 gap-2 text-xs">
                                <div v-for="(value, key) in sampleData" :key="key" class="flex justify-between">
                                    <span class="text-gray-600">{{ key }}:</span>
                                    <span class="font-medium text-gray-900">{{ value }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Validação -->
                    <div class="mt-4">
                        <div v-if="validationErrors.length > 0" class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="flex items-center mb-2">
                                <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
                                <span class="text-sm font-medium text-red-800">Problemas encontrados:</span>
                            </div>
                            <ul class="text-sm text-red-700 space-y-1">
                                <li v-for="error in validationErrors" :key="error">• {{ error }}</li>
                            </ul>
                        </div>
                        <div v-else class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                <span class="text-sm font-medium text-green-800">Template válido!</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'

const props = defineProps({
    modelValue: {
        type: String,
        default: ''
    }
})

const emit = defineEmits(['update:modelValue'])

const localTemplate = ref(props.modelValue)

// Variáveis disponíveis
const availableVariables = ref([
    { key: '{nome_cliente}', description: 'Nome do cliente', icon: 'fas fa-user' },
    { key: '{valor_divida}', description: 'Valor da dívida', icon: 'fas fa-dollar-sign' },
    { key: '{data_vencimento}', description: 'Data de vencimento', icon: 'fas fa-calendar' },
    { key: '{dias_atraso}', description: 'Dias em atraso', icon: 'fas fa-clock' },
    { key: '{produto}', description: 'Nome do produto', icon: 'fas fa-box' },
    { key: '{empresa}', description: 'Nome da empresa', icon: 'fas fa-building' },
    { key: '{telefone_empresa}', description: 'Telefone da empresa', icon: 'fas fa-phone' },
    { key: '{link_pagamento}', description: 'Link para pagamento', icon: 'fas fa-link' }
])

// Templates predefinidos
const predefinedTemplates = ref([
    {
        id: 1,
        name: 'Lembrete Amigável',
        preview: 'Olá {nome_cliente}, lembramos que sua fatura de {valor_divida} vence em {data_vencimento}...',
        content: `Olá {nome_cliente}! 😊

Esperamos que esteja tudo bem!

Lembramos que sua fatura referente ao {produto} no valor de {valor_divida} vence em {data_vencimento}.

Para sua comodidade, você pode pagar através do link: {link_pagamento}

Qualquer dúvida, estamos à disposição!

Atenciosamente,
{empresa}
{telefone_empresa}`
    },
    {
        id: 2,
        name: 'Cobrança Urgente',
        preview: 'URGENTE: {nome_cliente}, sua fatura de {valor_divida} está {dias_atraso} dias em atraso...',
        content: `🚨 URGENTE - {nome_cliente}

Sua fatura referente ao {produto} no valor de {valor_divida} está {dias_atraso} dias em atraso.

Data de vencimento: {data_vencimento}

Para evitar maiores transtornos, regularize sua situação o quanto antes através do link: {link_pagamento}

Em caso de dúvidas, entre em contato conosco.

{empresa}
{telefone_empresa}`
    },
    {
        id: 3,
        name: 'Primeira Cobrança',
        preview: 'Olá {nome_cliente}, identificamos que sua fatura venceu ontem...',
        content: `Olá {nome_cliente}!

Identificamos que sua fatura referente ao {produto} no valor de {valor_divida} venceu em {data_vencimento}.

Sabemos que às vezes pode passar despercebido, por isso estamos entrando em contato.

Você pode quitar facilmente através do link: {link_pagamento}

Obrigado pela atenção!

{empresa}`
    }
])

// Dados de exemplo para preview
const sampleData = ref({
    '{nome_cliente}': 'João Silva',
    '{valor_divida}': 'R$ 150,00',
    '{data_vencimento}': '15/01/2024',
    '{dias_atraso}': '3',
    '{produto}': 'Plano Premium',
    '{empresa}': 'CobraPlus',
    '{telefone_empresa}': '(11) 99999-9999',
    '{link_pagamento}': 'https://pay.cobraplus.com/abc123'
})

// Computed properties
const characterCount = computed(() => localTemplate.value.length)

const previewMessage = computed(() => {
    let message = localTemplate.value
    Object.entries(sampleData.value).forEach(([key, value]) => {
        message = message.replaceAll(key, value)
    })
    return message || 'Digite uma mensagem para ver o preview...'
})

const currentTime = computed(() => {
    return new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
})

const validationErrors = computed(() => {
    const errors = []
    
    if (localTemplate.value.length === 0) {
        errors.push('Mensagem não pode estar vazia')
    }
    
    if (localTemplate.value.length > 1000) {
        errors.push('Mensagem muito longa (máximo 1000 caracteres)')
    }
    
    // Verificar variáveis inválidas
    const invalidVariables = localTemplate.value.match(/{[^}]*}/g)?.filter(variable => {
        return !availableVariables.value.some(av => av.key === variable)
    }) || []
    
    if (invalidVariables.length > 0) {
        errors.push(`Variáveis inválidas: ${invalidVariables.join(', ')}`)
    }
    
    return errors
})

// Methods
const updateTemplate = () => {
    emit('update:modelValue', localTemplate.value)
}

const insertVariable = (variable) => {
    const textarea = document.querySelector('textarea')
    const start = textarea.selectionStart
    const end = textarea.selectionEnd
    
    const newValue = localTemplate.value.substring(0, start) + variable + localTemplate.value.substring(end)
    localTemplate.value = newValue
    updateTemplate()
    
    // Reposicionar cursor
    setTimeout(() => {
        textarea.focus()
        textarea.setSelectionRange(start + variable.length, start + variable.length)
    }, 10)
}

const loadTemplate = (content) => {
    localTemplate.value = content
    updateTemplate()
}

// Watch for external changes
watch(() => props.modelValue, (newValue) => {
    localTemplate.value = newValue
})
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>