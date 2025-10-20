<template>
  <DesktopLayout title="Relatórios Globais">
    <div class="max-w-7xl mx-auto p-6 space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Relatórios Globais</h1>
          <p class="text-gray-600 mt-1">Acompanhe métricas gerais do sistema e tendências.</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors">
            <i class="fas fa-download mr-2"></i>Exportar CSV
          </button>
          <button class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium py-2 px-4 rounded-lg border border-gray-200 transition-colors">
            <i class="fas fa-sync mr-2"></i>Atualizar dados
          </button>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
              <i class="fas fa-chart-line text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Receita (últimos 12 meses)</div>
              <div class="text-xl font-bold text-gray-900">{{ getRevenueTotal(reports?.revenue_by_month) }}</div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
              <i class="fas fa-users text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Novos usuários (12m)</div>
              <div class="text-xl font-bold text-gray-900">{{ getUsersGrowthTotal(reports?.users_growth) }}</div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-purple-500 rounded-full flex items-center justify-center">
              <i class="fas fa-building text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Tenants ativos (top 5)</div>
              <div class="text-xl font-bold text-gray-900">{{ (reports?.most_active_tenants?.length || 0) }}</div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-indigo-500 rounded-full flex items-center justify-center">
              <i class="fas fa-tags text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Planos ativos</div>
              <div class="text-xl font-bold text-gray-900">{{ getActivePlansCount(reports?.subscription_distribution) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Detailed Sections -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Receita por mês</h2>
            <p class="text-sm text-gray-500">Resumo de faturamento nos últimos meses.</p>
          </div>
          <div class="p-6">
            <div v-if="Array.isArray(reports?.revenue_by_month)" class="space-y-2">
              <div v-for="item in reports.revenue_by_month" :key="item.month" class="flex items-center justify-between">
                <span class="text-gray-700">{{ formatMonth(item.month) }}</span>
                <span class="font-medium text-gray-900">{{ formatCurrency(item.total) }}</span>
              </div>
            </div>
            <div v-else class="text-sm text-gray-600">Sem dados disponíveis.</div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Crescimento de usuários</h2>
            <p class="text-sm text-gray-500">Novos cadastros por mês.</p>
          </div>
          <div class="p-6">
            <div v-if="Array.isArray(reports?.users_growth)" class="space-y-2">
              <div v-for="item in reports.users_growth" :key="item.month" class="flex items-center justify-between">
                <span class="text-gray-700">{{ formatMonth(item.month) }}</span>
                <span class="font-medium text-gray-900">{{ item.count }}</span>
              </div>
            </div>
            <div v-else class="text-sm text-gray-600">Sem dados disponíveis.</div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Tenants mais ativos</h2>
            <p class="text-sm text-gray-500">Top tenants por atividade.</p>
          </div>
          <div class="p-6">
            <div v-if="Array.isArray(reports?.most_active_tenants)" class="space-y-3">
              <div v-for="tenant in reports.most_active_tenants" :key="tenant.id" class="flex items-center justify-between p-3 bg-gray-50 rounded">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center font-bold">{{ getInitials(tenant.name) }}</div>
                  <div>
                    <div class="font-medium text-gray-900">{{ tenant.name }}</div>
                    <div class="text-xs text-gray-500">{{ tenant.email }}</div>
                  </div>
                </div>
                <div class="text-sm font-medium text-gray-900">{{ tenant.activity_score || 0 }}</div>
              </div>
            </div>
            <div v-else class="text-sm text-gray-600">Sem dados disponíveis.</div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Distribuição de assinaturas</h2>
            <p class="text-sm text-gray-500">Planos e quantidade de assinaturas.</p>
          </div>
          <div class="p-6">
            <div v-if="Array.isArray(reports?.subscription_distribution)" class="space-y-2">
              <div v-for="item in reports.subscription_distribution" :key="item.plan" class="flex items-center justify-between">
                <span class="text-gray-700">{{ item.plan }}</span>
                <span class="font-medium text-gray-900">{{ item.count }}</span>
              </div>
            </div>
            <div v-else class="text-sm text-gray-600">Sem dados disponíveis.</div>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
  </template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
  reports: Object,
})

const getInitials = (name) => {
  if (!name) return '?'
  return name.split(' ').map(w => w[0]).join('').toUpperCase().substring(0,2)
}

const formatMonth = (month) => {
  if (!month) return '-'
  const [year, monthNum] = String(month).split('-')
  const names = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez']
  return `${names[parseInt(monthNum) - 1] || '-'} ${year}`
}

const formatCurrency = (value) => {
  const num = Number(value) || 0
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(num)
}

const getRevenueTotal = (arr) => {
  if (!Array.isArray(arr)) return formatCurrency(0)
  const total = arr.reduce((sum, it) => sum + (Number(it.total)||0), 0)
  return formatCurrency(total)
}

const getUsersGrowthTotal = (arr) => {
  if (!Array.isArray(arr)) return 0
  return arr.reduce((sum, it) => sum + (Number(it.count)||0), 0)
}

const getActivePlansCount = (arr) => {
  if (!Array.isArray(arr)) return 0
  return arr.length
}
</script>