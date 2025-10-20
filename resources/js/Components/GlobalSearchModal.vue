<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['close', 'search']);

// Estado do componente
const searchQuery = ref('');
const results = ref({});
const isLoading = ref(false);
const selectedIndex = ref(-1);
const searchInput = ref(null);
const abortController = ref(null);
const searchTimeout = ref(null);

// Computed para lista flat de resultados para navegação
const flatResults = computed(() => {
  const flat = [];
  Object.keys(results.value).forEach(type => {
    const section = results.value[type];
    if (section.results) {
      section.results.forEach((item, index) => {
        flat.push({
          ...item,
          sectionType: type,
          sectionIndex: index,
          sectionLabel: section.label
        });
      });
    }
  });
  return flat;
});

// Computed para verificar se há resultados
const hasResults = computed(() => {
  return Object.keys(results.value).length > 0;
});

// Computed para total de resultados
const totalResults = computed(() => {
  return flatResults.value.length;
});

// Watch para mudanças na busca com debounce
watch(searchQuery, (newQuery) => {
  // Cancela busca anterior
  if (searchTimeout.value) {
    clearTimeout(searchTimeout.value);
    searchTimeout.value = null;
  }

  if (newQuery.length >= 2) {
    // Debounce de 300ms para otimizar requisições
    searchTimeout.value = setTimeout(() => {
      performSearch(newQuery);
    }, 300);
  } else {
    clearResults();
  }
});

// Watch para quando o modal abre
watch(() => props.isOpen, (isOpen) => {
  if (isOpen) {
    nextTick(() => {
      searchInput.value?.focus();
      resetState();
    });
  } else {
    resetState();
  }
});

// Limpa resultados
const clearResults = () => {
  results.value = {};
  selectedIndex.value = -1;
  isLoading.value = false;
  
  // Cancela timeout de busca
  if (searchTimeout.value) {
    clearTimeout(searchTimeout.value);
    searchTimeout.value = null;
  }
  
  // Cancela request em andamento
  if (abortController.value) {
    abortController.value.abort();
    abortController.value = null;
  }
};

// Reset estado completo
const resetState = () => {
  searchQuery.value = '';
  clearResults();
};

// Executa busca na API
const performSearch = async (query) => {
  // Cancela busca anterior
  if (abortController.value) {
    abortController.value.abort();
  }

  abortController.value = new AbortController();
  isLoading.value = true;

  try {
    const response = await fetch(`/api/global-search?q=${encodeURIComponent(query)}`, {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      signal: abortController.value.signal
    });

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    const data = await response.json();
    
    if (data.success) {
      results.value = data.data.results || {};
      selectedIndex.value = -1;
    } else {
      console.error('Erro na busca:', data.message);
      results.value = {};
    }

  } catch (error) {
    if (error.name !== 'AbortError') {
      console.error('Erro na busca global:', error);
      results.value = {};
    }
  } finally {
    isLoading.value = false;
    abortController.value = null;
  }
};

// Navegação por teclado
const handleKeyDown = (event) => {
  if (!props.isOpen) return;

  switch (event.key) {
    case 'Escape':
      event.preventDefault();
      closeModal();
      break;
      
    case 'Tab':
      event.preventDefault();
      // Tab navega para a próxima seção
      jumpToNextSection();
      break;
      
    // Shortcuts numéricos para seções rápidas
    case '1':
    case '2': 
    case '3':
      if (event.ctrlKey || event.metaKey) {
        event.preventDefault();
        selectSectionByNumber(parseInt(event.key) - 1);
      }
      break;
      
    case 'ArrowDown':
      event.preventDefault();
      if (selectedIndex.value < totalResults.value - 1) {
        selectedIndex.value++;
        scrollToSelected();
      }
      break;
      
    case 'ArrowUp':
      event.preventDefault();
      if (selectedIndex.value > 0) {
        selectedIndex.value--;
        scrollToSelected();
      } else if (selectedIndex.value === 0) {
        selectedIndex.value = -1;
        searchInput.value?.focus();
      }
      break;
      
    case 'Enter':
      event.preventDefault();
      if (selectedIndex.value >= 0 && flatResults.value[selectedIndex.value]) {
        navigateToResult(flatResults.value[selectedIndex.value]);
      }
      break;
  }
};

