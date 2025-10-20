<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { parseDateOnlyLocal, formatAsYYYYMMDD } from '@/utils/date.js'; 
const props = defineProps({
  customers: {
    type: Array,
    default: () => []
  },
  products: {
    type: Array,
    default: () => []
  },
  suppliers: {
    type: Array,
    default: () => []
  },
  type: {
    type: String,
    default: 'receivable'
  }
});

// Form state
const form = useForm({
  customer_id: '',
  supplier_id: '',
  product_id: '',
  type: props.type,
  amount: '',
  due_date: '',
  description: '',
  notes: '',
  category: '',
  quantidade_mensalidades: '',
  ciclo_cobranca: '',
  intervalo_cobranca: '',
});

// Estado da seção de recorrência
const showRecurringSection = ref(false);

// Computed properties
const pageTitle = computed(() => {
  return props.type === 'receivable' ? 'Nova Conta a Receber' : 'Nova Conta a Pagar';
});

const buttonColor = computed(() => {
  return props.type === 'receivable' ? 'emerald' : 'red';
});

// Watch props.type to sync with form.type automatically
watch(() => props.type, (newType) => {
  form.type = newType;
}, { immediate: true });

// Watch product selection to auto-fill amount
watch(() => form.product_id, (productId) => {
  if (productId) {
    const product = props.products.find(p => p.id == productId);
    if (product && product.price && !form.amount) {
      form.amount = product.price;
    }
  }
});

// Watch customer selection to clear supplier for payables (mutual exclusivity)
watch(() => form.customer_id, (customerId) => {
  if (customerId && form.type === 'payable' && form.supplier_id) {
    form.supplier_id = '';
  }
});

// Watch supplier selection to clear customer for payables (mutual exclusivity)
watch(() => form.supplier_id, (supplierId) => {
  if (supplierId && form.type === 'payable' && form.customer_id) {
    form.customer_id = '';
  }
});

// Functions
const submit = () => {
  // Validação frontend para contas a pagar - exclusividade mútua
  if (form.type === 'payable') {
    if (form.customer_id && form.supplier_id) {
      alert('Para contas a pagar, selecione APENAS um cliente OU um fornecedor, não ambos.');
      return;
    }
    if (!form.customer_id && !form.supplier_id) {
      alert('Para contas a pagar, selecione pelo menos um cliente OU fornecedor.');
      return;
    }
  }
  
  // Validação frontend para contas a receber - obrigatório ter cliente
  if (form.type === 'receivable' && !form.customer_id) {
    alert('Por favor, selecione um cliente para contas a receber.');
    return;
  }
  
  form.post('/financial', {
    onSuccess: () => {
      // Redirect será feito pelo controller
    }
  });
};

const categories = [
  { value: 'servico', label: 'Serviço' },
  { value: 'produto_fisico', label: 'Produto Físico' },
  { value: 'produto_digital', label: 'Produto Digital' },
  { value: 'fornecedor', label: 'Fornecedor' },
  { value: 'despesa_fixa', label: 'Despesa Fixa' },
  { value: 'despesa_variavel', label: 'Despesa Variável' },
  { value: 'outros', label: 'Outros' },
];

// Auto-set category based on type
watch(() => form.type, (type) => {
  if (type === 'payable' && !form.category) {
    form.category = 'fornecedor';
  } else if (type === 'receivable' && !form.category) {
    form.category = 'servico';
  }
}, { immediate: true });

// Função auxiliar para obter dias no mês
const getDaysInMonth = (year, month) => {
  return new Date(year, month + 1, 0).getDate();
};


