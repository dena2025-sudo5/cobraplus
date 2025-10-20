<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TicketCard from '@/Components/Support/TicketCard.vue';
import TicketStatusBadge from '@/Components/Support/TicketStatusBadge.vue';
import TicketPriorityBadge from '@/Components/Support/TicketPriorityBadge.vue';
import { useTicketFilters } from '@/Composables/useTicketFilters.js';

const props = defineProps({
  tickets: Object,
  stats: Object,
  filters: Object
});

const { filters: ticketFilters, setFilter, resetFilters } = useTicketFilters(props.filters);
const search = ref(props.filters.search || '');

const handleSearch = () => {
  setFilter('search', search.value);
};
</script>

<template>
  <DesktopLayout title="Suporte">
    <Head title="Suporte" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 space-y-4 sm:space-y-0">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Suporte</h1>
        <p class="text-sm text-gray-600 mt-1">{{ tickets.total }} tickets cadastrados</p>
      </div>
      <Link
        :href="route('support.create')"
        class="inline-flex items-center justify-center px-4 py-3 bg-indigo-600 border border-transparent rounded-xl font-semibold text-sm text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-all duration-200 shadow-lg"
      >
        <i class="fas fa-plus mr-2"></i>
        Novo Ticket
      </Link>
    </div>

    <!-- Stats Cards -->
    <div v-if="stats" class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs text-gray-500 uppercase">Abertos</p>
            <p class="text-2xl font-bold text-blue-600 mt-1">{{ stats.open || 0 }}</p>
          </div>
          <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-envelope-open text-blue-600"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs text-gray-500 uppercase">Em Progresso</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ stats.in_progress || 0 }}</p>
          </div>
          <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-spinner text-indigo-600"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs text-gray-500 uppercase">Resolvidos</p>
            <p class="text-2xl font-bold text-green-600 mt-1">{{ stats.resolved || 0 }}</p>
          </div>
          <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-check-circle text-green-600"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs text-gray-500 uppercase">Fechados</p>
            <p class="text-2xl font-bold text-gray-600 mt-1">{{ stats.closed || 0 }}</p>
          </div>
          <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-times-circle text-gray-600"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Search and Filters -->
    <div class="mb-6">
      <div class="relative mb-4">
        <input
          v-model="search"
          type="text"
          placeholder="Buscar tickets por assunto ou descrição..."
          class="w-full pl-10 pr-4 py-3 rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 bg-white shadow-sm"
          @keyup.enter="handleSearch"
        />
        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
      </div>

      <!-- Quick Filters -->
      <div class="flex flex-wrap gap-2">
        <button
          @click="setFilter('status', '')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="!ticketFilters.status ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          Todos
        </button>
        <button
          @click="setFilter('status', 'open')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.status === 'open' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-envelope-open mr-1"></i> Abertos
        </button>
        <button
          @click="setFilter('status', 'in_progress')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.status === 'in_progress' ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-spinner mr-1"></i> Em Progresso
        </button>
        <button
          @click="setFilter('status', 'resolved')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.status === 'resolved' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-check-circle mr-1"></i> Resolvidos
        </button>
        <button
          @click="setFilter('status', 'closed')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.status === 'closed' ? 'bg-gray-100 text-gray-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-times-circle mr-1"></i> Fechados
        </button>
        
        <div class="border-l border-gray-300 mx-2"></div>

        <button
          @click="setFilter('priority', 'urgent')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.priority === 'urgent' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-exclamation-triangle mr-1"></i> Urgente
        </button>
        <button
          @click="setFilter('priority', 'high')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.priority === 'high' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-arrow-up mr-1"></i> Alta
        </button>

        <button
          v-if="search || ticketFilters.status || ticketFilters.priority"
          @click="resetFilters(); search = ''"
          class="px-3 py-2 rounded-full text-sm font-medium bg-red-100 text-red-700 hover:bg-red-200 transition-colors ml-2"
        >
          <i class="fas fa-times mr-1"></i> Limpar
        </button>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="tickets.data.length === 0" class="text-center py-16">
      <div class="w-24 h-24 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-headset text-4xl text-indigo-600"></i>
      </div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhum ticket encontrado</h3>
      <p class="text-gray-600 mb-6">
        {{ search || ticketFilters.status || ticketFilters.priority ? 'Tente ajustar os filtros de busca' : 'Crie seu primeiro ticket de suporte' }}
      </p>
      <Link
        v-if="!search && !ticketFilters.status && !ticketFilters.priority"
        :href="route('support.create')"
        class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700 transition-colors"
      >
        <i class="fas fa-plus mr-2"></i>
        Criar Primeiro Ticket
      </Link>
    </div>

    <!-- Tickets List -->
    <div v-else class="space-y-4">
      <TicketCard
        v-for="ticket in tickets.data"
        :key="ticket.id"
        :ticket="ticket"
        route-name="support.show"
      />

      <!-- Pagination -->
      <div v-if="tickets.links && tickets.links.length > 3" class="flex justify-center mt-6">
        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
          <Link
            v-for="link in tickets.links"
            :key="link.label"
            :href="link.url"
            :class="[
              'relative inline-flex items-center px-4 py-2 border text-sm font-medium',
              link.active
                ? 'z-10 bg-indigo-50 border-indigo-500 text-indigo-600'
                : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50',
              link.url === null ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'
            ]"
            v-html="link.label"
            preserve-scroll
          />
        </nav>
      </div>
    </div>
  </DesktopLayout>
</template>
