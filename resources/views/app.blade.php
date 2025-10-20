<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $seo = $page['props']['seo'] ?? [];
            $appName = $seo['app_name'] ?? config('app.name', 'Laravel');
            $description = $seo['description'] ?? '';
            $keywords = is_array($seo['keywords'] ?? null) ? collect($seo['keywords'])->join(', ') : '';
        @endphp

        <title inertia>{{ $appName }}</title>

        @if($description)
            <meta name="description" content="{{ $description }}">
        @endif
        
        @if($keywords)
            <meta name="keywords" content="{{ $keywords }}">
        @endif
        
        <!-- Robots Meta Tags -->
        @if($seo['robots'] ?? '')
            <meta name="robots" content="{{ $seo['robots'] }}">
        @endif
        @if($seo['googlebot'] ?? '')
            <meta name="googlebot" content="{{ $seo['googlebot'] }}">
        @endif
        
        <!-- Canonical URL -->
        @if($seo['canonical_url'] ?? '')
            <link rel="canonical" href="{{ $seo['canonical_url'] }}">
        @endif

        <!-- Open Graph Meta Tags -->
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $seo['og_title'] ?? $appName }}">
        @if($seo['og_description'] ?? '')
            <meta property="og:description" content="{{ $seo['og_description'] }}">
        @endif
        @if($seo['og_image'] ?? '')
            <meta property="og:image" content="{{ $seo['og_image'] }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
        @endif
        @if($seo['og_url'] ?? '')
            <meta property="og:url" content="{{ $seo['og_url'] }}">
        @endif
        @if($seo['og_site_name'] ?? '')
            <meta property="og:site_name" content="{{ $seo['og_site_name'] }}">
        @endif
        @if($seo['og_locale'] ?? '')
            <meta property="og:locale" content="{{ $seo['og_locale'] }}">
        @endif

        <!-- Twitter Card Meta Tags -->
        <meta name="twitter:card" content="{{ $seo['twitter_card'] ?? 'summary_large_image' }}">
        <meta name="twitter:title" content="{{ $seo['twitter_title'] ?? $appName }}">
        @if($seo['twitter_description'] ?? '')
            <meta name="twitter:description" content="{{ $seo['twitter_description'] }}">
        @endif
        @if($seo['twitter_image'] ?? '')
            <meta name="twitter:image" content="{{ $seo['twitter_image'] }}">
        @endif
        @if($seo['twitter_site'] ?? '')
            <meta name="twitter:site" content="{{ $seo['twitter_site'] }}">
        @endif

        <!-- Favicons -->
        @if($seo['favicon_url'] ?? '')
            <link rel="icon" type="image/x-icon" href="{{ $seo['favicon_url'] }}">
            <link rel="shortcut icon" href="{{ $seo['favicon_url'] }}">
        @else
            <link rel="icon" type="image/x-icon" href="/favicon.ico">
            <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
            <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
            <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
            <link rel="icon" type="image/png" sizes="192x192" href="/android-chrome-192x192.png">
            <link rel="icon" type="image/png" sizes="512x512" href="/android-chrome-512x512.png">
            <link rel="manifest" href="/manifest.json">
        @endif
        
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        
        <!-- Mercado Pago SDK -->
        <script src="https://sdk.mercadopago.com/js/v2"></script>
        
        <!-- Schema.org JSON-LD -->
        @if(isset($seo['schema_org']))
        <script type="application/ld+json">
{!! json_encode($seo['schema_org'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
        </script>
        @endif

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
        
        <!-- PWA Service Worker -->
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/service-worker.js')
                        .then(registration => {
                            
                            registration.addEventListener('updatefound', () => {
                                const newWorker = registration.installing;
                                console.log('🔄 Nova versão do Service Worker encontrada');
                                
                                newWorker.addEventListener('statechange', () => {
                                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                        console.log('✅ Atualizando automaticamente para nova versão...');
                                        
                                        // Atualizar automaticamente sem pedir confirmação
                                        newWorker.postMessage({ type: 'SKIP_WAITING' });
                                        window.location.reload();
                                    }
                                });
                            });
                        })
                        .catch(error => {
                            console.error('❌ Falha ao registrar Service Worker:', error);
                        });
                    
                    let refreshing = false;
                    navigator.serviceWorker.addEventListener('controllerchange', () => {
                        if (!refreshing) {
                            refreshing = true;
                            window.location.reload();
                        }
                    });
                });
            }
        </script>
    </body>
</html>
