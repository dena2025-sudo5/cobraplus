<template>
  <DesktopLayout title="Usuários">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <p class="text-gray-600 mt-1">Gerencie os usuários da sua equipe</p>
      </div>
      
      <button @click="createUser" 
              class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:border-emerald-900 focus:ring ring-emerald-300 transition ease-in-out duration-150">
        <i class="fas fa-plus mr-2"></i>
        Novo Usuário
      </button>
    </div>

    <!-- Cards de Estatísticas -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-users text-2xl text-blue-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Total</p>
            <p class="text-2xl font-bold text-gray-900">{{ users?.length || 0 }}</p>
          </div>
        </div>
      </div>
      
      <div v-if="isSuperAdmin" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-building text-2xl text-indigo-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Tenants</p>
            <p class="text-2xl font-bold text-gray-900">{{ availableTeams.length }}</p>
          </div>
        </div>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-user-check text-2xl text-green-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Ativos</p>
            <p class="text-2xl font-bold text-gray-900">{{ activeUsersCount }}</p>
          </div>
        </div>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-user-times text-2xl text-red-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Inativos</p>
            <p class="text-2xl font-bold text-gray-900">{{ inactiveUsersCount }}</p>
          </div>
        </div>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-crown text-2xl text-purple-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Admins</p>
            <p class="text-2xl font-bold text-gray-900">{{ adminUsersCount }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex flex-col md:flex-row gap-4">
          <div class="relative">
            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            <input v-model="searchTerm" 
                   type="text" 
                   placeholder="Buscar usuários..."
                   class="pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
          </div>
          
          <select v-model="statusFilter" 
                  class="border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            <option value="">Todos os status</option>
            <option value="active">Ativos</option>
            <option value="inactive">Inativos</option>
          </select>
          
          <select v-model="roleFilter" 
                  class="border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            <option value="">Todas as funções</option>
            <option v-for="role in roles" :key="role.id" :value="role.id">
              {{ role.name }}
            </option>
          </select>
          
          <select v-if="isSuperAdmin" v-model="teamFilter" 
                  class="border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            <option value="">Todos os tenants</option>
            <option v-for="team in availableTeams" :key="team.id" :value="team.id">
              {{ team.name }}
            </option>
          </select>
        </div>
        
        <div class="text-sm text-gray-600">
          {{ filteredUsers.length }} de {{ users?.length || 0 }} usuários
        </div>
      </div>
    </div>

    <!-- Lista de Usuários -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Usuário
              </th>
              <th v-if="isSuperAdmin" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                Tenant/Equipe
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                Função
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                Status
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                Verificação
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                Criado em
              </th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                Ações
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="user in paginatedUsers" :key="user.id" class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                    <span class="text-white font-bold text-sm">{{ getUserInitials(user.name) }}</span>
                  </div>
                  <div class="ml-4">
                    <div class="text-sm font-medium text-gray-900">{{ user.name }}</div>
                    <div class="text-sm text-gray-500">{{ user.email }}</div>
                  </div>
                </div>
                <!-- Mobile details card -->
                <div class="md:hidden mt-3 space-y-2">
                  <div class="flex items-center flex-wrap gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                          :class="getRoleColor(user.roles?.[0]?.name)">
                      <i class="fas fa-id-badge mr-1"></i>
                      {{ user.roles?.[0]?.name || 'Sem função' }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                          :class="getStatusColor(getUserStatus(user))">
                      <i :class="getStatusIcon(getUserStatus(user))" class="mr-1"></i>
                      {{ getStatusText(getUserStatus(user)) }}
                    </span>
                  </div>
                  <div class="flex items-center flex-wrap gap-2">
                    <span :title="user.email_verified_at ? `Email verificado em ${formatDate(user.email_verified_at)}` : 'Email não verificado'"
                          class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                          :class="user.email_verified_at ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                      <i :class="user.email_verified_at ? 'fas fa-envelope-circle-check' : 'fas fa-envelope'" class="mr-1"></i>
                      Email
                    </span>
                    <span :title="user.whatsapp_verified_at ? `WhatsApp verificado em ${formatDate(user.whatsapp_verified_at)}` : 'WhatsApp não verificado'"
                          class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                          :class="user.whatsapp_verified_at ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                      <i :class="'fab fa-whatsapp'" class="mr-1"></i>
                      WhatsApp
                    </span>
                    <span :title="`Status: ${getVerificationStatusText(user.verification_status)}`"
                          class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit"
                          :class="getVerificationStatusColor(user.verification_status)">
                      <i :class="getVerificationStatusIcon(user.verification_status)" class="mr-1"></i>
                      {{ getVerificationStatusText(user.verification_status) }}
                    </span>
                  </div>
                  <div class="text-xs text-gray-500">
                    Criado em: {{ formatDate(user.created_at) }}
                  </div>
                </div>
              </td>
              
              <td v-if="isSuperAdmin" class="px-6 py-4 whitespace-nowrap hidden md:table-cell">
                <div class="text-sm text-gray-900">
                  <i class="fas fa-building mr-2 text-gray-400"></i>
                  {{ user.teams?.[0]?.name || 'Sem equipe' }}
                </div>
                <div class="text-xs text-gray-500">
                  ID: {{ user.teams?.[0]?.id || 'N/A' }}
                </div>
              </td>
              
              <td class="px-6 py-4 whitespace-nowrap hidden md:table-cell">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                      :class="getRoleColor(user.roles?.[0]?.name)">
                  {{ user.roles?.[0]?.name || 'Sem função' }}
                </span>
              </td>
              
              <td class="px-6 py-4 whitespace-nowrap hidden md:table-cell">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                      :class="getStatusColor(getUserStatus(user))">
                  <i :class="getStatusIcon(getUserStatus(user))" class="mr-1"></i>
                  {{ getStatusText(getUserStatus(user)) }}
                </span>
              </td>
              
              <td class="px-6 py-4 whitespace-nowrap hidden md:table-cell">
                <div class="flex flex-col space-y-1">
                  <div class="flex items-center space-x-2">
                    <span :title="user.email_verified_at ? `Email verificado em ${formatDate(user.email_verified_at)}` : 'Email não verificado'"
                          class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                          :class="user.email_verified_at ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                      <i :class="user.email_verified_at ? 'fas fa-envelope-circle-check' : 'fas fa-envelope'" class="mr-1"></i>
                      Email
                    </span>
                    
                    <span :title="user.whatsapp_verified_at ? `WhatsApp verificado em ${formatDate(user.whatsapp_verified_at)}` : 'WhatsApp não verificado'"
                          class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                          :class="user.whatsapp_verified_at ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                      <i :class="user.whatsapp_verified_at ? 'fab fa-whatsapp' : 'fab fa-whatsapp'" class="mr-1"></i>
                      WhatsApp
                    </span>
                  </div>
                  
                  <span :title="`Status: ${getVerificationStatusText(user.verification_status)}`"
                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium w-fit"
                        :class="getVerificationStatusColor(user.verification_status)">
                    <i :class="getVerificationStatusIcon(user.verification_status)" class="mr-1"></i>
                    {{ getVerificationStatusText(user.verification_status) }}
                  </span>
                </div>
              </td>
              
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">
                {{ formatDate(user.created_at) }}
              </td>
              
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex items-center justify-end space-x-2">
                  <button @click="editUser(user)" 
                          class="text-emerald-600 hover:text-emerald-900 p-1"
                          title="Editar usuário">
                    <i class="fas fa-edit"></i>
                  </button>
                  
                  <button v-if="user.id !== currentUserId && !isFullyVerified(user)"
                          @click="confirmVerifyUser(user)"
                          :disabled="verifyingUserId === user.id"
                          class="text-blue-600 hover:text-blue-900 p-1 disabled:opacity-50 disabled:cursor-not-allowed"
                          :title="verifyingUserId === user.id ? 'Verificando...' : 'Verificar usuário manualmente'">
                    <i :class="verifyingUserId === user.id ? 'fas fa-spinner fa-spin' : 'fas fa-user-check'"></i>
                  </button>
                  
                  <button v-if="user.id !== currentUserId" 
                          @click="toggleUserStatus(user)" 
                          :class="getUserStatus(user) === 'active' ? 'text-red-600 hover:text-red-900' : 'text-green-600 hover:text-green-900'"
                          class="p-1"
                          :title="getUserStatus(user) === 'active' ? 'Desativar usuário' : 'Ativar usuário'">
                    <i :class="getUserStatus(user) === 'active' ? 'fas fa-user-slash' : 'fas fa-user-check'"></i>
                  </button>
                  
                  <span v-else class="text-gray-400 p-1">
                    <i class="fas fa-user-shield" title="Seu usuário"></i>
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Paginação -->
      <div v-if="totalPages > 1" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
        <div class="flex items-center justify-between">
          <div class="flex-1 flex justify-between sm:hidden">
            <button @click="previousPage" 
                    :disabled="currentPage === 1"
                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50">
              Anterior
            </button>
            <button @click="nextPage" 
                    :disabled="currentPage === totalPages"
                    class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50">
              Próximo
            </button>
          </div>
          
          <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
              <p class="text-sm text-gray-700">
                Mostrando {{ (currentPage - 1) * itemsPerPage + 1 }} a {{ Math.min(currentPage * itemsPerPage, filteredUsers.length) }} de {{ filteredUsers.length }} resultados
              </p>
            </div>
            <div>
              <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                <button @click="previousPage" 
                        :disabled="currentPage === 1"
                        class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50">
                  <i class="fas fa-chevron-left"></i>
                </button>
                
                <button v-for="page in visiblePages" :key="page"
                        @click="goToPage(page)"
                        :class="[
                          'relative inline-flex items-center px-4 py-2 border text-sm font-medium',
                          page === currentPage 
                            ? 'z-10 bg-emerald-50 border-emerald-500 text-emerald-600' 
                            : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'
                        ]">
                  {{ page }}
                </button>
                
                <button @click="nextPage" 
                        :disabled="currentPage === totalPages"
                        class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50">
                  <i class="fas fa-chevron-right"></i>
                </button>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Toast local removido: usar ToastContainer global no layout -->
  </DesktopLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';

// Props
const props = defineProps({
  users: {
    type: Array,
    default: () => []
  },
  roles: {
    type: Array,
    default: () => []
  },
  isSuperAdmin: {
    type: Boolean,
    default: false
  }
});

// Composables
const page = usePage();

// Reactive refs
const searchTerm = ref('');
const statusFilter = ref('');
const roleFilter = ref('');
const teamFilter = ref('');
const currentPage = ref(1);
const itemsPerPage = ref(10);
const verifyingUserId = ref(null);
import { useToast } from '@/Composables/useToast';
const { addToast } = useToast();

// Computed
const currentUserId = computed(() => page.props.auth.user.id);

const activeUsersCount = computed(() => {
  return props.users.filter(user => getUserStatus(user) === 'active').length;
});

const inactiveUsersCount = computed(() => {
  return props.users.filter(user => getUserStatus(user) === 'inactive').length;
});

const adminUsersCount = computed(() => {
  return props.users.filter(user => user.roles?.[0]?.name === 'Admin').length;
});

const availableTeams = computed(() => {
  const teams = [];
  const teamIds = new Set();
  
  props.users.forEach(user => {
    if (user.teams && user.teams.length > 0) {
      user.teams.forEach(team => {
        if (!teamIds.has(team.id)) {
          teamIds.add(team.id);
          teams.push(team);
        }
      });
    }
  });
  
  return teams.sort((a, b) => a.name.localeCompare(b.name));
});

const filteredUsers = computed(() => {
  let filtered = props.users || [];
  
  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase();
    filtered = filtered.filter(user => 
      user.name.toLowerCase().includes(term) || 
      user.email.toLowerCase().includes(term)
    );
  }
  
  if (statusFilter.value) {
    filtered = filtered.filter(user => getUserStatus(user) === statusFilter.value);
  }
  
  if (roleFilter.value) {
    filtered = filtered.filter(user => user.roles?.[0]?.id == roleFilter.value);
  }
  
  if (teamFilter.value) {
    filtered = filtered.filter(user => 
      user.teams && user.teams.some(team => team.id == teamFilter.value)
    );
  }
  
  return filtered;
});

