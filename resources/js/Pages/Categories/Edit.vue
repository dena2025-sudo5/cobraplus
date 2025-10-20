<template>
    <DesktopLayout title="Editar Categoria">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Editar Categoria</h1>
                        <p class="text-gray-600 mt-1">Atualize as informações da categoria</p>
                    </div>
                    <button type="button" 
                            @click="$inertia.get('/categories')"
                            class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Voltar
                    </button>
                </div>

                <form @submit.prevent="updateCategory" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Nome -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                Nome da Categoria *
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors"
                                placeholder="Ex: Eletrônicos"
                                required
                            />
                            <p v-if="errors?.name" class="mt-1 text-sm text-red-600">{{ errors.name }}</p>
                        </div>

                        <!-- Cor -->
                        <div>
                            <label for="color" class="block text-sm font-medium text-gray-700 mb-2">
                                Cor da Categoria *
                            </label>
                            <div class="flex items-center gap-3">
                                <input
                                    id="color"
                                    v-model="form.color"
                                    type="color"
                                    class="w-16 h-12 border border-gray-300 rounded-lg cursor-pointer"
                                    required
                                />
                                <input
                                    v-model="form.color"
                                    type="text"
                                    class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors"
                                    placeholder="#FF5733"
                                    pattern="^#[0-9A-Fa-f]{6}$"
                                    required
                                />
                            </div>
                            <p v-if="errors?.color" class="mt-1 text-sm text-red-600">{{ errors.color }}</p>
                        </div>

                        <!-- Ícone -->
                        <div>
                            <label for="icon" class="block text-sm font-medium text-gray-700 mb-2">
                                Ícone (FontAwesome) *
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 flex items-center justify-center rounded-lg border border-gray-300"
                                     :style="{ backgroundColor: form.color + '20' }">
                                    <i :class="form.icon" class="text-lg" :style="{ color: form.color }"></i>
                                </div>
                                <input
                                    id="icon"
                                    v-model="form.icon"
                                    type="text"
                                    class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors"
                                    placeholder="fas fa-laptop"
                                    required
                                />
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Use classes do FontAwesome (ex: fas fa-laptop, fas fa-home)</p>
                            <p v-if="errors?.icon" class="mt-1 text-sm text-red-600">{{ errors.icon }}</p>
                        </div>

                        <!-- Ordem -->
                        <div>
                            <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">
                                Ordem de Exibição
                            </label>
                            <input
                                id="sort_order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors"
                                placeholder="0"
                            />
                            <p class="text-xs text-gray-500 mt-1">Números menores aparecem primeiro</p>
                            <p v-if="errors?.sort_order" class="mt-1 text-sm text-red-600">{{ errors.sort_order }}</p>
                        </div>
                    </div>

                    <!-- Descrição -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                            Descrição
                        </label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors resize-none"
                            placeholder="Descreva esta categoria..."
                        ></textarea>
                        <p v-if="errors?.description" class="mt-1 text-sm text-red-600">{{ errors.description }}</p>
                    </div>

                    <!-- Status -->
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div>
                            <h3 class="text-sm font-medium text-gray-900">Categoria Ativa</h3>
                            <p class="text-sm text-gray-600">Quando ativa, a categoria aparece na listagem e pode ser usada</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" v-model="form.is_active" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                        </label>
                    </div>

                    <!-- Preview -->
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <h3 class="text-sm font-medium text-gray-900 mb-3">Preview da Categoria</h3>
                        <div class="flex items-center gap-3 p-3 bg-white rounded-lg border border-gray-200">
                            <div class="w-10 h-10 flex items-center justify-center rounded-lg"
                                 :style="{ backgroundColor: form.color + '20' }">
                                <i :class="form.icon" :style="{ color: form.color }"></i>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900">{{ form.name || 'Nome da Categoria' }}</h4>
                                <p class="text-sm text-gray-600">{{ form.description || 'Descrição da categoria' }}</p>
                            </div>
                            <div class="text-right">
                                <span v-if="form.is_active" class="px-2 py-1 text-xs font-semibold text-emerald-700 bg-emerald-100 rounded-full">
                                    Ativa
                                </span>
                                <span v-else class="px-2 py-1 text-xs font-semibold text-gray-700 bg-gray-100 rounded-full">
                                    Inativa
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Botões -->
                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <button type="button" 
                                @click="$inertia.get('/categories')"
                                class="px-6 py-3 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Cancelar
                        </button>
                        <button type="submit" 
                                :disabled="isSubmitting"
                                class="px-6 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                            <i v-if="isSubmitting" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-save mr-2"></i>
                            {{ isSubmitting ? 'Salvando...' : 'Salvar Alterações' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    category: {
        type: Object,
        required: true
    },
    errors: {
        type: Object,
        default: () => ({})
    }
})

const isSubmitting = ref(false)

const form = reactive({
    name: props.category?.name || '',
    description: props.category?.description || '',
    color: props.category?.color || '#10B981',
    icon: props.category?.icon || 'fas fa-folder',
    is_active: props.category?.is_active ?? true,
    sort_order: props.category?.sort_order || 0
})

const updateCategory = () => {
    if (isSubmitting.value) return

    isSubmitting.value = true
    
    router.put(`/categories/${props.category.id}`, form, {
        onSuccess: () => {
            // Redireciona após sucesso
        },
        onError: () => {
            isSubmitting.value = false
        },
        onFinish: () => {
            isSubmitting.value = false
        }
    })
}
</script>