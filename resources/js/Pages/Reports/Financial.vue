<template>
    <DesktopLayout title="Relatório Financeiro">
        <div class="py-6 sm:py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
import { formatDateOnlyBR, formatDateTimeBR } from '@/utils/date.js';
                <!-- Header -->
                <div class="sm:flex sm:items-center sm:justify-between mb-8">
                    <div>
                        <p class="mt-1 text-sm text-gray-500">
                            Controle financeiro: recebimentos, pagamentos e fluxo de caixa
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-0 flex space-x-3">
                        <AdvancedFilterPanel
                            report-type="financial"
                            :filters="filters"
                            :show-category="false"
                            @filters-applied="applyFilters"
                        />
                        <ExportButton
                            report-type="financial"
                            :filters="filters"
                            @export-start="onExportStart"
                            @export-success="onExportSuccess"
                            @export-error="onExportError"
                        />
                    </div>
                </div>

                <!-- Resumo Financeiro -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-arrow-up text-green-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">A Receber</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(financialData?.total_receivables || 0) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-check-circle text-blue-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Recebido</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(financialData?.paid_receivables || 0) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-clock text-yellow-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Pendente</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(financialData?.pending_receivables || 0) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-200">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-medium text-gray-500">Em Atraso</p>
                                    <p class="text-2xl font-bold text-gray-900">
                                        {{ formatMoney(financialData?.overdue_receivables || 0) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resumo por Status -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Contas a Receber -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Contas a Receber por Status</h3>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <div 
                                    v-for="item in getReceivablesByStatus()" 
                                    :key="item.status"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-gray-50 rounded-lg gap-2"
                                >
                                    <div class="flex items-center space-x-3 min-w-0 flex-1">
                                        <div 
                                            :class="[
                                                'w-3 h-3 rounded-full flex-shrink-0',
                                                getStatusColorDot(item.status)
                                            ]"
                                        ></div>
                                        <span class="font-medium text-gray-900 truncate">{{ getStatusLabel(item.status) }}</span>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="font-medium text-gray-900">{{ formatMoney(item.total) }}</p>
                                        <p class="text-sm text-gray-500">{{ item.count }} transações</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="getReceivablesByStatus().length === 0" class="text-center py-8 text-gray-500">
                                <i class="fas fa-receipt text-4xl mb-4"></i>
                                <p>Nenhuma conta a receber encontrada</p>
                            </div>
                        </div>
                    </div>

                    <!-- Fluxo de Caixa -->
                    <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Fluxo de Caixa Diário</h3>
                        </div>
                        <div class="p-6">
                            <div v-if="receivablesData && receivablesData.length > 0" class="space-y-3">
                                <div 
                                    v-for="day in receivablesData.slice(0, 10)" 
                                    :key="day.date"
                                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between p-3 bg-gray-50 rounded-lg gap-2"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-gray-900 truncate">{{ formatDate(day.date) }}</p>
                                        <p class="text-sm text-gray-500">{{ day.count }} transações</p>
                                    </div>
                                    <div class="text-left sm:text-right flex-shrink-0">
                                        <p class="font-medium text-green-600">{{ formatMoney(day.paid) }}</p>
                                        <p class="text-sm text-gray-500">{{ formatMoney(day.total) }} total</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-else class="text-center py-8 text-gray-500">
                                <i class="fas fa-chart-line text-4xl mb-4"></i>
                                <p>Nenhum movimento financeiro no período</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Taxa de Conversão -->
                <div class="bg-white shadow-sm rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Indicadores Financeiros</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-green-100 text-green-600 rounded-full">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                </div>
                                <h4 class="text-lg font-bold text-gray-900">{{ calculatePaymentRate() }}%</h4>
                                <p class="text-sm text-gray-500">Taxa de Recebimento</p>
                            </div>

                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-blue-100 text-blue-600 rounded-full">
                                        <i class="fas fa-calendar-day"></i>
                                    </div>
                                </div>
                                <h4 class="text-lg font-bold text-gray-900">{{ calculateAveragePaymentDays() }}</h4>
                                <p class="text-sm text-gray-500">Dias Médios p/ Recebimento</p>
                            </div>

                            <div class="text-center p-4 bg-yellow-50 rounded-lg">
                                <div class="mb-3">
                                    <div class="inline-flex items-center justify-center w-12 h-12 bg-yellow-100 text-yellow-600 rounded-full">
                                        <i class="fas fa-chart-pie"></i>
                                    </div>
                                </div>
                                <h4 class="text-lg font-bold text-gray-900">{{ calculateDefaultRate() }}%</h4>
                                <p class="text-sm text-gray-500">Taxa de Inadimplência</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script setup>
import { ref } from 'vue'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import AdvancedFilterPanel from '@/Components/Reports/AdvancedFilterPanel.vue'
import ExportButton from '@/Components/Reports/ExportButton.vue'
import { router } from '@inertiajs/vue3'

// Props
const props = defineProps({
    financialData: {
        type: Object,
        default: () => ({})
    },
    receivablesData: {
        type: Array,
        default: () => []
    },
    statusSummary: {
        type: Array,
        default: () => []
    },
    period: {
        type: String,
        default: '30'
    }
})

// Reactive data
const selectedPeriod = ref(props.period)

// Filters state
const filters = ref({
    period: props.period || '30',
    date_from: '',
    date_to: '',
    type: '',
    status: []
})

// Methods
const formatMoney = (value) => {
    if (!value) return 'R$ 0,00'
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value)
}

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('pt-BR')
}

