<script setup>
import { ref, onMounted } from 'vue';
import { Head, useForm, Link, usePage } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

const page = usePage();

const props = defineProps({
  customer: Object,
});

const form = useForm({
  name: props.customer.name,
  document: props.customer.document || '',
  email: props.customer.email || '',
  phone: props.customer.phone || '',
  birth_date: props.customer.birth_date || '',
  address: {
    street: props.customer.address?.street || '',
    number: props.customer.address?.number || '',
    complement: props.customer.address?.complement || '',
    neighborhood: props.customer.address?.neighborhood || '',
    city: props.customer.address?.city || '',
    state: props.customer.address?.state || '',
    zipcode: props.customer.address?.zipcode || '',
  },
  notes: props.customer.notes || '',
  status: props.customer.status,
});

// Estado do toast
const showToastNotification = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

const showToast = (message, type = 'success') => {
  toastMessage.value = message;
  toastType.value = type;
  showToastNotification.value = true;
  
  // Auto-hide após 4 segundos
  setTimeout(() => {
    showToastNotification.value = false;
  }, 4000);
};

const submit = () => {
  form.put(`/customers/${props.customer.id}`, {
    onSuccess: () => {
      // Flash message será exibida pelo toast global do layout
    }
  });
};

const formatDocument = () => {
  let value = form.document.replace(/\D/g, '');
  
  if (value.length <= 11) {
    // CPF: XXX.XXX.XXX-XX
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
  } else {
    // CNPJ: XX.XXX.XXX/XXXX-XX
    value = value.replace(/(\d{2})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1/$2');
    value = value.replace(/(\d{4})(\d{1,2})$/, '$1-$2');
  }
  
  form.document = value;
};

const formatPhone = () => {
  let value = form.phone.replace(/\D/g, '');
  
  if (value.length <= 10) {
    // Telefone fixo: (XX) XXXX-XXXX
    value = value.replace(/(\d{2})(\d)/, '($1) $2');
    value = value.replace(/(\d{4})(\d)/, '$1-$2');
  } else {
    // Celular: (XX) XXXXX-XXXX
    value = value.replace(/(\d{2})(\d)/, '($1) $2');
    value = value.replace(/(\d{5})(\d)/, '$1-$2');
  }
  
  form.phone = value;
};

const formatZipcode = () => {
  let value = form.address.zipcode.replace(/\D/g, '');
  value = value.replace(/(\d{5})(\d)/, '$1-$2');
  form.address.zipcode = value;
};
</script>

<template>
  <DesktopLayout title="Editar Cliente">
    <Head title="Editar Cliente" />

    <div class="py-6">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
          <div class="flex-1 min-w-0">
          </div>
          <div class="flex items-center space-x-3 flex-shrink-0">
            <Link
              :href="`/customers/${customer.id}`"
              class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-arrow-left mr-2"></i>
              Voltar
            </Link>
          </div>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit" class="space-y-6">
          <!-- Dados Básicos -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Dados Básicos</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Nome <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.name"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'border-red-300': form.errors.name }"
                />
                <div v-if="form.errors.name" class="text-red-600 text-sm mt-1">
                  {{ form.errors.name }}
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  CPF/CNPJ
                </label>
                <input
                  v-model="form.document"
                  type="text"
                  placeholder="000.000.000-00"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'border-red-300': form.errors.document }"
                  @input="formatDocument"
                  maxlength="18"
                />
                <div v-if="form.errors.document" class="text-red-600 text-sm mt-1">
                  {{ form.errors.document }}
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  E-mail
                </label>
                <input
                  v-model="form.email"
                  type="email"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'border-red-300': form.errors.email }"
                />
                <div v-if="form.errors.email" class="text-red-600 text-sm mt-1">
                  {{ form.errors.email }}
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Telefone
                </label>
                <input
                  v-model="form.phone"
                  type="text"
                  placeholder="(00) 00000-0000"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'border-red-300': form.errors.phone }"
                  @input="formatPhone"
                  maxlength="15"
                />
                <div v-if="form.errors.phone" class="text-red-600 text-sm mt-1">
                  {{ form.errors.phone }}
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Data de Nascimento
                </label>
                <input
                  v-model="form.birth_date"
                  type="date"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'border-red-300': form.errors.birth_date }"
                />
                <div v-if="form.errors.birth_date" class="text-red-600 text-sm mt-1">
                  {{ form.errors.birth_date }}
                </div>
              </div>
            </div>

            <div class="mt-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Status
              </label>
              <select
                v-model="form.status"
                class="w-full md:w-48 rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
              >
                <option value="active">Ativo</option>
                <option value="inactive">Inativo</option>
              </select>
            </div>
          </div>

          <!-- Endereço -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Endereço</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Logradouro
                </label>
                <input
                  v-model="form.address.street"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Número
                </label>
                <input
                  v-model="form.address.number"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Complemento
                </label>
                <input
                  v-model="form.address.complement"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Bairro
                </label>
                <input
                  v-model="form.address.neighborhood"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Cidade
                </label>
                <input
                  v-model="form.address.city"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Estado
                </label>
                <input
                  v-model="form.address.state"
                  type="text"
                  placeholder="SP"
                  maxlength="2"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  CEP
                </label>
                <input
                  v-model="form.address.zipcode"
                  type="text"
                  placeholder="00000-000"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  @input="formatZipcode"
                  maxlength="9"
                />
              </div>
            </div>
          </div>

          <!-- Observações -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Observações</h2>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Anotações internas
              </label>
              <textarea
                v-model="form.notes"
                rows="4"
                class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                placeholder="Informações adicionais sobre o cliente..."
              />
            </div>
          </div>

          <!-- Actions -->
          <div class="flex items-center justify-end space-x-4">
            <Link
              href="/customers"
              class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
            >
              Cancelar
            </Link>
            <button
              type="submit"
              :disabled="form.processing"
              class="px-4 py-2 bg-emerald-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50"
            >
              <span v-if="form.processing">Salvando...</span>
              <span v-else>Atualizar Cliente</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Toast Notification -->
    <div 
      v-show="showToastNotification"
      class="fixed top-4 right-4 z-50 transform transition-all duration-500 ease-in-out"
      :class="showToastNotification ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'"
    >
      <div 
        class="flex items-center p-4 rounded-lg shadow-lg max-w-md"
        :class="toastType === 'success' ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white'"
      >
        <div class="flex items-center">
          <i :class="toastType === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle'" class="mr-3"></i>
          <span class="font-medium">{{ toastMessage }}</span>
        </div>
        <button 
          @click="showToastNotification = false"
          class="ml-4 hover:opacity-75 transition-opacity"
        >
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
  </DesktopLayout>
</template>