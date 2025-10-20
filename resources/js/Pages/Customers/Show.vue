<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';

const props = defineProps({
  customer: Object,
  sales: Object,
  transactions: Object,
});

const page = usePage();
const initialTab = computed(() => {
  const url = new URL(page.url, window.location.origin);
  return url.searchParams.has('transactions_page') ? 'financeiro' : 'vendas';
});

const activeTab = ref(initialTab.value);

const deleteCustomer = () => {
  if (confirm(`Tem certeza que deseja excluir o cliente ${props.customer.name}?`)) {
    router.delete(`/customers/${props.customer.id}`);
  }
};

const toggleStatus = () => {
  router.post(`/customers/${props.customer.id}/toggle-status`);
};

const getStatusBadge = (status) => {
  return status === 'active' 
    ? 'bg-emerald-100 text-emerald-700'
    : 'bg-gray-100 text-gray-700';
};

const formatAddress = (address) => {
  if (!address) return 'Não informado';
  
  let fullAddress = '';
  if (address.street) fullAddress += address.street;
  if (address.number) fullAddress += `, ${address.number}`;
  if (address.complement) fullAddress += `, ${address.complement}`;
  if (address.neighborhood) fullAddress += `, ${address.neighborhood}`;
  if (address.city) fullAddress += `, ${address.city}`;
  if (address.state) fullAddress += ` - ${address.state}`;
  if (address.zipcode) fullAddress += `, CEP: ${address.zipcode}`;
  
  return fullAddress || 'Não informado';
};

const formatCurrency = (value) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value);
};

const getStatusClass = (status) => {
  const classes = {
    'completed': 'bg-emerald-100 text-emerald-700',
    'paid': 'bg-emerald-100 text-emerald-700',
    'pending': 'bg-yellow-100 text-yellow-700',
    'cancelled': 'bg-red-100 text-red-700',
    'overdue': 'bg-red-100 text-red-700',
  };
  return classes[status] || 'bg-gray-100 text-gray-700';
};

const getStatusLabel = (status) => {
  const labels = {
    'completed': 'Concluída',
    'paid': 'Pago',
    'pending': 'Pendente',
    'cancelled': 'Cancelada',
    'overdue': 'Atrasado',
  };
  return labels[status] || status;
};

const getTransactionTypeLabel = (type) => {
  return type === 'receivable' ? 'A Receber' : 'A Pagar';
};

const getTransactionTypeClass = (type) => {
  return type === 'receivable' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700';
};

const formatInstallment = (transaction) => {
  if (transaction.installment_number && transaction.installments) {
    return `${transaction.installment_number}/${transaction.installments}`;
  }
  return null;
};
</script>

