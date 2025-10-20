<script setup>
import { Head } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TicketCard from '@/Components/Support/TicketCard.vue';

defineProps({
  stats: Object,
  recentTickets: Array,
  urgentTickets: Array,
  unassignedTickets: Array
});
</script>

<template>
  <DesktopLayout title="Dashboard - Suporte">
    <Head title="Dashboard - Suporte" />

    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Dashboard de Suporte</h1>
      <p class="text-sm text-gray-600 mt-1">Visão geral de todos os tickets do sistema</p>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs text-gray-500 uppercase">Total</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ stats.total || 0 }}</p>
          </div>
          <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-ticket-alt text-gray-600"></i>
          </div>
        </div>
      </div>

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
            <p class="text-xs text-gray-500 uppercase">Urgentes</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ urgentTickets.length }}</p>
          </div>
          <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-exclamation-triangle text-red-600"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Access Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
      <!-- Urgent Tickets -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
            Tickets Urgentes
          </h2>
          <Link
            :href="route('super-admin.support.index', { priority: 'urgent' })"
            class="text-sm text-indigo-600 hover:text-indigo-800"
          >
            Ver todos →
          </Link>
        </div>

        <div v-if="urgentTickets.length === 0" class="text-center py-8 text-gray-500">
          <i class="fas fa-check-circle text-4xl mb-2 opacity-50"></i>
          <p class="text-sm">Nenhum ticket urgente</p>
        </div>

        <div v-else class="space-y-3">
          <TicketCard
            v-for="ticket in urgentTickets.slice(0, 5)"
            :key="ticket.id"
            :ticket="ticket"
            :show-team="true"
            route-name="super-admin.support.show"
          />
        </div>
      </div>

      <!-- Unassigned Tickets -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold text-gray-900">
            <i class="fas fa-user-slash text-yellow-500 mr-2"></i>
            Tickets Não Atribuídos
          </h2>
          <Link
            :href="route('super-admin.support.index', { assigned: 'unassigned' })"
            class="text-sm text-indigo-600 hover:text-indigo-800"
          >
            Ver todos →
          </Link>
        </div>

        <div v-if="unassignedTickets.length === 0" class="text-center py-8 text-gray-500">
          <i class="fas fa-user-check text-4xl mb-2 opacity-50"></i>
          <p class="text-sm">Todos os tickets estão atribuídos</p>
        </div>

        <div v-else class="space-y-3">
          <TicketCard
            v-for="ticket in unassignedTickets.slice(0, 5)"
            :key="ticket.id"
            :ticket="ticket"
            :show-team="true"
            route-name="super-admin.support.show"
          />
        </div>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">
          <i class="fas fa-clock text-gray-500 mr-2"></i>
          Atividade Recente
        </h2>
        <Link
          :href="route('super-admin.support.index')"
          class="text-sm text-indigo-600 hover:text-indigo-800"
        >
          Ver todos →
        </Link>
      </div>

      <div class="space-y-3">
        <TicketCard
          v-for="ticket in recentTickets.slice(0, 10)"
          :key="ticket.id"
          :ticket="ticket"
          :show-team="true"
          route-name="super-admin.support.show"
        />
      </div>
    </div>
  </DesktopLayout>
</template>
