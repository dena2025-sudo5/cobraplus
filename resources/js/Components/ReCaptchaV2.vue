<template>
  <div v-if="enabled && version === 'v2'" class="recaptcha-v2-container">
    <div :id="widgetId"></div>
    
    <div v-if="showStatus && isVerified" class="mt-2 flex items-center text-sm text-green-600">
      <i class="fas fa-check-circle mr-1"></i>
      Verificado com sucesso
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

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

const emit = defineEmits(['verified', 'error', 'expired']);

const page = usePage();
const widgetId = ref(`recaptcha-${Math.random().toString(36).substr(2, 9)}`);
const token = ref('');
const isVerified = ref(false);
let widgetInstance = null;
let scriptLoaded = false;

const recaptchaConfig = computed(() => page.props.recaptcha || {});
const siteKey = computed(() => recaptchaConfig.value.site_key);
const version = computed(() => recaptchaConfig.value.version || 'v3');
const enabled = computed(() => recaptchaConfig.value.enabled);

onMounted(async () => {
  if (enabled.value && version.value === 'v2' && siteKey.value) {
    await loadGoogleRecaptchaScript();
    renderWidget();
  }
});

onBeforeUnmount(() => {
  if (widgetInstance !== null && window.grecaptcha) {
    try {
      window.grecaptcha.reset(widgetInstance);
    } catch (error) {
      console.error('Erro ao destruir reCAPTCHA v2:', error);
    }
  }
});

async function loadGoogleRecaptchaScript() {
  if (scriptLoaded || window.grecaptcha) {
    scriptLoaded = true;
    return;
  }

  return new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://www.google.com/recaptcha/api.js?render=explicit';
    script.async = true;
    script.defer = true;
    script.onload = () => {
      scriptLoaded = true;
      resolve();
    };
    script.onerror = reject;
    document.head.appendChild(script);
  });
}

function renderWidget() {
  if (!window.grecaptcha || !window.grecaptcha.render) {
    setTimeout(renderWidget, 100);
    return;
  }

  try {
    widgetInstance = window.grecaptcha.render(widgetId.value, {
      sitekey: siteKey.value,
      callback: handleVerified,
      'expired-callback': handleExpired,
      'error-callback': handleError
    });
  } catch (error) {
    console.error('Erro ao renderizar reCAPTCHA v2:', error);
    emit('error', error);
  }
}

function handleVerified(recaptchaToken) {
  token.value = recaptchaToken;
  isVerified.value = true;
  emit('verified', recaptchaToken);
}

function handleError(error) {
  token.value = '';
  isVerified.value = false;
  console.error('Erro no reCAPTCHA v2:', error);
  emit('error', error);
}

function handleExpired() {
  token.value = '';
  isVerified.value = false;
  emit('expired');
}

function execute() {
  return new Promise((resolve, reject) => {
    if (!enabled.value) {
      resolve('');
      return;
    }
    
    if (version.value === 'v2' && isVerified.value && token.value) {
      resolve(token.value);
    } else {
      reject(new Error('Por favor, complete a verificação reCAPTCHA'));
    }
  });
}

function reset() {
  if (widgetInstance !== null && window.grecaptcha) {
    try {
      window.grecaptcha.reset(widgetInstance);
      token.value = '';
      isVerified.value = false;
    } catch (error) {
      console.error('Erro ao resetar reCAPTCHA v2:', error);
    }
  }
}

defineExpose({
  execute,
  reset,
  token,
  isVerified
});

watch(isVerified, (newVal) => {
  if (props.showStatus) {
    console.log('reCAPTCHA Status:', newVal ? 'Verificado' : 'Não verificado');
  }
});
</script>

<style scoped>
.recaptcha-v2-container {
  display: inline-block;
}
</style>
