<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

const props = defineProps({
  payment: {
    type: Object,
    default: null
  },
  plan: {
    type: Object,
    required: true
  },
  error: {
    type: String,
    default: 'Ocorreu um erro inesperado durante o processamento do pagamento.'
  },
  errorCode: {
    type: String,
    default: null
  }
})

// Computed
const formattedAmount = computed(() => {
  if (!props.payment?.amount) return null
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(props.payment.amount)
})

const formattedDate = computed(() => {
  if (!props.payment?.created_at) return null
  return new Date(props.payment.created_at).toLocaleString('pt-BR')
})

const paymentMethodLabel = computed(() => {
  if (!props.payment?.payment_method) return null
  const methods = {
    credit_card: 'Cartão de Crédito',
    pix: 'PIX',
    debit_card: 'Cartão de Débito'
  }
  return methods[props.payment.payment_method] || props.payment.payment_method
})

const statusLabel = computed(() => {
  if (!props.payment?.status) return null
  const labels = {
    approved: 'Aprovado',
    pending: 'Pendente',
    rejected: 'Rejeitado',
    cancelled: 'Cancelado',
    refunded: 'Estornado'
  }
  return labels[props.payment.status] || props.payment.status
})

const errorExplanation = computed(() => {
  const explanations = {
    'cc_rejected_insufficient_amount': {
      title: 'Limite Insuficiente',
      description: 'O cartão não possui limite suficiente para esta transação.',
      solutions: ['Verifique o limite disponível', 'Tente outro cartão', 'Use PIX como alternativa']
    },
    'cc_rejected_bad_filled_card_number': {
      title: 'Número do Cartão Inválido',
      description: 'O número do cartão informado está incorreto.',
      solutions: ['Verifique o número do cartão', 'Digite novamente com atenção', 'Confirme se o cartão está ativo']
    },
    'cc_rejected_bad_filled_date': {
      title: 'Data de Vencimento Inválida',
      description: 'A data de vencimento informada está incorreta.',
      solutions: ['Verifique a data no cartão', 'Use o formato MM/AA', 'Confirme se o cartão não está vencido']
    },
    'cc_rejected_bad_filled_security_code': {
      title: 'Código de Segurança Inválido',
      description: 'O CVV informado está incorreto.',
      solutions: ['Verifique o código no verso do cartão', 'Digite apenas os números', 'Confirme se são 3 ou 4 dígitos']
    },
    'cc_rejected_call_for_authorize': {
      title: 'Autorização Necessária',
      description: 'O banco precisa autorizar esta transação.',
      solutions: ['Entre em contato com seu banco', 'Autorize transações online', 'Tente novamente após autorização']
    },
    'cc_rejected_card_disabled': {
      title: 'Cartão Desabilitado',
      description: 'O cartão está bloqueado ou desabilitado.',
      solutions: ['Entre em contato com seu banco', 'Desbloqueie o cartão', 'Tente outro cartão']
    },
    'cc_rejected_duplicated_payment': {
      title: 'Pagamento Duplicado',
      description: 'Esta transação já foi processada anteriormente.',
      solutions: ['Verifique se o pagamento já foi aprovado', 'Aguarde alguns minutos', 'Entre em contato conosco se necessário']
    },
    'cc_rejected_high_risk': {
      title: 'Transação de Alto Risco',
      description: 'A transação foi rejeitada por questões de segurança.',
      solutions: ['Tente outro cartão', 'Use PIX como alternativa', 'Entre em contato com seu banco']
    },
    'cc_rejected_max_attempts': {
      title: 'Muitas Tentativas',
      description: 'Foram feitas muitas tentativas com este cartão.',
      solutions: ['Aguarde algumas horas', 'Tente outro cartão', 'Use PIX como alternativa']
    }
  }
  
  return explanations[props.errorCode] || {
    title: 'Erro no Pagamento',
    description: props.error,
    solutions: ['Verifique os dados informados', 'Tente outro método de pagamento', 'Entre em contato conosco']
  }
})

const planFormattedPrice = computed(() => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(props.plan.price)
})
</script>

