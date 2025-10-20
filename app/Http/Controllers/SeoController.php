<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $baseUrl = config('app.url');
        $now = now()->toIso8601String();
        
        $routes = Route::getRoutes();
        $publicRoutes = [];
        
        foreach ($routes as $route) {
            $methods = $route->methods();
            $uri = $route->uri();
            $name = $route->getName();
            $middleware = $route->middleware();
            
            if (!in_array('GET', $methods) && !in_array('HEAD', $methods)) {
                continue;
            }
            
            $hasAuthMiddleware = false;
            foreach ($middleware as $mw) {
                if (str_contains($mw, 'auth') || str_contains($mw, 'verified') || str_contains($mw, 'password.confirm')) {
                    $hasAuthMiddleware = true;
                    break;
                }
            }
            
            if ($hasAuthMiddleware) {
                continue;
            }
            
            if (str_contains($uri, 'api/') || 
                str_contains($uri, 'dashboard') || 
                str_contains($uri, 'user/') || 
                str_contains($uri, 'admin') ||
                str_contains($uri, 'verification/') ||
                str_contains($uri, 'sanctum/') ||
                str_contains($uri, 'two-factor') ||
                str_contains($uri, 'password/') ||
                str_contains($uri, 'email/verify') ||
                $uri === 'up') {
                continue;
            }
            
            if (str_contains($uri, '{') || str_contains($uri, 'webhook') || str_contains($uri, 'sitemap') || str_contains($uri, 'robots')) {
                continue;
            }
            
            $priority = '0.5';
            $changefreq = 'monthly';
            
            if ($uri === '/' || $uri === '') {
                $priority = '1.0';
                $changefreq = 'daily';
            } elseif ($name === 'login' || $name === 'register') {
                $priority = '0.8';
                $changefreq = 'monthly';
            } elseif ($name === 'plans' || str_contains($uri, 'plan')) {
                $priority = '0.9';
                $changefreq = 'weekly';
            } elseif ($name === 'checkout') {
                $priority = '0.7';
                $changefreq = 'monthly';
            }
            
            $publicRoutes[] = [
                'url' => '/' . ltrim($uri, '/'),
                'priority' => $priority,
                'changefreq' => $changefreq
            ];
        }
        
        $publicRoutes = array_unique($publicRoutes, SORT_REGULAR);
        
        foreach ($publicRoutes as $route) {
            $sitemap .= '<url>';
            $sitemap .= '<loc>' . htmlspecialchars($baseUrl . $route['url']) . '</loc>';
            $sitemap .= '<lastmod>' . $now . '</lastmod>';
            $sitemap .= '<changefreq>' . $route['changefreq'] . '</changefreq>';
            $sitemap .= '<priority>' . $route['priority'] . '</priority>';
            $sitemap .= '</url>';
        }
        
        $sitemap .= '</urlset>';
        
        return response($sitemap, 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
    
    public function robots(): Response
    {
        $content = "User-agent: *\n";
        $content .= "Allow: /\n";
        $content .= "Disallow: /admin\n";
        $content .= "Disallow: /dashboard\n";
        $content .= "Disallow: /api/\n";
        $content .= "\n";
        $content .= "Sitemap: " . config('app.url') . "/sitemap.xml\n";
        
        return response($content, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
