<template>
    <div class="date-range-picker">
        <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ label }}
        </label>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Data inicial</label>
                <input
                    type="date"
                    :value="dateFrom"
                    @input="updateDateFrom($event.target.value)"
                    class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                />
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Data final</label>
                <input
                    type="date"
                    :value="dateTo"
                    @input="updateDateTo($event.target.value)"
                    class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                />
            </div>
        </div>
        <div class="mt-2 flex flex-wrap gap-2">
            <button
                v-for="preset in presets"
                :key="preset.value"
                @click="applyPreset(preset)"
                type="button"
                class="px-3 py-1 text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-md transition-colors"
            >
                {{ preset.label }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
    label: {
        type: String,
        default: 'Período'
    },
    dateFrom: {
        type: String,
        default: ''
    },
    dateTo: {
        type: String,
        default: ''
    },
    showPresets: {
        type: Boolean,
        default: true
    }
})

const emit = defineEmits(['update:dateFrom', 'update:dateTo', 'change'])

const presets = computed(() => {
    if (!props.showPresets) return []
    
    const today = new Date()
    const formatDate = (date) => date.toISOString().split('T')[0]
    
    return [
        {
            label: 'Hoje',
            value: 'today',
            dateFrom: formatDate(today),
            dateTo: formatDate(today)
        },
        {
            label: 'Últimos 7 dias',
            value: '7days',
            dateFrom: formatDate(new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000)),
            dateTo: formatDate(today)
        },
        {
            label: 'Últimos 30 dias',
            value: '30days',
            dateFrom: formatDate(new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000)),
            dateTo: formatDate(today)
        },
        {
            label: 'Este mês',
            value: 'thisMonth',
            dateFrom: formatDate(new Date(today.getFullYear(), today.getMonth(), 1)),
            dateTo: formatDate(today)
        },
        {
            label: 'Mês passado',
            value: 'lastMonth',
            dateFrom: formatDate(new Date(today.getFullYear(), today.getMonth() - 1, 1)),
            dateTo: formatDate(new Date(today.getFullYear(), today.getMonth(), 0))
        }
    ]
})

const updateDateFrom = (value) => {
    emit('update:dateFrom', value)
    emit('change', { dateFrom: value, dateTo: props.dateTo })
}

const updateDateTo = (value) => {
    emit('update:dateTo', value)
    emit('change', { dateFrom: props.dateFrom, dateTo: value })
}

const applyPreset = (preset) => {
    emit('update:dateFrom', preset.dateFrom)
    emit('update:dateTo', preset.dateTo)
    emit('change', { dateFrom: preset.dateFrom, dateTo: preset.dateTo })
}
</script>