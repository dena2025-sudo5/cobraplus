<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="fixed top-0 left-0 right-0 bg-white shadow-sm z-50 h-18">
      <div class="max-w-7xl mx-auto px-6 h-full flex items-center justify-between">
        <div class="flex items-center">
          <i class="fas fa-bolt text-green-600 text-2xl mr-2"></i>
          <span class="text-xl font-bold text-gray-900">CobraPlus</span>
        </div>
        <h1 class="text-xl font-semibold text-gray-900">Checkout Seguro</h1>
        <div class="w-32">
          <button @click="$inertia.visit('/admin/my-plan')" class="text-gray-500 hover:text-gray-700 text-sm">
            ← Voltar
          </button>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="pt-24 pb-12">
      <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
          <!-- Left Column - Order Summary -->
          <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-sm p-6">
              <h2 class="text-2xl font-bold text-gray-900 mb-2">{{ props.plan.name }}</h2>
              <div class="text-3xl font-bold text-green-600 mb-6">
                {{ formattedPrice }}<span class="text-lg text-gray-500">/mês</span>
              </div>
              <div class="space-y-4 mb-6">
                <div class="flex items-center">
                  <i class="fas fa-check-circle text-green-600 mr-3"></i>
                  <span class="text-gray-700">Dashboard intuitivo</span>
                </div>
                <div class="flex items-center">
                  <i class="fas fa-check-circle text-green-600 mr-3"></i>
                  <span class="text-gray-700">Gestão de clientes</span>
                </div>
                <div class="flex items-center">
                  <i class="fas fa-check-circle text-green-600 mr-3"></i>
                  <span class="text-gray-700">Controle de produtos</span>
                </div>
                <div class="flex items-center">
                  <i class="fas fa-check-circle text-green-600 mr-3"></i>
                  <span class="text-gray-700">Relatórios avançados</span>
                </div>
                <div class="flex items-center">
                  <i class="fas fa-check-circle text-green-600 mr-3"></i>
                  <span class="text-gray-700">Suporte prioritário</span>
                </div>
              </div>
              <div class="border-t pt-4">
                <div class="flex justify-between items-center">
                  <span class="text-xl font-bold text-gray-900">Total</span>
                  <span class="text-xl font-bold text-green-600">{{ formattedPrice }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Column - Payment -->
          <div class="lg:col-span-3">
            <h2 class="text-xl font-semibold text-gray-900 mb-6">Escolha sua forma de pagamento</h2>
            
            <!-- Payment Tabs -->
            <div class="flex mb-6">
              <button
                @click="activeTab = 'card'"
                :class="{ 'bg-green-600 text-white': activeTab === 'card', 'bg-white text-green-600 border border-green-600': activeTab !== 'card' }"
                class="flex-1 py-3 px-6 rounded-l-lg font-medium transition-all cursor-pointer rounded-button whitespace-nowrap relative"
              >
                <i class="fas fa-credit-card mr-2"></i>
                Cartão de Crédito
              </button>
              <button
                @click="activeTab = 'pix'"
                :class="{ 'bg-green-600 text-white': activeTab === 'pix', 'bg-white text-green-600 border border-green-600': activeTab !== 'pix' }"
                class="flex-1 py-3 px-6 rounded-r-lg font-medium transition-all cursor-pointer rounded-button whitespace-nowrap relative"
              >
                <i class="fas fa-qrcode mr-2"></i>
                PIX
                <!-- Enhanced PIX Indicator with animation -->
                <span v-if="pixData" class="ml-1 text-xs bg-green-500 text-white px-2 py-1 rounded-full animate-pulse">
                  <i class="fas fa-check mr-1"></i>Ativo
                </span>
                <!-- Loading indicator when checking existing PIX -->
                <span v-else-if="isCheckingExistingPix" class="ml-1 text-xs">
                  <i class="fas fa-spinner fa-spin"></i>
                </span>
              </button>
            </div>

            <!-- Toast Notifications -->
            <div v-if="toastMessage" class="mb-6">
              <div 
                :class="{
                  'bg-red-50 border-red-200': toastMessage.type === 'error',
                  'bg-green-50 border-green-200': toastMessage.type === 'success',
                  'bg-yellow-50 border-yellow-200': toastMessage.type === 'warning',
                  'bg-blue-50 border-blue-200': toastMessage.type === 'info'
                }"
                class="border rounded-lg p-4 transition-all duration-300 animate-fade-in"
              >
                <div class="flex items-center justify-between">
                  <div class="flex items-center">
                    <i 
                      :class="{
                        'fas fa-exclamation-triangle text-red-500': toastMessage.type === 'error',
                        'fas fa-check-circle text-green-500': toastMessage.type === 'success',
                        'fas fa-exclamation-circle text-yellow-500': toastMessage.type === 'warning',
                        'fas fa-info-circle text-blue-500': toastMessage.type === 'info'
                      }"
                      class="mr-2"
                    ></i>
                    <span 
                      :class="{
                        'text-red-700': toastMessage.type === 'error',
                        'text-green-700': toastMessage.type === 'success', 
                        'text-yellow-700': toastMessage.type === 'warning',
                        'text-blue-700': toastMessage.type === 'info'
                      }"
                      class="font-medium"
                    >{{ toastMessage.message }}</span>
                  </div>
                  <button @click="toastMessage = null" class="ml-4 text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Fallback Error Message -->
            <div v-if="errorMessage && !toastMessage" class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
              <div class="flex items-center">
                <svg class="w-5 h-5 text-red-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span class="text-red-700 font-medium">{{ errorMessage }}</span>
              </div>
            </div>
            
            <!-- Card Payment Form -->
            <div v-if="activeTab === 'card'" class="bg-white rounded-xl shadow-sm p-6">
              <form id="form-checkout" class="space-y-6">
                <!-- Card Number -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Número do cartão</label>
                  <div class="relative">
                    <div id="form-checkout__cardNumber" class="mp-form-control w-full h-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent"></div>
                    <i class="fas fa-credit-card absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                  </div>
                </div>
                
                <!-- Cardholder Name -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Nome do titular</label>
                  <input 
                    type="text" 
                    id="cardholderName" 
                    v-model="formData.cardholderName"
                    :class="getFieldClasses('cardholderName')"
                    :placeholder="props.user?.name || 'João Silva'"
                    @input="onNameInput"
                    required
                  />
                  <div v-if="validationErrors.cardholderName" class="mt-1 text-sm text-red-600 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    {{ validationErrors.cardholderName }}
                  </div>
                </div>
                
                <!-- Expiry and CVV -->
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Validade</label>
                    <div id="form-checkout__expirationDate" class="mp-form-control w-full h-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent"></div>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">CVV</label>
                    <div class="relative">
                      <div id="form-checkout__securityCode" class="mp-form-control w-full h-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent"></div>
                      <i class="fas fa-lock absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                    </div>
                  </div>
                </div>
                
                <!-- Installments and Issuer -->
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Parcelas</label>
                    <select id="form-checkout__installments" v-model="formData.installments" class="w-full h-12 px-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent text-sm" required>
                      <option value="">Selecione</option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Banco</label>
                    <select id="form-checkout__issuer" v-model="formData.issuer" class="w-full h-12 px-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent text-sm">
                      <option value="">Emissor</option>
                    </select>
                  </div>
                </div>
                
                <!-- Email -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">E-mail</label>
                  <input 
                    type="email" 
                    id="cardholderEmail" 
                    v-model="formData.email"
                    :class="getFieldClasses('email')"
                    :placeholder="props.user?.email || 'seu@email.com'"
                    @input="onEmailInput"
                    required
                  />
                  <div v-if="validationErrors.email" class="mt-1 text-sm text-red-600 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    {{ validationErrors.email }}
                  </div>
                </div>
                
                <!-- Document -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Documento</label>
                    <select id="form-checkout__identificationType" v-model="formData.identificationType" class="w-full h-12 px-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent text-sm" required>
                      <option value="">Tipo</option>
                    </select>
                  </div>
                  <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Número</label>
                    <!-- Input oculto para MercadoPago - apenas números -->
                    <input 
                      type="hidden" 
                      id="form-checkout__identificationNumber" 
                      :value="cleanIdentificationNumber"
                    />
                    <!-- Input visual para o usuário - com formatação -->
                    <input 
                      type="text" 
                      v-model="formData.identificationNumber"
                      :class="getFieldClasses('identificationNumber')"
                      :placeholder="formData.identificationType === 'CPF' ? '000.000.000-00' : '00.000.000/0000-00'"
                      @input="formatIdentificationNumber"
                      required
                    />
                    <div v-if="validationErrors.identificationNumber" class="mt-1 text-sm text-red-600 flex items-center">
                      <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                      </svg>
                      {{ validationErrors.identificationNumber }}
                    </div>
                  </div>
                </div>
                
                <!-- Submit Button -->
                <button 
                  type="submit" 
                  :disabled="isProcessing || !isCardFormValid"
                  class="w-full h-14 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 hover:scale-105 transition-all disabled:opacity-50 cursor-pointer rounded-button whitespace-nowrap"
                >
                  <i v-if="isProcessing" class="fas fa-spinner fa-spin mr-2"></i>
                  <i v-else class="fas fa-credit-card mr-2"></i>
                  {{ isProcessing ? 'Processando...' : 'Pagar com Cartão' }}
                </button>
              </form>
            </div>
            
            <!-- PIX Payment -->
            <div v-if="activeTab === 'pix'" class="bg-white rounded-xl shadow-sm p-6">
              <!-- Loading existing PIX -->
              <div v-if="isCheckingExistingPix && !pixData" class="text-center py-8">
                <div class="inline-block">
                  <i class="fas fa-spinner fa-spin text-3xl text-green-600 mb-4"></i>
                  <p class="text-gray-600">Verificando PIX existente...</p>
                </div>
              </div>
              
              <!-- PIX Form (se não tem QR gerado) -->
              <div v-else-if="!pixData" class="space-y-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Dados para o PIX</h3>
                
                <!-- Nome -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Nome completo</label>
                  <input 
                    ref="pixNameInput"
                    type="text" 
                    v-model="formData.cardholderName"
                    :class="getFieldClasses('cardholderName')"
                    :placeholder="props.user?.name || 'Seu nome completo'"
                    @input="onNameInput"
                    required
                  />
                  <div v-if="validationErrors.cardholderName" class="mt-1 text-sm text-red-600 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    {{ validationErrors.cardholderName }}
                  </div>
                </div>
                
                <!-- Email -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">E-mail</label>
                  <input 
                    type="email" 
                    v-model="formData.email"
                    :class="getFieldClasses('email')"
                    :placeholder="props.user?.email || 'seu@email.com'"
                    @input="onEmailInput"
                    required
                  />
                  <div v-if="validationErrors.email" class="mt-1 text-sm text-red-600 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    {{ validationErrors.email }}
                  </div>
                </div>
                
                <!-- Document -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Documento</label>
                    <select v-model="formData.identificationType" class="w-full h-12 px-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-600 focus:border-transparent text-sm" required>
                      <option value="CPF">CPF</option>
                      <option value="CNPJ">CNPJ</option>
                    </select>
                  </div>
                  <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Número</label>
                    <input 
                      type="text" 
                      v-model="formData.identificationNumber"
                      :class="getFieldClasses('identificationNumber')"
                      :placeholder="formData.identificationType === 'CPF' ? 'Digite seu CPF' : 'Digite seu CNPJ'"
                      @input="formatIdentificationNumber"
                      required
                    />
                    <div v-if="validationErrors.identificationNumber" class="mt-1 text-sm text-red-600 flex items-center">
                      <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                      </svg>
                      {{ validationErrors.identificationNumber }}
                    </div>
                  </div>
                </div>
                
                <!-- Submit Button -->
                <button 
                  @click="processPixPayment"
                  :disabled="isProcessing || !isPixFormValid"
                  class="w-full h-14 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 hover:scale-105 transition-all disabled:opacity-50 cursor-pointer rounded-button whitespace-nowrap"
                >
                  <i v-if="isProcessing" class="fas fa-spinner fa-spin mr-2"></i>
                  <i v-else class="fas fa-qrcode mr-2"></i>
                  {{ isProcessing ? 'Gerando PIX...' : 'Gerar PIX' }}
                </button>
              </div>

              <!-- PIX QR Code (após geração) -->
              <div v-else class="text-center space-y-6">
                <!-- Enhanced Status Banner -->
                <div 
                  :class="{
                    'bg-green-50 border-green-200': countdownStatus === 'safe',
                    'bg-yellow-50 border-yellow-200': countdownStatus === 'warning',
                    'bg-red-50 border-red-200': countdownStatus === 'danger',
                    'bg-gray-50 border-gray-200': countdownStatus === 'expired'
                  }"
                  class="border rounded-xl p-4 mb-6 transition-all duration-500"
                  role="banner"
                  aria-live="polite"
                >
                  <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                      <div 
                        :class="{
                          'text-green-500': countdownStatus === 'safe',
                          'text-yellow-500': countdownStatus === 'warning',
                          'text-red-500 animate-pulse': countdownStatus === 'danger',
                          'text-gray-400': countdownStatus === 'expired'
                        }"
                        class="text-2xl transition-all duration-300"
                      >
                        <i v-if="countdownStatus === 'safe'" class="fas fa-check-circle"></i>
                        <i v-else-if="countdownStatus === 'warning'" class="fas fa-clock"></i>
                        <i v-else-if="countdownStatus === 'danger'" class="fas fa-exclamation-triangle"></i>
                        <i v-else class="fas fa-times-circle"></i>
                      </div>
                      <div class="text-left">
                        <h3 
                          :class="{
                            'text-green-900': countdownStatus === 'safe',
                            'text-yellow-900': countdownStatus === 'warning',
                            'text-red-900': countdownStatus === 'danger',
                            'text-gray-600': countdownStatus === 'expired'
                          }"
                          class="text-lg font-semibold"
                        >
                          {{ countdownStatus === 'expired' ? 'PIX Expirado' : 'PIX Ativo' }}
                        </h3>
                        <p 
                          :class="{
                            'text-green-700': countdownStatus === 'safe',
                            'text-yellow-700': countdownStatus === 'warning',
                            'text-red-700': countdownStatus === 'danger',
                            'text-gray-500': countdownStatus === 'expired'
                          }"
                          class="text-sm"
                        >
                          {{ countdownStatus === 'expired' ? 'Gere um novo PIX para continuar' : `Expira em ${timeRemaining}` }}
                        </p>
                      </div>
                    </div>
                    
                    <!-- Circular Progress Ring -->
                    <div v-if="countdownStatus !== 'expired'" class="relative w-16 h-16">
                      <svg class="w-16 h-16 transform -rotate-90" viewBox="0 0 64 64">
                        <circle
                          cx="32"
                          cy="32"
                          r="28"
                          stroke="currentColor"
                          :class="{
                            'text-green-200': countdownStatus === 'safe',
                            'text-yellow-200': countdownStatus === 'warning',
                            'text-red-200': countdownStatus === 'danger'
                          }"
                          stroke-width="4"
                          fill="none"
                        />
                        <circle
                          cx="32"
                          cy="32"
                          r="28"
                          stroke="currentColor"
                          :class="{
                            'text-green-500': countdownStatus === 'safe',
                            'text-yellow-500': countdownStatus === 'warning',
                            'text-red-500': countdownStatus === 'danger'
                          }"
                          stroke-width="4"
                          fill="none"
                          stroke-linecap="round"
                          :stroke-dasharray="`${countdownProgress * 1.76} 176`"
                          class="transition-all duration-1000 ease-out"
                        />
                      </svg>
                      <div class="absolute inset-0 flex items-center justify-center">
                        <span 
                          :class="{
                            'text-green-600': countdownStatus === 'safe',
                            'text-yellow-600': countdownStatus === 'warning',
                            'text-red-600': countdownStatus === 'danger'
                          }"
                          class="text-xs font-bold"
                        >
                          {{ Math.ceil(countdownProgress) }}%
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- QR Code with enhanced styling -->
                <div class="relative inline-block bg-white p-6 rounded-2xl shadow-lg border border-gray-200">
                  <img 
                    v-if="pixQrCodeBase64"
                    :src="`data:image/png;base64,${pixQrCodeBase64}`"
                    alt="QR Code PIX"
                    class="w-64 h-64 mx-auto rounded-lg"
                    ref="pixQrImage"
                  />
                  <div v-else class="w-64 h-64 mx-auto bg-gray-100 rounded-lg flex items-center justify-center">
                    <div class="text-center">
                      <i class="fas fa-qrcode text-gray-400 text-6xl mb-4 animate-pulse"></i>
                      <p class="text-gray-500 text-sm">Carregando QR Code...</p>
                    </div>
                  </div>
                  
                  <!-- Download QR Code Button -->
                  <button 
                    v-if="pixQrCodeBase64"
                    @click="downloadQrCode"
                    class="absolute -top-2 -right-2 bg-green-600 text-white p-3 rounded-full hover:bg-green-700 transition-all hover:scale-110 shadow-lg"
                    title="Baixar QR Code"
                  >
                    <i class="fas fa-download text-sm"></i>
                  </button>
                  
                  <!-- Expiry Warning Overlay -->
                  <div v-if="countdownStatus === 'expired'" class="absolute inset-0 bg-gray-900 bg-opacity-75 rounded-2xl flex items-center justify-center">
                    <div class="text-center text-white p-4">
                      <i class="fas fa-times-circle text-4xl mb-3"></i>
                      <p class="font-semibold mb-3">PIX Expirado</p>
                      <button 
                        @click="regenerateExpiredPix"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium transition-colors"
                      >
                        <i class="fas fa-redo mr-2"></i>
                        Gerar Novo PIX
                      </button>
                    </div>
                  </div>
                </div>
                
                <!-- Instruções -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                  <h4 class="font-medium text-blue-900 mb-2">Como pagar:</h4>
                  <ol class="list-decimal list-inside space-y-1 text-sm text-blue-700 text-left">
                    <li>Abra o app do seu banco</li>
                    <li>Acesse a área PIX</li>
                    <li>Escaneie o QR Code acima OU</li>
                    <li>Use o código "Copia e Cola" abaixo</li>
                  </ol>
                </div>
                
                <!-- Enhanced Copia e Cola with better feedback -->
                <div v-if="pixCopyPaste" class="space-y-3">
                  <label class="block text-sm font-medium text-gray-700">Código PIX (Copia e Cola)</label>
                  <div class="relative">
                    <input 
                      ref="pixCodeInput"
                      type="text" 
                      :value="pixCopyPaste"
                      readonly
                      class="w-full h-12 px-4 pr-20 border border-gray-300 rounded-lg bg-gray-50 text-sm font-mono focus:ring-2 focus:ring-green-600 focus:border-transparent"
                      @click="selectPixCode"
                    />
                    <button 
                      @click="copyPixCode"
                      :class="{
                        'bg-green-600 hover:bg-green-700': copyButtonState === 'copied',
                        'bg-blue-600 hover:bg-blue-700': copyButtonState === 'copy',
                        'bg-red-600 hover:bg-red-700': copyButtonState === 'error'
                      }"
                      class="absolute right-2 top-2 bottom-2 px-4 text-white text-sm font-medium rounded-lg transition-all duration-300"
                    >
                      <i :class="{
                        'fas fa-check': copyButtonState === 'copied',
                        'fas fa-copy': copyButtonState === 'copy',
                        'fas fa-exclamation-triangle': copyButtonState === 'error'
                      }" class="mr-1"></i>
                      {{ copyButtonState === 'copied' ? 'Copiado!' : copyButtonState === 'error' ? 'Erro' : 'Copiar' }}
                    </button>
                  </div>
                  
                  <!-- Copy Success/Error Messages -->
                  <div v-if="copyMessage" 
                       :class="{
                         'text-green-600 bg-green-50 border-green-200': copyMessage.type === 'success',
                         'text-red-600 bg-red-50 border-red-200': copyMessage.type === 'error'
                       }"
                       class="text-xs p-2 rounded border transition-all duration-300"
                       role="alert"
                       aria-live="polite"
                  >
                    <i :class="{
                      'fas fa-check-circle': copyMessage.type === 'success',
                      'fas fa-exclamation-circle': copyMessage.type === 'error'
                    }" class="mr-1"></i>
                    {{ copyMessage.text }}
                  </div>
                </div>
                
                <!-- Enhanced Countdown with dynamic colors and animations -->
                <div 
                  :class="{
                    'bg-green-50 border-green-200': countdownStatus === 'safe',
                    'bg-yellow-50 border-yellow-200': countdownStatus === 'warning',
                    'bg-red-50 border-red-200': countdownStatus === 'danger',
                    'bg-gray-50 border-gray-200': countdownStatus === 'expired'
                  }"
                  class="border rounded-lg p-4 transition-all duration-500"
                >
                  <div class="flex items-center justify-between">
                    <div class="text-left">
                      <p 
                        :class="{
                          'text-green-900': countdownStatus === 'safe',
                          'text-yellow-900': countdownStatus === 'warning',
                          'text-red-900': countdownStatus === 'danger',
                          'text-gray-600': countdownStatus === 'expired'
                        }"
                        class="text-sm font-medium"
                      >
                        {{ countdownStatus === 'expired' ? 'PIX Expirado' : 'Pagamento expira em:' }}
                      </p>
                      <p 
                        :class="{
                          'text-green-800': countdownStatus === 'safe',
                          'text-yellow-800': countdownStatus === 'warning',
                          'text-red-800 animate-pulse': countdownStatus === 'danger',
                          'text-gray-500': countdownStatus === 'expired'
                        }"
                        class="text-lg font-bold transition-all duration-300"
                      >
                        {{ timeRemaining }}
                      </p>
                      <!-- Progress bar -->
                      <div v-if="countdownStatus !== 'expired'" class="mt-2 w-32 bg-gray-200 rounded-full h-2">
                        <div 
                          :class="{
                            'bg-green-500': countdownStatus === 'safe',
                            'bg-yellow-500': countdownStatus === 'warning',
                            'bg-red-500': countdownStatus === 'danger'
                          }"
                          :style="{ width: `${countdownProgress}%` }"
                          class="h-2 rounded-full transition-all duration-1000 ease-out"
                        ></div>
                      </div>
                    </div>
                    <div class="space-y-2">
                      <button 
                        @click="debouncedCheckPixStatus(true)"
                        :disabled="isCheckingStatus"
                        :class="{
                          'bg-green-600 hover:bg-green-700': countdownStatus === 'safe',
                          'bg-yellow-600 hover:bg-yellow-700': countdownStatus === 'warning',
                          'bg-red-600 hover:bg-red-700': countdownStatus === 'danger',
                          'bg-gray-600 hover:bg-gray-700': countdownStatus === 'expired'
                        }"
                        class="px-4 py-2 text-white text-sm font-medium rounded-lg transition-colors disabled:opacity-50 relative"
                      >
                        <i v-if="isCheckingStatus" class="fas fa-spinner fa-spin mr-1"></i>
                        <i v-else class="fas fa-sync mr-1"></i>
                        {{ isCheckingStatus ? 'Verificando...' : 'Verificar' }}
                        <!-- Cache indicator -->
                        <span v-if="cacheIndicators.pixStatus === 'cache'" class="absolute -top-1 -right-1 bg-blue-500 text-white text-xs px-1 rounded-full animate-pulse">
                          📊
                        </span>
                      </button>
                    </div>
                  </div>
                </div>
                
                <!-- Gerar novo PIX -->
                <div>
                  <button 
                    @click="resetPix"
                    class="text-sm text-gray-500 hover:text-gray-700 underline"
                  >
                    Gerar novo PIX
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Security Info -->
            <div class="mt-6 text-center">
              <div class="flex items-center justify-center text-gray-500 text-sm">
                <i class="fas fa-lock mr-2"></i>
                <span>Pagamento 100% seguro e criptografado. Cancelamento a qualquer momento.</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
    
    <!-- Footer -->
    <footer class="bg-white border-t">
      <div class="max-w-7xl mx-auto px-6 py-6">
        <div class="text-center text-sm text-gray-500">
          <p class="mb-2">© 2025 CobraPlus – Todos os direitos reservados</p>
          <div class="space-x-6">
            <a href="#" class="hover:underline cursor-pointer">Política de Privacidade</a>
            <a href="#" class="hover:underline cursor-pointer">Termos de Uso</a>
          </div>
        </div>
      </div>
    </footer>

    <!-- Payment Result Modal -->
    <div v-if="paymentResult" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-xl p-8 max-w-md w-full mx-4">
        <div class="text-center">
          <div v-if="paymentResult.status === 'approved'" class="text-green-500 text-6xl mb-4">✅</div>
          <div v-else class="text-red-500 text-6xl mb-4">❌</div>
          
          <h3 class="text-xl font-bold text-gray-900 mb-2">
            {{ paymentResult.status === 'approved' ? 'Pagamento Aprovado!' : 'Pagamento Recusado' }}
          </h3>
          
          <p class="text-gray-600 mb-6">
            {{ paymentResult.message }}
          </p>
          
          <div class="space-y-3">
            <button 
              @click="paymentResult.status === 'approved' ? $inertia.visit('/admin/my-plan') : (paymentResult = null)"
              class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg transition-colors"
            >
              {{ paymentResult.status === 'approved' ? 'Ir para Meu Plano' : 'Tentar Novamente' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'

// Props definition
const props = defineProps({
  plan: {
    type: Object,
    required: true
  },
  amount: {
    type: Number,
    required: true
  },
  publicKey: {
    type: String,
    required: true
  },
  currentSubscription: {
    type: Object,
    default: null
  },
  user: {
    type: Object,
    required: true
  }
})

// =====================================================
// SISTEMA DE CACHE INTELIGENTE 
// =====================================================

class PaymentCache {
  constructor() {
    this.cache = new Map()
    this.defaultTTL = {
      payment_status: 30000,     // 30 segundos para status de pagamento
      existing_pix: 15000,       // 15 segundos para PIX existente
      mp_config: 300000,         // 5 minutos para config do Mercado Pago
      debounce: 2000            // 2 segundos para debouncing
    }
    this.dynamicTTL = {
      payment_approved: 120000,  // 120s cache longo para aprovado
      payment_pending: 30000,    // 30s verificação frequente
      payment_rejected: 60000,   // 60s cache médio para rejeitado
      pix_found: 60000,          // 60s PIX encontrado
      pix_not_found: 10000      // 10s PIX não encontrado
    }
    this.stats = {
      hits: 0,
      misses: 0,
      clears: 0
    }
    this.debugMode = window.localStorage?.getItem('cache_debug') === 'true' || false
    this.log('🧠 Sistema de cache inicializado')
  }

  // Debug logging helper
  log(message, level = 'info') {
    if (!this.debugMode && level === 'debug') return
    
    const prefix = {
      info: '📊',
      debug: '🔍',
      warn: '⚠️',
      error: '❌'
    }[level] || '💾'
    
    console.log(`${prefix} ${message}`)
  }

  // Calcular TTL dinâmico baseado no status
  getDynamicTTL(type, data = {}) {
    // Para status de pagamento, usar TTL baseado no status
    if (type === 'payment_status' && data.status) {
      switch (data.status) {
        case 'approved': return this.dynamicTTL.payment_approved
        case 'pending': case 'in_process': return this.dynamicTTL.payment_pending
        case 'rejected': case 'cancelled': return this.dynamicTTL.payment_rejected
        default: return this.defaultTTL[type]
      }
    }
    
    // Para PIX existente, usar TTL baseado se foi encontrado
    if (type === 'existing_pix' && data.success !== undefined) {
      return data.has_valid_pix ? this.dynamicTTL.pix_found : this.dynamicTTL.pix_not_found
    }
    
    return this.defaultTTL[type] || 30000
  }

  // Gerar chave única para cache
  generateKey(type, params = {}) {
    const keyParts = [type]
    Object.keys(params).sort().forEach(key => {
      keyParts.push(`${key}:${params[key]}`)
    })
    return keyParts.join('|')
  }

  // Verificar se item está no cache e ainda é válido
  get(type, params = {}) {
    const key = this.generateKey(type, params)
    const item = this.cache.get(key)
    
    if (!item) {
      this.stats.misses++
      this.log(`Cache MISS para: ${key}`, 'debug')
      return null
    }

    if (Date.now() > item.expiresAt) {
      this.cache.delete(key)
      this.stats.misses++
      this.log(`Cache EXPIRADO para: ${key}`, 'debug')
      return null
    }

    this.stats.hits++
    this.log(`Cache HIT para: ${key} (expira em ${Math.round((item.expiresAt - Date.now()) / 1000)}s)`, 'debug')
    return item.data
  }

  // Armazenar item no cache
  set(type, data, params = {}, customTTL = null) {
    const key = this.generateKey(type, params)
    // Usar TTL dinâmico se não especificado
    const ttl = customTTL || this.getDynamicTTL(type, data) || 30000
    const expiresAt = Date.now() + ttl
    
    this.cache.set(key, {
      data,
      expiresAt,
      createdAt: Date.now(),
      ttlUsed: ttl
    })
    
    this.log(`Cache SET para: ${key} (TTL: ${ttl}ms)`, 'debug')
    return data
  }

  // Limpar cache específico ou padrão
  clear(type = null, params = {}) {
    if (type) {
      const key = this.generateKey(type, params)
      const deleted = this.cache.delete(key)
      if (deleted) {
        this.stats.clears++
        this.log(`Cache LIMPO para: ${key}`, 'info')
      }
    } else {
      const size = this.cache.size
      this.cache.clear()
      this.stats.clears += size
      this.log(`Cache TOTALMENTE LIMPO (${size} itens removidos)`, 'info')
    }
  }

  // Limpar cache por padrão
  clearByPattern(pattern) {
    let cleared = 0
    for (const key of this.cache.keys()) {
      if (key.includes(pattern)) {
        this.cache.delete(key)
        cleared++
      }
    }
    this.stats.clears += cleared
    this.log(`Cache LIMPO por padrão "${pattern}": ${cleared} itens`, 'info')
  }

  // Obter estatísticas do cache
  getStats() {
    const total = this.stats.hits + this.stats.misses
    const hitRate = total > 0 ? (this.stats.hits / total * 100).toFixed(1) : 0
    
    return {
      ...this.stats,
      hitRate: `${hitRate}%`,
      cacheSize: this.cache.size,
      timestamp: new Date().toISOString()
    }
  }

  // Limpeza automática de itens expirados
  cleanup() {
    const now = Date.now()
    let cleaned = 0
    
    for (const [key, item] of this.cache.entries()) {
      if (now > item.expiresAt) {
        this.cache.delete(key)
        cleaned++
      }
    }
    
    if (cleaned > 0) {
      this.log(`Limpeza automática: ${cleaned} itens expirados removidos`, 'debug')
    }
    
    return cleaned
  }

  // Limpar todos os recursos para cleanup completo
  destroy() {
    this.clear() // Limpar todo o cache
    this.cache = null
    this.log('Cache destruído completamente', 'info')
  }

  // Alternar modo debug
  toggleDebug() {
    this.debugMode = !this.debugMode
    window.localStorage?.setItem('cache_debug', this.debugMode.toString())
    this.log(`Modo debug ${this.debugMode ? 'ATIVADO' : 'DESATIVADO'}`, 'info')
    return this.debugMode
  }
}

// Instância global do cache
const paymentCache = new PaymentCache()

// Limpeza automática a cada 1 minuto
setInterval(() => {
  paymentCache.cleanup()
}, 60000)

// Debouncer para verificações manuais
class Debouncer {
  constructor() {
    this.timers = new Map()
  }

  debounce(key, fn, delay = 2000) {
    if (this.timers.has(key)) {
      clearTimeout(this.timers.get(key))
    }

    const timer = setTimeout(() => {
      this.timers.delete(key)
      fn()
    }, delay)

    this.timers.set(key, timer)
    console.log(`⏱️ Debounce aplicado para "${key}" (${delay}ms)`)
  }

  // Limpar todos os timers para cleanup completo
  destroy() {
    this.clear()
    console.log('🧹 Debouncer destruído completamente')
  }

  cancel(key) {
    if (this.timers.has(key)) {
      clearTimeout(this.timers.get(key))
      this.timers.delete(key)
      console.log(`❌ Debounce cancelado para "${key}"`)
    }
  }

  clear() {
    for (const timer of this.timers.values()) {
      clearTimeout(timer)
    }
    this.timers.clear()
    console.log('🧹 Todos os debounces cancelados')
  }
}

const debouncer = new Debouncer()

// Rate limiter para prevenir spam de requests
class RateLimiter {
  constructor() {
    this.requests = new Map()
    this.limits = {
      payment_status: { max: 5, window: 60000 },      // 5 requests por minuto
      existing_pix: { max: 3, window: 30000 },        // 3 requests por 30s
      manual_check: { max: 10, window: 60000 }        // 10 verificações manuais por minuto
    }
  }

  isAllowed(type, identifier = 'default') {
    const key = `${type}:${identifier}`
    const now = Date.now()
    const limit = this.limits[type]
    
    if (!limit) return true

    if (!this.requests.has(key)) {
      this.requests.set(key, [])
    }

    const requests = this.requests.get(key)
    
    // Remove requests fora da janela de tempo
    const validRequests = requests.filter(time => now - time < limit.window)
    this.requests.set(key, validRequests)

    if (validRequests.length >= limit.max) {
      console.log(`🚫 Rate limit atingido para ${type}: ${validRequests.length}/${limit.max}`)
      return false
    }

    validRequests.push(now)
    this.requests.set(key, validRequests)
    return true
  }

  // Limpar todos os requests para cleanup completo
  destroy() {
    this.requests.clear()
    console.log('🧹 RateLimiter destruído completamente')
  }

  getRemainingTime(type, identifier = 'default') {
    const key = `${type}:${identifier}`
    const limit = this.limits[type]
    if (!limit || !this.requests.has(key)) return 0

    const requests = this.requests.get(key)
    if (requests.length === 0) return 0

    const oldestRequest = Math.min(...requests)
    const remaining = limit.window - (Date.now() - oldestRequest)
    return Math.max(0, remaining)
  }
}

const rateLimiter = new RateLimiter()

// =====================================================
// FUNÇÕES UTILITÁRIAS DE CACHE E PERFORMANCE
// =====================================================

// Atualizar estatísticas de cache na UI
const updateCacheStats = () => {
  const stats = paymentCache.getStats()
  cacheStats.value = {
    ...stats,
    lastUpdate: new Date().toLocaleTimeString()
  }
}

// Definir indicador visual de fonte de dados
const setCacheIndicator = (type, source) => {
  cacheIndicators.value[type] = source
  
  // Auto-reset indicador após 3 segundos para não poluir a UI
  setTimeout(() => {
    if (cacheIndicators.value[type] === source) {
      cacheIndicators.value[type] = null
    }
  }, 3000)
}

// Debouncing avançado para verificações manuais com feedback visual
const debouncedCheckPixStatus = (manual = true) => {
  const key = 'manual-pix-status-check'
  
  if (manual) {
    showToast('Verificação agendada...', 'info', 2000)
  }
  
  debouncer.debounce(key, async () => {
    console.log('🎯 Executando verificação de status PIX debounced')
    try {
      await checkPixStatus(false, false) // não silent, não bypass cache
      updateCacheStats()
    } catch (error) {
      console.error('❌ Erro na verificação debounced:', error)
      showToast('Erro na verificação de status', 'error')
    }
  }, 3000) // 3 segundos de debounce para verificações manuais
}

// Verificação inteligente de PIX existente com debouncing
const debouncedCheckExistingPix = (silent = false) => {
  const key = 'check-existing-pix'
  
  if (!silent) {
    showToast('Verificação de PIX agendada...', 'info', 2000)
  }
  
  debouncer.debounce(key, async () => {
    console.log('🎯 Executando verificação de PIX existente debounced')
    try {
      const result = await checkExistingPix(silent, false)
      updateCacheStats()
      return result
    } catch (error) {
      console.error('❌ Erro na verificação debounced:', error)
      if (!silent) {
        showToast('Erro na verificação de PIX', 'error')
      }
      return false
    }
  }, 2000) // 2 segundos de debounce
}

// Cache inteligente para configurações do Mercado Pago
const getCachedMercadoPagoConfig = () => {
  const cacheKey = { public_key: props.publicKey }
  const cached = paymentCache.get('mp_config', cacheKey)
  
  if (cached) {
    console.log('📊 Usando configuração do Mercado Pago do cache')
    setCacheIndicator('mercadoPagoConfig', 'cache')
    return cached
  }
  
  return null
}

const setCachedMercadoPagoConfig = (config) => {
  const cacheKey = { public_key: props.publicKey }
  paymentCache.set('mp_config', config, cacheKey, 300000) // 5 minutos
  setCacheIndicator('mercadoPagoConfig', 'api')
  console.log('💾 Configuração do Mercado Pago salva no cache')
}

// Limpeza inteligente de cache baseada em contexto
const smartCacheCleanup = (reason = 'general') => {
  console.log(`🧹 Limpeza inteligente de cache: ${reason}`)
  
  switch (reason) {
    case 'payment_approved':
      // Limpar tudo relacionado a pagamentos pendentes
      paymentCache.clearByPattern('payment_status')
      paymentCache.clearByPattern('existing_pix')
      console.log('✅ Cache limpo: pagamento aprovado')
      break
      
    case 'payment_failed':
      // Limpar apenas status específico, manter PIX existente
      paymentCache.clearByPattern('payment_status')
      console.log('❌ Cache limpo: pagamento rejeitado')
      break
      
    case 'plan_changed':
      // Limpar cache específico do plano
      paymentCache.clear('existing_pix', { plan_id: props.plan.id })
      console.log('🔄 Cache limpo: plano alterado')
      break
      
    case 'session_timeout':
      // Limpar tudo exceto configurações estáticas
      paymentCache.clearByPattern('payment_status')
      paymentCache.clearByPattern('existing_pix')
      console.log('⏰ Cache limpo: sessão expirada')
      break
      
    case 'manual':
      // Limpeza manual completa com confirmação
      paymentCache.clear()
      showToast('Cache limpo manualmente', 'info')
      console.log('👤 Cache limpo: ação manual')
      break
      
    default:
      // Limpeza padrão mais conservadora
      paymentCache.cleanup()
      console.log('🔧 Cache limpo: limpeza geral')
  }
  
  updateCacheStats()
}

// Monitoramento de performance de cache
const startCacheMonitoring = () => {
  // Atualizar stats a cada 30 segundos
  setInterval(() => {
    updateCacheStats()
    
    // Log periódico de estatísticas
    const stats = paymentCache.getStats()
    if (stats.hits + stats.misses > 0) {
      console.log(`📊 Cache Stats: ${stats.hitRate} hit rate, ${stats.cacheSize} items`)
    }
  }, 30000)
  
  // Limpeza automática mais agressiva para itens expirados
  setInterval(() => {
    const cleaned = paymentCache.cleanup()
    if (cleaned > 0) {
      updateCacheStats()
    }
  }, 45000)
}

// Tab management
const activeTab = ref('card')

// State
const errorMessage = ref('')
const isProcessing = ref(false)
const isFormReady = ref(false)
const paymentResult = ref(null)
const pixData = ref(null)

// Enhanced PIX persistence and visual feedback state
const isCheckingExistingPix = ref(false)
const toastMessage = ref(null)
const copyButtonState = ref('copy') // 'copy', 'copied', 'error'
const copyMessage = ref(null) // { type: 'success'|'error', text: string }
const countdownStatus = ref('safe') // 'safe', 'warning', 'danger', 'expired'
const countdownProgress = ref(100) // 0-100 percentage

// PIX data and state
const isCheckingStatus = ref(false)
const pixQrCodeBase64 = ref(null)
const pixCopyPaste = ref(null)
const pixExpirationDate = ref(null)
const timeRemaining = ref('')
const pixPollingInterval = ref(null)

// Cache indicators and stats for UI
const cacheStats = ref({
  hits: 0,
  misses: 0,
  hitRate: '0%',
  cacheSize: 0,
  lastUpdate: null
})

// Visual cache indicators
const cacheIndicators = ref({
  pixStatus: null,          // 'cache' | 'api' | null
  existingPix: null,        // 'cache' | 'api' | null
  mercadoPagoConfig: null   // 'cache' | 'api' | null
})

// DOM refs for auto-focus and enhanced interactions
const pixNameInput = ref(null)
const pixCodeInput = ref(null)
const pixQrImage = ref(null)

// Enhanced validation states for real-time feedback
const validationErrors = ref({
  identificationNumber: null,
  cardNumber: null,
  expirationDate: null,
  securityCode: null,
  cardholderName: null,
  email: null
})

const fieldValidationStates = ref({
  identificationNumber: 'neutral', // 'neutral', 'valid', 'invalid'
  cardNumber: 'neutral',
  expirationDate: 'neutral', 
  securityCode: 'neutral',
  cardholderName: 'neutral',
  email: 'neutral'
})

// Form data with initial values from user
const formData = ref({
  cardholderName: props.user?.name || '',
  email: props.user?.email || '',
  installments: '1',
  issuer: '',
  identificationType: 'CPF',
  identificationNumber: ''
})

// Computed para valor limpo do documento (apenas números) 
const cleanIdentificationNumber = computed(() => {
  return formData.value.identificationNumber.replace(/\D/g, '')
})

// Enhanced computed properties for form validation
const isDocumentValid = computed(() => {
  return fieldValidationStates.value.identificationNumber === 'valid'
})

const isEmailValid = computed(() => {
  return fieldValidationStates.value.email === 'valid'
})

const isNameValid = computed(() => {
  return fieldValidationStates.value.cardholderName === 'valid'
})

const isPixFormValid = computed(() => {
  return isDocumentValid.value && isEmailValid.value && isNameValid.value
})

const isCardFormValid = computed(() => {
  return isDocumentValid.value && isEmailValid.value && isNameValid.value && isFormReady.value
})

// CSS classes for field validation states
const getFieldClasses = (fieldName) => {
  const baseClasses = 'w-full h-12 px-4 border rounded-lg focus:ring-2 focus:border-transparent text-sm transition-all'
  const state = fieldValidationStates.value[fieldName]
  
  switch (state) {
    case 'valid':
      return `${baseClasses} border-green-500 focus:ring-green-200 bg-green-50`
    case 'invalid':
      return `${baseClasses} border-red-500 focus:ring-red-200 bg-red-50`
    default:
      return `${baseClasses} border-gray-300 focus:ring-green-600`
  }
}

// Tradução de status de pagamento
const translatePaymentStatus = (status, statusDetail) => {
  const statusTranslations = {
    'rejected': 'Pagamento rejeitado',
    'cancelled': 'Pagamento cancelado', 
    'pending': 'Pagamento pendente',
    'in_process': 'Pagamento em processamento',
    'refunded': 'Pagamento estornado',
    'charged_back': 'Chargeback'
  }
  
  const detailTranslations = {
    'cc_rejected_other_reason': 'Cartão rejeitado por motivo não especificado',
    'cc_rejected_insufficient_amount': 'Saldo insuficiente no cartão',
    'cc_rejected_bad_filled_card_number': 'Número do cartão inválido',
    'cc_rejected_bad_filled_date': 'Data de vencimento inválida',
    'cc_rejected_bad_filled_security_code': 'Código de segurança inválido',
    'cc_rejected_bad_filled_other': 'Dados do cartão incorretos',
    'cc_rejected_high_risk': 'Pagamento rejeitado por alto risco',
    'cc_rejected_max_attempts': 'Número máximo de tentativas excedido',
    'cc_rejected_duplicated_payment': 'Pagamento duplicado',
    'cc_rejected_invalid_installments': 'Número de parcelas inválido'
  }
  
  const statusText = statusTranslations[status] || `Status: ${status}`
  const detailText = statusDetail ? (detailTranslations[statusDetail] || statusDetail) : ''
  
  return detailText ? `${statusText}: ${detailText}` : statusText
}

// PIX validation - using enhanced validation states

// PIX localStorage persistence for page refresh recovery
const savePixToLocalStorage = (pixPaymentData, qrData, expirationDate) => {
  try {
    const pixDataToSave = {
      mp_payment_id: pixPaymentData.mp_payment_id,
      qr_code_base64: qrData.qr_code_base64,
      qr_code: qrData.qr_code,
      expires_at: expirationDate.toISOString(),
      saved_at: new Date().toISOString(),
      plan_id: props.plan.id
    }
    localStorage.setItem('pix_data', JSON.stringify(pixDataToSave))
    console.log('💾 PIX salvo no localStorage para persistência')
  } catch (error) {
    console.log('ℹ️ Não foi possível salvar PIX no localStorage')
  }
}

const loadPixFromLocalStorage = () => {
  try {
    const savedPix = localStorage.getItem('pix_data')
    if (!savedPix) return null
    
    const pixData = JSON.parse(savedPix)
    const expirationDate = new Date(pixData.expires_at)
    
    // Verificar se não expirou e é do plano correto
    if (expirationDate > new Date() && pixData.plan_id === props.plan.id) {
      console.log('📱 PIX recuperado do localStorage')
      return pixData
    } else {
      localStorage.removeItem('pix_data')
      console.log('🗑️ PIX expirado/inválido removido do localStorage')
      return null
    }
  } catch (error) {
    localStorage.removeItem('pix_data')
    console.log('ℹ️ Erro ao carregar PIX do localStorage')
    return null
  }
}

// Enhanced function to check existing PIX with better UX and visual feedback
const checkExistingPix = async (silent = false, bypassCache = false) => {
  const cacheKey = { 
    plan_id: props.plan.id, 
    user_id: props.user?.id || 'guest' 
  }
  
  // Aplicar debouncing para verificações frequentes
  const debounceKey = `check-existing-pix-${props.plan.id}`
  
  // Rate limiting para verificações de PIX existente
  if (!rateLimiter.isAllowed('existing_pix', props.plan.id)) {
    const remainingTime = Math.ceil(rateLimiter.getRemainingTime('existing_pix', props.plan.id) / 1000)
    console.log(`🚫 Rate limit para verificação PIX: aguarde ${remainingTime}s`)
    if (!silent) {
      showToast(`Aguarde ${remainingTime}s antes de verificar PIX novamente`, 'warning')
    }
    return false
  }
  
  // Verificar cache primeiro (exceto se bypass requisitado)
  if (!bypassCache) {
    const cachedResult = paymentCache.get('existing_pix', cacheKey)
    if (cachedResult) {
      console.log('📊 Usando PIX do cache')
      setCacheIndicator('existingPix', 'cache')
      updateCacheStats()
      
      if (cachedResult.success && cachedResult.has_valid_pix) {
        // Aplicar dados do cache
        pixData.value = cachedResult.payment
        pixQrCodeBase64.value = cachedResult.pix_data.qr_code_base64
        pixCopyPaste.value = cachedResult.pix_data.qr_code
        
        // Configurar expiração
        if (cachedResult.pix_data.expires_at) {
          pixExpirationDate.value = new Date(cachedResult.pix_data.expires_at)
          startCountdown()
          startPixPolling()
        }
        
        if (!silent) {
          showToast('PIX encontrado! (cache)', 'success')
          if (activeTab.value !== 'pix') {
            activeTab.value = 'pix'
          }
        } else {
          showToast('PIX ativo encontrado! (cache)', 'info', 5000)
        }
        
        return true
      } else {
        console.log('📊 Cache: Nenhum PIX válido')
        if (!silent) {
          hideToast()
        }
        return false
      }
    }
  }
  
  try {
    if (!silent) {
      isCheckingExistingPix.value = true
      showToast('Verificando PIX existente...', 'info')
    }
    
    console.log(`🔍 Verificando PIX existente via API (plan: ${props.plan.id})`)
    
    const response = await fetch('/subscription/payment/check-existing-pix', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        plan_id: props.plan.id
      })
    })

    if (!response.ok) {
      // Se houver erro na requisição (como 419), não mostrar erro para o usuário
      // pois esta é uma verificação de conveniência
      console.log(`⚠️ Não foi possível verificar PIX existente (${response.status}). Continuando normalmente...`)
      return false
    }

    const result = await response.json()
    console.log('✅ Resposta recebida:', result.success ? 'PIX encontrado' : 'Nenhum PIX')
    
    // Armazenar resultado no cache com TTL dinâmico
    let cacheTTL = 15000 // 15 segundos default
    if (result.success && result.has_valid_pix) {
      // PIX encontrado - cache por mais tempo
      const expiresAt = new Date(result.pix_data.expires_at)
      const timeUntilExpiry = expiresAt.getTime() - Date.now()
      // Cache até no máximo 5 minutos ou até expirar o PIX
      cacheTTL = Math.min(300000, Math.max(15000, timeUntilExpiry / 4))
    } else {
      // Nenhum PIX - cache por tempo menor
      cacheTTL = 10000 // 10 segundos
    }
    
    paymentCache.set('existing_pix', result, cacheKey, cacheTTL)
    setCacheIndicator('existingPix', 'api')
    updateCacheStats()

    if (result.success && result.has_valid_pix) {
      console.log('✅ PIX válido encontrado:', result.payment)
      
      // Usar dados do PIX existente
      pixData.value = result.payment
      pixQrCodeBase64.value = result.pix_data.qr_code_base64
      pixCopyPaste.value = result.pix_data.qr_code
      
      // Configurar expiração
      if (result.pix_data.expires_at) {
        pixExpirationDate.value = new Date(result.pix_data.expires_at)
        startCountdown()
        startPixPolling()
      }
      
      // CORREÇÃO CRÍTICA: Sempre mostrar feedback visual quando PIX é encontrado
      if (!silent) {
        showToast('PIX encontrado! Você pode usar o QR Code existente.', 'success')
        // Auto-switch to PIX tab if PIX found and not silent
        if (activeTab.value !== 'pix') {
          activeTab.value = 'pix'
        }
      } else {
        // Mesmo em modo silencioso, mostrar toast discreta para indicar PIX encontrado
        showToast('PIX ativo encontrado! Clique na aba PIX para usar.', 'info', 8000)
      }
      
      console.log('🔄 PIX existente carregado com sucesso')
      return true // Indicar que PIX foi encontrado
    } else {
      console.log('ℹ️ Nenhum PIX válido encontrado')
      if (!silent) {
        hideToast()
      }
      return false // Indicar que nenhum PIX foi encontrado
    }

  } catch (error) {
    // Para a verificação de PIX existente, não mostrar erro ao usuário
    // pois é uma verificação de conveniência que não deve interromper a experiência
    console.log('⚠️ Não foi possível verificar PIX existente:', error.message || error)
    console.log('ℹ️ Usuário pode continuar normalmente criando novo PIX')
    return false // Indicar que nenhum PIX foi encontrado
  } finally {
    if (!silent) {
      isCheckingExistingPix.value = false
    }
  }
}

