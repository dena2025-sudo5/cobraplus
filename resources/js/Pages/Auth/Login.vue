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

defineProps({
    canResetPassword: {
        type: Boolean,
        default: false
    },
    status: {
        type: String,
        default: ''
    },
    errors: {
        type: Object,
        default: () => ({})
    }
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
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
                form.recaptcha_token = await executeRecaptcha('login');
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
    
    form.transform(data => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post('/login', {
        onFinish: () => {
            form.reset('password');
            // Resetar reCAPTCHA v2 após cada tentativa (sucesso ou erro)
            if (recaptchaVersion.value === 'v2' && recaptchaV2Ref.value) {
                recaptchaV2Ref.value.reset();
                form.recaptcha_token = '';
            }
        },
    });
};
</script>

<template>
    <Head :title="'Entrar - ' + appName" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="flex justify-center">
                    <div class="w-16 h-16 bg-white rounded-xl flex items-center justify-center shadow-lg">
                      <img :src="logoUrl" :alt="appName + ' Logo'" class="w-12 h-12" />
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">Entrar no {{ appName }}</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Acesse sua conta para gerenciar seu negócio
                </p>
            </div>

            <!-- Form Card -->
            <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/50 p-8">
                <div v-if="status && status.length > 0" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl">
                    <p class="text-sm text-green-600 font-medium">{{ status }}</p>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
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
                        <InputError class="mt-2" :message="form.errors?.email || ''" />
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
                                autocomplete="current-password"
                            />
                            <i class="fas fa-lock absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors?.password || ''" />
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center">
                            <Checkbox v-model:checked="form.remember" name="remember" class="rounded" />
                            <span class="ml-2 text-sm text-gray-600">Lembrar de mim</span>
                        </label>

                        <Link
                            v-if="canResetPassword"
                            href="/forgot-password"
                            class="text-sm font-medium text-emerald-600 hover:text-emerald-500 transition-colors"
                        >
                            Esqueci a senha
                        </Link>
                    </div>

                    <!-- reCAPTCHA - Renderização condicional baseada na versão -->
                    <div v-if="recaptchaEnabled">
                        <!-- reCAPTCHA v3 - Invisível -->
                        <div v-if="recaptchaVersion === 'v3'">
                            <ReCaptcha ref="recaptchaRef" action="login" show-status />
                            <InputError :message="form.errors.recaptcha_token" class="mt-2" />
                        </div>
                        
                        <!-- reCAPTCHA v2 - Checkbox -->
                        <div v-else-if="recaptchaVersion === 'v2'">
                            <ReCaptchaV2 ref="recaptchaV2Ref" action="login" show-status />
                            <InputError :message="form.errors.recaptcha_token" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <PrimaryButton 
                            class="w-full flex justify-center py-3 px-4 border-2 border-emerald-400 hover:border-emerald-300 rounded-xl shadow-lg text-sm font-medium text-white bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-300 transform hover:scale-[1.02] hover:shadow-2xl hover:shadow-emerald-500/50 active:scale-[0.98] relative overflow-hidden group"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }" 
                            :disabled="form.processing"
                        >
                            <span class="absolute inset-0 w-full h-full bg-gradient-to-r from-white/0 via-white/20 to-white/0 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></span>
                            <span class="relative flex items-center">
                                <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                                <i v-else class="fas fa-sign-in-alt mr-2"></i>
                                {{ form.processing ? 'Entrando...' : 'Entrar' }}
                            </span>
                        </PrimaryButton>
                    </div>
                </form>

                <!-- Register Link -->
                <div class="mt-6 text-center">
                    <p class="text-sm text-gray-600">
                        Não tem uma conta? 
                        <Link href="/register" class="font-medium text-emerald-600 hover:text-emerald-500 transition-colors">
                            Cadastre-se grátis
                        </Link>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
