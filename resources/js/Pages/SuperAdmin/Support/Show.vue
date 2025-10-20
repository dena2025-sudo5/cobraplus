<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TicketStatusBadge from '@/Components/Support/TicketStatusBadge.vue';
import TicketPriorityBadge from '@/Components/Support/TicketPriorityBadge.vue';
import TicketCategoryBadge from '@/Components/Support/TicketCategoryBadge.vue';
import MessageBubble from '@/Components/Support/MessageBubble.vue';
import MessageComposer from '@/Components/Support/MessageComposer.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';

const props = defineProps({
  ticket: Object,
  messages: Array,
  audits: Array,
  admins: Array
});

const assignForm = useForm({
  assigned_to_user_id: props.ticket.assigned_to_user_id || ''
});

const statusForm = useForm({
  status: props.ticket.status
});

const priorityForm = useForm({
  priority: props.ticket.priority
});

const showInternalNotes = ref(true);

const assignTicket = () => {
  assignForm.post(route('super-admin.support.assign', props.ticket.id), {
    preserveScroll: true
  });
};

const changeStatus = () => {
  statusForm.post(route('super-admin.support.change-status', props.ticket.id), {
    preserveScroll: true
  });
};

const changePriority = () => {
  priorityForm.post(route('super-admin.support.change-priority', props.ticket.id), {
    preserveScroll: true
  });
};

const filteredMessages = computed(() => {
  if (showInternalNotes.value) {
    return props.messages;
  }
  return props.messages.filter(msg => msg.visibility === 'public');
});

const formatDate = (date) => {
  return new Date(date).toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};
</script>

