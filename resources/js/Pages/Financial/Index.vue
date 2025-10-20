<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import { formatDateOnlyBR, formatDateTimeBR, parseDateOnlyLocal, todayAsYYYYMMDD } from '@/utils/date.js';

const props = defineProps({
  transactions: {
    type: Object,
    default: () => ({ data: [], links: [], total: 0 })
  },
  customers: {
    type: Array,
    default: () => []
  },
  products: {
    type: Array,
    default: () => []
  },
  suppliers: {
    type: Array,
    default: () => []
  },
  categories: {
    type: Array,
    default: () => []
  },
  stats: {
    type: Object,
    default: () => ({ receivables: {}, payables: {} })
  },
  yearlyStats: {
    type: Object,
    default: () => ({ receivables: {}, payables: {} })
  },
  filters: {
    type: Object,
    default: () => ({})
  },
  flash: {
    type: Object,
    default: () => ({ success: null, error: null, message: null })
  }
});

// Estado reativo
const activeTab = ref(props.filters?.tab || props.filters?.type || 'all');
const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');
const customerId = ref(props.filters?.customer_id || '');
const supplierId = ref(props.filters?.supplier_id || '');
const categoryFilter = ref(props.filters?.category || '');
const selectedMonth = ref(props.filters?.month || '');
const selectedYear = ref(props.filters?.year || '');
const perPage = ref(props.filters?.per_page || '15');

// Estado para visualização inteligente por cliente
const showCustomerView = ref(false);
const customerReceivables = ref([]);
const customerStats = ref({});
const selectedTransaction = ref(null);
const showModal = ref(false);
const loadingCustomerData = ref(false);

// Estado para expansão de clientes na aba "Todas"
const expandedCustomers = ref(new Set());
const expandedPayableCustomers = ref(new Set());

// Estado para transações carregadas de cada cliente (cache)
const customerTransactionsCache = ref(new Map());
const customerLoadingState = ref(new Map());
const customerHasMore = ref(new Map());
const customerCurrentPage = ref(new Map());

// Estado para toast notifications
const toastMessage = ref('');
const toastType = ref('success');
const showToastNotification = ref(false);

// Estado para loading de marcar como pago
const markingAsPaid = ref(new Set()); // Armazena IDs das transações sendo processadas
const markAsPaidCancelToken = ref(null); // Armazena o cancel token da última requisição de marcar como pago

// Estado para modal de confirmação de exclusão
const showDeleteConfirmModal = ref(false);
const transactionToDelete = ref(null);
const deleteModalLoading = ref(false);

// Estados para modais de WhatsApp
const showWhatsAppModal = ref(false);
const whatsappModalType = ref('message'); // 'message', 'pdf', 'image'
const selectedWhatsAppTransaction = ref(null);
const whatsappForm = ref({
  message: '',
  phone: '',
  caption: '',
  pdf_file: null,
  image_file: null
});
const whatsappTemplates = ref([]);
const loadingWhatsApp = ref(false);

// 🔧 HELPER: Normalizar ID do cliente para garantir consistência no cache
// Sempre converte para Number para evitar problemas de tipo (string vs number)
const normalizeCustomerId = (id) => {
  if (id === null || id === undefined || id === '') return null;
  const normalized = Number(id);
  return isNaN(normalized) ? null : normalized;
};

// Abas do sistema
const tabs = [
  { key: 'all', name: 'Todos', icon: 'fas fa-chart-bar', color: 'emerald' },
  { key: 'receivable', name: 'A Receber', icon: 'fas fa-clock', color: 'yellow' },
  { key: 'receivable-history', name: 'Histórico Recebimentos', icon: 'fas fa-arrow-up', color: 'emerald' },
  { key: 'customer-receivables', name: 'Por Cliente', icon: 'fas fa-users', color: 'blue' },
  { key: 'payable', name: 'A Pagar (Clientes)', icon: 'fas fa-exclamation-triangle', color: 'red' },
  { key: 'payable-suppliers', name: 'A Pagar (Fornecedores)', icon: 'fas fa-truck', color: 'orange' },
  { key: 'payable-history', name: 'Histórico Pagamentos', icon: 'fas fa-arrow-down', color: 'purple' },
  { key: 'statement', name: 'Extrato', icon: 'fas fa-receipt', color: 'indigo' }
];

// Status disponíveis
const statusOptions = [
  { value: '', label: 'Todos os Status' },
  { value: 'pending', label: 'Pendente', color: 'yellow' },
  { value: 'paid', label: 'Pago', color: 'emerald' },
  { value: 'overdue', label: 'Em Atraso', color: 'red' },
  { value: 'cancelled', label: 'Cancelado', color: 'gray' }
];

// Computadas
const currentStats = computed(() => {
  if (activeTab.value === 'all') {
    return props.yearlyStats?.receivables;
  } else if (['receivable', 'receivable-history'].includes(activeTab.value)) {
    return props.stats?.receivables;
  } else if (['payable', 'payable-suppliers', 'payable-history'].includes(activeTab.value)) {
    return props.stats?.payables;
  }
  return null;
});

// Textos dos cards que mudam conforme a aba
const cardLabels = computed(() => {
  const isMonthly = activeTab.value !== 'all';
  return {
    total: isMonthly ? 'Total do Mês' : 'Total',
    pending: isMonthly ? 'Pendente do Mês' : 'Pendente',
    paid: isMonthly ? 'Pago do Mês' : 'Pago',
    overdue: isMonthly ? 'Em Atraso do Mês' : 'Em Atraso',
    overduePreviousMonths: 'Atraso de Meses Anteriores'
  };
});

// Ícone do card total que muda conforme a aba
const totalIcon = computed(() => {
  return activeTab.value === 'all' ? 'fas fa-calculator' : 'fas fa-calendar-alt';
});

const filteredTransactions = computed(() => {
  const transactions = props.transactions?.data || [];
  
  switch (activeTab.value) {
    case 'all':
      // TODOS: todas as transações de recebimento
      return transactions.filter(t => t.type === 'receivable');
      
    case 'receivable':
      // A RECEBER: o backend já filtra pendentes, em atraso E pagas nas últimas 24h
      // Apenas garantir que são do tipo receivable (o backend já faz o filtro correto)
      return transactions.filter(t => t.type === 'receivable');
      
    case 'receivable-history':
      // HISTÓRICO RECEBIMENTOS: apenas receivables pagas
      return transactions.filter(t => t.type === 'receivable' && t.status === 'paid');
      
    case 'payable':
      // A PAGAR (CLIENTES): contas a pagar de clientes apenas - pendentes e em atraso sem supplier_id
      return transactions.filter(t => t.type === 'payable' && !t.supplier_id && ['pending', 'overdue'].includes(t.status));
      
    case 'payable-suppliers':
      // A PAGAR (FORNECEDORES): apenas transações com fornecedores
      return transactions.filter(t => t.type === 'payable' && t.supplier_id && ['pending', 'overdue'].includes(t.status));
      
    case 'payable-history':
      // HISTÓRICO PAGAMENTOS: apenas payables pagas
      return transactions.filter(t => t.type === 'payable' && t.status === 'paid');
      
    case 'statement':
      // EXTRATO: apenas transações pagas (receivable e payable)
      return transactions.filter(t => t.status === 'paid');
      
    default:
      return transactions.filter(t => t.type === activeTab.value);
  }
});

// Transações agrupadas por cliente/fornecedor
const groupedByCustomer = computed(() => {
  if (!['all', 'receivable', 'receivable-history', 'payable', 'payable-suppliers', 'payable-history'].includes(activeTab.value)) return {};
  
  const grouped = {};
  filteredTransactions.value.forEach(transaction => {
    // Para transações de fornecedores, agrupar por supplier_id
    if (activeTab.value === 'payable-suppliers' && transaction.supplier_id) {
      const supplierId = transaction.supplier_id;
      const supplierName = transaction.supplier?.name || 'Fornecedor não informado';
      
      if (!grouped[supplierId]) {
        grouped[supplierId] = {
          supplier: transaction.supplier || { name: 'Fornecedor não informado' },
          transactions: [],
          mostUrgent: null
        };
      }
      
      grouped[supplierId].transactions.push(transaction);
    } else {
      // Para outras transações, agrupar por customer_id
      const customerId = transaction.customer_id || 'no-customer';
      const customerName = transaction.customer?.name || 'Cliente não informado';
      
      if (!grouped[customerId]) {
        grouped[customerId] = {
          customer: transaction.customer || { name: 'Cliente não informado' },
          transactions: [],
          mostUrgent: null
        };
      }
      
      grouped[customerId].transactions.push(transaction);
    }
  });
  
  // Para cada cliente, ordenar transações e definir a próxima parcela pendente
  Object.keys(grouped).forEach(customerId => {
    const group = grouped[customerId];
    
    // Ordenar por data de vencimento (crescente): 1/12, 2/12, 3/12...
    group.transactions.sort((a, b) => {
      const dateA = parseDateOnlyLocal(a.due_date);
      const dateB = parseDateOnlyLocal(b.due_date);
      return dateA - dateB; // Ordem cronológica crescente
    });
    
    // Encontrar a PRIMEIRA parcela PENDENTE (não paga)
    // Se pagou 1/12 e 2/12, mostrar 3/12
    const firstPending = group.transactions.find(t => t.status === 'pending' || t.status === 'overdue');
    
    // Se não houver pendente, mostrar a primeira da lista (pode ser paga recentemente)
    group.mostUrgent = firstPending || group.transactions[0];
  });
  
  return grouped;
});

// Opções de quantidade por página
const perPageOptions = [
  { value: '10', label: '10 por página' },
  { value: '15', label: '15 por página' },
  { value: '50', label: '50 por página' },
  { value: '100', label: '100 por página' }
];

// Funções
const changeTab = (tab) => {
  activeTab.value = tab;
  applyFilters();
};

const applyFilters = () => {
  if (activeTab.value === 'customer-receivables') {
    loadCustomerReceivables();
    return;
  }

  // Mapear abas para tipos corretos
  const typeMapping = {
    'receivable': 'receivable',
    'receivable-history': 'receivable', 
    'payable': 'payable',
    'payable-suppliers': 'payable',
    'payable-history': 'payable',
    'statement': 'statement', // Extrato mostra todas as transações
    'all': 'receivable' // Para "Todos", mostre receivables por padrão
  };
  
  const params = {
    type: activeTab.value === 'all' ? undefined : typeMapping[activeTab.value],
    tab: activeTab.value, // Sempre enviar a aba atual
    search: search.value || undefined,
    status: status.value || undefined,
    customer_id: customerId.value || undefined,
    supplier_id: supplierId.value || undefined,
    category: categoryFilter.value || undefined,
    month: selectedMonth.value || undefined,
    year: selectedYear.value || undefined,
    per_page: perPage.value || undefined,
  };

  // Para statement, não filtrar por type específico
  if (activeTab.value === 'statement') {
    params.type = 'statement';
  }

  // Remove parâmetros vazios
  Object.keys(params).forEach(key => {
    if (params[key] === undefined || params[key] === '') {
      delete params[key];
    }
  });

  router.get('/financial', params, {
    preserveState: true,
    replace: true,
  });
};

// Função para carregar contas por cliente
const loadCustomerReceivables = async () => {
  loadingCustomerData.value = true;
  try {
    const response = await fetch('/financial/receivables-by-customer');
    const data = await response.json();
    customerReceivables.value = data.receivables;
    customerStats.value = {
      total_customers: data.total_customers,
      overdue_customers: data.overdue_customers,
      upcoming_customers: data.upcoming_customers
    };
  } catch (error) {
    console.error('Erro ao carregar contas por cliente:', error);
  } finally {
    loadingCustomerData.value = false;
  }
};

// Função para abrir modal com detalhes
const openTransactionModal = (transaction) => {
  selectedTransaction.value = transaction;
  showModal.value = true;
};

// Função para fechar modal
const closeModal = () => {
  showModal.value = false;
  selectedTransaction.value = null;
};

const resetFilters = () => {
  search.value = '';
  status.value = '';
  customerId.value = '';
  selectedMonth.value = '';
  selectedYear.value = '';
  perPage.value = '15';
  applyFilters();
};

const deleteTransaction = (transaction) => {
  transactionToDelete.value = transaction;
  showDeleteConfirmModal.value = true;
};

