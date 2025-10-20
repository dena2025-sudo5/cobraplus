<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    apiUrl: {
        type: String,
        default: '/api/public/plans'
    }
});

const emit = defineEmits(['plan-selected', 'error', 'loaded']);

// Reactive state
const loading = ref(false);
const plans = ref([]);
const error = ref('');

// Computed properties
const featuresLimit = ref(5);

// API consumption function
const fetchPlans = async () => {
    loading.value = true;
    error.value = '';
    
    try {
        const response = await fetch(props.apiUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Erro ao buscar planos');
        }

        plans.value = data.data || [];
        
        // Emit loaded event
        emit('loaded', { plans: plans.value, total: plans.value.length });
        
        if (plans.value.length === 0) {
            error.value = 'Nenhum plano disponível no momento';
        }
        
    } catch (err) {
        console.error('Error fetching plans:', err);
        error.value = err.message || 'Erro ao carregar os planos. Tente novamente em alguns instantes.';
        emit('error', err);
    } finally {
        loading.value = false;
    }
};

// Utility functions
const handlePlanSelection = (plan) => {
    emit('plan-selected', plan);
};

const getVisibleFeatures = (features, showAll = false) => {
    if (!features || !Array.isArray(features)) return [];
    
    if (showAll || features.length <= featuresLimit.value) {
        return features;
    }
    
    return features.slice(0, featuresLimit.value);
};

const getRemainingFeaturesCount = (features) => {
    if (!features || !Array.isArray(features)) return 0;
    return Math.max(0, features.length - featuresLimit.value);
};

const isPlanPopular = (plan, index) => {
    // Mark middle plan as popular, or plan with "popular" in name/description
    if (plans.value.length >= 3 && index === Math.floor(plans.value.length / 2)) {
        return true;
    }
    
    return plan.name?.toLowerCase().includes('popular') || 
           plan.description?.toLowerCase().includes('popular') ||
           plan.name?.toLowerCase().includes('premium') ||
           plan.name?.toLowerCase().includes('pro');
};

const getBadgeText = (plan, index) => {
    if (isPlanPopular(plan, index)) {
        return 'Mais Popular';
    }
    
    // Check if it's the cheapest plan
    if (plans.value.length > 1) {
        const prices = plans.value.map(p => p.price || 0);
        const minPrice = Math.min(...prices);
        if (plan.price === minPrice && plan.price > 0) {
            return 'Melhor Valor';
        }
    }
    
    return '';
};

// Lifecycle hooks
onMounted(() => {
    fetchPlans();
});
</script>