// PIX payment functions
const processPixPayment = async () => {
  try {
    isProcessing.value = true
    errorMessage.value = ''

    console.log('🔄 Iniciando criação de PIX...')

    // URL correta baseada nas rotas do backend
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    if (!csrfToken) {
      throw new Error('Token CSRF não encontrado. Recarregue a página.')
    }
    
    const response = await fetch(`/subscription/payment/pix`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        plan_id: props.plan.id,
        payer_email: formData.value.email,
        payer_name: formData.value.cardholderName,
        payer_document: cleanIdentificationNumber.value,
        payer_document_type: formData.value.identificationType
      })
    })

    const result = await response.json()

    if (!response.ok) {
      throw new Error(result.message || 'Erro ao gerar PIX')
    }

    console.log('✅ PIX gerado:', result)
    pixData.value = result.payment || result
    
    // Extrair dados do PIX da resposta do backend
    if (result.pix_data) {
      pixQrCodeBase64.value = result.pix_data.qr_code_base64
      pixCopyPaste.value = result.pix_data.qr_code
      
      if (result.pix_data.expires_at) {
        pixExpirationDate.value = new Date(result.pix_data.expires_at)
      }
    } else if (result.qr_code_base64) {
      // Fallback para formato antigo
      pixQrCodeBase64.value = result.qr_code_base64
      pixCopyPaste.value = result.qr_code
      
      if (result.expires_at) {
        pixExpirationDate.value = new Date(result.expires_at)
      }
    }
    
    // Fallback para expiração se não vier do backend
    if (!pixExpirationDate.value) {
      pixExpirationDate.value = new Date(Date.now() + 24 * 60 * 60 * 1000)
    }
    
    // Salvar PIX no localStorage para persistência em refresh da página
    savePixToLocalStorage(
      pixData.value,
      {
        qr_code_base64: pixQrCodeBase64.value,
        qr_code: pixCopyPaste.value
      },
      pixExpirationDate.value
    )
    
    startCountdown()
    startPixPolling()
    
    console.log('🕐 Countdown iniciado, expira em:', pixExpirationDate.value)

  } catch (error) {
    console.error('❌ Erro no PIX:', error)
    errorMessage.value = error.message
  } finally {
    isProcessing.value = false
  }
}


