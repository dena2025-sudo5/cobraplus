<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const page = usePage();
const seo = computed(() => page.props.seo || {});
const appName = computed(() => seo.value.app_name || 'CobraPLus');
const logoUrl = computed(() => seo.value.logo_url || '/images/logo.png');
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import ReCaptcha from '@/Components/ReCaptcha.vue';
import ReCaptchaV2 from '@/Components/ReCaptchaV2.vue';
import { useReCaptcha } from 'vue-recaptcha-v3';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    terms: false,
    recaptcha_token: '',
});

const recaptchaRef = ref(null);
const recaptchaV2Ref = ref(null);

const recaptchaConfig = computed(() => page.props.recaptcha || {});
const recaptchaEnabled = computed(() => recaptchaConfig.value.enabled && recaptchaConfig.value.site_key);
const recaptchaVersion = computed(() => recaptchaConfig.value.version || 'v3');

// Capturar funções reCAPTCHA v3 no setup (apenas se versão for v3)
let executeRecaptcha = null;
let recaptchaLoaded = null;
try {
    if (recaptchaEnabled.value && recaptchaVersion.value === 'v3') {
        const recaptcha = useReCaptcha();
        if (recaptcha) {
            executeRecaptcha = recaptcha.executeRecaptcha;
            recaptchaLoaded = recaptcha.recaptchaLoaded;
        }
    }
} catch (error) {
    console.warn('reCAPTCHA v3 não disponível no setup:', error);
}

const submit = async () => {
    // Lidar com reCAPTCHA conforme versão
    if (recaptchaEnabled.value) {
        try {
            if (recaptchaVersion.value === 'v3' && executeRecaptcha && recaptchaLoaded) {
                // reCAPTCHA v3 - invisível
                await recaptchaLoaded();
                form.recaptcha_token = await executeRecaptcha('register');
                
                if (!form.recaptcha_token) {
                    console.error('Falha ao gerar token reCAPTCHA v3');
                    return;
                }
            } else if (recaptchaVersion.value === 'v2' && recaptchaV2Ref.value) {
                // reCAPTCHA v2 - checkbox
                form.recaptcha_token = await recaptchaV2Ref.value.execute();
            }
        } catch (error) {
            console.error('Erro ao obter token reCAPTCHA:', error);
            // Para v2, mostrar erro ao usuário
            if (recaptchaVersion.value === 'v2') {
                form.setError('recaptcha_token', 'Por favor, complete a verificação reCAPTCHA');
                return;
            }
        }
    }
    
    form.post('/register', {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
            // Resetar reCAPTCHA v2 após cada tentativa (sucesso ou erro)
            if (recaptchaVersion.value === 'v2' && recaptchaV2Ref.value) {
                recaptchaV2Ref.value.reset();
                form.recaptcha_token = '';
            }
        },
        onSuccess: () => {
            window.location.href = '/verification/whatsapp';
        }
    });
};
</script>

<template>
    <Head :title="'Cadastro - ' + appName" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="flex justify-center">
                    <div class="w-16 h-16 bg-white rounded-xl flex items-center justify-center shadow-lg">
                      <img :src="logoUrl" :alt="appName + ' Logo'" class="w-12 h-12" />
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">Criar Conta</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Comece sua jornada empresarial conosco
                </p>
            </div>

            <!-- Form Card -->
            <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/50 p-8">
                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <InputLabel for="name" value="Nome Completo" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors bg-gray-50 focus:bg-white"
                                placeholder="Digite seu nome completo"
                                required
                                autocomplete="name"
                            />
                            <i class="fas fa-user absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="email" value="Email" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors bg-gray-50 focus:bg-white"
                                placeholder="Digite seu email"
                                required
                                autocomplete="username"
                            />
                            <i class="fas fa-envelope absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="phone" value="WhatsApp (com DDD)" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="phone"
                                v-model="form.phone"
                                type="text"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors bg-gray-50 focus:bg-white"
                                placeholder="Ex: +5511999887766 ou 11999887766"
                                required
                                autocomplete="tel"
                            />
                            <i class="fab fa-whatsapp absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            <i class="fas fa-info-circle text-emerald-500 mr-1"></i>
                            Número usado para verificação via WhatsApp
                        </p>
                        <InputError class="mt-2" :message="form.errors.phone" />
                    </div>

                    <div>
                        <InputLabel for="password" value="Senha" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="password"
                                v-model="form.password"
                                type="password"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors bg-gray-50 focus:bg-white"
                                placeholder="Digite sua senha"
                                required
                                autocomplete="new-password"
                            />
                            <i class="fas fa-lock absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div>
                        <InputLabel for="password_confirmation" value="Confirmar Senha" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors bg-gray-50 focus:bg-white"
                                placeholder="Confirme sua senha"
                                required
                                autocomplete="new-password"
                            />
                            <i class="fas fa-lock absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors.password_confirmation" />
                    </div>

                    <div class="flex items-start">
                        <Checkbox v-model:checked="form.terms" name="terms" class="rounded mt-1" />
                        <div class="ml-3">
                            <p class="text-sm text-gray-600">
                                Eu aceito os 
                                <Link href="/terms-of-service" class="text-emerald-600 hover:text-emerald-500 transition-colors">
                                    Termos de Serviço
                                </Link> 
                                e a
                                <Link href="/privacy-policy" class="text-emerald-600 hover:text-emerald-500 transition-colors">
                                    Política de Privacidade
                                </Link>
                            </p>
                        </div>
                    </div>
                    <InputError class="mt-2" :message="form.errors.terms" />

                    <!-- reCAPTCHA - Renderização condicional baseada na versão -->
                    <div v-if="recaptchaEnabled">
                        <!-- reCAPTCHA v3 - Invisível -->
                        <div v-if="recaptchaVersion === 'v3'">
                            <ReCaptcha ref="recaptchaRef" action="register" show-status />
                            <InputError :message="form.errors.recaptcha_token" class="mt-2" />
                        </div>
                        
                        <!-- reCAPTCHA v2 - Checkbox -->
                        <div v-else-if="recaptchaVersion === 'v2'">
                            <ReCaptchaV2 ref="recaptchaV2Ref" action="register" show-status />
                            <InputError :message="form.errors.recaptcha_token" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <PrimaryButton 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }" 
                            :disabled="form.processing"
                        >
                            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-user-plus mr-2"></i>
                            {{ form.processing ? 'Criando conta...' : 'Criar Conta' }}
                        </PrimaryButton>
                    </div>
                </form>

                <!-- Login Link -->
                <div class="mt-6 text-center">
                    <p class="text-sm text-gray-600">
                        Já tem uma conta? 
                        <Link href="/login" class="font-medium text-emerald-600 hover:text-emerald-500 transition-colors">
                            Faça login
                        </Link>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
