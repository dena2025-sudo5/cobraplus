<script setup>
import { nextTick, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const recovery = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

const toggleRecovery = async () => {
    recovery.value ^= true;

    await nextTick();

    if (recovery.value) {
        document.getElementById('recovery_code')?.focus();
        form.code = '';
    } else {
        document.getElementById('code')?.focus();
        form.recovery_code = '';
    }
};

const submit = () => {
    form.post(route('two-factor.login'));
};
</script>

<template>
    <Head title="Autenticação 2FA - CobraPLus" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="flex justify-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-mobile-alt text-white text-2xl"></i>
                    </div>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-gray-900">Autenticação 2FA</h2>
                <p class="mt-2 text-sm text-gray-600">
                    <span v-if="! recovery">
                        Confirme o acesso digitando o código de autenticação do seu aplicativo
                    </span>
                    <span v-else>
                        Confirme o acesso digitando um dos códigos de recuperação de emergência
                    </span>
                </p>
            </div>

            <!-- Form Card -->
            <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-xl border border-white/50 p-8">
                <form @submit.prevent="submit" class="space-y-6">
                    <div v-if="! recovery">
                        <InputLabel for="code" value="Código" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="code"
                                v-model="form.code"
                                type="text"
                                inputmode="numeric"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors bg-gray-50 focus:bg-white text-center text-lg tracking-widest"
                                placeholder="000 000"
                                autofocus
                                autocomplete="one-time-code"
                            />
                            <i class="fas fa-key absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors.code" />
                    </div>

                    <div v-else>
                        <InputLabel for="recovery_code" value="Código de Recuperação" class="text-gray-700 font-medium" />
                        <div class="mt-2 relative">
                            <TextInput
                                id="recovery_code"
                                v-model="form.recovery_code"
                                type="text"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-colors bg-gray-50 focus:bg-white"
                                placeholder="Digite o código de recuperação"
                                autocomplete="one-time-code"
                            />
                            <i class="fas fa-life-ring absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <InputError class="mt-2" :message="form.errors.recovery_code" />
                    </div>

                    <div class="flex items-center justify-between">
                        <button
                            type="button"
                            class="text-sm text-purple-600 hover:text-purple-500 underline cursor-pointer"
                            @click.prevent="toggleRecovery"
                        >
                            <span v-if="! recovery">
                                Usar código de recuperação
                            </span>
                            <span v-else>
                                Usar código de autenticação
                            </span>
                        </button>
                    </div>

                    <div>
                        <PrimaryButton 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition-all duration-200"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }" 
                            :disabled="form.processing"
                        >
                            <i v-if="form.processing" class="fas fa-spinner fa-spin mr-2"></i>
                            <i v-else class="fas fa-sign-in-alt mr-2"></i>
                            {{ form.processing ? 'Verificando...' : 'Entrar' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>