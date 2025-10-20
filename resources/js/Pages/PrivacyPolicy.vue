<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CookieBanner from '@/Components/CookieBanner.vue';
</script>

<template>
    <Head title="Política de Privacidade - CobraPLus" />
    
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
                        <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-green-600 rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-shield-alt text-white text-2xl"></i>
                        </div>
                    </div>
                    <h1 class="text-4xl font-bold text-gray-900 mb-4">Política de Privacidade</h1>
                    <p class="text-gray-600">Última atualização: 21 de julho de 2025</p>
                </div>

                <!-- Privacy Content -->
                <div class="prose prose-lg max-w-none">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">1. Informações que Coletamos no Sistema CobraPLus</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3"><strong>Dados de Conta e Equipe:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Nome completo, email e senha quando você cria uma conta</li>
                            <li>Informações da equipe/empresa (nome, plano, configurações)</li>
                            <li>Role atribuída (Admin, Gerente, Vendedor, Operador) e permissões</li>
                            <li>Configurações de perfil e preferências do usuário</li>
                        </ul>
                        <p class="mb-3"><strong>Dados Comerciais (Isolados por Equipe):</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Cadastro de clientes (CPF/CNPJ, contatos, endereços)</li>
                            <li>Catálogo de produtos (descrições, preços, estoque)</li>
                            <li>Registros de vendas e transações financeiras</li>
                            <li>Relatórios e métricas do dashboard</li>
                            <li>Configurações de marketing e campanhas</li>
                        </ul>
                        <p class="mb-3"><strong>Dados Técnicos:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Logs de acesso e atividade no sistema</li>
                            <li>Informações do dispositivo e navegador</li>
                            <li>Endereço IP e dados de localização geral</li>
                            <li>Tokens de autenticação e sessões ativas</li>
                        </ul>
                        <p><strong>Isolamento Multi-Tenant:</strong> Todos os dados comerciais são rigorosamente isolados por equipe. Usuários de uma equipe jamais têm acesso aos dados de outras equipes.</p>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">2. Como Usamos suas Informações no CobraPLus</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3"><strong>Para Operação da Plataforma:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Fornecer acesso aos módulos conforme suas permissões</li>
                            <li>Processar e armazenar dados comerciais de forma isolada por equipe</li>
                            <li>Gerar relatórios e métricas do dashboard em tempo real</li>
                            <li>Facilitar colaboração entre membros da mesma equipe</li>
                            <li>Manter backup e segurança dos dados</li>
                        </ul>
                        <p class="mb-3"><strong>Para Administração e Segurança:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Controlar acesso baseado em roles e permissões</li>
                            <li>Monitorar atividades suspeitas e prevenir uso não autorizado</li>
                            <li>Manter logs de auditoria para conformidade</li>
                            <li>Processar autenticação e sessões de usuário</li>
                        </ul>
                        <p class="mb-3"><strong>Para Melhoria do Serviço:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4">
                            <li>Analisar padrões de uso (anonimizados) para melhorar funcionalidades</li>
                            <li>Comunicar sobre atualizações importantes do sistema</li>
                            <li>Fornecer suporte técnico quando solicitado</li>
                            <li>Cumprir obrigações legais e regulamentares</li>
                        </ul>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">3. Compartilhamento de Informações</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3">Não vendemos, trocamos ou transferimos suas informações pessoais para terceiros, exceto nas seguintes situações:</p>
                        <ul class="list-disc list-inside space-y-1 ml-4">
                            <li>Com seu consentimento explícito</li>
                            <li>Para cumprir com leis, regulamentos ou processos legais</li>
                            <li>Para proteger os direitos, propriedade ou segurança da empresa</li>
                            <li>Com prestadores de serviços terceirizados que auxiliam na operação</li>
                            <li>Em caso de fusão, aquisição ou venda de ativos</li>
                        </ul>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">4. Segurança dos Dados no CobraPLus</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3"><strong>Arquitetura Multi-Tenant Segura:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Isolamento total de dados por equipe a nível de banco de dados</li>
                            <li>Sistema de roles e permissões granulares (32 permissões específicas)</li>
                            <li>Autenticação Laravel Sanctum com tokens seguros</li>
                            <li>Suporte a autenticação de dois fatores (2FA)</li>
                        </ul>
                        <p class="mb-3"><strong>Proteção Técnica:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4 mb-4">
                            <li>Criptografia de dados em trânsito (HTTPS/TLS)</li>
                            <li>Banco PostgreSQL com criptografia de dados em repouso</li>
                            <li>Hashing seguro de senhas com bcrypt</li>
                            <li>Validação rigorosa de entrada de dados</li>
                        </ul>
                        <p class="mb-3"><strong>Monitoramento e Auditoria:</strong></p>
                        <ul class="list-disc list-inside space-y-1 ml-4">
                            <li>Logs detalhados de acesso e atividades</li>
                            <li>Monitoramento de tentativas de acesso não autorizado</li>
                            <li>Backups regulares e plano de recuperação de desastres</li>
                            <li>Atualizações frequentes de segurança do sistema</li>
                        </ul>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">5. Retenção de Dados</h2>
                    <p class="text-gray-700 mb-6">
                        Mantemos suas informações pessoais pelo tempo necessário para cumprir os propósitos descritos nesta 
                        política, a menos que um período de retenção mais longo seja exigido ou permitido por lei.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">6. Seus Direitos</h2>
                    <div class="text-gray-700 mb-6">
                        <p class="mb-3">Dependendo da sua localização, você pode ter os seguintes direitos em relação às suas informações pessoais:</p>
                        <ul class="list-disc list-inside space-y-1 ml-4">
                            <li>Acessar e receber uma cópia das suas informações pessoais</li>
                            <li>Retificar informações imprecisas ou incompletas</li>
                            <li>Excluir suas informações pessoais</li>
                            <li>Restringir o processamento das suas informações</li>
                            <li>Portabilidade dos dados</li>
                            <li>Retirar consentimento a qualquer momento</li>
                        </ul>
                    </div>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">7. Cookies e Tecnologias Similares</h2>
                    <p class="text-gray-700 mb-6">
                        Utilizamos cookies e tecnologias similares para melhorar sua experiência, analisar como nosso serviço 
                        é usado e personalizar conteúdo. Você pode gerenciar suas preferências de cookies através das 
                        configurações do seu navegador.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">8. Transferências Internacionais</h2>
                    <p class="text-gray-700 mb-6">
                        Suas informações podem ser transferidas e processadas em países diferentes do seu país de residência. 
                        Garantimos que essas transferências sejam realizadas com proteções adequadas em conformidade com as 
                        leis de proteção de dados aplicáveis.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">9. Menores de Idade</h2>
                    <p class="text-gray-700 mb-6">
                        Nosso serviço não é destinado a menores de 18 anos. Não coletamos conscientemente informações pessoais 
                        de menores de 18 anos. Se você for pai ou responsável e souber que seu filho nos forneceu informações 
                        pessoais, entre em contato conosco.
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">10. Alterações nesta Política</h2>
                    <p class="text-gray-700 mb-6">
                        Podemos atualizar nossa Política de Privacidade periodicamente. Notificaremos você sobre quaisquer 
                        mudanças publicando a nova Política de Privacidade nesta página e atualizando a data de 
                        "última atualização".
                    </p>

                    <h2 class="text-2xl font-bold text-gray-900 mb-4">11. Contato</h2>
                    <p class="text-gray-700 mb-6">
                        Se você tiver alguma dúvida sobre esta Política de Privacidade ou sobre o tratamento de suas 
                        informações pessoais, entre em contato conosco através dos canais disponíveis em nossa plataforma.
                    </p>

                    <div class="bg-green-50 border border-green-200 rounded-xl p-6 mt-8">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-green-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h3 class="text-lg font-semibold text-green-800 mb-2">Compromisso com sua Privacidade</h3>
                                <p class="text-green-700">
                                    No CobraPLus, levamos sua privacidade a sério. Estamos comprometidos em proteger suas 
                                    informações e ser transparentes sobre nossas práticas de dados.
                                </p>
                            </div>
                        </div>
                    </div>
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
                            :href="route('terms.show')"
                            class="px-6 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors font-medium text-center"
                        >
                            <i class="fas fa-file-contract mr-2"></i>
                            Termos de Serviço
                        </Link>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Cookie Banner -->
        <CookieBanner />
    </div>
</template>