// Enhanced toast notification system
const showToast = (message, type = 'info', duration = 5000) => {
  toastMessage.value = { message, type }
  
  // Auto-hide toast after duration (except for error messages)
  if (type !== 'error') {
    setTimeout(() => {
      if (toastMessage.value && toastMessage.value.message === message) {
        toastMessage.value = null
      }
    }, duration)
  }
}

const hideToast = () => {
  toastMessage.value = null
}


// Auto-focus helper
const focusPixInput = () => {
  setTimeout(() => {
    if (pixNameInput.value) {
      pixNameInput.value.focus()
    }
  }, 100)
}

// Função para gerar PIX (chamada pelo template)
const generatePixPayment = () => {
  processPixPayment()
}

// Função para carregar tipos de identificação conforme documentação MP
const loadIdentificationTypes = async () => {
  try {
    const identificationTypes = await mercadopago.getIdentificationTypes()
    const identificationTypeElement = document.getElementById('form-checkout__identificationType')
    
    if (identificationTypeElement && identificationTypes) {
      // Limpar opções existentes
      identificationTypeElement.innerHTML = '<option value="">Tipo</option>'
      
      // Adicionar opções dos tipos de identificação
      identificationTypes.forEach(type => {
        const option = document.createElement('option')
        option.value = type.id
        option.textContent = type.name
        identificationTypeElement.appendChild(option)
      })
      
      // Definir CPF como padrão se disponível
      const cpfOption = identificationTypes.find(type => type.id === 'CPF')
      if (cpfOption) {
        identificationTypeElement.value = 'CPF'
        formData.value.identificationType = 'CPF'
      }
      
      console.log('✅ Tipos de identificação carregados:', identificationTypes.length)
    }
  } catch (error) {
    console.error('❌ Erro ao carregar tipos de identificação:', error)
    // Fallback: usar apenas CPF
    const identificationTypeElement = document.getElementById('form-checkout__identificationType')
    if (identificationTypeElement) {
      identificationTypeElement.innerHTML = '<option value="CPF">CPF</option><option value="CNPJ">CNPJ</option>'
      formData.value.identificationType = 'CPF'
    }
  }
}

