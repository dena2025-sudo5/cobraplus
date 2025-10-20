<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

const props = defineProps({
  payable: Object,
  suppliers: Array,
});

// Form data
const form = useForm({
  supplier_id: props.payable?.supplier_id || '',
  description: props.payable?.description || '',
  amount: props.payable?.amount || '',
  due_date: props.payable?.due_date || '',
  category: props.payable?.category || '',
  payment_method: props.payable?.payment_method || '',
  reference_number: props.payable?.reference_number || '',
  notes: props.payable?.notes || '',
});

// Validation errors
const errors = ref({});

// Payment method options
const paymentMethods = [
  { value: 'dinheiro', label: 'Dinheiro' },
  { value: 'pix', label: 'PIX' },
  { value: 'transferencia', label: 'Transferência Bancária' },
  { value: 'cartao_credito', label: 'Cartão de Crédito' },
  { value: 'cartao_debito', label: 'Cartão de Débito' },
  { value: 'boleto', label: 'Boleto Bancário' },
  { value: 'cheque', label: 'Cheque' },
];

// Category options
const categories = [
  { value: 'fornecedores', label: 'Fornecedores' },
  { value: 'servicos', label: 'Serviços' },
  { value: 'impostos', label: 'Impostos e Taxas' },
  { value: 'aluguel', label: 'Aluguel' },
  { value: 'energia', label: 'Energia Elétrica' },
  { value: 'agua', label: 'Água' },
  { value: 'telefone', label: 'Telefone/Internet' },
  { value: 'combustivel', label: 'Combustível' },
  { value: 'manutencao', label: 'Manutenção' },
  { value: 'marketing', label: 'Marketing' },
  { value: 'outros', label: 'Outros' },
];

// Validation functions
const validateForm = () => {
  errors.value = {};

  if (!form.supplier_id) {
    errors.value.supplier_id = 'O fornecedor é obrigatório';
  }

  if (!form.description || form.description.trim().length < 3) {
    errors.value.description = 'A descrição deve ter pelo menos 3 caracteres';
  }

  if (!form.amount || parseFloat(form.amount) <= 0) {
    errors.value.amount = 'O valor deve ser maior que zero';
  }

  if (!form.due_date) {
    errors.value.due_date = 'A data de vencimento é obrigatória';
  }

  return Object.keys(errors.value).length === 0;
};

// Format currency input
const formatCurrency = (event) => {
  let value = event.target.value.replace(/\D/g, '');
  value = (value / 100).toFixed(2);
  form.amount = value;
  event.target.value = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value);
};

// Submit form
const submit = () => {
  if (!validateForm()) {
    return;
  }

  form.patch(`/accounts-payable/${props.payable.id}`, {
    onSuccess: () => {
      // Redirect handled by controller
    },
    onError: (formErrors) => {
      errors.value = { ...errors.value, ...formErrors };
    }
  });
};

// Format initial amount value
onMounted(() => {
  if (form.amount) {
    const amountInput = document.getElementById('amount');
    if (amountInput) {
      amountInput.value = new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
      }).format(form.amount);
    }
  }
});

const isFormValid = computed(() => {
  return form.supplier_id && 
         form.description && 
         form.amount && 
         form.due_date &&
         Object.keys(errors.value).length === 0;
});
</script>

<template>
  <DesktopLayout title="Editar Conta a Pagar">
    <Head title="Editar Conta a Pagar" />

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Editar Conta a Pagar</h1>
        <p class="text-sm text-gray-600">Atualize as informações da conta a pagar</p>
      </div>
      <Link
        href="/accounts-payable"
        class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
      >
        <i class="fas fa-arrow-left mr-2"></i>
        Voltar
      </Link>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
      <form @submit.prevent="submit" class="p-6 space-y-6">
        <!-- Fornecedor -->
        <div>
          <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-2">
            Fornecedor <span class="text-red-500">*</span>
          </label>
          <select
            id="supplier_id"
            v-model="form.supplier_id"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            :class="{ 'border-red-500': errors.supplier_id }"
          >
            <option value="">Selecione um fornecedor</option>
            <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
              {{ supplier.name }}
            </option>
          </select>
          <p v-if="errors.supplier_id" class="mt-1 text-sm text-red-600">{{ errors.supplier_id }}</p>
        </div>

        <!-- Descrição -->
        <div>
          <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
            Descrição <span class="text-red-500">*</span>
          </label>
          <input
            id="description"
            v-model="form.description"
            type="text"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            :class="{ 'border-red-500': errors.description }"
            placeholder="Digite a descrição da conta"
          />
          <p v-if="errors.description" class="mt-1 text-sm text-red-600">{{ errors.description }}</p>
        </div>

        <!-- Valor e Data de Vencimento -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
              Valor <span class="text-red-500">*</span>
            </label>
            <input
              id="amount"
              type="text"
              @input="formatCurrency"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              :class="{ 'border-red-500': errors.amount }"
              placeholder="R$ 0,00"
            />
            <p v-if="errors.amount" class="mt-1 text-sm text-red-600">{{ errors.amount }}</p>
          </div>

          <div>
            <label for="due_date" class="block text-sm font-medium text-gray-700 mb-2">
              Data de Vencimento <span class="text-red-500">*</span>
            </label>
            <input
              id="due_date"
              v-model="form.due_date"
              type="date"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              :class="{ 'border-red-500': errors.due_date }"
            />
            <p v-if="errors.due_date" class="mt-1 text-sm text-red-600">{{ errors.due_date }}</p>
          </div>
        </div>

        <!-- Categoria e Método de Pagamento -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
              Categoria
            </label>
            <select
              id="category"
              v-model="form.category"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            >
              <option value="">Selecione uma categoria</option>
              <option v-for="category in categories" :key="category.value" :value="category.value">
                {{ category.label }}
              </option>
            </select>
          </div>

          <div>
            <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">
              Método de Pagamento
            </label>
            <select
              id="payment_method"
              v-model="form.payment_method"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            >
              <option value="">Selecione um método</option>
              <option v-for="method in paymentMethods" :key="method.value" :value="method.value">
                {{ method.label }}
              </option>
            </select>
          </div>
        </div>

        <!-- Número de Referência -->
        <div>
          <label for="reference_number" class="block text-sm font-medium text-gray-700 mb-2">
            Número de Referência
          </label>
          <input
            id="reference_number"
            v-model="form.reference_number"
            type="text"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            placeholder="Digite o número de referência (opcional)"
          />
        </div>

        <!-- Observações -->
        <div>
          <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
            Observações
          </label>
          <textarea
            id="notes"
            v-model="form.notes"
            rows="4"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            placeholder="Digite observações adicionais (opcional)"
          ></textarea>
        </div>

        <!-- Botões -->
        <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
          <Link
            href="/accounts-payable"
            class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
          >
            Cancelar
          </Link>
          
          <button
            type="submit"
            :disabled="form.processing || !isFormValid"
            class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition ease-in-out duration-150"
          >
            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
            <i v-else class="fas fa-save mr-2"></i>
            {{ form.processing ? 'Salvando...' : 'Salvar Alterações' }}
          </button>
        </div>
      </form>
    </div>
  </DesktopLayout>
</template>