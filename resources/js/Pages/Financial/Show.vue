<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR, parseDateOnlyLocal, todayAsYYYYMMDD } from '@/utils/date.js';

const props = defineProps({
  transaction: {
    type: Object,
    required: true,
    default: () => ({})
  }
});

// Computed properties
const pageTitle = computed(() => {
  return props.transaction?.type === 'receivable' ? 'Conta a Receber' : 'Conta a Pagar';
});

const typeColor = computed(() => {
  return props.transaction?.type === 'receivable' ? 'emerald' : 'red';
});

// Functions
const deleteTransaction = () => {
  if (confirm('Tem certeza que deseja excluir este lançamento?')) {
    router.delete(`/financial/${props.transaction.id}`);
  }
};

const markAsPaid = () => {
  const paymentMethod = prompt('Método de pagamento (opcional):');
  const referenceNumber = prompt('Número de referência (opcional):');
  
  router.post(`/financial/${props.transaction.id}/mark-paid`, {
    payment_method: paymentMethod,
    reference_number: referenceNumber,
  });
};

const formatCurrency = (amount) => {
  return 'R$ ' + Number(amount).toLocaleString('pt-BR', { 
    minimumFractionDigits: 2, 
    maximumFractionDigits: 2 
  });
};

const formatDate = (date) => {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
};

const getStatusBadge = (status) => {
  const badges = {
    paid: 'bg-emerald-100 text-emerald-700',
    overdue: 'bg-red-100 text-red-700',
    pending: 'bg-yellow-100 text-yellow-700'
  };
  return badges[status] || 'bg-gray-100 text-gray-700';
};

const getStatusLabel = (status) => {
  const labels = {
    paid: 'Pago',
    overdue: 'Em Atraso',
    pending: 'Pendente'
  };
  return labels[status] || status;
};

const getCategoryLabel = (category) => {
  const labels = {
    servico: 'Serviço',
    produto_fisico: 'Produto Físico',
    produto_digital: 'Produto Digital',
    fornecedor: 'Fornecedor',
    despesa_fixa: 'Despesa Fixa',
    despesa_variavel: 'Despesa Variável',
    outros: 'Outros'
  };
  return labels[category] || category;
};

const getDaysOverdue = () => {
  if (props.transaction?.status === 'paid' || !props.transaction?.due_date) return 0;
  
  const today = parseDateOnlyLocal(todayAsYYYYMMDD());
  const dueDate = parseDateOnlyLocal(props.transaction.due_date);
  const diffTime = today - dueDate;
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
  
  return diffDays > 0 ? diffDays : 0;
};
</script>