const changePeriod = () => {
    router.get('/reports/financial', { period: selectedPeriod.value })
}

const applyFilters = (newFilters) => {
    filters.value = { ...newFilters }
    
    // Recarregar dados com filtros
    router.get(route('reports.financial'), newFilters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

const onExportStart = (data) => {
    console.log('Iniciando exportação financeira:', data)
}

const onExportSuccess = (data) => {
    console.log('Exportação financeira concluída:', data)
}

const onExportError = (data) => {
    console.error('Erro na exportação financeira:', data)
}

const getReceivablesByStatus = () => {
    if (!props.statusSummary || props.statusSummary.length === 0) {
        return []
    }
    
    // Filtrar apenas transações do tipo 'receivable'
    return props.statusSummary.filter(item => item.type === 'receivable')
}

const getStatusColorDot = (status) => {
    const colors = {
        paid: 'bg-green-500',
        pending: 'bg-yellow-500',
        overdue: 'bg-red-500'
    }
    return colors[status] || 'bg-gray-500'
}

const getStatusLabel = (status) => {
    const labels = {
        paid: 'Pago',
        pending: 'Pendente',
        overdue: 'Em Atraso'
    }
    return labels[status] || status
}

const calculatePaymentRate = () => {
    const total = props.financialData?.total_receivables || 0
    const paid = props.financialData?.paid_receivables || 0
    return total > 0 ? Math.round((paid / total) * 100) : 0
}

const calculateAveragePaymentDays = () => {
    // Simulação - em uma implementação real, calcular baseado nas datas
    return Math.floor(Math.random() * 30) + 15 // 15-45 dias
}

const calculateDefaultRate = () => {
    const total = props.financialData?.total_receivables || 0
    const overdue = props.financialData?.overdue_receivables || 0
    return total > 0 ? Math.round((overdue / total) * 100) : 0
}

const exportData = () => {
    // Preparar dados para exportação
    const exportData = {
        periodo: `${selectedPeriod.value} dias`,
        data_geracao: new Date().toLocaleDateString('pt-BR'),
        resumo_financeiro: {
            total_receber: props.financialData?.total_receivables || 0,
            recebido: props.financialData?.paid_receivables || 0,
            pendente: props.financialData?.pending_receivables || 0,
            em_atraso: props.financialData?.overdue_receivables || 0
        },
        fluxo_caixa: props.receivablesData || [],
        status_summary: getReceivablesByStatus(),
        indicadores: {
            taxa_recebimento: calculatePaymentRate(),
            dias_medios_recebimento: calculateAveragePaymentDays(),
            taxa_inadimplencia: calculateDefaultRate()
        }
    }
    
    // Converter para CSV
    const csvContent = generateCSV(exportData)
    
    // Download do arquivo
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement('a')
    const url = URL.createObjectURL(blob)
    link.setAttribute('href', url)
    link.setAttribute('download', `relatorio_financeiro_${new Date().toISOString().split('T')[0]}.csv`)
    link.style.visibility = 'hidden'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
}

const generateCSV = (data) => {
    let csv = 'Relatório Financeiro\n\n'
    
    // Cabeçalho
    csv += `Período:,${data.periodo}\n`
    csv += `Data de Geração:,${data.data_geracao}\n\n`
    
    // Resumo Financeiro
    csv += 'RESUMO FINANCEIRO\n'
    csv += 'Categoria,Valor\n'
    csv += `Total a Receber,R$ ${data.resumo_financeiro.total_receber.toFixed(2)}\n`
    csv += `Recebido,R$ ${data.resumo_financeiro.recebido.toFixed(2)}\n`
    csv += `Pendente,R$ ${data.resumo_financeiro.pendente.toFixed(2)}\n`
    csv += `Em Atraso,R$ ${data.resumo_financeiro.em_atraso.toFixed(2)}\n\n`
    
    // Status Summary
    csv += 'CONTAS A RECEBER POR STATUS\n'
    csv += 'Status,Quantidade,Total\n'
    data.status_summary.forEach(item => {
        const statusLabel = item.status === 'paid' ? 'Pago' : item.status === 'pending' ? 'Pendente' : 'Em Atraso'
        csv += `${statusLabel},${item.count},R$ ${item.total.toFixed(2)}\n`
    })
    csv += '\n'
    
    // Fluxo de Caixa
    csv += 'FLUXO DE CAIXA DIÁRIO\n'
    csv += 'Data,Total,Pago,Pendente,Transações\n'
    data.fluxo_caixa.forEach(item => {
        const pending = item.total - item.paid
        csv += `${item.date},R$ ${item.total.toFixed(2)},R$ ${item.paid.toFixed(2)},R$ ${pending.toFixed(2)},${item.count}\n`
    })
    csv += '\n'
    
    // Indicadores
    csv += 'INDICADORES FINANCEIROS\n'
    csv += 'Indicador,Valor\n'
    csv += `Taxa de Recebimento,${data.indicadores.taxa_recebimento}%\n`
    csv += `Dias Médios p/ Recebimento,${data.indicadores.dias_medios_recebimento} dias\n`
    csv += `Taxa de Inadimplência,${data.indicadores.taxa_inadimplencia}%\n`
    
    return csv
}
</script>