<template>
  <DesktopLayout title="Detalhes do Cliente">
    <Head title="Detalhes do Cliente" />

    <div class="py-4 sm:py-6">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 space-y-4 sm:space-y-0">
          <div class="flex-1 min-w-0">
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">
              Detalhes do Cliente
            </h1>
            <p class="mt-1 text-sm text-gray-500">
              Visualize todas as informações do cliente
            </p>
          </div>
          <div class="flex items-center space-x-2 sm:space-x-3 flex-shrink-0">
            <Link
              :href="`/customers/${customer.id}/edit`"
              class="inline-flex items-center px-3 sm:px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-edit sm:mr-2"></i>
              <span class="hidden sm:inline">Editar</span>
            </Link>
            <Link
              href="/customers"
              class="inline-flex items-center px-3 sm:px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-arrow-left sm:mr-2"></i>
              <span class="hidden sm:inline">Voltar</span>
            </Link>
          </div>
        </div>

        <!-- Dados Básicos do Cliente -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
          <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50">
            <h2 class="text-xl font-bold text-gray-900">Dados Básicos</h2>
          </div>
          
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <!-- Nome -->
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user text-blue-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Nome</label>
                  <p class="text-sm font-semibold text-gray-900">{{ customer.name }}</p>
                </div>
              </div>

              <!-- CPF/CNPJ -->
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-id-card text-purple-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">CPF/CNPJ</label>
                  <p class="text-sm font-semibold text-gray-900">{{ customer.formatted_document || 'Não informado' }}</p>
                </div>
              </div>

              <!-- E-mail -->
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-envelope text-green-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">E-mail</label>
                  <a 
                    v-if="customer.email"
                    :href="`mailto:${customer.email}`"
                    class="text-sm font-semibold text-blue-600 hover:text-blue-800 break-all"
                  >
                    {{ customer.email }}
                  </a>
                  <p v-else class="text-sm font-semibold text-gray-400">Não informado</p>
                </div>
              </div>

              <!-- Telefone -->
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-phone text-yellow-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Telefone</label>
                  <a 
                    v-if="customer.phone"
                    :href="`tel:${customer.phone}`"
                    class="text-sm font-semibold text-blue-600 hover:text-blue-800"
                  >
                    {{ customer.formatted_phone }}
                  </a>
                  <p v-else class="text-sm font-semibold text-gray-400">Não informado</p>
                </div>
              </div>

              <!-- Data de Nascimento -->
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-pink-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-birthday-cake text-pink-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Data de Nascimento</label>
                  <p v-if="customer.birth_date" class="text-sm font-semibold text-gray-900">
                    {{ formatDateOnlyBR(customer.birth_date) }}
                  </p>
                  <p v-else class="text-sm font-semibold text-gray-400">Não informado</p>
                </div>
              </div>

              <!-- Status -->
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-toggle-on text-indigo-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Status Atual</label>
                  <span
                    class="inline-flex px-3 py-1 text-xs font-semibold rounded-full"
                    :class="getStatusBadge(customer.status)"
                  >
                    {{ customer.status === 'active' ? 'Ativo' : 'Inativo' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Endereço -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
          <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-green-50 to-emerald-50">
            <h2 class="text-xl font-bold text-gray-900">Endereço</h2>
          </div>
          
          <div class="p-6">
            <div class="flex items-start space-x-3">
              <div class="flex-shrink-0">
                <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-map-marker-alt text-emerald-600"></i>
                </div>
              </div>
              <div class="flex-1 min-w-0">
                <label class="block text-xs font-medium text-gray-500 mb-1">Endereço Completo</label>
                <p class="text-sm font-medium text-gray-900 leading-relaxed">
                  {{ formatAddress(customer.address) }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Status e Informações de Cadastro -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
          <!-- Informações de Cadastro -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-orange-50 to-amber-50">
              <h2 class="text-lg font-bold text-gray-900">Informações de Cadastro</h2>
            </div>
            
            <div class="p-6 space-y-4">
              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-calendar-plus text-blue-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Cadastrado em</label>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ formatDateTimeBR(customer.created_at, { showTime: false }) }}
                  </p>
                </div>
              </div>

              <div class="flex items-start space-x-3">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-sync text-purple-600"></i>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <label class="block text-xs font-medium text-gray-500 mb-1">Última Atualização</label>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ formatDateTimeBR(customer.updated_at, { showTime: false }) }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Ações -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-red-50 to-rose-50">
              <h2 class="text-lg font-bold text-gray-900">Ações</h2>
            </div>
            
            <div class="p-6 space-y-3">
              <button
                @click="toggleStatus"
                class="w-full flex items-center justify-center px-4 py-3 border border-yellow-300 rounded-lg text-sm font-semibold text-yellow-700 bg-yellow-50 hover:bg-yellow-100 transition-colors"
              >
                <i 
                  :class="customer.status === 'active' ? 'fas fa-toggle-off' : 'fas fa-toggle-on'"
                  class="mr-2"
                ></i>
                {{ customer.status === 'active' ? 'Desativar Cliente' : 'Ativar Cliente' }}
              </button>

              <button
                @click="deleteCustomer"
                class="w-full flex items-center justify-center px-4 py-3 border border-red-300 rounded-lg text-sm font-semibold text-red-700 bg-red-50 hover:bg-red-100 transition-colors"
              >
                <i class="fas fa-trash mr-2"></i>
                Excluir Cliente
              </button>
            </div>
          </div>
        </div>

        <!-- Observações (se houver) -->
        <div v-if="customer.notes" class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
          <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-slate-50">
            <h2 class="text-xl font-bold text-gray-900">Observações</h2>
          </div>
          
          <div class="p-6">
            <div class="flex items-start space-x-3">
              <div class="flex-shrink-0">
                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-sticky-note text-gray-600"></i>
                </div>
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm text-gray-900 whitespace-pre-wrap leading-relaxed">{{ customer.notes }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Histórico: Vendas e Financeiro -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
          <div class="border-b border-gray-200 bg-gray-50">
            <nav class="flex -mb-px">
              <button
                @click="activeTab = 'vendas'"
                :class="[
                  activeTab === 'vendas'
                    ? 'border-blue-500 text-blue-600 bg-white'
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                  'flex-1 py-3 sm:py-4 px-1 text-center border-b-2 font-medium text-xs sm:text-sm transition-colors'
                ]"
              >
                <i class="fas fa-shopping-cart mr-1 sm:mr-2"></i>
                <span>Vendas</span>
                <span v-if="sales?.total" class="ml-1 sm:ml-2 bg-gray-200 text-gray-700 py-0.5 px-1.5 sm:px-2 rounded-full text-xs">
                  {{ sales.total }}
                </span>
              </button>
              <button
                @click="activeTab = 'financeiro'"
                :class="[
                  activeTab === 'financeiro'
                    ? 'border-blue-500 text-blue-600 bg-white'
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                  'flex-1 py-3 sm:py-4 px-1 text-center border-b-2 font-medium text-xs sm:text-sm transition-colors'
                ]"
              >
                <i class="fas fa-dollar-sign mr-1 sm:mr-2"></i>
                <span>Financeiro</span>
                <span v-if="transactions?.total" class="ml-1 sm:ml-2 bg-gray-200 text-gray-700 py-0.5 px-1.5 sm:px-2 rounded-full text-xs">
                  {{ transactions.total }}
                </span>
              </button>
            </nav>
          </div>

          <!-- Vendas Tab -->
          <div v-show="activeTab === 'vendas'" class="min-h-[300px]">
            <div v-if="sales && sales.data && sales.data.length > 0" class="divide-y divide-gray-200">
              <div
                v-for="sale in sales.data"
                :key="sale.id"
                class="p-4 sm:p-6 hover:bg-gray-50 transition-colors"
              >
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                      <h4 class="font-semibold text-gray-900 text-sm sm:text-base">Venda #{{ sale.id }}</h4>
                      <span
                        class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                        :class="getStatusClass(sale.status)"
                      >
                        {{ getStatusLabel(sale.status) }}
                      </span>
                    </div>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                      <i class="fas fa-calendar mr-1"></i>
                      {{ formatDateOnlyBR(sale.sale_date) }}
                    </p>
                    <p v-if="sale.payment_method" class="text-xs text-gray-500 mt-1">
                      <i class="fas fa-credit-card mr-1"></i>
                      {{ sale.payment_method }}
                    </p>
                  </div>
                  <div class="text-left sm:text-right flex-shrink-0">
                    <p class="text-lg sm:text-xl font-bold text-gray-900">{{ formatCurrency(sale.total) }}</p>
                  </div>
                </div>
                <div v-if="sale.items && sale.items.length > 0" class="mt-3 pt-3 border-t border-gray-100">
                  <p class="text-xs font-medium text-gray-500 mb-2">Itens da venda:</p>
                  <div class="space-y-1.5">
                    <div
                      v-for="item in sale.items"
                      :key="item.id"
                      class="text-xs sm:text-sm text-gray-600 flex justify-between items-center gap-2"
                    >
                      <span class="flex-1 truncate">
                        <span class="font-medium text-gray-700">{{ item.quantity }}x</span> 
                        {{ item.product?.name || 'Produto' }}
                      </span>
                      <span class="font-medium text-gray-900 flex-shrink-0">{{ formatCurrency(item.subtotal) }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div v-else class="text-center text-gray-500 py-12 sm:py-16 px-4">
              <i class="fas fa-shopping-cart text-4xl sm:text-5xl mb-3 opacity-50"></i>
              <p class="text-sm sm:text-base">Nenhuma venda registrada</p>
            </div>

            <!-- Paginação Vendas -->
            <div v-if="sales && sales.links && sales.links.length > 3" class="px-4 sm:px-6 py-4 border-t border-gray-200 bg-gray-50">
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs sm:text-sm text-gray-700 text-center sm:text-left">
                  Mostrando {{ sales.from }} a {{ sales.to }} de {{ sales.total }} vendas
                </div>
                <div class="flex justify-center space-x-1 flex-wrap">
                  <Link
                    v-for="link in sales.links"
                    :key="link.label"
                    :href="link.url || '#'"
                    :class="[
                      'px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm font-medium rounded-md',
                      link.active
                        ? 'bg-blue-600 text-white'
                        : link.url
                        ? 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50'
                        : 'bg-gray-100 text-gray-400 cursor-not-allowed'
                    ]"
                    :disabled="!link.url"
                    v-html="link.label"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- Financeiro Tab -->
          <div v-show="activeTab === 'financeiro'" class="min-h-[300px]">
            <div v-if="transactions && transactions.data && transactions.data.length > 0" class="divide-y divide-gray-200">
              <div
                v-for="transaction in transactions.data"
                :key="transaction.id"
                class="p-4 sm:p-6 hover:bg-gray-50 transition-colors"
              >
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-2">
                      <span
                        class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                        :class="getTransactionTypeClass(transaction.type)"
                      >
                        {{ getTransactionTypeLabel(transaction.type) }}
                      </span>
                      <span
                        class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                        :class="getStatusClass(transaction.status)"
                      >
                        {{ getStatusLabel(transaction.status) }}
                      </span>
                      <span
                        v-if="formatInstallment(transaction)"
                        class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-700"
                      >
                        <i class="fas fa-list-ol mr-1"></i>
                        {{ formatInstallment(transaction) }}
                      </span>
                    </div>
                    <p class="text-sm sm:text-base font-medium text-gray-900">
                      {{ transaction.description || 'Transação financeira' }}
                    </p>
                    <div class="mt-2 space-y-1">
                      <p class="text-xs sm:text-sm text-gray-500">
                        <i class="fas fa-calendar mr-1"></i>
                        Vencimento: {{ formatDateOnlyBR(transaction.due_date) }}
                      </p>
                      <p v-if="transaction.paid_at" class="text-xs sm:text-sm text-emerald-600">
                        <i class="fas fa-check-circle mr-1"></i>
                        Pago em: {{ formatDateOnlyBR(transaction.paid_at) }}
                      </p>
                      <p v-if="transaction.payment_method" class="text-xs sm:text-sm text-gray-500">
                        <i class="fas fa-credit-card mr-1"></i>
                        {{ transaction.payment_method }}
                      </p>
                    </div>
                  </div>
                  <div class="text-left sm:text-right flex-shrink-0">
                    <p class="text-lg sm:text-xl font-bold text-gray-900">{{ formatCurrency(transaction.amount) }}</p>
                  </div>
                </div>
                <div v-if="transaction.notes" class="mt-3 pt-3 border-t border-gray-100">
                  <p class="text-xs sm:text-sm text-gray-600">
                    <i class="fas fa-sticky-note mr-1 text-gray-400"></i>
                    {{ transaction.notes }}
                  </p>
                </div>
              </div>
            </div>
            <div v-else class="text-center text-gray-500 py-12 sm:py-16 px-4">
              <i class="fas fa-dollar-sign text-4xl sm:text-5xl mb-3 opacity-50"></i>
              <p class="text-sm sm:text-base">Nenhuma transação financeira registrada</p>
            </div>

            <!-- Paginação Transações -->
            <div v-if="transactions && transactions.links && transactions.links.length > 3" class="px-4 sm:px-6 py-4 border-t border-gray-200 bg-gray-50">
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs sm:text-sm text-gray-700 text-center sm:text-left">
                  Mostrando {{ transactions.from }} a {{ transactions.to }} de {{ transactions.total }} transações
                </div>
                <div class="flex justify-center space-x-1 flex-wrap">
                  <Link
                    v-for="link in transactions.links"
                    :key="link.label"
                    :href="link.url || '#'"
                    :class="[
                      'px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm font-medium rounded-md',
                      link.active
                        ? 'bg-blue-600 text-white'
                        : link.url
                        ? 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50'
                        : 'bg-gray-100 text-gray-400 cursor-not-allowed'
                    ]"
                    :disabled="!link.url"
                    v-html="link.label"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>
