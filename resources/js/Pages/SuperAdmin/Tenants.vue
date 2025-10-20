<template>
    <DesktopLayout title="Gerenciar Tenants">
        <!-- Flash Messages -->
        <div v-if="page.props.flash.success" class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';
            <strong class="font-bold">Sucesso!</strong>
            <span class="block sm:inline">{{ page.props.flash.success }}</span>
        </div>
        
        <div v-if="page.props.flash.error" class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <strong class="font-bold">Erro!</strong>
            <span class="block sm:inline">{{ page.props.flash.error }}</span>
        </div>
        
        <div class="py-6">
            <!-- Header com botões de ação -->
            <div class="mb-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Gerenciar Tenants</h1>
                        <p class="text-gray-600 mt-1">Gerencie todos os tenants do sistema</p>
                    </div>
                    <div class="flex space-x-2">
                        <Link :href="route('super-admin.dashboard')" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                            ← Dashboard
                        </Link>
                        <Link :href="route('super-admin.tenants.create')" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            + Criar Tenant
                        </Link>
                    </div>
                </div>
            </div>
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Filtros -->
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                                <input 
                                    v-model="filters.search" 
                                    type="text" 
                                    placeholder="Nome ou email..."
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                <select 
                                    v-model="filters.status" 
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Todos</option>
                                    <option value="active">Ativos</option>
                                    <option value="inactive">Inativos</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Plano</label>
                                <select 
                                    v-model="filters.plan" 
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Todos os planos</option>
                                    <option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
                                </select>
                            </div>
                            <div class="flex items-end">
                                <button 
                                    @click="clearFilters" 
                                    class="w-full bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
                                >
                                    Limpar Filtros
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Tenants -->
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            Tenants ({{ filteredTenants.length }})
                        </h3>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Tenant
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                                        Status
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                                        Equipes
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                                        Plano
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">
                                        Criado em
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Ações
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="tenant in filteredTenants" :key="tenant.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-bold mr-3">
                                                {{ getInitials(tenant.name) }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">{{ tenant.name }}</div>
                                                <div class="text-sm text-gray-500">{{ tenant.email }}</div>
                                            </div>
                                        </div>
                                        <!-- Mobile details card -->
                                        <div class="md:hidden mt-3 space-y-2">
                                            <div class="flex items-center flex-wrap gap-2">
                                                <span :class="getStatusClass(tenant)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                                                    <i class="fas fa-circle mr-1"></i>
                                                    {{ getStatusText(tenant) }}
                                                </span>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                    <i class="fas fa-users mr-1"></i>
                                                    {{ tenant.teams?.length || 0 }} equipes
                                                </span>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                    <i class="fas fa-user-friends mr-1"></i>
                                                    {{ getTotalMembers(tenant) }} membros
                                                </span>
                                            </div>
                                            <div class="flex items-center flex-wrap gap-2">
                                                <span v-if="getCurrentPlan(tenant)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                    <i class="fas fa-layer-group mr-1"></i>
                                                    {{ getCurrentPlan(tenant).name }} (R$ {{ getCurrentPlan(tenant).price }}/mês)
                                                </span>
                                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                                    <i class="fas fa-layer-group mr-1"></i>
                                                    Sem plano
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                Criado em: {{ formatDate(tenant.created_at) }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap hidden md:table-cell">
                                        <span :class="getStatusClass(tenant)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full">
                                            {{ getStatusText(tenant) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 hidden md:table-cell">
                                        <div class="flex flex-col">
                                            <span class="font-medium">{{ tenant.teams?.length || 0 }} equipes</span>
                                            <span class="text-gray-500">{{ getTotalMembers(tenant) }} membros</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 hidden md:table-cell">
                                        <div v-if="getCurrentPlan(tenant)">
                                            <div class="font-medium">{{ getCurrentPlan(tenant).name }}</div>
                                            <div class="text-gray-500">R$ {{ getCurrentPlan(tenant).price }}/mês</div>
                                        </div>
                                        <div v-else class="text-gray-400">Sem plano</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">
                                        {{ formatDate(tenant.created_at) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Dropdown align="right" width="48">
                                            <template #trigger>
                                                <button class="inline-flex items-center px-4 py-2.5 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 bg-gradient-to-r from-white to-gray-50 hover:from-gray-50 hover:to-gray-100 hover:border-gray-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1 transition-all duration-200 ease-in-out group">
                                                    <i class="fas fa-cog mr-2 text-gray-500 group-hover:text-gray-700 transition-colors duration-200"></i>
                                                    Ações
                                                    <svg class="ml-2 -mr-0.5 h-4 w-4 text-gray-400 group-hover:text-gray-600 transition-all duration-200 group-hover:rotate-180" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                                    </svg>
                                                </button>
                                            </template>
                                            
                                            <template #content>
                                                <DropdownLink :href="route('super-admin.tenants.show', tenant.id)">
                                                    <i class="fas fa-eye mr-2 text-blue-600"></i>
                                                    Ver detalhes
                                                </DropdownLink>
                                                
                                                <DropdownLink 
                                                    v-if="tenant.teams?.length > 0"
                                                    as="button"
                                                    @click="accessTeam(tenant)"
                                                >
                                                    <i class="fas fa-sign-in-alt mr-2 text-green-600"></i>
                                                    Acessar equipe
                                                </DropdownLink>
                                                
                                                <DropdownLink 
                                                    as="button"
                                                    @click="toggleStatus(tenant)"
                                                >
                                                    <i :class="[
                                                        'mr-2',
                                                        tenant.email_verified_at 
                                                            ? 'fas fa-ban text-red-600' 
                                                            : 'fas fa-check text-green-600'
                                                    ]"></i>
                                                    {{ tenant.email_verified_at ? 'Desativar tenant' : 'Ativar tenant' }}
                                                </DropdownLink>
                                                
                                                <div class="my-1 border-t border-gray-100/60"></div>
                                                
                                                <DropdownLink 
                                                    as="button"
                                                    @click="openChangePasswordModal(tenant)"
                                                >
                                                    <i class="fas fa-key mr-2 text-blue-600"></i>
                                                    Alterar senha
                                                </DropdownLink>
                                                
                                                <DropdownLink 
                                                    as="button"
                                                    @click="openAddPlanModal(tenant)"
                                                >
                                                    <i class="fas fa-plus-circle mr-2 text-purple-600"></i>
                                                    Adicionar plano
                                                </DropdownLink>
                                                
                                                <div class="my-1 border-t border-gray-100/60"></div>
                                                
                                                <DropdownLink 
                                                    as="button"
                                                    @click="confirmDelete(tenant)"
                                                >
                                                    <i class="fas fa-trash mr-2 text-red-600"></i>
                                                    Excluir tenant
                                                </DropdownLink>
                                            </template>
                                        </Dropdown>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div v-if="filteredTenants.length === 0" class="text-center py-8">
                            <div class="text-gray-500">Nenhum tenant encontrado</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmação de Exclusão -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mt-2">Confirmar Exclusão</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">
                            Tem certeza que deseja excluir o tenant <strong>{{ tenantToDelete?.name }}</strong>? 
                            Esta ação não pode ser desfeita.
                        </p>
                    </div>
                    <div class="flex justify-center space-x-4 mt-4">
                        <button 
                            @click="showDeleteModal = false" 
                            class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-400"
                        >
                            Cancelar
                        </button>
                        <button 
                            @click="deleteTenant" 
                            class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700"
                        >
                            Excluir
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Alterar Senha -->
        <div v-if="showPasswordModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 text-center mb-4">Alterar Senha</h3>
                    <p class="text-sm text-gray-600 text-center mb-4">
                        Alterando senha para: <strong>{{ selectedTenant?.name }}</strong>
                    </p>
                    <form @submit.prevent="changePassword">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nova Senha</label>
                            <input
                                v-model="passwordForm.password"
                                type="password"
                                required
                                minlength="8"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Digite a nova senha"
                            >
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Confirmar Senha</label>
                            <input
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                required
                                minlength="8"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Confirme a nova senha"
                            >
                        </div>
                        <div class="flex justify-center space-x-4">
                            <button
                                type="button"
                                @click="closePasswordModal"
                                class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="px-4 py-2 bg-blue-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
                            >
                                {{ passwordForm.processing ? 'Alterando...' : 'Alterar Senha' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal de Adicionar Plano -->
        <div v-if="showPlanModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 text-center mb-4">Adicionar Plano</h3>
                    <p class="text-sm text-gray-600 text-center mb-4">
                        Adicionando plano para: <strong>{{ selectedTenant?.name }}</strong>
                    </p>
                    <form @submit.prevent="addPlan">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Plano</label>
                            <select
                                v-model="planForm.plan_id"
                                required
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Selecione um plano</option>
                                <option v-for="plan in plans" :key="plan.id" :value="plan.id">
                                    {{ plan.name }} - R$ {{ plan.price }}/mês
                                </option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Duração (meses)</label>
                            <select
                                v-model="planForm.duration_months"
                                required
                                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Selecione a duração</option>
                                <option value="1">1 mês</option>
                                <option value="3">3 meses</option>
                                <option value="6">6 meses</option>
                                <option value="12">12 meses</option>
                            </select>
                        </div>
                        <div class="flex justify-center space-x-4">
                            <button
                                type="button"
                                @click="closePlanModal"
                                class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="planForm.processing"
                                class="px-4 py-2 bg-purple-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 disabled:opacity-50"
                            >
                                {{ planForm.processing ? 'Adicionando...' : 'Adicionar Plano' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import Dropdown from '@/Components/Dropdown.vue'
import DropdownLink from '@/Components/DropdownLink.vue'

const page = usePage()

const props = defineProps({
    tenants: Array,
    plans: Array
})

// Watcher para monitorar mensagens flash
watch(() => page.props.flash, (newFlash) => {
    // Flash message handling logic can be added here if needed
}, { deep: true })

const filters = ref({
    search: '',
    status: '',
    plan: ''
})

const showDeleteModal = ref(false)
const tenantToDelete = ref(null)
const showPasswordModal = ref(false)
const showPlanModal = ref(false)
const selectedTenant = ref(null)

const passwordForm = ref({
    password: '',
    password_confirmation: '',
    processing: false
})

const planForm = ref({
    plan_id: '',
    duration_months: '',
    processing: false
})

const filteredTenants = computed(() => {
    let filtered = props.tenants

    if (filters.value.search) {
        const search = filters.value.search.toLowerCase()
        filtered = filtered.filter(tenant => 
            tenant.name.toLowerCase().includes(search) || 
            tenant.email.toLowerCase().includes(search)
        )
    }

    if (filters.value.status) {
        filtered = filtered.filter(tenant => {
            const isActive = tenant.email_verified_at !== null
            return filters.value.status === 'active' ? isActive : !isActive
        })
    }

    if (filters.value.plan) {
        filtered = filtered.filter(tenant => {
            const currentPlan = getCurrentPlan(tenant)
            return currentPlan && currentPlan.id == filters.value.plan
        })
    }

    return filtered
})

const getInitials = (name) => {
    return name.split(' ').map(word => word.charAt(0)).join('').toUpperCase().substring(0, 2)
}

const getStatusClass = (tenant) => {
    return tenant.email_verified_at 
        ? 'bg-green-100 text-green-800' 
        : 'bg-red-100 text-red-800'
}

const getStatusText = (tenant) => {
    return tenant.email_verified_at ? 'Ativo' : 'Inativo'
}

const getTotalMembers = (tenant) => {
    return tenant.teams?.reduce((total, team) => total + (team.users_count || 0), 0) || 0
}

const getCurrentPlan = (tenant) => {
    const subscription = tenant.team_subscriptions?.find(sub => ['active', 'trial'].includes(sub.status))
    return subscription?.plan || null
}

const formatDate = (date) => {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
}

const clearFilters = () => {
    filters.value = {
        search: '',
        status: '',
        plan: ''
    }
}

const accessTeam = (tenant) => {
    if (tenant.teams?.length > 0) {
        router.post(route('super-admin.teams.access', tenant.teams[0].id), {}, {
            preserveState: false,
            preserveScroll: false
        });
    }
}

const toggleStatus = (tenant) => {
    router.patch(route('super-admin.tenants.toggle-status', tenant.id), {}, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            // Recarregar a página para garantir dados atualizados
            window.location.reload();
        }
    });
}

const confirmDelete = (tenant) => {
    tenantToDelete.value = tenant
    showDeleteModal.value = true
}

const deleteTenant = () => {
    if (tenantToDelete.value) {
        router.delete(route('super-admin.tenants.destroy', tenantToDelete.value.id), {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                showDeleteModal.value = false
                tenantToDelete.value = null
            }
        })
    }
}

const openChangePasswordModal = (tenant) => {
    selectedTenant.value = tenant
    passwordForm.value = {
        password: '',
        password_confirmation: '',
        processing: false
    }
    showPasswordModal.value = true
}

const closePasswordModal = () => {
    showPasswordModal.value = false
    selectedTenant.value = null
    passwordForm.value = {
        password: '',
        password_confirmation: '',
        processing: false
    }
}

const changePassword = () => {
    if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
        alert('As senhas não coincidem!')
        return
    }

    passwordForm.value.processing = true

    router.patch(route('super-admin.tenants.change-password', selectedTenant.value.id), {
        password: passwordForm.value.password,
        password_confirmation: passwordForm.value.password_confirmation
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            closePasswordModal()
        },
        onError: (errors) => {
            passwordForm.value.processing = false
            console.error('Erro ao alterar senha:', errors)
        },
        onFinish: () => {
            passwordForm.value.processing = false
        }
    })
}

const openAddPlanModal = (tenant) => {
    selectedTenant.value = tenant
    planForm.value = {
        plan_id: '',
        duration_months: '',
        processing: false
    }
    showPlanModal.value = true
}

const closePlanModal = () => {
    showPlanModal.value = false
    selectedTenant.value = null
    planForm.value = {
        plan_id: '',
        duration_months: '',
        processing: false
    }
}

const addPlan = () => {
    planForm.value.processing = true

    router.post(route('super-admin.tenants.add-plan', selectedTenant.value.id), {
        plan_id: planForm.value.plan_id,
        duration_months: planForm.value.duration_months
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            closePlanModal()
        },
        onError: (errors) => {
            planForm.value.processing = false
            console.error('Erro ao adicionar plano:', errors)
        },
        onFinish: () => {
            planForm.value.processing = false
        }
    })
}
</script>