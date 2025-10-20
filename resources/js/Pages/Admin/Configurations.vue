<template>
  <DesktopLayout title="Configurações">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <p class="text-gray-600 mt-1">Configure integrações e preferências da empresa</p>
      </div>
      <button @click="saveConfigurations" 
              :disabled="isSaving"
              class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:border-emerald-900 focus:ring ring-emerald-300 disabled:opacity-25 transition ease-in-out duration-150">
        <i class="fas fa-save mr-2"></i>
        {{ isSaving ? 'Salvando...' : 'Salvar Configurações' }}
      </button>
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200 mb-6">
      <nav class="-mb-px flex space-x-2 sm:space-x-8 overflow-x-auto scrollbar-hide">
        <button v-for="tab in filteredTabs" :key="tab.key"
                @click="activeTab = tab.key"
                :class="[
                  'py-3 px-4 sm:px-6 border-b-2 font-medium text-sm whitespace-nowrap flex-shrink-0 transition-all duration-200 rounded-t-lg',
                  activeTab === tab.key 
                    ? 'border-emerald-500 text-emerald-600 bg-emerald-50' 
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 hover:bg-gray-50'
                ]">
          <i :class="tab.icon" class="mr-2 text-xs sm:text-sm"></i>
          <span class="hidden sm:inline">{{ tab.name }}</span>
          <span class="sm:hidden text-xs">{{ tab.name.split(' ')[0] }}</span>
        </button>
      </nav>
    </div>

    <form @submit.prevent="saveConfigurations" class="space-y-6">
      
      <!-- Aba Geral -->
      <div v-show="activeTab === 'general'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 space-y-2 sm:space-y-0">
           <h3 class="text-lg font-semibold text-gray-900">Configurações Gerais</h3>
           <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 self-start sm:self-auto">
             <i class="fas fa-user mr-1"></i>
             Por Tenant
           </span>
         </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Nome da Empresa</label>
            <input v-model="form.company_name" type="text" 
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="Digite o nome da sua empresa">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">CNPJ</label>
            <input v-model="form.company_document" type="text" 
                   @input="formatDocument"
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="00.000.000/0000-00">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Email Principal</label>
            <input v-model="form.company_email" type="email" 
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="contato@suaempresa.com">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Telefone</label>
            <input v-model="form.company_phone" type="text" 
                   @input="formatPhone"
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="(11) 99999-9999">
          </div>
        </div>

        <!-- Ferramentas de Sistema (Apenas Super Admin) -->
        <div v-if="$props.userType === 'super_admin'" class="mt-8 pt-8 border-t border-gray-200">
          <h4 class="text-md font-semibold text-gray-900 mb-4">
            <i class="fas fa-tools text-purple-600 mr-2"></i>
            Ferramentas de Sistema
          </h4>
          <p class="text-sm text-gray-600 mb-4">Ferramentas administrativas para manutenção do sistema</p>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <button 
              @click="clearCache('config')" 
              :disabled="clearingCache.config"
              class="flex items-center justify-center px-4 py-3 bg-blue-50 border border-blue-200 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <i v-if="clearingCache.config" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-cog mr-2"></i>
              <span class="text-sm font-medium">Limpar Config</span>
            </button>

            <button 
              @click="clearCache('cache')" 
              :disabled="clearingCache.cache"
              class="flex items-center justify-center px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-lg hover:bg-green-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <i v-if="clearingCache.cache" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-database mr-2"></i>
              <span class="text-sm font-medium">Limpar Cache</span>
            </button>

            <button 
              @click="clearCache('view')" 
              :disabled="clearingCache.view"
              class="flex items-center justify-center px-4 py-3 bg-purple-50 border border-purple-200 text-purple-700 rounded-lg hover:bg-purple-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <i v-if="clearingCache.view" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-eye mr-2"></i>
              <span class="text-sm font-medium">Limpar Views</span>
            </button>

            <button 
              @click="clearCache('route')" 
              :disabled="clearingCache.route"
              class="flex items-center justify-center px-4 py-3 bg-orange-50 border border-orange-200 text-orange-700 rounded-lg hover:bg-orange-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <i v-if="clearingCache.route" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-route mr-2"></i>
              <span class="text-sm font-medium">Limpar Rotas</span>
            </button>
          </div>

          <div class="mt-4 p-3 bg-amber-50 border border-amber-200 rounded-lg">
            <div class="flex items-start">
              <i class="fas fa-exclamation-triangle text-amber-600 mt-0.5 mr-2"></i>
              <p class="text-xs text-amber-800">
                <strong>Atenção:</strong> Estas ferramentas limpam caches do sistema. Use com cuidado em ambiente de produção.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Aba WhatsApp -->
      <div v-show="activeTab === 'whatsapp'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between mb-6 space-y-3 sm:space-y-0">
          <div class="flex-1">
            <h3 class="text-lg font-semibold text-gray-900">Integração WhatsApp</h3>
            <p class="text-sm text-gray-600 mt-1">Configure a Evolution API para integração com WhatsApp</p>
          </div>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 self-start sm:self-auto">
            <i class="fas fa-globe mr-1"></i>
            Configuração Global
          </span>
        </div>
          
        <div v-if="$props.userType === 'super_admin'" class="flex flex-col sm:flex-row sm:items-center space-y-3 sm:space-y-0 sm:space-x-4 mb-6">
          <button type="button" @click="testWhatsAppConnection" 
                  :disabled="isTesting"
                  class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 w-full sm:w-auto">
            <i class="fas fa-plug mr-2"></i>
            {{ isTesting ? 'Testando...' : 'Testar Conexão' }}
          </button>
          
          <div class="flex items-center">
            <input v-model="form.whatsapp_enabled" type="checkbox" 
                   class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded">
            <label class="ml-2 block text-sm text-gray-900">Habilitar WhatsApp</label>
          </div>
        </div>

        <!-- Mensagem para Super Admin -->
        <div v-if="$props.userType === 'super_admin'" class="bg-amber-50 border border-amber-200 rounded-lg p-4 mb-6">
          <div class="flex items-center">
            <i class="fas fa-crown text-amber-500 mr-3"></i>
            <div>
              <h4 class="text-sm font-medium text-amber-800">Configuração Global do WhatsApp</h4>
              <p class="text-sm text-amber-600 mt-1">Estas configurações são compartilhadas por todos os tenants do sistema. Apenas super administradores podem modificá-las.</p>
            </div>
          </div>
        </div>

        <!-- Mensagem para Tenants -->
        <div v-if="$props.userType !== 'super_admin'" class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
          <div class="flex items-center">
            <i class="fas fa-info-circle text-blue-500 mr-3"></i>
            <div>
              <h4 class="text-sm font-medium text-blue-800">Configurações Globais do WhatsApp</h4>
              <p class="text-sm text-blue-600 mt-1">As configurações da API do WhatsApp são globais e gerenciadas pelo administrador do sistema. Para conectar seu WhatsApp, acesse a opção WhatsApp no menu Administração.</p>
            </div>
          </div>
        </div>

        <div v-if="$props.userType === 'super_admin'" class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">URL da Evolution API</label>
              <input v-model="form.whatsapp_api_url" type="url" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="https://api.evolutionapi.com">
              <p class="text-xs text-gray-500 mt-1">URL base da sua instância Evolution API</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">API Key</label>
              <input v-model="form.whatsapp_api_key" type="password" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="Sua chave de API">
              <p class="text-xs text-gray-500 mt-1">Chave de autenticação da Evolution API</p>
            </div>
          </div>
          
          <!-- Status da Conexão -->
          <div class="bg-gray-50 rounded-lg p-4">
            <h4 class="font-medium text-gray-900 mb-3">Status da Conexão</h4>
            
            <div v-if="whatsappStatus === null" class="flex items-center text-gray-500">
              <i class="fas fa-question-circle mr-2"></i>
              <span class="text-sm">Clique em "Testar Conexão" para verificar</span>
            </div>
            
            <div v-else-if="whatsappStatus === 'testing'" class="flex items-center text-blue-500">
              <i class="fas fa-spinner fa-spin mr-2"></i>
              <span class="text-sm">Testando conexão...</span>
            </div>
            
            <div v-else-if="whatsappStatus === 'success'" class="flex items-center text-green-500">
              <i class="fas fa-check-circle mr-2"></i>
              <span class="text-sm">Conexão estabelecida com sucesso!</span>
            </div>
            
            <div v-else-if="whatsappStatus === 'error'" class="flex items-center text-red-500">
              <i class="fas fa-exclamation-circle mr-2"></i>
              <span class="text-sm">{{ whatsappError || 'Erro na conexão' }}</span>
            </div>

            <div class="mt-4 pt-4 border-t border-gray-200">
              <h5 class="text-sm font-medium text-gray-700 mb-2">Documentação</h5>
              <div class="space-y-2 text-xs text-gray-600">
                <p>• <a href="https://doc.evolution-api.com" target="_blank" class="text-emerald-600 hover:text-emerald-700">Evolution API Docs</a></p>
                <p>• Configure sua instância no painel Evolution</p>
                <p>• Use o webhook para receber mensagens</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Aba Fiscal -->
      <div v-show="activeTab === 'fiscal'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 space-y-2 sm:space-y-0">
          <h3 class="text-lg font-semibold text-gray-900">Configurações Fiscais</h3>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 self-start sm:self-auto">
            <i class="fas fa-user mr-1"></i>
            Por Tenant
          </span>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Regime Tributário</label>
            <select v-model="form.tax_regime" 
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm">
              <option value="simples">Simples Nacional</option>
              <option value="presumido">Lucro Presumido</option>
              <option value="real">Lucro Real</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Taxa de Imposto Padrão (%)</label>
            <input v-model.number="form.default_tax_rate" type="number" min="0" max="100" step="0.01"
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="0.00">
          </div>
        </div>
      </div>

      <!-- Aba Email -->
      <div v-show="activeTab === 'email'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 space-y-2 sm:space-y-0">
          <h3 class="text-lg font-semibold text-gray-900">Configurações de Email</h3>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 self-start sm:self-auto">
            <i class="fas fa-user mr-1"></i>
            Por Tenant
          </span>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Servidor SMTP</label>
            <input v-model="form.smtp_host" type="text" 
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="smtp.gmail.com">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Porta SMTP</label>
            <input v-model.number="form.smtp_port" type="number" 
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="587">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Usuário SMTP</label>
            <input v-model="form.smtp_username" type="text" 
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="seu-email@gmail.com">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Senha SMTP</label>
            <input v-model="form.smtp_password" type="password" 
                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                   placeholder="sua-senha-de-app">
          </div>
        </div>
        
        <div class="mt-4 p-4 bg-blue-50 rounded-lg">
          <div class="flex">
            <i class="fas fa-info-circle text-blue-400 mt-1"></i>
            <div class="ml-3">
              <h4 class="text-sm font-medium text-blue-800">Dica de Configuração</h4>
              <div class="text-sm text-blue-700 mt-1">
                <p>Para Gmail, use uma senha de app específica em vez da sua senha regular.</p>
                <p>Acesse: Conta Google → Segurança → Senhas de app</p>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Botões de Teste de Email -->
        <div class="mt-6 border-t pt-6">
          <h4 class="text-sm font-medium text-gray-900 mb-4">Testar Configurações de Email</h4>
          
          <div class="flex flex-col sm:flex-row gap-4">
            <!-- Teste de Conexão -->
            <button @click="testEmailConnection" 
                    :disabled="testingConnection"
                    class="flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors w-full sm:w-auto">
              <i v-if="testingConnection" class="fas fa-spinner fa-spin mr-2"></i>
              <i v-else class="fas fa-plug mr-2"></i>
              {{ testingConnection ? 'Testando...' : 'Testar Conexão' }}
            </button>
            
            <!-- Envio de Email de Teste -->
            <div class="flex flex-col sm:flex-row gap-2 flex-1">
              <input v-model="testEmail" 
                     type="email" 
                     placeholder="email@exemplo.com"
                     class="flex-1 border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm">
              <button @click="sendTestEmail" 
                      :disabled="sendingTestEmail || !testEmail"
                      class="flex items-center justify-center px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors w-full sm:w-auto">
                <i v-if="sendingTestEmail" class="fas fa-spinner fa-spin mr-2"></i>
                <i v-else class="fas fa-envelope mr-2"></i>
                {{ sendingTestEmail ? 'Enviando...' : 'Enviar Teste' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Aba Mercado Pago -->
      <!-- Aba Mercado Pago -->
      <div v-show="activeTab === 'mercado_pago'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 sm:mb-6 space-y-2 sm:space-y-0">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">Configurações do Mercado Pago</h3>
            <p class="text-sm text-gray-600 mt-1">Configure as credenciais para integração com o Mercado Pago</p>
          </div>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 self-start sm:self-auto">
            <i class="fas fa-user mr-1"></i>
            Por Tenant
          </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Access Token</label>
              <input v-model="form.mercado_pago_access_token" type="password" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="APP_USR-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
              <p class="text-xs text-gray-500 mt-1">Token de acesso do Mercado Pago (privado)</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Public Key</label>
              <input v-model="form.mercado_pago_public_key" type="text" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="APP_USR-xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
              <p class="text-xs text-gray-500 mt-1">Chave pública do Mercado Pago</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Webhook Secret</label>
              <input v-model="form.mercado_pago_webhook_secret" type="password" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="Chave secreta para validação de webhooks">
              <p class="text-xs text-gray-500 mt-1">Chave secreta para validar webhooks (opcional)</p>
            </div>
          </div>
          
          <div class="space-y-4">
            <!-- Configurações de Ambiente -->
            <div class="bg-gray-50 rounded-lg p-4">
              <h4 class="font-medium text-gray-900 mb-3">Configurações de Ambiente</h4>
              
              <div class="space-y-3">
                <div class="flex items-center">
                  <input v-model="form.mercado_pago_enabled" type="checkbox" 
                         class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded">
                  <label class="ml-2 block text-sm text-gray-900">Habilitar Mercado Pago</label>
                </div>
                
                <div class="flex items-center">
                  <input v-model="form.mercado_pago_sandbox" type="checkbox" 
                         class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded">
                  <label class="ml-2 block text-sm text-gray-900">Modo Sandbox (Teste)</label>
                </div>
              </div>
            </div>
            
            <!-- Informações e Documentação -->
            <div class="bg-blue-50 rounded-lg p-4">
              <h4 class="font-medium text-blue-900 mb-3">Como Configurar</h4>
              <div class="space-y-2 text-xs text-blue-700">
                <p>1. Acesse o <a href="https://www.mercadopago.com.br/developers" target="_blank" class="text-blue-600 hover:text-blue-800 underline">Mercado Pago Developers</a></p>
                <p>2. Crie uma aplicação ou use uma existente</p>
                <p>3. Copie as credenciais de produção ou teste</p>
                <p>4. Configure o webhook em: <code class="bg-blue-100 px-1 rounded">/webhook/mercado-pago</code></p>
              </div>
            </div>
            
            <!-- Teste de Conexão -->
            <div class="bg-gray-50 rounded-lg p-4 mb-4">
              <h4 class="font-medium text-gray-900 mb-3">Testar Conexão</h4>
              
              <button @click="testMercadoPagoConnection" 
                      :disabled="testingMercadoPago"
                      class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 disabled:opacity-50 w-full sm:w-auto justify-center sm:justify-start">
                <i v-if="testingMercadoPago" class="fas fa-spinner fa-spin mr-2"></i>
                <i v-else class="fas fa-plug mr-2"></i>
                {{ testingMercadoPago ? 'Testando...' : 'Testar Conexão' }}
              </button>
              
              <!-- Status da Conexão -->
              <div v-if="mercadoPagoStatus === 'success'" class="flex items-center text-green-500 mt-2">
                <i class="fas fa-check-circle mr-2"></i>
                <span class="text-sm">Conexão estabelecida com sucesso!</span>
              </div>
              
              <div v-else-if="mercadoPagoStatus === 'error'" class="flex items-center text-red-500 mt-2">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span class="text-sm">{{ mercadoPagoError || 'Erro na conexão' }}</span>
              </div>
            </div>

            <!-- Status da Configuração -->
            <div class="bg-gray-50 rounded-lg p-4">
              <h4 class="font-medium text-gray-900 mb-3">Status da Configuração</h4>
              
              <div class="space-y-2">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600">Access Token:</span>
                  <span class="text-xs">
                    <i v-if="form.mercado_pago_access_token" class="fas fa-check-circle text-green-500"></i>
                    <i v-else class="fas fa-times-circle text-red-500"></i>
                    {{ form.mercado_pago_access_token ? 'Configurado' : 'Não configurado' }}
                  </span>
                </div>
                
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600">Public Key:</span>
                  <span class="text-xs">
                    <i v-if="form.mercado_pago_public_key" class="fas fa-check-circle text-green-500"></i>
                    <i v-else class="fas fa-times-circle text-red-500"></i>
                    {{ form.mercado_pago_public_key ? 'Configurado' : 'Não configurado' }}
                  </span>
                </div>
                
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600">Ambiente:</span>
                  <span class="text-xs">
                    <span v-if="form.mercado_pago_sandbox" class="inline-flex items-center px-2 py-1 rounded-full bg-yellow-100 text-yellow-800">
                      <i class="fas fa-flask mr-1"></i>
                      Sandbox
                    </span>
                    <span v-else class="inline-flex items-center px-2 py-1 rounded-full bg-green-100 text-green-800">
                      <i class="fas fa-check mr-1"></i>
                      Produção
                    </span>
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Aba Google -->
      <div v-show="activeTab === 'google'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 sm:mb-6 space-y-2 sm:space-y-0">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">Configurações do Google</h3>
            <p class="text-sm text-gray-600 mt-1">Configure o Google reCAPTCHA para proteção contra bots</p>
          </div>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 self-start sm:self-auto">
            <i class="fas fa-crown mr-1"></i>
            Super Admin
          </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Site Key (Chave do Site)</label>
              <input v-model="form.google_recaptcha_site_key" type="text" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI">
              <p class="text-xs text-gray-500 mt-1">Chave pública para uso no frontend</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Secret Key (Chave Secreta)</label>
              <input v-model="form.google_recaptcha_secret_key" type="password" 
                     class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                     placeholder="6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe">
              <p class="text-xs text-gray-500 mt-1">Chave secreta para validação no backend</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Versão do reCAPTCHA</label>
              <select v-model="form.google_recaptcha_version" 
                      class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm">
                <option value="v3">v3 - Invisível (Recomendado)</option>
                <option value="v2">v2 - Checkbox "Não sou um robô"</option>
              </select>
              <p class="text-xs text-gray-500 mt-1">
                <span v-if="form.google_recaptcha_version === 'v3'">Validação invisível baseada em score de comportamento</span>
                <span v-else>Usuário precisa clicar no checkbox para verificação</span>
              </p>
            </div>
            
            <div class="flex items-center">
              <input v-model="form.google_recaptcha_enabled" type="checkbox" 
                     class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded">
              <label class="ml-2 block text-sm text-gray-900">Habilitar reCAPTCHA</label>
            </div>
          </div>
          
          <div class="space-y-4">
            <!-- Informações e Documentação -->
            <div class="bg-blue-50 rounded-lg p-4">
              <h4 class="font-medium text-blue-900 mb-3">Como Configurar</h4>
              <div class="space-y-2 text-xs text-blue-700">
                <p>1. Acesse o <a href="https://www.google.com/recaptcha/admin" target="_blank" class="text-blue-600 hover:text-blue-800 underline">Google reCAPTCHA Admin</a></p>
                <p>2. Crie um novo site e selecione "reCAPTCHA v2" ou "reCAPTCHA v3"</p>
                <p>3. Adicione seus domínios (localhost para desenvolvimento)</p>
                <p>4. Copie as chaves Site Key e Secret Key</p>
                <p>5. Cole as chaves nos campos acima, selecione a versão e habilite</p>
              </div>
            </div>
            
            <!-- Status da Configuração -->
            <div class="bg-gray-50 rounded-lg p-4">
              <h4 class="font-medium text-gray-900 mb-3">Status da Configuração</h4>
              
              <div class="space-y-2">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600">Site Key:</span>
                  <span class="text-xs">
                    <i v-if="form.google_recaptcha_site_key" class="fas fa-check-circle text-green-500"></i>
                    <i v-else class="fas fa-times-circle text-red-500"></i>
                    {{ form.google_recaptcha_site_key ? 'Configurado' : 'Não configurado' }}
                  </span>
                </div>
                
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600">Secret Key:</span>
                  <span class="text-xs">
                    <i v-if="form.google_recaptcha_secret_key" class="fas fa-check-circle text-green-500"></i>
                    <i v-else class="fas fa-times-circle text-red-500"></i>
                    {{ form.google_recaptcha_secret_key ? 'Configurado' : 'Não configurado' }}
                  </span>
                </div>
                
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600">Status:</span>
                  <span class="text-xs">
                    <span v-if="form.google_recaptcha_enabled" class="inline-flex items-center px-2 py-1 rounded-full bg-green-100 text-green-800">
                      <i class="fas fa-check mr-1"></i>
                      Ativo
                    </span>
                    <span v-else class="inline-flex items-center px-2 py-1 rounded-full bg-gray-100 text-gray-800">
                      <i class="fas fa-times mr-1"></i>
                      Inativo
                    </span>
                  </span>
                </div>
              </div>
            </div>

            <!-- Informação de Segurança -->
            <div class="bg-amber-50 rounded-lg p-4">
              <h4 class="font-medium text-amber-900 mb-3">Proteção Aplicada</h4>
              <div class="space-y-2 text-xs text-amber-700">
                <p>• Login de usuários</p>
                <p>• Registro de novos usuários</p>
                <p v-if="form.google_recaptcha_version === 'v3'">• Validação automática v3 (invisível)</p>
                <p v-else>• Validação com checkbox v2 (visível)</p>
                <p v-if="form.google_recaptcha_version === 'v3'">• Score de confiança baseado em comportamento</p>
                <p v-else>• Verificação manual pelo usuário</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Aba SEO & Aplicação -->
      <div v-show="activeTab === 'seo'" class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 sm:mb-6 space-y-2 sm:space-y-0">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">Configurações de SEO & Aplicação</h3>
            <p class="text-sm text-gray-600 mt-1">Configure o nome, meta tags e branding da aplicação</p>
          </div>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 self-start sm:self-auto">
            <i class="fas fa-crown mr-1"></i>
            Super Admin
          </span>
        </div>

        <!-- Mensagem para Tenants -->
        <div v-if="$props.userType !== 'super_admin'" class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
          <div class="flex items-center">
            <i class="fas fa-info-circle text-blue-500 mr-3"></i>
            <div>
              <h4 class="text-sm font-medium text-blue-800">Configurações Globais do Sistema</h4>
              <p class="text-sm text-blue-600 mt-1">As configurações de SEO e branding são globais e gerenciadas pelo administrador do sistema. Essas configurações são aplicadas automaticamente em toda a aplicação.</p>
            </div>
          </div>
        </div>

        <!-- Formulário (apenas para Super Admin) -->
        <div v-if="$props.userType === 'super_admin'" class="space-y-6">
          <!-- Informações Básicas -->
          <div>
            <h4 class="text-md font-medium text-gray-900 mb-4 pb-2 border-b border-gray-200">
              <i class="fas fa-info-circle mr-2 text-emerald-600"></i>
              Informações Básicas
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nome da Aplicação</label>
                <input v-model="form.seo_app_name" type="text" 
                       class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                       placeholder="Nome do Sistema" maxlength="60">
                <p class="text-xs text-gray-500 mt-1">Máximo 60 caracteres</p>
              </div>
              
              <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Descrição (Meta Description)</label>
                <textarea v-model="form.seo_description" rows="3"
                          class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                          placeholder="Descrição breve da aplicação para mecanismos de busca" maxlength="160"></textarea>
                <p class="text-xs text-gray-500 mt-1">Máximo 160 caracteres - {{ form.seo_description?.length || 0 }}/160</p>
              </div>
              
              <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Palavras-chave (Keywords)</label>
                <input v-model="keywordsInput" @keydown.enter.prevent="addKeyword" type="text" 
                       class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                       placeholder="Digite uma palavra-chave e pressione Enter">
                <div class="flex flex-wrap gap-2 mt-2">
                  <span v-for="(keyword, index) in form.seo_keywords" :key="index"
                        class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-emerald-100 text-emerald-800">
                    {{ keyword }}
                    <button @click="removeKeyword(index)" type="button" class="ml-2 text-emerald-600 hover:text-emerald-800">
                      <i class="fas fa-times"></i>
                    </button>
                  </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Máximo 10 palavras-chave</p>
              </div>
            </div>
          </div>

          <!-- Open Graph -->
          <div>
            <h4 class="text-md font-medium text-gray-900 mb-4 pb-2 border-b border-gray-200">
              <i class="fab fa-facebook mr-2 text-blue-600"></i>
              Open Graph (Facebook, LinkedIn, etc)
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Título</label>
                <input v-model="form.seo_og_title" type="text" 
                       class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                       placeholder="Título para compartilhamento" maxlength="70">
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Descrição</label>
                <input v-model="form.seo_og_description" type="text" 
                       class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                       placeholder="Descrição para compartilhamento" maxlength="200">
              </div>
              
              <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Imagem (1200x630px recomendado)</label>
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                  <input type="file" ref="ogImageInput" @change="uploadImage($event, 'og')" accept="image/*" class="hidden">
                  <button @click="$refs.ogImageInput.click()" type="button"
                          class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 w-full sm:w-auto">
                    <i class="fas fa-upload mr-2"></i>Fazer Upload
                  </button>
                  <img v-if="form.seo_og_image" :src="getImageUrl(form.seo_og_image)" class="h-16 rounded border">
                </div>
              </div>
            </div>
          </div>

          <!-- Twitter Card -->
          <div>
            <h4 class="text-md font-medium text-gray-900 mb-4 pb-2 border-b border-gray-200">
              <i class="fab fa-twitter mr-2 text-sky-500"></i>
              Twitter Card
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Card</label>
                <select v-model="form.seo_twitter_card" 
                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm">
                  <option value="summary">Summary</option>
                  <option value="summary_large_image">Summary Large Image</option>
                </select>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Título</label>
                <input v-model="form.seo_twitter_title" type="text" 
                       class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                       placeholder="Título para Twitter" maxlength="70">
              </div>
              
              <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Descrição</label>
                <input v-model="form.seo_twitter_description" type="text" 
                       class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm"
                       placeholder="Descrição para Twitter" maxlength="200">
              </div>
              
              <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Imagem</label>
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                  <input type="file" ref="twitterImageInput" @change="uploadImage($event, 'twitter')" accept="image/*" class="hidden">
                  <button @click="$refs.twitterImageInput.click()" type="button"
                          class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 w-full sm:w-auto">
                    <i class="fas fa-upload mr-2"></i>Fazer Upload
                  </button>
                  <img v-if="form.seo_twitter_image" :src="getImageUrl(form.seo_twitter_image)" class="h-16 rounded border">
                </div>
              </div>
            </div>
          </div>

          <!-- Branding -->
          <div>
            <h4 class="text-md font-medium text-gray-900 mb-4 pb-2 border-b border-gray-200">
              <i class="fas fa-palette mr-2 text-purple-600"></i>
              Branding
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Favicon (32x32px)</label>
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                  <input type="file" ref="faviconInput" @change="uploadImage($event, 'favicon')" accept="image/*" class="hidden">
                  <button @click="$refs.faviconInput.click()" type="button"
                          class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 w-full sm:w-auto">
                    <i class="fas fa-upload mr-2"></i>Fazer Upload
                  </button>
                  <img v-if="form.seo_favicon_path" :src="getImageUrl(form.seo_favicon_path)" class="h-8 w-8 rounded border">
                </div>
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Logo</label>
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                  <input type="file" ref="logoInput" @change="uploadImage($event, 'logo')" accept="image/*" class="hidden">
                  <button @click="$refs.logoInput.click()" type="button"
                          class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 w-full sm:w-auto">
                    <i class="fas fa-upload mr-2"></i>Fazer Upload
                  </button>
                  <img v-if="form.seo_logo_path" :src="getImageUrl(form.seo_logo_path)" class="h-16 rounded border">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Preview (apenas para Super Admin) -->
        <div v-if="$props.userType === 'super_admin'" class="mt-6 bg-gray-50 rounded-lg p-4">
          <h4 class="font-medium text-gray-900 mb-3">Preview das Configurações</h4>
          <div class="space-y-2 text-sm text-gray-600">
            <p><strong>Nome:</strong> {{ form.seo_app_name || 'Não definido' }}</p>
            <p><strong>Descrição:</strong> {{ form.seo_description || 'Não definida' }}</p>
            <p><strong>Keywords:</strong> {{ form.seo_keywords?.length || 0 }} palavra(s)-chave</p>
          </div>
        </div>
      </div>
    </form>

    <!-- Toast Notification -->
    <div v-show="showToastNotification" 
         class="fixed top-4 right-4 z-50 transform transition-all duration-300 ease-in-out"
         :class="showToastNotification ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'">
      <div class="bg-white border border-gray-200 rounded-lg shadow-lg p-4 max-w-sm">
        <div class="flex items-center">
          <div class="flex-shrink-0">
            <i class="fas fa-check-circle text-green-500" v-if="toastType === 'success'"></i>
            <i class="fas fa-exclamation-circle text-red-500" v-if="toastType === 'error'"></i>
          </div>
          <div class="ml-3">
            <p class="text-sm font-medium text-gray-900">{{ toastMessage }}</p>
          </div>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';

// Props
const props = defineProps({
  configurations: {
    type: Object,
    default: () => ({})
  },
  userType: {
    type: String,
    default: 'tenant'
  }
});

// Composables
const page = usePage();

// Reactive refs
const activeTab = ref('general');
const isSaving = ref(false);
const isTesting = ref(false);
const whatsappStatus = ref(null);
const whatsappError = ref('');
const showToastNotification = ref(false);
const toastMessage = ref('');
const toastType = ref('success');

// Email testing variables
const testingConnection = ref(false);
const sendingTestEmail = ref(false);
const testEmail = ref('');

// Mercado Pago testing variables
const testingMercadoPago = ref(false);
const mercadoPagoStatus = ref(null);
const mercadoPagoError = ref('');

// SEO Keywords
const keywordsInput = ref('');

// Cache clearing state
const clearingCache = reactive({
  config: false,
  cache: false,
  view: false,
  route: false
});

const tabs = [
  { key: 'general', name: 'Geral', icon: 'fas fa-building' },
  { key: 'whatsapp', name: 'WhatsApp', icon: 'fab fa-whatsapp' },
  { key: 'fiscal', name: 'Fiscal', icon: 'fas fa-calculator' },
  { key: 'email', name: 'Email', icon: 'fas fa-envelope' },
  { key: 'mercado_pago', name: 'Mercado Pago', icon: 'fas fa-credit-card' },
  { key: 'google', name: 'Google', icon: 'fab fa-google', superAdminOnly: true },
  { key: 'seo', name: 'SEO & Aplicação', icon: 'fas fa-globe', superAdminOnly: true },
];

// Computed para filtrar tabs baseado no tipo de usuário
const filteredTabs = computed(() => {
  return tabs.filter(tab => !tab.superAdminOnly || props.userType === 'super_admin');
});

// Form data
const form = reactive({
  company_name: '',
  company_document: '',
  company_email: '',
  company_phone: '',
  whatsapp_api_url: '',
  whatsapp_api_key: '',
  // Google reCAPTCHA fields
  google_recaptcha_site_key: '',
  google_recaptcha_secret_key: '',
  google_recaptcha_enabled: false,
  whatsapp_enabled: false,
  tax_regime: 'simples',
  default_tax_rate: 0,
  smtp_host: '',
  smtp_port: 587,
  smtp_username: '',
  smtp_password: '',
  // Mercado Pago configurations
  mercado_pago_access_token: '',
  mercado_pago_public_key: '',
  mercado_pago_enabled: false,
  mercado_pago_sandbox: true,
  mercado_pago_webhook_secret: '',
  // Google reCAPTCHA fields
  google_recaptcha_site_key: '',
  google_recaptcha_secret_key: '',
  google_recaptcha_enabled: false,
  // SEO fields
  seo_app_name: '',
  seo_description: '',
  seo_keywords: [],
  seo_og_title: '',
  seo_og_description: '',
  seo_og_image: '',
  seo_twitter_card: 'summary',
  seo_twitter_title: '',
  seo_twitter_description: '',
  seo_twitter_image: '',
  seo_favicon_path: '',
  seo_logo_path: '',
});

// Methods
const showToast = (message, type = 'success') => {
  toastMessage.value = message;
  toastType.value = type;
  showToastNotification.value = true;
  
  setTimeout(() => {
    showToastNotification.value = false;
  }, 4000);
};

const loadConfigurations = () => {
  const configs = props.configurations || {};
  
  Object.keys(configs).forEach(group => {
    configs[group]?.forEach(config => {
      if (form.hasOwnProperty(config.key)) {
        form[config.key] = config.value;
      }
    });
  });
};

const saveConfigurations = () => {
  isSaving.value = true;
  
  // Converter form para formato config_
  const configData = {};
  Object.keys(form).forEach(key => {
    configData[`config_${key}`] = form[key];
  });
  
  router.put('/admin/configurations', configData, {
    onSuccess: () => {
      isSaving.value = false;
    },
    onError: (errors) => {
      isSaving.value = false;
      showToast('Erro ao salvar configurações', 'error');
    }
  });
};

const testWhatsAppConnection = async () => {
  if (!form.whatsapp_api_url || !form.whatsapp_api_key) {
    showToast('Preencha todos os campos do WhatsApp antes de testar', 'error');
    return;
  }
  
  isTesting.value = true;
  whatsappStatus.value = 'testing';
  
  try {
    const response = await fetch('/admin/whatsapp/test', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': page.props.csrf_token || document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      body: JSON.stringify({
        api_url: form.whatsapp_api_url,
        api_key: form.whatsapp_api_key,
      })
    });
    
    const result = await response.json();
    
    if (result.success) {
      whatsappStatus.value = 'success';
      showToast(result.message, 'success');
    } else {
      whatsappStatus.value = 'error';
      whatsappError.value = result.message;
      showToast(result.message, 'error');
    }
  } catch (error) {
    whatsappStatus.value = 'error';
    whatsappError.value = 'Erro de conexão';
    showToast('Erro ao testar conexão', 'error');
  } finally {
    isTesting.value = false;
  }
};

