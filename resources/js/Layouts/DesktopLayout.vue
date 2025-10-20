<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import NotificationDropdown from '@/Components/NotificationDropdown.vue';
import CookieBanner from '@/Components/CookieBanner.vue';
import ToastContainer from '@/Components/ToastContainer.vue';
import { useToast } from '@/Composables/useToast';

defineProps({
  title: String,
});

const page = usePage();
const sidebarOpen = ref(false);
const isMobile = ref(false);
const sidebarCollapsed = ref(false);
const userDropdownOpen = ref(false);
const userDropdownHeaderOpen = ref(false);
const userDropdownMobileOpen = ref(false);

const { addToast } = useToast();

watch(() => page.props.flash, (flash) => {
  if (flash?.error) {
    addToast(flash.error, 'error', flash.upgrade_url);
  }
  if (flash?.success) {
    addToast(flash.success, 'success');
  }
  if (flash?.info) {
    addToast(flash.info, 'info');
  }
}, { deep: true, immediate: true });

// SEO e Branding dinâmicos
const seo = computed(() => page.props.seo || {});
const appName = computed(() => seo.value.app_name || 'CobraPLus');
const logoUrl = computed(() => seo.value.logo_url || '/images/logo.png');

// Detectar mobile
const checkMobile = () => {
  isMobile.value = window.innerWidth < 1024;
  if (!isMobile.value) {
    sidebarOpen.value = false;
  }
};

onMounted(() => {
  checkMobile();
  window.addEventListener('resize', checkMobile);
  document.addEventListener('click', handleClickOutside);
  document.addEventListener('keydown', handleKeyDown);
  
  // Auto-expandir menus que têm submenus ativos
  nextTick(() => {
    menuItems.value.forEach((item, index) => {
      if (hasActiveSubmenu(item)) {
        expandedMenus.value[index] = true;
      }
    });
  });
});

onUnmounted(() => {
  window.removeEventListener('resize', checkMobile);
  document.removeEventListener('click', handleClickOutside);
  document.removeEventListener('keydown', handleKeyDown);
});

const handleClickOutside = (event) => {
  // Fechar dropdowns do usuário se clicar fora
  if (userDropdownOpen.value && !event.target.closest('.user-dropdown')) {
    closeUserDropdown();
  }
  if (userDropdownHeaderOpen.value && !event.target.closest('.user-dropdown-header')) {
    closeUserDropdownHeader();
  }
  if (userDropdownMobileOpen.value && !event.target.closest('.user-dropdown-mobile')) {
    closeUserDropdownMobile();
  }
};

const handleKeyDown = (event) => {
  if (event.key === 'Escape') {
    closeAllDropdowns();
  }
};

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value;
};

const toggleSidebarCollapse = () => {
  sidebarCollapsed.value = !sidebarCollapsed.value;
  // Fechar todos os submenus quando recolher
  if (sidebarCollapsed.value) {
    expandedMenus.value = {};
  }
};

const closeSidebar = () => {
  sidebarOpen.value = false;
};

const toggleUserDropdown = () => {
  userDropdownOpen.value = !userDropdownOpen.value;
};

const closeUserDropdown = () => {
  userDropdownOpen.value = false;
};

const toggleUserDropdownHeader = () => {
  userDropdownHeaderOpen.value = !userDropdownHeaderOpen.value;
};

const closeUserDropdownHeader = () => {
  userDropdownHeaderOpen.value = false;
};

const toggleUserDropdownMobile = () => {
  userDropdownMobileOpen.value = !userDropdownMobileOpen.value;
};

const closeUserDropdownMobile = () => {
  userDropdownMobileOpen.value = false;
};

const closeAllDropdowns = () => {
  closeUserDropdown();
  closeUserDropdownHeader();
  closeUserDropdownMobile();
};

const logout = () => {
  router.post('/logout');
};

// Estado dos menus expandidos
const expandedMenus = ref({});

const toggleMenu = (index) => {
  expandedMenus.value[index] = !expandedMenus.value[index];
};

