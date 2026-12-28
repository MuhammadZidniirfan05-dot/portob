<?php

namespace App\Http\Middleware;

use App\Models\Profile;
use Illuminate\Http\Request;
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
            'siteProfile' => function (): array {
                $profile = Profile::query()->first([
                    'full_name',
                    'tagline',
                    'contact_email',
                    'contact_phone',
                ]);

                return [
                    'full_name' => $profile?->full_name ?? config('app.name', 'Portofolio'),
                    'tagline' => $profile?->tagline,
                    'contact_email' => $profile?->contact_email,
                    'contact_phone' => $profile?->contact_phone,
                ];
            },
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
        ];
    }
}
