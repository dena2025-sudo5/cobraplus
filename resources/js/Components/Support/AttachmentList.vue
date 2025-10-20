<script setup>
defineProps({
    attachments: {
        type: Array,
        required: true
    }
});

const getFileIcon = (mimeType) => {
    if (mimeType?.startsWith('image/')) return 'fa-file-image';
    if (mimeType?.startsWith('video/')) return 'fa-file-video';
    if (mimeType?.includes('pdf')) return 'fa-file-pdf';
    if (mimeType?.includes('word')) return 'fa-file-word';
    if (mimeType?.includes('excel') || mimeType?.includes('spreadsheet')) return 'fa-file-excel';
    return 'fa-file';
};

const getFileIconColor = (mimeType) => {
    if (mimeType?.startsWith('image/')) return 'text-purple-500';
    if (mimeType?.startsWith('video/')) return 'text-pink-500';
    if (mimeType?.includes('pdf')) return 'text-red-500';
    if (mimeType?.includes('word')) return 'text-blue-500';
    if (mimeType?.includes('excel') || mimeType?.includes('spreadsheet')) return 'text-green-500';
    return 'text-gray-500';
};

const formatFileSize = (bytes) => {
    if (!bytes) return 'N/A';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};
</script>

<template>
    <div class="space-y-2">
        <div
            v-for="attachment in attachments"
            :key="attachment.id"
            class="flex items-center gap-3 p-3 bg-white rounded-lg border border-gray-200 hover:bg-gray-50 transition-colors"
        >
            <i 
                class="fas text-2xl" 
                :class="[getFileIcon(attachment.mime_type), getFileIconColor(attachment.mime_type)]"
            ></i>
            
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 truncate">
                    {{ attachment.original_filename }}
                </p>
                <p class="text-xs text-gray-500">
                    {{ formatFileSize(attachment.file_size) }}
                </p>
            </div>

            <a
                :href="attachment.file_path"
                download
                class="flex-shrink-0 text-indigo-600 hover:text-indigo-800 transition-colors"
                title="Baixar arquivo"
            >
                <i class="fas fa-download"></i>
            </a>
        </div>
    </div>
</template>