// Função para lidar com cliques no menu
const handleMenuClick = (item, index, event) => {
  if (item.items) {
    event.preventDefault();
    event.stopPropagation();
    toggleMenu(index);
  } else {
    // Forçar navegação direta via router
    try {
      router.get(item.path);
    } catch (error) {
      console.error('❌ Erro na navegação:', error);
    }
  }
};

// Função para lidar com cliques no menu mobile
const handleMobileMenuClick = (item, index, event) => {
  if (item.items) {
    event.preventDefault();
    toggleMenu(index);
  } else {
    event.preventDefault();
    closeSidebar();
    
    // Forçar navegação direta via router no mobile também
    try {
      router.get(item.path);
    } catch (error) {
      console.error('❌ Erro na navegação mobile:', error);
    }
  }
};

// Função para verificar se um item está ativo
const isItemActive = (item) => {
  if (!item.path || item.path === '#') return false;
  
  const currentPath = window.location.pathname;
  const itemPath = item.path;
  
  // Verificações específicas por rota
  if (itemPath === '/dashboard') {
    return currentPath === '/dashboard';
  }
  
  if (itemPath === '/customers') {
    return currentPath.includes('/customers');
  }
  
  if (itemPath === '/profile') {
    return currentPath.includes('/profile');
  }
  
  if (itemPath === '/categories') {
    return currentPath.includes('/categories');
  }
  
  if (itemPath === '/products') {
    return currentPath.includes('/products');
  }
  
  if (itemPath === '/sales') {
    return currentPath.includes('/sales');
  }
  
  return currentPath === itemPath;
};

// Função para verificar se um menu pai tem submenu ativo
const hasActiveSubmenu = (menuItem) => {
  if (!menuItem.items) return false;
  return menuItem.items.some(subItem => isItemActive(subItem));
};

// Verificar se o usuário é Super Admin
const isSuperAdmin = computed(() => {
  return page.props.auth.user?.roles?.some(role => role.slug === 'super-admin') || false;
});

// Super admin alert removido - funcionalidade movida para MobileDashboard

