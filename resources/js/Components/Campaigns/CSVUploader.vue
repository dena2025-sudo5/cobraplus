<template>
    <div class="space-y-4">
        <!-- Área de Upload -->
        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
            <div class="text-center">
                <input 
                    ref="csvInput"
                    @change="handleFileSelect"
                    type="file" 
                    accept=".csv"
                    class="hidden"
                />
                
                <div v-if="!selectedFile">
                    <i class="fas fa-file-csv text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Upload de Arquivo CSV</h3>
                    <p class="text-gray-600 mb-4">Clique para selecionar um arquivo CSV com os contatos</p>
                    
                    <button 
                        @click="$refs.csvInput.click()"
                        type="button"
                        class="px-6 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 transition-colors"
                    >
                        Selecionar Arquivo CSV
                    </button>
                    
                    <!-- Exemplo de Formato -->
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg text-left">
                        <h4 class="text-sm font-medium text-blue-900 mb-2">Formato do arquivo CSV:</h4>
                        <div class="text-xs text-blue-800 font-mono bg-white p-2 rounded border">
                            nome,telefone,email<br>
                            João Silva,11999999999,joao@exemplo.com<br>
                            Maria Santos,11888888888,maria@exemplo.com
                        </div>
                        <p class="text-xs text-blue-700 mt-2">
                            <strong>Colunas obrigatórias:</strong> nome, telefone<br>
                            <strong>Colunas opcionais:</strong> email, empresa
                        </p>
                    </div>
                </div>
                
                <div v-else class="space-y-4">
                    <!-- Arquivo Selecionado -->
                    <div class="flex items-center justify-center space-x-3 p-4 bg-green-50 rounded-lg">
                        <i class="fas fa-file-csv text-2xl text-green-600"></i>
                        <div>
                            <p class="text-green-900 font-medium">{{ selectedFile.name }}</p>
                            <p class="text-green-700 text-sm">{{ formatFileSize(selectedFile.size) }}</p>
                        </div>
                        <button 
                            @click="removeFile"
                            type="button"
                            class="text-red-600 hover:text-red-800"
                        >
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Progress Bar -->
                    <div v-if="uploadProgress > 0 && uploadProgress < 100" class="w-full">
                        <div class="flex justify-between text-sm text-gray-600 mb-1">
                            <span>Processando arquivo...</span>
                            <span>{{ uploadProgress }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div 
                                class="bg-emerald-600 h-2 rounded-full transition-all duration-300"
                                :style="{ width: `${uploadProgress}%` }"
                            ></div>
                        </div>
                    </div>

                    <!-- Botão de Upload -->
                    <div v-if="!processing && uploadProgress === 0">
                        <button 
                            @click="uploadCSV"
                            type="button"
                            class="px-6 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 transition-colors"
                        >
                            <i class="fas fa-upload mr-2"></i>
                            Processar CSV
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resultados do Upload -->
        <div v-if="uploadResults" class="space-y-4">
            <!-- Estatísticas -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-600 text-xl mr-3"></i>
                        <div>
                            <p class="text-green-900 font-medium">{{ uploadResults.valid_contacts }}</p>
                            <p class="text-green-700 text-sm">Contatos Válidos</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-red-50 p-4 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl mr-3"></i>
                        <div>
                            <p class="text-red-900 font-medium">{{ uploadResults.invalid_contacts }}</p>
                            <p class="text-red-700 text-sm">Contatos Inválidos</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-users text-blue-600 text-xl mr-3"></i>
                        <div>
                            <p class="text-blue-900 font-medium">{{ uploadResults.total_processed }}</p>
                            <p class="text-blue-700 text-sm">Total Processados</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de Contatos Válidos (Prévia) -->
            <div v-if="uploadResults.contacts && uploadResults.contacts.length > 0" class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
                    <h3 class="text-sm font-medium text-gray-900">
                        Prévia dos Contatos ({{ Math.min(5, uploadResults.contacts.length) }} de {{ uploadResults.contacts.length }})
                    </h3>
                </div>
                
                <div class="divide-y divide-gray-200">
                    <div 
                        v-for="(contact, index) in uploadResults.contacts.slice(0, 5)" 
                        :key="index"
                        class="px-4 py-3"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ contact.name }}</p>
                                <p class="text-sm text-gray-600">{{ contact.phone }}</p>
                                <p v-if="contact.email" class="text-sm text-gray-500">{{ contact.email }}</p>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                    Válido
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Erros de Validação -->
            <div v-if="uploadResults.errors && uploadResults.errors.length > 0" class="bg-red-50 border border-red-200 rounded-lg p-4">
                <h3 class="text-sm font-medium text-red-900 mb-3">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    Erros Encontrados
                </h3>
                
                <div class="space-y-2 max-h-32 overflow-y-auto">
                    <div 
                        v-for="(error, index) in uploadResults.errors.slice(0, 10)" 
                        :key="index"
                        class="text-sm text-red-800 bg-white p-2 rounded border"
                    >
                        <strong>Linha {{ error.line }}:</strong> {{ error.message }}
                    </div>
                </div>
                
                <p v-if="uploadResults.errors.length > 10" class="text-xs text-red-700 mt-2">
                    E mais {{ uploadResults.errors.length - 10 }} erros...
                </p>
            </div>

            <!-- Ações -->
            <div class="flex justify-between items-center">
                <button 
                    @click="clearResults"
                    type="button"
                    class="px-4 py-2 text-sm border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 transition-colors"
                >
                    Novo Upload
                </button>
                
                <div v-if="uploadResults.valid_contacts > 0" class="text-sm text-green-700">
                    {{ uploadResults.valid_contacts }} contatos serão adicionados à campanha
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        uploadProgress: {
            type: Number,
            default: 0
        }
    },

    emits: ['csv-uploaded'],

    data() {
        return {
            selectedFile: null,
            processing: false,
            uploadResults: null
        }
    },

    methods: {
        handleFileSelect(event) {
            const file = event.target.files[0]
            if (file && file.type === 'text/csv') {
                this.selectedFile = file
                this.uploadResults = null
            } else {
                alert('Por favor, selecione um arquivo CSV válido')
                this.removeFile()
            }
        },

        removeFile() {
            this.selectedFile = null
            this.uploadResults = null
            this.$refs.csvInput.value = ''
            this.$emit('csv-uploaded', [])
        },

        async uploadCSV() {
            if (!this.selectedFile) return

            this.processing = true
            
            try {
                const formData = new FormData()
                formData.append('csv_file', this.selectedFile)

                const response = await axios.post('/campaigns/csv/upload', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    onUploadProgress: (progressEvent) => {
                        const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent.total)
                        this.$emit('update:uploadProgress', percentCompleted)
                    }
                })

                if (response.data.success) {
                    this.uploadResults = response.data.data
                    this.$emit('csv-uploaded', response.data.data.contacts || [])
                } else {
                    alert('Erro ao processar CSV: ' + response.data.message)
                }

            } catch (error) {
                console.error('Erro no upload:', error)
                alert('Erro ao fazer upload do arquivo')
            } finally {
                this.processing = false
                this.$emit('update:uploadProgress', 0)
            }
        },

        clearResults() {
            this.selectedFile = null
            this.uploadResults = null
            this.$refs.csvInput.value = ''
            this.$emit('csv-uploaded', [])
        },

        formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes'
            const k = 1024
            const sizes = ['Bytes', 'KB', 'MB', 'GB']
            const i = Math.floor(Math.log(bytes) / Math.log(k))
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
        }
    }
}
</script>