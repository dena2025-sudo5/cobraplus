<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketCategory;
use App\Services\SupportTicketService;
use App\Services\SupportTicketMessageService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class SupportTicketController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private SupportTicketService $ticketService,
        private SupportTicketMessageService $messageService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', SupportTicket::class);

        $status = $request->get('status');
        $priority = $request->get('priority');
        $search = $request->get('search');

        $tickets = SupportTicket::with(['category', 'opener', 'assignee'])
            ->when($status, fn($query) => $query->where('status', $status))
            ->when($priority, fn($query) => $query->where('priority', $priority))
            ->when($search, fn($query) => 
                $query->where(function($q) use ($search) {
                    $q->where('subject', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                })
            )
            ->orderBy('last_activity_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $stats = $this->ticketService->getTicketStats(auth()->user()->currentTeam);

        return Inertia::render('Support/Index', [
            'tickets' => $tickets,
            'stats' => $stats,
            'filters' => [
                'status' => $status,
                'priority' => $priority,
                'search' => $search,
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', SupportTicket::class);

        $categories = SupportTicketCategory::active()
            ->forTeam(auth()->user()->current_team_id)
            ->orderBy('display_order')
            ->get();

        return Inertia::render('Support/Create', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', SupportTicket::class);

        $validated = $request->validate([
            'category_id' => 'nullable|exists:support_ticket_categories,id',
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,urgent',
            'channel_type' => 'sometimes|in:internal,external',
            'attachments.*' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt',
        ]);

        $validated['channel_type'] = $validated['channel_type'] ?? SupportTicket::DEFAULT_CHANNEL_TYPE;

        $ticket = $this->ticketService->createTicket($validated, auth()->user());

        $this->messageService->addMessage(
            $ticket,
            auth()->user(),
            $validated['description'],
            'public',
            $request->file('attachments', [])
        );

        $successMessage = $ticket->isExternal() 
            ? 'Ticket de suporte enviado com sucesso! Aguarde resposta do administrador.' 
            : 'Ticket criado com sucesso!';

        return redirect()->route('support.show', $ticket->id)
            ->with('success', $successMessage);
    }

    public function show(SupportTicket $supportTicket)
    {
        $this->authorize('view', $supportTicket);

        $supportTicket->load(['category', 'opener', 'assignee', 'team']);
        
        $messages = $this->messageService->getMessages($supportTicket, auth()->user());
        
        $audits = $supportTicket->audits()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Support/Show', [
            'ticket' => $supportTicket,
            'messages' => $messages,
            'audits' => $audits,
        ]);
    }

    public function update(Request $request, SupportTicket $supportTicket)
    {
        $this->authorize('update', $supportTicket);

        $validated = $request->validate([
            'subject' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'category_id' => 'sometimes|nullable|exists:support_ticket_categories,id',
            'priority' => 'sometimes|in:low,medium,high,urgent',
        ]);

        $this->ticketService->updateTicket($supportTicket, $validated, auth()->user());

        return back()->with('success', 'Ticket atualizado com sucesso!');
    }

    public function addMessage(Request $request, SupportTicket $supportTicket)
    {
        $this->authorize('addMessage', $supportTicket);

        $validated = $request->validate([
            'body' => 'required|string',
            'attachments.*' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt',
        ]);

        $this->messageService->addMessage(
            $supportTicket,
            auth()->user(),
            $validated['body'],
            'public',
            $request->file('attachments', [])
        );

        return back()->with('success', 'Mensagem enviada com sucesso!');
    }

    public function close(SupportTicket $supportTicket)
    {
        $this->authorize('update', $supportTicket);

        $this->ticketService->closeTicket($supportTicket, auth()->user());

        return back()->with('success', 'Ticket fechado com sucesso!');
    }

    public function reopen(SupportTicket $supportTicket)
    {
        $this->authorize('update', $supportTicket);

        $this->ticketService->reopenTicket($supportTicket, auth()->user());

        return back()->with('success', 'Ticket reaberto com sucesso!');
    }
}
