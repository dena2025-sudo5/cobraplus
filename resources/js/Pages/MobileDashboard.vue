<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import * as echarts from 'echarts';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TooltipCard from '@/Components/TooltipCard.vue';
import { formatTimeAgoBrasilia } from '@/utils/timezone.js';

// Função para voltar à equipe original
const returnToOriginalTeam = () => {
  router.post(route('super-admin.teams.return'), {}, {
    onSuccess: () => {
      // Redirecionar para o dashboard super admin
      router.visit(route('super-admin.dashboard'));
    }
  });
};

// Props recebidas do controller
const props = defineProps({
  financial: Object,
  sales: Object,
  customers: Object,
  products: Object,
  monthly: Object,
  charts: Object,
  activities: Array,
  user: Object,
  currentPeriod: {
    type: String,
    default: 'current_month'
  },
  superAdminAccess: {
    type: Boolean,
    default: false
  },
  superAdminContext: {
    type: Boolean,
    default: false
  }
});

// Estado do filtro
const selectedPeriod = ref(props.currentPeriod);

// Estado do filtro do gráfico de receita
const chartPeriod = ref('3');

// Estado para toggle de ações rápidas flutuantes
const quickActionsExpanded = ref(false);

// Estado para modal de notificações
const showNotificationsModal = ref(false);

// Função para alterar o período
const changePeriod = (period) => {
  selectedPeriod.value = period;
  router.get(route('dashboard'), { period }, {
    preserveState: true,
    preserveScroll: true
  });
};

// Função para atualizar o gráfico baseado no período selecionado
const updateChart = () => {
  if (chartRef.value) {
    initChart();
  }
};

// Função para toggle das ações rápidas
const toggleQuickActions = () => {
  quickActionsExpanded.value = !quickActionsExpanded.value;
};

// Função para abrir/fechar modal de notificações
const toggleNotificationsModal = () => {
  showNotificationsModal.value = !showNotificationsModal.value;
};

const closeNotificationsModal = () => {
  showNotificationsModal.value = false;
};

const chartRef = ref();
const sparklineRefs = ref([]);
const chartInstance = ref(null);
const sparklineInstances = ref([]);
const resizeChartHandler = ref(null);

// Função para formatar valores monetários
const formatCurrency = (value) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value || 0);
};

// Função para calcular porcentagem de crescimento 
const calculateGrowth = (current, previous) => {
  if (!previous || previous === 0) return 0;
  return ((current - previous) / previous * 100).toFixed(1);
};

// Função para formatar tempo relativo (sempre em horário de Brasília)
const formatTimeAgo = (date) => {
  return formatTimeAgoBrasilia(date, { showFull: false });
};

// Função para extrair primeiro nome
const getFirstName = (fullName) => {
  if (!fullName) return '';
  return fullName.trim().split(' ')[0];
};

// Clientes em atraso com nomes processados
const processedOverdueCustomers = computed(() => {
  if (!props.monthly?.overdue_customers) return [];
  
  return props.monthly.overdue_customers.map(customer => ({
    ...customer,
    firstName: getFirstName(customer.customer_name),
    fullName: customer.customer_name
  }));
});

