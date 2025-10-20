<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateTimeBR } from '@/utils/date.js';

const props = defineProps({
  customers: Object,
  filters: Object,
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');

const searchCustomers = () => {
  router.get('/customers', {
    search: search.value,
    status: status.value,
  }, {
    preserveState: true,
    replace: true,
  });
};

const resetFilters = () => {
  search.value = '';
  status.value = '';
  searchCustomers();
};

const deleteCustomer = (customer) => {
  if (confirm(`Tem certeza que deseja excluir o cliente ${customer.name}?`)) {
    router.delete(`/customers/${customer.id}`);
  }
};

const toggleStatus = (customer) => {
  router.post(`/customers/${customer.id}/toggle-status`);
};

const getStatusBadge = (status) => {
  return status === 'active' 
    ? 'bg-emerald-100 text-emerald-700'
    : 'bg-gray-100 text-gray-700';
};
</script>

<template>
  <DesktopLayout title="Clientes">
    <Head title="Clientes" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 space-y-4 sm:space-y-0">
      <div>
        <p class="text-sm text-gray-600">{{ customers.total }} clientes cadastrados</p>
      </div>
      <Link
        href="/customers/create"
        class="inline-flex items-center justify-center px-4 py-3 bg-emerald-600 border border-transparent rounded-xl font-semibold text-sm text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition-all duration-200 shadow-lg"
      >
        <i class="fas fa-plus mr-2"></i>
        Novo Cliente
      </Link>
    </div>

    <!-- Mobile Search -->
    <div class="mb-6">
      <div class="relative">
        <input
          v-model="search"
          type="text"
          placeholder="Buscar clientes..."
          class="w-full pl-10 pr-4 py-3 rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 bg-white shadow-sm"
          @keyup.enter="searchCustomers"
        />
        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
      </div>
      
      <!-- Quick Filters -->
      <div class="flex space-x-2 mt-3 overflow-x-auto pb-2">
        <button
          @click="status = ''; searchCustomers()"
          class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="!status ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          Todos
        </button>
        <button
          @click="status = 'active'; searchCustomers()"
          class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          Ativos
        </button>
        <button
          @click="status = 'inactive'; searchCustomers()"
          class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="status === 'inactive' ? 'bg-gray-100 text-gray-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          Inativos
        </button>
        <button
          v-if="search || status"
          @click="resetFilters"
          class="flex-shrink-0 px-3 py-2 rounded-full text-sm font-medium bg-red-100 text-red-700 hover:bg-red-200 transition-colors"
        >
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="customers.data.length === 0" class="text-center py-12">
      <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-users text-3xl text-gray-400"></i>
      </div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhum cliente encontrado</h3>
      <p class="text-gray-600 mb-6">
        {{ search || status ? 'Tente ajustar os filtros de busca' : 'Comece cadastrando seu primeiro cliente' }}
      </p>
      <Link
        v-if="!search && !status"
        href="/customers/create"
        class="inline-flex items-center px-6 py-3 bg-emerald-600 text-white rounded-xl font-semibold hover:bg-emerald-700 transition-colors"
      >
        <i class="fas fa-plus mr-2"></i>
        Cadastrar Primeiro Cliente
      </Link>
    </div>

    <!-- Customer Cards - Mobile First -->
    <div v-else class="space-y-4">
      <!-- Desktop Table -->
      <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Documento</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contato</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cadastrado</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="customer in customers.data" :key="customer.id" class="hover:bg-gray-50">
              <td class="px-6 py-4">
                <div class="flex items-center">
                  <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-user text-emerald-600"></i>
                  </div>
                  <div>
                    <div class="text-sm font-medium text-gray-900">{{ customer.name }}</div>
                    <div v-if="customer.email" class="text-sm text-gray-500">{{ customer.email }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ customer.formatted_document || '-' }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ customer.formatted_phone || '-' }}</td>
              <td class="px-6 py-4">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(customer.status)">
                  {{ customer.status === 'active' ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
              <td class="px-6 py-4 text-sm text-gray-500">{{ formatDateTimeBR(customer.created_at, { showTime: false }) }}</td>
              <td class="px-6 py-4 text-right space-x-2">
                <Link :href="`/customers/${customer.id}`" class="text-emerald-600 hover:text-emerald-900" title="Visualizar">
                  <i class="fas fa-eye"></i>
                </Link>
                <Link :href="`/customers/${customer.id}/edit`" class="text-blue-600 hover:text-blue-900" title="Editar">
                  <i class="fas fa-edit"></i>
                </Link>
                <button @click="toggleStatus(customer)" class="text-yellow-600 hover:text-yellow-900" :title="customer.status === 'active' ? 'Desativar' : 'Ativar'">
                  <i :class="customer.status === 'active' ? 'fas fa-toggle-on' : 'fas fa-toggle-off'"></i>
                </button>
                <button @click="deleteCustomer(customer)" class="text-red-600 hover:text-red-900" title="Excluir">
                  <i class="fas fa-trash"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="lg:hidden space-y-4">
        <div 
          v-for="customer in customers.data" 
          :key="customer.id"
          class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <div class="flex items-center space-x-3 flex-1 min-w-0 pr-3">
              <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user text-emerald-600"></i>
              </div>
              <div class="flex-1 min-w-0">
                <h3 class="text-base font-semibold text-gray-900 truncate">{{ customer.name }}</h3>
                <p v-if="customer.email" class="text-sm text-gray-500 truncate">{{ customer.email }}</p>
              </div>
            </div>
            <div class="flex-shrink-0">
              <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full whitespace-nowrap" :class="getStatusBadge(customer.status)">
                {{ customer.status === 'active' ? 'Ativo' : 'Inativo' }}
              </span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
            <div>
              <p class="text-gray-500">Documento</p>
              <p class="font-medium text-gray-900">{{ customer.formatted_document || '-' }}</p>
            </div>
            <div>
              <p class="text-gray-500">Telefone</p>
              <p class="font-medium text-gray-900">{{ customer.formatted_phone || '-' }}</p>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-gray-100">
            <p class="text-xs text-gray-500">
              Cadastrado em {{ formatDateTimeBR(customer.created_at, { showTime: false }) }}
            </p>
            <div class="flex items-center space-x-3">
              <Link :href="`/customers/${customer.id}`" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                <i class="fas fa-eye"></i>
              </Link>
              <Link :href="`/customers/${customer.id}/edit`" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                <i class="fas fa-edit"></i>
              </Link>
              <button @click="toggleStatus(customer)" class="p-2 text-yellow-600 hover:bg-yellow-50 rounded-lg transition-colors">
                <i :class="customer.status === 'active' ? 'fas fa-toggle-on' : 'fas fa-toggle-off'"></i>
              </button>
              <button @click="deleteCustomer(customer)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="customers.links.length > 3" class="mt-6">
      <!-- Mobile Pagination -->
      <div class="sm:hidden flex items-center justify-between">
        <Link
          v-if="customers.prev_page_url"
          :href="customers.prev_page_url"
          class="flex items-center px-4 py-2 bg-white border border-gray-300 rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          <i class="fas fa-chevron-left mr-2"></i>
          Anterior
        </Link>
        <span class="text-sm text-gray-600">
          {{ customers.current_page }} de {{ customers.last_page }}
        </span>
        <Link
          v-if="customers.next_page_url"
          :href="customers.next_page_url"
          class="flex items-center px-4 py-2 bg-white border border-gray-300 rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Próximo
          <i class="fas fa-chevron-right ml-2"></i>
        </Link>
      </div>

      <!-- Desktop Pagination -->
      <div class="hidden sm:flex items-center justify-between bg-white rounded-xl p-4 border border-gray-200">
        <div>
          <p class="text-sm text-gray-700">
            Mostrando <span class="font-medium">{{ customers.from }}</span> a <span class="font-medium">{{ customers.to }}</span> 
            de <span class="font-medium">{{ customers.total }}</span> resultados
          </p>
        </div>
        <div>
          <nav class="flex space-x-1">
            <template v-for="link in customers.links" :key="link.label">
              <Link
                v-if="link.url"
                :href="link.url"
                v-html="link.label"
                class="px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                :class="{
                  'bg-emerald-100 text-emerald-700': link.active,
                  'text-gray-500 hover:text-gray-700 hover:bg-gray-100': !link.active
                }"
              />
              <span
                v-else
                v-html="link.label"
                class="px-3 py-2 rounded-lg text-sm font-medium"
                :class="{
                  'bg-emerald-100 text-emerald-700': link.active,
                  'text-gray-300 cursor-not-allowed': !link.active
                }"
              />
            </template>
          </nav>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>