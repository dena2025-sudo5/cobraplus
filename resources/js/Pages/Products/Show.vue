<template>
  <DesktopLayout title="Detalhes do Produto">
    <Head title="Detalhes do Produto" />
    <div class="p-6">
      <!-- Header -->
      <div class="mb-6">
        <div class="flex justify-between items-center">
          <div>
          </div>
          <div class="flex space-x-3">
            <button
              @click="router.get('/products')"
              class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg transition-colors"
            >
              <i class="fas fa-arrow-left mr-2"></i>
              Voltar
            </button>
            <button
              @click="router.get(`/products/${product?.id}/edit`)"
              class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg transition-colors"
            >
              <i class="fas fa-edit mr-2"></i>
              Editar
            </button>
          </div>
        </div>
      </div>

      <!-- Content -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2">
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações Básicas</h2>
            
            <div class="grid grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Nome</label>
                <p class="text-gray-900 font-medium">{{ product?.name || '-' }}</p>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">SKU</label>
                <p class="text-gray-900 font-medium">{{ product?.sku || '-' }}</p>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Categoria</label>
                <div class="flex items-center">
                  <span 
                    v-if="product?.category?.color"
                    class="w-3 h-3 rounded-full mr-2"
                    :style="{ backgroundColor: product.category.color }"
                  ></span>
                  <p class="text-gray-900 font-medium">{{ product?.category?.name || '-' }}</p>
                </div>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Preço</label>
                <p class="text-gray-900 font-medium text-lg">
                  {{ product?.price ? `R$ ${Number(product.price).toFixed(2).replace('.', ',')}` : '-' }}
                </p>
              </div>
            </div>

            <div v-if="product?.description" class="mt-6">
              <label class="block text-sm font-medium text-gray-500 mb-2">Descrição</label>
              <p class="text-gray-900 leading-relaxed">{{ product.description }}</p>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Stock Info -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Estoque</h3>
            
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Quantidade Atual</label>
                <div class="flex items-center">
                  <span 
                    class="text-2xl font-bold"
                    :class="stockStatusClass"
                  >
                    {{ product?.stock_quantity || 0 }}
                  </span>
                  <span class="ml-2 text-gray-600">unidades</span>
                </div>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Estoque Mínimo</label>
                <p class="text-gray-900 font-medium">{{ product?.min_stock_level || 0 }} unidades</p>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Status</label>
                <span 
                  class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                  :class="stockBadgeClass"
                >
                  {{ stockStatusText }}
                </span>
              </div>
            </div>
          </div>

          <!-- Metadata -->
          <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Informações</h3>
            
            <div class="space-y-3">
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Criado em</label>
                <p class="text-gray-900">{{ formatDate(product?.created_at) }}</p>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-500 mb-1">Última atualização</label>
                <p class="text-gray-900">{{ formatDate(product?.updated_at) }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true
  }
})

// Computed
const stockStatusClass = computed(() => {
  const stock = props.product?.stock_quantity || 0
  const minStock = props.product?.min_stock_level || 0
  
  if (stock === 0) return 'text-red-600'
  if (stock <= minStock) return 'text-yellow-600'
  return 'text-emerald-600'
})

const stockBadgeClass = computed(() => {
  const stock = props.product?.stock_quantity || 0
  const minStock = props.product?.min_stock_level || 0
  
  if (stock === 0) return 'bg-red-100 text-red-800'
  if (stock <= minStock) return 'bg-yellow-100 text-yellow-800'
  return 'bg-emerald-100 text-emerald-800'
})

const stockStatusText = computed(() => {
  const stock = props.product?.stock_quantity || 0
  const minStock = props.product?.min_stock_level || 0
  
  if (stock === 0) return 'Esgotado'
  if (stock <= minStock) return 'Estoque Baixo'
  return 'Disponível'
})

// Methods
const formatDate = (date) => {
  if (!date) return '-'
  
  try {
    return new Date(date).toLocaleDateString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    })
  } catch (error) {
    return '-'
  }
}
</script>