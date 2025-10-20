<script setup>
import { ref } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

const props = defineProps({
  supplier: {
    type: Object,
    required: true,
  },
});

const form = useForm({
  name: props.supplier.name || '',
  document: props.supplier.document || '',
  email: props.supplier.email || '',
  phone: props.supplier.phone || '',
  address: props.supplier.address || '',
  city: props.supplier.city || '',
  state: props.supplier.state || '',
  zipcode: props.supplier.zipcode || '',
  notes: props.supplier.notes || '',
  status: props.supplier.status || 'active',
});

// Estados para controle da busca de CEP
const searchingCep = ref(false);
const cepError = ref('');
const cepSuccess = ref(false);

const submit = () => {
  form.put(`/suppliers/${props.supplier.id}`);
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
  let value = form.zipcode.replace(/\D/g, '');
  value = value.replace(/(\d{5})(\d)/, '$1-$2');
  form.zipcode = value;
  
  // Auto-buscar endereço quando CEP estiver completo
  if (value.length === 9) { // 00000-000
    fetchAddress();
  } else {
    // Limpar estados quando CEP for alterado
    cepError.value = '';
    cepSuccess.value = false;
  }
};

const fetchAddress = async () => {
  const cep = form.zipcode.replace(/\D/g, ''); // Remove formatação
  
  // Validar CEP (8 dígitos)
  if (cep.length !== 8) {
    cepError.value = 'CEP deve conter 8 dígitos';
    cepSuccess.value = false;
    return;
  }
  
  // Limpar erros anteriores
  cepError.value = '';
  cepSuccess.value = false;
  searchingCep.value = true;
  
  try {
    const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
    
    if (!response.ok) {
      throw new Error('Erro na consulta do CEP');
    }
    
    const data = await response.json();
    
    // Verificar se o CEP foi encontrado
    if (data.erro) {
      cepError.value = 'CEP não encontrado';
      cepSuccess.value = false;
      return;
    }
    
    // Preencher os campos automaticamente
    form.address = data.logradouro || '';
    form.city = data.localidade || '';
    form.state = data.uf || '';
    
    cepSuccess.value = true;
    cepError.value = '';
    
  } catch (error) {
    console.error('Erro ao buscar CEP:', error);
    cepError.value = 'Erro ao consultar CEP. Verifique sua conexão.';
    cepSuccess.value = false;
  } finally {
    searchingCep.value = false;
  }
};

// Lista de estados brasileiros
const states = [
  { value: 'AC', label: 'Acre' },
  { value: 'AL', label: 'Alagoas' },
  { value: 'AP', label: 'Amapá' },
  { value: 'AM', label: 'Amazonas' },
  { value: 'BA', label: 'Bahia' },
  { value: 'CE', label: 'Ceará' },
  { value: 'DF', label: 'Distrito Federal' },
  { value: 'ES', label: 'Espírito Santo' },
  { value: 'GO', label: 'Goiás' },
  { value: 'MA', label: 'Maranhão' },
  { value: 'MT', label: 'Mato Grosso' },
  { value: 'MS', label: 'Mato Grosso do Sul' },
  { value: 'MG', label: 'Minas Gerais' },
  { value: 'PA', label: 'Pará' },
  { value: 'PB', label: 'Paraíba' },
  { value: 'PR', label: 'Paraná' },
  { value: 'PE', label: 'Pernambuco' },
  { value: 'PI', label: 'Piauí' },
  { value: 'RJ', label: 'Rio de Janeiro' },
  { value: 'RN', label: 'Rio Grande do Norte' },
  { value: 'RS', label: 'Rio Grande do Sul' },
  { value: 'RO', label: 'Rondônia' },
  { value: 'RR', label: 'Roraima' },
  { value: 'SC', label: 'Santa Catarina' },
  { value: 'SP', label: 'São Paulo' },
  { value: 'SE', label: 'Sergipe' },
  { value: 'TO', label: 'Tocantins' }
];
</script>