// Enhanced validation and formatting functions with real-time feedback
const formatIdentificationNumber = (event) => {
  const value = event.target.value.replace(/\D/g, '') // Remove tudo que não é dígito
  const type = formData.value.identificationType
  let formatted = value
  
  // Clear previous error
  clearFieldError('identificationNumber')
  
  if (type === 'CPF') {
    // Formatação CPF: 000.000.000-00
    if (value.length <= 11) {
      formatted = value
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2') 
        .replace(/(\d{3})(\d{1,2})$/, '$1-$2')
      
      // Real-time validation for CPF
      if (value.length === 11) {
        if (isValidCPF(value)) {
          setFieldValid('identificationNumber')
        } else {
          setFieldError('identificationNumber', 'CPF inválido. Verifique os números digitados.')
        }
      } else if (value.length > 0) {
        setFieldNeutral('identificationNumber')
      } else {
        setFieldNeutral('identificationNumber')
      }
    }
  } else if (type === 'CNPJ') {
    // Formatação CNPJ: 00.000.000/0000-00
    if (value.length <= 14) {
      formatted = value
        .replace(/(\d{2})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1/$2')
        .replace(/(\d{4})(\d{1,2})$/, '$1-$2')
      
      // Real-time validation for CNPJ
      if (value.length === 14) {
        if (isValidCNPJ(value)) {
          setFieldValid('identificationNumber')
        } else {
          setFieldError('identificationNumber', 'CNPJ inválido. Verifique os números digitados.')
        }
      } else if (value.length > 0) {
        setFieldNeutral('identificationNumber')
      } else {
        setFieldNeutral('identificationNumber')
      }
    }
  } else {
    // Para outros tipos, apenas números
    if (value.length <= 20) {
      formatted = value
      if (value.length >= 8) {
        setFieldValid('identificationNumber')
      } else if (value.length > 0) {
        setFieldError('identificationNumber', 'Documento deve ter pelo menos 8 dígitos.')
      } else {
        setFieldNeutral('identificationNumber')
      }
    }
  }
  
  formData.value.identificationNumber = formatted
  event.target.value = formatted
}

// Field validation state management functions
const setFieldValid = (fieldName) => {
  fieldValidationStates.value[fieldName] = 'valid'
  validationErrors.value[fieldName] = null
}

const setFieldError = (fieldName, errorMessage) => {
  fieldValidationStates.value[fieldName] = 'invalid'
  validationErrors.value[fieldName] = errorMessage
}

const setFieldNeutral = (fieldName) => {
  fieldValidationStates.value[fieldName] = 'neutral'
  validationErrors.value[fieldName] = null
}

const clearFieldError = (fieldName) => {
  if (fieldValidationStates.value[fieldName] === 'invalid') {
    fieldValidationStates.value[fieldName] = 'neutral'
  }
  validationErrors.value[fieldName] = null
}

// Email validation function
const validateEmail = (email) => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return emailRegex.test(email)
}

