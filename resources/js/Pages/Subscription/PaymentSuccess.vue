<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

const props = defineProps({
  payment: {
    type: Object,
    required: true
  },
  plan: {
    type: Object,
    required: true
  },
  team: {
    type: Object,
    required: true
  }
})

// Estado reativo
const isCheckingStatus = ref(false)

// Computed
const statusConfig = computed(() => {
  const status = props.payment.status
  
  const configs = {
    approved: {
      icon: 'fas fa-check-circle',
      iconColor: 'text-green-500',
      bgColor: 'bg-green-50',
      borderColor: 'border-green-200',
      title: 'Pagamento Aprovado!',
      message: 'Seu pagamento foi processado com sucesso e sua assinatura está ativa.',
      showPlanInfo: true
    },
    pending: {
      icon: 'fas fa-clock',
      iconColor: 'text-yellow-500',
      bgColor: 'bg-yellow-50',
      borderColor: 'border-yellow-200',
      title: 'Pagamento Pendente',
      message: props.payment.payment_method === 'pix' 
        ? 'Aguardando confirmação do pagamento PIX. Isso pode levar alguns minutos.'
        : 'Seu pagamento está sendo processado. Aguarde a confirmação.',
      showPlanInfo: false
    },
    rejected: {
      icon: 'fas fa-times-circle',
      iconColor: 'text-red-500',
      bgColor: 'bg-red-50',
      borderColor: 'border-red-200',
      title: 'Pagamento Rejeitado',
      message: 'Houve um problema com seu pagamento. Verifique os dados e tente novamente.',
      showPlanInfo: false
    },
    cancelled: {
      icon: 'fas fa-ban',
      iconColor: 'text-gray-500',
      bgColor: 'bg-gray-50',
      borderColor: 'border-gray-200',
      title: 'Pagamento Cancelado',
      message: 'O pagamento foi cancelado. Você pode tentar novamente quando desejar.',
      showPlanInfo: false
    }
  }
  
  return configs[status] || configs.pending
})

const formattedAmount = computed(() => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(props.payment.amount)
})

const formattedDate = computed(() => {
  return new Date(props.payment.created_at).toLocaleString('pt-BR')
})

const paymentMethodLabel = computed(() => {
  const methods = {
    credit_card: 'Cartão de Crédito',
    pix: 'PIX',
    debit_card: 'Cartão de Débito'
  }
  return methods[props.payment.payment_method] || props.payment.payment_method
})

const statusLabel = computed(() => {
  const labels = {
    approved: 'Aprovado',
    pending: 'Pendente',
    rejected: 'Rejeitado',
    cancelled: 'Cancelado',
    refunded: 'Estornado'
  }
  return labels[props.payment.status] || props.payment.status
})

const statusBadgeClass = computed(() => {
  const classes = {
    approved: 'bg-green-100 text-green-800',
    pending: 'bg-yellow-100 text-yellow-800',
    rejected: 'bg-red-100 text-red-800',
    cancelled: 'bg-gray-100 text-gray-800',
    refunded: 'bg-blue-100 text-blue-800'
  }
  return classes[props.payment.status] || 'bg-gray-100 text-gray-800'
})

// Métodos
const checkPaymentStatus = async () => {
  if (props.payment.status !== 'pending') return
  
  isCheckingStatus.value = true
  
  try {
    // Recarrega a página para verificar o status atualizado
    window.location.reload()
  } catch (error) {
    console.error('Erro ao verificar status:', error)
  } finally {
    isCheckingStatus.value = false
  }
}

// Auto-refresh para pagamentos PIX pendentes
let refreshInterval = null

onMounted(() => {
  // Auto-refresh a cada 30 segundos para pagamentos PIX pendentes
  if (props.payment.status === 'pending' && props.payment.payment_method === 'pix') {
    refreshInterval = setInterval(() => {
      checkPaymentStatus()
    }, 30000) // 30 segundos
    
    // Para o refresh após 10 minutos
    setTimeout(() => {
      if (refreshInterval) {
        clearInterval(refreshInterval)
        refreshInterval = null
      }
    }, 600000) // 10 minutos
  }
})

