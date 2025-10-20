<template>
    <div class="category-filter">
        <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ label }}
        </label>
        <select
            :value="selected"
            @change="updateSelected($event.target.value)"
            class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
        >
            <option value="">Todas as categorias</option>
            <option 
                v-for="category in categories" 
                :key="category.id"
                :value="category.id"
            >
                {{ category.name }}
                <span v-if="category.count !== undefined" class="text-gray-500">
                    ({{ category.count }})
                </span>
            </option>
        </select>
    </div>
</template>

<script setup>
const props = defineProps({
    label: {
        type: String,
        default: 'Categoria'
    },
    selected: {
        type: [String, Number],
        default: ''
    },
    categories: {
        type: Array,
        default: () => []
    }
})

const emit = defineEmits(['update:selected', 'change'])

const updateSelected = (value) => {
    emit('update:selected', value)
    emit('change', value)
}
</script>