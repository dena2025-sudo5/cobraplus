<template>
  <DesktopLayout title="Planos SAAS">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';
      <div>
        <p class="text-gray-600 mt-1">Gerencie seu plano atual e explore opções de upgrade</p>
      </div>
    </div>

    <!-- Assinatura Atual -->
    <div v-if="currentSubscription" class="bg-gradient-to-r from-emerald-500 to-blue-600 rounded-lg shadow-lg p-6 mb-8 text-white">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-xl font-bold">Plano Atual: {{ currentSubscription.plan?.name }}</h2>
          <p class="text-emerald-100 mt-1">{{ currentSubscription.plan?.description }}</p>
          
          <div class="flex items-center space-x-6 mt-4">
            <div>
              <p class="text-sm text-emerald-100">Status</p>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                    :class="getStatusBadgeClass(currentSubscription.status)">
                {{ currentSubscription.status_text }}
              </span>
            </div>
            
            <div>
              <p class="text-sm text-emerald-100">Vencimento</p>
              <p class="font-semibold">{{ formatDate(currentSubscription.ends_at) }}</p>
            </div>
            
            <div>
              <p class="text-sm text-emerald-100">Dias Restantes</p>
              <p class="font-semibold">{{ currentSubscription.days_remaining || 0 }} dias</p>
            </div>
          </div>
        </div>
        
        <div class="text-right">
          <p class="text-2xl font-bold">{{ currentSubscription.plan?.formatted_price || 'R$ 0,00' }}</p>
          <p class="text-sm text-emerald-100">{{ currentSubscription.plan?.billing_period_text || 'Mensal' }}</p>
        </div>
      </div>
    </div>

    <!-- Planos Disponíveis -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div v-for="plan in plans" :key="plan.id" class="relative">
        <!-- Badge Plano Atual -->
        <div v-if="isCurrentPlan(plan)" 
             class="absolute -top-3 left-1/2 transform -translate-x-1/2 z-10">
          <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
            Plano Atual
          </span>
        </div>
        
        <!-- Badge Recomendado -->
        <div v-else-if="plan.name === 'Profissional'" 
             class="absolute -top-3 left-1/2 transform -translate-x-1/2 z-10">
          <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
            Recomendado
          </span>
        </div>

        <!-- Card do Plano -->
        <div class="border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow duration-200"
             :class="[
               isCurrentPlan(plan) ? 'border-emerald-300 bg-emerald-50' : 'bg-white',
               plan.name === 'Profissional' ? 'border-blue-300' : ''
             ]">
          
          <!-- Header do Card -->
          <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">{{ plan.name }}</h3>
            <p class="text-sm text-gray-600 mt-1">{{ plan.description }}</p>
            
            <div class="mt-4">
              <span class="text-3xl font-bold text-gray-900">{{ plan.formatted_price || 'R$ 0,00' }}</span>
              <span class="text-sm text-gray-500 ml-1">/{{ (plan.billing_period_text || 'mensal').toLowerCase() }}</span>
            </div>
          </div>
          
          <!-- Recursos -->
          <div class="p-6">
            <ul class="space-y-3">
              <li v-for="feature in (plan.features || [])" :key="feature" 
                  class="flex items-center text-sm text-gray-700">
                <i class="fas fa-check text-green-500 mr-3"></i>
                {{ feature }}
              </li>
            </ul>
            
            <!-- Limites -->
            <div class="mt-6 pt-6 border-t border-gray-200">
              <h4 class="text-sm font-medium text-gray-900 mb-3">Limites do Plano</h4>
              <div class="space-y-2 text-sm text-gray-600">
                <div class="flex justify-between">
                  <span>Usuários:</span>
                  <span class="font-medium">{{ plan.max_users || 'Ilimitado' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Clientes:</span>
                  <span class="font-medium">{{ plan.max_customers || 'Ilimitado' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Produtos:</span>
                  <span class="font-medium">{{ plan.max_products || 'Ilimitado' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Vendas/mês:</span>
                  <span class="font-medium">{{ plan.max_sales_monthly || 'Ilimitado' }}</span>
                </div>
              </div>
            </div>
            
            <!-- Recursos Premium -->
            <div class="mt-4 space-y-2">
              <div class="flex items-center justify-between text-sm">
                <span class="text-gray-600">WhatsApp</span>
                <i :class="plan.has_whatsapp ? 'fas fa-check text-green-500' : 'fas fa-times text-gray-400'"></i>
              </div>
              <div class="flex items-center justify-between text-sm">
                <span class="text-gray-600">Relatórios</span>
                <i :class="plan.has_reports ? 'fas fa-check text-green-500' : 'fas fa-times text-gray-400'"></i>
              </div>
            </div>
          </div>
          
          <!-- Footer com Ação -->
          <div class="p-6 border-t border-gray-200">
            <button v-if="isCurrentPlan(plan)" 
                    disabled
                    class="w-full py-2 px-4 border border-emerald-300 rounded-md text-emerald-700 bg-emerald-50 text-sm font-medium cursor-not-allowed">
              Plano Atual
            </button>
            
            <button v-else-if="plan.name === 'Trial'"
                    disabled
                    class="w-full py-2 px-4 border border-gray-300 rounded-md text-gray-500 bg-gray-50 text-sm font-medium cursor-not-allowed">
              Não Disponível
            </button>
            
            <button v-else
                    @click="upgradePlan(plan)"
                    class="w-full py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium transition-colors duration-200">
              {{ getActionText(plan) }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Informações Adicionais -->
    <div class="mt-12 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">Informações sobre Planos</h3>
      
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div>
          <h4 class="font-medium text-gray-900 mb-3">Como funciona o upgrade?</h4>
          <ul class="space-y-2 text-sm text-gray-600">
            <li class="flex items-start">
              <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
              <span>Upgrade imediato após confirmação do pagamento</span>
            </li>
            <li class="flex items-start">
              <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
              <span>Cobrança proporcional ao período restante</span>
            </li>
            <li class="flex items-start">
              <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
              <span>Todos os recursos são liberados instantaneamente</span>
            </li>
            <li class="flex items-start">
              <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
              <span>Suporte prioritário para planos superiores</span>
            </li>
          </ul>
        </div>
        
        <div>
          <h4 class="font-medium text-gray-900 mb-3">Garantia e Suporte</h4>
          <ul class="space-y-2 text-sm text-gray-600">
            <li class="flex items-start">
              <i class="fas fa-shield-alt text-blue-500 mr-2 mt-1"></i>
              <span>Garantia de 30 dias ou seu dinheiro de volta</span>
            </li>
            <li class="flex items-start">
              <i class="fas fa-headset text-blue-500 mr-2 mt-1"></i>
              <span>Suporte técnico especializado</span>
            </li>
            <li class="flex items-start">
              <i class="fas fa-cloud text-blue-500 mr-2 mt-1"></i>
              <span>Backup automático de todos os dados</span>
            </li>
            <li class="flex items-start">
              <i class="fas fa-lock text-blue-500 mr-2 mt-1"></i>
              <span>Segurança enterprise com criptografia</span>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Toast Notification -->
    <div v-show="showToastNotification" 
         class="fixed top-4 right-4 z-50 transform transition-all duration-300 ease-in-out"
         :class="showToastNotification ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'">
      <div class="bg-white border border-gray-200 rounded-lg shadow-lg p-4 max-w-sm">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-check-circle text-green-500" v-if="toastType === 'success'"></i>
            <i class="fas fa-exclamation-circle text-red-500" v-if="toastType === 'error'"></i>
          </div>
          <div class="ml-3">
            <p class="text-sm font-medium text-gray-900">{{ toastMessage }}</p>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

// Props
const props = defineProps({
  plans: {
    type: Array,
    default: () => []
  },
  currentSubscription: {
    type: Object,
    default: null
  }
});

// Composables
const page = usePage();

// Reactive refs
const showToastNotification = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

// Methods
const showToast = (message, type = 'success') => {
  toastMessage.value = message;
  toastType.value = type;
  showToastNotification.value = true;
  
  setTimeout(() => {
    showToastNotification.value = false;
  }, 4000);
};

const isCurrentPlan = (plan) => {
  return props.currentSubscription?.plan?.id === plan.id;
};

const getStatusBadgeClass = (status) => {
  const classes = {
    'active': 'bg-green-100 text-green-800',
    'suspended': 'bg-yellow-100 text-yellow-800',
    'cancelled': 'bg-red-100 text-red-800',
    'trial': 'bg-blue-100 text-blue-800',
  };
  return classes[status] || 'bg-gray-100 text-gray-800';
};

const formatDate = (date) => {
  if (!date) return '';
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
};

const getActionText = (plan) => {
  if (!props.currentSubscription) return 'Contratar Plano';
  
  const currentPrice = props.currentSubscription.plan?.price || 0;
  return plan.price > currentPrice ? 'Fazer Upgrade' : 'Fazer Downgrade';
};

const upgradePlan = (plan) => {
  // Em uma implementação real, isso abriria um modal de pagamento
  showToast(`Em breve: Upgrade para ${plan.name}`, 'success');
};

// Lifecycle
onMounted(() => {
  // Flash messages serão exibidas pelo toast global do layout
});
</script>