const totalPages = computed(() => {
  return Math.ceil(filteredUsers.value.length / itemsPerPage.value);
});

const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value;
  const end = start + itemsPerPage.value;
  return filteredUsers.value.slice(start, end);
});

const visiblePages = computed(() => {
  const current = currentPage.value;
  const total = totalPages.value;
  const delta = 2;
  
  let start = Math.max(1, current - delta);
  let end = Math.min(total, current + delta);
  
  if (end - start < 2 * delta) {
    if (start === 1) {
      end = Math.min(total, start + 2 * delta);
    } else {
      start = Math.max(1, end - 2 * delta);
    }
  }
  
  const pages = [];
  for (let i = start; i <= end; i++) {
    pages.push(i);
  }
  return pages;
});

// Methods
const showToast = (message, type = 'success') => {
  addToast(message, type);
};

const getUserStatus = (user) => {
  return user.email_verified_at ? 'active' : 'inactive';
};

const getUserInitials = (name) => {
  return name.split(' ').map(n => n[0]).join('').toUpperCase();
};

const getRoleColor = (roleName) => {
  const colors = {
    'Admin': 'bg-red-100 text-red-800',
    'Gerente': 'bg-blue-100 text-blue-800',
    'Vendedor': 'bg-green-100 text-green-800',
    'Operador': 'bg-gray-100 text-gray-800',
  };
  return colors[roleName] || 'bg-gray-100 text-gray-800';
};

