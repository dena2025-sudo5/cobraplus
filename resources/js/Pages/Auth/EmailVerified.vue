<script setup>
import { onMounted } from 'vue';

const props = defineProps({
    user: Object,
    redirect_to: String,
});

const redirectToDashboard = () => {
    if (props.redirect_to) {
        console.log('[EmailVerified] Redirecionando para:', props.redirect_to);
        window.location.href = props.redirect_to;
    } else {
        console.log('[EmailVerified] Redirecionando para dashboard padrão');
        window.location.href = '/dashboard';
    }
};

onMounted(() => {
    console.log('[EmailVerified] Email verificado com sucesso! Redirecionando...');
    
    // Redirecionar após 3 segundos
    setTimeout(redirectToDashboard, 3000);
});
</script>

<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
        <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
            <div class="text-center">
                <!-- Ícone de sucesso -->
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 mb-4">
                    <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                
                <!-- Título -->
                <h1 class="text-2xl font-bold text-gray-900 mb-2">
                    ✅ Email Verificado com Sucesso!
                </h1>
                
                <!-- Mensagem -->
                <p class="text-gray-600 mb-6">
                    Olá <strong>{{ user.name }}</strong>! Seu endereço de email 
                    <strong>{{ user.email }}</strong> foi verificado com sucesso.
                </p>
                
                <!-- Indicador de redirecionamento -->
                <div class="bg-green-50 border border-green-200 rounded-md p-4 mb-4">
                    <div class="flex items-center justify-center">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700">
                                Redirecionando para o dashboard em 3 segundos...
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Botão manual -->
                <button 
                    @click="redirectToDashboard"
                    class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    Ir para o Dashboard Agora
                </button>
            </div>
        </div>
    </div>
</template>