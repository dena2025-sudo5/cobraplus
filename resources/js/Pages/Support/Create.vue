<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import FileInput from '@/Components/FileInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
  categories: Array
});

const form = useForm({
  category_id: '',
  subject: '',
  description: '',
  priority: 'medium',
  attachments: []
});

const fileInput = ref(null);

const submit = () => {
  form.post(route('support.store'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
      if (fileInput.value) {
        fileInput.value.clear();
      }
    }
  });
};

const handleFilesSelected = (files) => {
  form.attachments = files;
};

const priorityOptions = [
  { value: 'low', label: 'Baixa', icon: 'fa-arrow-down', color: 'text-gray-600' },
  { value: 'medium', label: 'Média', icon: 'fa-minus', color: 'text-blue-600' },
  { value: 'high', label: 'Alta', icon: 'fa-arrow-up', color: 'text-yellow-600' },
  { value: 'urgent', label: 'Urgente', icon: 'fa-exclamation-triangle', color: 'text-red-600' }
];
</script>

<template>
  <DesktopLayout title="Novo Ticket de Suporte">
    <Head title="Novo Ticket de Suporte" />

    <div class="max-w-4xl mx-auto">
      <!-- Header -->
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Novo Ticket de Suporte</h1>
        <p class="text-sm text-gray-600 mt-1">Descreva seu problema ou dúvida que nossa equipe irá ajudá-lo</p>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="space-y-6">
          <!-- Category -->
          <div>
            <InputLabel for="category" value="Categoria (opcional)" />
            <select
              id="category"
              v-model="form.category_id"
              class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
            >
              <option value="">Selecione uma categoria</option>
              <option
                v-for="category in categories"
                :key="category.id"
                :value="category.id"
              >
                {{ category.name }}
              </option>
            </select>
            <InputError :message="form.errors.category_id" class="mt-2" />
          </div>

          <!-- Subject -->
          <div>
            <InputLabel for="subject" value="Assunto *" />
            <TextInput
              id="subject"
              v-model="form.subject"
              type="text"
              class="mt-1 block w-full"
              placeholder="Digite o assunto do ticket"
              required
            />
            <InputError :message="form.errors.subject" class="mt-2" />
          </div>

          <!-- Description -->
          <div>
            <InputLabel for="description" value="Descrição *" />
            <TextareaInput
              id="description"
              v-model="form.description"
              :rows="6"
              class="mt-1 block w-full"
              placeholder="Descreva detalhadamente seu problema ou dúvida..."
              required
            />
            <p class="mt-1 text-xs text-gray-500">
              Quanto mais detalhes você fornecer, mais rápido poderemos ajudá-lo
            </p>
            <InputError :message="form.errors.description" class="mt-2" />
          </div>

          <!-- Priority -->
          <div>
            <InputLabel value="Prioridade *" />
            <div class="mt-2 grid grid-cols-2 md:grid-cols-4 gap-3">
              <label
                v-for="option in priorityOptions"
                :key="option.value"
                class="relative flex items-center justify-center p-4 border rounded-lg cursor-pointer transition-all"
                :class="[
                  form.priority === option.value
                    ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-500'
                    : 'border-gray-300 hover:border-gray-400'
                ]"
              >
                <input
                  type="radio"
                  v-model="form.priority"
                  :value="option.value"
                  class="sr-only"
                />
                <div class="text-center">
                  <i class="fas text-2xl mb-2" :class="[option.icon, option.color]"></i>
                  <div class="text-sm font-medium text-gray-900">{{ option.label }}</div>
                </div>
              </label>
            </div>
            <InputError :message="form.errors.priority" class="mt-2" />
          </div>

          <!-- Attachments -->
          <div>
            <InputLabel for="attachments" value="Anexos (opcional)" />
            <FileInput
              ref="fileInput"
              id="attachments"
              multiple
              accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt"
              :max-size="5120"
              @files-selected="handleFilesSelected"
              class="mt-1"
            />
            <p class="mt-1 text-xs text-gray-500">
              Máximo 5MB por arquivo. Formatos: JPG, PNG, GIF, PDF, DOC, XLS, TXT
            </p>
            <InputError :message="form.errors.attachments" class="mt-2" />
          </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-4 mt-8 pt-6 border-t border-gray-200">
          <SecondaryButton
            type="button"
            @click="$inertia.visit(route('support.index'))"
            :disabled="form.processing"
          >
            Cancelar
          </SecondaryButton>
          <PrimaryButton
            type="submit"
            :disabled="form.processing"
            :class="{ 'opacity-50': form.processing }"
          >
            <i class="fas fa-paper-plane mr-2"></i>
            {{ form.processing ? 'Criando...' : 'Criar Ticket' }}
          </PrimaryButton>
        </div>
      </form>
    </div>
  </DesktopLayout>
</template>
