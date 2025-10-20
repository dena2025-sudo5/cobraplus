<script setup>
import { ref } from 'vue';

const props = defineProps({
    multiple: {
        type: Boolean,
        default: false
    },
    accept: {
        type: String,
        default: ''
    },
    maxSize: {
        type: Number,
        default: 5120
    }
});

const emit = defineEmits(['update:modelValue', 'filesSelected']);

const input = ref(null);
const selectedFiles = ref([]);

const handleFileChange = (event) => {
    const files = Array.from(event.target.files);
    
    const validFiles = files.filter(file => {
        const sizeInKB = file.size / 1024;
        return sizeInKB <= props.maxSize;
    });

    selectedFiles.value = validFiles;
    emit('update:modelValue', validFiles);
    emit('filesSelected', validFiles);
};

const removeFile = (index) => {
    selectedFiles.value.splice(index, 1);
    emit('update:modelValue', selectedFiles.value);
    emit('filesSelected', selectedFiles.value);
    
    if (selectedFiles.value.length === 0 && input.value) {
        input.value.value = '';
    }
};

const formatFileSize = (bytes) => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

defineExpose({ 
    focus: () => input.value?.focus(),
    clear: () => {
        selectedFiles.value = [];
        if (input.value) input.value.value = '';
    }
});
</script>

<template>
    <div>
        <input
            ref="input"
            type="file"
            :multiple="multiple"
            :accept="accept"
            @change="handleFileChange"
            class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full"
        >
        
        <div v-if="selectedFiles.length > 0" class="mt-3 space-y-2">
            <div
                v-for="(file, index) in selectedFiles"
                :key="index"
                class="flex items-center justify-between p-2 bg-gray-50 rounded-md border border-gray-200"
            >
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    <i class="fas fa-file text-gray-400"></i>
                    <span class="text-sm text-gray-700 truncate">{{ file.name }}</span>
                    <span class="text-xs text-gray-500">{{ formatFileSize(file.size) }}</span>
                </div>
                <button
                    type="button"
                    @click="removeFile(index)"
                    class="ml-2 text-red-500 hover:text-red-700 transition-colors"
                >
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>
</template>
