<template>
    <div class="relative" ref="dropdownRef">
        <!-- Notification Bell Button -->
        <button 
            @click="toggleDropdown"
            class="relative p-3 rounded-xl hover:bg-gray-100 transition-colors"
            :class="{ 'bg-gray-100': isOpen }"
        >
            <i class="fas fa-bell text-gray-600 text-lg"></i>
            <span 
                v-if="unreadCount > 0"
                class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 rounded-full text-xs text-white flex items-center justify-center"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown Panel -->
        <div 
            v-if="isOpen"
            class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-lg border border-gray-200 z-50 max-h-96 overflow-hidden"
        >
            <!-- Header -->
            <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">Notificações</h3>
                    <div class="flex items-center space-x-2">
                        <button 
                            v-if="unreadCount > 0"
                            @click="markAllAsRead"
                            class="text-xs text-emerald-600 hover:text-emerald-700 font-medium"
                        >
                            Marcar todas como lidas
                        </button>
                        <button 
                            @click="refreshNotifications"
                            :disabled="isRefreshing"
                            class="p-1 text-gray-400 hover:text-gray-600 transition-colors disabled:opacity-50"
                        >
                            <i :class="['fas fa-sync-alt text-xs', { 'fa-spin': isRefreshing }]"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="max-h-80 overflow-y-auto">
                <div v-if="isLoading" class="p-4 text-center">
                    <i class="fas fa-spinner fa-spin text-gray-400 text-lg mb-2"></i>
                    <p class="text-sm text-gray-500">Carregando notificações...</p>
                </div>

                <div v-else-if="notifications.length === 0" class="p-6 text-center">
                    <i class="fas fa-bell-slash text-gray-300 text-2xl mb-2"></i>
                    <p class="text-sm text-gray-500">Nenhuma notificação</p>
                </div>

                <div v-else class="divide-y divide-gray-100">
                    <div 
                        v-for="notification in notifications" 
                        :key="notification.id"
                        class="p-4 hover:bg-gray-50 transition-colors cursor-pointer"
                        :class="{ 'bg-blue-50': !notification.read }"
                        @click="markAsRead(notification)"
                    >
                        <div class="flex items-start space-x-3">
                            <!-- Icon -->
                            <div 
                                class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center"
                                :class="getNotificationIconClass(notification.type)"
                            >
                                <i :class="getNotificationIcon(notification.type)" class="text-sm"></i>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 line-clamp-2">
                                    {{ notification.title }}
                                </p>
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2">
                                    {{ notification.message }}
                                </p>
                                <p class="text-xs text-gray-400 mt-2">
                                    {{ formatTime(notification.created_at) }}
                                </p>
                            </div>

                            <!-- Unread indicator -->
                            <div v-if="!notification.read" class="flex-shrink-0 w-2 h-2 bg-blue-500 rounded-full"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 py-3 border-t border-gray-200 bg-gray-50 rounded-b-xl">
                <Link 
                    href="/my-notifications" 
                    class="block text-center text-sm text-emerald-600 hover:text-emerald-700 font-medium"
                    @click="closeDropdown"
                >
                    Ver todas as notificações
                </Link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { formatTimeAgoBrasilia } from '@/utils/timezone.js'

const isOpen = ref(false)
const isLoading = ref(false)
const isRefreshing = ref(false)
const notifications = ref([])
const dropdownRef = ref(null)

// Computed
const unreadCount = computed(() => {
    return notifications.value.filter(n => !n.read).length
})

// Methods
const toggleDropdown = () => {
    isOpen.value = !isOpen.value
}

const closeDropdown = () => {
    isOpen.value = false
}

const loadNotifications = async () => {
    isLoading.value = true
    try {
        const response = await fetch('/api/notifications/recent', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            credentials: 'same-origin'
        })
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`)
        }
        
        const contentType = response.headers.get('content-type')
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text()
            console.error('Resposta não é JSON:', text)
            throw new Error('Resposta do servidor não é JSON válido')
        }
        
        const data = await response.json()
        notifications.value = data.notifications || []
    } catch (error) {
        console.error('Erro ao carregar notificações:', error)
        notifications.value = []
    } finally {
        isLoading.value = false
    }
}

const refreshNotifications = async () => {
    isRefreshing.value = true
    await loadNotifications()
    isRefreshing.value = false
}

const markAsRead = async (notification) => {
    if (!notification.read) {
        notification.read = true
        try {
            await fetch(`/api/notifications/${notification.id}/read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                }
            })
        } catch (error) {
            console.error('Erro ao marcar notificação como lida:', error)
        }
    }
    
    // Buscar transaction_id (pode estar direto ou em data)
    const transactionId = notification.transaction_id || notification.data?.transaction_id
    
    // Redirecionar para a transação financeira se houver transaction_id
    if (transactionId) {
        closeDropdown()
        router.visit(`/financial/${transactionId}`)
    }
}

const markAllAsRead = async () => {
    notifications.value.forEach(n => n.read = true)
    try {
        await fetch('/api/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        })
    } catch (error) {
        console.error('Erro ao marcar todas como lidas:', error)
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

// Click outside handler
const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        closeDropdown()
    }
}

// Lifecycle
onMounted(() => {
    document.addEventListener('click', handleClickOutside)
    loadNotifications()
})

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
})
</script>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>