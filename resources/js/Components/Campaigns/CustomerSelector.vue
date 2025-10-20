<template>
    <div class="space-y-4">
        <!-- Filtros -->
        <div class="bg-gray-50 p-4 rounded-lg">
            <h3 class="text-sm font-medium text-gray-900 mb-3">Filtros de Seleção</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Buscar</label>
                    <input 
                        v-model="filters.search"
                        @input="debouncedSearch"
                        type="text" 
                        placeholder="Nome ou telefone..."
                        class="w-full text-sm border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    />
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Status</label>
                    <select 
                        v-model="filters.status"
                        @change="loadCustomers"
                        class="w-full text-sm border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    >
                        <option value="">Todos</option>
                        <option value="active">Ativos</option>
                        <option value="inactive">Inativos</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Ordenar por</label>
                    <select 
                        v-model="filters.order_by"
                        @change="loadCustomers"
                        class="w-full text-sm border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    >
                        <option value="name">Nome</option>
                        <option value="created_at">Data Cadastro</option>
                        <option value="phone">Telefone</option>
                    </select>
                </div>
            </div>

            <div class="mt-3 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <button 
                        @click="selectAll"
                        type="button"
                        class="text-sm text-emerald-600 hover:text-emerald-800"
                    >
                        Selecionar Todos
                    </button>
                    <button 
                        @click="deselectAll"
                        type="button"
                        class="text-sm text-gray-600 hover:text-gray-800"
                    >
                        Desmarcar Todos
                    </button>
                </div>
                
                <div class="text-sm text-gray-600">
                    {{ selectedCustomers.length }} / {{ customers.length }} selecionados
                </div>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center py-8">
            <i class="fas fa-spinner fa-spin text-2xl text-gray-400"></i>
            <p class="text-gray-600 mt-2">Carregando clientes...</p>
        </div>

        <!-- Lista de Clientes -->
        <div v-else-if="customers.length > 0" class="space-y-2 max-h-96 overflow-y-auto">
            <div 
                v-for="customer in customers" 
                :key="customer.id"
                class="flex items-center p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors"
            >
                <input 
                    :id="`customer-${customer.id}`"
                    v-model="selectedCustomers"
                    :value="customer"
                    type="checkbox"
                    class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
                />
                
                <label 
                    :for="`customer-${customer.id}`"
                    class="ml-3 flex-1 cursor-pointer"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ customer.name }}</p>
                            <p class="text-xs text-gray-600">{{ customer.phone }}</p>
                            <p v-if="customer.email" class="text-xs text-gray-500">{{ customer.email }}</p>
                        </div>
                        
                        <div class="text-right">
                            <span 
                                :class="customer.status === 'active' ? 'text-emerald-600 bg-emerald-100' : 'text-gray-600 bg-gray-100'"
                                class="inline-flex px-2 py-1 text-xs font-medium rounded-full"
                            >
                                {{ customer.status === 'active' ? 'Ativo' : 'Inativo' }}
                            </span>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <!-- Estado Vazio -->
        <div v-else class="text-center py-8">
            <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
            <p class="text-gray-600">Nenhum cliente encontrado</p>
            <p class="text-gray-500 text-sm mt-1">Tente ajustar os filtros ou cadastrar novos clientes</p>
        </div>

        <!-- Paginação -->
        <div v-if="pagination && pagination.last_page > 1" class="flex justify-center">
            <nav class="flex items-center space-x-2">
                <button 
                    @click="changePage(pagination.current_page - 1)"
                    :disabled="pagination.current_page <= 1"
                    class="px-3 py-2 text-sm border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    Anterior
                </button>

                <span class="px-3 py-2 text-sm text-gray-600">
                    Página {{ pagination.current_page }} de {{ pagination.last_page }}
                </span>

                <button 
                    @click="changePage(pagination.current_page + 1)"
                    :disabled="pagination.current_page >= pagination.last_page"
                    class="px-3 py-2 text-sm border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    Próxima
                </button>
            </nav>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        initialCustomers: {
            type: Array,
            default: () => []
        }
    },

    emits: ['customers-selected'],

    data() {
        return {
            loading: false,
            customers: [],
            selectedCustomers: [...this.initialCustomers],
            pagination: null,
            
            filters: {
                search: '',
                status: '',
                order_by: 'name',
                page: 1
            }
        }
    },

    mounted() {
        this.loadCustomers()
        this.debouncedSearch = this.debounce(this.loadCustomers, 500)
    },

    watch: {
        selectedCustomers: {
            handler(newVal) {
                this.$emit('customers-selected', newVal)
            },
            deep: true
        }
    },

    methods: {
        async loadCustomers() {
            this.loading = true
            
            try {
                const params = new URLSearchParams({
                    search: this.filters.search,
                    status: this.filters.status,
                    order_by: this.filters.order_by,
                    page: this.filters.page
                })

                const response = await axios.get(`/campaigns/customers/search?${params}`)
                
                // A resposta agora vem em response.data.data (que é o objeto paginado)
                const paginatedData = response.data.data
                
                this.customers = paginatedData.data // Os clientes estão em data.data
                this.pagination = {
                    current_page: paginatedData.current_page,
                    last_page: paginatedData.last_page,
                    total: paginatedData.total
                }
                
            } catch (error) {
                console.error('Erro ao carregar clientes:', error)
            } finally {
                this.loading = false
            }
        },

        changePage(page) {
            if (page >= 1 && page <= this.pagination.last_page) {
                this.filters.page = page
                this.loadCustomers()
            }
        },

        selectAll() {
            this.selectedCustomers = [...this.customers]
        },

        deselectAll() {
            this.selectedCustomers = []
        },

        debounce(func, wait) {
            let timeout
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout)
                    func(...args)
                }
                clearTimeout(timeout)
                timeout = setTimeout(later, wait)
            }
        }
    }
}
</script>