// Scroll para o item selecionado
const scrollToSelected = () => {
  nextTick(() => {
    const selectedElement = document.querySelector('.search-result-selected');
    if (selectedElement) {
      selectedElement.scrollIntoView({ block: 'nearest' });
    }
  });
};

// Navega para um resultado
const navigateToResult = (result) => {
  if (result.route) {
    router.visit(result.route);
    closeModal();
  }
};

// Fecha modal
const closeModal = () => {
  emit('close');
};

// Ver todos os resultados de um tipo
const viewAllResults = (type) => {
  const section = results.value[type];
  if (section && section.view_all_route) {
    router.visit(section.view_all_route);
    closeModal();
  }
};

// Verifica se um resultado está selecionado
const isResultSelected = (sectionType, resultIndex) => {
  const flatIndex = flatResults.value.findIndex(
    item => item.sectionType === sectionType && item.sectionIndex === resultIndex
  );
  return flatIndex === selectedIndex.value;
};

// Seleciona resultado com mouse
const selectResult = (sectionType, resultIndex) => {
  const flatIndex = flatResults.value.findIndex(
    item => item.sectionType === sectionType && item.sectionIndex === resultIndex
  );
  selectedIndex.value = flatIndex;
};

// Navega para próxima seção com Tab
const jumpToNextSection = () => {
  if (!hasResults.value) return;
  
  const sections = Object.keys(results.value);
  if (sections.length === 0) return;
  
  const currentSection = selectedIndex.value >= 0 ? 
    flatResults.value[selectedIndex.value]?.sectionType : null;
  
  const currentSectionIndex = currentSection ? 
    sections.indexOf(currentSection) : -1;
  
  const nextSectionIndex = (currentSectionIndex + 1) % sections.length;
  const nextSection = sections[nextSectionIndex];
  
  // Encontra o primeiro resultado da próxima seção
  const firstResultOfSection = flatResults.value.findIndex(
    item => item.sectionType === nextSection
  );
  
  if (firstResultOfSection >= 0) {
    selectedIndex.value = firstResultOfSection;
    scrollToSelected();
  }
};

// Seleciona seção por número (Ctrl+1, Ctrl+2, etc.)
const selectSectionByNumber = (sectionNumber) => {
  if (!hasResults.value) return;
  
  const sections = Object.keys(results.value);
  if (sectionNumber >= sections.length || sectionNumber < 0) return;
  
  const targetSection = sections[sectionNumber];
  
  // Encontra o primeiro resultado da seção alvo
  const firstResultOfSection = flatResults.value.findIndex(
    item => item.sectionType === targetSection
  );
  
  if (firstResultOfSection >= 0) {
    selectedIndex.value = firstResultOfSection;
    scrollToSelected();
  }
};

// Event listeners
onMounted(() => {
  document.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
  document.removeEventListener('keydown', handleKeyDown);
  if (abortController.value) {
    abortController.value.abort();
  }
  if (searchTimeout.value) {
    clearTimeout(searchTimeout.value);
  }
});
</script>