// Enhanced email validation with real-time feedback
const onEmailInput = (event) => {
  const email = event.target.value.trim()
  
  if (email.length === 0) {
    setFieldNeutral('email')
  } else if (validateEmail(email)) {
    setFieldValid('email')
  } else {
    setFieldError('email', 'Digite um e-mail válido (ex: nome@exemplo.com)')
  }
  
  formData.value.email = email
}

// Enhanced name validation with real-time feedback
const onNameInput = (event) => {
  const name = event.target.value.trim()
  
  if (name.length === 0) {
    setFieldNeutral('cardholderName')
  } else if (name.length < 2) {
    setFieldError('cardholderName', 'Nome deve ter pelo menos 2 caracteres')
  } else if (name.length < 3) {
    setFieldNeutral('cardholderName')
  } else {
    setFieldValid('cardholderName')
  }
  
  formData.value.cardholderName = name
}

const validateIdentificationNumber = (number, type) => {
  if (!number || !type) return false
  
  const cleanNumber = number.replace(/\D/g, '')
  
  if (type === 'CPF') {
    return cleanNumber.length === 11 && isValidCPF(cleanNumber)
  } else if (type === 'CNPJ') {
    return cleanNumber.length === 14 && isValidCNPJ(cleanNumber)
  }
  
  return cleanNumber.length >= 8 // Mínimo para outros documentos
}

