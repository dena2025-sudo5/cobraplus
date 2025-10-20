<template>
    <DesktopLayout title="Nova Venda">
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 mt-1">Crie uma nova venda no sistema</p>
                    </div>
                    <Link href="/sales" class="text-gray-600 hover:text-gray-900 flex items-center space-x-2">
                        <i class="fas fa-arrow-left"></i>
                        <span>Voltar</span>
                    </Link>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Informações Gerais -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Informações da Venda</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Cliente -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Cliente</label>
                            <select v-model="form.customer_id" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Selecione um cliente (ou deixe vazio para venda balcão)</option>
                                <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                    {{ customer.name }}
                                </option>
                            </select>
                            <div v-if="errors.customer_id" class="text-red-600 text-sm mt-1">{{ errors.customer_id }}</div>
                        </div>

                        <!-- Data da Venda -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Data da Venda *</label>
                            <input v-model="form.sale_date" 
                                   type="date" 
                                   required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div v-if="errors.sale_date" class="text-red-600 text-sm mt-1">{{ errors.sale_date }}</div>
                        </div>

                        <!-- Data de Vencimento -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Data de Vencimento</label>
                            <input v-model="form.due_date" 
                                   type="date" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div v-if="errors.due_date" class="text-red-600 text-sm mt-1">{{ errors.due_date }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                        <!-- Método de Pagamento -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Método de Pagamento</label>
                            <select v-model="form.payment_method" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Selecione o método</option>
                                <option value="cash">Dinheiro (à vista)</option>
                                <option value="card">Cartão (à vista)</option>
                                <option value="pix">PIX (à vista)</option>
                                <option value="bank_transfer">Transferência (à vista)</option>
                                <option value="credit">A Prazo</option>
                                <option value="installment">Parcelado</option>
                            </select>
                            <div v-if="errors.payment_method" class="text-red-600 text-sm mt-1">{{ errors.payment_method }}</div>
                        </div>

                        <!-- Dias até Vencimento (aparece somente se "a prazo") -->
                        <div v-show="form.payment_method === 'credit'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Dias até Vencimento *</label>
                            <input v-model="form.days_until_due" 
                                   type="number" 
                                   min="1"
                                   max="365"
                                   placeholder="Ex: 30"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <small class="text-gray-500">Vencimento: {{ calculateDueDate() }}</small>
                            <div v-if="errors.days_until_due" class="text-red-600 text-sm mt-1">{{ errors.days_until_due }}</div>
                        </div>

                        <!-- Número de Parcelas (aparece somente se parcelado) -->
                        <div v-show="form.payment_method === 'installment'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Número de Parcelas *</label>
                            <input v-model="form.installments" 
                                   type="number" 
                                   min="2"
                                   max="240"
                                   placeholder="Ex: 12"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div v-if="errors.installments" class="text-red-600 text-sm mt-1">{{ errors.installments }}</div>
                        </div>

                        <!-- Ciclo entre Parcelas em Dias (aparece somente se parcelado) -->
                        <div v-show="form.payment_method === 'installment'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Ciclo entre Parcelas (dias) *</label>
                            <input v-model="form.installment_cycle_days" 
                                   type="number" 
                                   min="1"
                                   max="365"
                                   placeholder="Ex: 30"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <small class="text-gray-500">Intervalo de dias entre cada parcela</small>
                            <div v-if="errors.installment_cycle_days" class="text-red-600 text-sm mt-1">{{ errors.installment_cycle_days }}</div>
                        </div>

                        <!-- Desconto -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Desconto (R$)</label>
                            <input v-model="form.discount" 
                                   type="number" 
                                   step="0.01"
                                   min="0"
                                   placeholder="0,00"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div v-if="errors.discount" class="text-red-600 text-sm mt-1">{{ errors.discount }}</div>
                        </div>
                    </div>

                    <!-- Observações -->
                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Observações</label>
                        <textarea v-model="form.notes" 
                                  rows="3" 
                                  placeholder="Observações sobre a venda..."
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                        <div v-if="errors.notes" class="text-red-600 text-sm mt-1">{{ errors.notes }}</div>
                    </div>
                </div>

                <!-- Produtos da Venda -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Produtos da Venda</h2>
                        <button type="button" 
                                @click="addItem"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Adicionar Produto</span>
                        </button>
                    </div>

                    <!-- Lista de Itens -->
                    <div class="space-y-4">
                        <div v-for="(item, index) in form.items" :key="index" 
                             class="p-3 sm:p-4 border border-gray-200 rounded-lg">
                            <!-- Layout Responsivo com Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-start lg:items-center">
                                <!-- Produto - Full width em mobile, 2 cols em tablet, 5 cols em desktop -->
                                <div class="sm:col-span-2 lg:col-span-5">
                                    <label class="block text-xs font-medium text-gray-600 mb-1 lg:hidden">Produto</label>
                                    <select v-model="item.product_id" 
                                            @change="updateItemPrice(index)"
                                            class="w-full px-3 py-2 text-sm sm:text-base border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Selecione o produto</option>
                                        <option v-for="product in products" :key="product.id" :value="product.id">
                                            {{ product.name }} - {{ formatCurrency(product.price) }}
                                        </option>
                                    </select>
                                    <div v-if="errors[`items.${index}.product_id`]" class="text-red-600 text-xs mt-1">
                                        {{ errors[`items.${index}.product_id`] }}
                                    </div>
                                </div>

                                <!-- Quantidade -->
                                <div class="lg:col-span-2">
                                    <label class="block text-xs font-medium text-gray-600 mb-1 lg:hidden">Quantidade</label>
                                    <input v-model="item.quantity" 
                                           type="number" 
                                           min="1"
                                           placeholder="Qtd"
                                           @input="calculateItemTotal(index)"
                                           class="w-full px-3 py-2 text-sm sm:text-base border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <div v-if="errors[`items.${index}.quantity`]" class="text-red-600 text-xs mt-1">
                                        {{ errors[`items.${index}.quantity`] }}
                                    </div>
                                </div>

                                <!-- Preço Unitário -->
                                <div class="lg:col-span-2">
                                    <label class="block text-xs font-medium text-gray-600 mb-1 lg:hidden">Preço Unit.</label>
                                    <input v-model="item.unit_price" 
                                           type="number" 
                                           step="0.01"
                                           min="0"
                                           placeholder="Preço"
                                           @input="calculateItemTotal(index)"
                                           class="w-full px-3 py-2 text-sm sm:text-base border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <div v-if="errors[`items.${index}.unit_price`]" class="text-red-600 text-xs mt-1">
                                        {{ errors[`items.${index}.unit_price`] }}
                                    </div>
                                </div>

                                <!-- Total do Item -->
                                <div class="lg:col-span-2">
                                    <label class="block text-xs font-medium text-gray-600 mb-1 lg:hidden">Total</label>
                                    <input :value="formatCurrency(getItemTotal(index))" 
                                           readonly
                                           class="w-full px-3 py-2 text-sm sm:text-base border border-gray-300 rounded-lg bg-gray-50 text-gray-700 font-semibold">
                                </div>

                                <!-- Remover - Botão responsivo -->
                                <div class="lg:col-span-1 flex items-end lg:items-center justify-end lg:justify-center">
                                    <button type="button" 
                                            @click="removeItem(index)"
                                            class="text-red-600 hover:text-red-900 transition-colors p-2 hover:bg-red-50 rounded-lg">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mensagem quando não há itens -->
                    <div v-if="!form.items.length" class="text-center py-8 text-gray-500">
                        <i class="fas fa-box-open text-4xl mb-2"></i>
                        <p>Nenhum produto adicionado. Clique em "Adicionar Produto" para começar.</p>
                    </div>

                    <div v-if="errors.items" class="text-red-600 text-sm mt-2">{{ errors.items }}</div>
                </div>

                <!-- Resumo da Venda -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Resumo da Venda</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal:</span>
                            <span class="font-medium">{{ formatCurrency(subtotal) }}</span>
                        </div>
                        
                        <div class="flex justify-between text-gray-600">
                            <span>Desconto:</span>
                            <span class="font-medium text-red-600">- {{ formatCurrency(form.discount || 0) }}</span>
                        </div>
                        
                        <div class="border-t pt-3">
                            <div class="flex justify-between text-lg font-bold text-gray-900">
                                <span>Total:</span>
                                <span>{{ formatCurrency(total) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botões de Ação -->
                <div class="flex justify-end space-x-4">
                    <Link href="/sales" 
                          class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancelar
                    </Link>
                    <button type="submit" 
                            :disabled="processing"
                            class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors disabled:opacity-50">
                        <span v-if="processing">Salvando...</span>
                        <span v-else>Salvar Venda</span>
                    </button>
                </div>
            </form>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

// Props
const props = defineProps({
    customers: Array,
    products: Array,
    errors: Object
})

// Form
const form = useForm({
    customer_id: '',
    sale_date: new Date().toISOString().split('T')[0],
    due_date: '',
    payment_method: '',
    installments: null,
    days_until_due: null,
    installment_cycle_days: 30,
    discount: 0,
    notes: '',
    items: []
})

// Estado reativo
const processing = ref(false)

// Computed
const subtotal = computed(() => {
    return form.items.reduce((sum, item) => {
        return sum + (parseFloat(item.quantity || 0) * parseFloat(item.unit_price || 0))
    }, 0)
})

const total = computed(() => {
    return Math.max(0, subtotal.value - parseFloat(form.discount || 0))
})

// Métodos
const addItem = () => {
    form.items.push({
        product_id: '',
        quantity: 1,
        unit_price: 0
    })
}

const removeItem = (index) => {
    form.items.splice(index, 1)
}

const updateItemPrice = (index) => {
    const item = form.items[index]
    const product = props.products.find(p => p.id == item.product_id)
    if (product) {
        item.unit_price = product.price
    }
}

const calculateItemTotal = (index) => {
    // Força a recalculação dos computeds
}

const getItemTotal = (index) => {
    const item = form.items[index]
    return parseFloat(item.quantity || 0) * parseFloat(item.unit_price || 0)
}

const formatCurrency = (amount) => {
    if (!amount) return 'R$ 0,00'
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(amount)
}

const calculateDueDate = () => {
    if (!form.sale_date || !form.days_until_due) {
        return '-'
    }
    
    const saleDate = new Date(form.sale_date)
    const dueDate = new Date(saleDate)
    dueDate.setDate(dueDate.getDate() + parseInt(form.days_until_due))
    
    return dueDate.toLocaleDateString('pt-BR')
}

const submit = () => {
    processing.value = true
    form.post('/sales', {
        onFinish: () => {
            processing.value = false
        }
    })
}

// Inicializar com um item
addItem()
</script>