<template>
  <DesktopLayout :title="pageTitle">
    <Head :title="pageTitle" />

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <div class="flex items-center space-x-4">
        <Link
          href="/financial"
          class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors"
        >
          <i class="fas fa-arrow-left text-lg"></i>
        </Link>
        <div>
          <div class="flex items-center space-x-3">
            <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full" :class="getStatusBadge(transaction?.status)">
              {{ getStatusLabel(transaction?.status) }}
            </span>
          </div>
          <p class="text-sm text-gray-600">ID: #{{ transaction?.id }}</p>
        </div>
      </div>
      
      <!-- Actions -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3">
        <Link
          :href="`/financial/${transaction?.id}/edit`"
          class="flex items-center justify-center px-3 sm:px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm sm:text-base"
        >
          <i class="fas fa-edit mr-2"></i>
          <span class="hidden sm:inline">Editar</span>
          <span class="sm:hidden">Editar</span>
        </Link>
        <button
          v-if="transaction?.status !== 'paid'"
          @click="markAsPaid"
          class="flex items-center justify-center px-3 sm:px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors text-sm sm:text-base"
        >
          <i class="fas fa-check mr-2"></i>
          <span class="hidden sm:inline">Marcar como Pago</span>
          <span class="sm:hidden">Pago</span>
        </button>
        <button
          @click="deleteTransaction"
          class="flex items-center justify-center px-3 sm:px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors text-sm sm:text-base"
        >
          <i class="fas fa-trash mr-2"></i>
          <span class="hidden sm:inline">Excluir</span>
          <span class="sm:hidden">Excluir</span>
        </button>
      </div>
    </div>

    <!-- Status Alerts -->
    <div v-if="transaction?.status === 'overdue'" class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6">
      <div class="flex items-center space-x-3">
        <i class="fas fa-exclamation-triangle text-red-600"></i>
        <div>
          <p class="text-red-800 font-medium">Esta transação está em atraso!</p>
          <p class="text-red-700 text-sm">
            Venceu há {{ getDaysOverdue() }} dias. Entre em contato com o cliente para regularização.
          </p>
        </div>
      </div>
    </div>

    <div v-if="transaction?.status === 'paid'" class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 mb-6">
      <div class="flex items-center space-x-3">
        <i class="fas fa-check-circle text-emerald-600"></i>
        <div>
          <p class="text-emerald-800 font-medium">Transação paga com sucesso!</p>
          <p class="text-emerald-700 text-sm">
            Pagamento confirmado em {{ formatDate(transaction.paid_at) }}
          </p>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Main Information -->
      <div class="lg:col-span-2 space-y-6">
        <!-- Transaction Details -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Detalhes da Transação</h2>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-1">Descrição</label>
              <p class="text-gray-900 font-medium">{{ transaction?.description || '-' }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-1">Tipo</label>
              <p class="text-gray-900">
                {{ transaction?.type === 'receivable' ? 'Conta a Receber' : 'Conta a Pagar' }}
              </p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-1">Valor</label>
              <p class="text-2xl font-bold" :class="typeColor === 'emerald' ? 'text-emerald-600' : 'text-red-600'">
                {{ formatCurrency(transaction?.amount || 0) }}
              </p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-1">Data de Vencimento</label>
              <p class="text-gray-900">{{ formatDate(transaction?.due_date) }}</p>
            </div>
            
            <div v-if="transaction?.category">
              <label class="block text-sm font-medium text-gray-600 mb-1">Categoria</label>
              <p class="text-gray-900">{{ getCategoryLabel(transaction.category) }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-1">Data de Criação</label>
              <p class="text-gray-900">{{ formatDate(transaction?.created_at) }}</p>
            </div>
          </div>
        </div>

        <!-- Customer and Product -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Cliente e Produto</h2>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <!-- Customer Info -->
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-3">Cliente</label>
              <div v-if="transaction?.customer" class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-user text-emerald-600"></i>
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ transaction.customer.name }}</p>
                  <p v-if="transaction.customer.email" class="text-sm text-gray-500">{{ transaction.customer.email }}</p>
                  <p v-if="transaction.customer.phone" class="text-sm text-gray-500">{{ transaction.customer.phone }}</p>
                </div>
              </div>
              <p v-else class="text-gray-500">Nenhum cliente vinculado</p>
            </div>
            
            <!-- Product Info -->
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-3">Produto/Serviço</label>
              <div v-if="transaction?.product" class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-box text-blue-600"></i>
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ transaction.product.name }}</p>
                  <p v-if="transaction.product.sku" class="text-sm text-gray-500">SKU: {{ transaction.product.sku }}</p>
                  <p v-if="transaction.product.price" class="text-sm text-gray-500">
                    Preço: {{ formatCurrency(transaction.product.price) }}
                  </p>
                </div>
              </div>
              <p v-else class="text-gray-500">Nenhum produto vinculado</p>
            </div>
          </div>
        </div>

        <!-- Notes -->
        <div v-if="transaction?.notes" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Observações</h2>
          <div class="prose prose-sm max-w-none">
            <p class="text-gray-700 whitespace-pre-wrap">{{ transaction.notes }}</p>
          </div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="space-y-6">
        <!-- Quick Stats -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Resumo</h3>
          
          <div class="space-y-4">
            <div class="flex items-center justify-between py-2 border-b border-gray-100">
              <span class="text-sm text-gray-600">Status</span>
              <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction?.status)">
                {{ getStatusLabel(transaction?.status) }}
              </span>
            </div>
            
            <div class="flex items-center justify-between py-2 border-b border-gray-100">
              <span class="text-sm text-gray-600">Valor</span>
              <span class="font-medium" :class="typeColor === 'emerald' ? 'text-emerald-600' : 'text-red-600'">
                {{ formatCurrency(transaction?.amount || 0) }}
              </span>
            </div>
            
            <div class="flex items-center justify-between py-2 border-b border-gray-100">
              <span class="text-sm text-gray-600">Vencimento</span>
              <span class="font-medium text-gray-900">{{ formatDate(transaction?.due_date) }}</span>
            </div>
            
            <div v-if="transaction?.status === 'overdue'" class="flex items-center justify-between py-2">
              <span class="text-sm text-gray-600">Dias em atraso</span>
              <span class="font-medium text-red-600">{{ getDaysOverdue() }} dias</span>
            </div>
          </div>
        </div>

        <!-- Payment Information -->
        <div v-if="transaction?.status === 'paid'" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Informações de Pagamento</h3>
          
          <div class="space-y-3">
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-1">Data do Pagamento</label>
              <p class="text-gray-900">{{ formatDate(transaction.paid_at) }}</p>
            </div>
            
            <div v-if="transaction.payment_method">
              <label class="block text-sm font-medium text-gray-600 mb-1">Método de Pagamento</label>
              <p class="text-gray-900">{{ transaction.payment_method }}</p>
            </div>
            
            <div v-if="transaction.reference_number">
              <label class="block text-sm font-medium text-gray-600 mb-1">Número de Referência</label>
              <p class="text-gray-900 font-mono text-sm">{{ transaction.reference_number }}</p>
            </div>
          </div>
        </div>

        <!-- Actions Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 sm:p-6">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Ações Rápidas</h3>
          
          <div class="space-y-2 sm:space-y-3">
            <Link
              :href="`/financial/${transaction?.id}/edit`"
              class="w-full flex items-center justify-center px-3 sm:px-4 py-2 sm:py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm sm:text-base"
            >
              <i class="fas fa-edit mr-2"></i>
              Editar Transação
            </Link>
            
            <button
              v-if="transaction?.status !== 'paid'"
              @click="markAsPaid"
              class="w-full flex items-center justify-center px-3 sm:px-4 py-2 sm:py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors text-sm sm:text-base"
            >
              <i class="fas fa-check mr-2"></i>
              Marcar como Pago
            </button>
            
            <Link
              :href="`/financial/create?type=${transaction?.type}`"
              class="w-full flex items-center justify-center px-3 sm:px-4 py-2 sm:py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors text-sm sm:text-base"
            >
              <i class="fas fa-plus mr-2"></i>
              Nova Transação
            </Link>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>