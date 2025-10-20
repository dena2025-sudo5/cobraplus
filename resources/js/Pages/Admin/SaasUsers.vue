<template>
  <DesktopLayout title="Usuários SaaS">
    <div class="p-6">
      <!-- Header -->
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Usuários SaaS (Tenants)</h1>
        <p class="text-gray-600 mt-1">Gerencie todos os usuários proprietários de equipes no sistema</p>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center">
            <div class="p-2 bg-blue-100 rounded-lg">
              <i class="fas fa-building text-blue-600"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total de Tenants</p>
              <p class="text-2xl font-bold text-gray-900">{{ saasUsers.length }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center">
            <div class="p-2 bg-green-100 rounded-lg">
              <i class="fas fa-check-circle text-green-600"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Ativos</p>
              <p class="text-2xl font-bold text-gray-900">{{ activeUsers }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center">
            <div class="p-2 bg-red-100 rounded-lg">
              <i class="fas fa-times-circle text-red-600"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Inativos</p>
              <p class="text-2xl font-bold text-gray-900">{{ inactiveUsers }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Users Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">Lista de Usuários SaaS</h2>
        </div>
        
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Usuário
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Equipes
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Plano
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Criado em
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Ações
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="user in saasUsers" :key="user.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <div class="h-10 w-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-medium">
                        {{ getUserInitials(user.name) }}
                      </div>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">{{ user.name }}</div>
                      <div class="text-sm text-gray-500">{{ user.email }}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ user.teams?.length || 0 }} equipe(s)
                  </div>
                  <div class="text-sm text-gray-500">
                    {{ getTotalTeamMembers(user) }} membro(s) total
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div v-if="getUserPlan(user)" class="text-sm text-gray-900">
                    {{ getUserPlan(user).name }}
                  </div>
                  <div v-else class="text-sm text-gray-500">
                    Sem plano
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span v-if="user.email_verified_at" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    <i class="fas fa-check-circle mr-1"></i>
                    Ativo
                  </span>
                  <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                    <i class="fas fa-times-circle mr-1"></i>
                    Inativo
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ formatDate(user.created_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex items-center justify-end space-x-2">
                    <Link 
                      :href="route('admin.saas-users.show', user.id)"
                      class="text-blue-600 hover:text-blue-900 p-2 rounded-lg hover:bg-blue-50"
                      title="Ver detalhes"
                    >
                      <i class="fas fa-eye"></i>
                    </Link>
                    
                    <button
                      @click="toggleUserStatus(user)"
                      :class="[
                        'p-2 rounded-lg',
                        user.email_verified_at 
                          ? 'text-red-600 hover:text-red-900 hover:bg-red-50' 
                          : 'text-green-600 hover:text-green-900 hover:bg-green-50'
                      ]"
                      :title="user.email_verified_at ? 'Desativar usuário' : 'Ativar usuário'"
                    >
                      <i :class="user.email_verified_at ? 'fas fa-ban' : 'fas fa-check'"></i>
                    </button>
                    
                    <button
                      @click="confirmDelete(user)"
                      class="text-red-600 hover:text-red-900 p-2 rounded-lg hover:bg-red-50"
                      title="Excluir usuário"
                      :disabled="user.teams?.length > 0"
                      :class="{ 'opacity-50 cursor-not-allowed': user.teams?.length > 0 }"
                    >
                      <i class="fas fa-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          
          <div v-if="saasUsers.length === 0" class="text-center py-12">
            <i class="fas fa-building text-gray-400 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhum usuário SaaS encontrado</h3>
            <p class="text-gray-500">Não há usuários proprietários de equipes no sistema.</p>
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
              Tem certeza que deseja excluir o usuário <strong>{{ userToDelete?.name }}</strong>?
              Esta ação não pode ser desfeita.
            </p>
          </div>
          <div class="flex justify-center space-x-4 mt-4">
            <button
              @click="showDeleteModal = false"
              class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400"
            >
              Cancelar
            </button>
            <button
              @click="deleteUser"
              class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700"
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
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'

const props = defineProps({
  saasUsers: {
    type: Array,
    default: () => []
  }
})

const showDeleteModal = ref(false)
const userToDelete = ref(null)

const activeUsers = computed(() => {
  return props.saasUsers.filter(user => user.email_verified_at).length
})

const inactiveUsers = computed(() => {
  return props.saasUsers.filter(user => !user.email_verified_at).length
})

const getUserInitials = (name) => {
  return name.split(' ').map(n => n[0]).join('').toUpperCase()
}

const getTotalTeamMembers = (user) => {
  if (!user.teams) return 0
  return user.teams.reduce((total, team) => total + (team.users_count || 0), 0)
}

const getUserPlan = (user) => {
  if (user.team_subscriptions && user.team_subscriptions.length > 0) {
    // Buscar assinatura ativa primeiro
    const activeSubscription = user.team_subscriptions.find(sub => sub.status === 'active')
    if (activeSubscription && activeSubscription.plan) {
      return activeSubscription.plan
    }
    // Fallback para primeira assinatura se não houver ativa
    return user.team_subscriptions[0].plan
  }
  return null
}

const formatDate = (dateString) => {
  if (!dateString) return '—'
  return formatDateOnlyBR(dateString)
}

const toggleUserStatus = (user) => {
  router.post(route('admin.saas-users.toggle-status', user.id), {}, {
    preserveScroll: true,
    onSuccess: () => {
      // A página será recarregada automaticamente
    }
  })
}

const confirmDelete = (user) => {
  if (user.teams?.length > 0) {
    alert('Não é possível excluir um usuário que possui equipes ativas.')
    return
  }
  
  userToDelete.value = user
  showDeleteModal.value = true
}

const deleteUser = () => {
  if (userToDelete.value) {
    router.delete(route('admin.saas-users.delete', userToDelete.value.id), {
      onSuccess: () => {
        showDeleteModal.value = false
        userToDelete.value = null
      }
    })
  }
}
</script>