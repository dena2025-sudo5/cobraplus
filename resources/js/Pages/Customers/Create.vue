<script setup>
import { ref } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

const form = useForm({
  name: '',
  document: '',
  email: '',
  phone: '',
  birth_date: '',
  address: {
    street: '',
    number: '',
    complement: '',
    neighborhood: '',
    city: '',
    state: '',
    zipcode: '',
  },
  notes: '',
  status: 'active',
});

// Estados para controle da busca de CEP
const searchingCep = ref(false);
const cepError = ref('');
const cepSuccess = ref(false);

const submit = () => {
  form.post('/customers');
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
  const cep = form.address.zipcode.replace(/\D/g, ''); // Remove formatação
  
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
    form.address.street = data.logradouro || '';
    form.address.neighborhood = data.bairro || '';
    form.address.city = data.localidade || '';
    form.address.state = data.uf || '';
    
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
</script>

<template>
  <DesktopLayout title="Novo Cliente">
    <Head title="Novo Cliente" />

    <div class="py-6">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
          <div class="flex-1 min-w-0">
          </div>
          <div class="flex items-center space-x-3 flex-shrink-0">
            <Link
              href="/customers"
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
                  <span v-if="cepSuccess" class="text-emerald-600 text-xs">(preenchido automaticamente)</span>
                </label>
                <input
                  v-model="form.address.street"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'bg-emerald-50': cepSuccess && form.address.street }"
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
                  <span v-if="cepSuccess && form.address.neighborhood" class="text-emerald-600 text-xs">(preenchido automaticamente)</span>
                </label>
                <input
                  v-model="form.address.neighborhood"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'bg-emerald-50': cepSuccess && form.address.neighborhood }"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Cidade
                  <span v-if="cepSuccess && form.address.city" class="text-emerald-600 text-xs">(preenchido automaticamente)</span>
                </label>
                <input
                  v-model="form.address.city"
                  type="text"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                  :class="{ 'bg-emerald-50': cepSuccess && form.address.city }"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Estado
                  <span v-if="cepSuccess && form.address.state" class="text-emerald-600 text-xs">(preenchido automaticamente)</span>
                </label>
                <input
                  v-model="form.address.state"
                  type="text"
                  placeholder="SP"
                  maxlength="2"
                  class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 uppercase"
                  :class="{ 'bg-emerald-50': cepSuccess && form.address.state }"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  CEP
                </label>
                <div class="relative">
                  <input
                    v-model="form.address.zipcode"
                    type="text"
                    placeholder="00000-000"
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 pr-10"
                    :class="{
                      'border-red-300 focus:border-red-500 focus:ring-red-500': cepError,
                      'border-emerald-300 focus:border-emerald-500 focus:ring-emerald-500': cepSuccess
                    }"
                    @input="formatZipcode"
                    maxlength="9"
                  />
                  <!-- Ícone de status -->
                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <svg v-if="searchingCep" class="animate-spin h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <svg v-else-if="cepSuccess" class="h-5 w-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                    <svg v-else-if="cepError" class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                  </div>
                </div>
                <!-- Mensagens de feedback -->
                <div v-if="cepError" class="text-red-600 text-sm mt-1 flex items-center">
                  <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                  </svg>
                  {{ cepError }}
                </div>
                <div v-if="cepSuccess" class="text-emerald-600 text-sm mt-1 flex items-center">
                  <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                  Endereço encontrado e preenchido automaticamente
                </div>
                <div v-if="searchingCep" class="text-blue-600 text-sm mt-1 flex items-center">
                  <svg class="animate-spin w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 3v3l3-3-3-3v3zM10 17v3l3-3-3-3v3z"/>
                  </svg>
                  Buscando endereço...
                </div>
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
              <span v-else>Salvar Cliente</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </DesktopLayout>
</template>