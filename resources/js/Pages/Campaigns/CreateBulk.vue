<template>
    <Head title="Campanha em Massa - WhatsApp" />
    
    <DesktopLayout>
        <div class="py-12">
            <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900">Nova Campanha em Massa</h1>
                    <p class="mt-2 text-gray-600">Envie mensagens WhatsApp para múltiplos clientes simultaneamente</p>
                </div>

                <!-- Formulário Principal -->
                <div class="bg-white shadow-xl rounded-lg overflow-hidden">
                    <form @submit.prevent="submitCampaign" class="space-y-6 p-6">
                        
                        <!-- Informações Básicas -->
                        <div class="border-b border-gray-200 pb-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4">Informações da Campanha</h2>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nome da Campanha</label>
                                    <input 
                                        v-model="form.campaign_name" 
                                        type="text" 
                                        required
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                        placeholder="Ex: Cobrança Janeiro 2025"
                                    />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Agendamento</label>
                                    <select 
                                        v-model="form.schedule_type" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                    >
                                        <option value="immediate">Enviar Agora</option>
                                        <option value="scheduled">Agendar Envio</option>
                                    </select>
                                </div>

                                <div v-if="form.schedule_type === 'scheduled'" class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Data e Hora do Envio</label>
                                    <input 
                                        v-model="form.scheduled_at" 
                                        type="datetime-local" 
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Seleção de Destinatários -->
                        <div class="border-b border-gray-200 pb-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4">Destinatários</h2>
                            
                            <!-- Abas de Seleção -->
                            <div class="mb-6">
                                <div class="flex flex-col sm:flex-row sm:space-x-1 space-y-1 sm:space-y-0 bg-gray-100 p-1 rounded-lg">
                                    <button 
                                        @click="activeTab = 'customers'"
                                        type="button"
                                        :class="activeTab === 'customers' ? 'bg-white shadow text-emerald-600' : 'text-gray-600 hover:text-gray-900'"
                                        class="flex-1 py-3 sm:py-2 px-4 text-sm font-medium rounded-md transition-colors"
                                    >
                                        <i class="fas fa-users mr-2"></i>
                                        <span class="hidden sm:inline">Selecionar Clientes</span>
                                        <span class="sm:hidden">Clientes</span>
                                    </button>
                                    <button 
                                        @click="activeTab = 'manual'"
                                        type="button"
                                        :class="activeTab === 'manual' ? 'bg-white shadow text-emerald-600' : 'text-gray-600 hover:text-gray-900'"
                                        class="flex-1 py-3 sm:py-2 px-4 text-sm font-medium rounded-md transition-colors"
                                    >
                                        <i class="fas fa-phone mr-2"></i>
                                        <span class="hidden sm:inline">Números Manuais</span>
                                        <span class="sm:hidden">Manual</span>
                                    </button>
                                    <button 
                                        @click="activeTab = 'csv'"
                                        type="button"
                                        :class="activeTab === 'csv' ? 'bg-white shadow text-emerald-600' : 'text-gray-600 hover:text-gray-900'"
                                        class="flex-1 py-3 sm:py-2 px-4 text-sm font-medium rounded-md transition-colors"
                                    >
                                        <i class="fas fa-file-csv mr-2"></i>
                                        <span class="hidden sm:inline">Upload CSV</span>
                                        <span class="sm:hidden">CSV</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Conteúdo das Abas -->
                            <div v-show="activeTab === 'customers'">
                                <CustomerSelector 
                                    @customers-selected="onCustomersSelected"
                                    :initial-customers="form.selected_customers"
                                />
                            </div>

                            <!-- Nova Aba: Números Manuais -->
                            <div v-show="activeTab === 'manual'">
                                <div class="space-y-4">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <h3 class="text-sm font-medium text-gray-900">Inserir Números Manualmente</h3>
                                            <p class="text-sm text-gray-600 mt-1">Digite ou cole números de telefone, um por linha</p>
                                        </div>
                                        <button 
                                            @click="clearManualNumbers"
                                            type="button"
                                            class="text-sm text-red-600 hover:text-red-800"
                                        >
                                            Limpar Tudo
                                        </button>
                                    </div>

                                    <div>
                                        <textarea 
                                            v-model="manualNumbersInput"
                                            @input="processManualNumbers"
                                            rows="8"
                                            placeholder="Insira os números aqui, um por linha:
