<template>
  <DesktopLayout title="Novo Usuário">
    <!-- Header -->
    <div class="flex items-center mb-6">
      <button @click="goBack" class="mr-4 p-2 text-gray-600 hover:text-gray-900">
        <i class="fas fa-arrow-left"></i>
      </button>
      <div>
        <p class="text-gray-600 mt-1">Adicione um novo usuário à sua equipe</p>
      </div>
    </div>

    <!-- Formulário -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
      <form @submit.prevent="createUser" class="space-y-6">
        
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
                     :class="['w-full border rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.value?.name ? 'border-red-300' : 'border-gray-300']"
                     placeholder="Digite o nome completo">
              <span v-if="errors.value?.name" class="text-sm text-red-600 mt-1">{{ errors.value.name }}</span>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Email *
              </label>
              <input v-model="form.email" 
                     type="email" 
                     required
                     :class="['w-full border rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.value?.email ? 'border-red-300' : 'border-gray-300']"
                     placeholder="usuario@exemplo.com">
              <span v-if="errors.value?.email" class="text-sm text-red-600 mt-1">{{ errors.value.email }}</span>
            </div>
          </div>
        </div>

        <!-- Senha -->
        <div>
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Credenciais de Acesso</h3>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Senha *
              </label>
              <div class="relative">
                <input v-model="form.password" 
                       :type="showPassword ? 'text' : 'password'"
                       required
                       :class="['w-full border rounded-md px-3 py-2 pr-10 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.value?.password ? 'border-red-300' : 'border-gray-300']"
                       placeholder="Mínimo 8 caracteres">
                <button type="button" 
                        @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center">
                  <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-gray-400"></i>
                </button>
              </div>
              <span v-if="errors.value?.password" class="text-sm text-red-600 mt-1">{{ errors.value.password }}</span>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Confirmar Senha *
              </label>
              <div class="relative">
                <input v-model="form.password_confirmation" 
                       :type="showPasswordConfirmation ? 'text' : 'password'"
                       required
                       :class="['w-full border rounded-md px-3 py-2 pr-10 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.value?.password ? 'border-red-300' : 'border-gray-300']"
                       placeholder="Repita a senha">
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
                      :class="['w-full border rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500', errors.value?.role_id ? 'border-red-300' : 'border-gray-300']">
                <option value="">Selecione uma função</option>
                <option v-for="role in roles" :key="role.id" :value="role.id" v-if="role?.slug !== 'super-admin' || isSuperAdmin">
                  {{ role.name }}
                </option>
              </select>
              <span v-if="errors.value?.role_id" class="text-sm text-red-600 mt-1">{{ errors.value.role_id }}</span>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Status Inicial
              </label>
              <select v-model="form.status" 
                      class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <option value="active">Ativo</option>
                <option value="inactive">Inativo</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Informações sobre Roles -->
        <div class="bg-blue-50 rounded-lg p-4">
          <div class="flex">
            <i class="fas fa-info-circle text-blue-400 mt-1"></i>
            <div class="ml-3">
              <h4 class="text-sm font-medium text-blue-800">Sobre as Funções</h4>
              <div class="text-sm text-blue-700 mt-1">
                <p><strong>Admin:</strong> Acesso total ao sistema</p>
                <p><strong>Gerente:</strong> Pode gerenciar vendas, clientes e relatórios</p>
                <p><strong>Vendedor:</strong> Pode criar vendas e gerenciar clientes</p>
                <p><strong>Operador:</strong> Acesso básico ao sistema</p>
              </div>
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
            <i class="fas fa-user-plus mr-2" v-if="!isSubmitting"></i>
            <i class="fas fa-spinner fa-spin mr-2" v-if="isSubmitting"></i>
            {{ isSubmitting ? 'Criando...' : 'Criar Usuário' }}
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
  roles: {
    type: Array,
    default: () => []
  },
  flash: {
    type: Object,
    default: () => ({})
  },
  errors: {
    type: Object,
    default: () => ({})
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
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const showToastNotification = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role_id: '',
  status: 'active'
});

const errors = ref({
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
  if (errors.value) {
    Object.keys(errors.value).forEach(key => {
      errors.value[key] = '';
    });
  }
};

const createUser = () => {
  clearErrors();
  isSubmitting.value = true;
  
  router.post('/admin/users', form, {
    onSuccess: () => {
      isSubmitting.value = false;
      // Redirecionamento será feito pelo controller
    },
    onError: (pageErrors) => {
      isSubmitting.value = false;
      
      // Mapear erros para o objeto errors
      if (pageErrors && errors.value) {
        Object.keys(pageErrors).forEach(key => {
          if (errors.value.hasOwnProperty(key)) {
            errors.value[key] = pageErrors[key];
          }
        });
      }
      
      showToast('Verifique os campos e tente novamente', 'error');
    }
  });
};

// Lifecycle
onMounted(() => {
  // Flash messages serão exibidas pelo toast global do layout
});
</script>