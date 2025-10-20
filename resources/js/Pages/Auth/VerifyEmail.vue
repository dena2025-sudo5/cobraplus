<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import axios from 'axios';

const props = defineProps({
    status: String,
    email_already_sent: {
        type: Boolean,
        default: false
    },
});

const form = useForm({});
const isVerified = ref(false);
const isChecking = ref(false);
const verificationCheckInterval = ref(null);
const showSuccessMessage = ref(false);

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');

// Configuração do polling - simplificada
const pollingInterval = 3000; // 3 segundos
const maxConsecutiveErrors = 5;
let consecutiveErrors = 0;

// Função simplificada para verificar status de verificação
const checkVerificationStatus = async () => {
    if (isChecking.value) {
        return;
    }
    
    try {
        isChecking.value = true;
        
        const response = await axios.get('/api/email/verification-status', {
            timeout: 10000,
            headers: {
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache'
            }
        });
        
        if (response.data.verified) {
            isVerified.value = true;
            showSuccessMessage.value = true;
            
            // Limpar intervalo
            if (verificationCheckInterval.value) {
                clearInterval(verificationCheckInterval.value);
                verificationCheckInterval.value = null;
            }
            
            // Redirecionar após 3 segundos
            setTimeout(() => {
                router.visit('/dashboard');
            }, 3000);
        }
        
        // Reset contador de erros em caso de sucesso
        consecutiveErrors = 0;
        
    } catch (error) {
        consecutiveErrors++;
        
        // Para erros 401, deixar o bootstrap.js interceptor lidar com isso
        // Não precisamos de lógica especial aqui
        
        // Verificar se excedeu o limite de erros consecutivos
        if (consecutiveErrors >= maxConsecutiveErrors) {
            // Parar polling temporariamente
            if (verificationCheckInterval.value) {
                clearInterval(verificationCheckInterval.value);
                verificationCheckInterval.value = null;
            }
            
            // Reagendar após delay maior
            setTimeout(() => {
                consecutiveErrors = 0; // Reset contador
                if (!isVerified.value) {
                    startPolling();
                }
            }, 30000); // 30 segundos
        }
        
    } finally {
        isChecking.value = false;
    }
};

// Função simplificada para iniciar polling
const startPolling = () => {
    if (verificationCheckInterval.value) {
        clearInterval(verificationCheckInterval.value);
    }
    
    verificationCheckInterval.value = setInterval(async () => {
        if (!isVerified.value) {
            await checkVerificationStatus();
        }
    }, pollingInterval);
};

// Inicialização simplificada quando componente montar
onMounted(async () => {
    // Pequena pausa para garantir que a página esteja totalmente carregada
    await new Promise(resolve => setTimeout(resolve, 500));
    
    // Verificar imediatamente
    await checkVerificationStatus();
    
    // Iniciar polling se ainda não verificado
    if (!isVerified.value) {
        startPolling();
    }
});

// Limpar interval quando componente desmontar
onUnmounted(() => {
    if (verificationCheckInterval.value) {
        clearTimeout(verificationCheckInterval.value);
        clearInterval(verificationCheckInterval.value);
        verificationCheckInterval.value = null;
    }
});
</script>

<template>
    <Head title="Verificar Email - CobraPLus" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="flex justify-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-envelope-open text-white text-2xl"></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">Verificar Email</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Obrigado por se cadastrar! Verificamos seu email para garantir a segurança.
                </p>
            </div>

            <!-- Content Card -->
            <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/50 p-8">
                <!-- Success Message -->
                <div v-if="showSuccessMessage" class="mb-6 p-6 bg-green-50 border border-green-200 rounded-xl text-center">
                    <div class="flex flex-col items-center space-y-3">
                        <div class="w-16 h-16 bg-green-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-white text-2xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-green-800 mb-2">✅ Email Verificado com Sucesso!</h3>
                            <p class="text-sm text-green-600">
                                Seu email foi verificado com sucesso. Redirecionando para o dashboard...
                            </p>
                        </div>
                        <div class="flex items-center space-x-2 text-sm text-green-600">
                            <i class="fas fa-spinner fa-spin"></i>
                            <span>Redirecionando em 3 segundos...</span>
                        </div>
                    </div>
                </div>

                <!-- Verification Link Sent Message -->
                <div v-else-if="verificationLinkSent" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 mr-3"></i>
                        <p class="text-sm text-green-600 font-medium">
                            Um novo link de verificação foi enviado para seu email!
                        </p>
                    </div>
                </div>

                <!-- Normal Content (hidden when verified) -->
                <div v-if="!showSuccessMessage" class="text-center space-y-6">
                    <div class="bg-blue-50 border border-blue-200 rounded-xl p-6">
                        <i class="fas fa-envelope-open text-blue-600 text-2xl mb-3"></i>
                        <p class="text-sm text-gray-700 leading-relaxed">
                            <span v-if="email_already_sent">
                                ✅ Email de verificação já foi enviado após a verificação do WhatsApp!
                                Verifique sua caixa de entrada para o link de verificação.
                            </span>
                            <span v-else>
                                Antes de continuar, verifique seu email para o link de verificação.
                                Se você não recebeu o email, clique no botão abaixo para reenviá-lo.
                            </span>
                        </p>
                        <!-- Status Indicator -->
                        <div class="mt-4 flex items-center justify-center space-x-2">
                            <div class="flex items-center space-x-2 text-sm text-blue-600">
                                <i class="fas fa-clock" v-if="!isChecking"></i>
                                <i class="fas fa-sync fa-spin" v-else></i>
                                <span>{{ isChecking ? 'Verificando status...' : 'Aguardando verificação' }}</span>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submit">
                        <PrimaryButton 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-all duration-200"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }" 
                            :disabled="form.processing"
                        >
                            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-paper-plane mr-2"></i>
                            {{ form.processing ? 'Reenviando...' : 'Reenviar Email' }}
                        </PrimaryButton>
                    </form>

                    <!-- Logout Link -->
                    <div class="pt-4 border-t border-gray-200">
                        <p class="text-sm text-gray-600">
                            Email incorreto? 
                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="font-medium text-emerald-600 hover:text-emerald-500 transition-colors"
                            >
                                Sair e tentar novamente
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>