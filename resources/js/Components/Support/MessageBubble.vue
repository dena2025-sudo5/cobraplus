<script setup>
import { computed } from 'vue';
import AttachmentList from './AttachmentList.vue';

const props = defineProps({
    message: {
        type: Object,
        required: true
    },
    isOwn: {
        type: Boolean,
        default: false
    },
    showAvatar: {
        type: Boolean,
        default: true
    }
});

const isInternal = computed(() => props.message.visibility === 'internal');

const bubbleClasses = computed(() => {
    if (isInternal.value) {
        return 'bg-yellow-50 border-yellow-200 border-2';
    }
    return props.isOwn 
        ? 'bg-indigo-100 border-indigo-200' 
        : 'bg-gray-100 border-gray-200';
});

const formatDate = (date) => {
    return new Date(date).toLocaleString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <div class="flex gap-3" :class="{ 'flex-row-reverse': isOwn }">
        <div v-if="showAvatar" class="flex-shrink-0">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-400 to-indigo-600 flex items-center justify-center text-white font-semibold">
                {{ message.user?.name?.charAt(0).toUpperCase() || 'U' }}
            </div>
        </div>

        <div class="flex-1 max-w-2xl" :class="{ 'flex flex-col items-end': isOwn }">
            <div class="flex items-baseline gap-2 mb-1" :class="{ 'flex-row-reverse': isOwn }">
                <span class="text-sm font-medium text-gray-900">
                    {{ message.user?.name || 'Usuário' }}
                </span>
                <span class="text-xs text-gray-500">
                    {{ formatDate(message.created_at) }}
                </span>
                <span v-if="isInternal" class="text-xs font-semibold text-yellow-700 bg-yellow-100 px-2 py-0.5 rounded">
                    <i class="fas fa-lock mr-1"></i>Nota Interna
                </span>
                <span v-if="message.is_edited" class="text-xs text-gray-400">
                    (editada)
                </span>
            </div>

            <div class="rounded-lg p-4 border" :class="bubbleClasses">
                <div class="text-sm text-gray-800 whitespace-pre-wrap break-words">
                    {{ message.body }}
                </div>

                <AttachmentList 
                    v-if="message.attachments && message.attachments.length > 0"
                    :attachments="message.attachments"
                    class="mt-3"
                />
            </div>
        </div>
    </div>
</template>