const formatDocument = () => {
  let value = form.company_document.replace(/\D/g, '');
  
  if (value.length <= 11) {
    // CPF: XXX.XXX.XXX-XX
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
  } else {
    // CNPJ: XX.XXX.XXX/XXXX-XX
    value = value.replace(/(\d{2})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1/$2');
    value = value.replace(/(\d{4})(\d{1,2})$/, '$1-$2');
  }
  
  form.company_document = value;
};

const formatPhone = () => {
  let value = form.company_phone.replace(/\D/g, '');
  
  if (value.length <= 11) {
    value = value.replace(/(\d{2})(\d)/, '($1) $2');
    value = value.replace(/(\d{4,5})(\d{4})$/, '$1-$2');
  }
  
  form.company_phone = value;
};

// Email testing methods
const testEmailConnection = async () => {
  testingConnection.value = true;
  
  try {
    const response = await fetch('/admin/email/test-connection', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': page.props.csrf_token
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      showToast(result.message, 'success');
    } else {
      showToast(result.message, 'error');
    }
  } catch (error) {
    showToast('Erro ao testar conexão de email', 'error');
  } finally {
    testingConnection.value = false;
  }
};

const sendTestEmail = async () => {
  if (!testEmail.value) {
    showToast('Por favor, insira um email para teste', 'error');
    return;
  }
  
  sendingTestEmail.value = true;
  
  try {
    const response = await fetch('/admin/email/send-test', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': page.props.csrf_token
      },
      body: JSON.stringify({
        test_email: testEmail.value
      })
    });
    
    const result = await response.json();
    
    if (result.success) {
      showToast(result.message, 'success');
      testEmail.value = ''; // Limpar campo após sucesso
    } else {
      showToast(result.message, 'error');
    }
  } catch (error) {
    showToast('Erro ao enviar email de teste', 'error');
  } finally {
    sendingTestEmail.value = false;
  }
};

