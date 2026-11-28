<?php

declare(strict_types=1);

namespace Switchyard\Ui\Locale;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Gives the back office pages their language: a preference (the user's), else the configured one, else
 * the browser's among en and fr.
 *
 * @internal
 */
final readonly class LocaleListener
{
    public const array LOCALES = ['en', 'fr'];

    /**
     * @param list<string>                        $routePrefixes
     * @param iterable<LocalePreferenceInterface> $preferences
     */
    public function __construct(
        private array $routePrefixes,
        private ?string $locale = null,
        private iterable $preferences = [],
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->get('_route');
        if (!\is_string($route) || $request->attributes->has('_locale') || !$this->isBackOffice($route)) {
            return;
        }

        $request->attributes->set('_locale', $this->preference($request) ?? $this->locale ?? $request->getPreferredLanguage(self::LOCALES) ?? self::LOCALES[0]);
    }

    private function preference(Request $request): ?string
    {
        foreach ($this->preferences as $preference) {
            $locale = $preference->preferredLocale($request);
            if (null !== $locale && \in_array($locale, self::LOCALES, true)) {
                return $locale;
            }
        }

        return null;
    }

    private function isBackOffice(string $route): bool
    {
        foreach ($this->routePrefixes as $prefix) {
            if (str_starts_with($route, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
