<template>
    <DesktopLayout title="Vendas">
        <!-- Header com estatísticas -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <p class="text-gray-600 mt-1">Gerencie suas vendas e acompanhe o desempenho</p>
                </div>
                <Link :href="'/sales/create'" 
                      class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-6 py-3 rounded-lg shadow-sm transition-all duration-200 flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>Nova Venda</span>
                </Link>
            </div>

            <!-- Cards de estatísticas -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 mr-4">
                            <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total de Vendas</p>
                            <p class="text-2xl font-bold text-gray-900">{{ stats?.total_sales || 0 }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-100 mr-4">
                            <i class="fas fa-clock text-yellow-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Pendentes</p>
                            <p class="text-2xl font-bold text-gray-900">{{ stats?.pending_sales || 0 }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 mr-4">
                            <i class="fas fa-check-circle text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Concluídas</p>
                            <p class="text-2xl font-bold text-gray-900">{{ stats?.completed_sales || 0 }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-emerald-100 mr-4">
                            <i class="fas fa-dollar-sign text-emerald-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Receita Mensal</p>
                            <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(stats?.monthly_revenue) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Busca -->
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input
                        v-model="form.search"
                        type="text"
                        placeholder="Buscar por número ou cliente..."
                        class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        @input="search"
                    />
                </div>

                <!-- Status -->
                <select
                    v-model="form.status"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    @change="search"
                >
                    <option value="">Todos os Status</option>
                    <option value="pending">Pendente</option>
                    <option value="completed">Concluída</option>
                    <option value="cancelled">Cancelada</option>
                </select>

                <!-- Cliente -->
                <select
                    v-model="form.customer_id"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    @change="search"
                >
                    <option value="">Todos os Clientes</option>
                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                        {{ customer.name }}
                    </option>
                </select>

                <!-- Data Inicial -->
                <input
                    v-model="form.start_date"
                    type="date"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    @change="search"
                />

                <!-- Data Final -->
                <input
                    v-model="form.end_date"
                    type="date"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    @change="search"
                />
            </div>
        </div>

        <!-- Lista de Vendas - Responsiva -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <!-- Tabela Desktop (lg e maior) -->
            <div class="hidden lg:block overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Número
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Cliente
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Data
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Valor
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Status
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Pagamento
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Vendedor
                            </th>
                            <th class="px-6 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="sale in sales?.data" :key="sale.id" class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ sale.sale_number }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ sale.customer?.name || 'Balcão' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ formatDate(sale.sale_date) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ formatCurrency(sale.total) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatusClass(sale.status)" class="inline-flex px-2 py-1 text-xs font-medium rounded-full">
                                    {{ getStatusLabel(sale.status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ getPaymentMethodLabel(sale.payment_method) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ sale.user?.name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <Link :href="`/sales/${sale.id}`" 
                                          class="text-blue-600 hover:text-blue-900 transition-colors">
                                        <i class="fas fa-eye"></i>
                                    </Link>
                                    
                                    <Link v-if="sale.status === 'pending'" 
                                          :href="`/sales/${sale.id}/edit`" 
                                          class="text-yellow-600 hover:text-yellow-900 transition-colors">
                                        <i class="fas fa-edit"></i>
                                    </Link>

                                    <button v-if="sale.status === 'pending'" 
                                            @click="completeSale(sale.id)"
                                            class="text-green-600 hover:text-green-900 transition-colors"
                                            title="Concluir Venda">
                                        <i class="fas fa-check"></i>
                                    </button>

                                    <button v-if="sale.status !== 'cancelled'" 
                                            @click="cancelSale(sale.id)"
                                            class="text-red-600 hover:text-red-900 transition-colors"
                                            title="Cancelar Venda">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Cards Mobile (menor que lg) -->
            <div class="lg:hidden divide-y divide-gray-200">
                <div v-for="sale in sales?.data" :key="sale.id" class="p-4 hover:bg-gray-50 transition-colors">
                    <!-- Header do Card -->
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-shopping-cart text-blue-600"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">{{ sale.sale_number }}</h3>
                                <p class="text-xs text-gray-600">{{ formatDate(sale.sale_date) }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-gray-900">{{ formatCurrency(sale.total) }}</div>
                            <span :class="getStatusClass(sale.status)" class="inline-flex px-2 py-1 text-xs font-medium rounded-full">
                                {{ getStatusLabel(sale.status) }}
                            </span>
                        </div>
                    </div>

                    <!-- Informações Principais -->
                    <div class="grid grid-cols-1 gap-3 mb-4">
                        <!-- Cliente -->
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-gray-500 uppercase">Cliente</span>
                            <span class="text-sm text-gray-900">{{ sale.customer?.name || 'Balcão' }}</span>
                        </div>

                        <!-- Pagamento -->
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-gray-500 uppercase">Pagamento</span>
                            <span class="text-sm text-gray-900">{{ getPaymentMethodLabel(sale.payment_method) }}</span>
                        </div>

                        <!-- Vendedor -->
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-gray-500 uppercase">Vendedor</span>
                            <span class="text-sm text-gray-900">{{ sale.user?.name }}</span>
                        </div>
                    </div>

                    <!-- Ações Mobile -->
                    <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                        <div class="flex space-x-3">
                            <Link :href="`/sales/${sale.id}`" 
                                  class="inline-flex items-center px-3 py-2 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors">
                                <i class="fas fa-eye mr-1"></i>
                                Ver
                            </Link>
                            
                            <Link v-if="sale.status === 'pending'" 
                                  :href="`/sales/${sale.id}/edit`" 
                                  class="inline-flex items-center px-3 py-2 text-xs font-medium text-yellow-700 bg-yellow-100 rounded-lg hover:bg-yellow-200 transition-colors">
                                <i class="fas fa-edit mr-1"></i>
                                Editar
                            </Link>
                        </div>

                        <div class="flex space-x-2">
                            <button v-if="sale.status === 'pending'" 
                                    @click="completeSale(sale.id)"
                                    class="inline-flex items-center px-3 py-2 text-xs font-medium text-green-700 bg-green-100 rounded-lg hover:bg-green-200 transition-colors">
                                <i class="fas fa-check mr-1"></i>
                                Concluir
                            </button>

                            <button v-if="sale.status !== 'cancelled'" 
                                    @click="cancelSale(sale.id)"
                                    class="inline-flex items-center px-3 py-2 text-xs font-medium text-red-700 bg-red-100 rounded-lg hover:bg-red-200 transition-colors">
                                <i class="fas fa-ban mr-1"></i>
                                Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estado vazio -->
            <div v-if="!sales?.data?.length" class="text-center py-12">
                <i class="fas fa-shopping-cart text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma venda encontrada</h3>
                <p class="text-gray-500 mb-6">Comece criando sua primeira venda no sistema.</p>
                <Link :href="'/sales/create'" 
                      class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors inline-flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>Nova Venda</span>
                </Link>
            </div>

            <!-- Paginação -->
            <div v-if="sales?.data?.length" class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                <div class="flex-1 flex justify-between sm:hidden">
                    <Link v-if="sales.prev_page_url"
                          :href="sales.prev_page_url"
                          class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Anterior
                    </Link>
                    <Link v-if="sales.next_page_url"
                          :href="sales.next_page_url"
                          class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Próximo
                    </Link>
                </div>
                <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm text-gray-700">
                            Mostrando
                            <span class="font-medium">{{ sales.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ sales.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ sales.total || 0 }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <Link v-if="sales.prev_page_url"
                                  :href="sales.prev_page_url"
                                  class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fas fa-chevron-left"></i>
                            </Link>
                            <Link v-if="sales.next_page_url"
                                  :href="sales.next_page_url"
                                  class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fas fa-chevron-right"></i>
                            </Link>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmação -->
        <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-xl max-w-md w-full shadow-2xl transform transition-all duration-300 scale-100">
                <!-- Header do Modal -->
                <div class="flex items-center gap-4 p-6 border-b border-gray-100">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center"
                         :class="modalType === 'complete' ? 'bg-emerald-100' : 'bg-red-100'">
                        <i :class="modalType === 'complete' ? 'fas fa-check text-emerald-600 text-xl' : 'fas fa-ban text-red-600 text-xl'"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ modalType === 'complete' ? 'Confirmar Conclusão' : 'Confirmar Cancelamento' }}
                        </h3>
                        <p class="text-sm text-gray-600">Esta ação não pode ser desfeita</p>
                    </div>
                </div>

                <!-- Conteúdo do Modal -->
                <div class="p-6">
                    <div class="bg-gray-50 rounded-lg p-4 mb-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-gray-600">Venda #{{ selectedSale?.id }}</span>
                            <span class="text-lg font-bold text-gray-900">{{ formatCurrency(selectedSale?.total) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm text-gray-600">
                            <span>Cliente: {{ selectedSale?.customer?.name }}</span>
                            <span>{{ formatDate(selectedSale?.created_at) }}</span>
                        </div>
                    </div>
                    
                    <p class="text-gray-700 text-center">
                        {{ modalType === 'complete' 
                            ? 'Tem certeza que deseja marcar esta venda como concluída?' 
                            : 'Tem certeza que deseja cancelar esta venda?' }}
                    </p>
                </div>

                <!-- Botões do Modal -->
                <div class="flex items-center gap-3 p-6 bg-gray-50 rounded-b-xl">
                    <button @click="closeModal" 
                            class="flex-1 px-4 py-3 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors font-medium">
                        <i class="fas fa-times mr-2"></i>
                        Cancelar
                    </button>
                    <button @click="confirmAction" 
                            :class="modalType === 'complete' 
                                ? 'bg-emerald-600 hover:bg-emerald-700 text-white' 
                                : 'bg-red-600 hover:bg-red-700 text-white'"
                            class="flex-1 px-4 py-3 rounded-lg transition-colors font-medium">
                        <i :class="modalType === 'complete' ? 'fas fa-check mr-2' : 'fas fa-ban mr-2'"></i>
                        {{ modalType === 'complete' ? 'Concluir Venda' : 'Cancelar Venda' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast de notificação -->
        <div v-show="showToast" 
             :class="toastClass"
             class="fixed top-4 right-4 p-4 rounded-lg shadow-lg transition-all duration-300 z-40 flex items-center space-x-3">
            <i :class="toastIcon"></i>
            <span>{{ toastMessage }}</span>
            <button @click="hideToast" class="ml-4 text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js'

// Props
const props = defineProps({
    sales: Object,
    stats: Object,
    customers: Array,
    filters: Object
})

// Estado reativo
const form = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || '',
    customer_id: props.filters?.customer_id || '',
    start_date: props.filters?.start_date || '',
    end_date: props.filters?.end_date || ''
})

// Toast notifications
const showToast = ref(false)
const toastMessage = ref('')
const toastType = ref('success')

// Modal state
const showModal = ref(false)
const modalType = ref('complete') // 'complete' ou 'cancel'
const selectedSale = ref(null)

const toastClass = computed(() => {
    return toastType.value === 'success' 
        ? 'bg-green-600 text-white' 
        : 'bg-red-600 text-white'
})

const toastIcon = computed(() => {
    return toastType.value === 'success' 
        ? 'fas fa-check-circle' 
        : 'fas fa-exclamation-circle'
})

// Métodos
const search = () => {
    router.get('/sales', form, { preserveState: true })
}

const formatCurrency = (amount) => {
    if (!amount) return 'R$ 0,00'
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(amount)
}

const formatDate = (date) => {
    if (!date) return '-'
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
}

const getStatusClass = (status) => {
    const classes = {
        'pending': 'bg-yellow-100 text-yellow-800',
        'completed': 'bg-green-100 text-green-800',
        'cancelled': 'bg-red-100 text-red-800'
    }
    return classes[status] || 'bg-gray-100 text-gray-800'
}

const getStatusLabel = (status) => {
    const labels = {
        'pending': 'Pendente',
        'completed': 'Concluída',
        'cancelled': 'Cancelada'
    }
    return labels[status] || status
}

const getPaymentMethodLabel = (method) => {
    const labels = {
        'cash': 'Dinheiro',
        'card': 'Cartão',
        'pix': 'PIX',
        'bank_transfer': 'Transferência',
        'installment': 'Parcelado'
    }
    return labels[method] || method || '-'
}

const completeSale = (saleId) => {
    const sale = props.sales?.data?.find(s => s.id === saleId)
    if (sale) {
        selectedSale.value = sale
        modalType.value = 'complete'
        showModal.value = true
    }
}

const cancelSale = (saleId) => {
    const sale = props.sales?.data?.find(s => s.id === saleId)
    if (sale) {
        selectedSale.value = sale
        modalType.value = 'cancel'
        showModal.value = true
    }
}

const closeModal = () => {
    showModal.value = false
    selectedSale.value = null
}

const confirmAction = () => {
    const saleId = selectedSale.value?.id
    const endpoint = modalType.value === 'complete' ? 'complete' : 'cancel'
    const successMessage = modalType.value === 'complete' 
        ? 'Venda concluída com sucesso!' 
        : 'Venda cancelada com sucesso!'
    const errorMessage = modalType.value === 'complete' 
        ? 'Erro ao concluir venda' 
        : 'Erro ao cancelar venda'

    router.patch(`/sales/${saleId}/${endpoint}`, {}, {
        onSuccess: () => {
            closeModal()
            showNotification(successMessage, 'success')
        },
        onError: () => {
            closeModal()
            showNotification(errorMessage, 'error')
        }
    })
}

const showNotification = (message, type = 'success') => {
    toastMessage.value = message
    toastType.value = type
    showToast.value = true
    
    setTimeout(() => {
        hideToast()
    }, 3000)
}

const hideToast = () => {
    showToast.value = false
}

// Verificar se existe uma mensagem de sucesso da sessão
onMounted(() => {
    if (window.flash?.success) {
        showNotification(window.flash.success, 'success')
    } else if (window.flash?.error) {
        showNotification(window.flash.error, 'error')
    }
})
</script>