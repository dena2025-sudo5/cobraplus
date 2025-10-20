<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\SupportTicketCategory;
use App\Models\Team;
use App\Models\User;
use App\Services\SupportTicketService;
use App\Services\SupportTicketMessageService;
use App\Services\SupportTicketAuditService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SuperAdminSupportController extends Controller
{
    public function __construct(
        private SupportTicketService $ticketService,
        private SupportTicketMessageService $messageService,
        private SupportTicketAuditService $auditService
    ) {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasRole('super-admin')) {
                abort(403, 'Acesso negado');
            }
            return $next($request);
        });
    }

    public function dashboard()
    {
        $stats = $this->ticketService->getAllTicketsStats();
        
        $recentTickets = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->with(['team', 'opener', 'assignee', 'category'])
            ->orderBy('last_activity_at', 'desc')
            ->limit(10)
            ->get();

        $urgentTickets = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->where('priority', 'urgent')
            ->where('status', '!=', 'closed')
            ->with(['team', 'opener'])
            ->limit(10)
            ->get();

        $unassignedTickets = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->whereNull('assigned_to_user_id')
            ->where('status', '!=', 'closed')
            ->with(['team', 'opener'])
            ->limit(10)
            ->get();

        return Inertia::render('SuperAdmin/Support/Dashboard', [
            'stats' => $stats,
            'recentTickets' => $recentTickets,
            'urgentTickets' => $urgentTickets,
            'unassignedTickets' => $unassignedTickets,
        ]);
    }

    public function index(Request $request)
    {
        $status = $request->get('status');
        $priority = $request->get('priority');
        $teamId = $request->get('team_id');
        $assigned = $request->get('assigned');
        $search = $request->get('search');

        $tickets = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->with(['team', 'category', 'opener', 'assignee'])
            ->when($status, fn($query) => $query->where('status', $status))
            ->when($priority, fn($query) => $query->where('priority', $priority))
            ->when($teamId, fn($query) => $query->where('team_id', $teamId))
            ->when($assigned === 'me', fn($query) => $query->where('assigned_to_user_id', auth()->id()))
            ->when($assigned === 'unassigned', fn($query) => $query->whereNull('assigned_to_user_id'))
            ->when($search, fn($query) => 
                $query->where(function($q) use ($search) {
                    $q->where('subject', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhereHas('team', fn($tq) => $tq->where('name', 'LIKE', "%{$search}%"));
                })
            )
            ->orderBy('last_activity_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $teams = Team::select('id', 'name')->orderBy('name')->get();
        $admins = User::whereHas('roles', fn($q) => $q->where('slug', 'super-admin'))->get();

        return Inertia::render('SuperAdmin/Support/Index', [
            'tickets' => $tickets,
            'teams' => $teams,
            'admins' => $admins,
            'filters' => [
                'status' => $status,
                'priority' => $priority,
                'team_id' => $teamId,
                'assigned' => $assigned,
                'search' => $search,
            ],
        ]);
    }

    public function show(SupportTicket $supportTicket)
    {
        $supportTicket = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->with(['team', 'category', 'opener', 'assignee'])
            ->findOrFail($supportTicket->id);

        $messages = SupportTicketMessage::withoutGlobalScope('message_team_scope_conditional')
            ->where('support_ticket_id', $supportTicket->id)
            ->with(['user', 'attachments'])
            ->orderBy('created_at', 'asc')
            ->get();

        $audits = $this->auditService->getTicketHistory($supportTicket);

        $admins = User::whereHas('roles', fn($q) => $q->where('slug', 'super-admin'))->get();

        return Inertia::render('SuperAdmin/Support/Show', [
            'ticket' => $supportTicket,
            'messages' => $messages,
            'audits' => $audits,
            'admins' => $admins,
        ]);
    }

    public function assign(Request $request, SupportTicket $supportTicket)
    {
        $validated = $request->validate([
            'assigned_to_user_id' => 'nullable|exists:users,id',
        ]);

        $supportTicket = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->findOrFail($supportTicket->id);

        $this->ticketService->assignTicket(
            $supportTicket,
            $validated['assigned_to_user_id'],
            auth()->user()
        );

        return back()->with('success', 'Ticket atribuído com sucesso!');
    }

    public function changeStatus(Request $request, SupportTicket $supportTicket)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,waiting_customer,resolved,closed',
        ]);

        $supportTicket = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->findOrFail($supportTicket->id);

        $this->ticketService->changeStatus(
            $supportTicket,
            $validated['status'],
            auth()->user()
        );

        return back()->with('success', 'Status atualizado com sucesso!');
    }

    public function changePriority(Request $request, SupportTicket $supportTicket)
    {
        $validated = $request->validate([
            'priority' => 'required|in:low,medium,high,urgent',
        ]);

        $supportTicket = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->findOrFail($supportTicket->id);

        $this->ticketService->changePriority(
            $supportTicket,
            $validated['priority'],
            auth()->user()
        );

        return back()->with('success', 'Prioridade atualizada com sucesso!');
    }

    public function addMessage(Request $request, SupportTicket $supportTicket)
    {
        $validated = $request->validate([
            'body' => 'required|string',
            'visibility' => 'required|in:public,internal',
            'attachments.*' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt',
        ]);

        $supportTicket = SupportTicket::withoutGlobalScope('team_scope_conditional')
            ->findOrFail($supportTicket->id);

        $this->messageService->addMessage(
            $supportTicket,
            auth()->user(),
            $validated['body'],
            $validated['visibility'],
            $request->file('attachments', [])
        );

        return back()->with('success', 'Mensagem enviada com sucesso!');
    }

    public function categories()
    {
        $categories = SupportTicketCategory::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
            ->where('is_system', true)
            ->orderBy('display_order')
            ->get();

        return Inertia::render('SuperAdmin/Support/Categories', [
            'categories' => $categories,
        ]);
    }
}
