<template>
  <DesktopLayout title="Configurações do Sistema">
    <div class="max-w-7xl mx-auto p-6 space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Configurações do Sistema</h1>
          <p class="text-gray-600 mt-1">Ajuste definições globais e acompanhe a saúde do ambiente.</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors">
            <i class="fas fa-save mr-2"></i>Salvar alterações
          </button>
          <button class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium py-2 px-4 rounded-lg border border-gray-200 transition-colors">
            <i class="fas fa-sync mr-2"></i>Atualizar métricas
          </button>
        </div>
      </div>

      <!-- Summary metrics -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-indigo-500 rounded-full flex items-center justify-center">
              <i class="fas fa-database text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Banco de dados</div>
              <div class="text-xl font-bold text-gray-900">{{ settings?.database?.size || '—' }}</div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
              <i class="fas fa-hdd text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Armazenamento utilizado</div>
              <div class="text-xl font-bold text-gray-900">{{ settings?.storage?.used || '—' }}</div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
              <i class="fas fa-code-branch text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Versão</div>
              <div class="text-xl font-bold text-gray-900">{{ settings?.version?.name || '—' }}</div>
            </div>
          </div>
        </div>
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
          <div class="flex items-center">
            <div class="w-10 h-10 bg-purple-500 rounded-full flex items-center justify-center">
              <i class="fas fa-user-clock text-white"></i>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-500">Sessões ativas</div>
              <div class="text-xl font-bold text-gray-900">{{ settings?.sessions?.active || 0 }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Detailed sections -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Banco de Dados</h2>
            <p class="text-sm text-gray-500">Tamanho atual e tabelas principais.</p>
          </div>
          <div class="p-6 space-y-3">
            <div class="flex justify-between text-sm text-gray-700">
              <span>Tamanho total</span>
              <span>{{ settings?.database?.size || '—' }}</span>
            </div>
            <div>
              <div class="text-sm font-medium text-gray-700 mb-2">Tabelas principais</div>
              <div v-if="Array.isArray(settings?.database?.top_tables)" class="space-y-2">
                <div v-for="t in settings.database.top_tables" :key="t.name" class="flex items-center justify-between p-3 bg-gray-50 rounded">
                  <span class="text-gray-900">{{ t.name }}</span>
                  <span class="text-sm text-gray-700">{{ t.size }}</span>
                </div>
              </div>
              <div v-else class="text-sm text-gray-600">Sem dados disponíveis.</div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Armazenamento</h2>
            <p class="text-sm text-gray-500">Espaço total e utilizado.</p>
          </div>
          <div class="p-6 space-y-3">
            <div class="flex justify-between text-sm text-gray-700">
              <span>Total</span>
              <span>{{ settings?.storage?.total || '—' }}</span>
            </div>
            <div class="flex justify-between text-sm text-gray-700">
              <span>Utilizado</span>
              <span>{{ settings?.storage?.used || '—' }}</span>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Versão do Sistema</h2>
            <p class="text-sm text-gray-500">Informações de versão e build.</p>
          </div>
          <div class="p-6 space-y-3">
            <div class="flex justify-between text-sm text-gray-700">
              <span>Versão</span>
              <span>{{ settings?.version?.name || '—' }}</span>
            </div>
            <div class="flex justify-between text-sm text-gray-700">
              <span>Build</span>
              <span>{{ settings?.version?.build || '—' }}</span>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Sessões Ativas</h2>
            <p class="text-sm text-gray-500">Usuários conectados e expiração.</p>
          </div>
          <div class="p-6 space-y-3">
            <div class="flex justify-between text-sm text-gray-700">
              <span>Ativas</span>
              <span>{{ settings?.sessions?.active || 0 }}</span>
            </div>
            <div class="flex justify-between text-sm text-gray-700">
              <span>Expiração (min)</span>
              <span>{{ settings?.sessions?.ttl_minutes || '—' }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
          <h2 class="text-lg font-medium text-gray-900">Ações administrativas</h2>
          <p class="text-sm text-gray-500">Operações rápidas para manutenção.</p>
        </div>
        <div class="p-6 flex flex-wrap gap-2">
          <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg">
            <i class="fas fa-save mr-2"></i>Aplicar configurações
          </button>
          <button class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium py-2 px-4 rounded-lg border border-gray-200">
            <i class="fas fa-broom mr-2"></i>Limpar cache
          </button>
          <button class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg">
            <i class="fas fa-power-off mr-2"></i>Reiniciar serviços
          </button>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
  settings: Object,
})
</script>