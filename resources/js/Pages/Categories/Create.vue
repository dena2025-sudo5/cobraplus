<template>
  <DesktopLayout title="Nova Categoria">
    <div class="p-4 lg:p-8">
      <!-- Header -->
      <div class="flex items-center mb-8">
        <Link
          href="/categories"
          class="mr-4 p-2 text-gray-500 hover:text-gray-700 transition-colors"
        >
          <i class="fas fa-arrow-left text-xl"></i>
        </Link>
        <div>
          <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2">Nova Categoria</h1>
          <p class="text-gray-600">Crie uma nova categoria para organizar seus produtos</p>
        </div>
      </div>

      <!-- Formulário -->
      <div class="max-w-2xl">
        <form @submit.prevent="submit" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
          <div class="space-y-6">
            <!-- Nome -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Nome da Categoria <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.name"
                type="text"
                required
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                :class="{ 'border-red-300': errors.name }"
                placeholder="Ex: Eletrônicos, Roupas, Casa & Jardim..."
              />
              <p v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
            </div>

            <!-- Descrição -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Descrição</label>
              <textarea
                v-model="form.description"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                :class="{ 'border-red-300': errors.description }"
                placeholder="Descreva os tipos de produtos desta categoria..."
              ></textarea>
              <p v-if="errors.description" class="mt-1 text-sm text-red-600">{{ errors.description }}</p>
            </div>

            <!-- Cor e Ícone -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Cor <span class="text-red-500">*</span>
                </label>
                <div class="flex items-center space-x-3">
                  <input
                    v-model="form.color"
                    type="color"
                    class="w-12 h-10 border border-gray-300 rounded-lg cursor-pointer"
                    :class="{ 'border-red-300': errors.color }"
                  />
                  <input
                    v-model="form.color"
                    type="text"
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    :class="{ 'border-red-300': errors.color }"
                    placeholder="#10B981"
                  />
                </div>
                <p v-if="errors.color" class="mt-1 text-sm text-red-600">{{ errors.color }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Ícone <span class="text-red-500">*</span>
                </label>
                <div class="flex items-center space-x-3">
                  <div 
                    class="w-10 h-10 rounded-lg flex items-center justify-center text-white"
                    :style="{ backgroundColor: form.color }"
                  >
                    <i :class="form.icon" class="text-lg"></i>
                  </div>
                  <select
                    v-model="form.icon"
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                    :class="{ 'border-red-300': errors.icon }"
                  >
                    <option value="fas fa-folder">📁 Pasta</option>
                    <option value="fas fa-mobile-alt">📱 Celular</option>
                    <option value="fas fa-laptop">💻 Laptop</option>
                    <option value="fas fa-home">🏠 Casa</option>
                    <option value="fas fa-tshirt">👕 Roupa</option>
                    <option value="fas fa-running">🏃 Esporte</option>
                    <option value="fas fa-book">📚 Livro</option>
                    <option value="fas fa-utensils">🍽️ Utensílios</option>
                    <option value="fas fa-car">🚗 Veículo</option>
                    <option value="fas fa-gamepad">🎮 Games</option>
                    <option value="fas fa-music">🎵 Música</option>
                    <option value="fas fa-camera">📷 Câmera</option>
                  </select>
                </div>
                <p v-if="errors.icon" class="mt-1 text-sm text-red-600">{{ errors.icon }}</p>
              </div>
            </div>

            <!-- Configurações -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Ordem de Exibição</label>
                <input
                  v-model.number="form.sort_order"
                  type="number"
                  min="0"
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                  :class="{ 'border-red-300': errors.sort_order }"
                  placeholder="0"
                />
                <p class="mt-1 text-sm text-gray-500">Categorias com menor número aparecem primeiro</p>
                <p v-if="errors.sort_order" class="mt-1 text-sm text-red-600">{{ errors.sort_order }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <div class="flex items-center space-x-3 mt-3">
                  <input
                    v-model="form.is_active"
                    type="checkbox"
                    id="is_active"
                    class="w-4 h-4 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500"
                  />
                  <label for="is_active" class="text-sm text-gray-700">
                    Categoria ativa (visível para seleção)
                  </label>
                </div>
              </div>
            </div>
          </div>

          <!-- Preview -->
          <div class="mt-8 p-4 bg-gray-50 rounded-lg">
            <h4 class="text-sm font-medium text-gray-700 mb-3">Prévia da Categoria</h4>
            <div class="flex items-center space-x-4">
              <div 
                class="w-12 h-12 rounded-lg flex items-center justify-center text-white"
                :style="{ backgroundColor: form.color }"
              >
                <i :class="form.icon" class="text-xl"></i>
              </div>
              <div>
                <h5 class="font-semibold text-gray-900">{{ form.name || 'Nome da categoria' }}</h5>
                <p class="text-sm text-gray-600">{{ form.description || 'Descrição da categoria' }}</p>
              </div>
            </div>
          </div>

          <!-- Ações -->
          <div class="flex justify-end space-x-4 mt-8 pt-6 border-t border-gray-200">
            <Link
              href="/categories"
              class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors"
            >
              Cancelar
            </Link>
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors disabled:opacity-50"
            >
              <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-save mr-2"></i>
              {{ form.processing ? 'Salvando...' : 'Criar Categoria' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'

defineProps({
  errors: Object,
})

const form = useForm({
  name: '',
  description: '',
  color: '#10B981',
  icon: 'fas fa-folder',
  is_active: true,
  sort_order: 0,
})

const submit = () => {
  form.post('/categories')
}
</script>