// Cleanup
const cleanup = () => {
  if (refreshInterval) {
    clearInterval(refreshInterval)
    refreshInterval = null
  }
}

// Cleanup quando o componente for desmontado
conMounted(() => {
  return cleanup
})
</script>

<template>
  <Head :title="`Pagamento ${statusLabel}`" />
  
  <DesktopLayout>
    <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
      <!-- Status do Pagamento -->
      <div class="text-center mb-8">
        <div :class="[
          'inline-flex items-center justify-center w-20 h-20 rounded-full mb-6',
          statusConfig.bgColor,
          statusConfig.borderColor,
          'border-2'
        ]">
          <i :class="[statusConfig.icon, statusConfig.iconColor, 'text-3xl']"></i>
        </div>
        
        <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ statusConfig.title }}</h1>
        <p class="text-lg text-gray-600 max-w-2xl mx-auto">{{ statusConfig.message }}</p>
      </div>
      
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Detalhes do Pagamento -->
        <div class="bg-white rounded-lg shadow-lg p-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-6">Detalhes do Pagamento</h2>
          
          <div class="space-y-4">
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
              <span class="text-gray-600">ID do Pagamento:</span>
              <span class="font-medium text-gray-900">#{{ payment.id }}</span>
            </div>
            
            <div v-if="payment.mp_payment_id" class="flex justify-between items-center py-2 border-b border-gray-100">
              <span class="text-gray-600">ID Mercado Pago:</span>
              <span class="font-medium text-gray-900">{{ payment.mp_payment_id }}</span>
            </div>
            
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
              <span class="text-gray-600">Valor:</span>
              <span class="font-medium text-gray-900">{{ formattedAmount }}</span>
            </div>
            
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
              <span class="text-gray-600">Método:</span>
              <span class="font-medium text-gray-900">{{ paymentMethodLabel }}</span>
            </div>
            
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
              <span class="text-gray-600">Status:</span>
              <span :class="['inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium', statusBadgeClass]">
                {{ statusLabel }}
              </span>
            </div>
            
            <div class="flex justify-between items-center py-2">
              <span class="text-gray-600">Data:</span>
              <span class="font-medium text-gray-900">{{ formattedDate }}</span>
            </div>
            
            <div v-if="payment.failure_reason" class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
              <h4 class="font-medium text-red-900 mb-1">Motivo da Falha:</h4>
              <p class="text-sm text-red-700">{{ payment.failure_reason }}</p>
            </div>
          </div>
        </div>
        
        <!-- Informações do Plano (apenas se aprovado) -->
        <div v-if="statusConfig.showPlanInfo" class="bg-white rounded-lg shadow-lg p-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-6">Seu Plano Ativo</h2>
          
          <div class="space-y-4">
            <div>
              <h3 class="text-lg font-medium text-gray-900">{{ plan.name }}</h3>
              <p class="text-gray-600 mt-1">{{ plan.description }}</p>
            </div>
            
            <div class="flex items-center gap-2">
              <span class="text-2xl font-bold text-emerald-600">{{ formattedAmount }}</span>
              <span class="text-gray-500">/{{ plan.billing_cycle }}</span>
            </div>
            
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-4">
              <h4 class="font-medium text-emerald-900 mb-2">Recursos Inclusos:</h4>
              <ul class="space-y-1">
                <li v-for="feature in JSON.parse(plan.features || '[]')" :key="feature" class="flex items-center text-sm text-emerald-700">
                  <i class="fas fa-check text-emerald-500 mr-2"></i>
                  {{ feature }}
                </li>
              </ul>
            </div>
          </div>
        </div>
        
        <!-- Instruções PIX (se pendente) -->
        <div v-else-if="payment.status === 'pending' && payment.payment_method === 'pix'" class="bg-white rounded-lg shadow-lg p-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-6">Instruções PIX</h2>
          
          <div class="space-y-4">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-500 mt-0.5 mr-3"></i>
                <div>
                  <h4 class="font-medium text-blue-900 mb-2">Como finalizar seu pagamento:</h4>
                  <ol class="list-decimal list-inside space-y-1 text-sm text-blue-700">
                    <li>Abra o app do seu banco</li>
                    <li>Acesse a área PIX</li>
                    <li>Escaneie o QR Code ou cole o código PIX</li>
                    <li>Confirme o pagamento</li>
                  </ol>
                </div>
              </div>
            </div>
            
            <div class="text-center">
              <SecondaryButton @click="checkPaymentStatus" :disabled="isCheckingStatus">
                <i v-if="isCheckingStatus" class="fas fa-spinner fa-spin mr-2"></i>
                <i v-else class="fas fa-sync mr-2"></i>
                {{ isCheckingStatus ? 'Verificando...' : 'Verificar Status' }}
              </SecondaryButton>
            </div>
            
            <p class="text-xs text-gray-500 text-center">
              Esta página será atualizada automaticamente quando o pagamento for confirmado.
            </p>
          </div>
        </div>
        
        <!-- Possíveis Soluções (se rejeitado) -->
        <div v-else-if="payment.status === 'rejected'" class="bg-white rounded-lg shadow-lg p-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-6">Possíveis Soluções</h2>
          
          <div class="space-y-4">
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
              <h4 class="font-medium text-yellow-900 mb-2">O que pode ter acontecido:</h4>
              <ul class="space-y-1 text-sm text-yellow-700">
                <li>• Dados do cartão incorretos</li>
                <li>• Limite insuficiente</li>
                <li>• Cartão bloqueado ou vencido</li>
                <li>• Problema temporário do banco</li>
              </ul>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <h4 class="font-medium text-blue-900 mb-2">Sugestões:</h4>
              <ul class="space-y-1 text-sm text-blue-700">
                <li>• Verifique os dados do cartão</li>
                <li>• Tente outro cartão</li>
                <li>• Use PIX como alternativa</li>
                <li>• Entre em contato com seu banco</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Ações -->
      <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-center">
        <template v-if="payment.status === 'approved'">
          <Link href="/dashboard">
            <PrimaryButton class="w-full sm:w-auto">
              <i class="fas fa-tachometer-alt mr-2"></i>
              Ir para Dashboard
            </PrimaryButton>
          </Link>
          <Link :href="`/admin/my-plan`">
            <SecondaryButton class="w-full sm:w-auto">
              <i class="fas fa-eye mr-2"></i>
              Ver Meu Plano
            </SecondaryButton>
          </Link>
        </template>
        
        <template v-else-if="payment.status === 'rejected'">
          <Link :href="`/subscription/checkout/${plan.id}`">
            <PrimaryButton class="w-full sm:w-auto">
              <i class="fas fa-redo mr-2"></i>
              Tentar Novamente
            </PrimaryButton>
          </Link>
          <Link :href="`/subscription/checkout/${plan.id}?method=pix`">
            <SecondaryButton class="w-full sm:w-auto">
              <i class="fas fa-qrcode mr-2"></i>
              Pagar com PIX
            </SecondaryButton>
          </Link>
        </template>
        
        <template v-else>
          <Link href="/dashboard">
            <SecondaryButton class="w-full sm:w-auto">
              <i class="fas fa-home mr-2"></i>
              Voltar ao Início
            </SecondaryButton>
          </Link>
        </template>
      </div>
      
      <!-- Suporte -->
      <div class="mt-8 text-center">
        <p class="text-sm text-gray-500">
          Precisa de ajuda? 
          <a href="mailto:suporte@cobraplus.com" class="text-emerald-600 hover:text-emerald-700 font-medium">
            Entre em contato com nosso suporte
          </a>
        </p>
      </div>
    </div>
  </DesktopLayout>
</template>