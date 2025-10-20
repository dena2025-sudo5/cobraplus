<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6 max-w-4xl mx-auto">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Novo Template de Mensagem</h1>
                <p class="text-gray-600 mt-2">Crie um template reutilizável para suas campanhas WhatsApp</p>
            </div>

            <form @submit.prevent="submit" class="space-y-8">
                <!-- Informações Básicas -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Informações Básicas</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nome do Template</label>
                            <input v-model="form.name" type="text" required
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Ex: Lembrete Amigável">
                            <div v-if="form.errors.name" class="text-red-600 text-sm mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Campanha (Opcional)</label>
                            <select v-model="form.campaign_id"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Template independente</option>
                                <option v-for="campaign in campaigns" :key="campaign.id" :value="campaign.id">
                                    {{ campaign.name }} ({{ getCampaignTypeLabel(campaign.type) }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Categoria</label>
                            <input v-model="form.category" type="text"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Ex: Cobrança, Marketing, Lembretes">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Número da Tentativa</label>
                            <select v-model.number="form.attempt_number" required
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option v-for="n in 10" :key="n" :value="n">{{ n }}ª tentativa</option>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Tags (separadas por vírgula)</label>
                            <input v-model="form.tags" type="text"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Ex: cobrança, urgente, primeira tentativa">
                        </div>
                    </div>

                    <div class="mt-6">
                        <label class="flex items-center">
                            <input v-model="form.is_default" type="checkbox" 
                                   class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                            <span class="ml-2 text-sm text-gray-700">Definir como template padrão</span>
                        </label>
                    </div>
                </div>

                <!-- Configuração da Mensagem -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Configuração da Mensagem</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Mensagem</label>
                            <select v-model="form.message_type" required
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="text">Apenas Texto</option>
                                <option value="media">Com Mídia</option>
                            </select>
                        </div>

                        <div v-if="form.message_type === 'media'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">URL da Mídia</label>
                            <input v-model="form.media_url" type="url"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="https://exemplo.com/imagem.jpg">
                            <p class="text-xs text-gray-500 mt-1">Formatos suportados: JPG, PNG, PDF, MP4</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Mensagem</label>
                        <textarea v-model="form.message" rows="8" required
                                  class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                  placeholder="Digite sua mensagem aqui..."></textarea>
                        <div v-if="form.errors.message" class="text-red-600 text-sm mt-1">{{ form.errors.message }}</div>
                        
                        <!-- Contador de caracteres -->
                        <div class="flex justify-between items-center mt-2">
                            <p class="text-xs text-gray-500">
                                {{ form.message?.length || 0 }}/2000 caracteres
                            </p>
                            <button type="button" @click="showPreview = !showPreview"
                                    class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">
                                {{ showPreview ? 'Ocultar' : 'Mostrar' }} Preview
                            </button>
                        </div>
                    </div>

                    <!-- Preview da mensagem -->
                    <div v-if="showPreview && form.message" class="mt-6 p-4 bg-gray-50 rounded-lg border">
                        <h4 class="font-medium text-gray-900 mb-2">Preview da Mensagem:</h4>
                        <div class="bg-white p-3 rounded border shadow-sm max-w-md">
                            <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ previewMessage }}</p>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            *Este preview usa dados de exemplo. As variáveis serão substituídas pelos dados reais dos clientes.
                        </p>
                    </div>
                </div>

                <!-- Lista de Variáveis Disponíveis -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Variáveis Disponíveis</h3>
                    <p class="text-gray-600 mb-4">Clique em uma variável para adicioná-la à mensagem:</p>
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        <button v-for="(description, variable) in availableVariables" :key="variable"
                                type="button" @click="addVariableToMessage(variable)"
                                class="text-left p-3 border border-gray-200 rounded-lg hover:bg-emerald-50 hover:border-emerald-300 transition-colors">
                            <code class="text-emerald-600 font-mono text-sm">{{ variable }}</code>
                            <p class="text-xs text-gray-600 mt-1">{{ description }}</p>
                        </button>
                    </div>
                </div>

                <!-- Botões de Ação -->
                <div class="flex flex-col sm:flex-row gap-4 justify-end">
                    <a href="/templates" 
                       class="w-full sm:w-auto px-4 py-2 border border-gray-300 rounded-md text-gray-700 bg-white hover:bg-gray-50 text-center">
                        Cancelar
                    </a>
                    <button type="submit" :disabled="form.processing"
                            class="w-full sm:w-auto px-6 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md disabled:opacity-50">
                        <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                        <i v-else class="fas fa-save mr-2"></i>
                        {{ form.processing ? 'Salvando...' : 'Criar Template' }}
                    </button>
                </div>
            </form>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { useForm } from '@inertiajs/vue3'
import { ref, computed } from 'vue'

const props = defineProps({
    campaigns: Array,
    company_name: String
})

const showPreview = ref(false)

const form = useForm({
    campaign_id: null,
    name: '',
    message: '',
    message_type: 'text',
    media_url: '',
    attempt_number: 1,
    is_default: false,
    category: '',
    tags: ''
})

const availableVariables = {
    '{{nome}}': 'Nome completo do cliente',
    '{{primeiro_nome}}': 'Primeiro nome do cliente',
    '{{empresa}}': 'Nome da empresa',
    '{{telefone}}': 'Telefone do cliente',
    '{{email}}': 'E-mail do cliente',
    '{{valor}}': 'Valor da mensalidade/cobrança',
    '{{vencimento}}': 'Data de vencimento',
    '{{dias_atraso}}': 'Dias em atraso',
    '{{descricao}}': 'Descrição da transação'
}

const sampleData = {
    '{{nome}}': 'João Silva',
    '{{primeiro_nome}}': 'João',
    '{{empresa}}': props.company_name || 'CobraPLus Demo',
    '{{telefone}}': '(11) 99999-9999',
    '{{email}}': 'joao@exemplo.com',
    '{{valor}}': 'R$ 150,00',
    '{{vencimento}}': '25/07/2025',
    '{{dias_atraso}}': '3',
    '{{descricao}}': 'Mensalidade do plano profissional'
}

const previewMessage = computed(() => {
    let message = form.message || ''
    
    Object.keys(sampleData).forEach(variable => {
        message = message.replace(new RegExp(variable.replace(/[{}]/g, '\\$&'), 'g'), sampleData[variable])
    })
    
    return message
})

const addVariableToMessage = (variable) => {
    const textarea = document.querySelector('textarea')
    const start = textarea.selectionStart
    const end = textarea.selectionEnd
    const text = form.message || ''
    
    form.message = text.substring(0, start) + variable + text.substring(end)
    
    // Reposicionar cursor
    setTimeout(() => {
        textarea.focus()
        textarea.setSelectionRange(start + variable.length, start + variable.length)
    }, 10)
}

const getCampaignTypeLabel = (type) => {
    const labels = { 'cobranca': 'Cobrança', 'marketing': 'Marketing', 'lembrete': 'Lembrete', 'follow_up': 'Follow-up' }
    return labels[type] || type
}

const submit = () => {
    form.post('/templates')
}
</script>