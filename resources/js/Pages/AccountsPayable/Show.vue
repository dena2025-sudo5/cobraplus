<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR, parseDateOnlyLocal, todayAsYYYYMMDD } from '@/utils/date.js';

const props = defineProps({
  payable: Object,
});

const formatCurrency = (value) => {
  if (!value) return 'R$ 0,00';
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value);
};

const formatDate = (date) => {
  if (!date) return '-';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
};

const getStatusBadge = (payable) => {
  if (payable.status === 'pending' && payable.is_overdue) {
    return 'bg-red-100 text-red-800';
  }
  
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800',
    'paid': 'bg-green-100 text-green-800',
    'cancelled': 'bg-red-100 text-red-800',
  };
  return colors[payable.status] || 'bg-gray-100 text-gray-800';
};

const getStatusLabel = (payable) => {
  if (payable.status === 'pending' && payable.is_overdue) {
    return 'Em Atraso';
  }
  
  const labels = {
    'pending': 'Pendente',
    'paid': 'Pago',
    'cancelled': 'Cancelado'
  };
  return labels[payable.status] || payable.status;
};

const markAsPaid = () => {
  if (confirm('Tem certeza que deseja marcar esta conta como paga?')) {
    router.patch(`/accounts-payable/${props.payable.id}/mark-as-paid`);
  }
};

const cancelPayable = () => {
  if (confirm('Tem certeza que deseja cancelar esta conta?')) {
    router.patch(`/accounts-payable/${props.payable.id}/cancel`);
  }
};

const deletePayable = () => {
  if (confirm('Tem certeza que deseja excluir esta conta a pagar?')) {
    router.delete(`/accounts-payable/${props.payable.id}`);
  }
};

const isParcelado = computed(() => {
  return props.payable.parent_payable_id || (props.payable.child_payables && props.payable.child_payables.length > 0);
});
</script>

<template>
  <DesktopLayout title="Detalhes da Conta a Pagar">
    <Head title="Detalhes da Conta a Pagar" />

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Detalhes da Conta a Pagar</h1>
        <p class="text-sm text-gray-600">{{ payable.description }}</p>
      </div>
      <div class="flex items-center space-x-3">
        <Link
          href="/accounts-payable"
          class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
        >
          <i class="fas fa-arrow-left mr-2"></i>
          Voltar
        </Link>
        
        <Link
          v-if="payable.status !== 'paid'"
          :href="`/accounts-payable/${payable.id}/edit`"
          class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
        >
          <i class="fas fa-edit mr-2"></i>
          Editar
        </Link>
      </div>
    </div>

    <!-- Status e Ações -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
          <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium" :class="getStatusBadge(payable)">
            {{ getStatusLabel(payable) }}
          </span>
          <span v-if="payable.is_overdue && payable.status === 'pending'" class="text-sm text-red-600">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            Vencida há {{ Math.ceil((parseDateOnlyLocal(todayAsYYYYMMDD()) - parseDateOnlyLocal(payable.due_date)) / (1000 * 60 * 60 * 24)) }} dias
          </span>
        </div>

        <div v-if="payable.status === 'pending'" class="flex items-center space-x-2">
          <button
            @click="markAsPaid"
            class="inline-flex items-center px-3 py-2 bg-green-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150"
          >
            <i class="fas fa-check mr-2"></i>
            Marcar como Pago
          </button>
          
          <button
            @click="cancelPayable"
            class="inline-flex items-center px-3 py-2 bg-red-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150"
          >
            <i class="fas fa-times mr-2"></i>
            Cancelar
          </button>
        </div>

        <div v-if="payable.status !== 'paid'" class="flex items-center">
          <button
            @click="deletePayable"
            class="inline-flex items-center px-3 py-2 bg-red-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150"
          >
            <i class="fas fa-trash mr-2"></i>
            Excluir
          </button>
        </div>
      </div>
    </div>

    <!-- Informações Principais -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
      <!-- Dados da Conta -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações da Conta</h2>
        
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Fornecedor</label>
            <p class="mt-1 text-sm text-gray-900">{{ payable.supplier?.name || '-' }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Descrição</label>
            <p class="mt-1 text-sm text-gray-900">{{ payable.description }}</p>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Valor</label>
              <p class="mt-1 text-lg font-semibold text-gray-900">{{ formatCurrency(payable.amount) }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Data de Vencimento</label>
              <p class="mt-1 text-sm text-gray-900">{{ formatDate(payable.due_date) }}</p>
            </div>
          </div>

          <div v-if="payable.category">
            <label class="block text-sm font-medium text-gray-700">Categoria</label>
            <p class="mt-1 text-sm text-gray-900">{{ payable.category }}</p>
          </div>

          <div v-if="payable?.payment_method">
            <label class="block text-sm font-medium text-gray-700">Método de Pagamento</label>
            <p class="mt-1 text-sm text-gray-900">{{ payable.payment_method }}</p>
          </div>

          <div v-if="payable.reference_number">
            <label class="block text-sm font-medium text-gray-700">Número de Referência</label>
            <p class="mt-1 text-sm text-gray-900">{{ payable.reference_number }}</p>
          </div>
        </div>
      </div>

      <!-- Dados de Pagamento -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações de Pagamento</h2>
        
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Status</label>
            <span class="mt-1 inline-flex items-center px-3 py-1 rounded-full text-sm font-medium" :class="getStatusBadge(payable)">
              {{ getStatusLabel(payable) }}
            </span>
          </div>

          <div v-if="payable.paid_at">
            <label class="block text-sm font-medium text-gray-700">Data de Pagamento</label>
            <p class="mt-1 text-sm text-gray-900">{{ formatDate(payable.paid_at) }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Data de Criação</label>
            <p class="mt-1 text-sm text-gray-900">{{ formatDate(payable.created_at) }}</p>
          </div>

          <div v-if="payable.updated_at !== payable.created_at">
            <label class="block text-sm font-medium text-gray-700">Última Atualização</label>
            <p class="mt-1 text-sm text-gray-900">{{ formatDate(payable.updated_at) }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Parcelamento -->
    <div v-if="isParcelado" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
      <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações de Parcelamento</h2>
      
      <div v-if="payable.parent_payable_id" class="mb-4">
        <p class="text-sm text-gray-600">
          Esta é uma parcela de uma conta parcelada.
        </p>
      </div>

      <div v-if="payable.child_payables && payable.child_payables.length > 0">
        <p class="text-sm text-gray-600 mb-4">
          Esta conta foi parcelada em {{ payable.child_payables.length }} parcelas:
        </p>
        
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parcela</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="(installment, index) in payable.child_payables" :key="installment.id">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ index + 1 }}/{{ payable.child_payables.length }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatCurrency(installment.amount) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatDate(installment.due_date) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium" :class="getStatusBadge(installment)">
                    {{ getStatusLabel(installment) }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <Link
                    :href="`/accounts-payable/${installment.id}`"
                    class="text-blue-600 hover:text-blue-900"
                  >
                    Ver Detalhes
                  </Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Observações -->
    <div v-if="payable.notes" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
      <h2 class="text-lg font-semibold text-gray-900 mb-4">Observações</h2>
      <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ payable.notes }}</p>
    </div>
  </DesktopLayout>
</template>