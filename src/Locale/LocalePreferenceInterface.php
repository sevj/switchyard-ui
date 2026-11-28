<?php

declare(strict_types=1);

namespace Switchyard\Ui\Locale;

use Symfony\Component\HttpFoundation\Request;

/**
 * A language chosen for the request, such as the logged-in user's. Services implementing it are tagged
 * `switchyard_ui.locale_preference` automatically; the first one that answers wins over the configured
 * language and the browser's.
 */
interface LocalePreferenceInterface
{
    /**
     * @return ?string en or fr, or null to let the next source decide
     */
    public function preferredLocale(Request $request): ?string;
}