// Função para adicionar meses sem overflow (mantém o dia ou usa último dia do mês)
const addMonthsNoOverflow = (date, monthsToAdd) => {
  const originalDay = date.getDate();
  const originalMonth = date.getMonth();
  const originalYear = date.getFullYear();
  
  // Verificar se a data original é o último dia do mês
  const isLastDayOfMonth = originalDay === getDaysInMonth(originalYear, originalMonth);
  
  // Calcular o mês e ano de destino ANTES de criar a data
  const totalMonths = originalYear * 12 + originalMonth + monthsToAdd;
  const targetYear = Math.floor(totalMonths / 12);
  const targetMonth = totalMonths % 12;
  
  // Obter o número de dias no mês de destino
  const daysInTargetMonth = getDaysInMonth(targetYear, targetMonth);
  
  // Determinar o dia a ser usado
  let targetDay;
  if (isLastDayOfMonth) {
    // Se era o último dia, manter como último dia
    targetDay = daysInTargetMonth;
  } else if (originalDay <= daysInTargetMonth) {
    // Se o dia original existe no mês de destino, usar ele
    targetDay = originalDay;
  } else {
    // Se o dia original não existe, usar o último dia do mês
    targetDay = daysInTargetMonth;
  }
  
  // Criar a data com os valores já clamped
  return new Date(targetYear, targetMonth, targetDay);
};

// Função para adicionar anos sem overflow
const addYearsNoOverflow = (date, yearsToAdd) => {
  const originalDay = date.getDate();
  const originalMonth = date.getMonth();
  const originalYear = date.getFullYear();
  
  // Calcular o ano de destino
  const targetYear = originalYear + yearsToAdd;
  
  // Obter o número de dias no mês de destino
  const daysInTargetMonth = getDaysInMonth(targetYear, originalMonth);
  
  // Verificar se a data original é o último dia do mês
  const isLastDayOfMonth = originalDay === getDaysInMonth(originalYear, originalMonth);
  
  // Determinar o dia a ser usado
  let targetDay;
  if (isLastDayOfMonth) {
    targetDay = daysInTargetMonth;
  } else if (originalDay <= daysInTargetMonth) {
    targetDay = originalDay;
  } else {
    targetDay = daysInTargetMonth;
  }
  
  // Criar a data com os valores já clamped
  return new Date(targetYear, originalMonth, targetDay);
};

// Computed para preview das datas de recorrência
const previewDates = computed(() => {
  if (!form.quantidade_mensalidades || !form.ciclo_cobranca || !form.intervalo_cobranca || !form.due_date) {
    return [];
  }

  // Parsear a data como local para evitar problemas de timezone
  const startDate = parseDateOnlyLocal(form.due_date);
  const quantidade = parseInt(form.quantidade_mensalidades);
  const intervalo = parseInt(form.intervalo_cobranca);
  const ciclo = form.ciclo_cobranca;
  
  const dates = [];
  
  for (let i = 0; i < Math.min(quantidade, 12); i++) {
    let nextDate;
    
    switch (ciclo) {
      case 'dias':
        nextDate = new Date(startDate);
        nextDate.setDate(startDate.getDate() + (intervalo * i));
        break;
      case 'meses':
        nextDate = addMonthsNoOverflow(startDate, intervalo * i);
        break;
      case 'anos':
        nextDate = addYearsNoOverflow(startDate, intervalo * i);
        break;
    }
    
    dates.push(nextDate.toLocaleDateString('pt-BR'));
  }
  
  return dates;
});
</script>