const isValidCPF = (cpf) => {
  if (!cpf || cpf.length !== 11) return false
  if (/^(\d)\1{10}$/.test(cpf)) return false // Todos iguais
  
  let sum = 0
  for (let i = 0; i < 9; i++) {
    sum += parseInt(cpf.charAt(i)) * (10 - i)
  }
  let remainder = (sum * 10) % 11
  if (remainder === 10 || remainder === 11) remainder = 0
  if (remainder !== parseInt(cpf.charAt(9))) return false
  
  sum = 0
  for (let i = 0; i < 10; i++) {
    sum += parseInt(cpf.charAt(i)) * (11 - i)
  }
  remainder = (sum * 10) % 11
  if (remainder === 10 || remainder === 11) remainder = 0
  
  return remainder === parseInt(cpf.charAt(10))
}

const isValidCNPJ = (cnpj) => {
  if (!cnpj || cnpj.length !== 14) return false
  if (/^(\d)\1{13}$/.test(cnpj)) return false // Todos iguais
  
  let sum = 0
  let weight = 2
  
  for (let i = 11; i >= 0; i--) {
    sum += parseInt(cnpj.charAt(i)) * weight
    weight = weight === 9 ? 2 : weight + 1
  }
  
  let remainder = sum % 11
  const digit1 = remainder < 2 ? 0 : 11 - remainder
  
  if (parseInt(cnpj.charAt(12)) !== digit1) return false
  
  sum = 0
  weight = 2
  
  for (let i = 12; i >= 0; i--) {
    sum += parseInt(cnpj.charAt(i)) * weight
    weight = weight === 9 ? 2 : weight + 1
  }
  
  remainder = sum % 11
  const digit2 = remainder < 2 ? 0 : 11 - remainder
  
  return parseInt(cnpj.charAt(13)) === digit2
}

// Computed
const formattedPrice = computed(() => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(props.amount)
})

// Mercado Pago
let mercadopago = null
let cardForm = null

const initMercadoPago = async () => {
  try {
    console.log('🚀 Inicializando Mercado Pago...')
    
    // Verificar cache de configuração primeiro
    const cachedConfig = getCachedMercadoPagoConfig()
    if (cachedConfig && cachedConfig.initialized) {
      console.log('📊 Usando configuração do Mercado Pago do cache')
      mercadopago = cachedConfig.instance
      isFormReady.value = true
      return
    }
    
    // Aguardar um pouco para garantir que tudo está carregado
    await new Promise(resolve => setTimeout(resolve, 300))
    
    // Verificar se o SDK está disponível
    let sdkAvailable = false
    let attempts = 0
    const maxAttempts = 20
    
    while (!sdkAvailable && attempts < maxAttempts) {
      attempts++
      if (typeof window.MercadoPago !== 'undefined') {
        sdkAvailable = true
        break
      }
      console.log(`⏳ Aguardando SDK... (${attempts}/${maxAttempts})`)
      await new Promise(resolve => setTimeout(resolve, 100))
    }
    
    if (!sdkAvailable) {
      throw new Error('SDK do MercadoPago não carregou. Verifique sua conexão.')
    }
    
    console.log('✅ SDK do MercadoPago encontrado')
    
    if (!props.publicKey) {
      throw new Error('Chave pública não fornecida')
    }
    
    console.log('🔑 Inicializando com chave pública...')
    mercadopago = new window.MercadoPago(props.publicKey)
    console.log('✅ Mercado Pago inicializado')
    
    // Carregar tipos de identificação primeiro
    console.log('📋 Carregando tipos de identificação...')
    await loadIdentificationTypes()
    console.log('✅ Tipos de identificação carregados')
    
    // Só então criar o CardForm
    console.log('🎯 Iniciando criação do CardForm...')
    await createCardForm()
    
    // Salvar configuração no cache
    setCachedMercadoPagoConfig({
      initialized: true,
      instance: mercadopago,
      timestamp: Date.now()
    })
    
  } catch (error) {
    console.error('❌ Erro na inicialização do Mercado Pago:', error)
    errorMessage.value = `Erro ao inicializar sistema de pagamento: ${error.message}`
  }
}

const createCardForm = async () => {
  try {
    console.log('🔧 Iniciando criação do CardForm...')
    
    // Aguardar Vue completar a renderização
    await new Promise(resolve => setTimeout(resolve, 1000))
    
    // Verificar elementos obrigatórios múltiplas vezes
    let attempts = 0
    const maxAttempts = 10
    let allElementsFound = false
    
    while (attempts < maxAttempts && !allElementsFound) {
      attempts++
      console.log(`🔍 Tentativa ${attempts}: Verificando elementos do DOM...`)
      
      const cardNumberElement = document.getElementById('form-checkout__cardNumber')
      const expirationElement = document.getElementById('form-checkout__expirationDate')
      const securityCodeElement = document.getElementById('form-checkout__securityCode')
      const installmentsElement = document.getElementById('form-checkout__installments')
      const identificationTypeElement = document.getElementById('form-checkout__identificationType')
      const identificationNumberElement = document.getElementById('form-checkout__identificationNumber')
      const issuerElement = document.getElementById('form-checkout__issuer')
      const cardholderNameElement = document.getElementById('cardholderName')
      const cardholderEmailElement = document.getElementById('cardholderEmail')
      
      // Log de cada elemento para debug
      console.log('📋 Status dos elementos:', {
        cardNumber: !!cardNumberElement,
        expiration: !!expirationElement,
        securityCode: !!securityCodeElement,
        installments: !!installmentsElement,
        identificationType: !!identificationTypeElement,
        identificationNumber: !!identificationNumberElement,
        issuer: !!issuerElement,
        cardholderName: !!cardholderNameElement,
        cardholderEmail: !!cardholderEmailElement
      })
      
      // Verificar elementos essenciais
      if (cardNumberElement && expirationElement && securityCodeElement && 
          installmentsElement && identificationTypeElement && identificationNumberElement) {
        allElementsFound = true
        console.log('✅ Todos elementos encontrados!')
        break
      }
      
      console.log(`⏳ Elementos não encontrados, aguardando... (tentativa ${attempts}/${maxAttempts})`)
      await new Promise(resolve => setTimeout(resolve, 200))
    }
    
    if (!allElementsFound) {
      throw new Error('Elementos do formulário não encontrados após múltiplas tentativas')
    }

    // Limpar containers dos elementos iframe
    const cardNumberElement = document.getElementById('form-checkout__cardNumber')
    const expirationElement = document.getElementById('form-checkout__expirationDate')
    const securityCodeElement = document.getElementById('form-checkout__securityCode')
    
    if (cardNumberElement) cardNumberElement.innerHTML = ''
    if (expirationElement) expirationElement.innerHTML = ''
    if (securityCodeElement) securityCodeElement.innerHTML = ''
    
    console.log('🔨 Criando CardForm com configuração simplificada...')

    // Configuração baseada no exemplo funcional
    cardForm = mercadopago.cardForm({
      amount: props.amount.toString(),
      iframe: true,
      form: {
        id: 'form-checkout',
        cardNumber: {
          id: 'form-checkout__cardNumber',
          placeholder: 'Número do cartão',
          style: {
            fontSize: "1rem"
          }
        },
        expirationDate: {
          id: 'form-checkout__expirationDate',
          placeholder: 'MM/YYYY',
          style: {
            fontSize: "1rem"
          }
        },
        securityCode: {
          id: 'form-checkout__securityCode',
          placeholder: 'CVV',
          style: {
            fontSize: "1rem"
          }
        },
        cardholderName: {
          id: 'cardholderName',
          placeholder: 'Nome do titular'
        },
        cardholderEmail: {
          id: 'cardholderEmail',
          placeholder: 'E-mail'
        },
        installments: {
          id: 'form-checkout__installments',
          placeholder: 'Parcelas'
        },
        identificationType: {
          id: 'form-checkout__identificationType'
        },
        identificationNumber: {
          id: 'form-checkout__identificationNumber',
          placeholder: 'Número do documento'
        },
        issuer: {
          id: 'form-checkout__issuer',
          placeholder: 'Banco emissor'
        }
      },
      callbacks: {
        onFormMounted: (error) => {
          if (error) {
            console.error('❌ Erro ao montar:', error)
            errorMessage.value = 'Erro ao carregar formulário'
            return
          }
          console.log('✅ CardForm montado')
          isFormReady.value = true
        },
        
        onSubmit: async (event) => {
          event.preventDefault()
          
          try {
            isProcessing.value = true
            errorMessage.value = ''
            
            console.log('🔄 Processando via onSubmit...')
            
            // Obter dados do cardForm automaticamente (método seguro)
            const {
              paymentMethodId,
              issuerId,
              cardholderEmail: email,
              amount,
              token,
              installments,
              identificationNumber,
              identificationType
            } = cardForm.getCardFormData()
            
            console.log('✅ Dados obtidos:', {
              paymentMethodId,
              issuerId,
              token: token ? 'PRESENTE' : 'AUSENTE',
              installments,
              identificationType
            })
            
            if (!token) {
              throw new Error('Token não foi gerado. Verifique os dados do cartão.')
            }
            
            // Enviar para o backend com dados do cardForm
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            if (!csrfToken) {
              throw new Error('Token CSRF não encontrado. Recarregue a página.')
            }
            
            const response = await fetch('/subscription/payment/credit-card', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
              },
              body: JSON.stringify({
                plan_id: props.plan.id,
                token: token,
                payment_method_id: paymentMethodId,
                installments: parseInt(installments),
                issuer: issuerId || null,
                payer_email: email,
                payer_name: formData.value.cardholderName,
                payer_document: identificationNumber.replace(/\D/g, ''),
                payer_document_type: identificationType
              })
            })
            
            // Verificar se a resposta é JSON válido
            const contentType = response.headers.get('content-type')
            if (!contentType || !contentType.includes('application/json')) {
              // Se não é JSON, provavelmente é uma página de erro (419, 500, etc)
              const errorText = await response.text()
              console.error('❌ Resposta não JSON recebida:', { 
                status: response.status, 
                statusText: response.statusText,
                body: errorText.substring(0, 500) 
              })
              
              if (response.status === 419) {
                throw new Error('Sessão expirada. Recarregue a página e tente novamente.')
              }
              
              throw new Error(`Erro ${response.status}: ${response.statusText}`)
            }
            
            const result = await response.json()
            
            if (!response.ok) {
              throw new Error(result.message || 'Erro no processamento do pagamento')
            }
            
            console.log('✅ Pagamento processado:', result)
            
            // Mostrar resultado
            paymentResult.value = {
              status: result.status,
              message: result.status === 'approved' 
                ? 'Seu pagamento foi aprovado com sucesso! Sua assinatura foi ativada.'
                : translatePaymentStatus(result.status, result.status_detail)
            }
            
          } catch (error) {
            console.error('❌ Erro no pagamento:', error)
            errorMessage.value = error.message
          } finally {
            isProcessing.value = false
          }
        },
        
        onError: (error) => {
          console.error('❌ Erro no CardForm:', error)
        },

        onCardTokenReceived: (error, token) => {
          console.log('🔑 Token callback:', { error, token })
        }
      }
    })

    console.log('✅ CardForm criado:', !!cardForm)
    
  } catch (error) {
    console.error('❌ Erro ao criar CardForm:', error)
    errorMessage.value = `Erro ao configurar formulário: ${error.message}`
  }
}

