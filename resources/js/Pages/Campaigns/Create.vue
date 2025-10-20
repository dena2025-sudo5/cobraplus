<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6 max-w-4xl mx-auto">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Nova Campanha Automatizada</h1>
                <p class="text-gray-600 mt-2">Configure uma nova campanha de cobrança automática via WhatsApp</p>
            </div>

            <form @submit.prevent="submit" class="space-y-8">
                <!-- Informações Básicas -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Informações Básicas</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Nome da Campanha <span class="text-red-600">*</span>
                            </label>
                            <input v-model="form.name" type="text" required
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Ex: Cobrança 3 dias antes do vencimento">
                            <div v-if="form.errors.name" class="text-red-600 text-sm mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tipo de Campanha <span class="text-red-600">*</span>
                            </label>
                            <select v-model="form.campaign_type" required
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="cobranca">Cobrança</option>
                                <option value="lembrete">Lembrete</option>
                                <option value="marketing">Marketing</option>
                                <option value="follow_up">Follow-up</option>
                            </select>
                            <div v-if="form.errors.campaign_type" class="text-red-600 text-sm mt-1">{{ form.errors.campaign_type }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tipo de Gatilho <span class="text-red-600">*</span>
                            </label>
                            <select v-model="form.trigger_type" required
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="manual">Manual</option>
                                <option value="vencimento">Por Vencimento</option>
                                <option value="atraso">Por Atraso</option>
                                <option value="agendado">Agendado</option>
                            </select>
                            <div v-if="form.errors.trigger_type" class="text-red-600 text-sm mt-1">{{ form.errors.trigger_type }}</div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Descrição</label>
                            <textarea v-model="form.description" rows="3"
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                      placeholder="Descreva o objetivo desta campanha..."></textarea>
                            <div v-if="form.errors.description" class="text-red-600 text-sm mt-1">{{ form.errors.description }}</div>
                        </div>
                    </div>
                </div>

                <!-- Configurações de Disparo -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Configurações de Disparo</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div v-if="form.trigger_type === 'vencimento' || form.trigger_type === 'atraso'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Dias {{ form.trigger_type === 'vencimento' ? 'antes/depois' : 'após' }} do vencimento
                                <span class="text-red-600">*</span>
                            </label>
                            <input v-model.number="form.trigger_days" type="number" min="-30" max="30" 
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                   placeholder="Ex: -3 (3 dias antes) ou +5 (5 dias depois)">
                            <p class="text-xs text-gray-500 mt-1">Use números negativos para antes do vencimento</p>
                            <div v-if="form.errors.trigger_days" class="text-red-600 text-sm mt-1">{{ form.errors.trigger_days }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Horário de Disparo <span class="text-red-600">*</span>
                            </label>
                            <input v-model="form.trigger_time" type="time" required
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <div v-if="form.errors.trigger_time" class="text-red-600 text-sm mt-1">{{ form.errors.trigger_time }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Máximo de Tentativas <span class="text-red-600">*</span>
                            </label>
                            <input v-model.number="form.max_attempts" type="number" min="1" max="10" required
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <p class="text-xs text-gray-500 mt-1">Entre 1 e 10 tentativas</p>
                            <div v-if="form.errors.max_attempts" class="text-red-600 text-sm mt-1">{{ form.errors.max_attempts }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Intervalo entre Tentativas (horas) <span class="text-red-600">*</span>
                            </label>
                            <input v-model.number="form.interval_hours" type="number" min="1" max="168" required
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <p class="text-xs text-gray-500 mt-1">Entre 1 e 168 horas (7 dias)</p>
                            <div v-if="form.errors.interval_hours" class="text-red-600 text-sm mt-1">{{ form.errors.interval_hours }}</div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="flex items-center">
                                <input v-model="form.active" type="checkbox" 
                                       class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
                                <span class="ml-2 text-sm text-gray-700">Ativar campanha imediatamente após criar</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Templates de Notificações Disponíveis -->
                <div v-if="props.notification_templates && props.notification_templates.length > 0" 
                     class="bg-white rounded-lg shadow p-6">
                    <div class="mb-4">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-bookmark text-emerald-600 mr-2"></i>
                            Templates de Notificações Disponíveis
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">Copie templates existentes para agilizar a criação da campanha</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="template in props.notification_templates" :key="template.id"
                             class="border border-gray-200 rounded-lg p-4 hover:border-emerald-300 hover:bg-emerald-50 transition-colors">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <h4 class="font-medium text-gray-900">{{ template.name }}</h4>
                                    <p class="text-xs text-gray-500 mt-1">{{ template.trigger_info }}</p>
                                    <span v-if="template.category" 
                                          class="inline-block mt-2 px-2 py-1 text-xs rounded-full"
                                          :class="{
                                              'bg-blue-100 text-blue-800': template.category === 'lembrete',
                                              'bg-orange-100 text-orange-800': template.category === 'cobranca',
                                              'bg-green-100 text-green-800': template.category === 'confirmacao',
                                              'bg-purple-100 text-purple-800': template.category === 'marketing'
                                          }">
                                        {{ template.category }}
                                    </span>
                                </div>
                            </div>
                            
                            <p v-if="template.description" class="text-sm text-gray-600 mb-3">{{ template.description }}</p>
                            
                            <div class="bg-gray-50 p-3 rounded border mb-3 max-h-32 overflow-y-auto">
                                <p class="text-xs text-gray-700 whitespace-pre-wrap">{{ template.message.substring(0, 200) }}{{ template.message.length > 200 ? '...' : '' }}</p>
                            </div>
                            
                            <button type="button" @click="createTemplateFromNotification(template)"
                                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-md text-sm">
                                <i class="fas fa-plus-circle mr-1"></i>
                                Criar template de campanha
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Templates de Mensagens -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Templates de Mensagens</h3>
                            <p class="text-sm text-gray-500 mt-1">Crie {{ form.max_attempts }} template(s) para as tentativas</p>
                        </div>
                        <button type="button" @click="addTemplate" 
                                class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-md text-sm">
                            <i class="fas fa-plus mr-1"></i>Adicionar Template
                        </button>
                    </div>

                    <div v-if="form.errors.templates" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-md">
                        <p class="text-sm text-red-600">{{ form.errors.templates }}</p>
                    </div>

                    <div v-if="form.templates.length === 0" class="text-center py-8 text-gray-500 border-2 border-dashed border-gray-300 rounded-lg">
                        <i class="fas fa-comment-dots text-3xl mb-2"></i>
                        <p>Nenhum template adicionado. Clique em "Adicionar Template" para começar.</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="(template, index) in form.templates" :key="index"
                             class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="font-medium text-gray-900">
                                    <i class="fas fa-envelope mr-2 text-emerald-600"></i>
                                    Template Tentativa #{{ template.attempt_number }}
                                </h4>
                                <button type="button" @click="removeTemplate(index)" 
                                        class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Tentativa Nº <span class="text-red-600">*</span>
                                    </label>
                                    <select v-model.number="template.attempt_number" required
                                            class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option v-for="n in form.max_attempts" :key="n" :value="n">{{ n }}ª tentativa</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        Tipo de Mensagem <span class="text-red-600">*</span>
                                    </label>
                                    <select v-model="template.message_type" required
                                            class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option value="text">Apenas Texto</option>
                                        <option value="media">Com Mídia (Imagem/Documento)</option>
                                    </select>
                                </div>

                                <div v-if="template.message_type === 'media'" class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Caminho da Mídia</label>
                                    <input v-model="template.media_path" type="text"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                           placeholder="/path/to/media.jpg ou URL">
                                    <p class="text-xs text-gray-500 mt-1">Caminho do arquivo ou URL da mídia</p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Conteúdo da Mensagem <span class="text-red-600">*</span>
                                </label>
                                <textarea v-model="template.message_content" rows="6" required
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                          placeholder="Olá {{nome}}! Sua mensalidade de {{valor}} vence em {{vencimento}}..."></textarea>
                                
                                <div class="flex justify-between items-center mt-2">
                                    <p class="text-xs text-gray-500">
                                        {{ template.message_content?.length || 0 }}/4096 caracteres
                                    </p>
                                    <button type="button" @click="template.showPreview = !template.showPreview"
                                            class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">
                                        {{ template.showPreview ? 'Ocultar' : 'Mostrar' }} Preview
                                    </button>
                                </div>

                                <!-- Preview da mensagem -->
                                <div v-if="template.showPreview && template.message_content" class="mt-4 p-4 bg-gray-50 rounded-lg border">
                                    <h5 class="font-medium text-gray-900 mb-2">Preview da Mensagem:</h5>
                                    <div class="bg-white p-3 rounded border shadow-sm max-w-md">
                                        <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ getPreviewMessage(template.message_content) }}</p>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-2">
                                        *Este preview usa dados de exemplo. As variáveis serão substituídas pelos dados reais dos clientes.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Variáveis Disponíveis -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Variáveis Disponíveis</h3>
                    <p class="text-gray-600 mb-4">Clique em uma variável para adicioná-la ao último template:</p>
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        <button v-for="[variable, description] in Object.entries(availableVariables)" :key="variable"
                                type="button" @click="addVariableToLastTemplate(variable)"
                                :disabled="form.templates.length === 0"
                                class="text-left p-3 border border-gray-200 rounded-lg hover:bg-emerald-50 hover:border-emerald-300 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            <code class="text-emerald-600 font-mono text-sm">{{ variable }}</code>
                            <p class="text-xs text-gray-600 mt-1">{{ description }}</p>
                        </button>
                    </div>
                </div>

                <!-- Botões de Ação -->
                <div class="flex flex-col sm:flex-row gap-4 justify-end">
                    <a href="/campaigns" 
                       class="w-full sm:w-auto px-4 py-2 border border-gray-300 rounded-md text-gray-700 bg-white hover:bg-gray-50 text-center">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </a>
                    <button type="submit" :disabled="form.processing"
                            class="w-full sm:w-auto px-6 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md disabled:opacity-50">
                        <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                        <i v-else class="fas fa-save mr-2"></i>
                        {{ form.processing ? 'Salvando...' : 'Criar Campanha' }}
                    </button>
                </div>
            </form>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { useForm, router } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({
    company_name: String,
    notification_templates: {
        type: Array,
        default: () => []
    }
})

const form = useForm({
    name: '',
    description: '',
    campaign_type: 'cobranca',
    trigger_type: 'manual',
    trigger_days: null,
    trigger_time: '09:00',
    max_attempts: 3,
    interval_hours: 24,
    active: false,
    templates: []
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

// Observar mudanças em max_attempts para ajustar templates
watch(() => form.max_attempts, (newValue, oldValue) => {
    if (newValue < oldValue) {
        // Se diminuiu, remover templates excedentes
        form.templates = form.templates.filter(t => t.attempt_number <= newValue)
    }
})

const getPreviewMessage = (message) => {
    if (!message) return ''
    
    let preview = message
    Object.entries(sampleData).forEach(([variable, value]) => {
        preview = preview.replaceAll(variable, value)
    })
    return preview
}

const addVariableToLastTemplate = (variable) => {
    if (form.templates.length > 0) {
        const lastTemplate = form.templates[form.templates.length - 1]
        lastTemplate.message_content = (lastTemplate.message_content || '') + variable
    }
}

const createTemplateFromNotification = (notificationTemplate) => {
    const nextAttempt = form.templates.length + 1
    
    if (nextAttempt > form.max_attempts) {
        alert(`Você já tem templates para todas as ${form.max_attempts} tentativas. Aumente o número máximo de tentativas primeiro.`)
        return
    }
    
    // Criar novo template de campanha baseado no template de notificação
    form.templates.push({
        attempt_number: nextAttempt,
        message_type: 'text', // Templates de notificação são sempre texto
        message_content: notificationTemplate.message,
        media_path: null,
        showPreview: false
    })
    
    // Scroll para o novo template
    setTimeout(() => {
        const templateElements = document.querySelectorAll('.border.border-gray-200.rounded-lg.p-4')
        if (templateElements.length > 0) {
            templateElements[templateElements.length - 1].scrollIntoView({ behavior: 'smooth', block: 'center' })
        }
    }, 100)
}

const addTemplate = () => {
    const nextAttempt = form.templates.length + 1
    
    if (nextAttempt > form.max_attempts) {
        alert(`Você já tem templates para todas as ${form.max_attempts} tentativas. Aumente o número máximo de tentativas ou edite um template existente.`)
        return
    }
    
    form.templates.push({
        attempt_number: nextAttempt,
        message_type: 'text',
        message_content: '',
        media_path: null,
        showPreview: false
    })
}

const removeTemplate = (index) => {
    form.templates.splice(index, 1)
    // Reordenar números das tentativas
    form.templates.forEach((template, i) => {
        template.attempt_number = i + 1
    })
}

const submit = () => {
    if (form.templates.length === 0) {
        alert('Adicione pelo menos um template de mensagem')
        return
    }
    
    if (form.templates.length < form.max_attempts) {
        if (!confirm(`Você configurou ${form.max_attempts} tentativas mas adicionou apenas ${form.templates.length} template(s). Deseja continuar mesmo assim?`)) {
            return
        }
    }
    
    form.post('/campaigns', {
        onSuccess: () => {
            router.visit('/campaigns')
        }
    })
}
</script>
