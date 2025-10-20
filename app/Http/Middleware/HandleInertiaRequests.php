<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'profile_photo_url' => $request->user()->profile_photo_url ?? null,
                    'current_team_id' => $request->user()->currentTeam->id ?? null,
                    'current_team' => $request->user()->currentTeam,
                    'roles' => $request->user()->roles()->get(['roles.id', 'name', 'slug']),
                ] : null,
            ],
            'superAdmin' => [
                'original_team_id' => session('original_team_id'),
                'is_accessing_tenant' => session('original_team_id') !== null,
            ],
            'jetstream' => [
                'canCreateTeams' => false,
                'canManageTwoFactorAuthentication' => true,
                'canUpdatePassword' => true,
                'canUpdateProfileInformation' => true,
                'hasEmailVerification' => true,
                'flash' => $request->session()->get('flash', []),
                'hasAccountDeletionFeatures' => true,
                'hasApiFeatures' => true,
                'hasTeamFeatures' => false,
                'hasTermsAndPrivacyPolicyFeature' => true,
                'managesProfilePhotos' => true,
            ],
            'flash' => [
                'message' => session('message'),
                'success' => session('success'), 
                'error' => session('error'),
                'upgrade_url' => session('upgrade_url'),
            ],
            'csrf_token' => csrf_token(),
            'recaptcha' => [
                'enabled' => \App\Models\SystemConfiguration::getForTeam(1, 'google_recaptcha_enabled', false),
                'site_key' => \App\Models\SystemConfiguration::getForTeam(1, 'google_recaptcha_site_key', ''),
                'version' => \App\Models\SystemConfiguration::getForTeam(1, 'google_recaptcha_version', 'v3'),
            ],
        ];
    }
}
