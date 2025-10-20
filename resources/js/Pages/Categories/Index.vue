<template>
  <DesktopLayout title="Categorias">
    <div class="p-4 lg:p-8">
      <!-- Header -->
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
        <div>
          <p class="text-gray-600">Gerencie as categorias dos seus produtos</p>
        </div>
        <div class="mt-4 lg:mt-0">
          <Link 
            href="/categories/create"
            class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
          >
            <i class="fas fa-plus mr-2"></i>
            Nova Categoria
          </Link>
        </div>
      </div>

      <!-- Filtros -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
            <input
              v-model="searchForm.search"
              type="text"
              placeholder="Nome ou descrição..."
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              @input="performSearch"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
            <select
              v-model="searchForm.status"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
              @change="performSearch"
            >
              <option value="">Todos</option>
              <option value="active">Ativas</option>
              <option value="inactive">Inativas</option>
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

      <!-- Grid de Categorias -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <div
          v-for="category in categories?.data || []"
          :key="category.id"
          class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-all duration-200 overflow-hidden group"
        >
          <!-- Header da categoria -->
          <div 
            class="p-6 border-b border-gray-100"
            :style="{ backgroundColor: category.color + '10' }"
          >
            <div class="flex items-center justify-between mb-4">
              <div 
                class="w-12 h-12 rounded-lg flex items-center justify-center text-white"
                :style="{ backgroundColor: category.color }"
              >
                <i :class="category.icon" class="text-xl"></i>
              </div>
              <div class="flex items-center space-x-2">
                <span 
                  class="px-2 py-1 text-xs rounded-full"
                  :class="category.is_active 
                    ? 'bg-green-100 text-green-800' 
                    : 'bg-gray-100 text-gray-800'"
                >
                  {{ category.is_active ? 'Ativa' : 'Inativa' }}
                </span>
              </div>
            </div>
            <h3 class="font-semibold text-gray-900 mb-1">{{ category.name }}</h3>
            <p class="text-sm text-gray-600 line-clamp-2">
              {{ category.description || 'Sem descrição' }}
            </p>
          </div>

          <!-- Estatísticas -->
          <div class="p-6">
            <div class="flex items-center justify-between text-sm text-gray-600 mb-4">
              <span>Produtos</span>
              <span class="font-semibold text-gray-900">{{ category.products_count }}</span>
            </div>

            <!-- Ações -->
            <div class="flex items-center space-x-2">
              <Link
                :href="`/categories/${category.id}`"
                class="flex-1 px-3 py-2 text-center text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors"
              >
                <i class="fas fa-eye mr-1"></i>
                Ver
              </Link>
              <Link
                :href="`/categories/${category.id}/edit`"
                class="flex-1 px-3 py-2 text-center text-sm bg-emerald-100 text-emerald-700 rounded-lg hover:bg-emerald-200 transition-colors"
              >
                <i class="fas fa-edit mr-1"></i>
                Editar
              </Link>
            </div>
          </div>
        </div>
      </div>

      <!-- Estado vazio -->
      <div v-if="(categories?.data || []).length === 0" class="text-center py-16">
        <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
          <i class="fas fa-folder text-3xl text-gray-400"></i>
        </div>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Nenhuma categoria encontrada</h3>
        <p class="text-gray-600 mb-6">
          {{ hasFilters ? 'Tente ajustar os filtros de busca' : 'Comece criando sua primeira categoria' }}
        </p>
        <Link
          v-if="!hasFilters"
          href="/categories/create"
          class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
        >
          <i class="fas fa-plus mr-2"></i>
          Nova Categoria
        </Link>
      </div>

      <!-- Paginação -->
      <div v-if="(categories?.data || []).length > 0" class="mt-8">
        <nav class="flex items-center justify-between">
          <div class="text-sm text-gray-700">
            Exibindo {{ categories?.from || 0 }} a {{ categories?.to || 0 }} de {{ categories?.total || 0 }} categorias
          </div>
          <div class="flex items-center space-x-2">
            <Link
              v-for="link in categories?.links || []"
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
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { debounce } from 'lodash'


const props = defineProps({
  categories: {
    type: Object,
    default: () => ({ data: [], links: [], from: 0, to: 0, total: 0 })
  },
  filters: {
    type: Object,
    default: () => ({ search: '', status: '' })
  },
})

const searchForm = ref({
  search: props.filters?.search || '',
  status: props.filters?.status || '',
})

const hasFilters = computed(() => {
  return searchForm.value.search || searchForm.value.status
})

const performSearch = debounce(() => {
  try {
    router.get('/categories', searchForm.value, { 
      preserveState: true,
      replace: true,
      only: ['categories'],
    })
  } catch (error) {
    console.error('Erro ao executar busca:', error)
  }
}, 300)

const clearFilters = () => {
  searchForm.value = { search: '', status: '' }
  try {
    router.get('/categories', {}, { 
      preserveState: true,
      replace: true,
      only: ['categories'],
    })
  } catch (error) {
    console.error('Erro ao limpar filtros:', error)
  }
}
</script>