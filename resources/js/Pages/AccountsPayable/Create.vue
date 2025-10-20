<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

const props = defineProps({
  suppliers: Array,
});

const form = useForm({
  supplier_id: '',
  description: '',
  amount: '',
  due_date: '',
  category: '',
  payment_method: '',
  reference_number: '',
  notes: '',
  installments: 1,
});

const showInstallments = ref(false);

const formatCurrency = (value) => {
  if (!value) return '';
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value);
};

const submit = () => {
  // Validações do lado cliente
  const clientErrors = {};
  
  if (!form.supplier_id) {
    clientErrors.supplier_id = 'O fornecedor é obrigatório';
  }
  
  if (!form.description || form.description.trim() === '') {
    clientErrors.description = 'A descrição é obrigatória';
  }
  
  if (!form.amount || parseFloat(form.amount) <= 0) {
    clientErrors.amount = 'O valor deve ser maior que zero';
  }
  
  if (!form.due_date) {
    clientErrors.due_date = 'A data de vencimento é obrigatória';
  }
  
  if (showInstallments.value && (!form.installments || form.installments < 1 || form.installments > 240)) {
    clientErrors.installments = 'O número de parcelas deve estar entre 1 e 240';
  }
  
  if (Object.keys(clientErrors).length > 0) {
    form.clearErrors();
    Object.keys(clientErrors).forEach(field => {
      form.setError(field, clientErrors[field]);
    });
    return;
  }
  
  form.post('/accounts-payable', {
    onSuccess: () => {
      // Sucesso será tratado pelo redirect do controller
    },
    onError: (errors) => {
      console.error('Erros de validação:', errors);
    }
  });
};

const toggleInstallments = () => {
  showInstallments.value = !showInstallments.value;
  if (!showInstallments.value) {
    form.installments = 1;
  }
};
</script>

<template>
  <DesktopLayout title="Nova Conta a Pagar">
    <Head title="Nova Conta a Pagar" />

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Nova Conta a Pagar</h1>
        <p class="text-sm text-gray-600">Cadastre uma nova conta a pagar</p>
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
          <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-1">
            Fornecedor *
          </label>
          <select
            id="supplier_id"
            v-model="form.supplier_id"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            :class="{ 'border-red-300': form.errors.supplier_id }"
          >
            <option value="">Selecione um fornecedor</option>
            <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
              {{ supplier.name }}
            </option>
          </select>
          <div v-if="form.errors.supplier_id" class="mt-1 text-sm text-red-600">
            {{ form.errors.supplier_id }}
          </div>
        </div>

        <!-- Descrição -->
        <div>
          <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
            Descrição *
          </label>
          <input
            id="description"
            v-model="form.description"
            type="text"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            :class="{ 'border-red-300': form.errors.description }"
            placeholder="Descrição da conta a pagar"
          />
          <div v-if="form.errors.description" class="mt-1 text-sm text-red-600">
            {{ form.errors.description }}
          </div>
        </div>

        <!-- Valor e Data de Vencimento -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">
              Valor *
            </label>
            <input
              id="amount"
              v-model="form.amount"
              type="number"
              step="0.01"
              min="0.01"
              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
              :class="{ 'border-red-300': form.errors.amount }"
              placeholder="0,00"
            />
            <div v-if="form.errors.amount" class="mt-1 text-sm text-red-600">
              {{ form.errors.amount }}
            </div>
          </div>

          <div>
            <label for="due_date" class="block text-sm font-medium text-gray-700 mb-1">
              Data de Vencimento *
            </label>
            <input
              id="due_date"
              v-model="form.due_date"
              type="date"
              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
              :class="{ 'border-red-300': form.errors.due_date }"
            />
            <div v-if="form.errors.due_date" class="mt-1 text-sm text-red-600">
              {{ form.errors.due_date }}
            </div>
          </div>
        </div>

        <!-- Categoria e Método de Pagamento -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label for="category" class="block text-sm font-medium text-gray-700 mb-1">
              Categoria
            </label>
            <input
              id="category"
              v-model="form.category"
              type="text"
              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
              placeholder="Ex: Materiais, Serviços, etc."
            />
          </div>

          <div>
            <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-1">
              Método de Pagamento
            </label>
            <select
              id="payment_method"
              v-model="form.payment_method"
              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            >
              <option value="">Selecione um método</option>
              <option value="dinheiro">Dinheiro</option>
              <option value="pix">PIX</option>
              <option value="transferencia">Transferência</option>
              <option value="cartao_credito">Cartão de Crédito</option>
              <option value="cartao_debito">Cartão de Débito</option>
              <option value="boleto">Boleto</option>
              <option value="cheque">Cheque</option>
            </select>
          </div>
        </div>

        <!-- Número de Referência -->
        <div>
          <label for="reference_number" class="block text-sm font-medium text-gray-700 mb-1">
            Número de Referência
          </label>
          <input
            id="reference_number"
            v-model="form.reference_number"
            type="text"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            placeholder="Ex: Número da nota fiscal, pedido, etc."
          />
        </div>

        <!-- Parcelamento -->
        <div>
          <div class="flex items-center mb-3">
            <input
              id="show_installments"
              v-model="showInstallments"
              type="checkbox"
              class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
              @change="toggleInstallments"
            />
            <label for="show_installments" class="ml-2 block text-sm text-gray-700">
              Parcelar conta
            </label>
          </div>

          <div v-if="showInstallments">
            <label for="installments" class="block text-sm font-medium text-gray-700 mb-1">
              Número de Parcelas
            </label>
            <input
              id="installments"
              v-model="form.installments"
              type="number"
              min="1"
              max="240"
              class="w-full md:w-48 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
              :class="{ 'border-red-300': form.errors.installments }"
            />
            <div v-if="form.errors.installments" class="mt-1 text-sm text-red-600">
              {{ form.errors.installments }}
            </div>
            <p class="mt-1 text-xs text-gray-500">
              Máximo de 240 parcelas
            </p>
          </div>
        </div>

        <!-- Observações -->
        <div>
          <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">
            Observações
          </label>
          <textarea
            id="notes"
            v-model="form.notes"
            rows="3"
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            placeholder="Observações adicionais sobre a conta a pagar"
          ></textarea>
        </div>

        <!-- Botões -->
        <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
          <Link
            href="/accounts-payable"
            class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2"
          >
            Cancelar
          </Link>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50"
          >
            <span v-if="form.processing">
              <i class="fas fa-spinner fa-spin mr-2"></i>
              Salvando...
            </span>
            <span v-else>
              <i class="fas fa-save mr-2"></i>
              Salvar Conta
            </span>
          </button>
        </div>
      </form>
    </div>
  </DesktopLayout>
</template>