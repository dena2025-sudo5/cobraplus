<template>
  <DesktopLayout title="Novo Produto">
    <Head title="Novo Produto" />
    <div class="p-6">
      <!-- Success Message -->
      <div v-if="showSuccessMessage" class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4 flex items-center">
        <div class="flex-shrink-0">
          <i class="fas fa-check-circle text-green-400 text-xl"></i>
        </div>
        <div class="ml-3">
          <p class="text-sm font-medium text-green-800">
            Produto criado com sucesso!
          </p>
          <p class="text-sm text-green-700 mt-1">
            O produto foi adicionado ao seu estoque.
          </p>
        </div>
        <div class="ml-auto pl-3">
          <button @click="showSuccessMessage = false" class="text-green-400 hover:text-green-600">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>

      <!-- Error Message -->
      <div v-if="showErrorMessage" class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4 flex items-center">
        <div class="flex-shrink-0">
          <i class="fas fa-exclamation-circle text-red-400 text-xl"></i>
        </div>
        <div class="ml-3">
          <p class="text-sm font-medium text-red-800">
            Erro ao criar produto
          </p>
          <p class="text-sm text-red-700 mt-1">
            {{ errorMessage || 'Ocorreu um erro inesperado. Tente novamente.' }}
          </p>
        </div>
        <div class="ml-auto pl-3">
          <button @click="showErrorMessage = false" class="text-red-400 hover:text-red-600">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>

      <!-- Header -->
      <div class="mb-6">
        <div class="flex justify-between items-center">
          <div>
          </div>
          <button
            @click="router.get('/products')"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 sm:px-4 rounded-lg transition-colors text-sm sm:text-base"
          >
            <i class="fas fa-arrow-left mr-1 sm:mr-2"></i>
            Voltar
          </button>
        </div>
      </div>

      <!-- Form -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form @submit.prevent="store" class="space-y-6">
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
                placeholder="Digite o SKU do produto"
              />
              <div v-if="$page.props.errors?.name" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.name }}
              </div>
            </div>

            <!-- SKU -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                SKU
              </label>
              <input
                v-model="form.sku"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Digite o código SKU"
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

            <!-- Estoque -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Quantidade em Estoque
              </label>
              <input
                v-model="form.stock_quantity"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="0"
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
                Unidade
              </label>
              <select
                v-model="form.unit"
                class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              >
                <option value="un">Unidade (un)</option>
                <option value="kg">Quilograma (kg)</option>
                <option value="g">Grama (g)</option>
                <option value="l">Litro (l)</option>
                <option value="ml">Mililitro (ml)</option>
                <option value="m">Metro (m)</option>
                <option value="cm">Centímetro (cm)</option>
                <option value="mm">Milímetro (mm)</option>
                <option value="m²">Metro quadrado (m²)</option>
                <option value="m³">Metro cúbico (m³)</option>
                <option value="cx">Caixa (cx)</option>
                <option value="pct">Pacote (pct)</option>
                <option value="dz">Dúzia (dz)</option>
                <option value="par">Par</option>
              </select>
              <div v-if="$page.props.errors?.unit" class="text-red-600 text-sm mt-1">
                {{ $page.props.errors.unit }}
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
          <div class="flex flex-col sm:flex-row sm:justify-between gap-3 pt-6 border-t border-gray-200">
            <button
              type="button"
              @click="resetForm"
              class="w-full sm:w-auto px-4 sm:px-6 py-2.5 text-orange-700 bg-orange-100 hover:bg-orange-200 rounded-lg transition-colors text-sm sm:text-base order-3 sm:order-1"
              :disabled="processing"
            >
              <i class="fas fa-eraser mr-1 sm:mr-2"></i>
              <span class="hidden sm:inline">Limpar Formulário</span>
              <span class="inline sm:hidden">Limpar</span>
            </button>
            
            <div class="flex flex-col sm:flex-row gap-3 order-1 sm:order-2">
              <button
                type="button"
                @click="router.get('/products')"
                class="w-full sm:w-auto px-4 sm:px-6 py-2.5 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors text-sm sm:text-base"
                :disabled="processing"
              >
                Cancelar
              </button>
              <button
                type="submit"
                :disabled="processing"
                class="w-full sm:w-auto px-4 sm:px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors disabled:opacity-50 text-sm sm:text-base font-medium"
              >
                <i v-if="processing" class="fas fa-spin fa-spinner mr-1 sm:mr-2"></i>
                {{ processing ? 'Salvando...' : 'Salvar Produto' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

// Props
const props = defineProps({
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
const showSuccessMessage = ref(false)
const showErrorMessage = ref(false)
const errorMessage = ref('')

const form = reactive({
  name: '',
  sku: '',
  description: '',
  category_id: '',
  price: '',
  cost_price: '',
  stock_quantity: '',
  min_stock_level: '',
  unit: 'un'
})

// Methods
const store = async () => {
  processing.value = true
  
  // Limpar mensagens anteriores
  showSuccessMessage.value = false
  showErrorMessage.value = false
  errorMessage.value = ''
  
  try {
    router.post('/products', form, {
      onSuccess: (page) => {
        // Mostrar mensagem de sucesso
        showSuccessMessage.value = true
        
        // Limpar formulário
        Object.keys(form).forEach(key => {
          form[key] = ''
        })
        
        // Auto-hide success message após 5 segundos
        setTimeout(() => {
          showSuccessMessage.value = false
        }, 5000)
        
        // Scroll para o topo para mostrar a mensagem
        window.scrollTo({ top: 0, behavior: 'smooth' })
      },
      onError: (errors) => {
        // Mostrar mensagem de erro
        showErrorMessage.value = true
        
        // Definir mensagem de erro específica ou genérica
        if (errors.message) {
          errorMessage.value = errors.message
        } else if (Object.keys(errors).length > 0) {
          errorMessage.value = 'Por favor, corrija os erros nos campos destacados.'
        } else {
          errorMessage.value = 'Ocorreu um erro inesperado. Tente novamente.'
        }
        
        // Auto-hide error message após 8 segundos
        setTimeout(() => {
          showErrorMessage.value = false
        }, 8000)
        
        // Scroll para o topo para mostrar a mensagem
        window.scrollTo({ top: 0, behavior: 'smooth' })
        
        processing.value = false
      },
      onFinish: () => {
        processing.value = false
      }
    })
  } catch (error) {
    console.error('Erro ao salvar produto:', error)
    
    // Mostrar mensagem de erro para exceções
    showErrorMessage.value = true
    errorMessage.value = 'Erro de conexão. Verifique sua internet e tente novamente.'
    
    // Auto-hide error message após 8 segundos
    setTimeout(() => {
      showErrorMessage.value = false
    }, 8000)
    
    processing.value = false
  }
}

// Função para limpar mensagens
const clearMessages = () => {
  showSuccessMessage.value = false
  showErrorMessage.value = false
  errorMessage.value = ''
}

// Função para resetar o formulário
const resetForm = () => {
  Object.keys(form).forEach(key => {
    form[key] = ''
  })
  clearMessages()
}
</script>