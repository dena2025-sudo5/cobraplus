<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CookieBanner from '@/Components/CookieBanner.vue';
</script>

<template>
    <Head title="Termos de Serviço - CobraPLus" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50">
        <!-- Header -->
        <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-sm border-b border-white/50">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-4">
                    <Link :href="route('welcome')" class="flex items-center">
                        <div class="w-10 h-10 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg mr-3">
                            <i class="fas fa-bolt text-white text-lg"></i>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-900">CobraPLus</h1>
                    </Link>
                    
                    <Link
                        :href="route('welcome')"
                        class="px-4 py-2 text-gray-700 hover:text-emerald-600 transition-colors font-medium"
                    >
                        <i class="fas fa-arrow-left mr-2"></i>
                        Voltar
                    </Link>
                </div>
            </nav>
        </header>

        <!-- Content -->
        <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/50 p-8 lg:p-12">
                <!-- Header -->
                <div class="text-center mb-12">
                    <div class="flex justify-center mb-6">
                        <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-file-contract text-white text-2xl"></i>
                        </div>
                    </div>
                    <h1 class="text-4xl font-bold text-gray-900 mb-4">Termos de Serviço</h1>
                    <p class="text-gray-600">Última atualização: 21 de julho de 2025</p>
                </div>

                <!-- Terms Content -->
                <div class="prose prose-lg max-w-none">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">1. Aceitação dos Termos</h2>
                    <p class="text-gray-700 mb-6">
                        Ao acessar e usar o CobraPLus, você aceita e concorda em estar vinculado aos termos e condições deste Acordo. 
                        Se você não concorda com qualquer parte destes termos, então você não pode acessar o serviço.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">2. Descrição do Serviço</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3">O CobraPLus é uma plataforma SAAS (Software as a Service) que oferece soluções completas para gestão empresarial multi-tenant, incluindo:</p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li><strong>Dashboard Executivo:</strong> Métricas em tempo real, gráficos de performance e indicadores-chave</li>
                            <li><strong>Gestão de Clientes:</strong> CRM completo com cadastro, histórico e relacionamento</li>
                            <li><strong>Controle de Produtos:</strong> Catálogo, estoque, categorias e precificação</li>
                            <li><strong>Sistema de Vendas:</strong> Processamento de vendas, notas fiscais e comissões</li>
                            <li><strong>Módulo Financeiro:</strong> Controle de receitas, despesas e relatórios contábeis</li>
                            <li><strong>Administração:</strong> Gestão de usuários, equipes, roles e permissões granulares</li>
                            <li><strong>Marketing:</strong> Campanhas, automação e análise de resultados</li>
                        </ul>
                        <p>Nossa arquitetura multi-tenant garante isolamento total de dados entre equipes, permitindo que múltiplas empresas utilizem a plataforma de forma segura e independente.</p>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">3. Conta de Usuário e Sistema Multi-Tenant</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3">Quando você cria uma conta no CobraPLus, você deve fornecer informações que sejam precisas, completas e atuais em todos os momentos.</p>
                        <p class="mb-3"><strong>Sistema de Equipes:</strong> Cada conta pertence a uma equipe (tenant), garantindo isolamento total de dados. Você só terá acesso aos dados da sua equipe.</p>
                        <p class="mb-3"><strong>Roles e Permissões:</strong> Seu acesso é controlado por roles (Admin, Gerente, Vendedor, Operador) com permissões granulares por módulo.</p>
                        <p class="mb-3"><strong>Segurança:</strong> Você é responsável por proteger sua senha e por todas as atividades que ocorrem sob sua conta. Recomendamos ativar a autenticação de dois fatores.</p>
                        <p>Você concorda em não compartilhar credenciais com terceiros e assumir total responsabilidade por atividades em sua conta e equipe.</p>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">4. Uso Aceitável</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3">Você concorda em usar o serviço apenas para fins legais e de acordo com estes Termos de Serviço.</p>
                        <p class="mb-3">Você concorda em não usar o serviço:</p>
                        <ul class="list-disc list-inside space-y-1 ml-4">
                            <li>Para qualquer finalidade ilegal ou para solicitar outros a praticarem atos ilegais</li>
                            <li>Para violar qualquer regulamentação, regra, lei ou ordenança local</li>
                            <li>Para transmitir ou enviar material prejudicial, ameaçador, abusivo ou difamatório</li>
                            <li>Para interferir ou interromper o serviço ou servidores conectados ao serviço</li>
                        </ul>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">5. Privacidade dos Dados</h2>
                    <p class="text-gray-700 mb-6">
                        Sua privacidade é importante para nós. Nossa Política de Privacidade explica como coletamos, usamos e protegemos 
                        suas informações quando você usa nosso serviço. Ao usar nosso serviço, você concorda com a coleta e uso de 
                        informações de acordo com nossa Política de Privacidade.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">6. Propriedade Intelectual e Dados</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3">O serviço CobraPLus, incluindo interface, funcionalidades e tecnologia subjacente (Laravel, Vue.js, PostgreSQL), são propriedade exclusiva do CobraPLus e protegidos por direitos autorais.</p>
                        <p class="mb-3"><strong>Seus Dados:</strong> Você mantém a propriedade completa de todos os dados inseridos no sistema (clientes, produtos, vendas, etc.). Garantimos que seus dados permanecem isolados de outras equipes.</p>
                        <p><strong>Licença de Uso:</strong> Concedemos uma licença limitada e revogável para usar nossa plataforma conforme estes termos.</p>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">7. Rescisão</h2>
                    <p class="text-gray-700 mb-6">
                        Podemos encerrar ou suspender sua conta imediatamente, sem aviso prévio ou responsabilidade, por qualquer motivo, 
                        incluindo, sem limitação, se você violar os Termos de Serviço.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">8. Limitação de Responsabilidade</h2>
                    <p class="text-gray-700 mb-6">
                        Em nenhum caso o CobraPLus, nem seus diretores, funcionários, parceiros, agentes, fornecedores ou afiliados, 
                        serão responsáveis por quaisquer danos indiretos, incidentais, especiais, consequenciais ou punitivos.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">9. Alterações nos Termos</h2>
                    <p class="text-gray-700 mb-6">
                        Reservamos o direito, a nosso critério exclusivo, de modificar ou substituir estes Termos a qualquer momento. 
                        Se uma revisão for material, tentaremos fornecer pelo menos 30 dias de aviso antes que os novos termos entrem em vigor.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">10. Contato</h2>
                    <p class="text-gray-700 mb-6">
                        Se você tiver alguma dúvida sobre estes Termos de Serviço, entre em contato conosco através dos canais disponíveis 
                        em nossa plataforma.
                    </p>
                </div>

                <!-- Footer Actions -->
                <div class="border-t border-gray-200 pt-8 mt-12">
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <Link
                            :href="route('welcome')"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-colors font-medium text-center"
                        >
                            <i class="fas fa-arrow-left mr-2"></i>
                            Voltar ao Início
                        </Link>
                        <Link
                            :href="route('policy.show')"
                            class="px-6 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors font-medium text-center"
                        >
                            <i class="fas fa-shield-alt mr-2"></i>
                            Política de Privacidade
                        </Link>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Cookie Banner -->
        <CookieBanner />
    </div>
</template>