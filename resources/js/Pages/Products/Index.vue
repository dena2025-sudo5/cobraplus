<template>
  <DesktopLayout title="Produtos">
    <div class="p-4 lg:p-8">
      <!-- Header -->
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
        <div>
          <p class="text-gray-600">Gerencie todos os produtos do seu catálogo</p>
        </div>
        <div class="mt-4 lg:mt-0">
          <Link 
            href="/products/create"
            class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
          >
            <i class="fas fa-plus mr-2"></i>
            Novo Produto
          </Link>
        </div>
      </div>

      <!-- Filtros -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
            <input
              v-model="searchForm.search"
              type="text"
              placeholder="Nome, SKU ou descrição..."
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              @input="performSearch"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Categoria</label>
            <select
              v-model="searchForm.category"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              @change="performSearch"
            >
              <option value="">Todas as categorias</option>
              <option v-for="category in categories || []" :key="category.id" :value="category.id">
                {{ category.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
            <select
              v-model="searchForm.status"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              @change="performSearch"
            >
              <option value="">Todos</option>
              <option value="active">Ativos</option>
              <option value="inactive">Inativos</option>
              <option value="low_stock">Estoque baixo</option>
            </select>
          </div>
          <div class="flex items-end">
            <button
              @click="clearFilters"
              class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors"
            >
              <i class="fas fa-times mr-2"></i>
              Limpar Filtros
            </button>
          </div>
        </div>
      </div>

      <!-- Lista de Produtos -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <!-- Desktop Table -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="text-left py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Produto
                </th>
                <th class="text-left py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Categoria
                </th>
                <th class="text-left py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  SKU
                </th>
                <th class="text-left py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Preço
                </th>
                <th class="text-left py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Estoque
                </th>
                <th class="text-left py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Status
                </th>
                <th class="text-right py-3 px-6 text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Ações
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr
                v-for="product in products?.data || []"
                :key="product.id"
                class="hover:bg-gray-50 transition-colors"
              >
                <td class="py-4 px-6">
                  <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                      <i class="fas fa-box text-gray-400"></i>
                    </div>
                    <div>
                      <div class="font-semibold text-gray-900">{{ product.name }}</div>
                      <div class="text-sm text-gray-500 line-clamp-1">
                        {{ product.description || 'Sem descrição' }}
                      </div>
                    </div>
                  </div>
                </td>
                <td class="py-4 px-6">
                  <div v-if="product.category && product.category.name" class="flex items-center space-x-2">
                    <div 
                      class="w-6 h-6 rounded flex items-center justify-center text-xs text-white"
                      :style="{ backgroundColor: product.category.color || '#6b7280' }"
                    >
                      <i :class="product.category.icon || 'fas fa-tag'"></i>
                    </div>
                    <span class="text-sm text-gray-900">{{ product.category.name }}</span>
                  </div>
                  <div v-else class="text-sm text-gray-400">Sem categoria</div>
                </td>
                <td class="py-4 px-6">
                  <span class="text-sm font-mono text-gray-600">{{ product.sku }}</span>
                </td>
                <td class="py-4 px-6">
                  <div class="text-sm">
                    <div class="font-semibold text-gray-900">{{ product.formatted_price }}</div>
                    <div v-if="product.formatted_cost_price" class="text-gray-500">
                      Custo: {{ product.formatted_cost_price }}
                    </div>
                  </div>
                </td>
                <td class="py-4 px-6">
                  <div class="text-sm">
                    <div class="flex items-center space-x-2">
                      <span class="font-semibold">{{ product.stock_quantity }}</span>
                      <span class="text-gray-500">{{ product.unit }}</span>
                    </div>
                    <span 
                      v-if="product.stock_status && product.stock_status.text"
                      class="inline-block px-2 py-1 text-xs rounded-full"
                      :class="{
                        'bg-green-100 text-green-800': product.stock_status.color === 'green',
                        'bg-yellow-100 text-yellow-800': product.stock_status.color === 'yellow',
                        'bg-red-100 text-red-800': product.stock_status.color === 'red',
                        'bg-gray-100 text-gray-800': !product.stock_status.color || product.stock_status.color === 'gray'
                      }"
                    >
                      {{ product.stock_status.text }}
                    </span>
                    <span v-else class="inline-block px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">
                      Indefinido
                    </span>
                  </div>
                </td>
                <td class="py-4 px-6">
                  <span 
                    class="inline-block px-2 py-1 text-xs rounded-full"
                    :class="product.is_active 
                      ? 'bg-green-100 text-green-800' 
                      : 'bg-gray-100 text-gray-800'"
                  >
                    {{ product.is_active ? 'Ativo' : 'Inativo' }}
                  </span>
                </td>
                <td class="py-4 px-6 text-right">
                  <div class="flex items-center justify-end space-x-2">
                    <Link
                      :href="`/products/${product.id}`"
                      class="p-2 text-gray-500 hover:text-gray-700 transition-colors"
                      title="Visualizar"
                    >
                      <i class="fas fa-eye"></i>
                    </Link>
                    <Link
                      :href="`/products/${product.id}/edit`"
                      class="p-2 text-emerald-500 hover:text-emerald-700 transition-colors"
                      title="Editar"
                    >
                      <i class="fas fa-edit"></i>
                    </Link>
                    <button
                      @click="deleteProduct(product)"
                      class="p-2 text-red-500 hover:text-red-700 transition-colors"
                      title="Excluir"
                    >
                      <i class="fas fa-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Cards -->
        <div class="lg:hidden">
          <div
            v-for="product in products?.data || []"
            :key="product.id"
            class="p-4 border-b border-gray-200 last:border-b-0"
          >
            <div class="flex items-start space-x-3">
              <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-box text-gray-400"></i>
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between">
                  <div class="flex-1">
                    <h4 class="font-semibold text-gray-900 truncate">{{ product.name }}</h4>
                    <p class="text-sm text-gray-500 mt-1 line-clamp-2">
                      {{ product.description || 'Sem descrição' }}
                    </p>
                    <div class="flex items-center space-x-4 mt-2 text-sm">
                      <span class="text-gray-600">{{ product.sku }}</span>
                      <span class="font-semibold text-gray-900">{{ product.formatted_price }}</span>
                    </div>
                  </div>
                  <div class="flex items-center space-x-2 ml-2">
                    <Link
                      :href="`/products/${product.id}`"
                      class="p-2 text-gray-500 hover:text-gray-700 transition-colors"
                    >
                      <i class="fas fa-eye"></i>
                    </Link>
                    <Link
                      :href="`/products/${product.id}/edit`"
                      class="p-2 text-emerald-500 hover:text-emerald-700 transition-colors"
                    >
                      <i class="fas fa-edit"></i>
                    </Link>
                    <button
                      @click="deleteProduct(product)"
                      class="p-2 text-red-500 hover:text-red-700 transition-colors"
                    >
                      <i class="fas fa-trash"></i>
                    </button>
                  </div>
                </div>
                <div class="flex items-center justify-between mt-3">
                  <div v-if="product.category && product.category.name" class="flex items-center space-x-2">
                    <div 
                      class="w-4 h-4 rounded flex items-center justify-center text-xs text-white"
                      :style="{ backgroundColor: product.category.color || '#6b7280' }"
                    >
                      <i :class="product.category.icon || 'fas fa-tag'"></i>
                    </div>
                    <span class="text-sm text-gray-600">{{ product.category.name }}</span>
                  </div>
                  <div v-else class="text-sm text-gray-400">Sem categoria</div>
                  <div class="flex items-center space-x-2">
                    <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">
                      {{ product.stock_quantity }} {{ product.unit }}
                    </span>
                    <span 
                      class="px-2 py-1 text-xs rounded-full"
                      :class="product.is_active 
                        ? 'bg-green-100 text-green-800' 
                        : 'bg-gray-100 text-gray-800'"
                    >
                      {{ product.is_active ? 'Ativo' : 'Inativo' }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Estado vazio -->
      <div v-if="(products?.data || []).length === 0" class="text-center py-16">
        <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
          <i class="fas fa-box text-3xl text-gray-400"></i>
        </div>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Nenhum produto encontrado</h3>
        <p class="text-gray-600 mb-6">
          {{ hasFilters ? 'Tente ajustar os filtros de busca' : 'Comece criando seu primeiro produto' }}
        </p>
        <Link
          v-if="!hasFilters"
          href="/products/create"
          class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
        >
          <i class="fas fa-plus mr-2"></i>
          Novo Produto
        </Link>
      </div>

      <!-- Paginação -->
      <div v-if="(products?.data || []).length > 0" class="mt-8">
        <nav class="flex items-center justify-between">
          <div class="text-sm text-gray-700">
            Exibindo {{ products?.from || 0 }} a {{ products?.to || 0 }} de {{ products?.total || 0 }} produtos
          </div>
          <div class="flex items-center space-x-2">
            <Link
              v-for="link in products?.links || []"
              :key="link.label"
              :href="link.url || '#'"
              class="px-3 py-2 text-sm rounded-lg transition-colors"
              :class="link.active 
                ? 'bg-emerald-600 text-white' 
                : link.url 
                  ? 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-300' 
                  : 'bg-gray-100 text-gray-400 cursor-not-allowed'"
              v-html="link.label"
            />
          </div>
        </nav>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { debounce } from 'lodash'


const props = defineProps({
  products: {
    type: Object,
    default: () => ({ data: [], links: [], from: 0, to: 0, total: 0 })
  },
  categories: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({ search: '', category: '', status: '' })
  },
})

const searchForm = ref({
  search: props.filters?.search || '',
  category: props.filters?.category || '',
  status: props.filters?.status || '',
})

const hasFilters = computed(() => {
  return searchForm.value.search || searchForm.value.category || searchForm.value.status
})

const performSearch = debounce(() => {
  try {
    router.get('/products', searchForm.value, { 
      preserveState: true,
      replace: true,
      only: ['products'],
    })
  } catch (error) {
    console.error('Erro ao executar busca:', error)
  }
}, 300)

const clearFilters = () => {
  searchForm.value = { search: '', category: '', status: '' }
  try {
    router.get('/products', {}, { 
      preserveState: true,
      replace: true,
      only: ['products'],
    })
  } catch (error) {
    console.error('Erro ao limpar filtros:', error)
  }
}

const deleteProduct = (product) => {
  if (confirm(`Tem certeza que deseja excluir o produto "${product.name}"?`)) {
    router.delete(`/products/${product.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        // Notificação global do backend será exibida
      },
      onError: () => {
        alert('Erro ao excluir produto. Tente novamente.')
      }
    })
  }
}
</script>