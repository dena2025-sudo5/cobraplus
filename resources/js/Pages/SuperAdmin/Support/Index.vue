<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TicketCard from '@/Components/Support/TicketCard.vue';
import { useTicketFilters } from '@/Composables/useTicketFilters.js';

const props = defineProps({
  tickets: Object,
  teams: Array,
  admins: Array,
  filters: Object
});

const { filters: ticketFilters, setFilter, resetFilters } = useTicketFilters(props.filters);
const search = ref(props.filters.search || '');

const handleSearch = () => {
  setFilter('search', search.value);
};
</script>

<template>
  <DesktopLayout title="Todos os Tickets - Suporte">
    <Head title="Todos os Tickets - Suporte" />

    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Gerenciar Tickets</h1>
      <p class="text-sm text-gray-600 mt-1">{{ tickets.total }} tickets no sistema</p>
    </div>

    <!-- Search and Filters -->
    <div class="mb-6 space-y-4">
      <!-- Search Bar -->
      <div class="relative">
        <input
          v-model="search"
          type="text"
          placeholder="Buscar por assunto, descrição ou tenant..."
          class="w-full pl-10 pr-4 py-3 rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 bg-white shadow-sm"
          @keyup.enter="handleSearch"
        />
        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
      </div>

      <!-- Advanced Filters -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- Team Filter -->
        <select
          v-model="ticketFilters.team_id"
          @change="setFilter('team_id', ticketFilters.team_id)"
          class="rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
        >
          <option value="">Todos os Tenants</option>
          <option v-for="team in teams" :key="team.id" :value="team.id">
            {{ team.name }}
          </option>
        </select>

        <!-- Status Filter -->
        <select
          v-model="ticketFilters.status"
          @change="setFilter('status', ticketFilters.status)"
          class="rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
        >
          <option value="">Todos os Status</option>
          <option value="open">Aberto</option>
          <option value="in_progress">Em Progresso</option>
          <option value="waiting_customer">Aguardando Cliente</option>
          <option value="resolved">Resolvido</option>
          <option value="closed">Fechado</option>
        </select>

        <!-- Priority Filter -->
        <select
          v-model="ticketFilters.priority"
          @change="setFilter('priority', ticketFilters.priority)"
          class="rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
        >
          <option value="">Todas as Prioridades</option>
          <option value="low">Baixa</option>
          <option value="medium">Média</option>
          <option value="high">Alta</option>
          <option value="urgent">Urgente</option>
        </select>

        <!-- Assignment Filter -->
        <select
          v-model="ticketFilters.assigned"
          @change="setFilter('assigned', ticketFilters.assigned)"
          class="rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
        >
          <option value="">Todos os Tickets</option>
          <option value="me">Atribuídos a Mim</option>
          <option value="unassigned">Não Atribuídos</option>
        </select>
      </div>

      <!-- Quick Filters -->
      <div class="flex flex-wrap gap-2">
        <button
          @click="resetFilters(); search = ''"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="!ticketFilters.status && !ticketFilters.priority && !ticketFilters.team_id && !ticketFilters.assigned ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          Todos
        </button>
        <button
          @click="setFilter('priority', 'urgent')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.priority === 'urgent' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-exclamation-triangle mr-1"></i> Urgente
        </button>
        <button
          @click="setFilter('assigned', 'unassigned')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.assigned === 'unassigned' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-user-slash mr-1"></i> Não Atribuídos
        </button>
        <button
          @click="setFilter('status', 'open')"
          class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
          :class="ticketFilters.status === 'open' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          <i class="fas fa-envelope-open mr-1"></i> Abertos
        </button>
        
        <button
          v-if="search || ticketFilters.status || ticketFilters.priority || ticketFilters.team_id || ticketFilters.assigned"
          @click="resetFilters(); search = ''"
          class="px-3 py-2 rounded-full text-sm font-medium bg-red-100 text-red-700 hover:bg-red-200 transition-colors ml-2"
        >
          <i class="fas fa-times mr-1"></i> Limpar Filtros
        </button>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="tickets.data.length === 0" class="text-center py-16">
      <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-inbox text-4xl text-gray-400"></i>
      </div>
      <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhum ticket encontrado</h3>
      <p class="text-gray-600">Tente ajustar os filtros de busca</p>
    </div>

    <!-- Tickets List -->
    <div v-else class="space-y-4">
      <TicketCard
        v-for="ticket in tickets.data"
        :key="ticket.id"
        :ticket="ticket"
        :show-team="true"
        route-name="super-admin.support.show"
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
