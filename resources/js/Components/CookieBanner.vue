<template>
  <transition
    enter-active-class="ease-out duration-300"
    enter-from-class="translate-y-full opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="ease-in duration-200"
    leave-from-class="translate-y-0 opacity-100"
    leave-to-class="translate-y-full opacity-0"
  >
    <div
      v-if="shouldShowBanner && showBanner"
      ref="banner"
      data-testid="cookie-banner"
      class="fixed bottom-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-sm border-t border-emerald-200 shadow-lg"
      role="dialog"
      aria-labelledby="cookie-banner-title"
      aria-describedby="cookie-banner-description"
      tabindex="-1"
    >
      <div class="max-w-7xl mx-auto px-4 py-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <!-- Ícone e Texto -->
          <div class="flex items-start lg:items-center gap-3 flex-1">
            <div class="flex-shrink-0">
              <div class="w-10 h-10 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-md">
                <i class="fas fa-cookie-bite text-white text-lg" aria-hidden="true"></i>
              </div>
            </div>
            
            <div class="flex-1 min-w-0">
              <h3 id="cookie-banner-title" class="text-sm font-semibold text-gray-900 mb-1">
                Cookies e Privacidade
              </h3>
              <p id="cookie-banner-description" class="text-sm text-gray-600 leading-relaxed">
                Utilizamos cookies para melhorar sua experiência, personalizar conteúdo e analisar nosso tráfego. 
                Ao continuar navegando, você concorda com nossa política de cookies.
                <span class="inline-flex gap-1 ml-1">
                  <Link
                    :href="route('policy.show')"
                    class="text-emerald-600 hover:text-emerald-700 underline font-medium transition-colors"
                    tabindex="0"
                    @keydown.enter="$event.target.click()"
                  >
                    Política de Privacidade
                  </Link>
                  <span class="text-gray-400">e</span>
                  <Link
                    :href="route('terms.show')"
                    class="text-emerald-600 hover:text-emerald-700 underline font-medium transition-colors"
                    tabindex="0"
                    @keydown.enter="$event.target.click()"
                  >
                    Termos de Serviço
                  </Link>
                </span>
              </p>
            </div>
          </div>

          <!-- Botões -->
          <div class="flex flex-col sm:flex-row gap-3 lg:flex-shrink-0">
            <button
              ref="acceptButton"
              data-testid="cookie-accept-button"
              @click="acceptCookies"
              :disabled="isLoading"
              class="px-6 py-2.5 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white font-medium rounded-xl hover:from-emerald-600 hover:to-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition-all duration-200 shadow-md hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
              aria-describedby="cookie-banner-description"
            >
              <i 
                :class="isLoading ? 'fas fa-spinner fa-spin' : 'fas fa-check'" 
                class="text-sm" 
                aria-hidden="true"
              ></i>
              <span>{{ isLoading ? 'Processando...' : 'Aceitar Cookies' }}</span>
            </button>
          </div>
        </div>

        <!-- Mensagem de erro (se houver) -->
        <transition
          enter-active-class="ease-out duration-200"
          enter-from-class="opacity-0 -translate-y-2"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="ease-in duration-150"
          leave-from-class="opacity-100 translate-y-0"
          leave-to-class="opacity-0 -translate-y-2"
        >
          <div
            v-if="errorMessage"
            class="mt-3 p-3 bg-red-50 border border-red-200 rounded-lg"
            role="alert"
            aria-live="polite"
          >
            <div class="flex items-center gap-2">
              <i class="fas fa-exclamation-triangle text-red-500 text-sm" aria-hidden="true"></i>
              <p class="text-sm text-red-700">{{ errorMessage }}</p>
            </div>
          </div>
        </transition>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { usePage, Link } from '@inertiajs/vue3'

// Props reativas do Inertia
const page = usePage()

// Estado local
const showBanner = ref(false)
const isLoading = ref(false)
const errorMessage = ref('')

// Refs para elementos
const banner = ref(null)
const acceptButton = ref(null)

// Computed para verificar se deve mostrar o banner
const shouldShowBanner = computed(() => {
  return page.props.cookieConsent?.show_banner === true
})

// Função para aceitar cookies
const acceptCookies = async () => {
  if (isLoading.value) return

  try {
    isLoading.value = true
    errorMessage.value = ''

    // Fazer requisição POST para aceitar cookies
    const response = await window.axios.post(route('cookie-consent.accept'))

    if (response.data.success) {
      // Sucesso - esconder banner suavemente
      showBanner.value = false
      
      // Opcionalmente, pode atualizar as props do Inertia
      page.props.cookieConsent.show_banner = false
    } else {
      throw new Error('Resposta inválida do servidor')
    }
  } catch (error) {
    console.error('Erro ao aceitar cookies:', error)
    
    // Definir mensagem de erro apropriada
    if (error.response?.status === 429) {
      errorMessage.value = 'Muitas tentativas. Tente novamente em alguns instantes.'
    } else if (error.response?.status >= 500) {
      errorMessage.value = 'Erro interno do servidor. Tente novamente.'
    } else {
      errorMessage.value = 'Erro ao processar solicitação. Tente novamente.'
    }

    // Limpar erro após 5 segundos
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  } finally {
    isLoading.value = false
  }
}

// Gerenciar teclado para acessibilidade
const handleKeydown = (event) => {
  if (!shouldShowBanner.value || !showBanner.value) return

  // ESC para focar no botão de aceitar (já que não há botão de fechar)
  if (event.key === 'Escape') {
    event.preventDefault()
    acceptButton.value?.focus()
  }

  // Tab trap - manter foco dentro do banner
  if (event.key === 'Tab') {
    const focusableElements = banner.value?.querySelectorAll(
      'button, [href], [tabindex]:not([tabindex="-1"])'
    )
    
    if (focusableElements && focusableElements.length > 0) {
      const firstElement = focusableElements[0]
      const lastElement = focusableElements[focusableElements.length - 1]

      if (event.shiftKey) {
        // Shift + Tab - voltar
        if (document.activeElement === firstElement) {
          event.preventDefault()
          lastElement.focus()
        }
      } else {
        // Tab - avançar
        if (document.activeElement === lastElement) {
          event.preventDefault()
          firstElement.focus()
        }
      }
    }
  }
}

// Lifecycle
onMounted(async () => {
  // Verificar se deve mostrar o banner
  if (shouldShowBanner.value) {
    showBanner.value = true
    
    // Aguardar renderização e focar no botão de aceitar
    await nextTick()
    setTimeout(() => {
      acceptButton.value?.focus()
    }, 300) // Aguardar animação
  }

  // Adicionar listener de teclado
  document.addEventListener('keydown', handleKeydown)
})

// Cleanup
import { onUnmounted } from 'vue'
onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown)
})
</script>