import { ref } from 'vue';

export function useAttachmentUploader(options = {}) {
    const maxSize = options.maxSize || 5 * 1024 * 1024; // 5MB default
    const allowedTypes = options.allowedTypes || [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain'
    ];

    const files = ref([]);
    const errors = ref([]);
    const previews = ref([]);

    const validateFile = (file) => {
        const validationErrors = [];

        // Check file size
        if (file.size > maxSize) {
            validationErrors.push(`${file.name} excede o tamanho máximo de ${maxSize / (1024 * 1024)}MB`);
        }

        // Check file type
        if (!allowedTypes.includes(file.type)) {
            validationErrors.push(`${file.name} não é um tipo de arquivo permitido`);
        }

        return validationErrors;
    };

    const addFiles = (newFiles) => {
        errors.value = [];

        newFiles.forEach(file => {
            const fileErrors = validateFile(file);
            
            if (fileErrors.length > 0) {
                errors.value.push(...fileErrors);
            } else {
                files.value.push(file);
                
                // Create preview for images
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        previews.value.push({
                            file,
                            url: e.target.result
                        });
                    };
                    reader.readAsDataURL(file);
                }
            }
        });
    };

    const removeFile = (index) => {
        const removedFile = files.value[index];
        files.value.splice(index, 1);
        
        // Remove preview if exists
        const previewIndex = previews.value.findIndex(p => p.file === removedFile);
        if (previewIndex > -1) {
            previews.value.splice(previewIndex, 1);
        }
    };

    const clearAll = () => {
        files.value = [];
        errors.value = [];
        previews.value = [];
    };

    const formatFileSize = (bytes) => {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    };

    return {
        files,
        errors,
        previews,
        addFiles,
        removeFile,
        clearAll,
        formatFileSize
    };
}
