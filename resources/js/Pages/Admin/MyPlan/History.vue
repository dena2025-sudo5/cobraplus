<template>
  <DesktopLayout title="Histórico de Assinaturas">
    <div class="py-6 sm:py-12">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4 sm:mb-6 space-y-4 sm:space-y-0">
          <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <button 
              @click="$inertia.visit(route('admin.my-plan'))"
              class="inline-flex items-center justify-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150 w-full sm:w-auto"
            >
              <i class="fas fa-arrow-left mr-2"></i>
              Voltar
            </button>
            <div class="text-center sm:text-left">
              <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Histórico de Assinaturas</h1>
              <p class="text-gray-600 mt-1 text-sm sm:text-base">Visualize o histórico completo das suas assinaturas</p>
            </div>
          </div>
        </div>

        <!-- Lista de Assinaturas -->
        <div v-if="subscriptions && subscriptions.length > 0" class="space-y-4">
          <div 
            v-for="subscription in subscriptions" 
            :key="subscription.id"
            class="bg-white overflow-hidden shadow-xl sm:rounded-lg"
          >
            <div class="p-4 sm:p-6">
              <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-3 sm:gap-4 mb-4">
                <div class="flex-1">
                  <h3 class="text-base sm:text-lg font-semibold text-gray-900">
                    {{ subscription.plan?.name || 'Plano não encontrado' }}
                  </h3>
                  <p class="text-gray-600 text-sm sm:text-base">
                    {{ subscription.plan?.description || 'Descrição não disponível' }}
                  </p>
                </div>
                <span 
                  :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium self-start',
                    getStatusClass(subscription.status)
                  ]"
                >
                  {{ getStatusLabel(subscription.status) }}
                </span>
              </div>
              
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-4">
                <div>
                  <p class="text-xs sm:text-sm text-gray-600">Preço</p>
                  <p class="font-semibold text-base sm:text-lg text-green-600">
                    {{ subscription.plan ? formatPrice(subscription.plan.price) : 'N/A' }}
                  </p>
                </div>
                <div>
                  <p class="text-xs sm:text-sm text-gray-600">Período de Cobrança</p>
                  <p class="font-semibold text-sm sm:text-base">
                    {{ subscription.plan?.billing_cycle || 'N/A' }}
                  </p>
                </div>
                <div>
                  <p class="text-xs sm:text-sm text-gray-600">Duração</p>
                  <p class="font-semibold text-sm sm:text-base">
                    {{ calculateDuration(subscription) }}
                  </p>
                </div>
              </div>
              
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 text-xs sm:text-sm">
                <div>
                  <p class="text-gray-600">Início da Assinatura</p>
                  <p class="font-medium">
                    <i class="fas fa-calendar mr-2 text-blue-500"></i>
                    {{ formatDateTime(subscription.created_at) }}
                  </p>
                </div>
                <div v-if="subscription.ends_at">
                  <p class="text-gray-600">Fim da Assinatura</p>
                  <p class="font-medium">
                    <i class="fas fa-calendar-times mr-2 text-red-500"></i>
                    {{ formatDateTime(subscription.ends_at) }}
                  </p>
                </div>
              </div>
              
              <!-- Recursos do Plano -->
              <div v-if="subscription.plan?.features" class="mt-4 pt-4 border-t">
                <h4 class="font-semibold mb-2 text-sm sm:text-base">Recursos Inclusos:</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <div 
                    v-for="(feature, index) in parsePlanFeatures(subscription.plan.features).slice(0, 6)" 
                    :key="index"
                    class="flex items-start gap-2 text-xs sm:text-sm"
                  >
                    <i class="fas fa-check-circle text-green-500 text-xs mt-0.5 flex-shrink-0"></i>
                    <span>{{ feature }}</span>
                  </div>
                  <div v-if="parsePlanFeatures(subscription.plan.features).length > 6" class="text-xs sm:text-sm text-gray-500">
                    +{{ parsePlanFeatures(subscription.plan.features).length - 6 }} recursos adicionais
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Estado Vazio -->
        <div v-else class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 sm:p-8 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 sm:h-16 sm:w-16 rounded-full bg-gray-100 mb-4">
              <i class="fas fa-history text-gray-400 text-xl sm:text-2xl"></i>
            </div>
            <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-2">Nenhum histórico encontrado</h3>
            <p class="text-gray-600 mb-4 text-sm sm:text-base px-4">
              Você ainda não possui histórico de assinaturas.
            </p>
            <button 
              @click="$inertia.visit(route('admin.my-plan'))"
              class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150 w-full sm:w-auto"
            >
              Visualizar planos disponíveis
            </button>
          </div>
        </div>

        <!-- Resumo -->
        <div v-if="subscriptions && subscriptions.length > 0" class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-4 sm:p-6">
            <h3 class="text-base sm:text-lg font-semibold mb-4">Resumo</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
              <div class="text-center p-3 sm:p-4 bg-blue-50 rounded-lg">
                <p class="text-xl sm:text-2xl font-bold text-blue-600">
                  {{ subscriptions.length }}
                </p>
                <p class="text-xs sm:text-sm text-gray-600">Total de Assinaturas</p>
              </div>
              <div class="text-center p-3 sm:p-4 bg-green-50 rounded-lg">
                <p class="text-xl sm:text-2xl font-bold text-green-600">
                  {{ activeSubscriptionsCount }}
                </p>
                <p class="text-xs sm:text-sm text-gray-600">Assinaturas Ativas</p>
              </div>
              <div class="text-center p-3 sm:p-4 bg-purple-50 rounded-lg">
                <p class="text-xl sm:text-2xl font-bold text-purple-600">
                  {{ formatPrice(totalSpent) }}
                </p>
                <p class="text-xs sm:text-sm text-gray-600">Total Investido</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { computed } from 'vue'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
  auth: Object,
  subscriptions: Array,
  team: Object
})