const menuItems = computed(() => {
  const adminItems = [];
  
  // Adicionar itens básicos de administração
  adminItems.push({
    name: "Permissões",
    icon: "fas fa-shield-alt",
    path: "/admin/permissions"
  });
  
  adminItems.push({
    name: "Configurações",
    icon: "fas fa-cogs",
    path: "/admin/configurations"
  });
  
  // Adicionar Planos SAAS apenas para super admin
  if (isSuperAdmin.value) {
    adminItems.push({
      name: "Planos SAAS",
      icon: "fas fa-cube",
      path: "/admin/plans"
    });
  }
  
  // Adicionar Meu Plano para todos
  adminItems.push({
    name: "Meu Plano",
    icon: "fas fa-star",
    path: "/admin/my-plan"
  });
  
  adminItems.push({
    name: "Usuários",
    icon: "fas fa-users-cog",
    path: "/admin/users"
  });
  
  // Adicionar Usuários SaaS apenas para super admin
  if (isSuperAdmin.value) {
    adminItems.push({
      name: "Usuários SaaS",
      icon: "fas fa-building",
      path: "/admin/saas-users"
    });
  }
  
  adminItems.push({
    name: "WhatsApp",
    icon: "fab fa-whatsapp",
    path: "/admin/whatsapp"
  });
  
  // Adicionar opções de Super Admin
  if (isSuperAdmin.value) {
    adminItems.push(
      {
        name: "Super Admin",
        icon: "fas fa-crown",
        path: "#",
        divider: true
      },
      {
        name: "Dashboard Master",
        icon: "fas fa-tachometer-alt",
        path: "/super-admin/dashboard",
        superAdmin: true
      },
      {
        name: "Gerenciar Tenants",
        icon: "fas fa-building",
        path: "/super-admin/tenants",
        superAdmin: true
      },
      {
        name: "Usuários Globais",
        icon: "fas fa-users-cog",
        path: "/super-admin/users",
        superAdmin: true
      },
      {
        name: "Configurações Globais",
        icon: "fas fa-cogs",
        path: "/super-admin/settings",
        superAdmin: true
      },
      {
        name: "Relatórios Globais",
        icon: "fas fa-chart-line",
        path: "/super-admin/reports",
        superAdmin: true
      },
      {
        name: "Suporte Global",
        icon: "fas fa-headset",
        path: "/super-admin/support",
        superAdmin: true
      }
    );
  }

  const baseMenuItems = [
  {
    name: "Dashboard",
    icon: "fas fa-chart-line",
    path: "/dashboard"
  },
  {
    name: "Produtos e Vendas",
    icon: "fas fa-store",
    items: [
      {
        name: "Categorias",
        icon: "fas fa-folder",
        path: "/categories"
      },
      {
        name: "Produtos",
        icon: "fas fa-box",
        path: "/products"
      },
      {
        name: "Vendas",
        icon: "fas fa-shopping-cart",
        path: "/sales"
      }
    ]
  },
  {
    name: "Clientes",
    icon: "fas fa-users",
    path: "/customers"
  },
  {
    name: "Fornecedores",
    icon: "fas fa-truck",
    path: "/suppliers"
  },
  {
    name: "Financeiro",
    icon: "fas fa-wallet",
    items: [
      {
        name: "Contas a Receber",
        icon: "fas fa-arrow-down",
        path: "/financial?tab=receivable"
      },
      {
        name: "Contas a Pagar",
        icon: "fas fa-arrow-up",
        path: "/financial?type=payable"
      },
      {
        name: "Extrato de Pagamento",
        icon: "fas fa-receipt",
        path: "/financial?type=statement"
      },
      {
        name: "Histórico de Transações",
        icon: "fas fa-history",
        path: "/financial?type=history"
      }
    ]
  },
  {
    name: "Relatórios",
    icon: "fas fa-chart-bar",
    items: [
      {
        name: "Visão Geral",
        icon: "fas fa-tachometer-alt",
        path: "/reports"
      },
      {
        name: "Vendas",
        icon: "fas fa-chart-line",
        path: "/reports/sales"
      },
      {
        name: "Financeiro",
        icon: "fas fa-dollar-sign",
        path: "/reports/financial"
      },
      {
        name: "Produtos",
        icon: "fas fa-boxes",
        path: "/reports/products"
      },
      {
        name: "Clientes",
        icon: "fas fa-users",
        path: "/reports/customers"
      }
    ]
  },
  {
    name: "Marketing e Notificações",
    icon: "fas fa-bullhorn",
    items: [
      {
        name: "Campanhas WhatsApp",
        icon: "fab fa-whatsapp",
        path: "/campaigns"
      },
      {
        name: "Campanhas em Massa",
        icon: "fas fa-broadcast-tower",
        path: "/campaigns/bulk/create"
      },
      {
        name: "Templates",
        icon: "fas fa-comment-dots",
        path: "/templates"
      },
      {
        name: "Notificações",
        icon: "fas fa-bell",
        path: "/notifications"
      },
      {
        name: "Minhas Notificações",
        icon: "fas fa-bell-on",
        path: "/my-notifications"
      },
      {
        name: "Relatórios de Campanhas",
        icon: "fas fa-chart-pie",
        path: "/campaign-reports"
      },
      {
        name: "Emails para Clientes",
        icon: "fas fa-envelope",
        path: "/marketing/customer-emails"
      }
    ]
  },
  {
    name: "Administração",
    icon: "fas fa-cog",
    items: adminItems
  },
  {
    name: "Suporte e Informações",
    icon: "fas fa-info-circle",
    items: [
      {
        name: "Suporte",
        icon: "fas fa-headset",
        path: "/support"
      },
      {
        name: "Centro de Aprendizado",
        icon: "fas fa-graduation-cap",
        path: "/tutorials"
      },
      {
        name: "Gerenciar Tutoriais",
        icon: "fas fa-cogs",
        path: "/admin/tutorials"
      },
      {
        name: "Meu Perfil",
        icon: "fas fa-user",
        path: "/profile"
      }
    ]
  }
];



  return baseMenuItems;
});