// Métricas reais baseadas nos dados do controller - foco em mensalidades
const metrics = computed(() => [
  {
    name: selectedPeriod.value === 'current_month' ? "Recebidos Hoje" : "Total Recebido",
    value: selectedPeriod.value === 'current_month' 
      ? formatCurrency(props.monthly?.received_today || 0)
      : formatCurrency(props.financial?.receivables?.paid || 0),
    change: selectedPeriod.value === 'current_month' ? "Pagamentos confirmados hoje" : "Todos os pagamentos confirmados",
    trend: "up",
    icon: "fas fa-money-bill-wave",
    color: "emerald",
    sparklineData: [20, 25, 22, 30, 28, 35, selectedPeriod.value === 'current_month' ? (props.monthly?.received_today || 0) / 100 : (props.financial?.receivables?.paid || 0) / 1000]
  },
  {
    name: selectedPeriod.value === 'current_month' ? "Total Recebido no Mês" : "Total Recebido no Ano",
    value: formatCurrency(props.monthly?.total_received_this_month || 0),
    change: selectedPeriod.value === 'current_month' ? "Pagamentos do mês" : "Pagamentos do ano atual",
    trend: "up",
    icon: "fas fa-chart-line",
    color: "green",
    sparklineData: [40, 45, 48, 52, 55, 58, (props.monthly?.total_received_this_month || 0) / 100]
  },
  {
    name: "Total em Atraso",
    value: formatCurrency(props.monthly?.total_overdue || 0),
    change: "Valores vencidos e pendentes em atraso",
    trend: "down",
    icon: "fas fa-exclamation-circle",
    color: "red",
    sparklineData: [30, 28, 32, 29, 25, 27, (props.monthly?.total_overdue || 0) / 100]
  },
  {
    name: "Parcelas em Atraso",
    value: (props.monthly?.overdue_installments || 0).toString(),
    change: "Parcelas vencidas e pendentes em atraso",
    trend: "down",
    icon: "fas fa-clock",
    color: "amber",
    sparklineData: [15, 18, 16, 20, 17, 19, props.monthly?.overdue_installments || 15]
  },
  {
    name: selectedPeriod.value === 'current_month' ? "A Receber no Mês" : "A Receber Total",
    value: formatCurrency(props.monthly?.to_receive_this_month || 0),
    change: selectedPeriod.value === 'current_month' ? "Pendentes + vencidas" : "Todas as cobranças pendentes",
    trend: "neutral",
    icon: "fas fa-calendar-alt",
    color: "blue",
    sparklineData: [45, 50, 48, 55, 52, 58, (props.monthly?.to_receive_this_month || 0) / 100]
  },
  {
    name: selectedPeriod.value === 'current_month' ? "Novos Clientes" : "Total de Clientes",
    value: (props.monthly?.total_customers || 0).toString(),
    change: selectedPeriod.value === 'current_month' ? `${props.customers?.new_this_month || 0} novos este mês` : "Clientes cadastrados",
    trend: "up",
    icon: "fas fa-users",
    color: "purple",
    sparklineData: [60, 65, 68, 72, 75, 78, props.monthly?.total_customers || 80]
  },
  {
    name: selectedPeriod.value === 'current_month' ? "Mensalidades em Aberto" : "Total em Aberto",
    value: (props.monthly?.open_monthly_payments || 0).toString(),
    change: selectedPeriod.value === 'current_month' ? "Mensalidades pendentes" : "Todas as mensalidades pendentes",
    trend: "down",
    icon: "fas fa-exclamation-triangle",
    color: "red",
    sparklineData: [30, 28, 25, 27, 24, 23, props.monthly?.open_monthly_payments || 25]
  },
  {
    name: selectedPeriod.value === 'current_month' ? "Contas a Pagar" : "Total a Pagar",
    value: formatCurrency(selectedPeriod.value === 'current_month' 
      ? (props.financial?.payables?.pending || 0)
      : (props.financial?.payables?.pending || 0) + (props.financial?.payables?.overdue || 0)),
    change: selectedPeriod.value === 'current_month' ? "Despesas pendentes" : "Todas as despesas pendentes",
    trend: "neutral",
    icon: "fas fa-file-invoice-dollar",
    color: "orange",
    sparklineData: [70, 72, 75, 78, 76, 79, (props.financial?.payables?.pending || 0) / 100]
  },
  {
    name: selectedPeriod.value === 'current_month' ? "Mensalidades Pagas" : "Total de Pagas",
    value: (props.monthly?.paid_monthly_payments || 0).toString(),
    change: selectedPeriod.value === 'current_month' ? "Recorrentes confirmadas" : "Todas as recorrentes pagas",
    trend: "up",
    icon: "fas fa-check-circle",
    color: "green",
    sparklineData: [55, 58, 62, 65, 67, 69, props.monthly?.paid_monthly_payments || 65]
  }
]);

const quickActions = [
  { name: "Nova Venda", icon: "fas fa-plus", color: "emerald", path: "/sales/create" },
  { name: "Cadastrar Cliente", icon: "fas fa-user-plus", color: "blue", path: "/customers/create" },
  { name: "Novo Produto", icon: "fas fa-box", color: "purple", path: "/products/create" },
  { name: "Relatórios", icon: "fas fa-chart-bar", color: "orange", path: "/reports" }
];

// Atividades reais formatadas
const recentActivities = computed(() => {
  return (props.activities || []).map(activity => ({
    type: activity.type,
    message: activity.title,
    value: activity.amount ? formatCurrency(activity.amount) : activity.description,
    time: formatTimeAgo(activity.date),
    icon: activity.icon,
    color: activity.color
  }));
});