const getStatusColor = (status) => {
  return status === 'active' 
    ? 'bg-green-100 text-green-800' 
    : 'bg-red-100 text-red-800';
};

const getStatusIcon = (status) => {
  return status === 'active' ? 'fas fa-check-circle' : 'fas fa-times-circle';
};

const getStatusText = (status) => {
  return status === 'active' ? 'Ativo' : 'Inativo';
};

const formatDate = (date) => {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
};

const createUser = () => {
  router.get('/admin/users/create');
};

const editUser = (user) => {
  router.get(`/admin/users/${user.id}/edit`);
};

const toggleUserStatus = async (user) => {
  try {
    const response = await fetch(`/admin/users/${user.id}/toggle-status`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      // Atualizar status do usuário localmente
      user.email_verified_at = result.status === 'active' ? new Date().toISOString() : null;
      showToast(result.message, 'success');
    } else {
      showToast(result.message, 'error');
    }
  } catch (error) {
    showToast('Erro ao alterar status do usuário', 'error');
  }
};

const goToPage = (page) => {
  currentPage.value = page;
};

const previousPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--;
  }
};

const nextPage = () => {
  if (currentPage.value < totalPages.value) {
    currentPage.value++;
  }
};

// Verification helper functions
const getVerificationStatusColor = (status) => {
  const colors = {
    'verified': 'bg-green-100 text-green-800',
    'pending': 'bg-yellow-100 text-yellow-800',
    'unverified': 'bg-red-100 text-red-800',
  };
  return colors[status] || 'bg-gray-100 text-gray-800';
};

