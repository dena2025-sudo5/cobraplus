<template>
    <DesktopLayout>
        <div class="p-4 sm:p-6 max-w-4xl mx-auto">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900">Editar Campanha</h1>
                <p class="text-gray-600 mt-2">{{ campaign.name }}</p>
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
                                <span class="ml-2 text-sm text-gray-700">Campanha ativa</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Templates de Mensagens -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Templates de Mensagens</h3>
                            <p class="text-sm text-gray-500 mt-1">Edite os templates existentes ou adicione novos</p>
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
                             :class="[
                                 'border rounded-lg p-4',
                                 template._delete ? 'border-red-300 bg-red-50 opacity-50' : 'border-gray-200'
                             ]">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="font-medium text-gray-900">
                                    <i class="fas fa-envelope mr-2 text-emerald-600"></i>
                                    Template Tentativa #{{ template.attempt_number }}
                                    <span v-if="template.id" class="text-xs text-gray-500">(ID: {{ template.id }})</span>
                                    <span v-if="template._delete" class="ml-2 text-xs text-red-600">(Marcado para exclusão)</span>
                                </h4>
                                <div class="flex gap-2">
                                    <button v-if="template._delete" 
                                            type="button" 
                                            @click="template._delete = false" 
                                            class="text-green-600 hover:text-green-800">
                                        <i class="fas fa-undo"></i> Restaurar
                                    </button>
                                    <button v-else
                                            type="button" 
                                            @click="markTemplateForDeletion(template, index)" 
                                            class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-trash"></i> Remover
                                    </button>
                                </div>
                            </div>

                            <div v-if="!template._delete">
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
                                    <textarea v-model="template.message_content" rows="4" required
                                              class="w-full border-gray-300 rounded-md shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                              placeholder="Olá {{nome}}! Sua mensalidade de {{valor}} vence em {{vencimento}}..."></textarea>
                                    
                                    <!-- Lista de variáveis disponíveis -->
                                    <div class="mt-2 p-3 bg-emerald-50 rounded-md">
                                        <p class="text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-info-circle text-emerald-600 mr-1"></i>
                                            Variáveis disponíveis:
                                        </p>
                                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs text-gray-600">
                                            <code class="bg-white px-2 py-1 rounded">{{nome}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{primeiro_nome}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{empresa}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{telefone}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{email}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{valor}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{vencimento}}</code>
                                            <code class="bg-white px-2 py-1 rounded">{{dias_atraso}}</code>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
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
                        {{ form.processing ? 'Salvando...' : 'Atualizar Campanha' }}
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
    campaign: Object
})

// Inicializar o form com os dados da campanha
const form = useForm({
    name: props.campaign.name,
    description: props.campaign.description,
    campaign_type: props.campaign.campaign_type,
    trigger_type: props.campaign.trigger_type,
    trigger_days: props.campaign.trigger_days,
    trigger_time: props.campaign.trigger_time,
    max_attempts: props.campaign.max_attempts,
    interval_hours: props.campaign.interval_hours,
    active: props.campaign.active,
    templates: props.campaign.templates?.map(t => ({
        id: t.id,
        attempt_number: t.attempt_number,
        message_type: t.message_type,
        message_content: t.message_content,
        media_path: t.media_path,
        _delete: false
    })) || []
})

// Observar mudanças em max_attempts para ajustar templates
watch(() => form.max_attempts, (newValue, oldValue) => {
    if (newValue < oldValue) {
        // Se diminuiu, remover templates excedentes (mas não os marcados para deletar)
        form.templates = form.templates.filter(t => t.attempt_number <= newValue || t._delete)
    }
})

const addTemplate = () => {
    const nextAttempt = form.templates.filter(t => !t._delete).length + 1
    
    if (nextAttempt > form.max_attempts) {
        alert(`Você já tem templates para todas as ${form.max_attempts} tentativas. Aumente o número máximo de tentativas ou edite um template existente.`)
        return
    }
    
    form.templates.push({
        id: null,
        attempt_number: nextAttempt,
        message_type: 'text',
        message_content: '',
        media_path: null,
        _delete: false
    })
}

const markTemplateForDeletion = (template, index) => {
    if (template.id) {
        // Template existente - marcar para exclusão
        template._delete = true
    } else {
        // Template novo que ainda não foi salvo - remover diretamente
        form.templates.splice(index, 1)
    }
}

const submit = () => {
    const activeTemplates = form.templates.filter(t => !t._delete)
    
    if (activeTemplates.length === 0) {
        alert('Você precisa ter pelo menos um template ativo')
        return
    }
    
    if (activeTemplates.length < form.max_attempts) {
        if (!confirm(`Você configurou ${form.max_attempts} tentativas mas tem apenas ${activeTemplates.length} template(s) ativo(s). Deseja continuar mesmo assim?`)) {
            return
        }
    }
    
    form.put(`/campaigns/${props.campaign.id}`, {
        onSuccess: () => {
            router.visit('/campaigns')
        }
    })
}
</script>
