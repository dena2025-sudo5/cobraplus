<template>
    <div class="export-button">
        <!-- Botão principal -->
        <button
            @click="toggleDropdown"
            :disabled="isExporting"
            type="button"
            class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
            <i v-if="!isExporting" class="fas fa-download mr-2"></i>
            <i v-else class="fas fa-spinner fa-spin mr-2"></i>
            {{ isExporting ? 'Exportando...' : 'Exportar' }}
            <i class="fas fa-chevron-down ml-2"></i>
        </button>

        <!-- Dropdown de formatos -->
        <div 
            v-if="showDropdown"
            class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 z-50"
        >
            <div class="py-1">
                <button
                    v-for="format in formats"
                    :key="format.value"
                    @click="exportData(format.value)"
                    :disabled="isExporting"
                    class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i :class="format.icon" class="mr-3 text-gray-400"></i>
                    <div>
                        <div class="font-medium">{{ format.label }}</div>
                        <div class="text-xs text-gray-500">{{ format.description }}</div>
                    </div>
                </button>
            </div>
        </div>

        <!-- Backdrop para fechar dropdown -->
        <div 
            v-if="showDropdown"
            @click="showDropdown = false"
            class="fixed inset-0 z-40"
        ></div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    reportType: {
        type: String,
        required: true
    },
    filters: {
        type: Object,
        default: () => ({})
    },
    disabled: {
        type: Boolean,
        default: false
    }
})

const emit = defineEmits(['export-start', 'export-success', 'export-error'])

const showDropdown = ref(false)
const isExporting = ref(false)

const formats = computed(() => [
    {
        value: 'pdf',
        label: 'PDF (.pdf)',
        description: 'Relatório profissional formatado',
        icon: 'fas fa-file-pdf text-red-600'
    }
])

const toggleDropdown = () => {
    if (!props.disabled && !isExporting.value) {
        showDropdown.value = !showDropdown.value
    }
}

const exportData = async (format) => {
    if (isExporting.value || props.disabled) return

    try {
        isExporting.value = true
        showDropdown.value = false
        
        emit('export-start', { format, reportType: props.reportType })

        // Fazer requisição para o endpoint de exportação
        const exportData = {
            format,
            ...props.filters
        }

        const response = await fetch(`/reports/export/${props.reportType}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(exportData)
        })

        if (!response.ok) {
            throw new Error('Erro na exportação')
        }

        // Fazer download do arquivo
        const blob = await response.blob()
        const url = window.URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        
        // Extrair nome do arquivo do header Content-Disposition ou usar padrão
        const contentDisposition = response.headers.get('Content-Disposition')
        let filename = `relatorio_${props.reportType}_${new Date().toISOString().split('T')[0]}.${format}`
        
        if (contentDisposition) {
            const filenameMatch = contentDisposition.match(/filename="(.+)"/)
            if (filenameMatch) {
                filename = filenameMatch[1]
            }
        }
        
        link.download = filename
        document.body.appendChild(link)
        link.click()
        document.body.removeChild(link)
        window.URL.revokeObjectURL(url)

        emit('export-success', { format, reportType: props.reportType })

        // Mostrar notificação de sucesso
        showNotification('success', `Relatório exportado com sucesso em formato ${format.toUpperCase()}!`)
        
    } catch (error) {
        console.error('Erro na exportação:', error)
        emit('export-error', { format, reportType: props.reportType, error })
        
        // Mostrar notificação de erro
        showNotification('error', 'Erro ao exportar relatório. Tente novamente.')
    } finally {
        isExporting.value = false
    }
}

const showNotification = (type, message) => {
    // Criar notificação simples
    const notification = document.createElement('div')
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg ${
        type === 'success' 
            ? 'bg-green-100 border border-green-400 text-green-700' 
            : 'bg-red-100 border border-red-400 text-red-700'
    }`
    
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `
    
    document.body.appendChild(notification)
    
    // Remover após 5 segundos
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification)
        }
    }, 5000)
}
</script>

<style scoped>
.export-button {
    position: relative;
    display: inline-block;
}
</style>