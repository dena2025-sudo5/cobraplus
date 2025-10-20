<template>
    <DesktopLayout title="Detalhes do Tenant">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';
                <!-- Header com informações básicas -->
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h2 class="text-2xl font-bold text-gray-900">{{ tenant.name }}</h2>
                                <p class="text-gray-600">{{ tenant.email }}</p>
                            </div>
                            <div class="flex items-center space-x-4">
                                <span :class="[
                                    'px-3 py-1 rounded-full text-sm font-medium',
                                    tenant.email_verified_at 
                                        ? 'bg-green-100 text-green-800' 
                                        : 'bg-red-100 text-red-800'
                                ]">
                                    {{ tenant.email_verified_at ? 'Ativo' : 'Inativo' }}
                                </span>
                                <Link 
                                    :href="route('super-admin.tenants.index')"
                                    class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
                                >
                                    Voltar
                                </Link>
                            </div>
                        </div>

                        <!-- Informações gerais -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">Informações Gerais</h3>
                                <div class="space-y-2">
                                    <p><span class="font-medium">Data de Criação:</span> {{ formatDate(tenant.created_at) }}</p>
                                    <p><span class="font-medium">Último Acesso:</span> {{ tenant.last_login_at ? formatDate(tenant.last_login_at) : 'Nunca' }}</p>
                                    <p><span class="font-medium">Total de Equipes:</span> {{ tenant.teams?.length || 0 }}</p>
                                </div>
                            </div>

                            <div class="bg-gray-50 p-4 rounded-lg">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">Plano Atual</h3>
                                <div class="space-y-2">
                                    <p><span class="font-medium">Plano:</span> {{ getCurrentPlan()?.name || 'Sem plano' }}</p>
                                    <p v-if="getCurrentPlan()"><span class="font-medium">Preço:</span> R$ {{ getCurrentPlan().price }}</p>
                                    <p v-if="getCurrentPlan()"><span class="font-medium">Status:</span> 
                                        <span :class="[
                                            'px-2 py-1 rounded text-xs font-medium',
                                            getActiveSubscription()?.status === 'active' 
                                                ? 'bg-green-100 text-green-800' 
                                                : 'bg-yellow-100 text-yellow-800'
                                        ]">
                                            {{ getSubscriptionStatusText() }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            <div class="bg-gray-50 p-4 rounded-lg">
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">Estatísticas</h3>
                                <div class="space-y-2">
                                    <p><span class="font-medium">Total de Usuários:</span> {{ getTotalUsers() }}</p>
                                    <p><span class="font-medium">Equipes Ativas:</span> {{ getActiveTeams() }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Equipes -->
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Equipes</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nome</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Usuários</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plano</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Criada em</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="team in tenant.teams" :key="team.id">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ team.name }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ team.users_count || 0 }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ getTeamPlan(team)?.name || 'Sem plano' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ formatDate(team.created_at) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <button
                                                @click="accessTeam(team)"
                                                class="text-green-600 hover:text-green-900 p-2 rounded-lg hover:bg-green-50"
                                                title="Acessar equipe"
                                            >
                                                <i class="fas fa-sign-in-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
    tenant: Object
})

// Log para debug dos dados do tenant
console.log('TenantDetails: Dados recebidos', {
    tenant_id: props.tenant.id,
    tenant_email: props.tenant.email,
    email_verified_at: props.tenant.email_verified_at,
    tenant_status: props.tenant.email_verified_at ? 'ativo' : 'inativo',
    team_subscriptions: props.tenant.team_subscriptions,
    teams: props.tenant.teams,
    timestamp: new Date().toISOString()
})

const getCurrentPlan = () => {
    const subscription = props.tenant.team_subscriptions?.find(sub => ['active', 'trial'].includes(sub.status))
    return subscription?.plan || null
}

const getActiveSubscription = () => {
    return props.tenant.team_subscriptions?.find(sub => ['active', 'trial'].includes(sub.status)) || null
}

const getSubscriptionStatusText = () => {
    const subscription = getActiveSubscription()
    if (!subscription) return 'Inativo'
    
    switch (subscription.status) {
        case 'active':
            return 'Ativo'
        case 'inactive':
            return 'Inativo'
        case 'suspended':
            return 'Suspenso'
        case 'cancelled':
            return 'Cancelado'
        default:
            return subscription.status
    }
}

const getTotalUsers = () => {
    return props.tenant.teams?.reduce((total, team) => total + (team.users_count || 0), 0) || 0
}

const getActiveTeams = () => {
    return props.tenant.teams?.length || 0
}

const getTeamPlan = (team) => {
    const subscription = team.team_subscriptions?.find(sub => sub.status === 'active')
    return subscription?.plan || null
}

const formatDate = (date) => {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
}

const accessTeam = (team) => {
    router.post(route('super-admin.teams.access', team.id))
}
</script>