// Função para inicializar o gráfico com duas linhas (Projetado vs Recebido)
const initChart = () => {
  if (chartRef.value) {
    // Limpar instância anterior se existir
    if (chartInstance.value) {
      if (resizeChartHandler.value) {
        window.removeEventListener('resize', resizeChartHandler.value);
      }
      chartInstance.value.dispose();
    }
    
    chartInstance.value = echarts.init(chartRef.value);
    const chart = chartInstance.value;
    
    // Gerar dados baseados no período selecionado
    const generateChartData = () => {
      const months = parseInt(chartPeriod.value);
      const projectedData = [];
      const receivedData = [];
      const monthLabels = [];
      
      // O backend sempre retorna 12 meses de dados (índices 0-11)
      // Precisamos pegar os últimos N meses desses dados
      const startIndex = 12 - months;
      
      for (let i = 0; i < months; i++) {
        const backendIndex = startIndex + i;
        
        if (props.charts?.sales && props.charts.sales[backendIndex]) {
          const dataPoint = props.charts.sales[backendIndex];
          monthLabels.push(dataPoint.month);
          projectedData.push(dataPoint.projected || 0);
          receivedData.push(dataPoint.received || 0);
        } else {
          // Fallback: gerar labels vazios
          const currentDate = new Date();
          const date = new Date(currentDate.getFullYear(), currentDate.getMonth() - (months - 1 - i), 1);
          monthLabels.push(date.toLocaleDateString('pt-BR', { month: 'short' }));
          projectedData.push(0);
          receivedData.push(0);
        }
      }
      
      return { monthLabels, projectedData, receivedData };
    };
    
    const { monthLabels, projectedData, receivedData } = generateChartData();
    
    const option = {
      grid: { top: 50, right: 20, bottom: 40, left: 50 },
      legend: {
        data: ['Receita Projetada', 'Receita Recebida'],
        top: 10,
        left: 'center',
        textStyle: { fontSize: 11 }
      },
      xAxis: {
        type: 'category',
        data: monthLabels,
        axisLabel: { fontSize: 10 }
      },
      yAxis: {
        type: 'value',
        axisLabel: { 
          fontSize: 10, 
          formatter: (value) => {
            if (value >= 1000) return `${(value/1000).toFixed(0)}k`;
            return value.toString();
          }
        }
      },
      series: [
        {
          name: 'Receita Projetada',
          data: projectedData,
          type: 'line',
          smooth: true,
          lineStyle: { color: '#3b82f6', width: 2 },
          itemStyle: { color: '#3b82f6' },
          symbol: 'circle',
          symbolSize: 6,
          label: {
            show: true,
            position: 'top',
            formatter: (params) => {
              const value = params.value || 0;
              if (value === 0) return '';
              if (value >= 1000) return `R$ ${(value/1000).toFixed(1)}k`;
              return `R$ ${value}`;
            },
            fontSize: 10,
            color: '#374151'
          }
        },
        {
          name: 'Receita Recebida',
          data: receivedData,
          type: 'line',
          smooth: true,
          lineStyle: { color: '#10b981', width: 3 },
          areaStyle: {
            color: {
              type: 'linear',
              x: 0, y: 0, x2: 0, y2: 1,
              colorStops: [
                { offset: 0, color: 'rgba(16, 185, 129, 0.3)' },
                { offset: 1, color: 'rgba(16, 185, 129, 0.05)' }
              ]
            }
          },
          itemStyle: { color: '#10b981' },
          symbol: 'circle',
          symbolSize: 6,
          label: {
            show: true,
            position: 'top',
            formatter: (params) => {
              const value = params.value || 0;
              if (value === 0) return '';
              if (value >= 1000) return `R$ ${(value/1000).toFixed(1)}k`;
              return `R$ ${value}`;
            },
            fontSize: 10,
            color: '#374151'
          }
        }
      ],
      tooltip: {
        trigger: 'axis',
        formatter: (params) => {
          let tooltip = `<strong>${params[0].name}</strong><br/>`;
          params.forEach(param => {
            const value = param.value || 0;
            if (value === 0 && param.seriesName === 'Receita Recebida') {
              tooltip += `${param.marker} ${param.seriesName}: <em style="color: #94a3b8;">Nenhum pagamento</em><br/>`;
            } else {
              tooltip += `${param.marker} ${param.seriesName}: ${formatCurrency(value)}<br/>`;
            }
          });
          return tooltip;
        }
      }
    };
    chart.setOption(option);

    // Responsividade
    resizeChartHandler.value = () => chart.resize();
    window.addEventListener('resize', resizeChartHandler.value, { passive: true });
  }
};

