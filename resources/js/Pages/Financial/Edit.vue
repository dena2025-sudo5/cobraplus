<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR, parseDateOnlyLocal } from '@/utils/date.js';

const props = defineProps({
  transaction: {
    type: Object,
    required: true,
    default: () => ({})
  },
  customers: {
    type: Array,
    default: () => []
  },
  products: {
    type: Array,
    default: () => []
  },
  suppliers: {
    type: Array,
    default: () => []
  }
});

// Form state
const form = useForm({
  customer_id: props.transaction?.customer_id || '',
  supplier_id: props.transaction?.supplier_id || '',
  product_id: props.transaction?.product_id || '',
  amount: props.transaction?.amount || '',
  due_date: props.transaction?.due_date || '',
  description: props.transaction?.description || '',
  notes: props.transaction?.notes || '',
  category: props.transaction?.category || '',
});

// Computed properties
const pageTitle = computed(() => {
  return props.transaction?.type === 'receivable' ? 'Editar Conta a Receber' : 'Editar Conta a Pagar';
});

const buttonColor = computed(() => {
  return props.transaction?.type === 'receivable' ? 'emerald' : 'red';
});

// Watch customer selection to clear supplier for payables (mutual exclusivity)
watch(() => form.customer_id, (customerId) => {
  if (customerId && props.transaction?.type === 'payable' && form.supplier_id) {
    form.supplier_id = '';
  }
});

// Watch supplier selection to clear customer for payables (mutual exclusivity)
watch(() => form.supplier_id, (supplierId) => {
  if (supplierId && props.transaction?.type === 'payable' && form.customer_id) {
    form.customer_id = '';
  }
});

// Functions
const submit = () => {
  // Validação frontend para contas a pagar - exclusividade mútua
  if (props.transaction?.type === 'payable') {
    if (form.customer_id && form.supplier_id) {
      alert('Para contas a pagar, selecione APENAS um cliente OU um fornecedor, não ambos.');
      return;
    }
    if (!form.customer_id && !form.supplier_id) {
      alert('Para contas a pagar, selecione pelo menos um cliente OU fornecedor.');
      return;
    }
  }
  
  // Validação frontend para contas a receber - obrigatório ter cliente
  if (props.transaction?.type === 'receivable' && !form.customer_id) {
    alert('Por favor, selecione um cliente para contas a receber.');
    return;
  }
  
  form.put(`/financial/${props.transaction.id}`, {
    onSuccess: () => {
      // Redirect será feito pelo controller
    }
  });
};

