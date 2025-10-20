<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';

const props = defineProps({
  payables: {
    type: Object,
    default: () => ({ data: [], total: 0, links: [] })
  },
  stats: {
    type: Object,
    default: () => ({
      total_pending: 0,
      total_overdue: 0,
      total_due_today: 0,
      total_due_week: 0,
      count_pending: 0,
      count_overdue: 0,
      count_due_today: 0,
      count_due_week: 0
    })
  },
  suppliers: {
    type: Array,
    default: () => []
  },
  categories: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  },
});

// Inicialização segura dos dados
const payables = computed(() => {
  if (!props.payables || typeof props.payables !== 'object') {
    console.warn('Payables prop is invalid:', props.payables);
    return { data: [], links: null, meta: null };
  }
  return props.payables;
});

const stats = computed(() => {
  if (!props.stats || typeof props.stats !== 'object') {
    console.warn('Stats prop is invalid:', props.stats);
    return { pending: 0, overdue: 0, paid: 0, total: 0 };
  }
  return props.stats;
});

const suppliers = computed(() => {
  if (!Array.isArray(props.suppliers)) {
    console.warn('Suppliers prop is not an array:', props.suppliers);
    return [];
  }
  return props.suppliers;
});

const categories = computed(() => {
  if (!Array.isArray(props.categories)) {
    console.warn('Categories prop is not an array:', props.categories);
    return [];
  }
  return props.categories;
});

const filters = computed(() => {
  if (!props.filters || typeof props.filters !== 'object') {
    console.warn('Filters prop is invalid:', props.filters);
    return { search: '', status: '', supplier_id: '', category: '', due_date_from: '', due_date_to: '' };
  }
  return props.filters;
});

const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');
const supplier_id = ref(props.filters?.supplier_id || '');
const category = ref(props.filters?.category || '');
const due_date_from = ref(props.filters?.due_date_from || '');
const due_date_to = ref(props.filters?.due_date_to || '');
const tab = ref(props.filters?.tab || '');

const searchPayables = () => {
  console.log('Searching payables with filters:', {
    search: search.value,
    status: status.value,
    supplier_id: supplier_id.value,
    category: category.value,
    due_date_from: due_date_from.value,
    due_date_to: due_date_to.value
  });
  
  router.get('/accounts-payable', {
    search: search.value,
    status: status.value,
    supplier_id: supplier_id.value,
    category: category.value,
    due_date_from: due_date_from.value,
    due_date_to: due_date_to.value,
  }, {
    preserveState: true,
    preserveScroll: true,
  });
};

const resetFilters = () => {
  console.log('Resetting filters');
  
  search.value = '';
  status.value = '';
  supplier_id.value = '';
  category.value = '';
  due_date_from.value = '';
  due_date_to.value = '';
  
  searchPayables();
};

const formatCurrency = (value) => {
  if (value === null || value === undefined || isNaN(value)) {
    console.warn('formatCurrency called with invalid value:', value);
    return 'R$ 0,00';
  }
  
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value);
};

const formatDate = (date) => {
  if (!date) {
    console.warn('formatDate called with invalid date:', date);
    return 'N/A';
  }
  
  try {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
  } catch (error) {
    console.error('Error formatting date:', date, error);
    return 'Data inválida';
  }
};

