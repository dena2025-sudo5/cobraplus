<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import DesktopLayout from '@/Layouts/DesktopLayout.vue';
import TicketStatusBadge from '@/Components/Support/TicketStatusBadge.vue';
import TicketPriorityBadge from '@/Components/Support/TicketPriorityBadge.vue';
import TicketCategoryBadge from '@/Components/Support/TicketCategoryBadge.vue';
import MessageBubble from '@/Components/Support/MessageBubble.vue';
import MessageComposer from '@/Components/Support/MessageComposer.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';

const props = defineProps({
  ticket: Object,
  messages: Array,
  audits: Array
});

const showCloseModal = ref(false);
const closeForm = useForm({});
const reopenForm = useForm({});

const canClose = computed(() => {
  return props.ticket.status !== 'closed';
});

const canReopen = computed(() => {
  return props.ticket.status === 'closed';
});

const closeTicket = () => {
  closeForm.post(route('support.close', props.ticket.id), {
    preserveScroll: true,
    onSuccess: () => {
      showCloseModal.value = false;
    }
  });
};

const reopenTicket = () => {
  reopenForm.post(route('support.reopen', props.ticket.id), {
    preserveScroll: true
  });
};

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

    <div class="max-w-6xl mx-auto space-y-6">
      <!-- Ticket Header -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-start justify-between mb-4">
          <div class="flex-1">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ ticket.subject }}</h1>
            <div class="flex flex-wrap items-center gap-2">
              <TicketStatusBadge :status="ticket.status" />
              <TicketPriorityBadge :priority="ticket.priority" />
              <TicketCategoryBadge v-if="ticket.category" :category="ticket.category" />
            </div>
          </div>
          
          <div class="flex gap-2">
            <PrimaryButton
              v-if="canReopen"
              @click="reopenTicket"
              :disabled="reopenForm.processing"
            >
              <i class="fas fa-redo mr-2"></i>
              Reabrir
            </PrimaryButton>
            <DangerButton
              v-if="canClose"
              @click="showCloseModal = true"
              :disabled="closeForm.processing"
            >
              <i class="fas fa-times-circle mr-2"></i>
              Fechar Ticket
            </DangerButton>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4 border-t border-gray-200">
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
          <div v-if="ticket.assignee">
            <p class="text-xs text-gray-500 uppercase">Atribuído a</p>
            <p class="text-sm font-medium text-indigo-600 mt-1">
              <i class="fas fa-user-check mr-1"></i>
              {{ ticket.assignee.name }}
            </p>
          </div>
        </div>
      </div>

      <!-- Messages Timeline -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">
          <i class="fas fa-comments mr-2"></i>Conversação
        </h2>

        <div v-if="messages.length === 0" class="text-center py-8 text-gray-500">
          <i class="fas fa-inbox text-4xl mb-3 opacity-50"></i>
          <p>Nenhuma mensagem ainda</p>
        </div>

        <div v-else class="space-y-4">
          <MessageBubble
            v-for="message in messages"
            :key="message.id"
            :message="message"
            :is-own="message.user_id === $page.props.auth.user.id"
          />
        </div>
      </div>

      <!-- Message Composer -->
      <MessageComposer
        v-if="ticket.status !== 'closed'"
        :ticket-id="ticket.id"
        route-name="support.messages.store"
      />

      <!-- Audit Log (Collapsed) -->
      <details class="bg-white rounded-xl shadow-sm border border-gray-200">
        <summary class="px-6 py-4 cursor-pointer font-medium text-gray-900 hover:bg-gray-50 transition-colors">
          <i class="fas fa-history mr-2"></i>Histórico de Atividades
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

    <!-- Close Confirmation Modal -->
    <ConfirmationModal :show="showCloseModal" @close="showCloseModal = false">
      <template #title>
        Fechar Ticket
      </template>

      <template #content>
        Tem certeza que deseja fechar este ticket? Esta ação marcará o ticket como resolvido e não será mais possível adicionar mensagens.
      </template>

      <template #footer>
        <SecondaryButton @click="showCloseModal = false">
          Cancelar
        </SecondaryButton>

        <DangerButton
          class="ml-3"
          @click="closeTicket"
          :disabled="closeForm.processing"
        >
          {{ closeForm.processing ? 'Fechando...' : 'Sim, Fechar Ticket' }}
        </DangerButton>
      </template>
    </ConfirmationModal>
  </DesktopLayout>
</template>
