<template>
  <DesktopLayout title="Editar Produto">
    <Head title="Editar Produto" />
    <div class="p-6">
      <!-- Header -->
      <div class="mb-6">
        <div class="flex justify-between items-center">
          <div>
          </div>
          <button
            @click="router.get('/products')"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg transition-colors"
          >
            <i class="fas fa-arrow-left mr-2"></i>
            Voltar
          </button>
        </div>
      </div>

      <!-- Form -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form @submit.prevent="update" class="space-y-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nome -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Nome do Produto *
              </label>
              <input
                v-model="form.name"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Digite o nome do produto"
                required
              />
              <div v-if="$page.props.errors?.name" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.name }}
              </div>
            </div>

            <!-- SKU -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                SKU *
              </label>
              <input
                v-model="form.sku"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Digite o código SKU"
                required
              />
              <div v-if="$page.props.errors?.sku" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.sku }}
              </div>
            </div>

            <!-- Categoria -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Categoria *
              </label>
              <select
                v-model="form.category_id"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                required
              >
                <option value="">Selecione uma categoria</option>
                <option 
                  v-for="category in categories" 
                  :key="category.id" 
                  :value="category.id"
                >
                  {{ category.name }}
                </option>
              </select>
              <div v-if="$page.props.errors?.category_id" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.category_id }}
              </div>
            </div>

            <!-- Preço -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Preço *
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2.5 text-gray-500">R$</span>
                <input
                  v-model="form.price"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full border border-gray-300 rounded-lg pl-10 pr-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="0,00"
                  required
                />
              </div>
              <div v-if="$page.props.errors?.price" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.price }}
              </div>
            </div>

            <!-- Estoque -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Quantidade em Estoque *
              </label>
              <input
                v-model="form.stock_quantity"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="0"
                required
              />
              <div v-if="$page.props.errors?.stock_quantity" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.stock_quantity }}
              </div>
            </div>

            <!-- Estoque Mínimo -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Quantidade Mínima
              </label>
              <input
                v-model="form.min_stock_level"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="0"
              />
              <div v-if="$page.props.errors?.min_stock_level" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.min_stock_level }}
              </div>
            </div>

            <!-- Unidade -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Unidade *
              </label>
              <select
                v-model="form.unit"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                required
              >
                <option value="">Selecione uma unidade</option>
                <option value="un">Unidade (un)</option>
                <option value="kg">Quilograma (kg)</option>
                <option value="g">Grama (g)</option>
                <option value="l">Litro (l)</option>
                <option value="ml">Mililitro (ml)</option>
                <option value="m">Metro (m)</option>
                <option value="cm">Centímetro (cm)</option>
                <option value="m²">Metro quadrado (m²)</option>
                <option value="m³">Metro cúbico (m³)</option>
                <option value="cx">Caixa (cx)</option>
                <option value="pct">Pacote (pct)</option>
                <option value="dz">Dúzia (dz)</option>
              </select>
              <div v-if="$page.props.errors?.unit" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.unit }}
              </div>
            </div>
          </div>

          <!-- Campos Adicionais -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Preço de Custo -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Preço de Custo
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2.5 text-gray-500">R$</span>
                <input
                  v-model="form.cost_price"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full border border-gray-300 rounded-lg pl-10 pr-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="0,00"
                />
              </div>
              <div v-if="$page.props.errors?.cost_price" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.cost_price }}
              </div>
            </div>

            <!-- Código de Barras -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Código de Barras
              </label>
              <input
                v-model="form.barcode"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Digite o código de barras"
              />
              <div v-if="$page.props.errors?.barcode" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.barcode }}
              </div>
            </div>

            <!-- Peso -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Peso (kg)
              </label>
              <input
                v-model="form.weight"
                type="number"
                step="0.001"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="0,000"
              />
              <div v-if="$page.props.errors?.weight" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.weight }}
              </div>
            </div>
          </div>

          <!-- Controles -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Produto Ativo -->
            <div class="flex items-center">
              <input
                v-model="form.is_active"
                type="checkbox"
                id="is_active"
                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
              />
              <label for="is_active" class="ml-2 block text-sm text-gray-700">
                Produto ativo
              </label>
            </div>

            <!-- Controlar Estoque -->
            <div class="flex items-center">
              <input
                v-model="form.track_stock"
                type="checkbox"
                id="track_stock"
                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
              />
              <label for="track_stock" class="ml-2 block text-sm text-gray-700">
                Controlar estoque
              </label>
            </div>
          </div>

          <!-- Dimensões -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Dimensões (cm)
            </label>
            <div class="grid grid-cols-3 gap-4">
              <div>
                <input
                  v-model="form.dimensions.height"
                  type="number"
                  step="0.1"
                  min="0"
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="Altura"
                />
                <div v-if="$page.props.errors?.['dimensions.height']" class="text-red-600 text-sm mt-1">
                  {{ $page.props.errors['dimensions.height'] }}
                </div>
              </div>
              <div>
                <input
                  v-model="form.dimensions.width"
                  type="number"
                  step="0.1"
                  min="0"
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="Largura"
                />
                <div v-if="$page.props.errors?.['dimensions.width']" class="text-red-600 text-sm mt-1">
                  {{ $page.props.errors['dimensions.width'] }}
                </div>
              </div>
              <div>
                <input
                  v-model="form.dimensions.depth"
                  type="number"
                  step="0.1"
                  min="0"
                  class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="Profundidade"
                />
                <div v-if="$page.props.errors?.['dimensions.depth']" class="text-red-600 text-sm mt-1">
                  {{ $page.props.errors['dimensions.depth'] }}
                </div>
              </div>
            </div>
          </div>

          <!-- Descrição -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Descrição
            </label>
            <textarea
              v-model="form.description"
              rows="4"
              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              placeholder="Digite uma descrição detalhada do produto"
            ></textarea>
            <div v-if="$page.props.errors?.description" class="text-red-600 text-sm mt-1">
              {{ $page.props.errors.description }}
            </div>
          </div>

          <!-- Buttons -->
          <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
            <button
              type="button"
              @click="router.get('/products')"
              class="px-6 py-2.5 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors"
            >
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="processing"
              class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors disabled:opacity-50"
            >
              <i v-if="processing" class="fas fa-spin fa-spinner mr-2"></i>
              {{ processing ? 'Salvando...' : 'Atualizar Produto' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Toast Notification -->
    <div 
      v-show="showToastNotification"
      class="fixed top-4 right-4 z-50 transform transition-all duration-300 ease-in-out"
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

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const page = usePage();

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true
  },
  categories: {
    type: Array,
    default: () => []
  },
  errors: {
    type: Object,
    default: () => ({})
  }
})

