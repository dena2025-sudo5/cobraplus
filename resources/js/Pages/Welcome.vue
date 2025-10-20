<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import VideoDemo from '@/Components/VideoDemo.vue';
import FaqList from '@/Components/FaqList.vue';
import PlansGrid from '@/Components/PlansGrid.vue';
import CookieBanner from '@/Components/CookieBanner.vue';

const page = usePage();
const seo = computed(() => page.props.seo || {});
const appName = computed(() => seo.value.app_name || 'CobraPLus');
const logoUrl = computed(() => seo.value.logo_url || '/images/logo.png');

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});

// Estado para dropdown do usuário
const showUserDropdown = ref(false);

// Estado para menu hamburger mobile
const showMobileMenu = ref(false);

const toggleMobileMenu = () => {
    showMobileMenu.value = !showMobileMenu.value;
};

// Handle plan selection tracking
const trackPlanSelection = (plan) => {
    // Track plan selection for analytics
    console.log('Plan selected:', plan);
    
    // You could add analytics tracking here
    // gtag('event', 'select_plan', { plan_id: plan.id, plan_name: plan.name });
};
</script>

<template>
    <Head :title="appName + ' - Organize suas cobranças sem complicação'">
        <!-- FAQ Schema.org Structured Data -->
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "FAQPage",
            "mainEntity": [
                {
                    "@type": "Question",
                    "name": "Como funciona o envio de lembretes pelo WhatsApp?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "O sistema envia lembretes automáticos via WhatsApp para seus clientes antes e depois do vencimento. Você pode personalizar as mensagens e definir os intervalos de envio. É uma forma eficaz de reduzir a inadimplência mantendo um relacionamento cordial com o cliente."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Posso aceitar pagamentos via PIX?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Sim! Temos integração completa com PIX através do Mercado Pago. Seus clientes podem pagar instantaneamente via QR Code ou Pix Copia e Cola. O sistema confirma o pagamento automaticamente e atualiza o status da cobrança em tempo real."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Como reduzir a inadimplência dos meus clientes?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "O CobraPLus oferece lembretes automáticos, múltiplas formas de pagamento, relatórios detalhados e comunicação facilitada via WhatsApp. Esses recursos em conjunto ajudam a reduzir significativamente a inadimplência, facilitando o pagamento para o cliente."
                    }
                },
                {
                    "@type": "Question",
                    "name": "É possível integrar com meu sistema atual?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Sim, oferecemos API REST completa para integração com seu sistema existente. Você pode sincronizar clientes, cobranças e pagamentos automaticamente. Nossa equipe técnica oferece suporte completo durante a implementação."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Como funciona a cobrança de cartão de crédito?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Através da integração com Mercado Pago, seus clientes podem pagar com cartão de crédito de forma segura. Suportamos parcelamento e todas as principais bandeiras. O sistema processa o pagamento e atualiza o status automaticamente."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Quantos usuários podem acessar o sistema?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Nossos planos permitem múltiplos usuários com diferentes níveis de permissão. Você pode adicionar sua equipe e controlar o que cada pessoa pode visualizar e editar no sistema, mantendo a segurança dos dados."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Os dados ficam seguros na plataforma?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Absolutamente! Utilizamos criptografia SSL, backup automático, servidores seguros e conformidade com a LGPD. Seus dados e os de seus clientes estão protegidos com os mais altos padrões de segurança do mercado."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Como acompanhar o status dos pagamentos?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "O dashboard oferece visão completa de todas as cobranças: pagas, pendentes, vencidas e em atraso. Você recebe notificações em tempo real sobre pagamentos e pode gerar relatórios detalhados para análise financeira."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Há limite de cobranças por mês?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "Nossos planos possuem diferentes limites de cobranças mensais para atender desde pequenos negócios até grandes empresas. Você pode upgrader seu plano a qualquer momento conforme seu negócio cresce."
                    }
                },
                {
                    "@type": "Question",
                    "name": "Como configurar o sistema pela primeira vez?",
                    "acceptedAnswer": {
                        "@type": "Answer",
                        "text": "A configuração é simples e guiada! Após o cadastro, você importa seus clientes, configura as integrações de pagamento e define os templates de mensagens. Nossa equipe oferece suporte completo durante todo o processo de setup."
                    }
                }
            ]
        }
        </script>
    </Head>
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50">
        <!-- Header -->
        <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-sm border-b border-white/50">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-4">
                    <div class="flex items-center">
                        <div class="mr-3">
                            <div class="w-10 h-10 bg-white/80 backdrop-blur-sm rounded-lg flex items-center justify-center">
                              <img :src="logoUrl" :alt="appName + ' Logo'" class="w-8 h-8" />
                            </div>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-900">{{ appName }}</h1>
                    </div>
                    
                    <nav v-if="canLogin" class="flex items-center space-x-4">
                        <!-- Desktop Navigation -->
                        <template v-if="$page.props.auth.user">
                            <Link
                                href="/dashboard"
                                class="hidden sm:block px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium"
                            >
                                Dashboard
                            </Link>
                            <!-- User Dropdown -->
                            <div class="relative hidden sm:block">
                                <button 
                                    @click="showUserDropdown = !showUserDropdown"
                                    class="flex items-center space-x-2 px-3 py-2 text-gray-700 hover:text-emerald-600 transition-colors font-medium rounded-lg hover:bg-emerald-50"
                                >
                                    <img v-if="$page.props.auth.user.profile_photo_url" 
                                         :src="$page.props.auth.user.profile_photo_url" 
                                         :alt="$page.props.auth.user.name"
                                         class="w-8 h-8 rounded-full">
                                    <div v-else class="w-8 h-8 bg-emerald-600 rounded-full flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">{{ $page.props.auth.user.name.charAt(0).toUpperCase() }}</span>
                                    </div>
                                    <span class="hidden sm:block">{{ $page.props.auth.user.name }}</span>
                                    <i class="fas fa-chevron-down text-xs"></i>
                                </button>
                                
                                <!-- Dropdown Menu -->
                                <div v-show="showUserDropdown" 
                                     @click.away="showUserDropdown = false"
                                     class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-2 z-50">
                                    <Link href="/user/profile" 
                                          class="block px-4 py-2 text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition-colors">
                                        <i class="fas fa-user-circle mr-2"></i>
                                        Perfil
                                    </Link>
                                    <Link href="/dashboard" 
                                          class="block px-4 py-2 text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition-colors">
                                        <i class="fas fa-tachometer-alt mr-2"></i>
                                        Dashboard
                                    </Link>
                                    <div class="border-t border-gray-200 my-1"></div>
                                    <Link href="/logout" method="post" as="button"
                                          class="block w-full text-left px-4 py-2 text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors">
                                        <i class="fas fa-sign-out-alt mr-2"></i>
                                        Sair
                                    </Link>
                                </div>
                            </div>
                        </template>
                        <template v-else>
                            <Link
                                href="/login"
                                class="hidden sm:block px-4 py-2 border-2 border-emerald-500 text-emerald-600 hover:text-emerald-700 hover:border-emerald-600 transition-all duration-300 font-medium rounded-lg hover:shadow-lg hover:shadow-emerald-500/30 transform hover:scale-105"
                            >
                                Entrar
                            </Link>
                            <Link
                                v-if="canRegister"
                                href="/register"
                                class="hidden sm:block px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium"
                            >
                                Cadastrar
                            </Link>
                        </template>
                        
                        <!-- Mobile Hamburger Menu -->
                        <button 
                            @click="toggleMobileMenu"
                            class="sm:hidden p-2 text-gray-700 hover:text-emerald-600 transition-colors"
                        >
                            <i :class="showMobileMenu ? 'fas fa-times text-2xl' : 'fas fa-bars text-2xl'"></i>
                        </button>
                    </nav>
                </div>
            </nav>
            
            <!-- Mobile Menu Dropdown -->
            <div 
                v-if="showMobileMenu" 
                class="sm:hidden bg-white border-b border-gray-200 shadow-lg"
            >
                <div class="px-4 py-3 space-y-2">
                    <template v-if="$page.props.auth.user">
                        <Link 
                            href="/dashboard"
                            class="block w-full text-left px-4 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium"
                            @click="showMobileMenu = false"
                        >
                            <i class="fas fa-tachometer-alt mr-2"></i>
                            Dashboard
                        </Link>
                        <Link 
                            href="/user/profile"
                            class="block w-full text-left px-4 py-3 text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 rounded-lg transition-colors font-medium"
                            @click="showMobileMenu = false"
                        >
                            <i class="fas fa-user-circle mr-2"></i>
                            Perfil
                        </Link>
                        <Link 
                            href="/logout" 
                            method="post" 
                            as="button"
                            class="block w-full text-left px-4 py-3 text-gray-700 hover:bg-red-50 hover:text-red-600 rounded-lg transition-colors font-medium"
                            @click="showMobileMenu = false"
                        >
                            <i class="fas fa-sign-out-alt mr-2"></i>
                            Sair
                        </Link>
                    </template>
                    <template v-else>
                        <Link 
                            href="/login"
                            class="block w-full text-center px-4 py-3 border-2 border-emerald-500 text-emerald-600 hover:text-emerald-700 hover:border-emerald-600 rounded-lg transition-colors font-medium"
                            @click="showMobileMenu = false"
                        >
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Entrar
                        </Link>
                        <Link 
                            v-if="canRegister"
                            href="/register"
                            class="block w-full text-center px-4 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium"
                            @click="showMobileMenu = false"
                        >
                            <i class="fas fa-user-plus mr-2"></i>
                            Cadastrar
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="text-center">
                <div class="flex justify-center mb-8">
                    <div class="w-20 h-20 bg-white/90 backdrop-blur-sm rounded-xl flex items-center justify-center shadow-lg">
                      <img :src="logoUrl" :alt="appName + ' Logo'" class="w-16 h-16" />
                    </div>
                </div>
                
                <h1 class="text-5xl md:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                    Organize suas cobranças <span class="text-emerald-600">sem complicação</span>
                </h1>
                
                <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-8">
                    Centralize cobranças, envie lembretes automáticos pelo WhatsApp e reduza a inadimplência em até <span class="font-bold text-emerald-600">70%</span>. 
                    Integração completa com PIX e cartão via Mercado Pago.
                </p>

                <!-- Badges de Confiança -->
                <div class="flex flex-wrap items-center justify-center gap-6 mb-12">
                    <div class="flex items-center gap-2 text-gray-600">
                        <i class="fas fa-shield-alt text-emerald-600"></i>
                        <span class="font-medium">100% Seguro</span>
                    </div>
                    <div class="flex items-center gap-2 text-gray-600">
                        <i class="fas fa-check-circle text-emerald-600"></i>
                        <span class="font-medium">Sem Mensalidade Inicial</span>
                    </div>
                    <div class="flex items-center gap-2 text-gray-600">
                        <i class="fas fa-clock text-emerald-600"></i>
                        <span class="font-medium">Configure em 5 minutos</span>
                    </div>
                </div>

                <!-- Botões para usuários não logados -->
                <div v-if="!$page.props.auth.user" class="flex flex-col sm:flex-row gap-4 justify-center">
                    <Link
                        v-if="canRegister"
                        href="/register"
                        class="px-8 py-4 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl hover:from-emerald-600 hover:to-emerald-700 transition-all duration-200 font-semibold text-lg shadow-lg"
                    >
                        <i class="fas fa-rocket mr-2"></i>
                        Começar a organizar minhas cobranças
                    </Link>
                    <Link
                        href="/login"
                        class="px-8 py-4 border-2 border-emerald-600 text-emerald-600 rounded-xl hover:bg-emerald-50 transition-colors font-semibold text-lg"
                    >
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Entrar no sistema
                    </Link>
                </div>

                <!-- Botões para usuários logados -->
                <div v-else class="flex flex-col sm:flex-row gap-4 justify-center">
                    <Link
                        href="/dashboard"
                        class="px-8 py-4 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl hover:from-emerald-600 hover:to-emerald-700 transition-all duration-200 font-semibold text-lg shadow-lg"
                    >
                        <i class="fas fa-tachometer-alt mr-2"></i>
                        Ir para o Dashboard
                    </Link>
                    <Link
                        href="/customers"
                        class="px-8 py-4 border-2 border-emerald-600 text-emerald-600 rounded-xl hover:bg-emerald-50 transition-colors font-semibold text-lg"
                    >
                        <i class="fas fa-users mr-2"></i>
                        Gerenciar Clientes
                    </Link>
                </div>
            </div>

            <!-- Números e Estatísticas (Prova Social) -->
            <div class="mt-20 bg-white/80 backdrop-blur-sm rounded-2xl p-12 shadow-xl border border-white/50">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                    <div class="text-center">
                        <div class="text-4xl font-bold text-emerald-600 mb-2">500+</div>
                        <div class="text-gray-600 font-medium">Empresas Ativas</div>
                    </div>
                    <div class="text-center">
                        <div class="text-4xl font-bold text-emerald-600 mb-2">70%</div>
                        <div class="text-gray-600 font-medium">Redução de Inadimplência</div>
                    </div>
                    <div class="text-center">
                        <div class="text-4xl font-bold text-emerald-600 mb-2">15k+</div>
                        <div class="text-gray-600 font-medium">Mensagens Enviadas/Mês</div>
                    </div>
                    <div class="text-center">
                        <div class="text-4xl font-bold text-emerald-600 mb-2">98%</div>
                        <div class="text-gray-600 font-medium">Satisfação de Clientes</div>
                    </div>
                </div>
            </div>

            <!-- Features Grid -->
            <div class="mt-24 grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-bell text-blue-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Lembretes Automáticos</h3>
                    <p class="text-gray-600">
                        Envie lembretes de cobrança pelo WhatsApp automaticamente. Reduza a inadimplência com comunicação eficaz.
                    </p>
                </div>

                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-emerald-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Controle de Inadimplência</h3>
                    <p class="text-gray-600">
                        Acompanhe pagamentos em atraso e status de cada cobrança. Relatórios detalhados de recebimentos.
                    </p>
                </div>

                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-credit-card text-purple-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">PIX e Cartão</h3>
                    <p class="text-gray-600">
                        Aceite pagamentos via PIX (instantâneo) e cartão de crédito através do Mercado Pago integrado.
                    </p>
                </div>

                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-clipboard-list text-amber-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Gestão Centralizada</h3>
                    <p class="text-gray-600">
                        Cadastre clientes, emita cobranças e acompanhe tudo em um só lugar. Interface simples e intuitiva.
                    </p>
                </div>

                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                    <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-chart-line text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Relatórios Financeiros</h3>
                    <p class="text-gray-600">
                        Visualize gráficos de recebimentos, inadimplência e performance. Tome decisões baseadas em dados.
                    </p>
                </div>

                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-users-cog text-indigo-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Multi-usuário</h3>
                    <p class="text-gray-600">
                        Permita que sua equipe acesse o sistema com diferentes níveis de permissão e controle.
                    </p>
                </div>
            </div>

            <!-- Como Funciona Section -->
            <div class="mt-32">
                <div class="text-center mb-16">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">
                        Como Funciona
                    </h2>
                    <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                        Veja como é simples organizar suas cobranças e reduzir a inadimplência com o CobraPLus.
                        Nossa plataforma foi desenvolvida para ser intuitiva e eficiente.
                    </p>
                </div>
                
                <div class="flex justify-center">
                    <div class="w-full max-w-4xl">
                        <VideoDemo 
                            video-url="https://vimeo.com/1126058384"
                            thumbnail-url="/images/thumbnail-cobraplus.png"
                            title="CobraPlus — Organize Suas Cobranças com WhatsApp | Reduza a Inadimplência"
                            :hide-controls="false"
                            @open="() => {}"
                        />
                    </div>
                </div>
            </div>

            <!-- Testemunhos de Clientes -->
            <div class="mt-32">
                <div class="text-center mb-16">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">
                        O que nossos clientes dizem
                    </h2>
                    <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                        Empresas que confiam no CobraPLus para organizar suas cobranças e reduzir inadimplência.
                    </p>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <!-- Testemunho 1 -->
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                        <div class="flex items-center mb-6">
                            <img src="/attached_assets/stock_images/professional_busines_d2ce83b8.jpg" 
                                 alt="Maria Silva" 
                                 class="w-16 h-16 rounded-full object-cover border-4 border-emerald-100">
                            <div class="ml-4">
                                <h4 class="font-bold text-gray-900">Maria Silva</h4>
                                <p class="text-sm text-gray-600">Proprietária - Loja de Roupas</p>
                            </div>
                        </div>
                        <div class="flex mb-4">
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                        </div>
                        <p class="text-gray-600 italic">
                            "Reduzi minha inadimplência em 65% nos primeiros 3 meses. O sistema de lembretes automáticos por WhatsApp é sensacional!"
                        </p>
                    </div>

                    <!-- Testemunho 2 -->
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                        <div class="flex items-center mb-6">
                            <img src="/attached_assets/stock_images/professional_busines_5af70dc6.jpg" 
                                 alt="João Santos" 
                                 class="w-16 h-16 rounded-full object-cover border-4 border-emerald-100">
                            <div class="ml-4">
                                <h4 class="font-bold text-gray-900">João Santos</h4>
                                <p class="text-sm text-gray-600">Gerente Financeiro - TechSolutions</p>
                            </div>
                        </div>
                        <div class="flex mb-4">
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                        </div>
                        <p class="text-gray-600 italic">
                            "Finalmente um sistema completo! Gerencio todas as cobranças em um só lugar e minha equipe adora a interface simples."
                        </p>
                    </div>

                    <!-- Testemunho 3 -->
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-8 shadow-xl border border-white/50">
                        <div class="flex items-center mb-6">
                            <img src="/attached_assets/stock_images/professional_busines_562d1020.jpg" 
                                 alt="Ana Costa" 
                                 class="w-16 h-16 rounded-full object-cover border-4 border-emerald-100">
                            <div class="ml-4">
                                <h4 class="font-bold text-gray-900">Ana Costa</h4>
                                <p class="text-sm text-gray-600">Diretora - Clínica Odontológica</p>
                            </div>
                        </div>
                        <div class="flex mb-4">
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                            <i class="fas fa-star text-yellow-400"></i>
                        </div>
                        <p class="text-gray-600 italic">
                            "A integração com PIX e cartão facilitou muito os recebimentos. Meus pacientes adoram a praticidade!"
                        </p>
                    </div>
                </div>

                <!-- Testemunho em Destaque -->
                <div class="mt-12 bg-gradient-to-r from-emerald-50 to-blue-50 rounded-2xl p-10 border-2 border-emerald-200">
                    <div class="flex flex-col md:flex-row items-center gap-8">
                        <img src="/attached_assets/stock_images/professional_busines_8df41fa0.jpg" 
                             alt="Carlos Oliveira" 
                             class="w-32 h-32 rounded-full object-cover border-4 border-white shadow-xl">
                        <div class="flex-1 text-center md:text-left">
                            <div class="flex justify-center md:justify-start mb-3">
                                <i class="fas fa-star text-yellow-400 text-xl"></i>
                                <i class="fas fa-star text-yellow-400 text-xl"></i>
                                <i class="fas fa-star text-yellow-400 text-xl"></i>
                                <i class="fas fa-star text-yellow-400 text-xl"></i>
                                <i class="fas fa-star text-yellow-400 text-xl"></i>
                            </div>
                            <p class="text-xl text-gray-700 italic mb-4">
                                "Implementamos o CobraPLus em nossa rede de lojas e o resultado foi impressionante: <span class="font-bold text-emerald-600">R$ 45 mil recuperados</span> em cobranças atrasadas no primeiro mês!"
                            </p>
                            <div>
                                <p class="font-bold text-gray-900">Carlos Oliveira</p>
                                <p class="text-gray-600">CEO - Rede Comercial Connect</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FAQ Section -->
            <div class="mt-32">
                <div class="text-center mb-16">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">
                        Dúvidas sobre organizar suas cobranças?
                    </h2>
                    <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                        Encontre respostas para as principais dúvidas sobre nosso sistema de cobranças, 
                        pagamentos e funcionalidades. Tudo que você precisa saber em um só lugar.
                    </p>
                </div>
                
                <div class="flex justify-center">
                    <FaqList />
                </div>
            </div>

            <!-- Plans & Pricing Section -->
            <div class="mt-32">
                <div class="text-center mb-16">
                    <h2 class="text-4xl font-bold text-gray-900 mb-4">
                        Escolha o plano ideal para sua empresa
                    </h2>
                    <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                        Oferecemos diferentes planos para atender desde pequenas empresas até grandes corporações.
                        Todos os planos incluem suporte técnico e atualizações automáticas.
                    </p>
                </div>
                
                <div class="max-w-7xl mx-auto">
                    <PlansGrid 
                        api-url="/api/public/plans" 
                        @plan-selected="trackPlanSelection"
                    />
                </div>
            </div>

            <!-- CTA Section -->
            <div class="mt-24 text-center">
                <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-2xl p-12 shadow-xl">
                    <template v-if="!$page.props.auth.user">
                        <h2 class="text-3xl font-bold text-white mb-4">
                            Pronto para reduzir sua inadimplência?
                        </h2>
                        <p class="text-emerald-100 text-lg mb-8 max-w-2xl mx-auto">
                            Junte-se a centenas de empresas que já utilizam o CobraPLus para 
                            organizar cobranças e aumentar seus recebimentos.
                        </p>
                        <Link
                            v-if="canRegister"
                            href="/register"
                            class="inline-flex items-center px-8 py-4 bg-white text-emerald-600 rounded-xl hover:bg-gray-50 transition-colors font-semibold text-lg shadow-lg"
                        >
                            <i class="fas fa-rocket mr-2"></i>
                            Começar a organizar minhas cobranças
                        </Link>
                    </template>
                    <template v-else>
                        <h2 class="text-3xl font-bold text-white mb-4">
                            Bem-vindo de volta, {{ $page.props.auth.user.name }}!
                        </h2>
                        <p class="text-emerald-100 text-lg mb-8 max-w-2xl mx-auto">
                            Continue organizando suas cobranças e acompanhe o desempenho 
                            do seu negócio através do dashboard.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-4 justify-center">
                            <Link
                                href="/dashboard"
                                class="inline-flex items-center px-8 py-4 bg-white text-emerald-600 rounded-xl hover:bg-gray-50 transition-colors font-semibold text-lg shadow-lg"
                            >
                                <i class="fas fa-tachometer-alt mr-2"></i>
                                Ver Dashboard
                            </Link>
                            <Link
                                href="/financial"
                                class="inline-flex items-center px-8 py-4 bg-emerald-700 text-white rounded-xl hover:bg-emerald-800 transition-colors font-semibold text-lg shadow-lg border-2 border-emerald-400"
                            >
                                <i class="fas fa-chart-line mr-2"></i>
                                Relatórios Financeiros
                            </Link>
                        </div>
                    </template>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-900 text-white mt-24">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="grid md:grid-cols-3 gap-8">
                    <div>
                        <div class="flex items-center mb-4">
                            <div class="w-8 h-8 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-lg flex items-center justify-center shadow-lg mr-2">
                                <i class="fas fa-bolt text-white text-sm"></i>
                            </div>
                            <h3 class="text-xl font-bold">{{ appName }}</h3>
                        </div>
                        <p class="text-gray-400">
                            Sistema completo para gestão de cobranças, lembretes e pagamentos. Reduza a inadimplência do seu negócio.
                        </p>
                    </div>
                    
                    <div>
                        <h4 class="text-lg font-semibold mb-4">Links Importantes</h4>
                        <ul class="space-y-2 text-gray-400">
                            <li>
                                <Link href="/terms-of-service" class="hover:text-white transition-colors">
                                    Termos de Serviço
                                </Link>
                            </li>
                            <li>
                                <Link href="/privacy-policy" class="hover:text-white transition-colors">
                                    Política de Privacidade
                                </Link>
                            </li>
                        </ul>
                    </div>
                    
                    <div>
                        <h4 class="text-lg font-semibold mb-4">Informações do Sistema</h4>
                        <ul class="space-y-2 text-gray-400">
                            <li>
                                <i class="fas fa-shield-check mr-2"></i>
                                Sistema Seguro e Confiável
                            </li>
                            <li>
                                <i class="fas fa-clock mr-2"></i>
                                Disponível 24/7
                            </li>
                            <li>
                                <i class="fas fa-cloud mr-2"></i>
                                Backup Automático
                            </li>
                            <li>
                                <i class="fas fa-headset mr-2"></i>
                                Suporte Técnico
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                    <p>&copy; 2025 {{ appName }}. Todos os direitos reservados.</p>
                </div>
            </div>
        </footer>
        
        <!-- Cookie Banner -->
        <CookieBanner />
    </div>
</template>