<template>
  <DesktopLayout title="Detalhes do Usuário SaaS">
    <div class="p-6">
      <!-- Header -->
      <div class="mb-6">
        <div class="flex items-center justify-between">
          <div>
            <Link 
              :href="route('admin.saas-users')"
              class="text-blue-600 hover:text-blue-800 mb-2 inline-flex items-center"
            >
              <i class="fas fa-arrow-left mr-2"></i>
              Voltar para Usuários SaaS
            </Link>
            <h1 class="text-2xl font-bold text-gray-900">{{ saasUser.name }}</h1>
            <p class="text-gray-600 mt-1">{{ saasUser.email }}</p>
          </div>
          <div class="flex items-center space-x-3">
            <span v-if="saasUser.status === 'active'" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
              <i class="fas fa-check-circle mr-2"></i>
              Ativo
            </span>
            <span v-else class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
              <i class="fas fa-times-circle mr-2"></i>
              Inativo
            </span>
          </div>
        </div>
      </div>

      <!-- User Info Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-lg">
              <i class="fas fa-user text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Usuário desde</p>
              <p class="text-lg font-bold text-gray-900">{{ formatDate(saasUser.created_at) }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-lg">
              <i class="fas fa-building text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Equipes Criadas</p>
              <p class="text-lg font-bold text-gray-900">{{ saasUser.teams?.length || 0 }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
          <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-lg">
              <i class="fas fa-users text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total de Membros</p>
              <p class="text-lg font-bold text-gray-900">{{ getTotalMembers() }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Subscription Info -->
      <div v-if="getCurrentSubscription()" class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">
          <i class="fas fa-credit-card mr-2"></i>
          Informações da Assinatura
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <p class="text-sm font-medium text-gray-600">Plano Atual</p>
            <p class="text-lg text-gray-900">{{ getCurrentSubscription().plan?.name || 'N/A' }}</p>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">Preço</p>
            <p class="text-lg text-gray-900">R$ {{ formatPrice(getCurrentSubscription().plan?.price) }}</p>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">Status</p>
            <span :class="getSubscriptionStatusClass(getCurrentSubscription().status)">
              {{ getSubscriptionStatusText(getCurrentSubscription().status) }}
            </span>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">Término da Assinatura</p>
            <p class="text-lg text-gray-900">{{ formatDate(getCurrentSubscription().ends_at) }}</p>
          </div>
        </div>
      </div>

      <!-- Teams Section -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">
            <i class="fas fa-building mr-2"></i>
            Equipes Gerenciadas
          </h2>
        </div>
        
        <div v-if="saasUser.teams && saasUser.teams.length > 0">
          <div class="divide-y divide-gray-200">
            <div v-for="team in saasUser.teams" :key="team.id" class="p-6">
              <div class="flex items-center justify-between">
                <div class="flex-1">
                  <h3 class="text-lg font-medium text-gray-900">{{ team.name }}</h3>
                  <p class="text-sm text-gray-500 mt-1">{{ team.users?.length || 0 }} membro(s)</p>
                  <p class="text-sm text-gray-500">Criada em {{ formatDate(team.created_at) }}</p>
                </div>
                <div class="ml-4">
                  <div v-if="getTeamSubscription(team)" class="text-right">
                    <p class="text-sm font-medium text-gray-900">
                      {{ getTeamSubscription(team).plan?.name || 'N/A' }}
                    </p>
                    <p class="text-sm text-gray-500">
                      R$ {{ formatPrice(getTeamSubscription(team).plan?.price) }}
                    </p>
                    <span :class="getSubscriptionStatusClass(getTeamSubscription(team).status)">
                      {{ getSubscriptionStatusText(getTeamSubscription(team).status) }}
                    </span>
                  </div>
                  <div v-else class="text-right">
                    <p class="text-sm text-gray-500">Sem assinatura</p>
                  </div>
                </div>
              </div>
              
              <!-- Team Members -->
              <div v-if="team.users && team.users.length > 0" class="mt-4">
                <h4 class="text-sm font-medium text-gray-700 mb-2">Membros da Equipe:</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                  <div v-for="user in team.users" :key="user.id" class="flex items-center p-3 bg-gray-50 rounded-lg">
                    <div class="flex-shrink-0 h-8 w-8">
                      <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center text-white text-sm font-medium">
                        {{ getUserInitials(user.name) }}
                      </div>
                    </div>
                    <div class="ml-3 min-w-0 flex-1">
                      <p class="text-sm font-medium text-gray-900 truncate">{{ user.name }}</p>
                      <p class="text-sm text-gray-500 truncate">{{ user.email }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div v-else class="text-center py-12">
          <i class="fas fa-building text-gray-400 text-4xl mb-4"></i>
          <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma equipe encontrada</h3>
          <p class="text-gray-500">Este usuário ainda não criou nenhuma equipe.</p>
        </div>
      </div>

      <!-- Actions -->
      <div class="mt-6 flex justify-end space-x-4">
        <button
          @click="toggleUserStatus"
          :class="[
            'px-4 py-2 rounded-md font-medium',
            saasUser.status === 'active' 
              ? 'bg-red-600 text-white hover:bg-red-700' 
              : 'bg-green-600 text-white hover:bg-green-700'
          ]"
        >
          <i :class="saasUser.status === 'active' ? 'fas fa-ban mr-2' : 'fas fa-check mr-2'"></i>
          {{ saasUser.status === 'active' ? 'Desativar Usuário' : 'Ativar Usuário' }}
        </button>
        
        <button
          @click="confirmDelete"
          class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 font-medium"
          :disabled="saasUser.teams?.length > 0"
          :class="{ 'opacity-50 cursor-not-allowed': saasUser.teams?.length > 0 }"
        >
          <i class="fas fa-trash mr-2"></i>
          Excluir Usuário
        </button>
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
              Tem certeza que deseja excluir o usuário <strong>{{ saasUser.name }}</strong>?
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
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'

const props = defineProps({
  saasUser: {
    type: Object,
    required: true
  }
})

const showDeleteModal = ref(false)

const getUserInitials = (name) => {
  return name.split(' ').map(n => n[0]).join('').toUpperCase()
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  
  // Se for data completa com timestamp (contém 'T'), usar formatDateTimeBR
  if (dateString.includes('T')) {
    return formatDateTimeBR(dateString, { showTime: false })
  }
  
  // Se for apenas data (YYYY-MM-DD), usar formatDateOnlyBR
  return formatDateOnlyBR(dateString)
}

const formatPrice = (price) => {
  if (!price || price === 0) return '0,00'
  return parseFloat(price).toLocaleString('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })
}

const getTotalMembers = () => {
  if (!props.saasUser.teams) return 0
  return props.saasUser.teams.reduce((total, team) => {
    return total + (team.users?.length || 0)
  }, 0)
}

const getCurrentSubscription = () => {
  if (props.saasUser.team_subscriptions && props.saasUser.team_subscriptions.length > 0) {
    return props.saasUser.team_subscriptions[0]
  }
  return null
}

const getTeamSubscription = (team) => {
  if (team.team_subscriptions && team.team_subscriptions.length > 0) {
    return team.team_subscriptions[0]
  }
  return null
}

const getSubscriptionStatusClass = (status) => {
  const classes = {
    'active': 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800',
    'trial': 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800',
    'inactive': 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800',
    'pending': 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800',
    'cancelled': 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800'
  }
  return classes[status] || classes['inactive']
}

const getSubscriptionStatusText = (status) => {
  const texts = {
    'active': 'Ativa',
    'trial': 'Trial',
    'inactive': 'Inativa',
    'pending': 'Pendente',
    'cancelled': 'Cancelada'
  }
  return texts[status] || 'Inativa'
}

const toggleUserStatus = () => {
  router.post(route('admin.saas-users.toggle-status', props.saasUser.id), {}, {
    preserveScroll: true,
    onSuccess: () => {
      // A página será recarregada automaticamente
    }
  })
}

const confirmDelete = () => {
  if (props.saasUser.teams?.length > 0) {
    alert('Não é possível excluir um usuário que possui equipes ativas.')
    return
  }
  
  showDeleteModal.value = true
}

const deleteUser = () => {
  router.delete(route('admin.saas-users.delete', props.saasUser.id), {
    onSuccess: () => {
      // Redirecionar para a lista após exclusão
    }
  })
}
</script>