(11) 99999-9999
27988292633
+5527988292633
2199999-9999"
                                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 font-mono text-sm"
                                        ></textarea>
                                    </div>

                                    <!-- Formatação e Validação em Tempo Real -->
                                    <div v-if="manualNumbersInput.trim()" class="space-y-3">
                                        <div class="flex items-center justify-between">
                                            <h4 class="text-sm font-medium text-gray-900">Números Processados:</h4>
                                            <span class="text-sm text-gray-600">{{ form.manual_numbers.length }} número(s)</span>
                                        </div>

                                        <div class="max-h-40 overflow-y-auto bg-gray-50 rounded-lg p-3">
                                            <div v-if="form.manual_numbers.length > 0" class="space-y-2">
                                                <div v-for="(number, index) in form.manual_numbers" :key="index" 
                                                     class="flex items-center justify-between bg-white rounded px-3 py-2 border">
                                                    <div class="flex items-center space-x-3">
                                                        <i class="fas fa-phone text-emerald-600 text-sm"></i>
                                                        <div>
                                                            <span class="font-mono text-sm">{{ number.formatted }}</span>
                                                            <span v-if="number.name" class="text-gray-600 text-sm ml-2">({{ number.name }})</span>
                                                        </div>
                                                    </div>
                                                    <button 
                                                        @click="removeManualNumber(index)"
                                                        type="button"
                                                        class="text-red-600 hover:text-red-800 text-sm"
                                                    >
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <div v-if="invalidNumbers.length > 0" class="mt-3 p-3 bg-red-50 border border-red-200 rounded">
                                                <h5 class="text-sm font-medium text-red-800 mb-2">Números Inválidos:</h5>
                                                <div class="space-y-1">
                                                    <div v-for="invalid in invalidNumbers" :key="invalid" 
                                                         class="text-sm text-red-700 font-mono">
                                                        {{ invalid }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Dicas de Formatação -->
                                        <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                            <h5 class="text-sm font-medium text-blue-800 mb-2">Formatos Aceitos:</h5>
                                            <div class="text-sm text-blue-700 space-y-1">
                                                <div>• (11) 99999-9999</div>
                                                <div>• 11999999999</div>
                                                <div>• +5511999999999</div>
                                                <div>• 11 99999-9999</div>
                                                <div>• Nome do Cliente, (11) 99999-9999 (opcional)</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-show="activeTab === 'csv'">
                                <CSVUploader 
                                    @csv-uploaded="onCSVUploaded"
                                    :upload-progress="csvUploadProgress"
                                />
                            </div>

                            <!-- Resumo de Destinatários -->
                            <div v-if="totalRecipients > 0" class="mt-6 p-4 bg-emerald-50 rounded-lg">
                                <h3 class="text-sm font-medium text-emerald-800 mb-2">Resumo dos Destinatários</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm">
                                    <div>
                                        <span class="text-emerald-600">Total:</span>
                                        <span class="font-medium ml-1">{{ totalRecipients }} contatos</span>
                                    </div>
                                    <div v-if="form.selected_customers.length > 0">
                                        <span class="text-emerald-600">Clientes:</span>
                                        <span class="font-medium ml-1">{{ form.selected_customers.length }}</span>
                                    </div>
                                    <div v-if="form.manual_numbers.length > 0">
                                        <span class="text-emerald-600">Manuais:</span>
                                        <span class="font-medium ml-1">{{ form.manual_numbers.length }}</span>
                                    </div>
                                    <div v-if="form.csv_contacts.length > 0">
                                        <span class="text-emerald-600">CSV:</span>
                                        <span class="font-medium ml-1">{{ form.csv_contacts.length }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Template da Mensagem -->
                        <div class="border-b border-gray-200 pb-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4">Mensagem</h2>
                            
                            <div class="space-y-4">
                                <!-- Tipo de Mensagem -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-3">Tipo de Mensagem</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <button 
                                            @click="form.message_type = 'text'"
                                            type="button"
                                            :class="form.message_type === 'text' ? 'ring-2 ring-emerald-500 bg-emerald-50 border-emerald-200' : 'ring-1 ring-gray-300 hover:ring-gray-400'"
                                            class="p-4 sm:p-6 rounded-xl border text-center transition-all duration-200 hover:shadow-md"
                                        >
                                            <i class="fas fa-comment-alt text-2xl sm:text-3xl mb-2 text-emerald-600"></i>
                                            <div class="text-sm sm:text-base font-medium text-gray-900">Texto</div>
                                            <div class="text-xs text-gray-500 mt-1 hidden sm:block">Mensagem de texto simples</div>
                                        </button>
                                        
                                        <button 
                                            @click="form.message_type = 'image'"
                                            type="button"
                                            :class="form.message_type === 'image' ? 'ring-2 ring-emerald-500 bg-emerald-50 border-emerald-200' : 'ring-1 ring-gray-300 hover:ring-gray-400'"
                                            class="p-4 sm:p-6 rounded-xl border text-center transition-all duration-200 hover:shadow-md"
                                        >
                                            <i class="fas fa-image text-2xl sm:text-3xl mb-2 text-blue-600"></i>
                                            <div class="text-sm sm:text-base font-medium text-gray-900">Imagem</div>
                                            <div class="text-xs text-gray-500 mt-1 hidden sm:block">Imagem com legenda</div>
                                        </button>
                                        
                                        <button 
                                            @click="form.message_type = 'document'"
                                            type="button"
                                            :class="form.message_type === 'document' ? 'ring-2 ring-emerald-500 bg-emerald-50 border-emerald-200' : 'ring-1 ring-gray-300 hover:ring-gray-400'"
                                            class="p-4 sm:p-6 rounded-xl border text-center transition-all duration-200 hover:shadow-md"
                                        >
                                            <i class="fas fa-file-pdf text-2xl sm:text-3xl mb-2 text-red-600"></i>
                                            <div class="text-sm sm:text-base font-medium text-gray-900">Documento</div>
                                            <div class="text-xs text-gray-500 mt-1 hidden sm:block">PDF ou documento</div>
                                        </button>
                                    </div>
                                </div>

                                <!-- Template de Texto -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Mensagem</label>
                                    <textarea 
                                        v-model="form.message_template" 
                                        rows="6"
                                        required
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                        placeholder="Digite sua mensagem aqui. Use variáveis como {{nome}}, {{empresa}}, {{telefone}}"
                                    ></textarea>
                                    
                                    <!-- Variáveis Disponíveis -->
                                    <div class="mt-2 p-3 bg-gray-50 rounded-md">
                                        <p class="text-xs text-gray-600 mb-2">Variáveis disponíveis:</p>
                                        <div class="flex flex-wrap gap-2">
                                            <span v-for="variable in availableVariables" :key="variable.key" 
                                                  @click="insertVariable(variable.key)"
                                                  class="px-2 py-1 bg-white border border-gray-200 rounded text-xs cursor-pointer hover:bg-emerald-50 hover:border-emerald-300 transition-colors">
                                                {{ variable.key }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Upload de Arquivo (para imagem/documento) -->
                                <div v-if="form.message_type !== 'text'">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        {{ form.message_type === 'image' ? 'Imagem' : 'Documento' }}
                                    </label>
                                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                                        <input 
                                            ref="fileInput"
                                            @change="handleFileUpload"
                                            type="file" 
                                            :accept="form.message_type === 'image' ? 'image/*' : '.pdf,.doc,.docx'"
                                            class="hidden"
                                        />
                                        
                                        <div v-if="!form.uploaded_file">
                                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                                            <p class="text-gray-600 mb-2">Clique para fazer upload</p>
                                            <button 
                                                @click="$refs.fileInput.click()"
                                                type="button"
                                                class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 transition-colors"
                                            >
                                                Selecionar Arquivo
                                            </button>
                                        </div>
                                        
                                        <div v-else class="flex items-center justify-center space-x-3">
                                            <i class="fas fa-check-circle text-emerald-600 text-2xl"></i>
                                            <div>
                                                <p class="text-gray-900 font-medium">{{ form.uploaded_file.name }}</p>
                                                <p class="text-gray-500 text-sm">{{ formatFileSize(form.uploaded_file.size) }}</p>
                                            </div>
                                            <button 
                                                @click="removeFile"
                                                type="button"
                                                class="text-red-600 hover:text-red-800"
                                            >
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Preview da Mensagem -->
                                <div v-if="form.message_template">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Preview da Mensagem</label>
                                    <div class="p-4 bg-gray-50 rounded-lg border">
                                        <div class="whitespace-pre-wrap text-sm">{{ previewMessage }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Configurações Avançadas -->
                        <div class="pb-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4">Configurações Avançadas</h2>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Intervalo entre Mensagens (segundos)</label>
                                    <input 
                                        v-model.number="form.delay_between_messages" 
                                        type="number" 
                                        min="1"
                                        max="60"
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                    />
                                    <p class="text-xs text-gray-500 mt-1">Recomendado: 2-5 segundos para evitar bloqueios</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Máximo de Tentativas</label>
                                    <input 
                                        v-model.number="form.max_retries" 
                                        type="number" 
                                        min="1"
                                        max="5"
                                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Botões de Ação -->
                        <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center pt-6 border-t border-gray-200 gap-4 sm:gap-0">
                            <button 
                                @click="$inertia.visit('/campaigns')"
                                type="button"
                                class="w-full sm:w-auto px-4 sm:px-6 py-3 sm:py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors text-sm sm:text-base font-medium"
                            >
                                <i class="fas fa-arrow-left mr-2"></i>
                                Cancelar
                            </button>

                            <div class="flex flex-col sm:flex-row gap-3 sm:space-x-3">
                                <button 
                                    @click="saveDraft"
                                    type="button"
                                    :disabled="processing"
                                    class="w-full sm:w-auto px-4 sm:px-6 py-3 sm:py-2 border border-emerald-600 text-emerald-600 rounded-lg hover:bg-emerald-50 transition-colors disabled:opacity-50 text-sm sm:text-base font-medium"
                                >
                                    <i class="fas fa-save mr-2"></i>
                                    <span class="hidden sm:inline">Salvar Rascunho</span>
                                    <span class="sm:hidden">Salvar</span>
                                </button>
                                
                                <button 
                                    type="submit"
                                    :disabled="processing || totalRecipients === 0"
                                    class="w-full sm:w-auto px-4 sm:px-6 py-3 sm:py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed text-sm sm:text-base font-medium shadow-lg"
                                >
                                    <i v-if="processing" class="fas fa-spinner fa-spin mr-2"></i>
                                    <i v-else class="fas fa-paper-plane mr-2"></i>
                                    <span class="hidden sm:inline">{{ form.schedule_type === 'immediate' ? 'Enviar Agora' : 'Agendar Campanha' }}</span>
                                    <span class="sm:hidden">{{ form.schedule_type === 'immediate' ? 'Enviar' : 'Agendar' }}</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal de Progresso em Tempo Real -->
        <div v-if="showProgressModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-8 max-w-lg w-full mx-4">
                <div class="text-center">
                    <!-- Header -->
                    <div class="mb-6">
                        <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
                            <svg v-if="executionStatus?.processing_step !== 'completed'" class="w-8 h-8 text-emerald-600 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            <svg v-else class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Enviando Campanha</h3>
                        <p class="text-gray-600 mb-4">{{ executionStatus?.current_message || progressText }}</p>
                    </div>
                    
                    <!-- Barra de Progresso -->
                    <div class="mb-6">
                        <div class="bg-gray-200 rounded-full h-3 mb-3">
                            <div 
                                class="bg-emerald-600 h-3 rounded-full transition-all duration-500" 
                                :style="`width: ${executionStatus?.progress_percentage || progressPercentage}%`"
                            ></div>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>{{ executionStatus?.messages_sent || 0 }} enviadas</span>
                            <span>{{ executionStatus?.progress_percentage || progressPercentage }}%</span>
                            <span>{{ executionStatus?.messages_failed || 0 }} falharam</span>
                        </div>
                    </div>

                    <!-- Detalhes do Contato Atual -->
                    <div v-if="executionStatus?.current_contact" class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <h4 class="text-sm font-medium text-gray-900 mb-2">Processando:</h4>
                        <div class="text-sm text-gray-700">
                            <p><strong>{{ executionStatus.current_contact.name }}</strong></p>
                            <p class="text-gray-600">{{ executionStatus.current_contact.phone }}</p>
                        </div>
                        
                        <!-- Mensagem Personalizada -->
                        <div v-if="executionStatus?.personalized_message" class="mt-3 p-3 bg-white rounded border-l-4 border-emerald-400">
                            <p class="text-xs text-gray-600 mb-1">Mensagem enviada:</p>
                            <p class="text-sm text-gray-800 italic">"{{ executionStatus.personalized_message.length > 100 ? executionStatus.personalized_message.substring(0, 100) + '...' : executionStatus.personalized_message }}"</p>
                        </div>
                    </div>

                    <!-- Exibir Erro se Houver -->
                    <div v-if="executionStatus?.last_error && (executionStatus?.processing_step === 'error' || executionStatus?.processing_step === 'exception')" class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-red-500 mt-0.5 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                            </svg>
                            <div>
                                <h4 class="text-sm font-medium text-red-800 mb-1">Erro Detectado:</h4>
                                <p class="text-sm text-red-700">{{ executionStatus.last_error }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Botão de Cancelar/Fechar (aparece quando há erro ou usuário quer cancelar) -->
                    <div v-if="(executionStatus?.processing_step === 'error' || executionStatus?.processing_step === 'exception') && !processing" class="mb-6">
                        <button 
                            @click="closeProgressModal"
                            class="w-full bg-gray-600 text-white py-2 px-4 rounded-md hover:bg-gray-700 transition-colors"
                        >
                            <i class="fas fa-times mr-2"></i>
                            Fechar
                        </button>
                    </div>

                    <!-- Log de Atividades em Tempo Real -->
                    <div v-if="showProgressModal" class="mb-6">
                        <h4 class="text-sm font-medium text-gray-900 mb-3">📋 Atividades em Tempo Real:</h4>
                        <div class="max-h-48 overflow-y-auto bg-gray-50 rounded-lg p-3 space-y-2">
                            <div 
                                v-for="entry in activityLog" 
                                :key="entry.id"
                                class="flex items-start justify-between p-2 rounded text-xs transition-all duration-300"
                                :class="getLogEntryClass(entry.type)"
                            >
                                <div class="flex-1">
                                    <p class="font-medium">{{ entry.message }}</p>
                                </div>
                                <div class="text-xs opacity-75 ml-2 flex-shrink-0">
                                    {{ entry.time }}
                                </div>
                            </div>
                            <!-- Mensagem quando log está vazio -->
                            <div v-if="activityLog.length === 0" class="text-center text-gray-500 py-4">
                                <i class="fas fa-clock mr-1"></i>
                                Aguardando atividades...
                            </div>
                        </div>
                    </div>

                    <!-- Resumo Final -->
                    <div v-if="executionStatus?.summary" class="mb-6 p-4 bg-gradient-to-r from-emerald-50 to-blue-50 rounded-lg border-2 border-emerald-200">
                        <h4 class="text-sm font-medium text-emerald-900 mb-3 text-center">🎉 Campanha Finalizada!</h4>
                        <div class="grid grid-cols-3 gap-4 text-sm">
                            <div class="text-center bg-white p-3 rounded-lg shadow-sm">
                                <p class="text-2xl font-bold text-emerald-600">{{ executionStatus.summary.sent }}</p>
                                <p class="text-gray-600">Enviadas</p>
                            </div>
                            <div class="text-center bg-white p-3 rounded-lg shadow-sm">
                                <p class="text-2xl font-bold text-red-600">{{ executionStatus.summary.failed }}</p>
                                <p class="text-gray-600">Falharam</p>
                            </div>
                            <div class="text-center bg-white p-3 rounded-lg shadow-sm">
                                <p class="text-2xl font-bold text-emerald-600">{{ executionStatus.summary.success_rate }}%</p>
                                <p class="text-gray-600">Sucesso</p>
                            </div>
                        </div>
                    </div>

                    <!-- Botão de Fechar (só aparece quando completo) -->
                    <div v-if="executionStatus?.processing_step === 'completed'" class="mt-6">
                        <button 
                            @click="closeProgressModal"
                            class="w-full bg-emerald-600 text-white py-2 px-4 rounded-md hover:bg-emerald-700 transition-colors"
                        >
                            Ver Detalhes da Execução
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </DesktopLayout>
</template>

<script>
import { Head } from '@inertiajs/vue3'
import DesktopLayout from '@/Layouts/DesktopLayout.vue'
import CustomerSelector from '@/Components/Campaigns/CustomerSelector.vue'
import CSVUploader from '@/Components/Campaigns/CSVUploader.vue'

export default {
    components: {
        Head,
        DesktopLayout,
        CustomerSelector,
        CSVUploader
    },

    props: {
        company_name: String
    },

    data() {
        return {
            activeTab: 'customers',
            processing: false,
            showProgressModal: false,
            progressPercentage: 0,
            progressText: 'Iniciando...',
            csvUploadProgress: 0,
            // Novos campos para feedback em tempo real
            executionId: null,
            executionStatus: null,
            pollingInterval: null,
            pollingErrorCount: 0,
            // Log de atividades em tempo real
            activityLog: [],
            maxLogEntries: 50,
            lastActivityId: null,
            
            form: {
                campaign_name: '',
                schedule_type: 'immediate',
                scheduled_at: '',
                message_type: 'text',
                message_template: '',
                uploaded_file: null,
                selected_customers: [],
                manual_numbers: [], // 🔧 NÚMEROS MANUAIS
                csv_contacts: [],
                delay_between_messages: 7, // Delay padrão de 7 segundos (5-10s conforme solicitado)
                max_retries: 2
            },

            // 🔧 CAMPOS PARA NÚMEROS MANUAIS
            manualNumbersInput: '',
            invalidNumbers: [],

            availableVariables: [
                { key: '{{nome}}', description: 'Nome do cliente' },
                { key: '{{empresa}}', description: 'Nome da empresa' },
                { key: '{{telefone}}', description: 'Telefone do cliente' },
                { key: '{{email}}', description: 'Email do cliente' },
                { key: '{{data}}', description: 'Data atual' },
                { key: '{{hora}}', description: 'Hora atual' }
            ]
        }
    },

    computed: {
        totalRecipients() {
            return this.form.selected_customers.length + this.form.manual_numbers.length + this.form.csv_contacts.length
        },

        previewMessage() {
            if (!this.form.message_template) return ''
            
            let preview = this.form.message_template
            
            // Usar dados do primeiro cliente selecionado, ou dados de exemplo se nenhum selecionado
            const firstCustomer = this.form.selected_customers.length > 0 ? this.form.selected_customers[0] : null
            const firstCsvContact = this.form.csv_contacts.length > 0 ? this.form.csv_contacts[0] : null
            const sampleData = firstCustomer || firstCsvContact
            
            if (sampleData) {
                preview = preview.replace(/\{\{nome\}\}/g, sampleData.name || 'Nome do Cliente')
                preview = preview.replace(/\{\{empresa\}\}/g, sampleData.company_name || sampleData.empresa || this.company_name || 'Empresa Ltda')
                preview = preview.replace(/\{\{telefone\}\}/g, sampleData.phone || '(11) 99999-9999')
                preview = preview.replace(/\{\{email\}\}/g, sampleData.email || 'cliente@exemplo.com')
            } else {
                // Dados de exemplo quando nenhum cliente selecionado
                preview = preview.replace(/\{\{nome\}\}/g, 'João Silva')
                preview = preview.replace(/\{\{empresa\}\}/g, this.company_name || 'Empresa Demo Ltda')
                preview = preview.replace(/\{\{telefone\}\}/g, '(11) 99999-9999')
                preview = preview.replace(/\{\{email\}\}/g, 'joao@exemplo.com')
            }
            
            preview = preview.replace(/\{\{data\}\}/g, new Date().toLocaleDateString('pt-BR'))
            preview = preview.replace(/\{\{hora\}\}/g, new Date().toLocaleTimeString('pt-BR'))
            
            return preview
        }
    },

    methods: {
        onCustomersSelected(customers) {
            this.form.selected_customers = customers
        },

        onCSVUploaded(contacts) {
            this.form.csv_contacts = contacts
        },

        insertVariable(variable) {
            const textarea = document.querySelector('textarea')
            const start = textarea.selectionStart
            const end = textarea.selectionEnd
            const text = this.form.message_template
            
            this.form.message_template = text.substring(0, start) + variable + text.substring(end)
            
            this.$nextTick(() => {
                textarea.focus()
                textarea.setSelectionRange(start + variable.length, start + variable.length)
            })
        },

        handleFileUpload(event) {
            const file = event.target.files[0]
            if (file) {
                this.form.uploaded_file = file
            }
        },

        removeFile() {
            this.form.uploaded_file = null
            this.$refs.fileInput.value = ''
        },

        formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes'
            const k = 1024
            const sizes = ['Bytes', 'KB', 'MB', 'GB']
            const i = Math.floor(Math.log(bytes) / Math.log(k))
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
        },

        async submitCampaign() {
            if (this.totalRecipients === 0) {
                alert('Selecione pelo menos um destinatário')
                return
            }

            this.processing = true
            this.showProgressModal = true
            this.progressText = 'Preparando campanha...'

            try {
                const formData = new FormData()
                
                // Dados básicos
                formData.append('campaign_name', this.form.campaign_name)
                formData.append('schedule_type', this.form.schedule_type)
                formData.append('scheduled_at', this.form.scheduled_at)
                formData.append('message_type', this.form.message_type)
                formData.append('message_template', this.form.message_template)
                formData.append('delay_between_messages', this.form.delay_between_messages)
                formData.append('max_retries', this.form.max_retries)

                // Destinatários
                formData.append('selected_customers', JSON.stringify(this.form.selected_customers))
                formData.append('manual_numbers', JSON.stringify(this.form.manual_numbers)) // 🔧 NÚMEROS MANUAIS
                formData.append('csv_contacts', JSON.stringify(this.form.csv_contacts))

                // Arquivo
                if (this.form.uploaded_file) {
                    formData.append('uploaded_file', this.form.uploaded_file)
                }

                const response = await axios.post('/campaigns/bulk/execute', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                        'X-CSRF-TOKEN': this.$page.props.csrf_token
                    },
                    onUploadProgress: (progressEvent) => {
                        const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent.total)
                        this.progressPercentage = percentCompleted
                        this.progressText = `Enviando dados... ${percentCompleted}%`
                    }
                })

                if (response.data.success) {
                    this.progressText = 'Campanha criada com sucesso!'
                    this.progressPercentage = 100
                    this.executionId = response.data.execution_id
                    
                    // Iniciar polling para feedback em tempo real
                    if (this.form.schedule_type === 'immediate') {
                        this.startExecutionPolling()
                    } else {
                        // Para campanhas agendadas, redirecionar após 2 segundos
                        setTimeout(() => {
                            this.$inertia.visit(`/campaigns/executions/${response.data.execution_id}/status`)
                        }, 2000)
                    }
                }

            } catch (error) {
                console.error('Erro ao criar campanha:', error)
                alert('Erro ao criar campanha. Tente novamente.')
                this.showProgressModal = false
            } finally {
                this.processing = false
            }
        },

        saveDraft() {
            // Implementar salvamento de rascunho
            alert('Funcionalidade de rascunho será implementada em breve')
        },

        // 🔧 MÉTODOS PARA NÚMEROS MANUAIS
        processManualNumbers() {
            const lines = this.manualNumbersInput.split('\n').filter(line => line.trim())
            const validNumbers = []
            const invalidNumbers = []

            lines.forEach(line => {
                const trimmedLine = line.trim()
                if (!trimmedLine) return

                // Separar nome (opcional) do número
                let name = null
                let phoneNumber = trimmedLine

                // Verificar se tem vírgula (Nome, Telefone)
                if (trimmedLine.includes(',')) {
                    const parts = trimmedLine.split(',')
                    if (parts.length === 2) {
                        name = parts[0].trim()
                        phoneNumber = parts[1].trim()
                    }
                }

                // Validar e formatar número
                const formatted = this.validateAndFormatPhone(phoneNumber)
                
                if (formatted) {
                    // Verificar se já não existe
                    const exists = validNumbers.some(num => num.clean === formatted.clean)
                    if (!exists) {
                        validNumbers.push({
                            name: name,
                            phone: formatted.clean,
                            formatted: formatted.display,
                            clean: formatted.clean
                        })
                    }
                } else {
                    invalidNumbers.push(trimmedLine)
                }
            })

            this.form.manual_numbers = validNumbers
            this.invalidNumbers = invalidNumbers
        },

        validateAndFormatPhone(phone) {
            if (!phone) return null

            // Remover todos os caracteres não numéricos
            let cleanPhone = phone.replace(/[^0-9]/g, '')
            
            // Remover código do país se presente (+55)
            if (cleanPhone.startsWith('55') && cleanPhone.length === 13) {
                cleanPhone = cleanPhone.substring(2)
            }

            // Validar comprimento (deve ter 10 ou 11 dígitos)
            if (cleanPhone.length !== 10 && cleanPhone.length !== 11) {
                return null
            }

            // Validar formato básico (deve começar com código de área válido)
            const areaCode = cleanPhone.substring(0, 2)
            const validAreaCodes = ['11', '12', '13', '14', '15', '16', '17', '18', '19', // SP
                                  '21', '22', '24', // RJ
                                  '27', '28', // ES
                                  '31', '32', '33', '34', '35', '37', '38', // MG
                                  '41', '42', '43', '44', '45', '46', // PR
                                  '47', '48', '49', // SC
                                  '51', '53', '54', '55', // RS
                                  '61', // DF
                                  '62', '64', // GO
                                  '63', // TO
                                  '65', '66', // MT
                                  '67', // MS
                                  '68', // AC
                                  '69', // RO
                                  '71', '73', '74', '75', '77', // BA
                                  '79', // SE
                                  '81', '87', // PE
                                  '82', // AL
                                  '83', // PB
                                  '84', // RN
                                  '85', '88', // CE
                                  '86', '89', // PI
                                  '91', '93', '94', // PA
                                  '92', '97', // AM
                                  '95', // RR
                                  '96', // AP
                                  '98', '99'] // MA

            if (!validAreaCodes.includes(areaCode)) {
                return null
            }

            // Formatação para display
            let displayFormat
            if (cleanPhone.length === 11) {
                // Celular: (XX) 9XXXX-XXXX
                displayFormat = `(${cleanPhone.substring(0, 2)}) ${cleanPhone.substring(2, 7)}-${cleanPhone.substring(7)}`
            } else {
                // Fixo: (XX) XXXX-XXXX
                displayFormat = `(${cleanPhone.substring(0, 2)}) ${cleanPhone.substring(2, 6)}-${cleanPhone.substring(6)}`
            }

            return {
                clean: '55' + cleanPhone, // Adicionar código do país para envio
                display: displayFormat
            }
        },

        clearManualNumbers() {
            this.manualNumbersInput = ''
            this.form.manual_numbers = []
            this.invalidNumbers = []
        },

        removeManualNumber(index) {
            this.form.manual_numbers.splice(index, 1)
            
            // Recriar o texto de entrada sem o número removido
            const remainingNumbers = this.form.manual_numbers.map(num => {
                if (num.name) {
                    return `${num.name}, ${num.formatted}`
                }
                return num.formatted
            })
            
            this.manualNumbersInput = remainingNumbers.join('\n')
        },

        /**
         * Iniciar polling para acompanhar execução em tempo real
         */
        startExecutionPolling() {
            if (!this.executionId) return
            
            // Primeiro check imediato
            this.checkExecutionStatus()
            
            // Polling a cada 1 segundo para monitoramento em tempo real
            this.pollingInterval = setInterval(() => {
                this.checkExecutionStatus()
            }, 1000)
        },

        /**
         * Verificar status da execução via API
         */
        async checkExecutionStatus() {
            if (!this.executionId) return

            try {
                const response = await axios.get(`/campaigns/executions/${this.executionId}/status-api`, {
                    headers: {
                        'X-CSRF-TOKEN': this.$page.props.csrf_token
                    }
                })

                if (response.data) {
                    const previousStatus = this.executionStatus
                    this.executionStatus = response.data
                    
                    // Adicionar entrada ao log de atividades se houver mudança
                    this.updateActivityLog(previousStatus, response.data)

                    // Se a execução estiver completa, parar o polling
                    if (response.data.processing_step === 'completed' || 
                        response.data.status === 'executada' || 
                        response.data.status === 'falhou') {
                        
                        this.stopExecutionPolling()
                    }
                }

            } catch (error) {
                console.error('❌ Erro ao verificar status da execução:', error)
                
                // Em caso de erro, tentar algumas vezes antes de desistir
                if (!this.pollingErrorCount) this.pollingErrorCount = 0
                this.pollingErrorCount++
                
                if (this.pollingErrorCount >= 5) {
                    this.stopExecutionPolling()
                    this.progressText = 'Erro ao acompanhar execução. Verifique a página de status.'
                }
            }
        },

        /**
         * Parar polling da execução
         */
        stopExecutionPolling() {
            if (this.pollingInterval) {
                clearInterval(this.pollingInterval)
                this.pollingInterval = null
            }
        },

        /**
         * Fechar modal de progresso e navegar para página de status
         */
        closeProgressModal() {
            this.stopExecutionPolling()
            this.showProgressModal = false
            
            if (this.executionId) {
                this.$inertia.visit(`/campaigns/executions/${this.executionId}/status`)
            }
        },

        /**
         * Atualizar log de atividades com novas mudanças
         */
        updateActivityLog(previousStatus, currentStatus) {
            const now = new Date().toLocaleTimeString('pt-BR')
            
            // Se é o primeiro status, adicionar início
            if (!previousStatus && currentStatus) {
                this.addLogEntry('🚀 Campanha iniciada', 'info', now)
                this.lastActivityId = currentStatus.activity_id
                return
            }
            
            // Se não há status anterior, pular
            if (!previousStatus) return
            
            // **NOVA LÓGICA**: Verificar se é uma nova atividade usando activity_id
            if (currentStatus.activity_id && currentStatus.activity_id !== this.lastActivityId) {
                const currentContact = currentStatus.current_contact
                
                if (currentStatus.processing_step === 'sending' && currentContact) {
                    this.addLogEntry(
                        `📞 Enviando para ${currentContact.name} (${currentContact.phone})`,
                        'sending',
                        now
                    )
                } else if (currentStatus.processing_step === 'success' && currentContact) {
                    this.addLogEntry(
                        `✅ Mensagem enviada para ${currentContact.name}`,
                        'success',
                        now
                    )
                } else if (currentStatus.processing_step === 'error' && currentContact) {
                    // 🔧 MENSAGEM DE ERRO AMIGÁVEL
                    const errorMessage = currentStatus.last_error || 'Erro desconhecido'
                    this.addLogEntry(
                        `❌ ${errorMessage} - ${currentContact.name}`,
                        'error',
                        now,
                        currentStatus.last_error // Armazenar erro completo para possível tooltip/detalhes
                    )
                } else if (currentStatus.processing_step === 'sending_individual' && currentContact) {
                    // 🔧 ESTADO INDIVIDUAL: Mostra "enviando" em tempo real
                    this.addLogEntry(
                        `⏳ Enviando mensagem para ${currentContact.name} (${currentContact.phone})...`,
                        'sending',
                        now
                    )
                }
                
                // Atualizar último ID de atividade
                this.lastActivityId = currentStatus.activity_id
            }
            
            // Verificar se campanha foi finalizada
            if (currentStatus.processing_step === 'completed' && 
                previousStatus.processing_step !== 'completed') {
                const summary = currentStatus.summary
                this.addLogEntry(
                    `🎉 Campanha finalizada: ${summary?.sent || 0} enviadas, ${summary?.failed || 0} falharam`,
                    'completed',
                    now
                )
            }
        },

        /**
         * Adicionar entrada ao log de atividades
         */
        addLogEntry(message, type, time, errorDetails = null) {
            this.activityLog.unshift({
                id: Date.now() + Math.random(),
                message,
                type,
                time,
                errorDetails
            })
            
            // Manter apenas as últimas entradas
            if (this.activityLog.length > this.maxLogEntries) {
                this.activityLog = this.activityLog.slice(0, this.maxLogEntries)
            }
        },

        /**
         * Obter classe CSS para tipo de log
         */
        getLogEntryClass(type) {
            const classes = {
                'info': 'text-blue-600 bg-blue-50',
                'sending': 'text-yellow-600 bg-yellow-50',
                'success': 'text-emerald-600 bg-emerald-50',
                'error': 'text-red-600 bg-red-50',
                'completed': 'text-purple-600 bg-purple-50'
            }
            return classes[type] || 'text-gray-600 bg-gray-50'
        }
    },

    /**
     * Limpar polling quando componente for destruído
     */
    beforeUnmount() {
        this.stopExecutionPolling()
    }
}
</script>