// Mercado Pago testing method
const testMercadoPagoConnection = async () => {
  if (!form.mercado_pago_access_token) {
    showToast('Preencha o Access Token do Mercado Pago antes de testar', 'error');
    return;
  }
  
  testingMercadoPago.value = true;
  mercadoPagoStatus.value = null;
  
  try {
    const response = await fetch('/admin/mercado-pago/test', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': page.props.csrf_token || document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      body: JSON.stringify({
        access_token: form.mercado_pago_access_token,
        sandbox: form.mercado_pago_sandbox
      })
    });
    
    const result = await response.json();
    
    if (result.success) {
      mercadoPagoStatus.value = 'success';
      showToast(result.message, 'success');
    } else {
      mercadoPagoStatus.value = 'error';
      mercadoPagoError.value = result.message;
      showToast(result.message, 'error');
    }
  } catch (error) {
    mercadoPagoStatus.value = 'error';
    mercadoPagoError.value = 'Erro de conexão';
    showToast('Erro ao testar conexão com Mercado Pago', 'error');
  } finally {
    testingMercadoPago.value = false;
  }
};

// SEO Keywords methods
const addKeyword = () => {
  const keyword = keywordsInput.value.trim();
  if (keyword && form.seo_keywords.length < 10 && !form.seo_keywords.includes(keyword)) {
    form.seo_keywords.push(keyword);
    keywordsInput.value = '';
  } else if (form.seo_keywords.length >= 10) {
    showToast('Máximo de 10 palavras-chave atingido', 'error');
  }
};

