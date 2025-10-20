<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';

const props = defineProps({
  supplier: {
    type: Object,
    required: true,
  },
  accountsPayable: {
    type: Object,
    required: true,
  },
  stats: {
    type: Object,
    default: () => ({})
  },
});

const showDeleteModal = ref(false);
const deleting = ref(false);

// Usar estatísticas do backend (props.stats)
const totalDebt = computed(() => {
  return props.stats?.total_debt || 0;
});

const overdueDebt = computed(() => {
  return props.stats?.overdue_debt || 0;
});

const paidThisMonth = computed(() => {
  return props.stats?.paid_this_month || 0;
});

const formatCurrency = (value) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value);
};

const formatDate = (date) => {
  if (!date) return '-';
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
};

const getStatusColor = (status) => {
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800',
    'paid': 'bg-green-100 text-green-800',
    'cancelled': 'bg-red-100 text-red-800',
    'overdue': 'bg-red-100 text-red-800'
  };
  return colors[status] || 'bg-gray-100 text-gray-800';
};

const getStatusLabel = (transaction) => {
  const labels = {
    'pending': 'Pendente',
    'paid': 'Pago',
    'overdue': 'Em Atraso',
    'cancelled': 'Cancelado'
  };
  return labels[transaction.status] || transaction.status;
};

const toggleStatus = () => {
  const newStatus = props.supplier.status === 'active' ? 'inactive' : 'active';
  router.patch(`/suppliers/${props.supplier.id}/toggle-status`, {
    status: newStatus
  });
};

const deleteSupplier = () => {
  deleting.value = true;
  router.delete(`/suppliers/${props.supplier.id}`, {
    onFinish: () => {
      deleting.value = false;
      showDeleteModal.value = false;
    }
  });
};
</script>