<template>
  <DesktopLayout :title="ticket.subject">
    <Head :title="ticket.subject" />

    <div class="max-w-7xl mx-auto space-y-6">
      <!-- Ticket Header -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-start justify-between mb-4">
          <div class="flex-1">
            <div class="flex items-center gap-2 mb-2">
              <span class="text-sm font-medium text-gray-500">
                <i class="fas fa-building mr-1"></i>{{ ticket.team?.name }}
              </span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mb-3">{{ ticket.subject }}</h1>
            <div class="flex flex-wrap items-center gap-2">
              <TicketStatusBadge :status="ticket.status" />
              <TicketPriorityBadge :priority="ticket.priority" />
              <TicketCategoryBadge v-if="ticket.category" :category="ticket.category" />
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-4 border-t border-gray-200">
          <div>
            <p class="text-xs text-gray-500 uppercase">Aberto por</p>
            <p class="text-sm font-medium text-gray-900 mt-1">
              <i class="fas fa-user mr-1"></i>
              {{ ticket.opener?.name }}
            </p>
          </div>
          <div>
            <p class="text-xs text-gray-500 uppercase">Data de Abertura</p>
            <p class="text-sm font-medium text-gray-900 mt-1">
              <i class="fas fa-calendar mr-1"></i>
              {{ formatDate(ticket.created_at) }}
            </p>
          </div>
          <div>
            <p class="text-xs text-gray-500 uppercase">Última Atividade</p>
            <p class="text-sm font-medium text-gray-900 mt-1">
              <i class="fas fa-clock mr-1"></i>
              {{ formatDate(ticket.last_activity_at || ticket.created_at) }}
            </p>
          </div>
          <div v-if="ticket.assignee">
            <p class="text-xs text-gray-500 uppercase">Atribuído a</p>
            <p class="text-sm font-medium text-indigo-600 mt-1">
              <i class="fas fa-user-check mr-1"></i>
              {{ ticket.assignee.name }}
            </p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Messages Column -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Messages Timeline -->
          <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
              <h2 class="text-lg font-semibold text-gray-900">
                <i class="fas fa-comments mr-2"></i>Conversação
              </h2>
              <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                <input
                  type="checkbox"
                  v-model="showInternalNotes"
                  class="rounded text-indigo-600 focus:ring-indigo-500"
                />
                Mostrar notas internas
              </label>
            </div>

            <div v-if="filteredMessages.length === 0" class="text-center py-8 text-gray-500">
              <i class="fas fa-inbox text-4xl mb-3 opacity-50"></i>
              <p>Nenhuma mensagem ainda</p>
            </div>

            <div v-else class="space-y-4">
              <MessageBubble
                v-for="message in filteredMessages"
                :key="message.id"
                :message="message"
                :is-own="message.user_id === $page.props.auth.user.id"
              />
            </div>
          </div>

          <!-- Message Composer -->
          <MessageComposer
            :ticket-id="ticket.id"
            route-name="super-admin.support.add-message"
            :can-add-internal="true"
          />
        </div>

        <!-- Management Panel -->
        <div class="space-y-6">
          <!-- Assignment -->
          <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
              <i class="fas fa-user-check mr-2"></i>Atribuição
            </h3>
            <form @submit.prevent="assignTicket" class="space-y-4">
              <div>
                <InputLabel for="assigned_to" value="Atribuir a" />
                <select
                  id="assigned_to"
                  v-model="assignForm.assigned_to_user_id"
                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md"
                >
                  <option value="">Não atribuído</option>
                  <option v-for="admin in admins" :key="admin.id" :value="admin.id">
                    {{ admin.name }}
                  </option>
                </select>
              </div>
              <PrimaryButton
                type="submit"
                :disabled="assignForm.processing"
                class="w-full"
              >
                {{ assignForm.processing ? 'Salvando...' : 'Atribuir' }}
              </PrimaryButton>
            </form>
          </div>

          <!-- Status Management -->
          <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
              <i class="fas fa-flag mr-2"></i>Status
            </h3>
            <form @submit.prevent="changeStatus" class="space-y-4">
              <div>
                <InputLabel for="status" value="Alterar status" />
                <select
                  id="status"
                  v-model="statusForm.status"
                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md"
                >
                  <option value="open">Aberto</option>
                  <option value="in_progress">Em Progresso</option>
                  <option value="waiting_customer">Aguardando Cliente</option>
                  <option value="resolved">Resolvido</option>
                  <option value="closed">Fechado</option>
                </select>
              </div>
              <PrimaryButton
                type="submit"
                :disabled="statusForm.processing"
                class="w-full"
              >
                {{ statusForm.processing ? 'Salvando...' : 'Atualizar Status' }}
              </PrimaryButton>
            </form>
          </div>

          <!-- Priority Management -->
          <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
              <i class="fas fa-exclamation-circle mr-2"></i>Prioridade
            </h3>
            <form @submit.prevent="changePriority" class="space-y-4">
              <div>
                <InputLabel for="priority" value="Alterar prioridade" />
                <select
                  id="priority"
                  v-model="priorityForm.priority"
                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md"
                >
                  <option value="low">Baixa</option>
                  <option value="medium">Média</option>
                  <option value="high">Alta</option>
                  <option value="urgent">Urgente</option>
                </select>
              </div>
              <PrimaryButton
                type="submit"
                :disabled="priorityForm.processing"
                class="w-full"
              >
                {{ priorityForm.processing ? 'Salvando...' : 'Atualizar Prioridade' }}
              </PrimaryButton>
            </form>
          </div>

          <!-- Audit Log -->
          <details class="bg-white rounded-xl shadow-sm border border-gray-200">
            <summary class="px-6 py-4 cursor-pointer font-medium text-gray-900 hover:bg-gray-50 transition-colors">
              <i class="fas fa-history mr-2"></i>Histórico
            </summary>
            <div class="px-6 pb-6">
              <div class="space-y-3 mt-4">
                <div
                  v-for="audit in audits"
                  :key="audit.id"
                  class="flex items-start gap-3 text-sm"
                >
                  <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-circle text-xs text-gray-400"></i>
                  </div>
                  <div class="flex-1">
                    <p class="text-gray-900">
                      <span class="font-medium">{{ audit.user?.name }}</span>
                      {{ audit.description }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">{{ formatDate(audit.created_at) }}</p>
                  </div>
                </div>
              </div>
            </div>
          </details>
        </div>
      </div>
    </div>
  </DesktopLayout>
</template>

<script>
import { computed } from 'vue';
export default {
  setup() {
    return { computed };
  }
};
</script>
