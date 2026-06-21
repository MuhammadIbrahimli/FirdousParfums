<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @var array<int, string> */
    private array $supportedLocales = ['az', 'ru', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);
        $request->session()->put('locale', $locale);

        return parent::handle($request, $next);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = App::currentLocale();

        return [
            ...parent::share($request),
            'i18n' => [
                'locale' => $locale,
                'supportedLocales' => $this->supportedLocales,
                'translations' => $this->translations($locale),
            ],
            'cart' => [
                'count' => 0,
            ],
            'contact' => [
                'whatsappNumber' => (string) config('contact.whatsapp_number'),
                'telegramUsername' => (string) config('contact.telegram_username'),
            ],
            'brand' => [
                'logo' => is_file(public_path('images/logo.jpg'))
                    ? asset('images/logo.jpg')
                    : null,
            ],
        ];
    }

    private function resolveLocale(Request $request): string
    {
        $requestedLocale = $request->query('locale');

        if (is_string($requestedLocale) && in_array($requestedLocale, $this->supportedLocales, true)) {
            return $requestedLocale;
        }

        $sessionLocale = $request->session()->get('locale');

        if (is_string($sessionLocale) && in_array($sessionLocale, $this->supportedLocales, true)) {
            return $sessionLocale;
        }

        return 'az';
    }

    /**
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        $path = resource_path("lang/{$locale}.json");

        if (! file_exists($path)) {
            $path = resource_path('lang/az.json');
        }

        /** @var array<string, string>|null $translations */
        $translations = json_decode((string) file_get_contents($path), true);

        return $translations ?? [];
    }
}
