<template>
  <DesktopLayout title="Meu Plano">
    <div class="py-6 sm:py-12">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-4 sm:mb-6">
          <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Meu Plano</h1>
            <p class="text-gray-600 mt-1 text-sm sm:text-base">Informações sobre sua assinatura atual</p>
          </div>
          <button 
            @click="$inertia.visit(route('admin.my-plan.history'))"
            class="inline-flex items-center justify-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150 w-full sm:w-auto"
          >
            <i class="fas fa-calendar mr-2"></i>
            Histórico
          </button>
        </div>

        <!-- Super Admin - Acesso Ilimitado -->
        <div v-if="isSuperAdmin" class="bg-gradient-to-r from-purple-500 to-indigo-600 overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3 mb-4">
              <i class="fas fa-crown text-yellow-300 text-2xl"></i>
              <h3 class="text-xl sm:text-2xl font-bold text-white">Super Administrador</h3>
            </div>
            
            <div class="bg-white/10 rounded-lg p-4 sm:p-6 backdrop-blur-sm">
              <div class="flex items-center gap-3 mb-4">
                <i class="fas fa-infinity text-white text-3xl"></i>
                <div>
                  <h4 class="text-2xl font-bold text-white">Acesso Ilimitado</h4>
                  <p class="text-purple-100">Você tem acesso total a todos os recursos do sistema</p>
                </div>
              </div>
              
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6">
                <div class="bg-white/10 rounded-lg p-4">
                  <i class="fas fa-users text-white text-xl mb-2"></i>
                  <p class="text-white font-semibold">Usuários Ilimitados</p>
                  <p class="text-purple-100 text-sm">Sem restrições</p>
                </div>
                <div class="bg-white/10 rounded-lg p-4">
                  <i class="fas fa-address-book text-white text-xl mb-2"></i>
                  <p class="text-white font-semibold">Clientes Ilimitados</p>
                  <p class="text-purple-100 text-sm">Sem restrições</p>
                </div>
                <div class="bg-white/10 rounded-lg p-4">
                  <i class="fas fa-box text-white text-xl mb-2"></i>
                  <p class="text-white font-semibold">Produtos Ilimitados</p>
                  <p class="text-purple-100 text-sm">Sem restrições</p>
                </div>
                <div class="bg-white/10 rounded-lg p-4">
                  <i class="fas fa-dollar-sign text-white text-xl mb-2"></i>
                  <p class="text-white font-semibold">Transações Ilimitadas</p>
                  <p class="text-purple-100 text-sm">Sem restrições</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Plano Atual (apenas para não super admins) -->
        <div v-if="!isSuperAdmin" class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
              <i class="fas fa-star text-yellow-500"></i>
              <h3 class="text-base sm:text-lg font-semibold">Plano Atual</h3>
            </div>
            
            <div v-if="currentPlan" class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
              <div>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 mb-2">
                  {{ currentPlan.name }}
                </h3>
                <p class="text-gray-600 mb-4 text-sm sm:text-base">
                  {{ currentPlan.description }}
                </p>
                <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2 mb-4">
                  <span class="text-2xl sm:text-3xl font-bold text-green-600">
                    {{ formatPrice(currentPlan.price) }}
                  </span>
                  <span class="text-gray-500 text-sm sm:text-base">/{{ currentPlan.billing_cycle }}</span>
                </div>
                <span 
                  :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mb-4',
                    ['active', 'trial'].includes(currentSubscription?.status) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]"
                >
                  {{ ['active', 'trial'].includes(currentSubscription?.status) ? 'Ativo' : 'Inativo' }}
                </span>
              </div>
              <div>
                <h4 class="font-semibold mb-3 text-sm sm:text-base">Recursos Inclusos:</h4>
                <ul class="space-y-2">
                  <li v-for="(feature, index) in parsedFeatures" :key="index" class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                    <span class="text-xs sm:text-sm">{{ feature }}</span>
                  </li>
                </ul>
                <div v-if="currentSubscription" class="mt-4 pt-4 border-t space-y-1">
                  <p class="text-xs sm:text-sm text-gray-600">
                    <strong>Início:</strong> {{ formatDate(currentSubscription.created_at) }}
                  </p>
                  <p v-if="currentSubscription.ends_at" class="text-xs sm:text-sm text-gray-600">
                    <strong>Vencimento:</strong> {{ formatDate(currentSubscription.ends_at) }}
                  </p>
                </div>
              </div>
            </div>
            
            <div v-else class="bg-yellow-50 border border-yellow-200 rounded-md p-4 text-center">
              <i class="fas fa-exclamation-triangle text-yellow-500 text-3xl sm:text-4xl mb-4"></i>
              <h3 class="text-lg sm:text-xl font-semibold text-gray-900 mb-2">Nenhum plano ativo</h3>
              <p class="text-yellow-800 text-sm sm:text-base px-4">
                Você não possui um plano ativo no momento. 
                Escolha um dos planos disponíveis abaixo para começar.
              </p>
            </div>
          </div>
        </div>

        <!-- Planos de Upgrade (oculto para super admins) -->
        <div v-if="!isSuperAdmin && upgradePlans.length > 0" class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
              <i class="fas fa-arrow-up text-blue-500"></i>
              <h3 class="text-base sm:text-lg font-semibold">Planos de Upgrade Disponíveis</h3>
            </div>
            <p class="text-gray-600 mb-4 sm:mb-6 text-sm sm:text-base">Faça upgrade para desbloquear mais recursos</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
              <div 
                v-for="plan in upgradePlans" 
                :key="plan.id" 
                class="border-2 border-gray-200 rounded-lg p-4 sm:p-6 hover:border-blue-500 transition-colors"
              >
                <h4 class="text-base sm:text-lg font-semibold mb-2">{{ plan.name }}</h4>
                <p class="text-gray-600 mb-4 text-sm sm:text-base">{{ plan.description }}</p>
                
                <div class="mb-4">
                  <span class="text-xl sm:text-2xl font-bold text-blue-600">
                    {{ formatPrice(plan.price) }}
                  </span>
                  <span class="text-gray-500 text-sm sm:text-base">/{{ plan.billing_cycle }}</span>
                </div>
                
                <ul v-if="plan.features" class="space-y-1 mb-4">
                  <li 
                    v-for="(feature, index) in parsePlanFeatures(plan.features).slice(0, 4)" 
                    :key="index" 
                    class="flex items-start gap-2 text-xs sm:text-sm"
                  >
                    <i class="fas fa-check-circle text-green-500 text-xs mt-0.5 flex-shrink-0"></i>
                    <span>{{ feature }}</span>
                  </li>
                  <li v-if="parsePlanFeatures(plan.features).length > 4" class="text-xs sm:text-sm text-gray-500">
                    +{{ parsePlanFeatures(plan.features).length - 4 }} recursos adicionais
                  </li>
                </ul>
                
                <button 
                  @click="() => handleUpgrade(plan.id)"
                  :disabled="form.processing"
                  type="button"
                  class="w-full inline-flex items-center justify-center px-3 sm:px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-25"
                >
                  <i class="fas fa-credit-card mr-1 sm:mr-2"></i>
                  <span class="hidden sm:inline">{{ form.processing ? 'Processando...' : 'Solicitar Upgrade' }}</span>
                  <span class="sm:hidden">{{ form.processing ? 'Processando...' : 'Upgrade' }}</span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Planos de Downgrade (oculto para super admins) -->
        <div v-if="!isSuperAdmin && downgradePlans.length > 0" class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
              <i class="fas fa-arrow-down text-orange-500"></i>
              <h3 class="text-base sm:text-lg font-semibold">Planos de Downgrade Disponíveis</h3>
            </div>
            <p class="text-gray-600 mb-4 sm:mb-6 text-sm sm:text-base">Reduza seus custos com um plano mais básico</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
              <div 
                v-for="plan in downgradePlans" 
                :key="plan.id" 
                class="border-2 border-gray-200 rounded-lg p-4 sm:p-6 hover:border-orange-500 transition-colors"
              >
                <h4 class="text-base sm:text-lg font-semibold mb-2">{{ plan.name }}</h4>
                <p class="text-gray-600 mb-4 text-sm sm:text-base">{{ plan.description }}</p>
                
                <div class="mb-4">
                  <span class="text-xl sm:text-2xl font-bold text-orange-600">
                    {{ formatPrice(plan.price) }}
                  </span>
                  <span class="text-gray-500 text-sm sm:text-base">/{{ plan.billing_cycle }}</span>
                </div>
                
                <ul v-if="plan.features" class="space-y-1 mb-4">
                  <li 
                    v-for="(feature, index) in parsePlanFeatures(plan.features).slice(0, 4)" 
                    :key="index" 
                    class="flex items-start gap-2 text-xs sm:text-sm"
                  >
                    <i class="fas fa-check-circle text-green-500 text-xs mt-0.5 flex-shrink-0"></i>
                    <span>{{ feature }}</span>
                  </li>
                  <li v-if="parsePlanFeatures(plan.features).length > 4" class="text-xs sm:text-sm text-gray-500">
                    +{{ parsePlanFeatures(plan.features).length - 4 }} recursos adicionais
                  </li>
                </ul>
                
                <button 
                  @click="handleDowngrade(plan.id, $event)"
                  :disabled="form.processing"
                  type="button"
                  class="w-full inline-flex items-center justify-center px-3 sm:px-4 py-2 bg-orange-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-orange-700 focus:bg-orange-700 active:bg-orange-900 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50"
                >
                  <i class="fas fa-arrow-down mr-1 sm:mr-2"></i>
                  <span class="hidden sm:inline">{{ form.processing ? 'Processando...' : 'Solicitar Downgrade' }}</span>
                  <span class="sm:hidden">{{ form.processing ? 'Processando...' : 'Downgrade' }}</span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Informações da Equipe -->
        <div v-if="team" class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-4 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
              <i class="fas fa-users text-blue-500"></i>
              <h3 class="text-base sm:text-lg font-semibold">Informações da Equipe</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
              <div class="space-y-2">
                <p class="text-gray-600 text-sm sm:text-base">
                  <strong>Nome da Equipe:</strong> {{ team.name }}
                </p>
                <p class="text-gray-600 text-sm sm:text-base">
                  <strong>Criada em:</strong> {{ formatDate(team.created_at) }}
                </p>
              </div>
              <div class="space-y-2">
                <p class="text-gray-600 text-sm sm:text-base">
                  <strong>Membros:</strong> {{ team.users_count || 0 }}
                </p>
                <p class="text-gray-600 text-sm sm:text-base">
                  <strong>Status:</strong> 
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    Ativo
                  </span>
                </p>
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
import { useForm, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'

const props = defineProps({
  auth: Object,
  currentSubscription: Object,
  currentPlan: Object,
  availablePlans: Array,
  upgradePlans: Array,
  downgradePlans: Array,
  team: Object,
  isSuperAdmin: Boolean
})

const form = useForm({
  plan_id: null
})

// Função removida para evitar erros de fetch

const parsedFeatures = computed(() => {
  if (!props.currentPlan?.features) return []
  try {
    return JSON.parse(props.currentPlan.features)
  } catch {
    return []
  }
})

const handleUpgrade = (planId) => {
  console.log('=== INÍCIO handleUpgrade ===');
  console.log('planId recebido:', planId);
  
  // Prevenir múltiplos cliques
  if (form.processing) {
    console.log('Form está processando, cancelando upgrade');
    return
  }
  
  try {
    console.log('Tentando gerar URL com route...');
    const checkoutUrl = route('subscription.checkout', planId);
    console.log('URL gerada:', checkoutUrl);
    
    console.log('Usando router.visit do Inertia...');
    router.visit(checkoutUrl, {
      method: 'get',
      preserveState: false,
      preserveScroll: false,
      replace: false,
      onStart: () => {
        console.log('Navegação iniciada');
        form.processing = true;
      },
      onFinish: () => {
        console.log('Navegação finalizada');
        form.processing = false;
      },
      onError: (errors) => {
        console.error('Erro na navegação:', errors);
        form.processing = false;
      }
    });
    
  } catch (error) {
    console.error('Erro ao navegar para checkout:', error)
    console.log('Tentando fallback com URL manual...');
    const fallbackUrl = `/subscription/checkout/${planId}`;
    console.log('URL fallback:', fallbackUrl);
    window.location.href = fallbackUrl;
  }
  
  console.log('=== FIM handleUpgrade ===');
}




const handleDowngrade = (planId, event) => {
  // Prevenir propagação do evento
  if (event) {
    event.preventDefault()
    event.stopPropagation()
  }
  
  // Prevenir múltiplos cliques
  if (form.processing) {
    return
  }
  
  // Definir o plan_id no form
  form.plan_id = planId
  
  // Fazer a requisição
  form.post(route('admin.my-plan.downgrade'))
}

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
  if (!date) return 'N/A'
  const dateObj = new Date(date)
  if (isNaN(dateObj.getTime())) return 'Data inválida'
  return dateObj.toLocaleDateString('pt-BR')
}
</script>