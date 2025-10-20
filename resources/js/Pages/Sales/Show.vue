<template>
    <DesktopLayout title="Detalhes da Venda">
        <div class="max-w-4xl mx-auto">
            <!-- Header -->
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';
            <div class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 mt-1">Detalhes completos da venda {{ sale?.sale_number }}</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <Link href="/sales" class="text-gray-600 hover:text-gray-900 flex items-center space-x-2">
                            <i class="fas fa-arrow-left"></i>
                            <span>Voltar</span>
                        </Link>
                        
                        <Link v-if="sale?.status === 'pending'" 
                              :href="`/sales/${sale?.id}/edit`" 
                              class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg transition-colors flex items-center space-x-2">
                            <i class="fas fa-edit"></i>
                            <span>Editar</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Status e Ações -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <span :class="getStatusClass(sale?.status)" 
                              class="inline-flex px-3 py-1 text-sm font-medium rounded-full">
                            {{ getStatusLabel(sale?.status) }}
                        </span>
                        
                        <div class="text-sm text-gray-600">
                            <span>Criado em {{ formatDate(sale?.created_at) }}</span>
                        </div>
                    </div>

                    <div v-if="sale?.status === 'pending'" class="flex items-center space-x-2">
                        <button @click="completeSale"
                                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors flex items-center space-x-2">
                            <i class="fas fa-check"></i>
                            <span>Concluir</span>
                        </button>
                        
                        <button @click="cancelSale"
                                class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors flex items-center space-x-2">
                            <i class="fas fa-ban"></i>
                            <span>Cancelar</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Informações Gerais -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações Gerais</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500">Cliente</label>
                            <div class="text-gray-900 font-medium">
                                {{ sale?.customer?.name || 'Venda Balcão' }}
                            </div>
                            <div v-if="sale?.customer" class="text-sm text-gray-600">
                                {{ sale.customer.email || sale.customer.phone }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-500">Vendedor</label>
                            <div class="text-gray-900">{{ sale?.user?.name }}</div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-500">Data da Venda</label>
                                <div class="text-gray-900">{{ formatDate(sale?.sale_date) }}</div>
                            </div>
                            
                            <div v-if="sale?.due_date">
                                <label class="block text-sm font-medium text-gray-500">Vencimento</label>
                                <div class="text-gray-900">{{ formatDate(sale.due_date) }}</div>
                            </div>
                        </div>

                        <div v-if="sale?.payment_method">
                            <label class="block text-sm font-medium text-gray-500">Método de Pagamento</label>
                            <div class="text-gray-900">{{ getPaymentMethodLabel(sale.payment_method) }}</div>
                        </div>

                        <div v-if="sale?.notes">
                            <label class="block text-sm font-medium text-gray-500">Observações</label>
                            <div class="text-gray-900">{{ sale.notes }}</div>
                        </div>
                    </div>
                </div>

                <!-- Resumo Financeiro -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Resumo Financeiro</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal:</span>
                            <span class="text-gray-900 font-medium">{{ formatCurrency(sale?.subtotal) }}</span>
                        </div>
                        
                        <div v-if="sale?.discount > 0" class="flex justify-between">
                            <span class="text-gray-600">Desconto:</span>
                            <span class="text-red-600 font-medium">- {{ formatCurrency(sale.discount) }}</span>
                        </div>
                        
                        <div class="border-t pt-3">
                            <div class="flex justify-between text-lg font-bold">
                                <span class="text-gray-900">Total:</span>
                                <span class="text-gray-900">{{ formatCurrency(sale?.total) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Produtos da Venda -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mt-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Produtos</h2>
                
                <div class="overflow-hidden rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Produto
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Categoria
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Quantidade
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Preço Unit.
                                </th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="item in sale?.items" :key="item.id">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ item.product?.name }}</div>
                                    <div v-if="item.product?.sku" class="text-sm text-gray-500">SKU: {{ item.product.sku }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ item.product?.category?.name }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ item.quantity }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ formatCurrency(item.unit_price) }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ formatCurrency(item.quantity * item.unit_price) }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Toast de notificação -->
        <div v-show="showToast" 
             :class="toastClass"
             class="fixed top-4 right-4 p-4 rounded-lg shadow-lg transition-all duration-300 z-50 flex items-center space-x-3">
            <i :class="toastIcon"></i>
            <span>{{ toastMessage }}</span>
            <button @click="hideToast" class="ml-4 text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

// Props
const props = defineProps({
    sale: Object
})

// Toast notifications
const showToast = ref(false)
const toastMessage = ref('')
const toastType = ref('success')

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

const completeSale = () => {
    if (confirm('Confirma a conclusão desta venda?')) {
        router.patch(`/sales/${props.sale.id}/complete`, {}, {
            onSuccess: () => {
                showNotification('Venda concluída com sucesso!', 'success')
                // Atualizar o status na tela sem recarregar
                props.sale.status = 'completed'
            },
            onError: () => {
                showNotification('Erro ao concluir venda', 'error')
            }
        })
    }
}

const cancelSale = () => {
    if (confirm('Confirma o cancelamento desta venda? Esta ação não pode ser desfeita.')) {
        router.patch(`/sales/${props.sale.id}/cancel`, {}, {
            onSuccess: () => {
                showNotification('Venda cancelada com sucesso!', 'success')
                // Atualizar o status na tela sem recarregar
                props.sale.status = 'cancelled'
            },
            onError: () => {
                showNotification('Erro ao cancelar venda', 'error')
            }
        })
    }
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