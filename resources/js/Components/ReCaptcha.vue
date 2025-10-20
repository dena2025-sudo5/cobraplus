<template>
  <div>
    <!-- reCAPTCHA v3 é invisível, mas vamos mostrar um status se necessário -->
    <div v-if="showStatus && recaptchaLoaded" class="text-xs text-gray-500 mt-1">
      <i class="fas fa-shield-alt mr-1 text-green-500"></i>
      Protegido por reCAPTCHA
    </div>
    <div v-else-if="showStatus && !recaptchaLoaded" class="text-xs text-red-500 mt-1">
      <i class="fas fa-exclamation-triangle mr-1"></i>
      Erro ao carregar reCAPTCHA
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useReCaptcha } from 'vue-recaptcha-v3';

// Props
const props = defineProps({
  action: {
    type: String,
    default: 'submit'
  },
  showStatus: {
    type: Boolean,
    default: false
  }
});

// Emits
const emit = defineEmits(['token', 'error']);

// Refs
const recaptchaLoaded = ref(false);

// Use reCAPTCHA v3
let executeRecaptcha, captchaReady;
try {
  const result = useReCaptcha();
  executeRecaptcha = result.executeRecaptcha;
  captchaReady = result.recaptchaLoaded;
} catch (error) {
  console.error('Erro ao inicializar useReCaptcha:', error);
  emit('error', 'Falha na inicialização do reCAPTCHA');
}

// Métodos
const executeReCaptcha = async () => {
  try {
    if (!executeRecaptcha) {
      throw new Error('Função executeRecaptcha não está disponível');
    }
    
    if (!captchaReady || !captchaReady.value) {
      throw new Error('reCAPTCHA não está carregado');
    }
    const token = await executeRecaptcha(props.action);
    
    if (token) {
      emit('token', token);
      return token;
    } else {
      throw new Error('Falha ao obter token reCAPTCHA');
    }
  } catch (error) {
    console.error('❌ Erro reCAPTCHA:', error);
    emit('error', error.message);
    throw error;
  }
};

// Função para verificar se o Google reCAPTCHA está realmente carregado
const checkGoogleRecaptchaLoaded = () => {
  try {
    // Verificar se o objeto global do Google reCAPTCHA existe
    if (window.grecaptcha && window.grecaptcha.ready && window.grecaptcha.execute) {
      return true;
    }
    return false;
  } catch (error) {
    console.error('Erro ao verificar Google reCAPTCHA:', error);
    return false;
  }
};

// Watcher para quando o reCAPTCHA carrega
const checkRecaptchaReady = () => {
  try {
    // Tentar a verificação padrão do vue-recaptcha-v3
    if (captchaReady && captchaReady.value) {
      recaptchaLoaded.value = true;
      return;
    }
    
    // Verificação alternativa: checar se o Google script está carregado
    if (checkGoogleRecaptchaLoaded() && executeRecaptcha) {
      recaptchaLoaded.value = true;
      return;
    }
  } catch (error) {
    console.error('Erro ao verificar status do reCAPTCHA:', error);
  }
};

onMounted(() => {
  // Verificar se já está carregado
  checkRecaptchaReady();
  
  let attempts = 0;
  const maxAttempts = 30; // 3 segundos (30 * 100ms)
  
  // Verificar periodicamente se carregou
  const interval = setInterval(() => {
    attempts++;
    checkRecaptchaReady();
    
    if (recaptchaLoaded.value || attempts >= maxAttempts) {
      clearInterval(interval);
    }
  }, 100);
});

// Expor método para o componente pai
defineExpose({
  executeReCaptcha
});
</script>