const getVerificationStatusIcon = (status) => {
  const icons = {
    'verified': 'fas fa-check-circle',
    'pending': 'fas fa-clock',
    'unverified': 'fas fa-times-circle',
  };
  return icons[status] || 'fas fa-question-circle';
};

const getVerificationStatusText = (status) => {
  const texts = {
    'verified': 'Verificado',
    'pending': 'Pendente',
    'unverified': 'Não Verificado',
  };
  return texts[status] || 'Desconhecido';
};

const isFullyVerified = (user) => {
  return user.verification_status === 'verified' && 
         user.email_verified_at && 
         user.whatsapp_verified_at;
};

const confirmVerifyUser = (user) => {
  if (confirm(`Deseja verificar manualmente o usuário "${user.name}"?\n\nIsso irá marcar o email e WhatsApp como verificados.`)) {
    verifyUser(user);
  }
};

const verifyUser = (user) => {
  verifyingUserId.value = user.id;
  
  router.post(`/admin/users/${user.id}/verify`, {}, {
    preserveScroll: true,
    onSuccess: (page) => {
      verifyingUserId.value = null;
      showToast('Usuário verificado com sucesso!', 'success');
    },
    onError: (errors) => {
      verifyingUserId.value = null;
      const errorMessage = errors.message || 'Erro ao verificar usuário';
      showToast(errorMessage, 'error');
    },
    onFinish: () => {
      verifyingUserId.value = null;
    }
  });
};

// Lifecycle
onMounted(() => {
  // Flash messages serão exibidas pelo toast global do layout
});
</script>