<template>
  <Head title="Erro no Pagamento" />
  
  <DesktopLayout>
    <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
      <!-- Header de Erro -->
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-red-50 border-2 border-red-200 rounded-full mb-6">
          <i class="fas fa-exclamation-triangle text-red-500 text-3xl"></i>
        </div>
        
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Erro no Pagamento</h1>
        <p class="text-lg text-gray-600 max-w-2xl mx-auto">
          Não foi possível processar seu pagamento. Veja os detalhes abaixo e tente novamente.
        </p>
      </div>
      
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Detalhes do Problema -->
        <div class="bg-white rounded-lg shadow-lg p-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-6">Detalhes do Problema</h2>
          
          <div class="space-y-4">
            <!-- Informações do Pagamento (se disponível) -->
            <template v-if="payment">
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
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                  {{ statusLabel }}
                </span>
              </div>
              
              <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <span class="text-gray-600">Data:</span>
                <span class="font-medium text-gray-900">{{ formattedDate }}</span>
              </div>
            </template>
            
            <!-- Motivo da Falha -->
            <div class="mt-6 p-4 bg-red-50 border border-red-200 rounded-lg">
              <h4 class="font-medium text-red-900 mb-2">{{ errorExplanation.title }}</h4>
              <p class="text-sm text-red-700 mb-3">{{ errorExplanation.description }}</p>
              
              <div v-if="payment?.failure_reason" class="text-xs text-red-600 font-mono bg-red-100 p-2 rounded">
                Detalhes técnicos: {{ payment.failure_reason }}
              </div>
            </div>
          </div>
        </div>
        
        <!-- Possíveis Soluções -->
        <div class="bg-white rounded-lg shadow-lg p-6">
          <h2 class="text-xl font-semibold text-gray-900 mb-6">Possíveis Soluções</h2>
          
          <div class="space-y-6">
            <!-- Soluções Específicas -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <h4 class="font-medium text-blue-900 mb-3">O que você pode fazer:</h4>
              <ul class="space-y-2">
                <li v-for="solution in errorExplanation.solutions" :key="solution" class="flex items-start text-sm text-blue-700">
                  <i class="fas fa-lightbulb text-blue-500 mt-0.5 mr-2 flex-shrink-0"></i>
                  {{ solution }}
                </li>
              </ul>
            </div>
            
            <!-- Códigos de Erro Comuns -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
              <h4 class="font-medium text-yellow-900 mb-3">Problemas Comuns:</h4>
              <div class="space-y-2 text-sm text-yellow-700">
                <div class="flex items-start">
                  <i class="fas fa-credit-card text-yellow-500 mt-0.5 mr-2 flex-shrink-0"></i>
                  <div>
                    <strong>Cartão:</strong> Verifique número, validade, CVV e se está desbloqueado
                  </div>
                </div>
                <div class="flex items-start">
                  <i class="fas fa-dollar-sign text-yellow-500 mt-0.5 mr-2 flex-shrink-0"></i>
                  <div>
                    <strong>Limite:</strong> Confirme se há limite suficiente disponível
                  </div>
                </div>
                <div class="flex items-start">
                  <i class="fas fa-shield-alt text-yellow-500 mt-0.5 mr-2 flex-shrink-0"></i>
                  <div>
                    <strong>Segurança:</strong> Alguns bancos bloqueiam compras online por padrão
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Alternativas de Pagamento -->
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-4">
              <h4 class="font-medium text-emerald-900 mb-3">Alternativas de Pagamento:</h4>
              <div class="space-y-2 text-sm text-emerald-700">
                <div class="flex items-center">
                  <i class="fas fa-qrcode text-emerald-500 mr-2"></i>
                  <span><strong>PIX:</strong> Pagamento instantâneo e seguro</span>
                </div>
                <div class="flex items-center">
                  <i class="fas fa-credit-card text-emerald-500 mr-2"></i>
                  <span><strong>Outro cartão:</strong> Tente com um cartão diferente</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Ações -->
      <div class="mt-8 flex flex-col sm:flex-row gap-4 justify-center">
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
        
        <Link href="/dashboard">
          <SecondaryButton class="w-full sm:w-auto">
            <i class="fas fa-home mr-2"></i>
            Voltar ao Início
          </SecondaryButton>
        </Link>
      </div>
      
      <!-- Informações do Plano -->
      <div class="mt-8 bg-gray-50 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Plano Selecionado</h3>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h4 class="font-medium text-gray-900">{{ plan.name }}</h4>
            <p class="text-sm text-gray-600">{{ plan.description }}</p>
          </div>
          <div class="mt-2 sm:mt-0 text-right">
            <span class="text-2xl font-bold text-emerald-600">{{ planFormattedPrice }}</span>
            <span class="text-gray-500 ml-1">/{{ plan.billing_cycle }}</span>
          </div>
        </div>
      </div>
      
      <!-- Suporte -->
      <div class="mt-8 text-center">
        <div class="bg-white rounded-lg shadow p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-2">Precisa de Ajuda?</h3>
          <p class="text-gray-600 mb-4">
            Nossa equipe de suporte está pronta para ajudar você a resolver qualquer problema.
          </p>
          <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="mailto:suporte@cobraplus.com" class="inline-flex items-center justify-center px-4 py-2 border border-emerald-300 rounded-md text-emerald-700 hover:bg-emerald-50 transition-colors">
              <i class="fas fa-envelope mr-2"></i>
              suporte@cobraplus.com
            </a>
            <a href="https://wa.me/5511999999999" target="_blank" class="inline-flex items-center justify-center px-4 py-2 border border-emerald-300 rounded-md text-emerald-700 hover:bg-emerald-50 transition-colors">
              <i class="fab fa-whatsapp mr-2"></i>
              WhatsApp
            </a>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>