const processPayment = async () => {
  // Esta função agora é apenas um wrapper para submeter o form
  // O processamento real acontece no callback onSubmit do cardForm
  try {
    console.log('🔄 Submetendo formulário...')
    
    if (!cardForm) {
      throw new Error('Formulário não está pronto')
    }

    // Validar campos básicos antes de submeter
    if (!formData.value.cardholderName?.trim()) {
      throw new Error('Nome do titular é obrigatório')
    }
    
    if (!formData.value.email?.trim()) {
      throw new Error('E-mail é obrigatório')
    }
    
    if (!formData.value.identificationType) {
      throw new Error('Selecione o tipo de documento')
    }
    
    if (!formData.value.identificationNumber?.trim()) {
      throw new Error('Número do documento é obrigatório')
    }
    
    if (!formData.value.installments) {
      throw new Error('Selecione as parcelas')
    }
    
    // Submeter o formulário - o callback onSubmit irá processar
    const form = document.getElementById('form-checkout')
    if (form) {
      const submitEvent = new Event('submit', { bubbles: true, cancelable: true })
      form.dispatchEvent(submitEvent)
    } else {
      throw new Error('Formulário não encontrado')
    }
    
  } catch (error) {
    console.error('❌ Erro ao submeter:', error)
    errorMessage.value = error.message
  }
}

// PIX helper functions

// Enhanced PIX reset with user feedback
const resetPix = () => {
  pixData.value = null
  pixQrCodeBase64.value = null
  pixCopyPaste.value = null
  pixExpirationDate.value = null
  timeRemaining.value = ''
  countdownStatus.value = 'safe'
  countdownProgress.value = 100
  copyButtonState.value = 'copy'
  stopPixPolling()
  
  // Clear countdown interval
  if (countdownInterval) {
    clearInterval(countdownInterval)
    countdownInterval = null
  }
  
  // Auto-focus on name input when resetting
  setTimeout(() => {
    if (pixNameInput.value) {
      pixNameInput.value.focus()
    }
  }, 100)
  
  showToast('PIX resetado. Você pode gerar um novo PIX agora.', 'info')
}

// Variável para armazenar o interval do countdown
let countdownInterval = null

