<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaPageMeta
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $routeName = $route?->getName() ?? '';
        
        $pageMeta = $this->getPageMeta($routeName);
        
        Inertia::share('pageMeta', $pageMeta);
        
        return $next($request);
    }
    
    private function getPageMeta(string $routeName): array
    {
        $metaMap = [
            'dashboard' => [
                'title' => 'Dashboard - CobraPLus',
                'description' => 'Painel de controle completo para gestão de cobranças e finanças empresariais',
            ],
            'customers.index' => [
                'title' => 'Clientes - CobraPLus',
                'description' => 'Gestão completa de clientes com controle de inadimplência e histórico de pagamentos',
            ],
            'financial.index' => [
                'title' => 'Financeiro - CobraPLus',
                'description' => 'Controle financeiro empresarial: contas a receber, a pagar e gestão de recebíveis',
            ],
            'campaigns.index' => [
                'title' => 'Campanhas - CobraPLus',
                'description' => 'Automação de cobranças via WhatsApp com campanhas inteligentes de recuperação',
            ],
            'products.index' => [
                'title' => 'Produtos - CobraPLus',
                'description' => 'Catálogo de produtos e serviços para gestão de vendas e cobranças',
            ],
            'sales.index' => [
                'title' => 'Vendas - CobraPLus',
                'description' => 'Sistema de vendas integrado com controle de estoque e faturamento',
            ],
            'reports.index' => [
                'title' => 'Relatórios - CobraPLus',
                'description' => 'Relatórios financeiros detalhados e análises de performance de cobranças',
            ],
            'plans' => [
                'title' => 'Planos - CobraPLus',
                'description' => 'Escolha o plano ideal para seu negócio: gestão de cobranças e WhatsApp automatizado',
            ],
            'login' => [
                'title' => 'Login - CobraPLus',
                'description' => 'Acesse sua conta CobraPLus para gerenciar cobranças e finanças',
            ],
            'register' => [
                'title' => 'Cadastro - CobraPLus',
                'description' => 'Crie sua conta grátis e comece a organizar suas cobranças hoje mesmo',
            ],
        ];
        
        return $metaMap[$routeName] ?? [
            'title' => 'CobraPLus - Sistema de Gestão de Cobranças',
            'description' => 'Sistema completo de gestão de cobranças com WhatsApp integrado',
        ];
    }
}
