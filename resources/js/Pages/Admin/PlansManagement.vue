<template>
  <DesktopLayout title="Gerenciar Planos SAAS">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Gerenciar Planos SAAS</h1>
        <p class="text-gray-600 mt-1">Crie e gerencie os planos de assinatura do sistema</p>
      </div>
      <Link
        :href="route('admin.plans.create')"
        class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 focus:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150"
      >
        <i class="fas fa-plus mr-2"></i>
        Novo Plano
      </Link>
    </div>

    <!-- Assinatura Atual -->
    <div v-if="currentSubscription" class="bg-gradient-to-r from-emerald-500 to-blue-600 rounded-lg shadow-lg p-6 mb-8 text-white">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-xl font-bold">Plano Atual: {{ currentSubscription.plan?.name }}</h2>
          <p class="text-emerald-100 mt-1">{{ currentSubscription.plan?.description }}</p>
          
          <div class="flex items-center space-x-6 mt-4">
            <div>
              <p class="text-sm text-emerald-100">Status</p>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                    :class="getStatusBadgeClass(currentSubscription.status)">
                {{ currentSubscription.status_text }}
              </span>
            </div>
            
            <div>
              <p class="text-sm text-emerald-100">Vencimento</p>
              <p class="font-semibold">{{ formatDate(currentSubscription.ends_at) }}</p>
            </div>
            
            <div>
              <p class="text-sm text-emerald-100">Dias Restantes</p>
              <p class="font-semibold">{{ currentSubscription.days_remaining || 0 }} dias</p>
            </div>
          </div>
        </div>
        
        <div class="text-right">
          <p class="text-2xl font-bold">{{ currentSubscription.plan?.formatted_price || 'R$ 0,00' }}</p>
          <p class="text-sm text-emerald-100">{{ currentSubscription.plan?.billing_period_text || 'Mensal' }}</p>
        </div>
      </div>
    </div>

    <!-- Tabela de Planos -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-medium text-gray-900">Todos os Planos</h3>
      </div>
      
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Plano
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Preço
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Período
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Limites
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
            <tr v-for="plan in plans" :key="plan.id" class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div>
                  <div class="text-sm font-medium text-gray-900">{{ plan.name }}</div>
                  <div class="text-sm text-gray-500">{{ plan.description }}</div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ plan.formatted_price }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">{{ plan.billing_period_text }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm text-gray-900">
                  <div>Usuários: {{ plan.max_users || 'Ilimitado' }}</div>
                  <div>Clientes: {{ plan.max_customers || 'Ilimitado' }}</div>
                  <div>Produtos: {{ plan.max_products || 'Ilimitado' }}</div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                      :class="plan.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                  {{ plan.status === 'active' ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                <Link
                  :href="route('admin.plans.edit', plan.id)"
                  class="text-blue-600 hover:text-blue-900"
                  title="Editar"
                >
                  <i class="fas fa-edit"></i>
                </Link>
                <button
                  @click="toggleStatus(plan)"
                  class="text-yellow-600 hover:text-yellow-900"
                  :title="plan.status === 'active' ? 'Desativar' : 'Ativar'"
                >
                  <i :class="plan.status === 'active' ? 'fas fa-toggle-on' : 'fas fa-toggle-off'"></i>
                </button>
                <button
                  @click="confirmDelete(plan)"
                  class="text-red-600 hover:text-red-900"
                  title="Excluir"
                >
                  <i class="fas fa-trash"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div v-if="showDeleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
          <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
            <i class="fas fa-exclamation-triangle text-red-600"></i>
          </div>
          <h3 class="text-lg font-medium text-gray-900 mt-2">Confirmar Exclusão</h3>
          <div class="mt-2 px-7 py-3">
            <p class="text-sm text-gray-500">
              Tem certeza que deseja excluir o plano "{{ planToDelete?.name }}"?
              Esta ação não pode ser desfeita.
            </p>
          </div>
          <div class="items-center px-4 py-3">
            <button
              @click="showDeleteModal = false"
              class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-24 mr-2 hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-300"
            >
              Cancelar
            </button>
            <button
              @click="deletePlan"
              class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md w-24 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-300"
            >
              Excluir
            </button>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'

const props = defineProps({
  plans: Array,
  currentSubscription: Object
})

const showDeleteModal = ref(false)
const planToDelete = ref(null)

const getStatusBadgeClass = (status) => {
  switch (status) {
    case 'active':
      return 'bg-green-100 text-green-800'
    case 'trial':
      return 'bg-blue-100 text-blue-800'
    case 'suspended':
      return 'bg-yellow-100 text-yellow-800'
    case 'cancelled':
      return 'bg-red-100 text-red-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}

const formatDate = (date) => {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
}

const toggleStatus = (plan) => {
  router.post(route('admin.plans.toggle-status', plan.id), {}, {
    preserveScroll: true,
    onSuccess: () => {
      // Atualizar o status localmente
      plan.status = plan.status === 'active' ? 'inactive' : 'active'
    }
  })
}

const confirmDelete = (plan) => {
  planToDelete.value = plan
  showDeleteModal.value = true
}

const deletePlan = () => {
  if (planToDelete.value) {
    router.delete(route('admin.plans.destroy', planToDelete.value.id), {
      onSuccess: () => {
        showDeleteModal.value = false
        planToDelete.value = null
      }
    })
  }
}
</script>