// State
const processing = ref(false)

const form = reactive({
  name: props.product?.name || '',
  sku: props.product?.sku || '',
  description: props.product?.description || '',
  category_id: props.product?.category_id || '',
  price: props.product?.price || '',
  cost_price: props.product?.cost_price || '',
  stock_quantity: props.product?.stock_quantity || '',
  min_stock_level: props.product?.min_stock || '',
  unit: props.product?.unit || 'un',
  barcode: props.product?.barcode || '',
  is_active: props.product?.is_active ?? true,
  track_stock: props.product?.track_stock ?? true,
  weight: props.product?.weight || '',
  dimensions: {
    height: props.product?.dimensions?.height || '',
    width: props.product?.dimensions?.width || '',
    depth: props.product?.dimensions?.depth || ''
  }
})

// Methods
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

const update = async () => {
  processing.value = true
  
  try {
    router.put(`/products/${props.product.id}`, form, {
      onSuccess: (page) => {
        // Flash message será exibida pelo toast global do layout
      },
      onError: (errors) => {
        // Mostrar mensagem de erro
        if (errors.message) {
          showToast(errors.message, 'error');
        } else if (Object.keys(errors).length > 0) {
          showToast('Por favor, corrija os erros nos campos destacados.', 'error');
        } else {
          showToast('Ocorreu um erro inesperado. Tente novamente.', 'error');
        }
      },
      onFinish: () => {
        processing.value = false
      }
    })
  } catch (error) {
    console.error('Erro ao atualizar produto:', error)
    showToast('Erro de conexão. Verifique sua internet e tente novamente.', 'error');
    processing.value = false
  }
}
</script>