// Enhanced countdown with visual feedback and animations
const startCountdown = () => {
  // Limpar interval anterior se existir
  if (countdownInterval) {
    clearInterval(countdownInterval)
  }
  
  const TOTAL_DURATION = 24 * 60 * 60 * 1000 // 24 hours in milliseconds
  
  const updateCountdown = () => {
    if (!pixExpirationDate.value) return
    
    const now = new Date()
    const diff = pixExpirationDate.value - now
    
    if (diff <= 0) {
      timeRemaining.value = 'Expirado'
      countdownStatus.value = 'expired'
      countdownProgress.value = 0
      stopPixPolling()
      showToast('PIX expirou! Gere um novo para continuar.', 'warning')
      if (countdownInterval) {
        clearInterval(countdownInterval)
        countdownInterval = null
      }
      return
    }
    
    // Calculate progress (assuming 24h total)
    const progressPercentage = Math.max(0, Math.min(100, (diff / TOTAL_DURATION) * 100))
    countdownProgress.value = progressPercentage
    
    // Determine status based on remaining time
    const hoursLeft = diff / (1000 * 60 * 60)
    if (hoursLeft > 2) {
      countdownStatus.value = 'safe'
    } else if (hoursLeft > 0.5) {
      countdownStatus.value = 'warning'
    } else {
      countdownStatus.value = 'danger'
    }
    
    const hours = Math.floor(diff / (1000 * 60 * 60))
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60))
    const seconds = Math.floor((diff % (1000 * 60)) / 1000)
    
    timeRemaining.value = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`
    
    // Show warning toast when time is running low
    if (hoursLeft <= 0.5 && countdownStatus.value === 'danger' && Math.floor(seconds % 60) === 0 && minutes % 5 === 0) {
      showToast(`PIX expira em ${Math.floor(hoursLeft * 60)} minutos!`, 'warning')
    }
  }
  
  updateCountdown()
  countdownInterval = setInterval(updateCountdown, 1000)
}

// Constantes de configuração
const POLLING_INTERVAL_MS = 10000 // 10 segundos
const MAX_POLLING_ATTEMPTS = 144 // 24 horas = 144 tentativas de 10min

let pollingAttempts = 0

const startPixPolling = () => {
  pollingAttempts = 0
  
  pixPollingInterval.value = setInterval(() => {
    pollingAttempts++
    
    // Parar após número máximo de tentativas
    if (pollingAttempts >= MAX_POLLING_ATTEMPTS) {
      console.log('⏰ Polling PIX expirado após 24h')
      stopPixPolling()
      return
    }
    
    checkPixStatus(true) // silent check
  }, POLLING_INTERVAL_MS)
}

const stopPixPolling = () => {
  if (pixPollingInterval.value) {
    clearInterval(pixPollingInterval.value)
    pixPollingInterval.value = null
  }
}

const checkPixStatus = async (silent = false, bypassCache = false) => {
  if (!pixData.value?.mp_payment_id) return
  
  const paymentId = pixData.value.mp_payment_id
  const cacheKey = { payment_id: paymentId }
  
  // Verificar rate limiting para verificações manuais
  if (!silent && !bypassCache) {
    if (!rateLimiter.isAllowed('manual_check', paymentId)) {
      const remainingTime = Math.ceil(rateLimiter.getRemainingTime('manual_check', paymentId) / 1000)
      showToast(`Aguarde ${remainingTime}s antes de verificar novamente`, 'warning')
      return
    }
  }
  
  // Verificar cache primeiro (exceto se bypass requisitado)
  if (!bypassCache) {
    const cachedResult = paymentCache.get('payment_status', cacheKey)
    if (cachedResult) {
      console.log('📊 Usando resultado do cache para status de pagamento')
      setCacheIndicator('pixStatus', 'cache')
      updateCacheStats()
      
      // Aplicar mesmo tratamento do resultado original
      if (cachedResult.status === 'approved') {
        stopPixPolling()
        smartCacheCleanup('payment_approved')
        if (!silent) showToast('Pagamento PIX confirmado! (cache)', 'success')
        paymentResult.value = {
          status: 'approved',
          message: 'Pagamento PIX confirmado com sucesso!'
        }
      } else if (cachedResult.status === 'rejected' || cachedResult.status === 'cancelled') {
        stopPixPolling()
        smartCacheCleanup('payment_failed')
        if (!silent) showToast('Pagamento PIX rejeitado (cache)', 'error')
        paymentResult.value = {
          status: 'rejected',
          message: 'Pagamento PIX rejeitado. Tente novamente.'
        }
      } else if (!silent) {
        showToast(`Status: ${cachedResult.status} (cache)`, 'info')
      }
      
      return cachedResult
    }
  }
  
  // Rate limiting para chamadas à API
  if (!rateLimiter.isAllowed('payment_status', paymentId)) {
    const remainingTime = Math.ceil(rateLimiter.getRemainingTime('payment_status', paymentId) / 1000)
    console.log(`🚫 Rate limit para API de status: aguarde ${remainingTime}s`)
    if (!silent) {
      showToast(`Sistema está consultando com frequência. Aguarde ${remainingTime}s`, 'warning')
    }
    return
  }
  
  if (!silent) {
    isCheckingStatus.value = true
  }
  
  try {
    console.log(`🔍 Verificando status PIX via API: ${paymentId}`)
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    const response = await fetch(`/subscription/payment/${paymentId}/status`, {
      method: 'GET',
      headers: {
        'X-CSRF-TOKEN': csrfToken || '',
        'Accept': 'application/json'
      }
    })
    
    const result = await response.json()
    console.log(`✅ Status recebido: ${result.status}`)
    
    // Armazenar no cache com TTL dinâmico baseado no status
    let cacheTTL = 30000 // 30 segundos default
    if (result.status === 'approved' || result.status === 'rejected' || result.status === 'cancelled') {
      cacheTTL = 300000 // 5 minutos para status finais
    } else if (result.status === 'pending') {
      cacheTTL = 15000 // 15 segundos para status pendente
    }
    
    paymentCache.set('payment_status', result, cacheKey, cacheTTL)
    
    if (result.status === 'approved') {
      // Limpar cache relacionado quando aprovado
      paymentCache.clearByPattern('existing_pix')
      stopPixPolling()
      showToast('Pagamento PIX confirmado!', 'success')
      paymentResult.value = {
        status: 'approved',
        message: 'Pagamento PIX confirmado com sucesso!'
      }
    } else if (result.status === 'rejected' || result.status === 'cancelled') {
      stopPixPolling()
      showToast('Pagamento PIX rejeitado.', 'error')
      paymentResult.value = {
        status: 'rejected',
        message: 'Pagamento PIX rejeitado. Tente novamente.'
      }
    } else if (!silent) {
      // Show status if manually checking
      showToast(`Status: ${result.status}`, 'info')
    }
    
    return result
    
  } catch (error) {
    console.error('❌ Erro ao verificar status PIX:', error)
    if (!silent) {
      showToast('Erro ao verificar status do pagamento', 'error')
    }
    return null
  } finally {
    if (!silent) {
      isCheckingStatus.value = false
    }
  }
}

// Enhanced clipboard functions
const selectPixCode = () => {
  if (pixCodeInput.value) {
    pixCodeInput.value.select()
    pixCodeInput.value.setSelectionRange(0, 99999) // For mobile devices
    showToast('Código selecionado. Pressione Ctrl+C para copiar.', 'info', 3000)
  }
}

const copyPixCode = async () => {
  if (!pixCopyPaste.value) {
    setCopyError('Nenhum código PIX disponível')
    return
  }

  try {
    copyButtonState.value = 'copy'
    
    // Try modern clipboard API first
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(pixCopyPaste.value)
      setCopySuccess('Código PIX copiado para a área de transferência!')
    } 
    // Fallback for older browsers or non-secure contexts
    else {
      if (pixCodeInput.value) {
        pixCodeInput.value.select()
        pixCodeInput.value.setSelectionRange(0, 99999)
        
        const successful = document.execCommand('copy')
        if (successful) {
          setCopySuccess('Código PIX copiado!')
        } else {
          throw new Error('Comando de cópia falhou')
        }
      } else {
        throw new Error('Campo de entrada não encontrado')
      }
    }
    
  } catch (error) {
    console.error('❌ Erro ao copiar código PIX:', error)
    setCopyError('Erro ao copiar. Tente selecionar manualmente.')
  }
}

const setCopySuccess = (message) => {
  copyButtonState.value = 'copied'
  copyMessage.value = { type: 'success', text: message }
  showToast(message, 'success', 3000)
  
  // Reset states after delay
  setTimeout(() => {
    copyButtonState.value = 'copy'
    copyMessage.value = null
  }, 3000)
}

const setCopyError = (message) => {
  copyButtonState.value = 'error'
  copyMessage.value = { type: 'error', text: message }
  showToast(message, 'error', 5000)
  
  // Reset states after longer delay for errors
  setTimeout(() => {
    copyButtonState.value = 'copy'
    copyMessage.value = null
  }, 5000)
}

// Enhanced PIX regeneration
const regenerateExpiredPix = async () => {
  try {
    showToast('Gerando novo PIX...', 'info')
    
    // Reset current PIX state
    resetPix()
    
    // Wait for reset to complete
    await new Promise(resolve => setTimeout(resolve, 100))
    
    // Generate new PIX with current form data
    await processPixPayment()
    
  } catch (error) {
    console.error('❌ Erro ao regenerar PIX:', error)
    showToast('Erro ao gerar novo PIX. Tente novamente.', 'error')
  }
}

// Download QR Code function
const downloadQrCode = () => {
  if (!pixQrCodeBase64.value) {
    showToast('QR Code não disponível para download', 'error')
    return
  }

  try {
    // Create download link
    const link = document.createElement('a')
    link.href = `data:image/png;base64,${pixQrCodeBase64.value}`
    link.download = `qr-code-pix-${props.plan.name.toLowerCase().replace(/\s+/g, '-')}-${Date.now()}.png`
    
    // Trigger download
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    
    showToast('QR Code baixado com sucesso!', 'success')
    
  } catch (error) {
    console.error('❌ Erro ao baixar QR Code:', error)
    showToast('Erro ao baixar QR Code', 'error')
  }
}

// Enhanced watcher for PIX tab with full persistence and better UX
watch(activeTab, (newTab, oldTab) => {
  console.log(`📋 Mudança de aba: ${oldTab} → ${newTab}`)
  
  // PERSISTIR A ABA SELECIONADA no localStorage
  try {
    localStorage.setItem('checkout-active-tab', newTab)
    console.log(`💾 Aba ${newTab} salva no localStorage`)
  } catch (error) {
    console.log('ℹ️ Não foi possível salvar aba no localStorage')
  }
  
  // Initialize CardForm when switching to card tab
  if (newTab === 'card' && oldTab !== 'card') {
    console.log('💳 Usuário trocou para aba CARTÃO - inicializando MercadoPago...')
    // Aguardar Vue renderizar os elementos
    setTimeout(() => {
      if (!mercadopago) {
        initMercadoPago().catch(error => {
          console.error('❌ Erro ao inicializar CardForm na mudança de aba:', error)
          showToast('Erro ao carregar formulário de pagamento', 'error')
        })
      } else {
        // Se MP já inicializado, apenas recriar o CardForm
        console.log('🔄 MercadoPago já inicializado, recriando CardForm...')
        createCardForm().catch(error => {
          console.error('❌ Erro ao recriar CardForm:', error)
          showToast('Erro ao carregar formulário de cartão', 'error')
        })
      }
    }, 100)
  }
  
  if (newTab === 'pix' && oldTab !== 'pix') {
    console.log('📋 Usuário trocou para aba PIX...')
    
    // Auto-focus on first PIX input if no PIX data exists
    if (!pixData.value) {
      focusPixInput()
    }
    
    // Always check for existing PIX when switching to PIX tab
    // (mas agora isto é redundante pois já checamos no onMounted)
    if (!pixData.value) {
      console.log('🔄 Verificando PIX na mudança de aba (fallback)...')
      checkExistingPix()
    } else {
      console.log('✅ PIX já carregado, nenhuma verificação adicional necessária')
    }
  } else if (newTab !== 'pix' && pixData.value) {
    console.log('📋 Usuário saiu da aba PIX, mantendo dados PIX para persistência...')
    // Keep PIX data persistent between tab navigation
  }
})

// Enhanced lifecycle with full PIX persistence and tab restoration
onMounted(async () => {
  console.log('🎯 Componente montado, iniciando sistema de persistência...')
  
  // 0. INICIALIZAR SISTEMA DE CACHE INTELIGENTE
  console.log('🧠 Inicializando sistema de cache...')
  startCacheMonitoring()
  updateCacheStats()
  
  // 1. RESTORE LAST ACTIVE TAB from localStorage for better UX
  try {
    const savedTab = localStorage.getItem('checkout-active-tab')
    if (savedTab && (savedTab === 'card' || savedTab === 'pix')) {
      activeTab.value = savedTab
      console.log(`📋 Aba restaurada: ${savedTab}`)
    }
  } catch (error) {
    console.log('ℹ️ localStorage não disponível, usando aba padrão')
  }
  
  // 1.5. RESTORE PIX from localStorage FIRST (fastest recovery)
  const savedPixData = loadPixFromLocalStorage()
  if (savedPixData) {
    console.log('🚀 Restaurando PIX do localStorage...')
    pixData.value = { mp_payment_id: savedPixData.mp_payment_id }
    pixQrCodeBase64.value = savedPixData.qr_code_base64
    pixCopyPaste.value = savedPixData.qr_code
    pixExpirationDate.value = new Date(savedPixData.expires_at)
    
    // Start countdown and monitoring immediately
    startCountdown()
    startPixPolling()
    
    // Switch to PIX tab if data found
    if (activeTab.value !== 'pix') {
      activeTab.value = 'pix'
    }
    
    showToast('PIX ativo restaurado! Você pode continuar o pagamento.', 'success', 5000)
  }
  
  // 2. CRITICAL FIX: ALWAYS check for existing PIX regardless of current tab
  setTimeout(async () => {
    console.log('🔄 Verificação INTELIGENTE de PIX existente...')
    try {
      const pixFound = await checkExistingPix(true) // silent but with feedback
      
      if (pixFound) {
        console.log('✅ PIX persistido encontrado! Sistema de persistência funcionando.')
        // If PIX found and user is on card tab, show they can switch
        if (activeTab.value === 'card') {
          console.log('💡 Usuário na aba cartão mas tem PIX ativo - mostrando indicador')
        }
      } else {
        console.log('ℹ️ Nenhum PIX existente - comportamento normal')
      }
    } catch (error) {
      console.error('❌ Erro na verificação incondicional:', error)
    }
  }, 500)
  
  // 3. Initialize MercadoPago ONLY if card tab is initially active
  // Otherwise, wait for tab change to initialize
  if (activeTab.value === 'card') {
    console.log('🚀 Aba cartão ativa na inicialização - carregando MercadoPago...')
    setTimeout(() => {
      initMercadoPago().catch(error => {
        console.error('❌ Falha na inicialização:', error)
        showToast('Erro ao carregar formulário de pagamento', 'error')
        
        // Retry after 2 seconds
        setTimeout(() => {
          console.log('🔄 Tentativa de recuperação...')
          initMercadoPago().catch(() => {
            showToast('Erro persistente no carregamento. Recarregue a página.', 'error')
          })
        }, 2000)
      })
    }, 500) // Menor timeout já que elementos já existem
  } else {
    console.log('ℹ️ Aba cartão não ativa - MercadoPago será inicializado quando necessário')
  }
  
  // 4. Focus on PIX input if starting on PIX tab
  if (activeTab.value === 'pix') {
    setTimeout(focusPixInput, 1500)
  }
  
  // 5. Validate pre-filled form fields
  setTimeout(() => {
    console.log('🔍 Validando campos pré-preenchidos...')
    
    // Validate name if pre-filled
    if (formData.value.cardholderName && formData.value.cardholderName.trim().length >= 3) {
      setFieldValid('cardholderName')
      console.log('✅ Nome pré-preenchido validado')
    }
    
    // Validate email if pre-filled 
    if (formData.value.email && validateEmail(formData.value.email.trim())) {
      setFieldValid('email')
      console.log('✅ Email pré-preenchido validado')
    }
  }, 100)
  
  // 6. Log estatísticas iniciais do cache
  setTimeout(() => {
    const stats = paymentCache.getStats()
    console.log('📊 Sistema de cache ativo:', stats)
  }, 2000)
})

// Enhanced cleanup on unmount
onUnmounted(() => {
  console.log('🧹 Limpando sistema ao desmontar componente...')
  
  // Limpar polling e intervalos
  stopPixPolling()
  hideToast()
  
  // Clear all intervals
  if (countdownInterval) {
    clearInterval(countdownInterval)
    countdownInterval = null
  }
  
  // Limpar debouncing pendente
  debouncer.clear()
  
  // Limpeza inteligente de cache (manter configs estáticas)
  smartCacheCleanup('session_timeout')
  
  // Log estatísticas finais
  const finalStats = paymentCache.getStats()
  console.log('📊 Estatísticas finais do cache:', finalStats)
})

// Enhanced cleanup before page unload
const handleBeforeUnload = () => {
  stopPixPolling()
  if (countdownInterval) {
    clearInterval(countdownInterval)
    countdownInterval = null
  }
}

// Add event listeners with proper cleanup
window.addEventListener('beforeunload', handleBeforeUnload)

// Clean up event listeners on unmount
onUnmounted(() => {
  window.removeEventListener('beforeunload', handleBeforeUnload)
})
</script>

<style scoped>
.h-18 {
  height: 4.5rem;
}

.rounded-button {
  border-radius: 8px !important;
}

/* Enhanced animations and transitions */
.animate-fade-in {
  animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-pulse {
  animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.7;
  }
}

/* Enhanced progress bar animation */
.transition-all {
  transition: all 0.3s ease;
}

/* Enhanced button hover effects */
.hover\:scale-105:hover {
  transform: scale(1.05);
}

/* PIX status indicator animation */
@keyframes shimmer {
  0% {
    background-position: -200px 0;
  }
  100% {
    background-position: calc(200px + 100%) 0;
  }
}

.animate-shimmer {
  animation: shimmer 2s linear infinite;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  background-size: 200px 100%;
}

input[type="number"]::-webkit-outer-spin-button,
input[type="number"]::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

input[type="number"] {
  -moz-appearance: textfield;
}

#form-checkout__cardNumber iframe,
#form-checkout__expirationDate iframe,
#form-checkout__securityCode iframe {
  height: 48px !important;
  border: 1px solid #d1d5db !important;
  border-radius: 8px !important;
  padding: 0 16px !important;
  font-size: 14px !important;
}

#form-checkout__cardNumber iframe:focus,
#form-checkout__expirationDate iframe:focus, 
#form-checkout__securityCode iframe:focus {
  border-color: #16a34a !important;
  box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.2) !important;
}

.mp-form-control {
  position: relative;
}

.mp-form-control iframe {
  width: 100% !important;
  height: 48px !important;
  border: 1px solid #d1d5db !important;
  border-radius: 8px !important;
  padding: 0 !important;
}
</style>