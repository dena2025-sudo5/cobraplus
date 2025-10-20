<template>
    <Head title="Minhas Notificações - CobraPLus" />
    
    <DesktopLayout>
        <!-- Toast de Notificação -->
        <Transition name="slide-fade">
            <div 
                v-if="toast.show" 
                class="fixed top-4 right-4 z-50 max-w-md"
                :class="{
                    'bg-green-500': toast.type === 'success',
                    'bg-red-500': toast.type === 'error',
                    'bg-yellow-500': toast.type === 'warning',
                    'bg-blue-500': toast.type === 'info'
                }"
            >
                <div class="flex items-center p-4 rounded-lg shadow-lg text-white">
                    <i 
                        class="mr-3 text-xl"
                        :class="{
                            'fas fa-check-circle': toast.type === 'success',
                            'fas fa-exclamation-circle': toast.type === 'error',
                            'fas fa-exclamation-triangle': toast.type === 'warning',
                            'fas fa-info-circle': toast.type === 'info'
                        }"
                    ></i>
                    <span class="flex-1">{{ toast.message }}</span>
                    <button @click="toast.show = false" class="ml-3 text-white hover:text-gray-200">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </Transition>
        
        <!-- Header -->
        <div class="mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Minhas Notificações</h1>
                    <p class="text-gray-600">Gerencie suas notificações de cobranças e alertas</p>
                </div>
                
                <!-- Ações -->
                <div class="flex flex-col sm:flex-row gap-3 mt-4 sm:mt-0">
                    <button 
                        v-if="stats.unread > 0"
                        @click="markAllAsRead"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors font-medium"
                        :disabled="processing"
                    >
                        <i v-if="processing" class="fas fa-spinner fa-spin mr-2"></i>
                        <i v-else class="fas fa-check-double mr-2"></i>
                        Marcar todas como lidas
                    </button>
                    
                    <button 
                        v-if="stats.total > 0"
                        @click="confirmDeleteAll"
                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors font-medium"
                        :disabled="processing"
                    >
                        <i v-if="processing" class="fas fa-spinner fa-spin mr-2"></i>
                        <i v-else class="fas fa-trash mr-2"></i>
                        Excluir todas
                    </button>
                </div>
            </div>
            
            <!-- Estatísticas -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-bell text-white text-sm"></i>
                        </div>
                        <div>
                            <p class="text-sm text-blue-600 font-medium">Total</p>
                            <p class="text-xl font-bold text-blue-900">{{ stats.total }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-orange-500 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-exclamation-circle text-white text-sm"></i>
                        </div>
                        <div>
                            <p class="text-sm text-orange-600 font-medium">Não lidas</p>
                            <p class="text-xl font-bold text-orange-900">{{ stats.unread }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-green-500 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-check text-white text-sm"></i>
                        </div>
                        <div>
                            <p class="text-sm text-green-600 font-medium">Lidas</p>
                            <p class="text-xl font-bold text-green-900">{{ stats.read }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de Notificações -->
        <div class="bg-white rounded-xl shadow-sm border">
            <div v-if="notifications.data.length === 0" class="p-8 text-center">
                <i class="fas fa-bell-slash text-gray-400 text-3xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma notificação</h3>
                <p class="text-gray-500">Você não possui notificações no momento</p>
            </div>
            
            <div v-else class="divide-y divide-gray-200">
                <div 
                    v-for="notification in notifications.data" 
                    :key="notification.id"
                    class="p-4 hover:bg-gray-50 transition-colors"
                    :class="{ 'bg-blue-50': !notification.read }"
                >
                    <div class="flex items-start space-x-4">
                        <!-- Ícone -->
                        <div 
                            class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center"
                            :class="getNotificationIconClass(notification.type)"
                        >
                            <i :class="getNotificationIcon(notification.type)" class="text-sm"></i>
                        </div>

                        <!-- Conteúdo -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ notification.title }}
                                    </p>
                                    <p class="text-sm text-gray-600 mt-1">
                                        {{ notification.message }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-2">
                                        {{ formatTime(notification.created_at) }}
                                    </p>
                                </div>
                                
                                <!-- Ações -->
                                <div class="flex items-center space-x-2 ml-4">
                                    <button 
                                        v-if="!notification.read"
                                        @click="markAsRead(notification)"
                                        class="text-blue-600 hover:text-blue-700 text-xs font-medium"
                                        title="Marcar como lida"
                                    >
                                        <i class="fas fa-check"></i>
                                    </button>
                                    
                                    <button 
                                        @click="deleteNotification(notification)"
                                        class="text-red-600 hover:text-red-700 text-xs font-medium"
                                        title="Excluir"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Indicador não lida -->
                        <div v-if="!notification.read" class="flex-shrink-0 w-2 h-2 bg-blue-500 rounded-full"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Paginação -->
        <div v-if="notifications.data.length > 0" class="mt-6">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    Mostrando {{ notifications.from }} a {{ notifications.to }} de {{ notifications.total }} resultados
                </div>
                
                <div class="flex space-x-2">
                    <Link 
                        v-if="notifications.prev_page_url"
                        :href="notifications.prev_page_url"
                        class="px-3 py-2 text-sm bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors"
                    >
                        <i class="fas fa-chevron-left mr-1"></i>
                        Anterior
                    </Link>
                    
                    <Link 
                        v-if="notifications.next_page_url"
                        :href="notifications.next_page_url"
                        class="px-3 py-2 text-sm bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors"
                    >
                        Próxima
                        <i class="fas fa-chevron-right ml-1"></i>
                    </Link>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { formatTimeAgoBrasilia } from '@/utils/timezone.js'

defineProps({
    notifications: Object,
    stats: Object
})

const processing = ref(false)
const toast = ref({ show: false, message: '', type: 'success' })

// Função auxiliar para mostrar mensagens
const showToast = (message, type = 'success') => {
    toast.value = { show: true, message, type }
    setTimeout(() => {
        toast.value.show = false
    }, 3000)
}

// Função auxiliar para obter CSRF token
const getCsrfToken = () => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    if (!token) {
        console.error('❌ CSRF token não encontrado na página')
    }
    return token
}

// Função auxiliar para tratar erros HTTP
const handleHttpError = async (response, operation) => {
    let errorMessage = `Erro ao ${operation}`
    
    try {
        const data = await response.json()
        errorMessage = data.message || errorMessage
        console.error(`❌ Erro HTTP ${response.status}:`, data)
    } catch {
        console.error(`❌ Erro HTTP ${response.status} sem resposta JSON`)
    }
    
    showToast(errorMessage, 'error')
    return errorMessage
}

// Métodos
const markAsRead = async (notification) => {
    try {
        console.log('🔵 Marcando notificação como lida:', notification.id)
        
        const response = await fetch(`/api/notifications/${notification.id}/read`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        })
        
        if (!response.ok) {
            await handleHttpError(response, 'marcar como lida')
            return
        }
        
        console.log('✅ Notificação marcada como lida')
        router.reload()
    } catch (error) {
        console.error('❌ Erro ao marcar como lida:', error)
        showToast('Erro de conexão. Verifique sua internet.', 'error')
    }
}