<template>
  <!-- Modal Backdrop -->
  <div 
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-start justify-center pt-16 px-4"
    @click="closeModal"
  >
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity"></div>
    
    <!-- Modal Content -->
    <div 
      class="relative w-full max-w-2xl bg-white rounded-xl shadow-2xl overflow-hidden transform transition-all"
      @click.stop
    >
      <!-- Search Input -->
      <div class="flex items-center px-6 py-4 border-b border-gray-200">
        <i class="fas fa-search text-gray-400 mr-4"></i>
        <input
          ref="searchInput"
          v-model="searchQuery"
          type="text"
          placeholder="Buscar em tudo..."
          class="flex-1 text-lg placeholder-gray-400 border-0 focus:ring-0 focus:outline-none"
          autocomplete="off"
        />
        <div v-if="isLoading" class="ml-3">
          <div class="w-5 h-5 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
        </div>
      </div>

      <!-- Results -->
      <div class="max-h-96 overflow-y-auto">
        <!-- Empty State -->
        <div v-if="!isLoading && searchQuery.length >= 2 && !hasResults" class="px-6 py-8 text-center">
          <i class="fas fa-search text-gray-300 text-3xl mb-3"></i>
          <p class="text-gray-500">Nenhum resultado encontrado para "<span class="font-medium">{{ searchQuery }}</span>"</p>
        </div>

        <!-- Loading State -->
        <div v-if="isLoading" class="px-6 py-8 text-center">
          <div class="w-8 h-8 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
          <p class="text-gray-500">Buscando...</p>
        </div>

        <!-- Results by Type -->
        <div v-if="!isLoading && hasResults" class="py-2">
          <div 
            v-for="(section, type) in results" 
            :key="type"
            class="mb-4 last:mb-0"
          >
            <!-- Section Header -->
            <div class="flex items-center justify-between px-6 py-2 bg-gray-50">
              <div class="flex items-center space-x-2">
                <i :class="section.icon" class="text-gray-600 text-sm"></i>
                <span class="text-sm font-medium text-gray-700">{{ section.label }}</span>
                <span class="text-xs text-gray-500">({{ section.count }})</span>
              </div>
              <button 
                v-if="section.has_more"
                @click="viewAllResults(type)"
                class="text-xs text-emerald-600 hover:text-emerald-700 font-medium"
              >
                Ver todos
              </button>
            </div>

            <!-- Section Results -->
            <div class="space-y-1 px-2">
              <button
                v-for="(result, resultIndex) in section.results"
                :key="result.id"
                @click="navigateToResult(result)"
                @mouseenter="selectResult(type, resultIndex)"
                class="w-full flex items-center space-x-3 px-4 py-3 text-left hover:bg-gray-50 rounded-lg transition-colors"
                :class="{
                  'bg-emerald-50 border-l-2 border-emerald-500 search-result-selected': isResultSelected(type, resultIndex)
                }"
              >
                <div class="flex-shrink-0">
                  <i :class="result.icon" class="text-gray-400 text-sm w-4 text-center"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ result.title }}</p>
                  <p v-if="result.subtitle" class="text-xs text-gray-500 truncate">{{ result.subtitle }}</p>
                </div>
                <div class="flex-shrink-0">
                  <i class="fas fa-arrow-right text-gray-300 text-xs"></i>
                </div>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div v-if="!isLoading && (hasResults || searchQuery.length >= 2)" class="px-6 py-3 bg-gray-50 border-t border-gray-200">
        <div class="flex items-center justify-between text-xs text-gray-500">
          <div class="flex items-center space-x-4">
            <span><kbd class="px-1 py-0.5 bg-white border border-gray-300 rounded text-xs">↑↓</kbd> navegar</span>
            <span><kbd class="px-1 py-0.5 bg-white border border-gray-300 rounded text-xs">Tab</kbd> seção</span>
            <span><kbd class="px-1 py-0.5 bg-white border border-gray-300 rounded text-xs">⌘1-3</kbd> filtros</span>
            <span><kbd class="px-1 py-0.5 bg-white border border-gray-300 rounded text-xs">Enter</kbd> abrir</span>
            <span><kbd class="px-1 py-0.5 bg-white border border-gray-300 rounded text-xs">Esc</kbd> fechar</span>
          </div>
          <div v-if="totalResults > 0">
            {{ totalResults }} resultado{{ totalResults !== 1 ? 's' : '' }}
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Remove outline dos inputs */
input:focus {
  outline: none !important;
  box-shadow: none !important;
}

/* Animações suaves */
.transition-all {
  transition-property: all;
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
  transition-duration: 200ms;
}

/* Scroll suave */
.overflow-y-auto {
  scrollbar-width: thin;
  scrollbar-color: #d1d5db transparent;
}

.overflow-y-auto::-webkit-scrollbar {
  width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
  background: transparent;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
  background-color: #d1d5db;
  border-radius: 3px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
  background-color: #9ca3af;
}
</style>