<template>
  <DesktopLayout title="Editar Usuário">
    <!-- Header -->
    <div class="flex items-center mb-6">
      <button @click="goBack" class="mr-4 p-2 text-gray-600 hover:text-gray-900">
        <i class="fas fa-arrow-left"></i>
      </button>
      <div>
        <p class="text-gray-600 mt-1">Atualizar informações de {{ user?.name }}</p>
      </div>
    </div>

    <!-- Formulário -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
      <form @submit.prevent="updateUser" class="space-y-6">
        
        <!-- Informações Básicas -->
        <div>
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Informações Básicas</h3>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Nome Completo *
              </label>
              <input v-model="form.name" 
                     type="text" 
                     required
                     :class="['w-full border rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.name ? 'border-red-300' : 'border-gray-300']"
                     placeholder="Digite o nome completo">
              <span v-if="errors.name" class="text-sm text-red-600 mt-1">{{ errors.name }}</span>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Email *
              </label>
              <input v-model="form.email" 
                     type="email" 
                     required
                     :class="['w-full border rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.email ? 'border-red-300' : 'border-gray-300']"
                     placeholder="usuario@exemplo.com">
              <span v-if="errors.email" class="text-sm text-red-600 mt-1">{{ errors.email }}</span>
            </div>
          </div>
        </div>

        <!-- Alterar Senha -->
        <div>
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Alterar Senha</h3>
            <label class="flex items-center">
              <input v-model="changePassword" type="checkbox" class="mr-2">
              <span class="text-sm text-gray-600">Alterar senha</span>
            </label>
          </div>
          
          <div v-if="changePassword" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Nova Senha *
              </label>
              <div class="relative">
                <input v-model="form.password" 
                       :type="showPassword ? 'text' : 'password'"
                       :class="['w-full border rounded-md px-3 py-2 pr-10 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.password ? 'border-red-300' : 'border-gray-300']"
                       placeholder="Mínimo 8 caracteres">
                <button type="button" 
                        @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center">
                  <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-gray-400"></i>
                </button>
              </div>
              <span v-if="errors.password" class="text-sm text-red-600 mt-1">{{ errors.password }}</span>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Confirmar Nova Senha *
              </label>
              <div class="relative">
                <input v-model="form.password_confirmation" 
                       :type="showPasswordConfirmation ? 'text' : 'password'"
                       :class="['w-full border rounded-md px-3 py-2 pr-10 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.password ? 'border-red-300' : 'border-gray-300']"
                       placeholder="Repita a nova senha">
                <button type="button" 
                        @click="showPasswordConfirmation = !showPasswordConfirmation"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center">
                  <i :class="showPasswordConfirmation ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-gray-400"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Função e Status -->
        <div>
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Permissões e Status</h3>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Função *
              </label>
              <select v-model="form.role_id" 
                      required
                      :class="['w-full border rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.role_id ? 'border-red-300' : 'border-gray-300']">
                <option value="">Selecione uma função</option>
                <option v-for="role in roles" :key="role.id" :value="role.id" v-if="role?.slug !== 'super-admin' || isSuperAdmin">
                  {{ role.name }}
                </option>
              </select>
              <span v-if="errors.role_id" class="text-sm text-red-600 mt-1">{{ errors.role_id }}</span>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Status
              </label>
              <select v-model="form.status" 
                      class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <option value="active">Ativo</option>
                <option value="inactive">Inativo</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Histórico do usuário -->
        <div class="bg-gray-50 rounded-lg p-4">
          <h4 class="text-sm font-medium text-gray-900 mb-2">Informações do Usuário</h4>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600">
            <div>
              <span class="font-medium">Criado em:</span>
              <p>{{ formatDate(user?.created_at) }}</p>
            </div>
            <div>
              <span class="font-medium">Última atualização:</span>
              <p>{{ formatDate(user?.updated_at) }}</p>
            </div>
            <div>
              <span class="font-medium">Status atual:</span>
              <span :class="['inline-flex items-center px-2 py-1 rounded-full text-xs font-medium', getStatusColor(getUserStatus(user))]">
                <i :class="getStatusIcon(getUserStatus(user))" class="mr-1"></i>
                {{ getStatusText(getUserStatus(user)) }}
              </span>
            </div>
          </div>
        </div>

        <!-- Botões -->
        <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
          <button type="button" 
                  @click="goBack"
                  class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
            Cancelar
          </button>
          
          <button type="submit" 
                  :disabled="isSubmitting"
                  class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:border-emerald-900 focus:ring ring-emerald-300 disabled:opacity-25 transition ease-in-out duration-150">
            <i class="fas fa-save mr-2" v-if="!isSubmitting"></i>
            <i class="fas fa-spinner fa-spin mr-2" v-if="isSubmitting"></i>
            {{ isSubmitting ? 'Salvando...' : 'Salvar Alterações' }}
          </button>
        </div>
      </form>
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
import { ref, reactive, computed, onMounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

// Props
const props = defineProps({
  user: {
    type: Object,
    required: true
  },
  roles: {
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
const isSubmitting = ref(false);
const changePassword = ref(false);
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const showToastNotification = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

const form = reactive({
  name: props.user?.name || '',
  email: props.user?.email || '',
  password: '',
  password_confirmation: '',
  role_id: props.user?.roles?.[0]?.id || '',
  status: props.user?.email_verified_at ? 'active' : 'inactive'
});

const errors = reactive({
  name: '',
  email: '',
  password: '',
  role_id: ''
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

const goBack = () => {
  router.get('/admin/users');
};

const clearErrors = () => {
  Object.keys(errors).forEach(key => {
    errors[key] = '';
  });
};

const getUserStatus = (user) => {
  return user?.email_verified_at ? 'active' : 'inactive';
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
  if (!date) return '';
  return new Date(date).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit', 
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

const updateUser = () => {
  clearErrors();
  isSubmitting.value = true;
  
  // Se não está alterando senha, remover campos de senha
  if (!changePassword.value) {
    form.password = '';
    form.password_confirmation = '';
  }
  
  router.put(`/admin/users/${props.user.id}`, form, {
    onSuccess: () => {
      isSubmitting.value = false;
      // Flash message será exibida pelo toast global do layout
    },
    onError: (pageErrors) => {
      isSubmitting.value = false;
      
      // Mapear erros para o objeto errors
      Object.keys(pageErrors).forEach(key => {
        if (errors.hasOwnProperty(key)) {
          errors[key] = pageErrors[key];
        }
      });
      
      showToast('Verifique os campos e tente novamente', 'error');
    }
  });
};

// Lifecycle
onMounted(() => {
  // Flash messages serão exibidas pelo toast global do layout
});
</script>