<template>
  <DesktopLayout :title="pageTitle">
    <Head :title="pageTitle" />

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <div class="flex items-center space-x-4">
        <Link
          href="/financial"
          class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors"
        >
          <i class="fas fa-arrow-left text-lg"></i>
        </Link>
        <div>
          <p class="text-sm text-gray-600">Preencha os dados para criar um novo lançamento financeiro</p>
          <p v-if="form.type === 'payable'" class="text-xs text-blue-600 mt-1">
            <i class="fas fa-info-circle mr-1"></i>
            Para contas a pagar, selecione APENAS um cliente OU um fornecedor (não ambos)
          </p>
        </div>
      </div>
    </div>

    <!-- Form -->
    <div class="max-w-4xl">
      <form @submit.prevent="submit" class="space-y-6">
        <!-- Main Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Informações Principais</h2>
          
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Cliente -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Cliente {{ form.type === 'receivable' ? '*' : '' }}
                <span v-if="form.type === 'payable'" class="text-xs text-gray-500 ml-1">(ou fornecedor abaixo)</span>
              </label>
              <select
                v-model="form.customer_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                :required="form.type === 'receivable'"
              >
                <option value="">Selecione um cliente</option>
                <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                  {{ customer.name }}
                </option>
              </select>
              <div v-if="form.errors.customer_id" class="text-red-500 text-sm mt-1">
                {{ form.errors.customer_id }}
              </div>
            </div>

            <!-- Fornecedor -->
            <div v-if="form.type === 'payable'">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Fornecedor
                <span class="text-xs text-gray-500 ml-1">(escolha cliente OU fornecedor)</span>
              </label>
              <select
                v-model="form.supplier_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="">Selecione um fornecedor</option>
                <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                  {{ supplier.name }}
                </option>
              </select>
              <div v-if="form.errors.supplier_id" class="text-red-500 text-sm mt-1">
                {{ form.errors.supplier_id }}
              </div>
            </div>

            <!-- Produto/Serviço -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Produto/Serviço
              </label>
              <select
                v-model="form.product_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="">Selecione um produto (opcional)</option>
                <option v-for="product in products" :key="product.id" :value="product.id">
                  {{ product.name }}
                </option>
              </select>
              <div v-if="form.errors.product_id" class="text-red-500 text-sm mt-1">
                {{ form.errors.product_id }}
              </div>
            </div>

            <!-- Tipo -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Tipo *
              </label>
              <select
                v-model="form.type"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                required
              >
                <option value="receivable">Conta a Receber</option>
                <option value="payable">Conta a Pagar</option>
              </select>
              <div v-if="form.errors.type" class="text-red-500 text-sm mt-1">
                {{ form.errors.type }}
              </div>
            </div>

            <!-- Categoria -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Categoria
              </label>
              <select
                v-model="form.category"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="">Selecione uma categoria</option>
                <option v-for="category in categories" :key="category.value" :value="category.value">
                  {{ category.label }}
                </option>
              </select>
              <div v-if="form.errors.category" class="text-red-500 text-sm mt-1">
                {{ form.errors.category }}
              </div>
            </div>

            <!-- Valor -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Valor *
              </label>
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <span class="text-gray-500 sm:text-sm">R$</span>
                </div>
                <input
                  v-model="form.amount"
                  type="number"
                  step="0.01"
                  min="0.01"
                  class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="0,00"
                  required
                />
              </div>
              <div v-if="form.errors.amount" class="text-red-500 text-sm mt-1">
                {{ form.errors.amount }}
              </div>
            </div>

            <!-- Data de Vencimento -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Data de Vencimento *
              </label>
              <input
                v-model="form.due_date"
                type="date"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                required
              />
              <div v-if="form.errors.due_date" class="text-red-500 text-sm mt-1">
                {{ form.errors.due_date }}
              </div>
            </div>
          </div>
        </div>

        <!-- Description Card -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-6">Descrição e Observações</h2>
          
          <div class="space-y-6">
            <!-- Descrição -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Descrição *
              </label>
              <input
                v-model="form.description"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Descreva brevemente o motivo desta transação"
                required
              />
              <div v-if="form.errors.description" class="text-red-500 text-sm mt-1">
                {{ form.errors.description }}
              </div>
            </div>

            <!-- Observações -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Observações
              </label>
              <textarea
                v-model="form.notes"
                rows="4"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Informações adicionais, detalhes de contrato, condições especiais..."
              ></textarea>
              <div v-if="form.errors.notes" class="text-red-500 text-sm mt-1">
                {{ form.errors.notes }}
              </div>
            </div>
          </div>
        </div>

        <!-- Cobrança Recorrente -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-900">Cobrança Recorrente</h2>
            <button 
              type="button"
              @click="showRecurringSection = !showRecurringSection"
              class="flex items-center text-sm text-blue-600 hover:text-blue-800"
            >
              <i :class="showRecurringSection ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="mr-1"></i>
              {{ showRecurringSection ? 'Ocultar' : 'Configurar cobrança recorrente' }}
            </button>
          </div>

          <div v-show="showRecurringSection" class="space-y-6">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-500 mt-0.5 mr-2"></i>
                <div class="text-sm text-blue-800">
                  <p class="font-medium">Configure a recorrência desta cobrança</p>
                  <p>O sistema gerará automaticamente múltiplas contas com datas de vencimento calculadas.</p>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <!-- Quantidade de Parcelas -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Quantidade de Parcelas
                </label>
                <input
                  type="number"
                  v-model="form.quantidade_mensalidades"
                  min="1"
                  max="240"
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="Ex: 12"
                />
                <div v-if="form.errors.quantidade_mensalidades" class="text-red-500 text-sm mt-1">
                  {{ form.errors.quantidade_mensalidades }}
                </div>
              </div>

              <!-- Ciclo de Cobrança -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Ciclo de Cobrança
                </label>
                <select
                  v-model="form.ciclo_cobranca"
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                >
                  <option value="">Selecione o ciclo</option>
                  <option value="dias">Dias</option>
                  <option value="meses">Meses</option>
                  <option value="anos">Anos</option>
                </select>
                <div v-if="form.errors.ciclo_cobranca" class="text-red-500 text-sm mt-1">
                  {{ form.errors.ciclo_cobranca }}
                </div>
              </div>

              <!-- Intervalo de Cobrança -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Intervalo
                </label>
                <input
                  type="number"
                  v-model="form.intervalo_cobranca"
                  min="1"
                  max="365"
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="Ex: 1"
                />
                <div v-if="form.errors.intervalo_cobranca" class="text-red-500 text-sm mt-1">
                  {{ form.errors.intervalo_cobranca }}
                </div>
              </div>
            </div>

            <!-- Preview da Recorrência -->
            <div v-if="previewDates.length > 0" class="bg-gray-50 border border-gray-200 rounded-lg p-4">
              <h4 class="font-medium text-gray-900 mb-2">Prévia das Datas de Vencimento:</h4>
              <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-2 text-sm text-gray-600">
                <div v-for="(date, index) in previewDates" :key="index" 
                     class="bg-white px-2 py-1 rounded border text-center">
                  {{ index + 1 }}ª: {{ date }}
                </div>
              </div>
              
              <!-- Mensagem quando há mais parcelas -->
              <div v-if="form.quantidade_mensalidades > 12" class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="flex items-start space-x-2">
                  <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                  <div class="text-sm text-blue-800">
                    <strong>Mostrando 12 de {{ form.quantidade_mensalidades }} parcelas</strong>
                    <p class="text-xs text-blue-700 mt-1">
                      As demais {{ form.quantidade_mensalidades - 12 }} parcelas serão criadas automaticamente seguindo o mesmo padrão de recorrência.
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end space-x-4 pt-6">
          <Link
            href="/financial"
            class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 font-medium transition-colors"
          >
            Cancelar
          </Link>
          <button
            type="submit"
            :disabled="form.processing"
            :class="[
              'px-6 py-3 rounded-xl font-medium text-white transition-colors',
              buttonColor === 'emerald' 
                ? 'bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500' 
                : 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
              form.processing ? 'opacity-50 cursor-not-allowed' : ''
            ]"
          >
            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
            <i v-else class="fas fa-save mr-2"></i>
            {{ form.processing ? 'Salvando...' : 'Salvar Lançamento' }}
          </button>
        </div>
      </form>
    </div>
  </DesktopLayout>
</template>