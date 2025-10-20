<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    phone: String,
    verification_status: String,
    can_resend: Boolean,
});

const form = useForm({
    code: '',
});

const resendForm = useForm({});

const isResending = ref(false);
const countdown = ref(0);
const countdownInterval = ref(null);
const canResend = ref(props.can_resend);

// Função para verificar código
const submitCode = () => {
    form.post('/verification/whatsapp/confirm', {
        preserveScroll: true,
        onSuccess: (page) => {
            // Se bem-sucedido, redirecionar para verificação de email
            if (page.props.success) {
                window.location.href = '/verification/email';
            }
        },
        onError: (errors) => {
            form.reset('code');
        }
    });
};

// Função para reenviar código
const resendCode = () => {
    if (!canResend.value || isResending.value) return;
    
    isResending.value = true;
    resendForm.post('/verification/whatsapp/resend', {
        preserveScroll: true,
        onSuccess: () => {
            startCountdown();
        },
        onFinish: () => {
            isResending.value = false;
        }
    });
};

// Iniciar countdown para reenvio
const startCountdown = () => {
    countdown.value = 60;
    canResend.value = false;
    
    countdownInterval.value = setInterval(() => {
        countdown.value--;
        if (countdown.value <= 0) {
            clearInterval(countdownInterval.value);
            canResend.value = true;
        }
    }, 1000);
};

// Polling para verificar status
const checkStatus = async () => {
    try {
        const response = await fetch('/verification/status', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            credentials: 'same-origin'
        });
        
        if (response.ok) {
            const data = await response.json();
            if (data.whatsapp_verified) {
                window.location.href = '/verification/email';
            }
        }
    } catch (error) {
        console.error('Erro ao verificar status:', error);
    }
};

// Auto-focus no input do código
const codeInput = ref(null);

onMounted(() => {
    if (codeInput.value) {
        codeInput.value.focus();
    }
    
    // Polling a cada 5 segundos
    const pollInterval = setInterval(checkStatus, 5000);
    
    // Cleanup
    onUnmounted(() => {
        clearInterval(pollInterval);
        if (countdownInterval.value) {
            clearInterval(countdownInterval.value);
        }
    });
});
</script>

<template>
    <Head title="Verificar WhatsApp - CobraPLus" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="flex justify-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-green-600 rounded-2xl flex items-center justify-center shadow-lg">
                        <i class="fab fa-whatsapp text-white text-2xl"></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">Verificar WhatsApp</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Enviamos um código de 6 dígitos para
                </p>
                <p class="text-lg font-medium text-green-600">{{ phone }}</p>
            </div>

            <!-- Verification Card -->
            <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/50 p-8">
                <!-- Progress Indicator -->
                <div class="mb-6">
                    <div class="flex items-center">
                        <div class="flex items-center text-green-600">
                            <div class="flex-shrink-0 w-8 h-8 bg-green-600 rounded-full flex items-center justify-center">
                                <i class="fab fa-whatsapp text-white text-sm"></i>
                            </div>
                            <div class="ml-2 text-sm font-medium">WhatsApp</div>
                        </div>
                        <div class="flex-1 mx-4 h-1 bg-gray-200 rounded-full">
                            <div class="h-1 bg-green-600 rounded-full w-1/2"></div>
                        </div>
                        <div class="flex items-center text-gray-400">
                            <div class="flex-shrink-0 w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center">
                                <i class="fas fa-envelope text-gray-400 text-sm"></i>
                            </div>
                            <div class="ml-2 text-sm">Email</div>
                        </div>
                    </div>
                </div>

                <!-- Form -->
                <form @submit.prevent="submitCode" class="space-y-6">
                    <div>
                        <InputLabel for="code" value="Código de Verificação" class="text-gray-700 font-medium" />
                        <div class="mt-2">
                            <TextInput
                                id="code"
                                ref="codeInput"
                                v-model="form.code"
                                type="text"
                                maxlength="6"
                                pattern="[0-9]{6}"
                                class="block w-full px-4 py-4 text-center text-2xl font-mono border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors bg-gray-50 focus:bg-white tracking-widest"
                                placeholder="000000"
                                required
                                autocomplete="one-time-code"
                            />
                        </div>
                        <InputError class="mt-2" :message="form.errors.code" />
                    </div>

                    <!-- Instructions -->
                    <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-blue-400"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-blue-700">
                                    Verifique suas mensagens do WhatsApp e digite o código de 6 dígitos que enviamos.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div>
                        <PrimaryButton 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-all duration-200"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }" 
                            :disabled="form.processing || form.code.length !== 6"
                        >
                            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-check mr-2"></i>
                            {{ form.processing ? 'Verificando...' : 'Verificar Código' }}
                        </PrimaryButton>
                    </div>
                </form>

                <!-- Resend Section -->
                <div class="mt-6 text-center border-t pt-6">
                    <p class="text-sm text-gray-600 mb-3">
                        Não recebeu o código?
                    </p>
                    
                    <SecondaryButton 
                        @click="resendCode"
                        :disabled="!canResend || isResending"
                        class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-all duration-200"
                        :class="{ 'opacity-50 cursor-not-allowed': !canResend || isResending }"
                    >
                        <i v-if="isResending" class="fas fa-spinner fa-spin mr-2"></i>
                        <i v-else class="fab fa-whatsapp mr-2 text-green-500"></i>
                        
                        <span v-if="isResending">Reenviando...</span>
                        <span v-else-if="!canResend && countdown > 0">
                            Reenviar em {{ countdown }}s
                        </span>
                        <span v-else>Reenviar Código</span>
                    </SecondaryButton>
                    
                    <InputError class="mt-2" :message="resendForm.errors.message" />
                </div>

                <!-- Help Section -->
                <div class="mt-6 text-center">
                    <p class="text-xs text-gray-500">
                        <i class="fas fa-shield-alt text-green-500 mr-1"></i>
                        Seus dados estão protegidos e criptografados
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Estilos específicos para o input do código */
input[type="text"]::-webkit-outer-spin-button,
input[type="text"]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="text"] {
    -moz-appearance: textfield;
}
</style>