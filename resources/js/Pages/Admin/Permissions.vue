<template>
  <DesktopLayout title="Permissões">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <p class="text-gray-600 mt-1">
          {{ isSuperAdmin ? 'Configure roles e permissões dos usuários' : 'Visualize as permissões dos usuários da sua equipe' }}
        </p>
      </div>
    </div>

    <!-- Cards de Estatísticas - Apenas para Super Admin -->
    <div v-if="isSuperAdmin" class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-users text-2xl text-blue-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Total de Usuários</p>
            <p class="text-2xl font-bold text-gray-900">{{ users?.length || 0 }}</p>
          </div>
        </div>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-shield-alt text-2xl text-green-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Roles Ativas</p>
            <p class="text-2xl font-bold text-gray-900">{{ roles?.length || 0 }}</p>
          </div>
        </div>
      </div>
      
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-key text-2xl text-purple-500"></i>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-500">Permissões</p>
            <p class="text-2xl font-bold text-gray-900">{{ totalPermissions }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Grid Principal -->
    <div class="grid grid-cols-1 gap-8" :class="isSuperAdmin ? 'lg:grid-cols-2' : 'max-w-4xl mx-auto'">
      
      <!-- Usuários e Roles -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-semibold text-gray-900">Usuários e Roles</h3>
          <p class="text-sm text-gray-600 mt-1">
            {{ isSuperAdmin ? 'Atribuir roles aos usuários' : 'Visualizar roles dos usuários da equipe' }}
          </p>
        </div>
        
        <div class="p-6">
          <div class="space-y-4">
            <div v-for="user in users" :key="user.id" class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
              <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                  <span class="text-white font-bold text-sm">{{ user.name?.charAt(0) || 'U' }}</span>
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ user.name }}</p>
                  <p class="text-sm text-gray-500">{{ user.email }}</p>
                </div>
              </div>
              
              <div class="flex items-center space-x-2">
                <!-- Para Super Admin: permite alterar roles -->
                <select 
                  v-if="isSuperAdmin"
                  :value="user.roles?.[0]?.id || ''" 
                  @change="updateUserRole(user.id, $event.target.value)"
                  class="border border-gray-300 rounded-md px-3 py-1 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                >
                  <option value="">Sem role</option>
                  <option v-for="role in roles" :key="role.id" :value="role.id" v-if="role.slug !== 'super-admin' || isSuperAdmin">
                    {{ role.name }}
                  </option>
                </select>
                
                <!-- Para Tenants: apenas visualização da role -->
                <div v-else class="flex items-center space-x-2">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                        :class="getRoleColor(user.roles?.[0]?.name || 'Sem role')">
                    {{ user.roles?.[0]?.name || 'Sem role' }}
                  </span>
                  <Link :href="`/admin/users/${user.id}/edit`" 
                        class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                    Editar
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Roles e Permissões - Apenas para Super Admin -->
      <div v-if="isSuperAdmin" class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-semibold text-gray-900">Roles e Permissões</h3>
          <p class="text-sm text-gray-600 mt-1">Visualizar permissões por role</p>
        </div>
        
        <div class="p-6">
          <div class="space-y-6">
            <div v-for="role in roles" :key="role.id" class="border border-gray-200 rounded-lg">
              <div class="p-4 bg-gray-50 border-b border-gray-200">
                <div class="flex items-center justify-between">
                  <div>
                    <h4 class="font-semibold text-gray-900">{{ role.name }}</h4>
                    <p class="text-sm text-gray-600">{{ role.users?.length || 0 }} usuários</p>
                  </div>
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                        :class="getRoleColor(role.name)">
                    {{ role.permissions?.length || 0 }} permissões
                  </span>
                </div>
              </div>
              
              <div class="p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <div v-for="permission in role.permissions" :key="permission.id"
                       class="flex items-center space-x-2 text-sm text-gray-700">
                    <i class="fas fa-check text-green-500"></i>
                    <span>{{ permission.name }}</span>
                  </div>
                </div>
                
                <div v-if="!role.permissions || role.permissions.length === 0" 
                     class="text-sm text-gray-500 italic">
                  Nenhuma permissão atribuída
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Permissões por Módulo - Apenas para Super Admin -->
    <div v-if="isSuperAdmin" class="mt-8 bg-white rounded-lg shadow-sm border border-gray-200">
      <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Permissões por Módulo</h3>
        <p class="text-sm text-gray-600 mt-1">Visualização completa das permissões do sistema</p>
      </div>
      
      <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div v-for="(modulePermissions, moduleName) in permissions" :key="moduleName"
               class="border border-gray-200 rounded-lg">
            <div class="p-4 bg-gray-50 border-b border-gray-200">
              <h4 class="font-semibold text-gray-900 capitalize">{{ moduleName }}</h4>
              <p class="text-sm text-gray-600">{{ modulePermissions?.length || 0 }} permissões</p>
            </div>
            
            <div class="p-4">
              <div class="space-y-2">
                <div v-for="permission in modulePermissions" :key="permission.id"
                     class="text-sm text-gray-700">
                  <span class="inline-flex items-center px-2 py-1 rounded-md bg-gray-100 text-gray-800">
                    {{ permission.name }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Toast Notification -->
    <div v-show="showToastNotification" 
         class="fixed top-4 right-4 z-50 transform transition-all duration-300 ease-in-out"
         :class="showToastNotification ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'">
      <div class="bg-white border border-gray-200 rounded-lg shadow-lg p-4 max-w-sm">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-check-circle text-green-500" v-if="toastType === 'success'"></i>
            <i class="fas fa-exclamation-circle text-red-500" v-if="toastType === 'error'"></i>
          </div>
          <div class="ml-3">
            <p class="text-sm font-medium text-gray-900">{{ toastMessage }}</p>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

// Props
const props = defineProps({
  roles: {
    type: Array,
    default: () => []
  },
  permissions: {
    type: Object,
    default: () => ({})
  },
  users: {
    type: Array,
    default: () => []
  }
});

// Composables
const page = usePage();

// Verificar se o usuário é Super Admin
const isSuperAdmin = computed(() => {
  return page.props.auth.user?.roles?.some(role => role.slug === 'super-admin') || false;
});

// Reactive refs
const showToastNotification = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

// Computed
const totalPermissions = computed(() => {
  return Object.values(props.permissions || {}).reduce((total, modulePerms) => {
    return total + (modulePerms?.length || 0);
  }, 0);
});

// Methods
const showToast = (message, type = 'success') => {
  toastMessage.value = message;
  toastType.value = type;
  showToastNotification.value = true;
  
  setTimeout(() => {
    showToastNotification.value = false;
  }, 4000);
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

const updateUserRole = (userId, roleId) => {
  if (!roleId) return;
  
  router.put(`/admin/users/${userId}/role`, { role_id: roleId }, {
    onSuccess: () => {
      // Flash message será exibida pelo toast global do layout
    },
    onError: (errors) => {
      showToast('Erro ao atualizar permissões', 'error');
    }
  });
};

// Lifecycle
onMounted(() => {
  // Flash messages serão exibidas pelo toast global do layout
});
</script>