<template>
  <DesktopLayout title="Editar Fornecedor">
    <Head title="Editar Fornecedor" />

    <div class="py-6">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
          <div class="flex-1 min-w-0">
            <h1 class="text-2xl font-bold text-gray-900">Editar Fornecedor</h1>
            <p class="text-sm text-gray-600">{{ supplier.name }}</p>
          </div>
          <div class="flex items-center space-x-3 flex-shrink-0">
            <Link
              :href="`/suppliers/${supplier.id}`"
              class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              <i class="fas fa-eye mr-2"></i>
              Visualizar
            </Link>
            <Link
              href="/suppliers"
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
                  Nome/Razão Social <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.name"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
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
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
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
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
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
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                  :class="{ 'border-red-300': form.errors.phone }"
                  @input="formatPhone"
                  maxlength="15"
                />
                <div v-if="form.errors.phone" class="text-red-600 text-sm mt-1">
                  {{ form.errors.phone }}
                </div>
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Status
                </label>
                <select
                  v-model="form.status"
                  class="w-full md:w-48 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                  :class="{ 'border-red-300': form.errors.status }"
                >
                  <option value="active">Ativo</option>
                  <option value="inactive">Inativo</option>
                </select>
                <div v-if="form.errors.status" class="text-red-600 text-sm mt-1">
                  {{ form.errors.status }}
                </div>
              </div>
            </div>
          </div>

          <!-- Endereço -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Endereço</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  CEP
                </label>
                <div class="relative">
                  <input
                    v-model="form.zipcode"
                    type="text"
                    placeholder="00000-000"
                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500 pr-10"
                    :class="{ 
                      'border-red-300': form.errors.zipcode,
                      'border-green-300': cepSuccess,
                      'border-red-300': cepError
                    }"
                    @input="formatZipcode"
                    maxlength="9"
                  />
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                    <i v-if="searchingCep" class="fas fa-spinner fa-spin text-gray-400"></i>
                    <i v-else-if="cepSuccess" class="fas fa-check text-green-500"></i>
                    <i v-else-if="cepError" class="fas fa-times text-red-500"></i>
                  </div>
                </div>
                <div v-if="form.errors.zipcode" class="text-red-600 text-sm mt-1">
                  {{ form.errors.zipcode }}
                </div>
                <div v-if="cepError" class="text-red-600 text-sm mt-1">
                  {{ cepError }}
                </div>
                <div v-if="cepSuccess" class="text-green-600 text-sm mt-1">
                  Endereço encontrado!
                </div>
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Endereço
                </label>
                <input
                  v-model="form.address"
                  type="text"
                  placeholder="Rua, Avenida, etc."
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                  :class="{ 'border-red-300': form.errors.address }"
                />
                <div v-if="form.errors.address" class="text-red-600 text-sm mt-1">
                  {{ form.errors.address }}
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Cidade
                </label>
                <input
                  v-model="form.city"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                  :class="{ 'border-red-300': form.errors.city }"
                />
                <div v-if="form.errors.city" class="text-red-600 text-sm mt-1">
                  {{ form.errors.city }}
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Estado
                </label>
                <select
                  v-model="form.state"
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                  :class="{ 'border-red-300': form.errors.state }"
                >
                  <option value="">Selecione o estado</option>
                  <option v-for="state in states" :key="state.value" :value="state.value">
                    {{ state.label }}
                  </option>
                </select>
                <div v-if="form.errors.state" class="text-red-600 text-sm mt-1">
                  {{ form.errors.state }}
                </div>
              </div>
            </div>
          </div>

          <!-- Observações -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Observações</h2>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Notas Internas
              </label>
              <textarea
                v-model="form.notes"
                rows="4"
                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                :class="{ 'border-red-300': form.errors.notes }"
                placeholder="Informações adicionais sobre o fornecedor..."
              ></textarea>
              <div v-if="form.errors.notes" class="text-red-600 text-sm mt-1">
                {{ form.errors.notes }}
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex items-center justify-end space-x-4 pt-6">
            <Link
              :href="`/suppliers/${supplier.id}`"
              class="inline-flex items-center px-6 py-3 bg-gray-300 border border-transparent rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
              Cancelar
            </Link>
            <button
              type="submit"
              class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
              :class="{ 'opacity-25': form.processing }"
              :disabled="form.processing"
            >
              <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-save mr-2"></i>
              {{ form.processing ? 'Salvando...' : 'Salvar Alterações' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </DesktopLayout>
</template>