const confirmDelete = () => {
  if (!transactionToDelete.value) return;
  
  deleteModalLoading.value = true;
  
  router.delete(`/financial/${transactionToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      closeDeleteConfirmModal();
    },
    onError: (errors) => {
      console.error('Erro ao excluir:', errors);
      deleteModalLoading.value = false;
    },
    onFinish: () => {
      deleteModalLoading.value = false;
    }
  });
};

const closeDeleteConfirmModal = () => {
  showDeleteConfirmModal.value = false;
  transactionToDelete.value = null;
  deleteModalLoading.value = false;
};

// Função para excluir todas as contas de um cliente
const deleteAllCustomerTransactions = (customerId, customerName) => {
  if (confirm(`Tem certeza que deseja excluir TODAS as contas a receber (pendentes e pagas) do cliente "${customerName}"?\n\nEsta ação não pode ser desfeita!`)) {
    router.delete(`/financial/customer/${customerId}/delete-all`, {
      preserveScroll: true,
      onError: (errors) => {
        console.error('Erro ao excluir contas:', errors);
      }
    });
  }
};

const markAsPaid = (transaction) => {
  // Cancelar requisição anterior se existir
  if (markAsPaidCancelToken.value) {
    markAsPaidCancelToken.value.cancel();
  }
  
  // Adicionar ID da transação ao conjunto de loading
  markingAsPaid.value.add(transaction.id);
  
  // 🔧 Normalizar customer_id para garantir consistência no cache
  const customerId = normalizeCustomerId(transaction.customer_id);
  
  router.post(`/financial/${transaction.id}/mark-paid`, {}, {
    preserveScroll: true,
    only: ['transactions', 'stats', 'flash'], // Incluir flash para limpar mensagens antigas
    onCancelToken: (cancelToken) => {
      // Armazenar o cancel token para poder cancelar esta requisição no futuro
      markAsPaidCancelToken.value = cancelToken;
    },
    onSuccess: () => {
      // Limpar o cancel token em caso de sucesso
      markAsPaidCancelToken.value = null;
      
      // 🔥 INVALIDAR O CACHE do cliente para forçar recarregar da API
      if (customerId !== null) {
        customerTransactionsCache.value.delete(customerId);
        
        // Se o cliente está expandido, recarregar as transações IMEDIATAMENTE
        if (isCustomerExpanded(customerId)) {
          loadCustomerTransactions(customerId, 1);
        }
      }
    },
    onError: (errors) => {
      console.error('❌ markAsPaid frontend - Erro:', errors);
      showToast('Erro ao marcar como pago', 'error');
    },
    onFinish: () => {
      // Remover do conjunto de loading ao finalizar (sucesso, erro ou cancelamento)
      markingAsPaid.value.delete(transaction.id);
    }
  });
};

// Função para atualizar transação localmente
const updateTransactionLocally = (transactionId, updates) => {
  // Atualizar na lista principal de transações
  if (props.transactions && props.transactions.data) {
    const transactionIndex = props.transactions.data.findIndex(t => t.id === transactionId);
    if (transactionIndex !== -1) {
      Object.assign(props.transactions.data[transactionIndex], updates);
    }
  }
  
  // Atualizar em customerReceivables se existir
  if (customerReceivables.value && customerReceivables.value.length > 0) {
    const customerTransactionIndex = customerReceivables.value.findIndex(t => t.id === transactionId);
    if (customerTransactionIndex !== -1) {
      Object.assign(customerReceivables.value[customerTransactionIndex], updates);
    }
  }
  
  // Atualizar no cache de transações do cliente (para listas expandidas)
  customerTransactionsCache.value.forEach((transactions, customerId) => {
    const txIndex = transactions.findIndex(t => t.id === transactionId);
    if (txIndex !== -1) {
      Object.assign(transactions[txIndex], updates);
    }
  });
  
  // Atualizar transação selecionada se for a mesma
  if (selectedTransaction.value && selectedTransaction.value.id === transactionId) {
    Object.assign(selectedTransaction.value, updates);
  }
};

// Função para verificar se uma transação está sendo processada
const isMarkingAsPaid = (transactionId) => {
  return markingAsPaid.value.has(transactionId);
};

// Função para carregar transações de um cliente
const loadCustomerTransactions = async (customerId, page = 1) => {
  // 🔧 Normalizar customer_id para garantir consistência
  const normalizedId = normalizeCustomerId(customerId);
  
  if (normalizedId === null) {
    console.error('❌ loadCustomerTransactions: ID inválido', customerId);
    return;
  }
  
  try {
    customerLoadingState.value.set(normalizedId, true);
    
    const response = await fetch(`/financial/customers/${normalizedId}/transactions?page=${page}`);
    const data = await response.json();
    
    if (page === 1) {
      // Primeira página: substituir cache COMPLETAMENTE
      customerTransactionsCache.value.set(normalizedId, data.transactions);
    } else {
      // Páginas seguintes: adicionar ao cache existente
      const existing = customerTransactionsCache.value.get(normalizedId) || [];
      customerTransactionsCache.value.set(normalizedId, [...existing, ...data.transactions]);
    }
    
    customerHasMore.value.set(normalizedId, data.has_more);
    customerCurrentPage.value.set(normalizedId, page);
    
  } catch (error) {
    console.error('❌ Erro ao carregar transações do cliente:', error);
    showToast('Erro ao carregar transações', 'error');
  } finally {
    customerLoadingState.value.set(normalizedId, false);
  }
};

// Função para carregar mais transações de um cliente
const loadMoreCustomerTransactions = async (customerId) => {
  const normalizedId = normalizeCustomerId(customerId);
  if (normalizedId === null) return;
  
  const currentPage = customerCurrentPage.value.get(normalizedId) || 1;
  await loadCustomerTransactions(normalizedId, currentPage + 1);
};

// Função para expandir/contrair cliente
const toggleCustomerExpansion = async (customerId) => {
  const normalizedId = normalizeCustomerId(customerId);
  if (normalizedId === null) return;
  
  const newExpanded = new Set(expandedCustomers.value);
  if (newExpanded.has(normalizedId)) {
    newExpanded.delete(normalizedId);
  } else {
    newExpanded.add(normalizedId);
    // Carregar transações ao expandir (se ainda não carregou)
    if (!customerTransactionsCache.value.has(normalizedId)) {
      await loadCustomerTransactions(normalizedId, 1);
    } else {
      // Cache já existente
    }
  }
  expandedCustomers.value = newExpanded;
};

// Verificar se cliente está expandido
const isCustomerExpanded = (customerId) => {
  const normalizedId = normalizeCustomerId(customerId);
  return normalizedId !== null && expandedCustomers.value.has(normalizedId);
};

// Obter transações de um cliente do cache (excluindo a mostUrgent para evitar duplicação)
const getCustomerTransactions = (customerId) => {
  const normalizedId = normalizeCustomerId(customerId);
  if (normalizedId === null) return [];
  
  const allTransactions = customerTransactionsCache.value.get(normalizedId) || [];
  const grouped = groupedByCustomer.value[normalizedId];
  
  // Se não há transações ou não há grupo, retornar vazio
  if (!allTransactions.length || !grouped) {
    return allTransactions;
  }
  
  // Filtrar para NÃO incluir a mostUrgent (ela já é exibida no topo com a estrela)
  const mostUrgentId = grouped.mostUrgent?.id;
  if (mostUrgentId) {
    return allTransactions.filter(t => t.id !== mostUrgentId);
  }
  
  return allTransactions;
};

// Verificar se cliente está carregando
const isCustomerLoading = (customerId) => {
  const normalizedId = normalizeCustomerId(customerId);
  return normalizedId !== null && (customerLoadingState.value.get(normalizedId) || false);
};

// Verificar se cliente tem mais transações
const hasMoreTransactions = (customerId) => {
  const normalizedId = normalizeCustomerId(customerId);
  return normalizedId !== null && (customerHasMore.value.get(normalizedId) || false);
};

// Funções para expansão de clientes na aba payable
const togglePayableCustomerExpansion = (customerId) => {
  const newExpanded = new Set(expandedPayableCustomers.value);
  if (newExpanded.has(customerId)) {
    newExpanded.delete(customerId);
  } else {
    newExpanded.add(customerId);
  }
  expandedPayableCustomers.value = newExpanded;
};

const isPayableCustomerExpanded = (customerId) => {
  return expandedPayableCustomers.value.has(customerId);
};

// Função para exibir toast
const showToast = (message, type = 'success') => {
  toastMessage.value = message;
  toastType.value = type;
  showToastNotification.value = true;
  
  // Auto-hide after 3 seconds
  setTimeout(() => {
    showToastNotification.value = false;
  }, 3000);
};

// 📱 FUNÇÕES WHATSAPP
const openWhatsAppModal = (transaction, type = 'message') => {
  selectedWhatsAppTransaction.value = transaction;
  whatsappModalType.value = type;
  
  // Pré-preencher telefone do cliente
  whatsappForm.value.phone = transaction.customer?.phone || '';
  
  // Pré-preencher mensagem baseada no template
  if (type === 'message') {
    whatsappForm.value.message = getDefaultMessage(transaction);
  } else if (type === 'confirmation') {
    whatsappForm.value.message = getPaymentConfirmationMessage(transaction);
  } else {
    whatsappForm.value.caption = getDefaultCaption(transaction);
  }
  
  showWhatsAppModal.value = true;
  
  // Carregar templates se for mensagem de texto ou confirmação
  if (type === 'message' || type === 'confirmation') {
    loadWhatsAppTemplates();
  }
};

const closeWhatsAppModal = () => {
  showWhatsAppModal.value = false;
  selectedWhatsAppTransaction.value = null;
  whatsappForm.value = {
    message: '',
    phone: '',
    caption: '',
    pdf_file: null,
    image_file: null
  };
};

const loadWhatsAppTemplates = async () => {
  try {
    const response = await fetch('/financial/whatsapp/templates');
    const data = await response.json();
    whatsappTemplates.value = data.templates;
  } catch (error) {
    console.error('Erro ao carregar templates:', error);
  }
};

const applyTemplate = (templateKey) => {
  if (whatsappTemplates.value[templateKey]) {
    whatsappForm.value.message = whatsappTemplates.value[templateKey].message;
  }
};

const getDefaultMessage = (transaction) => {
  // Verificar se é uma conta recém paga (últimas 24h)
  const isRecentlyPaidTx = isRecentlyPaid(transaction);
  const isOverdue = parseDateOnlyLocal(transaction.due_date) < parseDateOnlyLocal(todayAsYYYYMMDD());
  
  // Mensagem de confirmação para contas recém pagas
  if (isRecentlyPaidTx) {
    return `Olá ${transaction.customer?.name || '[Nome]'}! ✅

🎉 *PAGAMENTO CONFIRMADO!*

Recebemos com sucesso o pagamento de R$ ${(transaction.amount && !isNaN(Number(transaction.amount)) ? Number(transaction.amount).toFixed(2).replace('.', ',') : '0,00')} referente a ${transaction.product?.name || 'nosso serviço'}.

📋 *Detalhes:*
• Vencimento: ${formatDate(transaction.due_date)}
• Status: ✅ PAGO
• Data do pagamento: ${formatDate(transaction.paid_at)}

Obrigado pela pontualidade! Seus serviços continuam ativos.

Atenciosamente,
Nossa empresa 💙`;
  }
  
  // Mensagens para contas pendentes
  if (isOverdue) {
    return `Olá ${transaction.customer?.name || '[Nome]'}! 📅

Identificamos que o pagamento de R$ ${(transaction.amount && !isNaN(Number(transaction.amount)) ? Number(transaction.amount).toFixed(2).replace('.', ',') : '0,00')} referente a ${transaction.product?.name || 'nosso serviço'} venceu em ${formatDate(transaction.due_date)}.

Para evitar juros e manter seus serviços ativos, efetue o pagamento o quanto antes.

Dúvidas? Entre em contato conosco!

Atenciosamente,
Nossa empresa`;
  } else {
    return `Olá ${transaction.customer?.name || '[Nome]'}! 📋

Lembramos que o pagamento de R$ ${(transaction.amount && !isNaN(Number(transaction.amount)) ? Number(transaction.amount).toFixed(2).replace('.', ',') : '0,00')} referente a ${transaction.product?.name || 'nosso serviço'} vence em ${formatDate(transaction.due_date)}.

Para manter seus serviços em dia, não esqueça de efetuar o pagamento até a data de vencimento.

Obrigado pela preferência!

Atenciosamente,
Nossa empresa`;
  }
};

const getDefaultCaption = (transaction) => {
  return `Documento referente ao vencimento de ${formatDate(transaction.due_date)} - Valor: R$ ${(transaction.amount && !isNaN(Number(transaction.amount)) ? Number(transaction.amount).toFixed(2).replace('.', ',') : '0,00')}`;
};

const getPaymentConfirmationMessage = (transaction) => {
  return `Olá ${transaction.customer?.name || '[Nome]'}! ✅

🎉 *PAGAMENTO CONFIRMADO!*

Recebemos com sucesso o pagamento de R$ ${(transaction.amount && !isNaN(Number(transaction.amount)) ? Number(transaction.amount).toFixed(2).replace('.', ',') : '0,00')} referente a ${transaction.product?.name || 'nosso serviço'}.

📋 *Detalhes:*
• Vencimento: ${formatDate(transaction.due_date)}
• Status: ✅ PAGO
• Data do pagamento: ${formatDate(transaction.paid_at)}

Obrigado pela pontualidade! Seus serviços continuam ativos.

Atenciosamente,
Nossa empresa 💙`;
};

const sendWhatsAppMessage = async () => {
  if (!selectedWhatsAppTransaction.value || !whatsappForm.value.phone || !whatsappForm.value.message) {
    showToast('Preencha todos os campos obrigatórios', 'error');
    return;
  }

  loadingWhatsApp.value = true;
  
  try {
    const response = await window.axios.post(
      `/financial/${selectedWhatsAppTransaction.value.id}/whatsapp/send-message`,
      {
        message: whatsappForm.value.message,
        phone: whatsappForm.value.phone
      },
      {
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      }
    );

    const data = response.data;

    if (data.success) {
      showToast('Mensagem enviada com sucesso!', 'success');
      closeWhatsAppModal();
    } else {
      if (data.action_required === 'configure_whatsapp') {
        showToast(data.message + ' Redirecionando...', 'warning');
        setTimeout(() => {
          window.location.href = data.redirect_url;
        }, 2000);
        return;
      } else if (data.action_required === 'connect_whatsapp') {
        showToast(data.message + ' Redirecionando...', 'warning');
        setTimeout(() => {
          window.location.href = data.redirect_url;
        }, 2000);
        return;
      }
      throw new Error(data.message || data.error || 'Erro ao enviar mensagem');
    }
  } catch (error) {
    console.error('Erro ao enviar mensagem:', error);
    showToast(error.message || 'Erro ao enviar mensagem', 'error');
  } finally {
    loadingWhatsApp.value = false;
  }
};

const sendWhatsAppFile = async (fileType) => {
  if (!selectedWhatsAppTransaction.value || !whatsappForm.value.phone) {
    showToast('Preencha todos os campos obrigatórios', 'error');
    return;
  }

  const fileField = fileType === 'pdf' ? 'pdf_file' : 'image_file';
  if (!whatsappForm.value[fileField]) {
    showToast(`Selecione um arquivo ${fileType.toUpperCase()}`, 'error');
    return;
  }

  loadingWhatsApp.value = true;
  
  try {
    const formData = new FormData();
    formData.append('phone', whatsappForm.value.phone);
    formData.append('caption', whatsappForm.value.caption || '');
    formData.append(fileField, whatsappForm.value[fileField]);

    const endpoint = fileType === 'pdf' ? 'send-pdf' : 'send-image';
    const response = await window.axios.post(
      `/financial/${selectedWhatsAppTransaction.value.id}/whatsapp/${endpoint}`,
      formData,
      {
        headers: {
          'Accept': 'application/json'
        }
      }
    );

    const data = response.data;

    if (data.success) {
      showToast(`${fileType.toUpperCase()} enviado com sucesso!`, 'success');
      closeWhatsAppModal();
    } else {
      throw new Error(data.error || `Erro ao enviar ${fileType}`);
    }
  } catch (error) {
    console.error(`Erro ao enviar ${fileType}:`, error);
    showToast(error.message || `Erro ao enviar ${fileType}`, 'error');
  } finally {
    loadingWhatsApp.value = false;
  }
};

const handleFileSelect = (event, fileType) => {
  const file = event.target.files[0];
  const fileField = fileType === 'pdf' ? 'pdf_file' : 'image_file';
  whatsappForm.value[fileField] = file;
};

// Função para verificar se uma conta foi paga recentemente (últimas 24h)
const isRecentlyPaid = (transaction) => {
  if (transaction.status !== 'paid' || !transaction.paid_at) return false;
  
  const paidAt = new Date(transaction.paid_at);
  const now = new Date();
  const hoursAgo = (now - paidAt) / (1000 * 60 * 60);
  return hoursAgo <= 24;
};

const getStatusBadge = (status, transaction = null) => {
  // Se a transação foi paga recentemente, usar um estilo especial
  if (transaction && isRecentlyPaid(transaction)) {
    return 'bg-green-100 text-green-800 border-2 border-green-300 shadow-sm';
  }
  
  const badges = {
    paid: 'bg-emerald-100 text-emerald-700',
    overdue: 'bg-red-100 text-red-700',
    pending: 'bg-yellow-100 text-yellow-700'
  };
  return badges[status] || 'bg-gray-100 text-gray-700';
};

// Funções utilitárias para datas
const isOverdue = (dueDate) => {
  if (!dueDate) return false;
  const today = new Date();
  const due = new Date(dueDate);
  return due < today;
};

const isUpcoming = (dueDate, days = 7) => {
  if (!dueDate) return false;
  const today = new Date();
  const due = new Date(dueDate);
  const diffInMs = due - today;
  const diffInDays = Math.ceil(diffInMs / (1000 * 60 * 60 * 24));
  return diffInDays >= 0 && diffInDays <= days;
};

const getDaysOverdue = (dueDate) => {
  if (!dueDate) return 0;
  const today = parseDateOnlyLocal(todayAsYYYYMMDD());
  const due = parseDateOnlyLocal(dueDate);
  const diffInMs = today - due;
  const diffInDays = Math.floor(diffInMs / (1000 * 60 * 60 * 24));
  return diffInDays > 0 ? diffInDays : 0;
};

const getDaysUntilDue = (dueDate) => {
  if (!dueDate) return 0;
  const today = parseDateOnlyLocal(todayAsYYYYMMDD());
  const due = parseDateOnlyLocal(dueDate);
  const diffInMs = due - today;
  const diffInDays = Math.ceil(diffInMs / (1000 * 60 * 60 * 24));
  return diffInDays > 0 ? diffInDays : 0;
};

const formatCurrency = (amount) => {
  const value = amount && !isNaN(Number(amount)) ? Number(amount) : 0;
  return 'R$ ' + value.toLocaleString('pt-BR', { 
    minimumFractionDigits: 2, 
    maximumFractionDigits: 2 
  });
};

const formatDate = (date) => {
  if (!date) return 'Não informado';
  if (typeof date === 'string' && date.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return formatDateOnlyBR(date);
  }
  return formatDateTimeBR(date, { showTime: false });
};

// Gerar anos para o filtro
const years = computed(() => {
  const currentYear = new Date().getFullYear();
  return Array.from({ length: 5 }, (_, i) => currentYear - i);
});

// Gerar meses
const months = [
  { value: '1', label: 'Janeiro' }, { value: '2', label: 'Fevereiro' },
  { value: '3', label: 'Março' }, { value: '4', label: 'Abril' },
  { value: '5', label: 'Maio' }, { value: '6', label: 'Junho' },
  { value: '7', label: 'Julho' }, { value: '8', label: 'Agosto' },
  { value: '9', label: 'Setembro' }, { value: '10', label: 'Outubro' },
  { value: '11', label: 'Novembro' }, { value: '12', label: 'Dezembro' }
];
</script>

<template>
  <DesktopLayout title="Financeiro">
    <Head title="Financeiro" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 space-y-4 sm:space-y-0">
      <div>
        <p class="text-sm text-gray-600">Gerencie contas a receber, pagar e extrato financeiro</p>
      </div>
      <Link
        :href="`/financial/create?type=${['receivable', 'receivable-history'].includes(activeTab) ? 'receivable' : ['payable', 'payable-suppliers', 'payable-history'].includes(activeTab) ? 'payable' : activeTab}`"
        class="inline-flex items-center justify-center px-4 py-3 bg-emerald-600 border border-transparent rounded-xl font-semibold text-sm text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition-all duration-200 shadow-lg"
      >
        <i class="fas fa-plus mr-2"></i>
        Novo Lançamento
      </Link>
    </div>

    <!-- Stats Cards -->
    <div v-if="currentStats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4 mb-6">
      <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">{{ cardLabels.total }}</p>
            <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(currentStats.total || 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
            <i :class="totalIcon + ' text-gray-600'"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">{{ cardLabels.pending }}</p>
            <p class="text-2xl font-bold text-yellow-600">{{ formatCurrency(currentStats.pending || 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-clock text-yellow-600"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">{{ cardLabels.paid }}</p>
            <p class="text-2xl font-bold text-emerald-600">{{ formatCurrency(currentStats.paid || 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-check text-emerald-600"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">{{ cardLabels.overdue }}</p>
            <p class="text-2xl font-bold text-red-600">{{ formatCurrency(currentStats.overdue || 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-exclamation-triangle text-red-600"></i>
          </div>
        </div>
      </div>

      <!-- Novo Card: Atraso de Meses Anteriores (só exibe se houver valor) -->
      <div v-if="currentStats.overdue_previous_months" class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-gray-600">{{ cardLabels.overduePreviousMonths }}</p>
            <p class="text-2xl font-bold text-orange-600">{{ formatCurrency(currentStats.overdue_previous_months || 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-history text-orange-600"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="mb-6">
      <div class="border-b border-gray-200">
        <nav class="-mb-px flex space-x-8 overflow-x-auto">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            @click="changeTab(tab.key)"
            :class="[
              'flex items-center space-x-2 py-2 px-1 border-b-2 font-medium text-sm whitespace-nowrap transition-colors',
              activeTab === tab.key
                ? `border-${tab.color}-500 text-${tab.color}-600`
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
            ]"
          >
            <i :class="tab.icon"></i>
            <span>{{ tab.name }}</span>
          </button>
        </nav>
      </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm mb-6">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        <!-- Busca -->
        <div class="lg:col-span-2">
          <input
            v-model="search"
            type="text"
            placeholder="Buscar por descrição, cliente..."
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
            @keyup.enter="applyFilters"
          />
        </div>

        <!-- Status -->
        <div>
          <select
            v-model="status"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
          >
            <option v-for="option in statusOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </select>
        </div>

        <!-- Cliente -->
        <div>
          <select
            v-model="customerId"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
          >
            <option value="">Todos os Clientes</option>
            <option v-for="customer in customers" :key="customer.id" :value="customer.id">
              {{ customer.name }}
            </option>
          </select>
        </div>

        <!-- Mês -->
        <div>
          <select
            v-model="selectedMonth"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
          >
            <option value="">Todos os Meses</option>
            <option v-for="month in months" :key="month.value" :value="month.value">
              {{ month.label }}
            </option>
          </select>
        </div>

        <!-- Quantidade por Página -->
        <div v-if="activeTab !== 'customer-receivables'">
          <select
            v-model="perPage"
            @change="applyFilters"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500"
          >
            <option v-for="option in perPageOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </select>
        </div>

        <!-- Botões -->
        <div class="flex space-x-2">
          <button
            @click="applyFilters"
            class="flex-1 px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors"
          >
            <i class="fas fa-search mr-1"></i>
            Filtrar
          </button>
          <button
            @click="resetFilters"
            class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors"
          >
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Visualização por Cliente -->
    <div v-if="activeTab === 'customer-receivables'" class="space-y-6">
      <!-- Stats Cards para visualização por cliente -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Total de Clientes</p>
              <p class="text-2xl font-bold text-blue-600">{{ customerStats.total_customers || 0 }}</p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-users text-blue-600"></i>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Com Contas Vencidas</p>
              <p class="text-2xl font-bold text-red-600">{{ customerStats.overdue_customers || 0 }}</p>
            </div>
            <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-exclamation-triangle text-red-600"></i>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-xl p-6 border border-gray-200 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Próximas do Vencimento</p>
              <p class="text-2xl font-bold text-yellow-600">{{ customerStats.upcoming_customers || 0 }}</p>
            </div>
            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-clock text-yellow-600"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="loadingCustomerData" class="flex items-center justify-center py-12">
        <div class="text-center">
          <i class="fas fa-spinner fa-spin text-3xl text-gray-400 mb-4"></i>
          <p class="text-gray-600">Carregando contas por cliente...</p>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else-if="customerReceivables.length === 0" class="text-center py-12 bg-white rounded-xl border border-gray-200">
        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
          <i class="fas fa-users text-3xl text-gray-400"></i>
        </div>
        <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma conta a receber pendente</h3>
        <p class="text-gray-600 mb-6">Todas as contas estão em dia ou não há contas cadastradas.</p>
      </div>

      <!-- Lista de Contas por Cliente -->
      <div v-else class="space-y-4">
        <!-- Desktop Table -->
        <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
          <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-semibold text-gray-900">Contas Urgentes por Cliente</h3>
            <p class="text-sm text-gray-600 mt-1">Apenas a conta mais urgente por cliente (vencidas em primeiro lugar)</p>
          </div>
          <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ activeTab === 'payable-suppliers' ? 'Fornecedor' : 'Cliente' }}</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Conta Mais Urgente</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Urgência</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Ação</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr 
                v-for="transaction in customerReceivables" 
                :key="transaction.id" 
                class="hover:bg-gray-50 cursor-pointer"
                @click="openTransactionModal(transaction)"
              >
                <td class="px-6 py-4">
                  <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                      <i class="fas fa-user text-blue-600"></i>
                    </div>
                    <div>
                      <div class="text-sm font-medium text-gray-900">{{ transaction.customer?.name || '-' }}</div>
                      <div v-if="transaction.customer?.email" class="text-sm text-gray-500">{{ transaction.customer.email }}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div>
                    <div class="text-sm font-medium text-gray-900">{{ transaction.description }}</div>
                    <div v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</div>
                  </div>
                </td>
                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</td>
                <td class="px-6 py-4 text-sm text-gray-900">{{ formatDate(transaction.due_date) }}</td>
                <td class="px-6 py-4">
                  <span v-if="isOverdue(transaction.due_date)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    {{ getDaysOverdue(transaction.due_date) }} dias em atraso
                  </span>
                  <span v-else-if="isUpcoming(transaction.due_date)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">
                    <i class="fas fa-clock mr-1"></i>
                    Vence em {{ getDaysUntilDue(transaction.due_date) }} dias
                  </span>
                  <span v-else class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                    <i class="fas fa-check mr-1"></i>
                    Em dia
                  </span>
                </td>
                <td class="px-6 py-4 text-center">
                  <button 
                    @click.stop="openTransactionModal(transaction)"
                    class="inline-flex items-center px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded-full hover:bg-blue-700 transition-colors"
                  >
                    <i class="fas fa-eye mr-1"></i>
                    Detalhes
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Cards -->
        <div class="lg:hidden space-y-4">
          <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Contas Urgentes por Cliente</h3>
            <p class="text-sm text-gray-600 mb-4">Toque em um cliente para ver detalhes da conta mais urgente</p>
          </div>
          
          <div 
            v-for="transaction in customerReceivables" 
            :key="transaction.id"
            class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
            @click="openTransactionModal(transaction)"
          >
            <div class="flex items-start justify-between mb-3">
              <div class="flex items-center flex-1 min-w-0 pr-3">
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                  <i class="fas fa-user text-blue-600"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <h3 class="text-base font-semibold text-gray-900 truncate">{{ transaction.customer?.name || '-' }}</h3>
                  <p class="text-sm text-gray-500 truncate">{{ transaction.description }}</p>
                </div>
              </div>
              <div class="flex-shrink-0">
                <span v-if="isOverdue(transaction.due_date)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                  {{ getDaysOverdue(transaction.due_date) }}d atraso
                </span>
                <span v-else-if="isUpcoming(transaction.due_date)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">
                  {{ getDaysUntilDue(transaction.due_date) }}d restantes
                </span>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-3 text-sm">
              <div>
                <p class="text-gray-500">Valor</p>
                <p class="font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</p>
              </div>
              <div>
                <p class="text-gray-500">Vencimento</p>
                <p class="font-medium text-gray-900">{{ formatDate(transaction.due_date) }}</p>
              </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-gray-100">
              <div class="text-xs text-gray-500">
                <i class="fas fa-touch mr-1"></i>
                Toque para ver detalhes
              </div>
              <i class="fas fa-chevron-right text-gray-400"></i>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Lista de Transações (para outras abas) -->
    <div v-else-if="activeTab === 'receivable' || activeTab === 'payable'">
      <!-- Visualização especial para contas a receber agrupadas por cliente -->
      <div v-if="activeTab === 'receivable' && Object.keys(groupedByCustomer).length > 0" class="space-y-4">
        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
          <h3 class="text-lg font-semibold text-gray-900 mb-2">Contas a Receber por Cliente</h3>
          <p class="text-sm text-gray-600">Mostrando a conta mais urgente por cliente. Clique em "Ver todas" para expandir.</p>
        </div>

        <!-- Desktop - Agrupado por Cliente -->
        <div class="hidden lg:block space-y-4">
          <div v-for="(group, customerId) in groupedByCustomer" :key="customerId" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <!-- Header do Cliente -->
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
              <div class="flex items-center justify-between">
                <div class="flex items-center">
                  <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                    <i class="fas fa-user text-blue-600"></i>
                  </div>
                  <div>
                    <h4 class="text-lg font-semibold text-gray-900">{{ group.customer.name }}</h4>
                    <p class="text-sm text-gray-600">{{ group.transactions.length }} conta{{ group.transactions.length > 1 ? 's' : '' }}</p>
                  </div>
                </div>
                <div class="flex items-center space-x-2">
                  <button 
                    v-if="group.transactions.length > 1"
                    @click="toggleCustomerExpansion(customerId)"
                    class="flex items-center px-3 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                  >
                    <i :class="isCustomerExpanded(customerId) ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="mr-2"></i>
                    {{ isCustomerExpanded(customerId) ? 'Ocultar' : 'Ver todas' }}
                  </button>
                  <button 
                    v-if="activeTab === 'receivable' && customerId && customerId !== 'no-customer'"
                    @click="deleteAllCustomerTransactions(customerId, group.customer.name)"
                    class="flex items-center px-3 py-2 text-sm bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors"
                    title="Excluir todas as contas a receber deste cliente (pendentes e pagas)"
                  >
                    <i class="fas fa-trash mr-2"></i>
                    Excluir todas
                  </button>
                </div>
              </div>
            </div>

            <!-- Transações -->
            <table class="w-full">
              <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descrição</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                  <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <!-- Transação mais urgente (sempre visível) -->
                <tr v-if="group.mostUrgent" class="hover:bg-gray-50 bg-yellow-50">
                  <td class="px-6 py-4">
                    <div class="flex items-center">
                      <i class="fas fa-star text-yellow-500 mr-2" title="Mais urgente"></i>
                      <div>
                        <div class="text-sm font-medium text-gray-900">{{ group.mostUrgent.description }}</div>
                        <div v-if="group.mostUrgent.product" class="text-sm text-gray-500">{{ group.mostUrgent.product.name }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ formatCurrency(group.mostUrgent.amount) }}</td>
                  <td class="px-6 py-4 text-sm text-gray-900">{{ formatDate(group.mostUrgent.due_date) }}</td>
                  <td class="px-6 py-4">
                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(group.mostUrgent.status, group.mostUrgent)">
                      {{ group.mostUrgent.status === 'paid' ? (isRecentlyPaid(group.mostUrgent) ? 'Recém Pago ✓' : 'Pago') : group.mostUrgent.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-right space-x-3">
                    <!-- Botões Principais Otimizados -->
                    <Link :href="`/financial/${group.mostUrgent.id}`" class="text-emerald-600 hover:text-emerald-900" title="Ver Detalhes">
                      <i class="fas fa-eye"></i>
                    </Link>
                    
                    <!-- Botão Marcar como Pago (só para não pagas) -->
                    <button 
                      v-if="group.mostUrgent.status !== 'paid'" 
                      @click="markAsPaid(group.mostUrgent)" 
                      class="text-emerald-600 hover:text-emerald-900 disabled:opacity-50 disabled:cursor-not-allowed" 
                      :disabled="isMarkingAsPaid(group.mostUrgent.id)"
                      title="Marcar como Pago"
                    >
                      <i v-if="isMarkingAsPaid(group.mostUrgent.id)" class="fas fa-spinner fa-spin"></i>
                      <i v-else class="fas fa-check"></i>
                    </button>
                    
                    <!-- Botão WhatsApp (lembrete para não pagas, confirmação para recém pagas) -->
                    <template v-if="activeTab === 'receivable' && group.mostUrgent.customer?.phone">
                      <button 
                        @click="openWhatsAppModal(group.mostUrgent, 'message')" 
                        class="text-green-600 hover:text-green-900" 
                        :title="isRecentlyPaid(group.mostUrgent) ? 'Enviar Confirmação de Pagamento' : 'Enviar Mensagem WhatsApp'"
                      >
                        <i class="fab fa-whatsapp"></i>
                      </button>
                    </template>
                    
                    <!-- Menu de três pontos (Desktop) -->
                    <button @click="openTransactionModal(group.mostUrgent)" class="text-gray-600 hover:text-gray-900" title="Mais Opções">
                      <i class="fas fa-ellipsis-h"></i>
                    </button>
                  </td>
                </tr>

                <!-- Outras transações (expandidas) -->
                <template v-if="isCustomerExpanded(customerId)">
                  <!-- Loading state -->
                  <tr v-if="isCustomerLoading(customerId)">
                    <td colspan="5" class="px-6 py-8 text-center">
                      <i class="fas fa-spinner fa-spin text-blue-600 text-2xl"></i>
                      <p class="text-sm text-gray-600 mt-2">Carregando transações...</p>
                    </td>
                  </tr>

                  <!-- Transações carregadas -->
                  <tr 
                    v-else
                    v-for="transaction in getCustomerTransactions(customerId)" 
                    :key="transaction.id" 
                    class="hover:bg-gray-50"
                  >
                    <td class="px-6 py-4">
                      <div>
                        <div class="text-sm font-medium text-gray-900">{{ transaction.description }}</div>
                        <div v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</div>
                      </div>
                    </td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">{{ formatDate(transaction.due_date) }}</td>
                    <td class="px-6 py-4">
                      <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                        {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                      </span>
                    </td>
                    <td class="px-6 py-4 text-right space-x-3">
                      <!-- Botões Principais Otimizados -->
                      <Link :href="`/financial/${transaction.id}`" class="text-emerald-600 hover:text-emerald-900" title="Ver Detalhes">
                        <i class="fas fa-eye"></i>
                      </Link>
                      
                      <!-- Botão Marcar como Pago (só para não pagas) -->
                      <button 
                        v-if="transaction.status !== 'paid'" 
                        @click="markAsPaid(transaction)" 
                        class="text-emerald-600 hover:text-emerald-900 disabled:opacity-50 disabled:cursor-not-allowed" 
                        :disabled="isMarkingAsPaid(transaction.id)"
                        title="Marcar como Pago"
                      >
                        <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                        <i v-else class="fas fa-check"></i>
                      </button>
                      
                      <!-- Botão WhatsApp (lembrete para não pagas, confirmação para recém pagas) -->
                      <template v-if="activeTab === 'receivable' && transaction.customer?.phone">
                        <button 
                          @click="openWhatsAppModal(transaction, 'message')" 
                          class="text-green-600 hover:text-green-900" 
                          :title="isRecentlyPaid(transaction) ? 'Enviar Confirmação de Pagamento' : 'Enviar Mensagem WhatsApp'"
                        >
                          <i class="fab fa-whatsapp"></i>
                        </button>
                      </template>
                      
                      <!-- Menu de três pontos (Desktop) -->
                      <button @click="openTransactionModal(transaction)" class="text-gray-600 hover:text-gray-900" title="Mais Opções">
                        <i class="fas fa-ellipsis-h"></i>
                      </button>
                    </td>
                  </tr>

                  <!-- Botão "Ver mais" -->
                  <tr v-if="!isCustomerLoading(customerId) && hasMoreTransactions(customerId)">
                    <td colspan="5" class="px-6 py-4 text-center bg-gray-50">
                      <button 
                        @click="loadMoreCustomerTransactions(customerId)"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium"
                      >
                        <i class="fas fa-chevron-down mr-2"></i>
                        Ver mais transações
                      </button>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </div>

        <!-- Mobile - Agrupado por Cliente -->
        <div class="lg:hidden space-y-4">
          <div v-for="(group, customerId) in groupedByCustomer" :key="customerId" class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <!-- Header do Cliente -->
            <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
              <div class="flex items-center justify-between">
                <div class="flex items-center">
                  <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                    <i class="fas fa-user text-blue-600"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-gray-900">{{ group.customer.name }}</h4>
                    <p class="text-sm text-gray-600">{{ group.transactions.length }} conta{{ group.transactions.length > 1 ? 's' : '' }}</p>
                  </div>
                </div>
                <div class="flex items-center space-x-2">
                  <button 
                    v-if="group.transactions.length > 1"
                    @click="toggleCustomerExpansion(customerId)"
                    class="px-3 py-1 text-xs bg-blue-600 text-white rounded-lg"
                  >
                    {{ isCustomerExpanded(customerId) ? 'Ocultar' : 'Ver todas' }}
                  </button>
                  <button 
                    v-if="activeTab === 'receivable' && customerId && customerId !== 'no-customer'"
                    @click="deleteAllCustomerTransactions(customerId, group.customer.name)"
                    class="px-3 py-1 text-xs bg-red-600 text-white rounded-lg"
                    title="Excluir todas as contas deste cliente"
                  >
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- Transação mais urgente -->
            <div v-if="group.mostUrgent" class="p-4 bg-yellow-50">
              <div class="flex items-start justify-between mb-3">
                <div class="flex items-center flex-1 min-w-0">
                  <i class="fas fa-star text-yellow-500 mr-2"></i>
                  <div class="flex-1 min-w-0">
                    <h3 class="text-base font-semibold text-gray-900 truncate">{{ group.mostUrgent.description }}</h3>
                    <p v-if="group.mostUrgent.product" class="text-sm text-gray-500 truncate">{{ group.mostUrgent.product.name }}</p>
                  </div>
                </div>
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(group.mostUrgent.status)">
                  {{ group.mostUrgent.status === 'paid' ? 'Pago' : group.mostUrgent.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </div>

              <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
                <div>
                  <p class="text-gray-500">Valor</p>
                  <p class="font-medium text-gray-900">{{ formatCurrency(group.mostUrgent.amount) }}</p>
                </div>
                <div>
                  <p class="text-gray-500">Vencimento</p>
                  <p class="font-medium text-gray-900">{{ formatDate(group.mostUrgent.due_date) }}</p>
                </div>
              </div>

              <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                <div class="flex items-center space-x-3">
                  <Link :href="`/financial/${group.mostUrgent.id}`" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="Ver Detalhes">
                    <i class="fas fa-eye"></i>
                  </Link>
                  
                  <!-- Botão Marcar como Pago (só para não pagas) -->
                  <button 
                    v-if="group.mostUrgent.status !== 'paid'" 
                    @click="markAsPaid(group.mostUrgent)" 
                    class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="isMarkingAsPaid(group.mostUrgent.id)"
                    title="Marcar como Pago"
                  >
                    <i v-if="isMarkingAsPaid(group.mostUrgent.id)" class="fas fa-spinner fa-spin"></i>
                    <i v-else class="fas fa-check"></i>
                  </button>
                  
                  <!-- Botão WhatsApp (lembrete para não pagas, confirmação para recém pagas) -->
                  <template v-if="activeTab === 'receivable' && group.mostUrgent.customer?.phone">
                    <button 
                      @click="openWhatsAppModal(group.mostUrgent, 'message')" 
                      class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors" 
                      :title="isRecentlyPaid(group.mostUrgent) ? 'Enviar Confirmação de Pagamento' : 'Enviar Mensagem WhatsApp'"
                    >
                      <i class="fab fa-whatsapp"></i>
                    </button>
                  </template>
                </div>
                
                <!-- Menu de Ações Secundárias (Mobile) -->
                <div class="relative">
                  <button @click="openTransactionModal(group.mostUrgent)" class="p-2 text-gray-600 hover:bg-gray-50 rounded-lg transition-colors" title="Mais Opções">
                    <i class="fas fa-ellipsis-v"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- Outras transações expandidas (mobile) -->
            <div v-if="isCustomerExpanded(customerId)" class="p-4 pt-0">
              <!-- Loading state mobile -->
              <div v-if="isCustomerLoading(customerId)" class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-blue-600 text-2xl"></i>
                <p class="text-sm text-gray-600 mt-2">Carregando transações...</p>
              </div>

              <!-- Transações carregadas mobile -->
              <div v-else class="space-y-3">
                <div 
                  v-for="transaction in getCustomerTransactions(customerId)" 
                  :key="transaction.id"
                  class="p-4 bg-gray-50 rounded-lg"
                >
                  <div class="flex items-start justify-between mb-3">
                    <div class="flex-1 min-w-0">
                      <h3 class="text-base font-semibold text-gray-900 truncate">{{ transaction.description }}</h3>
                      <p v-if="transaction.product" class="text-sm text-gray-500 truncate">{{ transaction.product.name }}</p>
                    </div>
                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                      {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                    </span>
                  </div>

                  <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
                    <div>
                      <p class="text-gray-500">Valor</p>
                      <p class="font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</p>
                    </div>
                    <div>
                      <p class="text-gray-500">Vencimento</p>
                      <p class="font-medium text-gray-900">{{ formatDate(transaction.due_date) }}</p>
                    </div>
                  </div>

                  <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                    <div class="flex items-center space-x-3">
                      <Link :href="`/financial/${transaction.id}`" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors" title="Ver Detalhes">
                        <i class="fas fa-eye"></i>
                      </Link>
                      
                      <!-- Botão Marcar como Pago (só para não pagas) -->
                      <button 
                        v-if="transaction.status !== 'paid'" 
                        @click="markAsPaid(transaction)" 
                        class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="isMarkingAsPaid(transaction.id)"
                        title="Marcar como Pago"
                      >
                        <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                        <i v-else class="fas fa-check"></i>
                      </button>
                      
                      <!-- Botão WhatsApp (lembrete para não pagas, confirmação para recém pagas) -->
                      <template v-if="activeTab === 'receivable' && transaction.customer?.phone">
                        <button 
                          @click="openWhatsAppModal(transaction, 'message')" 
                          class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors" 
                          :title="isRecentlyPaid(transaction) ? 'Enviar Confirmação de Pagamento' : 'Enviar Mensagem WhatsApp'"
                        >
                          <i class="fab fa-whatsapp"></i>
                        </button>
                      </template>
                      
                      <button @click="deleteTransaction(transaction)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Excluir">
                        <i class="fas fa-trash"></i>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Botão "Ver mais" mobile -->
                <div v-if="hasMoreTransactions(customerId)" class="text-center pt-2">
                  <button 
                    @click="loadMoreCustomerTransactions(customerId)"
                    class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium"
                  >
                    <i class="fas fa-chevron-down mr-2"></i>
                    Ver mais transações
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

      <!-- Fallback para quando não há transações ou para contas a pagar -->
      <div v-if="!filteredTransactions?.length" class="text-center py-12 bg-white rounded-xl border border-gray-200">
        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-receipt text-3xl text-gray-400"></i>
      </div>
        <h3 class="text-lg font-medium text-gray-900 mb-2">Nenhuma transação encontrada</h3>
        <p class="text-gray-600 mb-6">
          {{ search || status || customerId ? 'Tente ajustar os filtros de busca' : 'Comece criando seu primeiro lançamento financeiro' }}
        </p>
      </div>

      <!-- Lista normal para contas a pagar -->
      <div v-else-if="activeTab === 'payable'" class="space-y-4">
        <!-- Contas Urgentes por Cliente (Desktop) -->
        <div v-if="Object.keys(groupedByCustomer).length > 0" class="hidden lg:block space-y-4">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
          <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
          Contas a Pagar (Clientes) - Mais Urgentes
        </h3>
        
        <div v-for="(group, customerId) in groupedByCustomer" :key="customerId" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
          <!-- Cabeçalho do Cliente -->
          <div class="bg-red-50 px-6 py-4 border-b border-red-100">
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                  <i class="fas fa-user text-red-600"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-gray-900">{{ group.customer.name }}</h4>
                  <p class="text-sm text-gray-600">{{ group.transactions.length }} conta(s) a pagar (cliente)</p>
                </div>
              </div>
              <div class="text-right">
                <div class="text-lg font-bold text-red-600">
                  {{ formatCurrency(group.transactions.reduce((sum, t) => {
                    return sum + (parseFloat(t.amount) || 0);
                  }, 0)) }}
                </div>
                <div class="text-sm text-gray-500">Total a pagar</div>
              </div>
            </div>
          </div>

          <!-- Conta Mais Urgente -->
          <div class="p-6 bg-red-25">
            <div class="flex items-center justify-between mb-4">
              <h5 class="font-medium text-gray-900">
                <i class="fas fa-clock text-red-500 mr-2"></i>
                Conta Mais Urgente
              </h5>
              <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(group.mostUrgent.status)">
                {{ group.mostUrgent.status === 'paid' ? 'Pago' : group.mostUrgent.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
              </span>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
              <div>
                <label class="text-sm font-medium text-gray-500">Descrição</label>
                <p class="text-gray-900">{{ group.mostUrgent.description }}</p>
                <p v-if="group.mostUrgent.product" class="text-sm text-gray-500">{{ group.mostUrgent.product.name }}</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Valor</label>
                <p class="text-lg font-semibold text-red-600">{{ formatCurrency(group.mostUrgent.amount) }}</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-500">Vencimento</label>
                <p class="text-gray-900">{{ formatDate(group.mostUrgent.due_date) }}</p>
              </div>
            </div>
            
            <div class="flex flex-wrap gap-2">
              <Link :href="`/financial/${group.mostUrgent.id}`" class="inline-flex items-center px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-lg hover:bg-emerald-200 transition-colors">
                <i class="fas fa-eye mr-1"></i>
                Ver Detalhes
              </Link>
              <Link :href="`/financial/${group.mostUrgent.id}/edit`" class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors">
                <i class="fas fa-edit mr-1"></i>
                Editar
              </Link>
              <button 
                v-if="group.mostUrgent.status !== 'paid'" 
                @click="markAsPaid(group.mostUrgent)" 
                class="inline-flex items-center px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-lg hover:bg-emerald-200 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="isMarkingAsPaid(group.mostUrgent.id)"
              >
                <i v-if="isMarkingAsPaid(group.mostUrgent.id)" class="fas fa-spinner fa-spin mr-1"></i>
                <i v-else class="fas fa-check mr-1"></i>
                Marcar como Pago
              </button>
              <button @click="openTransactionModal(group.mostUrgent)" class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors">
                <i class="fas fa-ellipsis-h mr-1"></i>
                Mais Opções
              </button>
            </div>
          </div>

          <!-- Lista de Todas as Contas do Cliente -->
          <div v-if="group.transactions.length > 1" class="border-t border-gray-200">
            <div class="px-6 py-3 bg-gray-50">
              <button 
                @click="togglePayableCustomerExpansion(customerId)"
                class="flex items-center justify-between w-full text-left hover:bg-gray-100 transition-colors"
              >
                <h6 class="text-sm font-medium text-gray-700">Todas as Contas ({{ group.transactions.length }})</h6>
                <i class="fas transition-transform duration-200" :class="isPayableCustomerExpanded(customerId) ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
              </button>
            </div>
            <div v-if="isPayableCustomerExpanded(customerId)" class="divide-y divide-gray-200">
              <div v-for="transaction in group.transactions" :key="transaction.id" class="px-6 py-4 hover:bg-gray-50">
                <div class="flex items-center justify-between">
                  <div class="flex-1">
                    <div class="flex items-center space-x-4">
                      <div class="flex-1">
                        <p class="font-medium text-gray-900">{{ transaction.description }}</p>
                        <p v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</p>
                      </div>
                      <div class="text-right">
                        <p class="font-semibold text-gray-900">{{ formatCurrency(transaction.amount) }}</p>
                        <p class="text-sm text-gray-500">{{ formatDate(transaction.due_date) }}</p>
                      </div>
                      <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                        {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                      </span>
                    </div>
                  </div>
                  <div class="flex items-center space-x-2 ml-4">
                    <Link :href="`/financial/${transaction.id}`" class="text-emerald-600 hover:text-emerald-900" title="Visualizar">
                      <i class="fas fa-eye"></i>
                    </Link>
                    <Link :href="`/financial/${transaction.id}/edit`" class="text-blue-600 hover:text-blue-900" title="Editar">
                      <i class="fas fa-edit"></i>
                    </Link>
                    <button 
                      v-if="transaction.status !== 'paid'" 
                      @click="markAsPaid(transaction)" 
                      class="text-emerald-600 hover:text-emerald-900 disabled:opacity-50 disabled:cursor-not-allowed" 
                      :disabled="isMarkingAsPaid(transaction.id)"
                      title="Marcar como Pago"
                    >
                      <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                      <i v-else class="fas fa-check"></i>
                    </button>
                    <button @click="openTransactionModal(transaction)" class="text-gray-600 hover:text-gray-900" title="Mais Opções">
                      <i class="fas fa-ellipsis-h"></i>
                    </button>
                  </div>
          </div>
        </div>
      </div>

      <!-- Mobile Cards para Contas Agrupadas -->
      <div v-if="activeTab === 'payable' && Object.keys(groupedByCustomer).length > 0" class="lg:hidden space-y-4">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
          <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
          Contas a Pagar (Clientes) - Mais Urgentes
        </h3>
        
        <div v-for="(group, customerId) in groupedByCustomer" :key="customerId" class="bg-white rounded-xl border border-gray-200 shadow-sm">
          <!-- Cabeçalho do Cliente -->
          <div class="bg-red-50 p-4 border-b border-red-100">
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                  <i class="fas fa-user text-red-600 text-sm"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-gray-900">{{ group.customer.name }}</h4>
                  <p class="text-sm text-gray-600">{{ group.transactions.length }} conta(s) cliente</p>
                </div>
              </div>
              <div class="text-right">
                <div class="font-bold text-red-600">{{ formatCurrency(group.transactions.reduce((sum, t) => {
                  return sum + (parseFloat(t.amount) || 0);
                }, 0)) }}</div>
                <div class="text-xs text-gray-500">Total</div>
              </div>
            </div>
          </div>

          <!-- Conta Mais Urgente -->
          <div class="p-4 border-b border-gray-200">
            <div class="flex items-center justify-between mb-3">
              <h5 class="font-medium text-gray-900 text-sm">
                <i class="fas fa-clock text-red-500 mr-1"></i>
                Mais Urgente
              </h5>
              <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(group.mostUrgent.status)">
                {{ group.mostUrgent.status === 'paid' ? 'Pago' : group.mostUrgent.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
              </span>
            </div>
            
            <div class="space-y-2 mb-3">
              <p class="font-medium text-gray-900">{{ group.mostUrgent.description }}</p>
              <p v-if="group.mostUrgent.product" class="text-sm text-gray-500">{{ group.mostUrgent.product.name }}</p>
              <div class="flex justify-between">
                <span class="font-semibold text-red-600">{{ formatCurrency(group.mostUrgent.amount) }}</span>
                <span class="text-sm text-gray-500">{{ formatDate(group.mostUrgent.due_date) }}</span>
              </div>
            </div>
            
            <div class="flex flex-wrap gap-2">
              <Link :href="`/financial/${group.mostUrgent.id}`" class="flex-1 text-center px-3 py-2 bg-emerald-100 text-emerald-700 rounded-lg text-sm">
                <i class="fas fa-eye mr-1"></i>Ver
              </Link>
              <Link :href="`/financial/${group.mostUrgent.id}/edit`" class="flex-1 text-center px-3 py-2 bg-blue-100 text-blue-700 rounded-lg text-sm">
                <i class="fas fa-edit mr-1"></i>Editar
              </Link>
              <button 
                v-if="group.mostUrgent.status !== 'paid'" 
                @click="markAsPaid(group.mostUrgent)" 
                class="flex-1 px-3 py-2 bg-emerald-100 text-emerald-700 rounded-lg text-sm"
              >
                <i class="fas fa-check mr-1"></i>Pago
              </button>
              <button @click="openTransactionModal(group.mostUrgent)" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm">
                <i class="fas fa-ellipsis-h"></i>
              </button>
            </div>
          </div>

          <!-- Lista Expandida -->
          <div v-if="group.transactions.length > 1" class="border-t border-gray-200">
            <div class="p-4">
              <button 
                @click="togglePayableCustomerExpansion(customerId)"
                class="flex items-center justify-between w-full text-left mb-3 hover:bg-gray-50 p-2 rounded transition-colors"
              >
                <h6 class="text-sm font-medium text-gray-700">Todas as Contas ({{ group.transactions.length }})</h6>
                <i class="fas transition-transform duration-200" :class="isPayableCustomerExpanded(customerId) ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
              </button>
               <div v-if="isPayableCustomerExpanded(customerId)" class="space-y-3">
              <div v-for="transaction in group.transactions" :key="transaction.id" class="border border-gray-200 rounded-lg p-3">
                <div class="flex justify-between items-start mb-2">
                  <div class="flex-1">
                    <p class="font-medium text-gray-900">{{ transaction.description }}</p>
                    <p v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</p>
                  </div>
                  <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                    {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                  </span>
                </div>
                <div class="flex justify-between items-center mb-3">
                  <span class="font-semibold text-gray-900">{{ formatCurrency(transaction.amount) }}</span>
                  <span class="text-sm text-gray-500">{{ formatDate(transaction.due_date) }}</span>
                </div>
                <div class="flex space-x-2">
                  <Link :href="`/financial/${transaction.id}`" class="flex-1 text-center px-2 py-1 bg-emerald-100 text-emerald-700 rounded text-sm">
                    <i class="fas fa-eye mr-1"></i>Ver
                  </Link>
                  <Link :href="`/financial/${transaction.id}/edit`" class="flex-1 text-center px-2 py-1 bg-blue-100 text-blue-700 rounded text-sm">
                    <i class="fas fa-edit mr-1"></i>Editar
                  </Link>
                  <button 
                    v-if="transaction.status !== 'paid'" 
                    @click="markAsPaid(transaction)" 
                    class="flex-1 px-2 py-1 bg-emerald-100 text-emerald-700 rounded text-sm"
                  >
                    <i class="fas fa-check mr-1"></i>Pago
                  </button>
                  <button @click="openTransactionModal(transaction)" class="px-2 py-1 bg-gray-100 text-gray-700 rounded text-sm">
                    <i class="fas fa-ellipsis-h"></i>
                  </button>
                </div>
              </div>
            </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Lista Normal (quando não há agrupamento) -->
      <div v-if="activeTab === 'payable' && Object.keys(groupedByCustomer).length === 0" class="space-y-4">
      <!-- Desktop Table -->
      <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descrição</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ activeTab === 'payable-suppliers' ? 'Fornecedor' : 'Cliente' }}</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="transaction in filteredTransactions" :key="transaction.id" class="hover:bg-gray-50">
              <td class="px-6 py-4">
                <div>
                  <div class="text-sm font-medium text-gray-900">{{ transaction.description }}</div>
                  <div v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ activeTab === 'payable-suppliers' ? (transaction.supplier?.name || '-') : (transaction.customer?.name || '-') }}</td>
              <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ formatDate(transaction.due_date) }}</td>
              <td class="px-6 py-4">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                  {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <Link :href="`/financial/${transaction.id}`" class="text-emerald-600 hover:text-emerald-900" title="Visualizar">
                  <i class="fas fa-eye"></i>
                </Link>
                <Link :href="`/financial/${transaction.id}/edit`" class="text-blue-600 hover:text-blue-900" title="Editar">
                  <i class="fas fa-edit"></i>
                </Link>
                <button 
                  v-if="transaction.status !== 'paid'" 
                  @click="markAsPaid(transaction)" 
                  class="text-emerald-600 hover:text-emerald-900 disabled:opacity-50 disabled:cursor-not-allowed" 
                  :disabled="isMarkingAsPaid(transaction.id)"
                  title="Marcar como Pago"
                >
                  <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                  <i v-else class="fas fa-check"></i>
                </button>
                
                <button @click="deleteTransaction(transaction)" class="text-red-600 hover:text-red-900" title="Excluir">
                  <i class="fas fa-trash"></i>
                </button>
                
                <!-- Menu de três pontos (Desktop) -->
                <button @click="openTransactionModal(transaction)" class="text-gray-600 hover:text-gray-900" title="Mais Opções">
                  <i class="fas fa-ellipsis-h"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="lg:hidden space-y-4">
        <div 
          v-for="transaction in filteredTransactions" 
          :key="transaction.id"
          class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm"
        >
          <div class="flex items-start justify-between mb-3">
            <div class="flex-1 min-w-0">
              <h3 class="text-base font-semibold text-gray-900 truncate">{{ transaction.description }}</h3>
              <p class="text-sm text-gray-500">{{ activeTab === 'payable-suppliers' ? (transaction.supplier?.name || '-') : (transaction.customer?.name || '-') }}</p>
              <p v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</p>
            </div>
            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
              {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
            </span>
          </div>

          <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
            <div>
              <p class="text-gray-500">Valor</p>
              <p class="font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</p>
            </div>
            <div>
              <p class="text-gray-500">Vencimento</p>
              <p class="font-medium text-gray-900">{{ formatDate(transaction.due_date) }}</p>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-gray-100">
            <div class="flex items-center space-x-3">
              <Link :href="`/financial/${transaction.id}`" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                <i class="fas fa-eye"></i>
              </Link>
              <Link :href="`/financial/${transaction.id}/edit`" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                <i class="fas fa-edit"></i>
              </Link>
              <button 
                v-if="transaction.status !== 'paid'" 
                @click="markAsPaid(transaction)" 
                class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="isMarkingAsPaid(transaction.id)"
              >
                <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                <i v-else class="fas fa-check"></i>
              </button>
              <button @click="deleteTransaction(transaction)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
      </div>
        </div>
      </div>
    </div>

    <!-- Lista padrão para outras abas (receivable-history, payable-history, etc.) -->
    <div v-else-if="activeTab === 'statement'" class="space-y-4">
      <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Extrato Financeiro</h3>
        <p class="text-sm text-gray-600">Visualização completa de todas as transações financeiras (recebimentos e pagamentos)</p>
      </div>

      <!-- Desktop Table -->
      <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descrição</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ activeTab === 'payable-suppliers' ? 'Fornecedor' : 'Cliente' }}</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="transaction in filteredTransactions" :key="transaction.id" class="hover:bg-gray-50">
              <td class="px-6 py-4">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" 
                      :class="transaction.type === 'receivable' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
                  <i :class="transaction.type === 'receivable' ? 'fas fa-arrow-down' : 'fas fa-arrow-up'" class="mr-1"></i>
                  {{ transaction.type === 'receivable' ? 'Receber' : 'Pagar' }}
                </span>
              </td>
              <td class="px-6 py-4">
                <div>
                  <div class="text-sm font-medium text-gray-900">{{ transaction.description }}</div>
                  <div v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ activeTab === 'payable-suppliers' ? (transaction.supplier?.name || '-') : (transaction.customer?.name || '-') }}</td>
              <td class="px-6 py-4 text-sm font-medium" 
                  :class="transaction.type === 'receivable' ? 'text-green-600' : 'text-red-600'">
                {{ transaction.type === 'receivable' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
              </td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ formatDate(transaction.due_date) }}</td>
              <td class="px-6 py-4">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                  {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <Link :href="`/financial/${transaction.id}`" class="text-emerald-600 hover:text-emerald-900" title="Visualizar">
                  <i class="fas fa-eye"></i>
                </Link>
                <Link :href="`/financial/${transaction.id}/edit`" class="text-blue-600 hover:text-blue-900" title="Editar">
                  <i class="fas fa-edit"></i>
                </Link>
                <button 
                  v-if="transaction.status !== 'paid'" 
                  @click="markAsPaid(transaction)" 
                  class="text-emerald-600 hover:text-emerald-900 disabled:opacity-50 disabled:cursor-not-allowed" 
                  :disabled="isMarkingAsPaid(transaction.id)"
                  title="Marcar como Pago"
                >
                  <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                  <i v-else class="fas fa-check"></i>
                </button>
                
                <!-- Botão Gerar Comprovante PDF para statement -->
                <a :href="`/financial/${transaction.id}/pdf`" target="_blank" class="text-purple-600 hover:text-purple-900" title="Gerar Comprovante PDF">
                  <i class="fas fa-file-pdf"></i>
                </a>
                
                <button @click="deleteTransaction(transaction)" class="text-red-600 hover:text-red-900" title="Excluir">
                  <i class="fas fa-trash"></i>
                </button>
                
                <!-- Menu de três pontos (Desktop) -->
                <button @click="openTransactionModal(transaction)" class="text-gray-600 hover:text-gray-900" title="Mais Opções">
                  <i class="fas fa-ellipsis-h"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="lg:hidden space-y-4">
        <div 
          v-for="transaction in filteredTransactions" 
          :key="transaction.id"
          class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm"
        >
          <div class="flex items-start justify-between mb-3">
            <div class="flex-1 min-w-0">
              <div class="flex items-center mb-2">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full mr-2" 
                      :class="transaction.type === 'receivable' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
                  <i :class="transaction.type === 'receivable' ? 'fas fa-arrow-down' : 'fas fa-arrow-up'" class="mr-1"></i>
                  {{ transaction.type === 'receivable' ? 'Receber' : 'Pagar' }}
                </span>
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status)">
                  {{ transaction.status === 'paid' ? 'Pago' : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </div>
              <h3 class="text-base font-semibold text-gray-900 truncate">{{ transaction.description }}</h3>
              <p class="text-sm text-gray-500">{{ activeTab === 'payable-suppliers' ? (transaction.supplier?.name || '-') : (transaction.customer?.name || '-') }}</p>
              <p v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</p>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
            <div>
              <p class="text-gray-500">Valor</p>
              <p class="font-medium" :class="transaction.type === 'receivable' ? 'text-green-600' : 'text-red-600'">
                {{ transaction.type === 'receivable' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
              </p>
            </div>
            <div>
              <p class="text-gray-500">Data Pagamento</p>
              <p class="font-medium text-gray-900">{{ formatDate(transaction.paid_at) }}</p>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-gray-100">
            <div class="flex items-center space-x-3">
              <Link :href="`/financial/${transaction.id}`" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                <i class="fas fa-eye"></i>
              </Link>
              <Link :href="`/financial/${transaction.id}/edit`" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                <i class="fas fa-edit"></i>
              </Link>
              <button 
                v-if="transaction.status !== 'paid'" 
                @click="markAsPaid(transaction)" 
                class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="isMarkingAsPaid(transaction.id)"
              >
                <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                <i v-else class="fas fa-check"></i>
              </button>
              <!-- Botão Gerar Comprovante PDF Mobile -->
              <a :href="`/financial/${transaction.id}/pdf`" target="_blank" class="p-2 text-purple-600 hover:bg-purple-50 rounded-lg transition-colors" title="Gerar PDF">
                <i class="fas fa-file-pdf"></i>
              </a>
              <button @click="deleteTransaction(transaction)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Lista padrão para outras abas (receivable-history, payable-history, etc.) -->
    <div v-else class="space-y-4">
      <!-- Desktop Table -->
      <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descrição</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ activeTab === 'payable-suppliers' ? 'Fornecedor' : 'Cliente' }}</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ activeTab === 'receivable-history' ? 'Data Pagamento' : 'Vencimento' }}</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="transaction in filteredTransactions" :key="transaction.id" class="hover:bg-gray-50">
              <td class="px-6 py-4">
                <div>
                  <div class="text-sm font-medium text-gray-900">{{ transaction.description }}</div>
                  <div v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ activeTab === 'payable-suppliers' ? (transaction.supplier?.name || '-') : (transaction.customer?.name || '-') }}</td>
              <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</td>
              <td class="px-6 py-4 text-sm text-gray-900">{{ activeTab === 'receivable-history' ? formatDate(transaction.paid_at) : formatDate(transaction.due_date) }}</td>
              <td class="px-6 py-4">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
                  {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </td>
              <td class="px-6 py-4 text-right space-x-2">
                <Link :href="`/financial/${transaction.id}`" class="text-emerald-600 hover:text-emerald-900" title="Visualizar">
                  <i class="fas fa-eye"></i>
                </Link>
                <Link :href="`/financial/${transaction.id}/edit`" class="text-blue-600 hover:text-blue-900" title="Editar">
                  <i class="fas fa-edit"></i>
                </Link>
                <button 
                  v-if="transaction.status !== 'paid'" 
                  @click="markAsPaid(transaction)" 
                  class="text-emerald-600 hover:text-emerald-900 disabled:opacity-50 disabled:cursor-not-allowed" 
                  :disabled="isMarkingAsPaid(transaction.id)"
                  title="Marcar como Pago"
                >
                  <i v-if="isMarkingAsPaid(transaction.id)" class="fas fa-spinner fa-spin"></i>
                  <i v-else class="fas fa-check"></i>
                </button>
                <!-- Botão WhatsApp para receivable-history (SEMPRE confirmação de pagamento) -->
                <template v-if="activeTab === 'receivable-history' && transaction.customer?.phone">
                  <button @click="openWhatsAppModal(transaction, 'confirmation')" class="text-green-600 hover:text-green-900" title="Enviar Confirmação de Pagamento">
                    <i class="fab fa-whatsapp"></i>
                  </button>
                </template>
                
                <button @click="deleteTransaction(transaction)" class="text-red-600 hover:text-red-900" title="Excluir">
                  <i class="fas fa-trash"></i>
                </button>
                
                <!-- Menu de três pontos (Desktop) -->
                <button @click="openTransactionModal(transaction)" class="text-gray-600 hover:text-gray-900" title="Mais Opções">
                  <i class="fas fa-ellipsis-h"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="lg:hidden space-y-4">
        <div 
          v-for="transaction in filteredTransactions" 
          :key="transaction.id"
          class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm"
        >
          <div class="flex items-start justify-between mb-3">
            <div class="flex-1 min-w-0">
              <h3 class="text-base font-semibold text-gray-900 truncate">{{ transaction.description }}</h3>
              <p class="text-sm text-gray-500">{{ activeTab === 'payable-suppliers' ? (transaction.supplier?.name || '-') : (transaction.customer?.name || '-') }}</p>
              <p v-if="transaction.product" class="text-sm text-gray-500">{{ transaction.product.name }}</p>
            </div>
            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transaction.status, transaction)">
              {{ transaction.status === 'paid' ? (isRecentlyPaid(transaction) ? 'Recém Pago ✓' : 'Pago') : transaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
            </span>
          </div>

          <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
            <div>
              <p class="text-gray-500">Valor</p>
              <p class="font-medium text-gray-900">{{ formatCurrency(transaction.amount) }}</p>
            </div>
            <div>
              <p class="text-gray-500">{{ activeTab === 'receivable-history' ? 'Data Pagamento' : 'Vencimento' }}</p>
              <p class="font-medium text-gray-900">{{ activeTab === 'receivable-history' ? formatDate(transaction.paid_at) : formatDate(transaction.due_date) }}</p>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-gray-100">
            <div class="flex items-center space-x-3">
              <Link :href="`/financial/${transaction.id}`" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                <i class="fas fa-eye"></i>
              </Link>
              <Link :href="`/financial/${transaction.id}/edit`" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                <i class="fas fa-edit"></i>
              </Link>
              <button 
                v-if="transaction.status !== 'paid'" 
                @click="markAsPaid(transaction)" 
                class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors"
              >
                <i class="fas fa-check"></i>
              </button>
              <!-- Botão WhatsApp Mobile para receivable-history (SEMPRE confirmação de pagamento) -->
              <template v-if="activeTab === 'receivable-history' && transaction.customer?.phone">
                <button @click="openWhatsAppModal(transaction, 'confirmation')" class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors" title="Enviar Confirmação de Pagamento">
                  <i class="fab fa-whatsapp"></i>
                </button>
              </template>
              <button @click="deleteTransaction(transaction)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="transactions?.links?.length > 3" class="mt-6">
      <div class="flex items-center justify-between bg-white rounded-xl p-4 border border-gray-200">
        <div>
          <p class="text-sm text-gray-700">
            <span v-if="activeTab === 'receivable'">
              Mostrando <span class="font-medium">{{ transactions.from }}</span> a <span class="font-medium">{{ transactions.to }}</span> 
              de <span class="font-medium">{{ transactions.total }}</span> clientes
            </span>
            <span v-else>
              Mostrando <span class="font-medium">{{ transactions.from }}</span> a <span class="font-medium">{{ transactions.to }}</span> 
              de <span class="font-medium">{{ transactions.total }}</span> resultados
            </span>
          </p>
        </div>
        <div class="flex items-center space-x-2">
          <Link
            v-if="transactions.prev_page_url"
            :href="transactions.prev_page_url"
            class="px-3 py-2 bg-gray-100 rounded-lg text-sm font-medium hover:bg-gray-200 transition-colors"
          >
            Anterior
          </Link>
          <Link
            v-if="transactions.next_page_url"
            :href="transactions.next_page_url"
            class="px-3 py-2 bg-emerald-600 text-white rounded-lg text-sm font-medium hover:bg-emerald-700 transition-colors"
          >
            Próximo
          </Link>
        </div>
      </div>
    </div>

    <!-- Modal de Detalhes da Transação -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
          <div class="flex items-center">
            <i class="fas fa-receipt text-blue-600 text-xl mr-3"></i>
            <div>
              <h2 class="text-xl font-bold text-gray-900">
                {{ activeTab === 'customer-receivables' ? 'Conta Mais Urgente' : 'Detalhes da Conta' }}
              </h2>
              <p class="text-sm text-gray-600">
                {{ activeTab === 'customer-receivables' ? 'Visualização por cliente' : 'Informações completas da transação' }}
              </p>
            </div>
          </div>
          <button @click="closeModal" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
            <i class="fas fa-times text-gray-500"></i>
          </button>
        </div>
        
        <div v-if="selectedTransaction" class="p-6 space-y-6">
          <!-- Alert de Urgência (só aparece na aba por cliente) -->
          <div v-if="activeTab === 'customer-receivables'" class="bg-gradient-to-r from-red-50 to-orange-50 border border-red-200 rounded-lg p-4">
            <div class="flex items-start">
              <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center mr-3 mt-1">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
              </div>
              <div class="flex-1">
                <h4 class="font-semibold text-red-900 mb-1">Atenção: Conta Mais Urgente do Cliente</h4>
                <p class="text-sm text-red-700">
                  Esta é a transação com maior prioridade para este cliente. 
                  <span v-if="isOverdue(selectedTransaction.due_date)" class="font-medium">
                    Em atraso há {{ getDaysOverdue(selectedTransaction.due_date) }} dias.
                  </span>
                  <span v-else-if="isUpcoming(selectedTransaction.due_date)" class="font-medium">
                    Vence em {{ getDaysUntilDue(selectedTransaction.due_date) }} dias.
                  </span>
                </p>
              </div>
            </div>
          </div>

          <!-- Cliente -->
          <div class="bg-blue-50 rounded-lg p-4">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                  <i class="fas fa-user text-blue-600"></i>
                </div>
                <div>
                  <h3 class="font-semibold text-gray-900">{{ selectedTransaction.customer?.name || 'Cliente não informado' }}</h3>
                  <p v-if="selectedTransaction.customer?.email" class="text-sm text-gray-600">{{ selectedTransaction.customer.email }}</p>
                  <p v-if="selectedTransaction.customer?.phone" class="text-sm text-gray-600">{{ selectedTransaction.customer.phone }}</p>
                </div>
              </div>
              <!-- Status do Cliente (só na aba por cliente) -->
              <div v-if="activeTab === 'customer-receivables'" class="text-right">
                <div class="text-xs text-gray-500 uppercase tracking-wide">Status</div>
                <div class="mt-1">
                  <span v-if="isOverdue(selectedTransaction.due_date)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Em Atraso
                  </span>
                  <span v-else-if="isUpcoming(selectedTransaction.due_date)" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">
                    <i class="fas fa-clock mr-1"></i>
                    Próximo Vencimento
                  </span>
                  <span v-else class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">
                    <i class="fas fa-check mr-1"></i>
                    Em Dia
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Informações da Conta -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h4 class="font-semibold text-gray-900 mb-3">Informações da Conta</h4>
              <div class="space-y-3">
                <div>
                  <label class="text-sm font-medium text-gray-500">Descrição</label>
                  <p class="text-gray-900">{{ selectedTransaction.description }}</p>
                </div>
                <div>
                  <label class="text-sm font-medium text-gray-500">Valor</label>
                  <p class="text-2xl font-bold text-gray-900">{{ formatCurrency(selectedTransaction.amount) }}</p>
                </div>
                <div>
                  <label class="text-sm font-medium text-gray-500">Data de Vencimento</label>
                  <p class="text-gray-900">{{ formatDate(selectedTransaction.due_date) }}</p>
                </div>
              </div>
            </div>

            <div>
              <h4 class="font-semibold text-gray-900 mb-3">Status e Produto</h4>
              <div class="space-y-3">
                <div>
                  <label class="text-sm font-medium text-gray-500">Status</label>
                  <div class="mt-1">
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full" :class="getStatusBadge(selectedTransaction.status)">
                      {{ selectedTransaction.status === 'paid' ? 'Pago' : selectedTransaction.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                    </span>
                  </div>
                </div>
                <div v-if="selectedTransaction.product">
                  <label class="text-sm font-medium text-gray-500">Produto Vinculado</label>
                  <p class="text-gray-900">{{ selectedTransaction.product.name }}</p>
                  <p v-if="selectedTransaction.product.description" class="text-sm text-gray-600">{{ selectedTransaction.product.description }}</p>
                </div>
                <div v-if="selectedTransaction.notes">
                  <label class="text-sm font-medium text-gray-500">Observações</label>
                  <p class="text-gray-900">{{ selectedTransaction.notes }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Urgência -->
          <div class="bg-gray-50 rounded-lg p-4">
            <h4 class="font-semibold text-gray-900 mb-2">Situação da Conta</h4>
            <div v-if="isOverdue(selectedTransaction.due_date)" class="flex items-center p-3 bg-red-100 text-red-700 rounded-lg">
              <i class="fas fa-exclamation-triangle mr-2"></i>
              <span class="font-medium">Em atraso há {{ getDaysOverdue(selectedTransaction.due_date) }} dias</span>
            </div>
            <div v-else-if="isUpcoming(selectedTransaction.due_date)" class="flex items-center p-3 bg-yellow-100 text-yellow-700 rounded-lg">
              <i class="fas fa-clock mr-2"></i>
              <span class="font-medium">Vence em {{ getDaysUntilDue(selectedTransaction.due_date) }} dias</span>
            </div>
            <div v-else class="flex items-center p-3 bg-green-100 text-green-700 rounded-lg">
              <i class="fas fa-check mr-2"></i>
              <span class="font-medium">Conta em dia</span>
            </div>
          </div>

          <!-- Ações Organizadas -->
          <div class="pt-6 border-t border-gray-200">
            <!-- Ações Principais -->
            <div class="mb-4">
              <h4 class="text-sm font-medium text-gray-700 mb-3">
                <i class="fas fa-bolt mr-1"></i>
                {{ activeTab === 'customer-receivables' ? 'Ações Urgentes' : 'Ações Principais' }}
              </h4>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <button 
                  v-if="selectedTransaction.status !== 'paid'" 
                  @click="markAsPaid(selectedTransaction)" 
                  class="flex items-center justify-center px-4 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                  :disabled="isMarkingAsPaid(selectedTransaction.id)"
                >
                  <i v-if="isMarkingAsPaid(selectedTransaction.id)" class="fas fa-spinner fa-spin mr-2"></i>
                  <i v-else class="fas fa-check mr-2"></i>
                  Marcar como Pago
                </button>
                
                <Link 
                  :href="`/financial/${selectedTransaction.id}`" 
                  class="flex items-center justify-center px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium"
                >
                  <i class="fas fa-eye mr-2"></i>
                  Ver Completo
                </Link>
                
                <Link 
                  :href="`/financial/${selectedTransaction.id}/edit`" 
                  class="flex items-center justify-center px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium"
                >
                  <i class="fas fa-edit mr-2"></i>
                  Editar
                </Link>
              </div>
            </div>

            <!-- Ações de Comunicação (só se tiver WhatsApp) -->
            <div v-if="selectedTransaction.type === 'receivable' && selectedTransaction.customer?.phone" class="mb-4">
              <h4 class="text-sm font-medium text-gray-700 mb-3">
                <i class="fab fa-whatsapp mr-1"></i>
                Comunicação WhatsApp
              </h4>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <button 
                  @click="openWhatsAppModal(selectedTransaction, 'message')" 
                  class="flex items-center justify-center px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors"
                >
                  <i class="fab fa-whatsapp mr-2"></i>
                  Mensagem
                </button>
                <button 
                  @click="openWhatsAppModal(selectedTransaction, 'pdf')" 
                  class="flex items-center justify-center px-4 py-3 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition-colors"
                >
                  <i class="fas fa-file-pdf mr-2"></i>
                  Enviar PDF
                </button>
                <button 
                  @click="openWhatsAppModal(selectedTransaction, 'image')" 
                  class="flex items-center justify-center px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors"
                >
                  <i class="fas fa-image mr-2"></i>
                  Enviar Imagem
                </button>
              </div>
            </div>

            <!-- Ação Perigosa -->
            <div class="pt-4 border-t border-gray-100">
              <h4 class="text-sm font-medium text-gray-700 mb-3">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Ação Perigosa
              </h4>
              <button 
                @click="deleteTransaction(selectedTransaction)" 
                class="flex items-center justify-center px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium"
              >
                <i class="fas fa-trash mr-2"></i>
                Excluir Conta
              </button>
              <p class="text-xs text-gray-500 mt-2">Esta ação não pode ser desfeita</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Toast Notification -->
    <div 
      v-show="showToastNotification"
      class="fixed top-4 right-4 z-50 transform transition-all duration-300 ease-in-out"
      :class="showToastNotification ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'"
    >
      <div 
        class="flex items-center p-4 rounded-lg shadow-lg max-w-md"
        :class="toastType === 'success' ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white'"
      >
        <div class="flex items-center">
          <i :class="toastType === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle'" class="mr-3"></i>
          <span class="font-medium">{{ toastMessage }}</span>
        </div>
        <button 
          @click="showToastNotification = false"
          class="ml-4 hover:opacity-75"
        >
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>

    <!-- 📱 MODAL WHATSAPP -->
    <div v-if="showWhatsAppModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <!-- Header -->
        <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
          <div class="flex items-center">
            <i class="fab fa-whatsapp text-green-600 text-2xl mr-3"></i>
            <div>
              <h2 class="text-xl font-bold text-gray-900">
                {{ whatsappModalType === 'message' ? 'Enviar Mensagem' : 
                   whatsappModalType === 'confirmation' ? 'Confirmação de Pagamento' :
                   whatsappModalType === 'pdf' ? 'Enviar PDF' : 'Enviar Imagem' }} WhatsApp
              </h2>
              <p class="text-sm text-gray-500">{{ selectedWhatsAppTransaction?.customer?.name }}</p>
            </div>
          </div>
          <button @click="closeWhatsAppModal" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
            <i class="fas fa-times text-gray-500"></i>
          </button>
        </div>
        
        <div class="p-6 space-y-6">
          <!-- Informações da Transação -->
          <div class="bg-blue-50 rounded-lg p-4">
            <h4 class="font-semibold text-blue-900 mb-2">Detalhes da Conta</h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
              <div>
                <label class="text-blue-600 font-medium">Valor</label>
                <p class="text-blue-900">{{ formatCurrency(selectedWhatsAppTransaction?.amount || 0) }}</p>
              </div>
              <div>
                <label class="text-blue-600 font-medium">Vencimento</label>
                <p class="text-blue-900">{{ formatDate(selectedWhatsAppTransaction?.due_date) }}</p>
              </div>
              <div>
                <label class="text-blue-600 font-medium">Status</label>
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" 
                      :class="getStatusBadge(selectedWhatsAppTransaction?.status)">
                  {{ selectedWhatsAppTransaction?.status === 'paid' ? 'Pago' : 
                     selectedWhatsAppTransaction?.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Campo Telefone (comum a todos) -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              <i class="fas fa-phone mr-1"></i>
              Telefone WhatsApp *
            </label>
            <input
              v-model="whatsappForm.phone"
              type="text"
              placeholder="(11) 99999-9999"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500"
              required
            />
            <p class="text-xs text-gray-500 mt-1">Formato: DDD + número (com ou sem formatação)</p>
          </div>

          <!-- Modal para Mensagem de Texto -->
          <template v-if="whatsappModalType === 'message' || whatsappModalType === 'confirmation'">
            <!-- Templates Rápidos -->
            <div v-if="Object.keys(whatsappTemplates).length > 0">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fas fa-template mr-1"></i>
                Templates Rápidos
              </label>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button
                  v-for="(template, key) in whatsappTemplates"
                  :key="key"
                  @click="applyTemplate(key)"
                  class="text-left p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors"
                >
                  <h5 class="font-medium text-gray-900">{{ template.name }}</h5>
                  <p class="text-xs text-gray-500 mt-1 truncate">{{ template.message.substring(0, 80) }}...</p>
                </button>
              </div>
            </div>

            <!-- Campo Mensagem -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fas fa-comment mr-1"></i>
                Mensagem *
              </label>
              <textarea
                v-model="whatsappForm.message"
                rows="8"
                placeholder="Digite sua mensagem aqui..."
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500"
                required
              ></textarea>
              <p class="text-xs text-gray-500 mt-1">
                Variáveis disponíveis: {{nome}}, {{valor}}, {{vencimento}}, {{produto}}, {{empresa}}
              </p>
            </div>
          </template>

          <!-- Modal para PDF -->
          <template v-if="whatsappModalType === 'pdf'">
            <!-- Campo Upload PDF -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fas fa-file-pdf mr-1"></i>
                Arquivo PDF *
              </label>
              <input
                type="file"
                accept=".pdf"
                @change="handleFileSelect($event, 'pdf')"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
                required
              />
              <p class="text-xs text-gray-500 mt-1">Tamanho máximo: 10MB</p>
            </div>

            <!-- Campo Caption -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fas fa-comment mr-1"></i>
                Legenda
              </label>
              <textarea
                v-model="whatsappForm.caption"
                rows="4"
                placeholder="Legenda opcional para o PDF..."
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500"
              ></textarea>
            </div>
          </template>

          <!-- Modal para Imagem -->
          <template v-if="whatsappModalType === 'image'">
            <!-- Campo Upload Imagem -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fas fa-image mr-1"></i>
                Arquivo de Imagem *
              </label>
              <input
                type="file"
                accept=".png,.jpg,.jpeg"
                @change="handleFileSelect($event, 'image')"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-purple-500 focus:border-purple-500"
                required
              />
              <p class="text-xs text-gray-500 mt-1">Formatos: PNG, JPG, JPEG. Tamanho máximo: 5MB</p>
            </div>

            <!-- Campo Caption -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                <i class="fas fa-comment mr-1"></i>
                Legenda
              </label>
              <textarea
                v-model="whatsappForm.caption"
                rows="4"
                placeholder="Legenda opcional para a imagem..."
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-purple-500 focus:border-purple-500"
              ></textarea>
            </div>
          </template>

          <!-- Botões de Ação -->
          <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-200">
            <button 
              @click="closeWhatsAppModal"
              class="flex items-center justify-center px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors"
            >
              <i class="fas fa-times mr-2"></i>
              Cancelar
            </button>
            
            <button 
              v-if="whatsappModalType === 'message' || whatsappModalType === 'confirmation'"
              @click="sendWhatsAppMessage"
              :disabled="loadingWhatsApp"
              class="flex items-center justify-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors disabled:opacity-50"
            >
              <i v-if="loadingWhatsApp" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fab fa-whatsapp mr-2"></i>
              {{ loadingWhatsApp ? 'Enviando...' : whatsappModalType === 'confirmation' ? 'Enviar Confirmação' : 'Enviar Mensagem' }}
            </button>
            
            <button 
              v-if="whatsappModalType === 'pdf'"
              @click="sendWhatsAppFile('pdf')"
              :disabled="loadingWhatsApp"
              class="flex items-center justify-center px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition-colors disabled:opacity-50"
            >
              <i v-if="loadingWhatsApp" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-file-pdf mr-2"></i>
              {{ loadingWhatsApp ? 'Enviando...' : 'Enviar PDF' }}
            </button>
            
            <button 
              v-if="whatsappModalType === 'image'"
              @click="sendWhatsAppFile('image')"
              :disabled="loadingWhatsApp"
              class="flex items-center justify-center px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors disabled:opacity-50"
            >
              <i v-if="loadingWhatsApp" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-image mr-2"></i>
              {{ loadingWhatsApp ? 'Enviando...' : 'Enviar Imagem' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div v-if="showDeleteConfirmModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl max-w-md w-full">
        <div class="p-6">
          <!-- Header -->
          <div class="flex items-center mb-4">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mr-4">
              <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-gray-900">Confirmar Exclusão</h3>
              <p class="text-sm text-gray-600">Esta ação não pode ser desfeita</p>
            </div>
          </div>

          <!-- Detalhes da Transação -->
          <div v-if="transactionToDelete" class="bg-gray-50 rounded-lg p-4 mb-6">
            <h4 class="font-medium text-gray-900 mb-2">Detalhes da conta:</h4>
            <div class="space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-gray-600">Cliente:</span>
                <span class="font-medium text-gray-900">{{ transactionToDelete.customer?.name || 'Não informado' }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Descrição:</span>
                <span class="font-medium text-gray-900">{{ transactionToDelete.description }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Valor:</span>
                <span class="font-medium text-gray-900">{{ formatCurrency(transactionToDelete.amount) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Vencimento:</span>
                <span class="font-medium text-gray-900">{{ formatDate(transactionToDelete.due_date) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Status:</span>
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" :class="getStatusBadge(transactionToDelete.status)">
                  {{ transactionToDelete.status === 'paid' ? 'Pago' : transactionToDelete.status === 'pending' ? 'Pendente' : 'Em Atraso' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Ações -->
          <div class="flex space-x-3">
            <button
              @click="closeDeleteConfirmModal"
              :disabled="deleteModalLoading"
              class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors disabled:opacity-50"
            >
              Cancelar
            </button>
            <button
              @click="confirmDelete"
              :disabled="deleteModalLoading"
              class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors disabled:opacity-50 flex items-center justify-center"
            >
              <i v-if="deleteModalLoading" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-trash mr-2"></i>
              {{ deleteModalLoading ? 'Excluindo...' : 'Excluir' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>