const getStatusBadge = (payable) => {
  if (!payable) return 'bg-gray-100 text-gray-800';
  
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
  if (!payable) return 'N/A';
  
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

const markAsPaid = (payable) => {
  if (!payable || !payable.id) {
    console.error('Payable object is null or missing ID:', payable);
    return;
  }
  
  if (confirm(`Tem certeza que deseja marcar esta conta como paga?`)) {
    router.patch(`/accounts-payable/${payable.id}/mark-as-paid`);
  }
};

const cancelPayable = (payable) => {
  if (!payable || !payable.id) {
    console.error('Payable object is null or missing ID:', payable);
    return;
  }
  
  if (confirm(`Tem certeza que deseja cancelar esta conta?`)) {
    router.patch(`/accounts-payable/${payable.id}/cancel`);
  }
};

const deletePayable = (payable) => {
  if (!payable || !payable.id) {
    console.error('Payable object is null or missing ID:', payable);
    return;
  }
  
  if (confirm(`Tem certeza que deseja excluir esta conta a pagar?`)) {
    router.delete(`/accounts-payable/${payable.id}`);
  }
};

const setTab = (tabName) => {
  tab.value = tabName;
  searchPayables();
};
</script>

<template>
  <DesktopLayout title="Contas a Pagar">
    <Head title="Contas a Pagar" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 space-y-4 sm:space-y-0">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Contas a Pagar</h1>
        <p class="text-sm text-gray-600">{{ payables.total }} contas cadastradas</p>
      </div>
      <Link
        href="/accounts-payable/create"
        class="inline-flex items-center justify-center px-4 py-3 bg-blue-600 border border-transparent rounded-xl font-semibold text-sm text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-all duration-200 shadow-lg"
      >
        <i class="fas fa-plus mr-2"></i>
        Nova Conta a Pagar
      </Link>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-clock text-yellow-600"></i>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-600">Pendentes</p>
            <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(stats.total_pending) }}</p>
            <p class="text-xs text-gray-500">{{ stats.count_pending }} contas</p>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-exclamation-triangle text-red-600"></i>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-600">Em Atraso</p>
            <p class="text-2xl font-bold text-red-600">{{ formatCurrency(stats.total_overdue) }}</p>
            <p class="text-xs text-gray-500">{{ stats.count_overdue }} contas</p>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-calendar-day text-orange-600"></i>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-600">Vence Hoje</p>
            <p class="text-2xl font-bold text-orange-600">{{ formatCurrency(stats.total_due_today) }}</p>
            <p class="text-xs text-gray-500">{{ stats.count_due_today }} contas</p>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-calendar-week text-blue-600"></i>
            </div>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-600">Vence em 7 dias</p>
            <p class="text-2xl font-bold text-blue-600">{{ formatCurrency(stats.total_due_week) }}</p>
            <p class="text-xs text-gray-500">{{ stats.count_due_week }} contas</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="mb-6">
      <div class="border-b border-gray-200">
        <nav class="-mb-px flex space-x-8">
          <button
            @click="setTab('')"
            class="py-2 px-1 border-b-2 font-medium text-sm"
            :class="!tab ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          >
            Todas
          </button>
          <button
            @click="setTab('pending')"
            class="py-2 px-1 border-b-2 font-medium text-sm"
            :class="tab === 'pending' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          >
            Pendentes
          </button>
          <button
            @click="setTab('overdue')"
            class="py-2 px-1 border-b-2 font-medium text-sm"
            :class="tab === 'overdue' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          >
            Em Atraso
          </button>
          <button
            @click="setTab('due_today')"
            class="py-2 px-1 border-b-2 font-medium text-sm"
            :class="tab === 'due_today' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          >
            Vence Hoje
          </button>
          <button
            @click="setTab('paid')"
            class="py-2 px-1 border-b-2 font-medium text-sm"
            :class="tab === 'paid' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
          >
            Pagas
          </button>
        </nav>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
          <input
            v-model="search"
            type="text"
            placeholder="Buscar contas..."
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            @keyup.enter="searchPayables"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Fornecedor</label>
          <select
            v-model="supplier_id"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            @change="searchPayables"
          >
            <option value="">Todos os fornecedores</option>
            <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
              {{ supplier.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Categoria</label>
          <select
            v-model="category"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            @change="searchPayables"
          >
            <option value="">Todas as categorias</option>
            <option v-for="cat in categories" :key="cat" :value="cat">
              {{ cat }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Data de Vencimento (De)</label>
          <input
            v-model="due_date_from"
            type="date"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            @change="searchPayables"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Data de Vencimento (Até)</label>
          <input
            v-model="due_date_to"
            type="date"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            @change="searchPayables"
          />
        </div>
      </div>
      
      <div class="mt-4 flex justify-end">
        <button
          @click="resetFilters"
          class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2"
        >
          Limpar Filtros
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Descrição
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Fornecedor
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
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                Ações
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="payable in payables.data" :key="payable?.id || 'unknown'" class="hover:bg-gray-50" v-if="payable">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ payable?.description || 'N/A' }}</div>
                <div v-if="payable?.category" class="text-sm text-gray-500">{{ payable.category }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ payable?.supplier?.name || 'N/A' }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ payable?.amount ? formatCurrency(payable.amount) : 'N/A' }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ payable?.due_date ? formatDate(payable.due_date) : 'N/A' }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                  :class="getStatusBadge(payable)"
                >
                  {{ getStatusLabel(payable) }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex items-center justify-end space-x-2" v-if="payable?.id">
                  <Link
                    :href="`/accounts-payable/${payable.id}`"
                    class="text-blue-600 hover:text-blue-900"
                    title="Ver detalhes"
                  >
                    <i class="fas fa-eye"></i>
                  </Link>
                  <Link
                    :href="`/accounts-payable/${payable.id}/edit`"
                    class="text-indigo-600 hover:text-indigo-900"
                    title="Editar"
                  >
                    <i class="fas fa-edit"></i>
                  </Link>
                  <button
                    v-if="payable?.status === 'pending'"
                    @click="markAsPaid(payable)"
                    class="text-green-600 hover:text-green-900"
                    title="Marcar como pago"
                  >
                    <i class="fas fa-check"></i>
                  </button>
                  <button
                    @click="deletePayable(payable)"
                    class="text-red-600 hover:text-red-900"
                    title="Excluir"
                  >
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
                <div v-else class="text-sm text-gray-500">N/A</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="payables.links" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
        <div class="flex items-center justify-between">
          <div class="flex-1 flex justify-between sm:hidden">
            <Link
              v-if="payables.prev_page_url"
              :href="payables.prev_page_url"
              class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
            >
              Anterior
            </Link>
            <Link
              v-if="payables.next_page_url"
              :href="payables.next_page_url"
              class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
            >
              Próximo
            </Link>
          </div>
          <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
              <p class="text-sm text-gray-700">
                Mostrando
                <span class="font-medium">{{ payables.from }}</span>
                a
                <span class="font-medium">{{ payables.to }}</span>
                de
                <span class="font-medium">{{ payables.total }}</span>
                resultados
              </p>
            </div>
            <div>
              <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                <template v-for="(link, index) in (payables.links || [])" :key="`pagination-${index}-${link.label || 'unknown'}`">
                  <Link
                    v-if="link.url"
                    :href="link.url"
                    v-html="link.label"
                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                    :class="link.active 
                      ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' 
                      : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'"
                  />
                  <span
                    v-else
                    v-html="link.label"
                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium bg-gray-100 text-gray-400 cursor-default"
                    :class="link.active 
                      ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' 
                      : 'border-gray-300'"
                  />
                </template>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="!payables.data.length" class="text-center py-12">
      <i class="fas fa-file-invoice text-gray-400 text-6xl mb-4"></i>
      <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma conta a pagar encontrada</h3>
      <p class="text-gray-500 mb-6">Comece criando sua primeira conta a pagar.</p>
      <Link
        href="/accounts-payable/create"
        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
      >
        <i class="fas fa-plus mr-2"></i>
        Nova Conta a Pagar
      </Link>
    </div>
  </DesktopLayout>
</template>