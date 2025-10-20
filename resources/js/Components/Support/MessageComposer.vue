<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import TextareaInput from '../TextareaInput.vue';
import FileInput from '../FileInput.vue';
import InputLabel from '../InputLabel.vue';
import InputError from '../InputError.vue';
import PrimaryButton from '../PrimaryButton.vue';
import SecondaryButton from '../SecondaryButton.vue';

const props = defineProps({
    ticketId: {
        type: Number,
        required: true
    },
    routeName: {
        type: String,
        required: true
    },
    canAddInternal: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['messageSent']);

const form = useForm({
    body: '',
    visibility: 'public',
    attachments: []
});

const fileInput = ref(null);

const submitMessage = () => {
    form.post(route(props.routeName, props.ticketId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) {
                fileInput.value.clear();
            }
            emit('messageSent');
        }
    });
};

const handleFilesSelected = (files) => {
    form.attachments = files;
};
</script>

<template>
    <form @submit.prevent="submitMessage" class="bg-white rounded-lg border border-gray-200 p-4">
        <div class="space-y-4">
            <div>
                <InputLabel for="message" value="Sua Mensagem" />
                <TextareaInput
                    id="message"
                    v-model="form.body"
                    :rows="4"
                    placeholder="Digite sua mensagem..."
                    class="mt-1 block w-full"
                />
                <InputError :message="form.errors.body" class="mt-2" />
            </div>

            <div v-if="canAddInternal" class="flex items-center gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="radio"
                        v-model="form.visibility"
                        value="public"
                        class="text-indigo-600 focus:ring-indigo-500"
                    />
                    <span class="text-sm text-gray-700">
                        <i class="fas fa-globe mr-1"></i>Pública
                    </span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="radio"
                        v-model="form.visibility"
                        value="internal"
                        class="text-yellow-600 focus:ring-yellow-500"
                    />
                    <span class="text-sm text-gray-700">
                        <i class="fas fa-lock mr-1"></i>Nota Interna
                    </span>
                </label>
            </div>

            <div>
                <InputLabel for="attachments" value="Anexos (opcional)" />
                <FileInput
                    ref="fileInput"
                    id="attachments"
                    multiple
                    accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt"
                    :max-size="5120"
                    @files-selected="handleFilesSelected"
                    class="mt-1"
                />
                <p class="mt-1 text-xs text-gray-500">
                    Máximo 5MB por arquivo. Formatos: imagens, PDF, DOC, XLS, TXT
                </p>
                <InputError :message="form.errors.attachments" class="mt-2" />
            </div>

            <div class="flex justify-end gap-2">
                <SecondaryButton
                    type="button"
                    @click="form.reset()"
                    :disabled="form.processing"
                >
                    Limpar
                </SecondaryButton>
                <PrimaryButton
                    type="submit"
                    :disabled="!form.body || form.processing"
                    :class="{ 'opacity-50': !form.body || form.processing }"
                >
                    <i class="fas fa-paper-plane mr-2"></i>
                    {{ form.processing ? 'Enviando...' : 'Enviar Mensagem' }}
                </PrimaryButton>
            </div>
        </div>
    </form>
</template>