const userInitials = computed(() => {
  const name = page.props.auth.user.name;
  return name.split(' ').map(n => n[0]).join('').toUpperCase();
});
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head :title="title" />

    <!-- Mobile sidebar overlay -->
    <div 
      v-if="sidebarOpen && isMobile" 
      class="fixed inset-0 z-40 bg-black bg-opacity-50"
      @click="closeSidebar"
    ></div>

    <div class="flex h-screen">
      <!-- Desktop Sidebar -->
      <div 
        class="hidden lg:flex lg:flex-col lg:bg-white lg:border-r lg:border-gray-200 lg:shadow-sm transition-all duration-300"
        :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'"
      >
        <!-- Logo Header -->
        <div class="flex items-center h-20 px-6 border-b border-gray-200 bg-white">
          <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center">
              <img :src="logoUrl" :alt="appName + ' Logo'" class="w-8 h-8" />
            </div>
            <span 
              v-if="!sidebarCollapsed"
              class="text-2xl font-bold text-gray-900 transition-all duration-300"
            >
              {{ appName }}
            </span>
          </div>
          <!-- Botão de Toggle Sidebar -->
          <button
            @click="toggleSidebarCollapse"
            class="ml-auto p-2 rounded-lg hover:bg-gray-100 transition-colors"
            :class="sidebarCollapsed ? 'ml-0' : 'ml-auto'"
          >
            <i 
              class="fas transition-transform duration-300 text-gray-600"
              :class="sidebarCollapsed ? 'fa-chevron-right' : 'fa-chevron-left'"
            ></i>
          </button>
        </div>

        <!-- Navigation -->
        <nav 
          class="flex-1 py-8 space-y-2 overflow-y-auto transition-all duration-300"
          :class="sidebarCollapsed ? 'px-2' : 'px-6'"
        >
          <div v-for="(item, index) in menuItems" :key="item.name" class="relative">
            <!-- Menu principal (com ou sem submenu) -->
            <component 
              :is="item.items ? 'button' : 'Link'"
              :href="!item.items ? item.path : undefined"
              @click="handleMenuClick(item, index, $event)"
              :title="sidebarCollapsed ? item.name : ''"
              class="group w-full flex items-center rounded-xl text-sm font-medium transition-all duration-200 hover:scale-[0.98] hover:shadow-lg hover:shadow-emerald-100"
              :class="[
                isItemActive(item) || hasActiveSubmenu(item)
                  ? 'bg-gradient-to-r from-emerald-50 to-emerald-100 text-emerald-700 border border-emerald-200 shadow-md shadow-emerald-100' 
                  : 'text-gray-700 hover:bg-gradient-to-r hover:from-gray-50 hover:to-white hover:text-emerald-600 hover:border hover:border-gray-200',
                sidebarCollapsed ? 'justify-center px-2 py-3' : 'justify-between px-4 py-3'
              ]"
            >
              <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                <i :class="item.icon" class="w-5 text-center group-hover:scale-110 transition-transform"></i>
                <span v-if="!sidebarCollapsed" class="transition-all duration-300">{{ item.name }}</span>
              </div>
              <div v-if="!sidebarCollapsed" class="flex items-center space-x-2">
                <span 
                  v-if="item.badge"
                  class="px-2 py-1 text-xs bg-gray-200 text-gray-600 rounded-full"
                >
                  {{ item.badge }}
                </span>
                <i 
                  v-if="item.items"
                  class="fas fa-chevron-down text-xs transition-transform duration-300"
                  :class="{ 'rotate-180': expandedMenus[index] }"
                ></i>
              </div>
            </component>
            
            <!-- Submenu (apenas visível quando não recolhido) -->
            <div 
              v-if="item.items && !sidebarCollapsed"
              class="mt-2 space-y-1 overflow-hidden transition-all duration-300"
              :class="expandedMenus[index] ? 'max-h-96 opacity-100' : 'max-h-0 opacity-0'"
            >
              <template v-for="subItem in item.items" :key="subItem.name">
                <!-- Divisor para Super Admin -->
                <div 
                  v-if="subItem.divider"
                  class="flex items-center px-4 py-4 ml-6 my-2"
                >
                  <div class="flex-1 border-t border-amber-300"></div>
                  <div class="px-3 py-1.5 mx-2 bg-gradient-to-r from-amber-50 to-amber-100 rounded-lg border border-amber-200 shadow-sm">
                    <div class="flex items-center space-x-2">
                      <i class="fas fa-crown text-amber-600 text-sm"></i>
                      <span class="text-xs font-bold text-amber-700 tracking-wide">SUPER ADMIN</span>
                    </div>
                  </div>
                  <div class="flex-1 border-t border-amber-300"></div>
                </div>
                
                <!-- Item de menu normal ou super admin -->
                <Link 
                  v-else
                  :href="subItem.path"
                  class="flex items-center justify-between px-4 py-2 ml-6 rounded-lg text-sm transition-all duration-200 hover:shadow-md"
                  :class="[
                    isItemActive(subItem)
                      ? 'text-emerald-700 bg-gradient-to-r from-emerald-50 to-emerald-100 border-l-4 border-emerald-500 shadow-sm' 
                      : subItem.superAdmin 
                        ? 'text-amber-700 hover:text-amber-800 hover:bg-gradient-to-r hover:from-amber-25 hover:to-amber-50 hover:border-l-2 hover:border-amber-400 hover:shadow-amber-50'
                        : 'text-gray-600 hover:text-emerald-600 hover:bg-gradient-to-r hover:from-emerald-25 hover:to-emerald-50 hover:border-l-2 hover:border-emerald-300',
                    subItem.superAdmin ? 'bg-gradient-to-r from-amber-25 to-amber-50 border-l-2 border-amber-300' : ''
                  ]"
                >
                  <div class="flex items-center space-x-3">
                    <i 
                      :class="[subItem.icon, subItem.superAdmin ? 'text-amber-600' : '']" 
                      class="w-4 text-center"
                    ></i>
                    <span :class="subItem.superAdmin ? 'font-medium' : ''">{{ subItem.name }}</span>
                    <i v-if="subItem.superAdmin" class="fas fa-crown text-xs text-amber-500 ml-1"></i>
                  </div>
                  <span 
                    v-if="subItem.badge"
                    class="px-2 py-1 text-xs bg-gray-200 text-gray-600 rounded-full"
                  >
                    {{ subItem.badge }}
                  </span>
                </Link>
              </template>
            </div>
          </div>
        </nav>

        <!-- User Profile Dropdown -->
        <div 
          class="border-t border-gray-200 bg-white relative user-dropdown transition-all duration-300"
          :class="sidebarCollapsed ? 'p-2' : 'p-6'"
        >
          <button 
            @click="toggleUserDropdown"
            :title="sidebarCollapsed ? page.props.auth.user.name : ''"
            class="w-full flex items-center rounded-xl hover:bg-gray-50 transition-colors group"
            :class="sidebarCollapsed ? 'justify-center p-2' : 'space-x-3 p-3'"
          >
            <div 
              class="bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-full flex items-center justify-center group-hover:scale-105 transition-transform overflow-hidden"
              :class="sidebarCollapsed ? 'w-10 h-10' : 'w-12 h-12'"
            >
              <img v-if="page.props.auth.user.profile_photo_url" 
                   :src="page.props.auth.user.profile_photo_url" 
                   :alt="page.props.auth.user.name"
                   class="w-full h-full object-cover rounded-full" />
              <span v-else 
                    class="font-bold text-emerald-700"
                    :class="sidebarCollapsed ? 'text-xs' : 'text-sm'"
              >
                {{ userInitials }}
              </span>
            </div>
            <div v-if="!sidebarCollapsed" class="flex-1 min-w-0 text-left">
              <p class="text-sm font-semibold text-gray-900 truncate">{{ page.props.auth.user.name }}</p>
              <p class="text-xs text-gray-500 truncate">{{ page.props.auth.user.email }}</p>
            </div>
            <i 
              v-if="!sidebarCollapsed"
              class="fas fa-chevron-up text-xs text-gray-400 transition-transform duration-200"
              :class="{ 'rotate-180': userDropdownOpen }"
            ></i>
          </button>
          
          <!-- Dropdown Menu -->
          <div 
            v-if="userDropdownOpen"
            class="absolute bottom-full mb-2 bg-white rounded-xl shadow-lg border border-gray-200 py-2 z-50"
            :class="sidebarCollapsed ? 'left-2 w-48' : 'left-6 right-6'"
          >
            <Link 
              href="/user/profile"
              @click="closeUserDropdown"
              class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
            >
              <i class="fas fa-user w-5 text-center mr-3"></i>
              <span>Perfil</span>
            </Link>
            <div class="border-t border-gray-100 my-1"></div>
            <button 
              @click="logout"
              class="w-full flex items-center px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors"
            >
              <i class="fas fa-sign-out-alt w-5 text-center mr-3"></i>
              <span>Sair</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Sidebar -->
      <div 
        class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-xl transform transition-transform duration-300 ease-in-out lg:hidden flex flex-col"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
      >
        <!-- Mobile Header -->
        <div class="flex items-center justify-between h-16 px-6 border-b border-gray-200 flex-shrink-0">
          <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-emerald-600 rounded-lg flex items-center justify-center">
              <div class="w-4 h-4 bg-white rounded flex items-center justify-center">
                <img :src="logoUrl" :alt="appName + ' Logo'" class="w-3 h-3" />
              </div>
            </div>
            <span class="text-xl font-bold text-gray-900">{{ appName }}</span>
          </div>
          <button 
            @click="closeSidebar"
            class="p-2 rounded-lg hover:bg-gray-100"
          >
            <i class="fas fa-times text-gray-500"></i>
          </button>
        </div>

        <!-- Mobile Navigation -->
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto min-h-0">
          <div v-for="(item, index) in menuItems" :key="item.name" class="relative">
            <!-- Menu principal mobile -->
            <component 
              :is="item.items ? 'button' : 'Link'"
              :href="!item.items ? item.path : undefined"
              @click="handleMobileMenuClick(item, index, $event)"
              class="w-full flex items-center justify-between px-3 py-3 rounded-lg text-sm font-medium transition-all duration-200 hover:shadow-md hover:shadow-emerald-50"
              :class="isItemActive(item) || hasActiveSubmenu(item)
                ? 'bg-gradient-to-r from-emerald-50 to-emerald-100 text-emerald-700 border border-emerald-200 shadow-sm' 
                : 'text-gray-700 hover:bg-gradient-to-r hover:from-gray-50 hover:to-white hover:text-emerald-600 hover:border hover:border-gray-200'"
            >
              <div class="flex items-center space-x-3">
                <i :class="item.icon" class="w-5 text-center"></i>
                <span>{{ item.name }}</span>
              </div>
              <div class="flex items-center space-x-2">
                <span 
                  v-if="item.badge"
                  class="px-2 py-1 text-xs bg-gray-200 text-gray-600 rounded-full"
                >
                  {{ item.badge }}
                </span>
                <i 
                  v-if="item.items"
                  class="fas fa-chevron-down text-xs transition-transform duration-300"
                  :class="{ 'rotate-180': expandedMenus[index] }"
                ></i>
              </div>
            </component>
            
            <!-- Submenu mobile -->
            <div 
              v-if="item.items"
              class="mt-2 space-y-1 overflow-hidden transition-all duration-300"
              :class="expandedMenus[index] ? 'max-h-96 opacity-100' : 'max-h-0 opacity-0'"
            >
              <template v-for="subItem in item.items" :key="subItem.name">
                <!-- Divisor para Super Admin Mobile -->
                <div 
                  v-if="subItem.divider"
                  class="flex items-center px-3 py-3 ml-6 my-2"
                >
                  <div class="flex-1 border-t border-amber-300"></div>
                  <div class="px-2 py-1 mx-2 bg-gradient-to-r from-amber-50 to-amber-100 rounded-lg border border-amber-200 shadow-sm">
                    <div class="flex items-center space-x-1.5">
                      <i class="fas fa-crown text-amber-600 text-xs"></i>
                      <span class="text-xs font-bold text-amber-700 tracking-wide">SUPER ADMIN</span>
                    </div>
                  </div>
                  <div class="flex-1 border-t border-amber-300"></div>
                </div>
                
                <!-- Item de menu mobile normal ou super admin -->
                <Link 
                  v-else
                  :href="subItem.path"
                  @click="closeSidebar"
                  class="flex items-center justify-between px-3 py-2 ml-6 rounded-lg text-sm transition-all duration-200 hover:shadow-md"
                  :class="[
                    isItemActive(subItem)
                      ? 'text-emerald-700 bg-gradient-to-r from-emerald-50 to-emerald-100 border-l-4 border-emerald-500 shadow-sm' 
                      : subItem.superAdmin 
                        ? 'text-amber-700 hover:text-amber-800 hover:bg-gradient-to-r hover:from-amber-25 hover:to-amber-50 hover:border-l-2 hover:border-amber-400 hover:shadow-amber-50'
                        : 'text-gray-600 hover:text-emerald-600 hover:bg-gradient-to-r hover:from-emerald-25 hover:to-emerald-50 hover:border-l-2 hover:border-emerald-300',
                    subItem.superAdmin ? 'bg-gradient-to-r from-amber-25 to-amber-50 border-l-2 border-amber-300' : ''
                  ]"
                >
                  <div class="flex items-center space-x-3">
                    <i 
                      :class="[subItem.icon, subItem.superAdmin ? 'text-amber-600' : '']" 
                      class="w-4 text-center"
                    ></i>
                    <span :class="subItem.superAdmin ? 'font-medium' : ''">{{ subItem.name }}</span>
                    <i v-if="subItem.superAdmin" class="fas fa-crown text-xs text-amber-500 ml-1"></i>
                  </div>
                  <span 
                    v-if="subItem.badge"
                    class="px-2 py-1 text-xs bg-gray-200 text-gray-600 rounded-full"
                  >
                    {{ subItem.badge }}
                  </span>
                </Link>
              </template>
            </div>
          </div>
        </nav>

        <!-- Mobile User Profile Dropdown -->
        <div class="border-t border-gray-200 p-4 user-dropdown-mobile flex-shrink-0 relative">
          <button 
            @click="toggleUserDropdownMobile"
            class="w-full flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 transition-colors"
          >
            <div class="flex items-center space-x-3">
              <div class="w-10 h-10 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-full flex items-center justify-center overflow-hidden">
                <img v-if="page.props.auth.user.profile_photo_url" 
                     :src="page.props.auth.user.profile_photo_url" 
                     :alt="page.props.auth.user.name"
                     class="w-full h-full object-cover rounded-full" />
                <span v-else class="text-sm font-bold text-emerald-700">{{ userInitials }}</span>
              </div>
              <div class="flex-1 min-w-0 text-left">
                <p class="text-sm font-medium text-gray-900 truncate">{{ page.props.auth.user.name }}</p>
                <p class="text-xs text-gray-500 truncate">{{ page.props.auth.user.email }}</p>
              </div>
            </div>
            <i 
              class="fas fa-chevron-down text-xs text-gray-400 transition-transform duration-200"
              :class="{ 'rotate-180': userDropdownMobileOpen }"
            ></i>
          </button>
          
          <!-- Mobile Dropdown Menu -->
          <div 
            v-if="userDropdownMobileOpen"
            class="absolute bottom-full left-4 right-4 mb-2 bg-white rounded-xl shadow-lg border border-gray-200 py-2 z-50 transition-all duration-200"
          >
            <Link 
              href="/user/profile"
              @click="closeUserDropdownMobile(); closeSidebar();"
              class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
            >
              <i class="fas fa-user w-5 text-center mr-3"></i>
              <span>Perfil</span>
            </Link>
            <div class="border-t border-gray-100 my-1"></div>
            <button 
              @click="logout"
              class="w-full flex items-center px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors"
            >
              <i class="fas fa-sign-out-alt w-5 text-center mr-3"></i>
              <span>Sair</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Header -->
        <header class="bg-white shadow-sm border-b border-gray-200">
          <div class="flex items-center justify-between px-4 py-5 lg:px-8">
            <!-- Mobile menu button -->
            <button 
              @click="toggleSidebar"
              class="lg:hidden p-2 rounded-lg hover:bg-gray-100"
            >
              <i class="fas fa-bars text-gray-600"></i>
            </button>

            <!-- Page Title -->
            <div class="flex-1">
              <h1 class="text-2xl font-bold text-gray-900 lg:text-3xl">{{ title || 'Dashboard' }}</h1>
            </div>

            <!-- Desktop Actions -->
            <div class="flex items-center space-x-4">

              <!-- Notifications -->
              <NotificationDropdown />



              <!-- User Avatar Desktop -->
              <div class="hidden lg:block relative user-dropdown-header">
                <button 
                  @click="toggleUserDropdownHeader"
                  class="flex items-center space-x-3 px-3 py-2 rounded-xl hover:bg-gray-100 transition-colors"
                >
                  <div class="w-10 h-10 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-full flex items-center justify-center overflow-hidden">
                    <img v-if="page.props.auth.user.profile_photo_url" 
                         :src="page.props.auth.user.profile_photo_url" 
                         :alt="page.props.auth.user.name"
                         class="w-full h-full object-cover rounded-full" />
                    <span v-else class="text-sm font-bold text-emerald-700">{{ userInitials }}</span>
                  </div>
                  <i 
                    class="fas fa-chevron-down text-gray-400 text-xs transition-transform duration-200"
                    :class="{ 'rotate-180': userDropdownHeaderOpen }"
                  ></i>
                </button>
                
                <!-- Header Dropdown Menu -->
                <div 
                  v-if="userDropdownHeaderOpen"
                  class="absolute top-full right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-gray-200 py-2 z-50"
                >
                  <Link 
                    href="/user/profile"
                    @click="closeUserDropdownHeader"
                    class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors"
                  >
                    <i class="fas fa-user w-5 text-center mr-3"></i>
                    <span>Perfil</span>
                  </Link>
                  <div class="border-t border-gray-100 my-1"></div>
                  <button 
                    @click="logout"
                    class="w-full flex items-center px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors"
                  >
                    <i class="fas fa-sign-out-alt w-5 text-center mr-3"></i>
                    <span>Sair</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
          <div class="p-4 lg:p-8">
            <!-- Super Admin Alert removido - agora é exibido apenas no MobileDashboard -->
            
            <slot />
          </div>
        </main>
      </div>
    </div>

    <!-- Cookie Banner -->
    <CookieBanner />

    <!-- Toast Notifications -->
    <ToastContainer />
  </div>
</template>

<style scoped>
/* Smooth animations */
.group:hover .group-hover\:scale-110 {
  transform: scale(1.1);
}

/* Custom scrollbar */
nav::-webkit-scrollbar {
  width: 6px;
}

nav::-webkit-scrollbar-track {
  background: transparent;
}

nav::-webkit-scrollbar-thumb {
  background: #e5e7eb;
  border-radius: 3px;
}

nav::-webkit-scrollbar-thumb:hover {
  background: #d1d5db;
}

/* Better transitions */
* {
  transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 200ms;
}
</style>