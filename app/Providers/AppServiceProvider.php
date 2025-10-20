<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use App\Models\SystemConfiguration;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force UTF-8 encoding for proper log handling
        mb_internal_encoding('UTF-8');
        ini_set('default_charset', 'UTF-8');
        
        // Force HTTPS URLs for Replit environment - enhanced configuration
        if (str_contains(request()->getHost(), '.replit.dev') || 
            request()->header('x-forwarded-proto') === 'https' || 
            request()->isSecure()) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
            
            // Force root URL to be current Replit domain for proper Inertia links
            if (str_contains(request()->getHost(), '.replit.dev')) {
                $currentUrl = 'https://' . request()->getHost();
                config(['app.url' => $currentUrl]);
                $_ENV['APP_URL'] = $currentUrl;
                
                // Verificar se Ziggy precisa ser atualizado
                $ziggyFile = base_path('resources/js/ziggy.js');
                if (file_exists($ziggyFile)) {
                    $ziggyContent = file_get_contents($ziggyFile);
                    if (strpos($ziggyContent, 'localhost') !== false || 
                        strpos($ziggyContent, request()->getHost()) === false) {
                        // Ziggy está desatualizado - marcar para regeneração
                        app()->singleton('ziggy_needs_update', function() { return true; });
                    }
                }
            }
            
            // Force secure session cookies ONLY when actually using HTTPS
            config(['session.secure' => true]);
            config(['session.same_site' => 'lax']);
        }

        // Ajuste dinâmico de APP_URL em ambiente local com subdiretório (ex: /cobraplus/public)
        if (!str_contains(request()->getHost(), '.replit.dev')) {
            $schemeHost = request()->getSchemeAndHttpHost(); // ex: http://localhost:8000 ou http://localhost
            $basePath = trim((string) request()->getBaseUrl(), '/'); // ex: cobraplus/public ou vazio

            $computedAppUrl = $schemeHost . ($basePath ? '/' . $basePath : '');

            // Atualizar APP_URL apenas se diferente do atual para evitar sobrescrever produção
            if (config('app.url') !== $computedAppUrl) {
                config(['app.url' => $computedAppUrl]);
                $_ENV['APP_URL'] = $computedAppUrl;
            }
        }

        // Registrar policies
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Sale::class, \App\Policies\SalePolicy::class);

        // Increase PHP limits for file uploads
        ini_set('upload_max_filesize', '128M');
        ini_set('post_max_size', '128M');
        ini_set('memory_limit', '256M');
        ini_set('max_execution_time', '300');
        ini_set('max_input_time', '300');
        ini_set('max_input_vars', '3000');

        // Compartilhar configurações SEO globais via Inertia
        Inertia::share([
            'seo' => function () {
                // Buscar configurações SEO do super admin (team_id = 1)
                $appName = SystemConfiguration::get('seo_app_name', config('app.name', 'Laravel'), 1);
                $description = SystemConfiguration::get('seo_description', '', 1);
                $keywords = SystemConfiguration::get('seo_keywords', [], 1);
                
                // Open Graph
                $ogTitle = SystemConfiguration::get('seo_og_title', $appName, 1);
                $ogDescription = SystemConfiguration::get('seo_og_description', $description, 1);
                $ogImagePath = SystemConfiguration::get('seo_og_image', '', 1);
                $ogSiteName = SystemConfiguration::get('seo_og_site_name', $appName, 1);
                $ogLocale = SystemConfiguration::get('seo_og_locale', 'pt_BR', 1);
                
                // Twitter Card
                $twitterCard = SystemConfiguration::get('seo_twitter_card', 'summary_large_image', 1);
                $twitterTitle = SystemConfiguration::get('seo_twitter_title', $appName, 1);
                $twitterDescription = SystemConfiguration::get('seo_twitter_description', $description, 1);
                $twitterImagePath = SystemConfiguration::get('seo_twitter_image', '', 1);
                $twitterSite = SystemConfiguration::get('seo_twitter_site', '', 1);
                
                // Robots & SEO
                $robots = SystemConfiguration::get('seo_robots', 'index, follow', 1);
                $googlebot = SystemConfiguration::get('seo_googlebot', 'index, follow', 1);
                
                // Branding
                $faviconPath = SystemConfiguration::get('seo_favicon_path', '', 1);
                $logoPath = SystemConfiguration::get('seo_logo_path', '', 1);
                
                // Converter paths para URLs públicas
                // Se o path começa com http, usa direto; se não, verifica se está em storage/ ou images/
                $ogImageUrl = $ogImagePath ? (
                    str_starts_with($ogImagePath, 'http') 
                        ? $ogImagePath 
                        : (str_contains($ogImagePath, '/') 
                            ? asset($ogImagePath) 
                            : asset('images/' . $ogImagePath))
                ) : '';
                $twitterImageUrl = $twitterImagePath ? (
                    str_starts_with($twitterImagePath, 'http') 
                        ? $twitterImagePath 
                        : (str_contains($twitterImagePath, '/') 
                            ? asset($twitterImagePath) 
                            : asset('images/' . $twitterImagePath))
                ) : '';
                $faviconUrl = $faviconPath ? asset('storage/' . $faviconPath) : '';
                $logoUrl = $logoPath ? asset('storage/' . $logoPath) : '';
                
                // Schema.org JSON-LD para SoftwareApplication
                $schemaOrg = [
                    '@context' => 'https://schema.org',
                    '@type' => 'SoftwareApplication',
                    'name' => $appName,
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'offers' => [
                        '@type' => 'Offer',
                        'price' => '0',
                        'priceCurrency' => 'BRL',
                        'description' => 'Planos variados disponíveis'
                    ],
                    'aggregateRating' => [
                        '@type' => 'AggregateRating',
                        'ratingValue' => '4.8',
                        'ratingCount' => '150'
                    ],
                    'featureList' => [
                        'Gestão de Cobranças',
                        'Notificações WhatsApp',
                        'Controle Financeiro',
                        'Gestão de Clientes',
                        'Relatórios e Análises',
                        'Integração Mercado Pago'
                    ]
                ];
                
                if ($description) {
                    $schemaOrg['description'] = $description;
                }
                
                if ($logoUrl) {
                    $schemaOrg['image'] = $logoUrl;
                }
                
                return [
                    'app_name' => $appName,
                    'description' => $description,
                    'keywords' => is_array($keywords) ? $keywords : [],
                    'og_title' => $ogTitle,
                    'og_description' => $ogDescription,
                    'og_image' => $ogImageUrl,
                    'og_site_name' => $ogSiteName,
                    'og_locale' => $ogLocale,
                    'og_url' => request()->url(),
                    'twitter_card' => $twitterCard,
                    'twitter_title' => $twitterTitle,
                    'twitter_description' => $twitterDescription,
                    'twitter_image' => $twitterImageUrl,
                    'twitter_site' => $twitterSite,
                    'robots' => $robots,
                    'googlebot' => $googlebot,
                    'canonical_url' => request()->url(),
                    'favicon_url' => $faviconUrl,
                    'logo_url' => $logoUrl,
                    'schema_org' => $schemaOrg,
                ];
            }
        ]);
    }
}