onMounted(() => {
  // Inicializar gráfico
  initChart();

  // Sparklines para os cards com dados reais
  metrics.value.forEach((metric, index) => {
    const element = sparklineRefs.value[index];
    if (element) {
      const sparkline = echarts.init(element);
      sparklineInstances.value.push(sparkline);
      const option = {
        grid: { top: 0, right: 0, bottom: 0, left: 0 },
        xAxis: { type: 'category', show: false, data: metric.sparklineData.map((_, i) => i) },
        yAxis: { type: 'value', show: false },
        series: [{
          data: metric.sparklineData,
          type: 'line',
          smooth: true,
          lineStyle: { 
            color: getColorByName(metric.color), 
            width: 2 
          },
          itemStyle: { color: getColorByName(metric.color) },
          symbol: 'none'
        }]
      };
      sparkline.setOption(option);
    }
  });
});

onUnmounted(() => {
  // Remover listener de resize do window
  if (resizeChartHandler.value) {
    window.removeEventListener('resize', resizeChartHandler.value);
  }
  
  // Dispose das instâncias de charts
  if (chartInstance.value) {
    chartInstance.value.dispose();
  }
  
  sparklineInstances.value.forEach(sparkline => {
    if (sparkline) {
      sparkline.dispose();
    }
  });
});

const getColorByName = (colorName) => {
  const colors = {
    emerald: '#10b981',
    blue: '#3b82f6',
    purple: '#8b5cf6',
    orange: '#f97316',
    red: '#ef4444',
    green: '#22c55e'
  };
  return colors[colorName] || '#6b7280';
};

const getColorClasses = (color) => {
  const classes = {
    emerald: 'bg-emerald-100 text-emerald-700',
    blue: 'bg-blue-100 text-blue-700',
    purple: 'bg-purple-100 text-purple-700',
    orange: 'bg-orange-100 text-orange-700',
    red: 'bg-red-100 text-red-700',
    green: 'bg-green-100 text-green-700'
  };
  return classes[color] || 'bg-gray-100 text-gray-700';
};
</script>