const activeSubscriptionsCount = computed(() => {
  return props.subscriptions?.filter(sub => sub.status === 'active').length || 0
})

const totalSpent = computed(() => {
  return props.subscriptions?.reduce((total, sub) => {
    return total + (sub.plan?.price || 0)
  }, 0) || 0
})

const parsePlanFeatures = (features) => {
  if (!features) return []
  
  try {
    // Se já é um array, retorna diretamente
    if (Array.isArray(features)) {
      return features
    }
    
    // Se é uma string, tenta fazer parse
    if (typeof features === 'string') {
      return JSON.parse(features)
    }
    
    return []
  } catch (error) {
    console.warn('Erro ao analisar recursos do plano:', error)
    return []
  }
}

const formatPrice = (price) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(price)
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('pt-BR', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatDateTime = (date) => {
  return new Date(date).toLocaleString('pt-BR')
}

const getStatusClass = (status) => {
  const statusConfig = {
    'active': 'bg-green-100 text-green-800',
    'inactive': 'bg-gray-100 text-gray-800',
    'cancelled': 'bg-red-100 text-red-800',
    'expired': 'bg-yellow-100 text-yellow-800',
    'pending': 'bg-blue-100 text-blue-800'
  }
  return statusConfig[status] || 'bg-gray-100 text-gray-800'
}

const getStatusLabel = (status) => {
  const statusLabels = {
    'active': 'Ativo',
    'inactive': 'Inativo',
    'cancelled': 'Cancelado',
    'expired': 'Expirado',
    'pending': 'Pendente'
  }
  return statusLabels[status] || status
}

const calculateDuration = (subscription) => {
  if (!subscription.created_at) return 'N/A'
  
  const start = new Date(subscription.created_at)
  const end = subscription.ends_at ? new Date(subscription.ends_at) : new Date()
  const diffTime = Math.abs(end - start)
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24))
  
  if (diffDays < 30) {
    return `${diffDays} dias`
  } else if (diffDays < 365) {
    const months = Math.floor(diffDays / 30)
    return `${months} ${months === 1 ? 'mês' : 'meses'}`
  } else {
    const years = Math.floor(diffDays / 365)
    return `${years} ${years === 1 ? 'ano' : 'anos'}`
  }
}
</script>