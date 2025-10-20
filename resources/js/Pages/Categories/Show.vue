<template>
    <DesktopLayout :title="`Categoria: ${category?.name || 'Carregando...'}`">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center gap-4">
                    <button type="button" 
                            @click="$inertia.get('/categories')"
                            class="p-2 text-gray-600 hover:text-gray-900 transition-colors">
                        <i class="fas fa-arrow-left text-lg"></i>
                    </button>
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 flex items-center justify-center rounded-lg"
                             :style="{ backgroundColor: category?.color + '20' }">
                            <i :class="category?.icon" class="text-lg" :style="{ color: category?.color }"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">{{ category?.name }}</h1>
                            <p v-if="category?.description" class="text-gray-600">{{ category.description }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center gap-3">
                    <button type="button" 
                            @click="$inertia.get(`/categories/${category?.id}/edit`)"
                            class="px-4 py-2 text-emerald-600 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition-colors">
                        <i class="fas fa-edit mr-2"></i>Editar
                    </button>
                    <button type="button" 
                            @click="deleteCategory"
                            class="px-4 py-2 text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                        <i class="fas fa-trash mr-2"></i>Excluir
                    </button>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-box text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Total de Produtos</p>
                            <p class="text-2xl font-bold text-gray-900">{{ stats?.total_products || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-check-circle text-emerald-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Produtos Ativos</p>
                            <p class="text-2xl font-bold text-gray-900">{{ stats?.active_products || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-dollar-sign text-yellow-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Valor em Estoque</p>
                            <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(stats?.total_stock_value || 0) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informações da Categoria -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Detalhes -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações da Categoria</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Nome</label>
                                <p class="text-gray-900 font-medium">{{ category?.name }}</p>
                            </div>

                            <div v-if="category?.description">
                                <label class="text-sm font-medium text-gray-500">Descrição</label>
                                <p class="text-gray-900">{{ category.description }}</p>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-500">Cor</label>
                                <div class="flex items-center gap-2 mt-1">
                                    <div class="w-6 h-6 rounded-full border border-gray-300" 
                                         :style="{ backgroundColor: category?.color }"></div>
                                    <span class="text-gray-900 font-mono">{{ category?.color }}</span>
                                </div>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-500">Ícone</label>
                                <div class="flex items-center gap-2 mt-1">
                                    <i :class="category?.icon" :style="{ color: category?.color }"></i>
                                    <span class="text-gray-900 font-mono">{{ category?.icon }}</span>
                                </div>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-500">Ordem</label>
                                <p class="text-gray-900 font-medium">{{ category?.sort_order || 0 }}</p>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-500">Status</label>
                                <div class="mt-1">
                                    <span v-if="category?.is_active" 
                                          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Ativa
                                    </span>
                                    <span v-else 
                                          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        <i class="fas fa-pause-circle mr-1"></i>
                                        Inativa
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-500">Criado em</label>
                                <p class="text-gray-900">{{ formatDate(category?.created_at) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Produtos Recentes -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-lg font-semibold text-gray-900">Produtos Recentes</h2>
                            <button type="button" 
                                    @click="$inertia.get('/products', { category_id: category?.id })"
                                    class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">
                                Ver todos <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                        </div>

                        <div v-if="category?.products && category.products.length > 0" class="space-y-3">
                            <div v-for="product in category.products" :key="product.id"
                                 class="flex items-center gap-4 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                                <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-box text-gray-400"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-medium text-gray-900 truncate">{{ product.name }}</h3>
                                    <p class="text-sm text-gray-600">SKU: {{ product.sku }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-gray-900">{{ formatCurrency(product.price) }}</p>
                                    <p class="text-sm text-gray-600">Estoque: {{ product.stock_quantity || 0 }}</p>
                                </div>
                                <button type="button" 
                                        @click="$inertia.get(`/products/${product.id}`)"
                                        class="p-2 text-gray-400 hover:text-emerald-600 transition-colors">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <div v-else class="text-center py-8">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-box-open text-2xl text-gray-400"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhum produto encontrado</h3>
                            <p class="text-gray-600 mb-4">Esta categoria ainda não possui produtos cadastrados.</p>
                            <button type="button" 
                                    @click="$inertia.get('/products/create', { category_id: category?.id })"
                                    class="inline-flex items-center px-4 py-2 text-emerald-600 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition-colors">
                                <i class="fas fa-plus mr-2"></i>
                                Criar Primeiro Produto
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de confirmação -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-lg max-w-md w-full p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">Confirmar Exclusão</h3>
                </div>
                
                <p class="text-gray-600 mb-6">
                    Tem certeza que deseja excluir a categoria <strong>{{ category?.name }}</strong>? 
                    Esta ação não pode ser desfeita.
                </p>
                
                <div class="flex items-center justify-end gap-3">
                    <button type="button" 
                            @click="showDeleteModal = false"
                            class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Cancelar
                    </button>
                    <button type="button" 
                            @click="confirmDelete"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i>Excluir
                    </button>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    category: {
        type: Object,
        required: true
    },
    stats: {
        type: Object,
        default: () => ({})
    }
})

const showDeleteModal = ref(false)

const formatCurrency = (value) => {
    if (value === null || value === undefined || isNaN(value)) {
        console.warn('formatCurrency called with invalid value:', value);
        return 'R$ 0,00';
    }
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value)
}

const formatDate = (dateString) => {
    if (!dateString) return '-'
    return new Date(dateString).toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}

const deleteCategory = () => {
    showDeleteModal.value = true
}

const confirmDelete = () => {
    router.delete(`/categories/${props.category.id}`, {
        onSuccess: () => {
            showDeleteModal.value = false
        }
    })
}
</script>