const markAllAsRead = async () => {
    processing.value = true
    try {
        console.log('🔵 Marcando todas as notificações como lidas')
        
        const response = await fetch('/api/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        })
        
        if (!response.ok) {
            await handleHttpError(response, 'marcar todas como lidas')
            return
        }
        
        console.log('✅ Todas as notificações marcadas como lidas')
        showToast('Todas as notificações foram marcadas como lidas', 'success')
        router.reload()
    } catch (error) {
        console.error('❌ Erro ao marcar todas como lidas:', error)
        showToast('Erro de conexão. Verifique sua internet.', 'error')
    } finally {
        processing.value = false
    }
}

const deleteNotification = async (notification) => {
    if (!confirm('Tem certeza que deseja excluir esta notificação?')) return
    
    try {
        console.log('🔵 Excluindo notificação:', notification.id)
        
        const csrfToken = getCsrfToken()
        if (!csrfToken) {
            showToast('Erro de segurança: Token CSRF ausente', 'error')
            return
        }
        
        const response = await fetch(`/my-notifications/${notification.id}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        
        console.log('🔵 Resposta da exclusão:', response.status, response.statusText)
        
        if (!response.ok) {
            await handleHttpError(response, 'excluir notificação')
            return
        }
        
        const data = await response.json()
        console.log('✅ Notificação excluída com sucesso:', data)
        
        showToast(data.message || 'Notificação excluída com sucesso', 'success')
        
        // Aguardar um pouco antes de recarregar
        setTimeout(() => {
            router.reload()
        }, 500)
    } catch (error) {
        console.error('❌ Erro ao excluir notificação:', error)
        showToast('Erro de conexão. Verifique sua internet.', 'error')
    }
}

const confirmDeleteAll = () => {
    if (confirm('Tem certeza que deseja excluir TODAS as notificações? Esta ação não pode ser desfeita.')) {
        deleteAllNotifications()
    }
}

const deleteAllNotifications = async () => {
    processing.value = true
    try {
        console.log('🔵 Excluindo todas as notificações')
        
        const csrfToken = getCsrfToken()
        if (!csrfToken) {
            showToast('Erro de segurança: Token CSRF ausente', 'error')
            processing.value = false
            return
        }
        
        const response = await fetch('/my-notifications', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        
        console.log('🔵 Resposta da exclusão em massa:', response.status, response.statusText)
        
        if (!response.ok) {
            await handleHttpError(response, 'excluir todas as notificações')
            return
        }
        
        const data = await response.json()
        console.log('✅ Todas as notificações excluídas:', data)
        
        showToast(data.message || 'Todas as notificações foram excluídas', 'success')
        
        // Aguardar um pouco antes de recarregar
        setTimeout(() => {
            router.reload()
        }, 500)
    } catch (error) {
        console.error('❌ Erro ao excluir todas as notificações:', error)
        showToast('Erro de conexão. Verifique sua internet.', 'error')
    } finally {
        processing.value = false
    }
}

const getNotificationIcon = (type) => {
    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        warning: 'fas fa-exclamation-triangle',
        info: 'fas fa-info-circle',
        notification: 'fas fa-bell'
    }
    return icons[type] || icons.info
}

const getNotificationIconClass = (type) => {
    const classes = {
        success: 'bg-green-100 text-green-600',
        error: 'bg-red-100 text-red-600',
        warning: 'bg-yellow-100 text-yellow-600',
        info: 'bg-blue-100 text-blue-600',
        notification: 'bg-gray-100 text-gray-600'
    }
    return classes[type] || classes.info
}

const formatTime = (dateString) => {
    return formatTimeAgoBrasilia(dateString)
}
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Animações do Toast */
.slide-fade-enter-active {
    transition: all 0.3s ease-out;
}

.slide-fade-leave-active {
    transition: all 0.3s ease-in;
}

.slide-fade-enter-from {
    transform: translateX(100%);
    opacity: 0;
}

.slide-fade-leave-to {
    transform: translateX(100%);
    opacity: 0;
}
</style>