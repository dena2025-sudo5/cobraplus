<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\SupportTicketAttachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class SupportTicketMessageService
{
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    public function __construct(
        private SupportTicketAuditService $auditService
    ) {}

    public function addMessage(
        SupportTicket $ticket,
        User $user,
        string $body,
        string $visibility = 'public',
        array $attachments = []
    ): SupportTicketMessage {
        return DB::transaction(function () use ($ticket, $user, $body, $visibility, $attachments) {
            $sanitizedBody = $this->sanitizeMessage($body);

            if ($ticket->isExternal() && !$user->can('viewInternalMessages', $ticket) && $visibility === 'internal') {
                $visibility = 'public';
            }

            $messageTeamId = $ticket->isExternal() ? $ticket->requester_team_id : $ticket->team_id;

            $message = SupportTicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'team_id' => $messageTeamId,
                'body' => $sanitizedBody,
                'visibility' => $visibility,
            ]);

            if (!$ticket->first_response_at && $user->hasRole('super-admin') && $ticket->isExternal()) {
                $ticket->update(['first_response_at' => now()]);
            }

            if (!empty($attachments)) {
                foreach ($attachments as $file) {
                    $this->attachFile($message, $file, $messageTeamId);
                }
            }

            $this->auditService->logAction(
                $ticket,
                $user,
                'message_added',
                null,
                ['visibility' => $visibility, 'has_attachments' => !empty($attachments)],
                "Nova mensagem adicionada ({$visibility})"
            );

            return $message->fresh(['user', 'attachments']);
        });
    }

    public function editMessage(
        SupportTicketMessage $message,
        string $newBody,
        User $user
    ): SupportTicketMessage {
        $sanitizedBody = $this->sanitizeMessage($newBody);

        $message->update([
            'body' => $sanitizedBody,
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        return $message;
    }

    public function deleteMessage(SupportTicketMessage $message): bool
    {
        return DB::transaction(function () use ($message) {
            foreach ($message->attachments as $attachment) {
                $this->deleteAttachment($attachment);
            }

            return $message->delete();
        });
    }

    private function attachFile(SupportTicketMessage $message, UploadedFile $file, int $teamId): SupportTicketAttachment
    {
        $this->validateFile($file);

        $filename = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $uniqueFilename = Str::uuid() . '.' . $extension;
        $path = "support-tickets/{$teamId}/" . date('Y/m/d') . "/{$uniqueFilename}";

        Storage::disk('local')->put($path, $file->getContent());

        return SupportTicketAttachment::create([
            'support_ticket_message_id' => $message->id,
            'team_id' => $teamId,
            'disk' => 'local',
            'path' => $path,
            'filename' => $filename,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'virus_scan_status' => 'pending',
        ]);
    }

    private function deleteAttachment(SupportTicketAttachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }

    private function validateFile(UploadedFile $file): void
    {
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new \InvalidArgumentException('Arquivo muito grande. Tamanho máximo: 5MB');
        }

        if (!in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES)) {
            throw new \InvalidArgumentException('Tipo de arquivo não permitido');
        }
    }

    private function sanitizeMessage(string $message): string
    {
        return strip_tags($message, '<br><b><i><u><a><p><ul><ol><li>');
    }

    public function getMessages(SupportTicket $ticket, User $user): \Illuminate\Database\Eloquent\Collection
    {
        $query = $ticket->messages()->with(['user', 'attachments']);

        $canViewInternalMessages = $user->can('viewInternalMessages', $ticket);

        if (!$canViewInternalMessages) {
            $query->where('visibility', 'public');
        }

        return $query->orderBy('created_at', 'asc')->get();
    }
}