const removeKeyword = (index) => {
  form.seo_keywords.splice(index, 1);
};

// Upload de imagens
const uploadImage = async (event, type) => {
  const file = event.target.files[0];
  if (!file) return;
  
  // Validação de tamanho (2MB)
  if (file.size > 2 * 1024 * 1024) {
    showToast('Arquivo muito grande. Máximo 2MB permitido.', 'error');
    return;
  }
  
  const formData = new FormData();
  formData.append('file', file);
  formData.append('type', type);
  
  try {
    const response = await fetch('/admin/configurations/upload-global', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': page.props.csrf_token || document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      body: formData
    });
    
    const result = await response.json();
    
    if (result.success) {
      // Atualizar o campo correspondente com o path retornado
      if (type === 'favicon') {
        form.seo_favicon_path = result.path;
      } else if (type === 'logo') {
        form.seo_logo_path = result.path;
      } else if (type === 'og') {
        form.seo_og_image = result.path;
      } else if (type === 'twitter') {
        form.seo_twitter_image = result.path;
      }
      
      showToast(result.message, 'success');
    } else {
      showToast(result.message, 'error');
    }
  } catch (error) {
    showToast('Erro ao fazer upload da imagem', 'error');
  }
};

// Função para gerar URL de imagem
const getImageUrl = (path) => {
  if (!path) return '';
  if (path.startsWith('http')) return path;
  return `/storage/${path}`;
};

// Cache clearing method
const clearCache = async (type) => {
  if (!confirm(`Tem certeza que deseja limpar o cache de ${type}?`)) {
    return;
  }
  
  clearingCache[type] = true;
  
  try {
    const response = await fetch(`/admin/cache/clear/${type}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': page.props.csrf_token || document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      }
    });
    
    const result = await response.json();
    
    if (result.success) {
      showToast(result.message, 'success');
    } else {
      showToast(result.message || 'Erro ao limpar cache', 'error');
    }
  } catch (error) {
    showToast('Erro ao limpar cache', 'error');
  } finally {
    clearingCache[type] = false;
  }
};

// Lifecycle
onMounted(() => {
  loadConfigurations();
});
</script>