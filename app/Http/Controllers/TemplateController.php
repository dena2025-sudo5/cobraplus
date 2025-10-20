<?php

namespace App\Http\Controllers;

use App\Models\CampaignTemplate;
use App\Models\Campaign;
use App\Models\SystemConfiguration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TemplateController extends Controller
{
    public function index(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;

        $templates = CampaignTemplate::query()
            ->forTeam($teamId)
            ->with('campaign')
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        // Estatísticas
        $stats = [
            'total_templates' => CampaignTemplate::forTeam($teamId)->count(),
            'text_templates' => CampaignTemplate::forTeam($teamId)->where('message_type', 'text')->count(),
            'media_templates' => CampaignTemplate::forTeam($teamId)->where('message_type', 'media')->count(),
            'default_templates' => CampaignTemplate::forTeam($teamId)->where('is_default', true)->count(),
        ];

        return Inertia::render('Templates/Index', [
            'templates' => $templates,
            'stats' => $stats
        ]);
    }

    public function create(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;
        
        $campaigns = Campaign::forTeam($teamId)
            ->select('id', 'name', 'type')
            ->orderBy('name')
            ->get();

        $companyName = SystemConfiguration::get('company_name', 'CobraPLus', $teamId);

        return Inertia::render('Templates/Create', [
            'campaigns' => $campaigns,
            'company_name' => $companyName
        ]);
    }

    public function store(Request $request)
    {
        $teamId = auth()->user()->currentTeam->id;

        $validated = $request->validate([
            'campaign_id' => 'nullable|exists:campaigns,id',
            'name' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
            'message_type' => 'required|in:text,media',
            'media_url' => 'nullable|url',
            'attempt_number' => 'required|integer|min:1|max:10',
            'is_default' => 'boolean',
            'category' => 'nullable|string|max:100',
            'tags' => 'nullable|string|max:500'
        ]);

        CampaignTemplate::create([
            'team_id' => $teamId,
            'campaign_id' => $validated['campaign_id'],
            'name' => $validated['name'],
            'message' => $validated['message'],
            'message_type' => $validated['message_type'],
            'media_url' => $validated['media_url'] ?? null,
            'attempt_number' => $validated['attempt_number'],
            'is_default' => $validated['is_default'] ?? false,
            'category' => $validated['category'] ?? 'Geral',
            'tags' => $validated['tags']
        ]);

        return redirect('/templates')
            ->with('success', 'Template criado com sucesso!');
    }

    public function show(CampaignTemplate $template): InertiaResponse
    {
        $template->load('campaign');

        $teamId = auth()->user()->currentTeam->id;
        $companyName = SystemConfiguration::get('company_name', 'CobraPLus', $teamId);

        // Estatísticas de uso do template
        $stats = [
            'times_used' => $template->getUsageCount(),
            'last_used' => $template->getLastUsedDate(),
            'success_rate' => $template->getSuccessRate(),
            'total_messages' => $template->getTotalMessagesSent()
        ];

        return Inertia::render('Templates/Show', [
            'template' => $template,
            'stats' => $stats,
            'company_name' => $companyName
        ]);
    }

    public function edit(CampaignTemplate $template): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;
        
        $campaigns = Campaign::forTeam($teamId)
            ->select('id', 'name', 'type')
            ->orderBy('name')
            ->get();

        $companyName = SystemConfiguration::get('company_name', 'CobraPLus', $teamId);

        return Inertia::render('Templates/Edit', [
            'template' => $template,
            'campaigns' => $campaigns,
            'company_name' => $companyName
        ]);
    }

    public function update(Request $request, CampaignTemplate $template)
    {
        $validated = $request->validate([
            'campaign_id' => 'nullable|exists:campaigns,id',
            'name' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
            'message_type' => 'required|in:text,media',
            'media_url' => 'nullable|url',
            'attempt_number' => 'required|integer|min:1|max:10',
            'is_default' => 'boolean',
            'category' => 'nullable|string|max:100',
            'tags' => 'nullable|string|max:500'
        ]);

        $template->update($validated);

        return back()->with('success', 'Template atualizado com sucesso!');
    }

    public function destroy(CampaignTemplate $template)
    {
        $template->delete();

        return redirect('/templates')
            ->with('success', 'Template excluído com sucesso!');
    }

    public function duplicate(CampaignTemplate $template)
    {
        $teamId = auth()->user()->currentTeam->id;

        $newTemplate = $template->replicate();
        $newTemplate->team_id = $teamId;
        $newTemplate->name = $template->name . ' (Cópia)';
        $newTemplate->is_default = false;
        $newTemplate->save();

        return back()->with('success', 'Template duplicado com sucesso!');
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'customer_data' => 'nullable|array'
        ]);

        $teamId = auth()->user()->currentTeam->id;
        $companyName = SystemConfiguration::get('company_name', 'CobraPLus', $teamId);

        // Dados de exemplo para preview
        $sampleData = [
            'nome' => 'João Silva',
            'primeiro_nome' => 'João',
            'empresa' => $companyName,
            'telefone' => '(11) 99999-9999',
            'email' => 'joao@exemplo.com',
            'valor' => 'R$ 150,00',
            'vencimento' => '25/07/2025',
            'dias_atraso' => '3',
            'descricao' => 'Mensalidade do plano profissional'
        ];

        $message = $validated['message'];
        
        // Substituir variáveis
        foreach ($sampleData as $key => $value) {
            $message = str_replace("{{" . $key . "}}", $value, $message);
        }

        return response()->json([
            'preview' => $message,
            'variables_used' => $this->extractVariables($validated['message'])
        ]);
    }

    private function extractVariables($message): array
    {
        preg_match_all('/\{\{(\w+)\}\}/', $message, $matches);
        return array_unique($matches[1]);
    }
}
