<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    faqs: {
        type: Array,
        default: () => [
            {
                question: "Como funciona o envio de lembretes pelo WhatsApp?",
                answer: "O sistema envia lembretes automáticos via WhatsApp para seus clientes antes e depois do vencimento. Você pode personalizar as mensagens e definir os intervalos de envio. É uma forma eficaz de reduzir a inadimplência mantendo um relacionamento cordial com o cliente."
            },
            {
                question: "Posso aceitar pagamentos via PIX?",
                answer: "Sim! Temos integração completa com PIX através do Mercado Pago. Seus clientes podem pagar instantaneamente via QR Code ou Pix Copia e Cola. O sistema confirma o pagamento automaticamente e atualiza o status da cobrança em tempo real."
            },
            {
                question: "Como reduzir a inadimplência dos meus clientes?",
                answer: "O CobraPLus oferece lembretes automáticos, múltiplas formas de pagamento, relatórios detalhados e comunicação facilitada via WhatsApp. Esses recursos em conjunto ajudam a reduzir significativamente a inadimplência, facilitando o pagamento para o cliente."
            },
            {
                question: "É possível integrar com meu sistema atual?",
                answer: "Sim, oferecemos API REST completa para integração com seu sistema existente. Você pode sincronizar clientes, cobranças e pagamentos automaticamente. Nossa equipe técnica oferece suporte completo durante a implementação."
            },
            {
                question: "Como funciona a cobrança de cartão de crédito?",
                answer: "Através da integração com Mercado Pago, seus clientes podem pagar com cartão de crédito de forma segura. Suportamos parcelamento e todas as principais bandeiras. O sistema processa o pagamento e atualiza o status automaticamente."
            },
            {
                question: "Quantos usuários podem acessar o sistema?",
                answer: "Nossos planos permitem múltiplos usuários com diferentes níveis de permissão. Você pode adicionar sua equipe e controlar o que cada pessoa pode visualizar e editar no sistema, mantendo a segurança dos dados."
            },
            {
                question: "Os dados ficam seguros na plataforma?",
                answer: "Absolutamente! Utilizamos criptografia SSL, backup automático, servidores seguros e conformidade com a LGPD. Seus dados e os de seus clientes estão protegidos com os mais altos padrões de segurança do mercado."
            },
            {
                question: "Como acompanhar o status dos pagamentos?",
                answer: "O dashboard oferece visão completa de todas as cobranças: pagas, pendentes, vencidas e em atraso. Você recebe notificações em tempo real sobre pagamentos e pode gerar relatórios detalhados para análise financeira."
            },
            {
                question: "Há limite de cobranças por mês?",
                answer: "Nossos planos possuem diferentes limites de cobranças mensais para atender desde pequenos negócios até grandes empresas. Você pode upgrader seu plano a qualquer momento conforme seu negócio cresce."
            },
            {
                question: "Como configurar o sistema pela primeira vez?",
                answer: "A configuração é simples e guiada! Após o cadastro, você importa seus clientes, configura as integrações de pagamento e define os templates de mensagens. Nossa equipe oferece suporte completo durante todo o processo de setup."
            }
        ]
    }
});

// Reactive state for controlling which FAQ is open
const openFaqIndex = ref(null);

// Computed property for the FAQs to use
const faqsToDisplay = computed(() => props.faqs);

// Function to toggle FAQ open/close
const toggleFaq = (index) => {
    openFaqIndex.value = openFaqIndex.value === index ? null : index;
};

// Function to handle keyboard navigation
const handleKeyDown = (event, index) => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggleFaq(index);
    }
};

// Function to generate unique IDs for accessibility
const getFaqId = (index) => `faq-${index}`;
const getAnswerId = (index) => `faq-answer-${index}`;
</script>

<template>
    <div class="w-full max-w-4xl mx-auto">
        <div class="space-y-4">
            <div
                v-for="(faq, index) in faqsToDisplay"
                :key="index"
                class="bg-white/80 backdrop-blur-sm rounded-2xl border border-white/50 shadow-lg overflow-hidden transition-all duration-200 hover:shadow-xl"
            >
                <!-- FAQ Question Button -->
                <button
                    :id="getFaqId(index)"
                    :aria-expanded="openFaqIndex === index"
                    :aria-controls="getAnswerId(index)"
                    class="w-full px-6 py-6 text-left focus:outline-none focus:ring-4 focus:ring-emerald-500 focus:ring-opacity-50 transition-all duration-200"
                    @click="toggleFaq(index)"
                    @keydown="handleKeyDown($event, index)"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900 pr-8">
                            {{ faq.question }}
                        </h3>
                        
                        <!-- Chevron Icon -->
                        <div class="flex-shrink-0">
                            <svg
                                class="w-6 h-6 text-emerald-600 transform transition-transform duration-300"
                                :class="{ 'rotate-180': openFaqIndex === index }"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </div>
                    </div>
                </button>

                <!-- FAQ Answer -->
                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="max-h-0 opacity-0"
                    enter-to-class="max-h-96 opacity-100"
                    leave-active-class="transition-all duration-300 ease-in"
                    leave-from-class="max-h-96 opacity-100"
                    leave-to-class="max-h-0 opacity-0"
                >
                    <div
                        v-if="openFaqIndex === index"
                        :id="getAnswerId(index)"
                        :aria-labelledby="getFaqId(index)"
                        class="overflow-hidden"
                        role="region"
                    >
                        <div class="px-6 pb-6 border-t border-gray-100">
                            <div class="pt-4">
                                <p class="text-gray-700 leading-relaxed">
                                    {{ faq.answer }}
                                </p>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Ensure smooth height transitions for the accordion */
.v-enter-active,
.v-leave-active {
    transition: all 0.3s ease;
}

.v-enter-from {
    max-height: 0;
    opacity: 0;
}

.v-enter-to {
    max-height: 24rem; /* max-h-96 equivalent */
    opacity: 1;
}

.v-leave-from {
    max-height: 24rem;
    opacity: 1;
}

.v-leave-to {
    max-height: 0;
    opacity: 0;
}

/* Focus visible styles for better accessibility */
button:focus-visible {
    outline: 2px solid #10b981;
    outline-offset: 2px;
}

/* Smooth transitions for all interactive elements */
* {
    transition-property: transform, background-color, border-color, color, fill, stroke, opacity, box-shadow;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}
</style>