<template>
  <DesktopLayout title="Dashboard">
    <Head title="Dashboard" />

    <!-- Super Admin Context Banner -->
    <div v-if="superAdminAccess" class="mb-4 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-lg shadow-lg border-l-4 border-purple-300">
      <div class="p-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <i class="fas fa-crown text-2xl text-yellow-300"></i>
            </div>
            <div class="ml-3">
              <h3 class="text-lg font-semibold">Modo Super Admin</h3>
              <p class="text-sm text-purple-100">
                Você está visualizando o dashboard da equipe: <strong>{{ user?.team }}</strong>
              </p>
            </div>
          </div>
          <div class="flex-shrink-0 ml-4">
            <button 
              @click="returnToOriginalTeam"
              class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 hover:bg-opacity-30 text-white text-sm font-medium rounded-md transition-all duration-200 hover:scale-105"
            >
              <i class="fas fa-arrow-left mr-2"></i>
              Voltar ao Super Admin
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Welcome Section - Mobile Optimized -->
    <div class="mb-6">
      <div class="sm:hidden">
        <h1 v-if="superAdminAccess" class="text-2xl font-bold text-gray-900 mb-1">
          <i class="fas fa-crown text-purple-500 mr-2"></i>
          Super Admin - {{ user?.team }}
        </h1>
        <h1 v-else class="text-2xl font-bold text-gray-900 mb-1">Olá, {{ user?.name?.split(' ')[0] || 'Usuário' }}! 👋</h1>
        <p v-if="superAdminAccess" class="text-sm text-gray-600">Visualizando dashboard da equipe</p>
        <p v-else class="text-sm text-gray-600">Aqui está um resumo do seu negócio hoje</p>
      </div>
      <div class="hidden sm:block">
        <h1 v-if="superAdminAccess" class="text-3xl font-bold text-gray-900 mb-2">
          <i class="fas fa-crown text-purple-500 mr-2"></i>
          Super Admin - {{ user?.team }}
        </h1>
        <h1 v-else class="text-3xl font-bold text-gray-900 mb-2">Olá, {{ user?.name?.split(' ')[0] || 'Usuário' }}! 👋</h1>
        <p v-if="superAdminAccess" class="text-gray-600">Você está visualizando o dashboard desta equipe como Super Administrador</p>
        <p v-else class="text-gray-600">Aqui está um resumo do seu negócio hoje</p>
      </div>
    </div>

    <!-- Super Admin Access Alert -->
    <div v-if="superAdminAccess" class="mb-6">
      <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl p-4 text-white shadow-lg">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
              <i class="fas fa-crown text-yellow-300 text-lg"></i>
            </div>
            <div>
              <h3 class="font-semibold text-lg">Modo Super Admin</h3>
              <p class="text-purple-100 text-sm">Você está visualizando a equipe: <strong>{{ user?.team }}</strong></p>
            </div>
          </div>
          <form method="POST" action="/super-admin/teams/return" class="inline">
            <input type="hidden" name="_token" :value="$page.props.csrf_token" />
            <button type="submit" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-200 flex items-center space-x-2">
              <i class="fas fa-arrow-left"></i>
              <span>Voltar ao Super Admin</span>
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Filtro de Período -->
    <div class="mb-6">
      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-sm font-semibold text-gray-900">Período de Exibição</h3>
          <i class="fas fa-filter text-gray-400 text-sm"></i>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <button
            @click="changePeriod('current_month')"
            :class="[
              'px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200',
              selectedPeriod === 'current_month'
                ? 'bg-blue-500 text-white shadow-md'
                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            ]"
          >
            <i class="fas fa-calendar-alt mr-2"></i>
            Mês Atual
          </button>
          <button
            @click="changePeriod('all_data')"
            :class="[
              'px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200',
              selectedPeriod === 'all_data'
                ? 'bg-blue-500 text-white shadow-md'
                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            ]"
          >
            <i class="fas fa-database mr-2"></i>
            Todos os Dados
          </button>
        </div>
        <div class="mt-2 text-xs text-gray-500">
          {{ selectedPeriod === 'current_month' ? 'Exibindo dados do mês atual e cobranças vencidas' : 'Exibindo todos os dados históricos' }}
        </div>
      </div>
    </div>

    <!-- Quick Actions - Mobile First -->
    <div class="mb-6">
      <h2 class="text-lg font-semibold text-gray-900 mb-3">Ações Rápidas</h2>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a 
          v-for="action in quickActions" 
          :key="action.name"
          :href="action.path"
          class="flex flex-col items-center p-4 bg-white rounded-xl border border-gray-200 hover:shadow-md transition-shadow"
        >
          <div 
            class="w-12 h-12 rounded-xl flex items-center justify-center mb-2"
            :class="getColorClasses(action.color)"
          >
            <i :class="action.icon" class="text-lg"></i>
          </div>
          <span class="text-xs sm:text-sm font-medium text-gray-900 text-center">{{ action.name }}</span>
        </a>
      </div>
    </div>

    <!-- Metrics Cards - Mobile Optimized Grid -->
    <div class="mb-6">
      <h2 class="text-lg font-semibold text-gray-900 mb-3">Métricas de Mensalidades</h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div 
          v-for="(metric, index) in metrics" 
          :key="metric.name"
          class="bg-white rounded-xl p-4 border border-gray-200 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <div 
              class="w-10 h-10 rounded-lg flex items-center justify-center"
              :class="getColorClasses(metric.color)"
            >
              <i :class="metric.icon" class="text-sm"></i>
            </div>
            <div class="w-16 h-8">
              <div :ref="el => sparklineRefs[index] = el" class="w-full h-full"></div>
            </div>
          </div>
          
          <div>
            <p class="text-xs text-gray-600 mb-1">{{ metric.name }}</p>
            
            <TooltipCard 
              v-if="metric.name === 'Total em Atraso' && monthly?.overdue_customers?.length > 0"
              :title="`${monthly.overdue_customers.length} Cliente${monthly.overdue_customers.length !== 1 ? 's' : ''} em Atraso`"
              position="bottom"
            >
              <div class="flex items-center gap-2 cursor-pointer group">
                <p class="text-xl sm:text-2xl font-bold text-gray-900 mb-1">{{ metric.value }}</p>
                <i class="fas fa-info-circle text-red-500 text-sm group-hover:scale-110 transition-transform" aria-label="Ver clientes em atraso"></i>
              </div>
              
              <template #content>
                <div class="space-y-2">
                  <div 
                    v-for="(customer, idx) in processedOverdueCustomers" 
                    :key="idx"
                    class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0"
                  >
                    <div class="flex-1 min-w-0 mr-3">
                      <p 
                        class="text-sm font-medium text-gray-900 truncate" 
                        :title="customer.fullName"
                      >
                        {{ customer.firstName }}
                      </p>
                      <p class="text-xs text-gray-500">
                        {{ customer.installments_count }} parcela{{ customer.installments_count !== 1 ? 's' : '' }} • 
                        {{ customer.days_overdue }} dia{{ customer.days_overdue !== 1 ? 's' : '' }}
                      </p>
                    </div>
                    <p class="text-sm font-semibold text-red-600 whitespace-nowrap">
                      {{ formatCurrency(customer.total_amount) }}
                    </p>
                  </div>
                </div>
              </template>
            </TooltipCard>
            
            <p v-else class="text-xl sm:text-2xl font-bold text-gray-900 mb-1">{{ metric.value }}</p>
            
            <div class="flex items-center">
              <span 
                class="text-xs font-medium"
                :class="{
                  'text-emerald-600': metric.trend === 'up',
                  'text-red-600': metric.trend === 'down',
                  'text-gray-600': metric.trend === 'neutral'
                }"
              >
                <i 
                  :class="{
                    'fas fa-arrow-up': metric.trend === 'up',
                    'fas fa-arrow-down': metric.trend === 'down',
                    'fas fa-minus': metric.trend === 'neutral'
                  }" 
                  class="mr-1"
                ></i>
                {{ metric.change }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Charts and Activities - Mobile Responsive Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Revenue Chart -->
      <div class="lg:col-span-2 bg-white rounded-xl p-4 sm:p-6 border border-gray-200">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-900">Receita dos Últimos Meses</h3>
          <select v-model="chartPeriod" @change="updateChart" class="text-sm border-gray-300 rounded-lg focus:border-emerald-500 focus:ring-emerald-500">
            <option value="1">Mês Atual</option>
            <option value="3">Últimos 3 meses</option>
            <option value="6">Últimos 6 meses</option>
            <option value="12">Últimos 12 meses</option>
          </select>
        </div>
        <div ref="chartRef" class="w-full h-64 sm:h-80"></div>
      </div>

      <!-- Recent Activities -->
      <div class="bg-white rounded-xl p-4 sm:p-6 border border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Atividades Recentes</h3>
        <div class="space-y-4">
          <div 
            v-for="activity in recentActivities" 
            :key="activity.message"
            class="flex items-start space-x-3"
          >
            <div 
              class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
              :class="getColorClasses(activity.color)"
            >
              <i :class="activity.icon" class="text-xs"></i>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-900">{{ activity.message }}</p>
              <p class="text-sm text-gray-600">{{ activity.value }}</p>
              <p class="text-xs text-gray-500">{{ activity.time }} atrás</p>
            </div>
          </div>
        </div>
        
        <Link 
          :href="route('financial.index')" 
          class="block w-full mt-4 py-2 text-center text-sm text-emerald-600 hover:text-emerald-700 font-medium border border-emerald-200 rounded-lg hover:bg-emerald-50 transition-colors"
        >
          Ver todas as atividades
        </Link>
      </div>
    </div>

    <!-- Mobile Bottom Actions -->
    <div class="sm:hidden fixed bottom-4 left-4 right-4 z-40">
      <!-- Botão FAB quando recolhido -->
      <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0 scale-95"
        enter-to-class="opacity-100 scale-100"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100 scale-100"
        leave-to-class="opacity-0 scale-95"
      >
        <button 
          v-if="!quickActionsExpanded"
          @click="toggleQuickActions"
          aria-label="Abrir ações rápidas"
          class="ml-auto w-14 h-14 bg-emerald-600 hover:bg-emerald-700 text-white rounded-full shadow-lg flex items-center justify-center transition-all"
        >
          <i class="fas fa-bars text-xl"></i>
        </button>
      </Transition>

      <!-- Barra expandida -->
      <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0 translate-y-4"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 translate-y-4"
      >
        <div v-if="quickActionsExpanded" class="bg-white rounded-full shadow-lg border border-gray-200 p-3">
          <div class="flex items-center justify-around">
            <Link href="/sales/create" class="flex flex-col items-center space-y-1 text-emerald-600 hover:text-emerald-700 transition-colors">
              <i class="fas fa-plus text-lg"></i>
              <span class="text-xs">Nova Venda</span>
            </Link>
            <Link href="/sales" class="flex flex-col items-center space-y-1 text-blue-600 hover:text-blue-700 transition-colors">
              <i class="fas fa-search text-lg"></i>
              <span class="text-xs">Buscar</span>
            </Link>
            <Link href="/reports" class="flex flex-col items-center space-y-1 text-purple-600 hover:text-purple-700 transition-colors">
              <i class="fas fa-chart-bar text-lg"></i>
              <span class="text-xs">Relatórios</span>
            </Link>
            <button @click="toggleNotificationsModal" aria-label="Abrir notificações" class="flex flex-col items-center space-y-1 text-orange-600 hover:text-orange-700 transition-colors">
              <i class="fas fa-bell text-lg"></i>
              <span class="text-xs">Notificações</span>
            </button>
            <button @click="toggleQuickActions" aria-label="Fechar ações rápidas" class="flex flex-col items-center space-y-1 text-gray-600 hover:text-gray-700 transition-colors">
              <i class="fas fa-times text-lg"></i>
              <span class="text-xs">Fechar</span>
            </button>
          </div>
        </div>
      </Transition>
    </div>

    <!-- Modal de Notificações -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div 
          v-if="showNotificationsModal" 
          @click="closeNotificationsModal"
          class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center px-4"
        >
          <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
          >
            <div 
              @click.stop
              class="bg-white rounded-xl shadow-2xl w-full max-w-sm sm:max-w-md mx-auto max-h-[80vh] overflow-hidden flex flex-col"
            >
              <!-- Header do Modal -->
              <div class="px-4 sm:px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-gradient-to-r from-orange-50 to-white">
                <div class="flex items-center space-x-3">
                  <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-bell text-orange-600 text-lg"></i>
                  </div>
                  <div>
                    <h3 class="text-lg font-semibold text-gray-900">Notificações</h3>
                    <p class="text-xs text-gray-500">Últimas atualizações</p>
                  </div>
                </div>
                <button 
                  @click="closeNotificationsModal"
                  aria-label="Fechar modal de notificações"
                  class="w-8 h-8 rounded-full hover:bg-gray-100 flex items-center justify-center transition-colors"
                >
                  <i class="fas fa-times text-gray-400 hover:text-gray-600"></i>
                </button>
              </div>

              <!-- Conteúdo do Modal -->
              <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                <div v-if="!activities || activities.length === 0" class="text-center py-12">
                  <i class="fas fa-bell-slash text-gray-300 text-4xl mb-4"></i>
                  <p class="text-gray-500 text-sm">Nenhuma notificação no momento</p>
                </div>

                <div v-else class="space-y-3">
                  <div 
                    v-for="(activity, index) in recentActivities" 
                    :key="index"
                    class="flex items-start space-x-3 p-3 rounded-lg hover:bg-gray-50 transition-colors"
                  >
                    <div 
                      class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0"
                      :class="getColorClasses(activity.color)"
                    >
                      <i :class="activity.icon" class="text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-900">{{ activity.message }}</p>
                      <p class="text-sm text-gray-600 mt-1">{{ activity.value }}</p>
                      <p class="text-xs text-gray-400 mt-1">{{ activity.time }} atrás</p>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Footer do Modal -->
              <div class="px-4 sm:px-6 py-4 border-t border-gray-200 bg-gray-50">
                <Link 
                  :href="route('financial.index')" 
                  @click="closeNotificationsModal"
                  class="block w-full py-2 text-center text-sm font-medium text-emerald-600 hover:text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors"
                >
                  Ver todas as atividades
                </Link>
              </div>
            </div>
          </Transition>
        </div>
      </Transition>
    </Teleport>
  </DesktopLayout>
</template>

<style scoped>
/* Garantir que gráficos sejam responsivos */
.echarts-container {
  width: 100% !important;
  height: 100% !important;
}

/* Melhor espaçamento em mobile */
@media (max-width: 640px) {
  .grid-cols-2 > * {
    min-height: 100px;
  }
}

/* Smooth transitions */
* {
  transition: all 0.2s ease-in-out;
}

/* Better touch targets on mobile */
@media (max-width: 768px) {
  button, a {
    min-height: 44px;
    min-width: 44px;
  }
}
</style>