const categories = [
  { value: 'servico', label: 'Serviço' },
  { value: 'produto_fisico', label: 'Produto Físico' },
  { value: 'produto_digital', label: 'Produto Digital' },
  { value: 'fornecedor', label: 'Fornecedor' },
  { value: 'despesa_fixa', label: 'Despesa Fixa' },
  { value: 'despesa_variavel', label: 'Despesa Variável' },
  { value: 'outros', label: 'Outros' },
];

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
          <p class="text-sm text-gray-600">Atualize as informações do lançamento financeiro</p>
          <p v-if="transaction?.type === 'payable'" class="text-xs text-blue-600 mt-1">
            <i class="fas fa-info-circle mr-1"></i>
            Para contas a pagar, selecione APENAS um cliente OU um fornecedor (não ambos)
          </p>
        </div>
      </div>
      
      <!-- Status Badge -->
      <div class="flex items-center space-x-3">
        <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full" :class="getStatusBadge(transaction?.status)">
          {{ getStatusLabel(transaction?.status) }}
        </span>
        <div v-if="transaction?.paid_at" class="text-sm text-gray-600">
          Pago em {{ formatDate(transaction.paid_at) }}
        </div>
      </div>
    </div>

    <!-- Transaction Info Banner -->
    <div v-if="transaction?.status === 'paid'" class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 mb-6">
      <div class="flex items-center space-x-3">
        <i class="fas fa-check-circle text-emerald-600"></i>
        <div>
          <p class="text-emerald-800 font-medium">Esta transação foi marcada como paga</p>
          <p class="text-emerald-700 text-sm">
            Paga em {{ formatDate(transaction.paid_at) }}
            <span v-if="transaction.payment_method"> via {{ transaction.payment_method }}</span>
            <span v-if="transaction.reference_number"> (Ref: {{ transaction.reference_number }})</span>
          </p>
        </div>
      </div>
    </div>

    <!-- Form -->
    <div class="max-w-4xl">
      <form @submit.prevent="submit" class="space-y-6">
        <!-- Main Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Informações Principais</h2>
          
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Cliente -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Cliente {{ transaction?.type === 'receivable' ? '*' : '' }}
                <span v-if="transaction?.type === 'payable'" class="text-xs text-gray-500 ml-1">(escolha cliente OU fornecedor)</span>
              </label>
              <select
                v-model="form.customer_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                :required="transaction?.type === 'receivable'"
              >
                <option value="">Selecione um cliente</option>
                <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                  {{ customer.name }}
                </option>
              </select>
              <div v-if="form.errors.customer_id" class="text-red-500 text-sm mt-1">
                {{ form.errors.customer_id }}
              </div>
            </div>

            <!-- Fornecedor -->
            <div v-if="transaction?.type === 'payable'">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Fornecedor
                <span class="text-xs text-gray-500 ml-1">(escolha cliente OU fornecedor)</span>
              </label>
              <select
                v-model="form.supplier_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="">Selecione um fornecedor</option>
                <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                  {{ supplier.name }}
                </option>
              </select>
              <div v-if="form.errors.supplier_id" class="text-red-500 text-sm mt-1">
                {{ form.errors.supplier_id }}
              </div>
            </div>

            <!-- Produto/Serviço -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Produto/Serviço
              </label>
              <select
                v-model="form.product_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="">Selecione um produto (opcional)</option>
                <option v-for="product in products" :key="product.id" :value="product.id">
                  {{ product.name }}
                </option>
              </select>
              <div v-if="form.errors.product_id" class="text-red-500 text-sm mt-1">
                {{ form.errors.product_id }}
              </div>
            </div>

            <!-- Tipo (readonly) -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Tipo
              </label>
              <div class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg text-gray-700">
                {{ transaction?.type === 'receivable' ? 'Conta a Receber' : 'Conta a Pagar' }}
              </div>
            </div>

            <!-- Categoria -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Categoria
              </label>
              <select
                v-model="form.category"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="">Selecione uma categoria</option>
                <option v-for="category in categories" :key="category.value" :value="category.value">
                  {{ category.label }}
                </option>
              </select>
              <div v-if="form.errors.category" class="text-red-500 text-sm mt-1">
                {{ form.errors.category }}
              </div>
            </div>

            <!-- Valor -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Valor *
              </label>
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <span class="text-gray-500 sm:text-sm">R$</span>
                </div>
                <input
                  v-model="form.amount"
                  type="number"
                  step="0.01"
                  min="0.01"
                  class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="0,00"
                  required
                />
              </div>
              <div v-if="form.errors.amount" class="text-red-500 text-sm mt-1">
                {{ form.errors.amount }}
              </div>
            </div>

            <!-- Data de Vencimento -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Data de Vencimento *
              </label>
              <input
                v-model="form.due_date"
                type="date"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                required
              />
              <div v-if="form.errors.due_date" class="text-red-500 text-sm mt-1">
                {{ form.errors.due_date }}
              </div>
            </div>
          </div>
        </div>

        <!-- Description Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Descrição e Observações</h2>
          
          <div class="space-y-6">
            <!-- Descrição -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Descrição *
              </label>
              <input
                v-model="form.description"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Descreva brevemente o motivo desta transação"
                required
              />
              <div v-if="form.errors.description" class="text-red-500 text-sm mt-1">
                {{ form.errors.description }}
              </div>
            </div>

            <!-- Observações -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Observações
              </label>
              <textarea
                v-model="form.notes"
                rows="4"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Informações adicionais, detalhes de contrato, condições especiais..."
              ></textarea>
              <div v-if="form.errors.notes" class="text-red-500 text-sm mt-1">
                {{ form.errors.notes }}
              </div>
            </div>
          </div>
        </div>

        <!-- Timeline (se houver informações de pagamento) -->
        <div v-if="transaction?.paid_at || transaction?.payment_method" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Histórico de Pagamento</h2>
          
          <div class="space-y-4">
            <div class="flex items-center space-x-4 p-4 bg-emerald-50 rounded-lg">
              <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center">
                <i class="fas fa-check text-emerald-600"></i>
              </div>
              <div class="flex-1">
                <p class="font-medium text-emerald-800">Pagamento Confirmado</p>
                <div class="text-sm text-emerald-700 space-y-1">
                  <p>Data: {{ formatDate(transaction.paid_at) }}</p>
                  <p v-if="transaction.payment_method">Método: {{ transaction.payment_method }}</p>
                  <p v-if="transaction.reference_number">Referência: {{ transaction.reference_number }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end space-x-4 pt-6">
          <Link
            href="/financial"
            class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 font-medium transition-colors"
          >
            Cancelar
          </Link>
          <button
            type="submit"
            :disabled="form.processing"
            :class="[
              'px-6 py-3 rounded-xl font-medium text-white transition-colors',
              buttonColor === 'emerald' 
                ? 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500' 
                : 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
              form.processing ? 'opacity-50 cursor-not-allowed' : ''
            ]"
          >
            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
            <i v-else class="fas fa-save mr-2"></i>
            {{ form.processing ? 'Salvando...' : 'Atualizar Lançamento' }}
          </button>
        </div>
      </form>
    </div>
  </DesktopLayout>
</template>