<template>
    <div class="w-full">
        <!-- Loading State -->
        <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Skeleton Cards -->
            <div 
                v-for="n in 3" 
                :key="`skeleton-${n}`"
                class="bg-white/80 backdrop-blur-sm rounded-2xl border border-white/50 shadow-xl p-8 animate-pulse"
            >
                <!-- Badge Skeleton -->
                <div class="flex justify-center mb-4">
                    <div class="w-24 h-6 bg-gray-200 rounded-full"></div>
                </div>
                
                <!-- Title Skeleton -->
                <div class="w-3/4 h-8 bg-gray-200 rounded-lg mx-auto mb-4"></div>
                
                <!-- Description Skeleton -->
                <div class="space-y-2 mb-6">
                    <div class="w-full h-4 bg-gray-200 rounded"></div>
                    <div class="w-2/3 h-4 bg-gray-200 rounded"></div>
                </div>
                
                <!-- Price Skeleton -->
                <div class="text-center mb-6">
                    <div class="w-20 h-10 bg-gray-200 rounded-lg mx-auto mb-2"></div>
                    <div class="w-16 h-4 bg-gray-200 rounded mx-auto"></div>
                </div>
                
                <!-- Features Skeleton -->
                <div class="space-y-3 mb-8">
                    <div v-for="i in 5" :key="`feature-${i}`" class="flex items-center">
                        <div class="w-5 h-5 bg-gray-200 rounded mr-3"></div>
                        <div class="flex-1 h-4 bg-gray-200 rounded"></div>
                    </div>
                </div>
                
                <!-- Button Skeleton -->
                <div class="w-full h-12 bg-gray-200 rounded-xl"></div>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="text-center py-12">
            <div class="max-w-md mx-auto">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">
                    Ops! Algo deu errado
                </h3>
                <p class="text-gray-600 mb-6">{{ error }}</p>
                <button
                    @click="fetchPlans"
                    class="px-6 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors font-medium"
                >
                    <i class="fas fa-sync-alt mr-2"></i>
                    Tentar Novamente
                </button>
            </div>
        </div>

        <!-- Plans Grid -->
        <div v-else-if="plans.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div
                v-for="(plan, index) in plans"
                :key="plan.id"
                class="relative bg-white/80 backdrop-blur-sm rounded-2xl border border-white/50 shadow-xl transition-all duration-300 hover:shadow-2xl hover:scale-105"
                :class="{
                    'ring-2 ring-emerald-500 border-emerald-200 bg-white/95': isPlanPopular(plan, index),
                    'lg:scale-105': isPlanPopular(plan, index)
                }"
            >
                <!-- Popular Badge -->
                <div 
                    v-if="getBadgeText(plan, index)"
                    class="absolute -top-4 left-1/2 transform -translate-x-1/2 z-10"
                >
                    <div class="px-4 py-2 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white text-sm font-semibold rounded-full shadow-lg">
                        {{ getBadgeText(plan, index) }}
                    </div>
                </div>

                <div class="p-8">
                    <!-- Plan Name -->
                    <div class="text-center mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">
                            {{ plan.name }}
                        </h3>
                        <p class="text-gray-600">
                            {{ plan.description }}
                        </p>
                    </div>

                    <!-- Price -->
                    <div class="text-center mb-8">
                        <div class="flex items-baseline justify-center">
                            <span class="text-4xl font-bold text-gray-900">
                                {{ plan.formatted_price }}
                            </span>
                        </div>
                        <p class="text-gray-500 mt-1">
                            {{ plan.billing_period_text }}
                        </p>
                    </div>

                    <!-- Features -->
                    <div class="space-y-3 mb-8">
                        <div
                            v-for="(feature, featureIndex) in getVisibleFeatures(plan.features)"
                            :key="featureIndex"
                            class="flex items-center"
                        >
                            <div class="flex-shrink-0 w-5 h-5 bg-emerald-100 rounded-full flex items-center justify-center mr-3">
                                <i class="fas fa-check text-emerald-600 text-xs"></i>
                            </div>
                            <span class="text-gray-700 text-sm">{{ feature }}</span>
                        </div>
                        
                        <!-- Additional Features Count -->
                        <div 
                            v-if="getRemainingFeaturesCount(plan.features) > 0"
                            class="flex items-center"
                        >
                            <div class="flex-shrink-0 w-5 h-5 bg-gray-100 rounded-full flex items-center justify-center mr-3">
                                <i class="fas fa-plus text-gray-500 text-xs"></i>
                            </div>
                            <span class="text-gray-500 text-sm font-medium">
                                + {{ getRemainingFeaturesCount(plan.features) }} recursos adicionais
                            </span>
                        </div>
                    </div>

                    <!-- CTA Button -->
                    <div class="text-center">
                        <Link
                            :href="`/register?plan=${plan.id}`"
                            class="block w-full px-6 py-4 rounded-xl font-semibold text-center transition-all duration-200 focus:outline-none focus:ring-4 focus:ring-opacity-50"
                            :class="{
                                'bg-gradient-to-r from-emerald-500 to-emerald-600 text-white hover:from-emerald-600 hover:to-emerald-700 focus:ring-emerald-500': isPlanPopular(plan, index),
                                'bg-gray-100 text-gray-900 hover:bg-gray-200 focus:ring-gray-500': !isPlanPopular(plan, index)
                            }"
                            @click="handlePlanSelection(plan)"
                        >
                            <i class="fas fa-rocket mr-2"></i>
                            Escolher Plano
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else class="text-center py-12">
            <div class="max-w-md mx-auto">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-credit-card text-gray-400 text-xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">
                    Nenhum plano disponível
                </h3>
                <p class="text-gray-600">
                    Não há planos ativos no momento. Volte em breve para conferir nossas opções.
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Additional smooth animations */
.v-enter-active,
.v-leave-active {
    transition: all 0.3s ease;
}

.v-enter-from {
    opacity: 0;
    transform: translateY(20px);
}

.v-leave-to {
    opacity: 0;
    transform: translateY(-20px);
}

/* Focus visible styles for better accessibility */
button:focus-visible,
a:focus-visible {
    outline: 2px solid #10b981;
    outline-offset: 2px;
}

/* Custom animation for skeleton loading */
@keyframes shimmer {
    0% {
        background-position: -468px 0;
    }
    100% {
        background-position: 468px 0;
    }
}

.animate-shimmer {
    background: linear-gradient(to right, #f6f7f8 0%, #edeef1 20%, #f6f7f8 40%, #f6f7f8 100%);
    background-size: 800px 104px;
    animation: shimmer 1.5s linear infinite;
}

/* Hover effect enhancements */
.group:hover .group-hover\:scale-110 {
    transform: scale(1.1);
}

/* Custom scrollbar for feature lists if needed */
.features-scroll::-webkit-scrollbar {
    width: 4px;
}

.features-scroll::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 2px;
}

.features-scroll::-webkit-scrollbar-thumb {
    background: #10b981;
    border-radius: 2px;
}
</style>