<template>
  <DesktopLayout title="Detalhes do Fornecedor">
    <Head :title="`Fornecedor: ${supplier.name}`" />

    <div class="py-6">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
          <div class="flex-1 min-w-0">
            <h1 class="text-2xl font-bold text-gray-900">{{ supplier.name }}</h1>
            <div class="flex items-center space-x-2 mt-1">
              <span 
                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                :class="supplier.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
              >
                {{ supplier.status === 'active' ? 'Ativo' : 'Inativo' }}
              </span>
              <span v-if="supplier.document" class="text-sm text-gray-600">
                {{ supplier.formatted_document }}
              </span>
            </div>
          </div>
          <div class="flex items-center space-x-3 flex-shrink-0">
            <Link
              :href="`/suppliers/${supplier.id}/edit`"
              class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-edit mr-2"></i>
              Editar
            </Link>
            <button
              @click="toggleStatus"
              class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg font-semibold text-xs uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-offset-2 transition ease-in-out duration-150"
              :class="supplier.status === 'active' 
                ? 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500' 
                : 'bg-green-600 text-white hover:bg-green-700 focus:ring-green-500'"
            >
              <i :class="supplier.status === 'active' ? 'fas fa-ban' : 'fas fa-check'" class="mr-2"></i>
              {{ supplier.status === 'active' ? 'Desativar' : 'Ativar' }}
            </button>
            <button
              @click="showDeleteModal = true"
              class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-trash mr-2"></i>
              Excluir
            </button>
            <Link
              href="/suppliers"
              class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-arrow-left mr-2"></i>
              Voltar
            </Link>
          </div>
        </div>

        <!-- Estatísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-exclamation-triangle text-red-600"></i>
                </div>
              </div>
              <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total em Aberto</p>
                <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(totalDebt) }}</p>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-clock text-red-600"></i>
                </div>
              </div>
              <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Em Atraso</p>
                <p class="text-2xl font-bold text-red-600">{{ formatCurrency(overdueDebt) }}</p>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-check-circle text-green-600"></i>
                </div>
              </div>
              <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Pago Este Mês</p>
                <p class="text-2xl font-bold text-green-600">{{ formatCurrency(paidThisMonth) }}</p>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-file-invoice text-blue-600"></i>
                </div>
              </div>
              <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total de Contas</p>
                <p class="text-2xl font-bold text-gray-900">{{ accountsPayable.data.length }}</p>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Informações do Fornecedor -->
          <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
              <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações do Fornecedor</h2>
              
              <div class="space-y-4">
                <div v-if="supplier.email">
                  <label class="block text-sm font-medium text-gray-600">E-mail</label>
                  <p class="text-sm text-gray-900">{{ supplier.email }}</p>
                </div>

                <div v-if="supplier.phone">
                  <label class="block text-sm font-medium text-gray-600">Telefone</label>
                  <p class="text-sm text-gray-900">{{ supplier.phone }}</p>
                </div>

                <div v-if="supplier.full_address">
                  <label class="block text-sm font-medium text-gray-600">Endereço</label>
                  <p class="text-sm text-gray-900">{{ supplier.full_address }}</p>
                </div>

                <div v-if="supplier.notes">
                  <label class="block text-sm font-medium text-gray-600">Observações</label>
                  <p class="text-sm text-gray-900">{{ supplier.notes }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium text-gray-600">Cadastrado em</label>
                  <p class="text-sm text-gray-900">{{ formatDate(supplier.created_at) }}</p>
                </div>

                <div v-if="supplier.updated_at !== supplier.created_at">
                  <label class="block text-sm font-medium text-gray-600">Última atualização</label>
                  <p class="text-sm text-gray-900">{{ formatDate(supplier.updated_at) }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Contas a Pagar -->
          <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
              <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Contas a Pagar</h2>
                <div class="flex items-center space-x-2">
                  <Link
                    :href="`/financial/create?type=payable&supplier_id=${supplier.id}`"
                    class="inline-flex items-center px-3 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
                  >
                    <i class="fas fa-plus mr-2"></i>
                    Nova Conta
                  </Link>
                  <Link
                    :href="`/financial?type=payable&supplier_id=${supplier.id}`"
                    class="inline-flex items-center px-3 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
                  >
                    <i class="fas fa-list mr-2"></i>
                    Ver Todas
                  </Link>
                </div>
              </div>

              <div v-if="accountsPayable.data.length === 0" class="p-6 text-center">
                <div class="text-gray-400 mb-2">
                  <i class="fas fa-file-invoice text-4xl"></i>
                </div>
                <p class="text-gray-600">Nenhuma conta a pagar encontrada</p>
              </div>

              <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-50">
                    <tr>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Descrição
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Valor
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Vencimento
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Status
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Ações
                      </th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="payable in accountsPayable.data" :key="payable.id" class="hover:bg-gray-50">
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ payable.description }}</div>
                        <div v-if="payable.category" class="text-sm text-gray-500">{{ payable.category }}</div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ formatCurrency(payable.amount) }}</div>
                        <div v-if="payable.installment_number && payable.installments" class="text-sm text-gray-500">
                          Parcela {{ payable.installment_number }}/{{ payable.installments }}
                        </div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ formatDate(payable.due_date) }}</div>
                        <div v-if="payable.status === 'overdue'" class="text-sm text-red-600">
                          Em atraso
                        </div>
                        <div v-else-if="payable.status === 'pending'" class="text-sm text-yellow-600">
                          Pendente
                        </div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <span 
                          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                          :class="getStatusColor(payable.status)"
                        >
                          {{ getStatusLabel(payable) }}
                        </span>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <div class="flex items-center space-x-2">
                          <Link
                            :href="`/financial/${payable.id}`"
                            class="text-blue-600 hover:text-blue-900"
                            title="Visualizar"
                          >
                            <i class="fas fa-eye"></i>
                          </Link>
                          <Link
                            :href="`/financial/${payable.id}/edit`"
                            class="text-yellow-600 hover:text-yellow-900"
                            title="Editar"
                          >
                            <i class="fas fa-edit"></i>
                          </Link>
                          <button
                            v-if="payable.status === 'pending'"
                            @click="router.patch(`/financial/${payable.id}/mark-as-paid`)"
                            class="text-green-600 hover:text-green-900"
                            title="Marcar como Pago"
                          >
                            <i class="fas fa-check"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- Paginação -->
              <div v-if="accountsPayable.links && accountsPayable.links.length > 3" class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                  <div class="text-sm text-gray-700">
                    Mostrando {{ accountsPayable.from }} a {{ accountsPayable.to }} de {{ accountsPayable.total }} resultados
                  </div>
                  <div class="flex space-x-1">
                    <Link
                      v-for="link in accountsPayable.links"
                      :key="link.label"
                      :href="link.url"
                      v-html="link.label"
                      class="px-3 py-2 text-sm rounded-lg border transition-colors duration-200"
                      :class="link.active 
                        ? 'bg-blue-600 text-white border-blue-600' 
                        : link.url 
                          ? 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' 
                          : 'bg-gray-100 text-gray-400 border-gray-300 cursor-not-allowed'"
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div v-if="showDeleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
          <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <i class="fas fa-exclamation-triangle text-red-600"></i>
          </div>
          <h3 class="text-lg font-medium text-gray-900 mt-4">Confirmar Exclusão</h3>
          <div class="mt-2 px-7 py-3">
            <p class="text-sm text-gray-500">
              Tem certeza que deseja excluir o fornecedor <strong>{{ supplier.name }}</strong>?
              Esta ação não pode ser desfeita.
            </p>
          </div>
          <div class="items-center px-4 py-3">
            <div class="flex space-x-3">
              <button
                @click="showDeleteModal = false"
                class="flex-1 px-4 py-2 bg-gray-300 text-gray-700 text-base font-medium rounded-md shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300"
                :disabled="deleting"
              >
                Cancelar
              </button>
              <button
                @click="deleteSupplier"
                class="flex-1 px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500"
                :disabled="deleting"
              >
                <i v-if="deleting" class="fas fa-spinner fa-spin mr-2"></i>
                {{ deleting ? 'Excluindo...' : 'Excluir' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>