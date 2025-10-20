<template>
    <Head title="Editar Regra de Notificação - CobraPLus" />
    
    <DesktopLayout>
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Editar Regra de Notificação</h1>
                <p class="text-gray-600">Modifique as configurações da regra de envio automático</p>
            </div>
            <Link 
                href="/notifications" 
                class="text-gray-600 hover:text-gray-800 transition-colors"
            >
                <i class="fas fa-arrow-left mr-2"></i>
                Voltar
            </Link>
        </div>

        <!-- Formulário -->
        <div class="bg-white rounded-xl shadow-sm border p-6">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Nome da Regra -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        Nome da Regra *
                    </label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        placeholder="Ex: Lembrete 3 dias antes do vencimento"
                        required
                    />
                    <p v-if="form.errors?.name" class="text-red-600 text-sm mt-1">{{ form.errors.name }}</p>
                </div>

                <!-- Configuração do Gatilho -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Tipo do Gatilho *
                        </label>
                        <select
                            v-model="form.trigger_type"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            required
                        >
                            <option value="">Selecione o tipo</option>
                            <option value="before_due">Antes do vencimento</option>
                            <option value="on_due">No dia do vencimento</option>
                            <option value="after_due">Após o vencimento</option>
                        </select>
                        <p v-if="form.errors?.trigger_type" class="text-red-600 text-sm mt-1">{{ form.errors.trigger_type }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            {{ getDaysLabel }}
                        </label>
                        <input
                            v-model.number="form.days_offset"
                            type="number"
                            min="0"
                            max="365"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            :placeholder="getDaysPlaceholder"
                            :disabled="form.trigger_type === 'on_due'"
                        />
                        <p v-if="form.errors?.days_offset" class="text-red-600 text-sm mt-1">{{ form.errors.days_offset }}</p>
                    </div>
                </div>

                <!-- Frequência -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Frequência de Envio *
                    </label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input
                                v-model="form.frequency"
                                type="radio"
                                value="once"
                                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300"
                            />
                            <span class="ml-3 text-sm text-gray-700">
                                <strong>Uma vez</strong> - Enviar apenas uma vez por conta
                            </span>
                        </label>
                        <label class="flex items-center">
                            <input
                                v-model="form.frequency"
                                type="radio"
                                value="daily"
                                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300"
                            />
                            <span class="ml-3 text-sm text-gray-700">
                                <strong>Diário</strong> - Repetir todos os dias enquanto a condição for atendida
                            </span>
                        </label>
                    </div>
                    <p v-if="form.errors?.frequency" class="text-red-600 text-sm mt-1">{{ form.errors.frequency }}</p>
                </div>

                <!-- Horário de Envio -->
                <div>
                    <label for="scheduled_time" class="block text-sm font-medium text-gray-700 mb-2">
                        Horário de Envio (opcional)
                    </label>
                    <input
                        id="scheduled_time"
                        v-model="form.scheduled_time"
                        type="time"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        placeholder="HH:MM"
                    />
                    <p class="text-xs text-gray-500 mt-1">
                        <i class="fas fa-info-circle mr-1"></i>
                        Se definido, notificações serão enviadas apenas no horário especificado (janela de 10 minutos).
                        Deixe em branco para enviar em qualquer horário.
                    </p>
                    <p v-if="form.errors?.scheduled_time" class="text-red-600 text-sm mt-1">{{ form.errors.scheduled_time }}</p>
                </div>

                <!-- Template da Mensagem -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Template da Mensagem *
                    </label>
                    <NotificationTemplateEditor
                        v-model="form.message_template"
                        :error="form.errors?.message_template"
                    />
                </div>

                <!-- Status da Regra -->
                <div class="flex items-center">
                    <input
                        id="is_active"
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
                    />
                    <label for="is_active" class="ml-3 text-sm text-gray-700">
                        Regra ativa
                    </label>
                </div>

                <!-- Botões -->
                <div class="flex items-center justify-end space-x-4 pt-6 border-t">
                    <Link 
                        href="/notifications"
                        class="px-6 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors"
                    >
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-6 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors disabled:opacity-50"
                    >
                        <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                        <i v-else class="fas fa-save mr-2"></i>
                        {{ form.processing ? 'Salvando...' : 'Salvar Alterações' }}
                    </button>
                </div>
            </form>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { computed, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import NotificationTemplateEditor from '@/Components/NotificationTemplateEditor.vue'

const props = defineProps({
    rule: {
        type: Object,
        required: true
    }
})

const form = useForm({
    name: props.rule.name || '',
    trigger_type: props.rule.trigger_type || '',
    days_offset: props.rule.days_offset || 0,
    frequency: props.rule.frequency || 'once',
    scheduled_time: props.rule.scheduled_time || '',
    message_template: props.rule.message_template || '',
    is_active: props.rule.is_active || true
})



const getDaysLabel = computed(() => {
    switch (form.trigger_type) {
        case 'before_due':
            return 'Dias antes do vencimento *'
        case 'after_due':
            return 'Dias após o vencimento *'
        case 'on_due':
            return 'Dias (não aplicável)'
        default:
            return 'Quantidade de dias'
    }
})

const getDaysPlaceholder = computed(() => {
    switch (form.trigger_type) {
        case 'before_due':
            return 'Ex: 3 (para 3 dias antes)'
        case 'after_due':
            return 'Ex: 1 (para 1 dia após)'
        case 'on_due':
            return 'Não aplicável'
        default:
            return 'Digite a quantidade'
    }
})



// Zerar days_offset quando for "no dia do vencimento"
watch(() => form.trigger_type, (newType) => {
    if (newType === 'on_due') {
        form.days_offset = 0
    }
})



const submit = () => {
    form.put(`/notifications/${props.rule.id}`, {
        onSuccess: () => {
            // Será redirecionado automaticamente
        }
    })
}
</script>