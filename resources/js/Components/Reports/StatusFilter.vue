<template>
    <div class="status-filter">
        <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ label }}
        </label>
        <div class="space-y-2">
            <div 
                v-for="status in availableStatuses" 
                :key="status.value"
                class="flex items-center"
            >
                <input
                    :id="`status-${status.value}`"
                    type="checkbox"
                    :value="status.value"
                    :checked="isSelected(status.value)"
                    @change="toggleStatus(status.value)"
                    class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
                />
                <label 
                    :for="`status-${status.value}`"
                    class="ml-2 flex items-center text-sm text-gray-700 cursor-pointer"
                >
                    <span 
                        v-if="status.color"
                        :class="status.color"
                        class="inline-block w-2 h-2 rounded-full mr-2"
                    ></span>
                    {{ status.label }}
                    <span 
                        v-if="status.count !== undefined"
                        class="ml-1 text-xs text-gray-500"
                    >
                        ({{ status.count }})
                    </span>
                </label>
            </div>
        </div>
        <div v-if="allowSelectAll" class="mt-3 pt-2 border-t border-gray-200">
            <button
                @click="selectAll"
                type="button"
                class="text-sm text-emerald-600 hover:text-emerald-700"
            >
                Selecionar todos
            </button>
            <button
                @click="clearAll"
                type="button"
                class="ml-3 text-sm text-gray-600 hover:text-gray-700"
            >
                Limpar seleção
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    label: {
        type: String,
        default: 'Status'
    },
    selected: {
        type: Array,
        default: () => []
    },
    statuses: {
        type: Array,
        default: () => []
    },
    type: {
        type: String,
        default: 'sales' // sales, financial, products, customers
    },
    allowSelectAll: {
        type: Boolean,
        default: true
    }
})

const emit = defineEmits(['update:selected', 'change'])

const defaultStatuses = {
    sales: [
        { value: 'pending', label: 'Pendente', color: 'bg-yellow-400' },
        { value: 'completed', label: 'Concluída', color: 'bg-green-400' },
        { value: 'cancelled', label: 'Cancelada', color: 'bg-red-400' },
        { value: 'processing', label: 'Processando', color: 'bg-blue-400' }
    ],
    financial: [
        { value: 'pending', label: 'Pendente', color: 'bg-yellow-400' },
        { value: 'paid', label: 'Pago', color: 'bg-green-400' },
        { value: 'overdue', label: 'Em Atraso', color: 'bg-red-400' },
        { value: 'cancelled', label: 'Cancelado', color: 'bg-gray-400' }
    ],
    products: [
        { value: 'active', label: 'Ativo', color: 'bg-green-400' },
        { value: 'inactive', label: 'Inativo', color: 'bg-gray-400' }
    ],
    customers: [
        { value: 'active', label: 'Ativo', color: 'bg-green-400' },
        { value: 'inactive', label: 'Inativo', color: 'bg-gray-400' }
    ]
}

const availableStatuses = computed(() => {
    return props.statuses.length > 0 
        ? props.statuses 
        : defaultStatuses[props.type] || []
})

const isSelected = (value) => {
    return props.selected.includes(value)
}

const toggleStatus = (value) => {
    const newSelected = [...props.selected]
    const index = newSelected.indexOf(value)
    
    if (index > -1) {
        newSelected.splice(index, 1)
    } else {
        newSelected.push(value)
    }
    
    emit('update:selected', newSelected)
    emit('change', newSelected)
}

const selectAll = () => {
    const allValues = availableStatuses.value.map(s => s.value)
    emit('update:selected', allValues)
    emit('change', allValues)
}

const clearAll = () => {
    emit('update:selected', [])
    emit('change', [])
}
</script>