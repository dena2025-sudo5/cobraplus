<template>
  <DesktopLayout title="Editar Plano">
    <!-- Header -->
    <div class="mb-6">
      <div class="flex items-center space-x-4 mb-4">
        <Link
          :href="route('admin.plans')"
          class="text-gray-500 hover:text-gray-700"
        >
          <i class="fas fa-arrow-left"></i>
        </Link>
        <h1 class="text-2xl font-bold text-gray-900">Editar Plano: {{ plan.name }}</h1>
      </div>
      <p class="text-gray-600">Modifique os detalhes do plano de assinatura</p>
    </div>

    <!-- Formulário -->
    <div class="bg-white shadow-sm rounded-lg">
      <form @submit.prevent="submit" class="p-6 space-y-6">
        <!-- Informações Básicas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
              Nome do Plano *
            </label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
              :class="{ 'border-red-500': form.errors.name }"
              placeholder="Ex: Básico, Profissional, Empresarial"
              required
            />
            <div v-if="form.errors.name" class="mt-1 text-sm text-red-600">
              {{ form.errors.name }}
            </div>
          </div>

          <div>
            <label for="price" class="block text-sm font-medium text-gray-700 mb-2">
              Preço (R$) *
            </label>
            <input
              id="price"
              v-model="form.price"
              type="number"
              step="0.01"
              min="0"
              class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
              :class="{ 'border-red-500': form.errors.price }"
              placeholder="0.00"
              required
            />
            <div v-if="form.errors.price" class="mt-1 text-sm text-red-600">
              {{ form.errors.price }}
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label for="billing_period" class="block text-sm font-medium text-gray-700 mb-2">
              Período de Cobrança *
            </label>
            <select
              id="billing_period"
              v-model="form.billing_period"
              class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
              :class="{ 'border-red-500': form.errors.billing_period }"
              required
            >
              <option value="">Selecione o período</option>
              <option value="monthly">Mensal</option>
              <option value="yearly">Anual</option>
            </select>
            <div v-if="form.errors.billing_period" class="mt-1 text-sm text-red-600">
              {{ form.errors.billing_period }}
            </div>
          </div>

          <div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
              Status *
            </label>
            <select
              id="status"
              v-model="form.status"
              class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
              :class="{ 'border-red-500': form.errors.status }"
              required
            >
              <option value="active">Ativo</option>
              <option value="inactive">Inativo</option>
            </select>
            <div v-if="form.errors.status" class="mt-1 text-sm text-red-600">
              {{ form.errors.status }}
            </div>
          </div>
        </div>

        <div>
          <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
            Descrição
          </label>
          <textarea
            id="description"
            v-model="form.description"
            rows="3"
            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
            :class="{ 'border-red-500': form.errors.description }"
            placeholder="Descrição do plano..."
          ></textarea>
          <div v-if="form.errors.description" class="mt-1 text-sm text-red-600">
            {{ form.errors.description }}
          </div>
        </div>

        <!-- Limites do Plano -->
        <div class="border-t pt-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Limites do Plano</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
              <label for="max_users" class="block text-sm font-medium text-gray-700 mb-2">
                Máximo de Usuários
              </label>
              <input
                id="max_users"
                v-model="form.max_users"
                type="number"
                min="1"
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
                :class="{ 'border-red-500': form.errors.max_users }"
                placeholder="Deixe vazio para ilimitado"
              />
              <div v-if="form.errors.max_users" class="mt-1 text-sm text-red-600">
                {{ form.errors.max_users }}
              </div>
            </div>

            <div>
              <label for="max_customers" class="block text-sm font-medium text-gray-700 mb-2">
                Máximo de Clientes
              </label>
              <input
                id="max_customers"
                v-model="form.max_customers"
                type="number"
                min="1"
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
                :class="{ 'border-red-500': form.errors.max_customers }"
                placeholder="Deixe vazio para ilimitado"
              />
              <div v-if="form.errors.max_customers" class="mt-1 text-sm text-red-600">
                {{ form.errors.max_customers }}
              </div>
            </div>

            <div>
              <label for="max_products" class="block text-sm font-medium text-gray-700 mb-2">
                Máximo de Produtos
              </label>
              <input
                id="max_products"
                v-model="form.max_products"
                type="number"
                min="1"
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
                :class="{ 'border-red-500': form.errors.max_products }"
                placeholder="Deixe vazio para ilimitado"
              />
              <div v-if="form.errors.max_products" class="mt-1 text-sm text-red-600">
                {{ form.errors.max_products }}
              </div>
            </div>

            <div>
              <label for="max_sales_monthly" class="block text-sm font-medium text-gray-700 mb-2">
                Vendas Mensais
              </label>
              <input
                id="max_sales_monthly"
                v-model="form.max_sales_monthly"
                type="number"
                min="1"
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
                :class="{ 'border-red-500': form.errors.max_sales_monthly }"
                placeholder="Deixe vazio para ilimitado"
              />
              <div v-if="form.errors.max_sales_monthly" class="mt-1 text-sm text-red-600">
                {{ form.errors.max_sales_monthly }}
              </div>
            </div>
          </div>
        </div>

        <!-- Recursos do Plano -->
        <div class="border-t pt-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Recursos do Plano</h3>
          
          <!-- Checkboxes de Recursos -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="flex items-center">
              <input
                id="has_whatsapp"
                v-model="form.has_whatsapp"
                type="checkbox"
                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
              />
              <label for="has_whatsapp" class="ml-2 block text-sm text-gray-900">
                Integração WhatsApp
              </label>
            </div>

            <div class="flex items-center">
              <input
                id="has_reports"
                v-model="form.has_reports"
                type="checkbox"
                class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
              />
              <label for="has_reports" class="ml-2 block text-sm text-gray-900">
                Relatórios Avançados
              </label>
            </div>
          </div>

          <!-- Lista de Recursos Personalizados -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Recursos Inclusos *
            </label>
            <div class="space-y-2">
              <div v-for="(feature, index) in form.features" :key="index" class="flex items-center space-x-2">
                <input
                  v-model="form.features[index]"
                  type="text"
                  class="flex-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-emerald-500 focus:border-emerald-500"
                  placeholder="Ex: Dashboard completo, Gestão de clientes..."
                />
                <button
                  type="button"
                  @click="removeFeature(index)"
                  class="text-red-600 hover:text-red-800"
                >
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </div>
            <button
              type="button"
              @click="addFeature"
              class="mt-2 text-emerald-600 hover:text-emerald-800 text-sm"
            >
              <i class="fas fa-plus mr-1"></i>
              Adicionar Recurso
            </button>
            <div v-if="form.errors.features" class="mt-1 text-sm text-red-600">
              {{ form.errors.features }}
            </div>
          </div>
        </div>

        <!-- Informações de Assinaturas -->
        <div class="border-t pt-6" v-if="plan.subscriptions_count > 0">
          <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
            <div class="flex">
              <i class="fas fa-exclamation-triangle text-yellow-400 mt-1"></i>
              <div class="ml-3">
                <h4 class="text-sm font-medium text-yellow-800">Atenção</h4>
                <p class="text-sm text-yellow-700 mt-1">
                  Este plano possui {{ plan.subscriptions_count }} assinatura(s) ativa(s). 
                  Alterações podem afetar os usuários existentes.
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Botões de Ação -->
        <div class="flex justify-end space-x-4 pt-6 border-t">
          <Link
            :href="route('admin.plans')"
            class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 font-medium transition-colors"
          >
            Cancelar
          </Link>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-6 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 font-medium transition-colors disabled:opacity-50"
          >
            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
            <i v-else class="fas fa-save mr-2"></i>
            {{ form.processing ? 'Salvando...' : 'Atualizar Plano' }}
          </button>
        </div>
      </form>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

const props = defineProps({
  plan: Object
})

const form = useForm({
  name: props.plan.name,
  description: props.plan.description || '',
  price: props.plan.price,
  billing_period: props.plan.billing_period,
  features: props.plan.features || ['Dashboard completo'],
  max_users: props.plan.max_users || '',
  max_customers: props.plan.max_customers || '',
  max_products: props.plan.max_products || '',
  max_sales_monthly: props.plan.max_sales_monthly || '',
  has_whatsapp: props.plan.has_whatsapp || false,
  has_reports: props.plan.has_reports || false,
  status: props.plan.status
})

const submit = () => {
  form.put(route('admin.plans.update', props.plan.id))
}

const addFeature = () => {
  form.features.push('')
}

const removeFeature = (index) => {
  if (form.features.length > 1) {
    form.features.splice(index, 1)
  }
}
</script>