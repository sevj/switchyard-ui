<?php

declare(strict_types=1);

namespace Switchyard\Ui\Form;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Signs the back office forms that change something: an HMAC of the action and its subject with
 * kernel.secret, tied to the session when there is one, plus Sec-Fetch-Site and Origin checks.
 */
final readonly class FormGuard
{
    public function __construct(
        private string $secret,
        private ?RequestStack $requests = null,
    ) {
    }

    public function token(string $action, string $subject = ''): string
    {
        return hash_hmac('sha256', 'switchyard|'.$action.'|'.$subject.'|'.$this->session(), $this->secret);
    }

    public function check(Request $request, string $action, string $subject = ''): void
    {
        $token = $request->request->get('_token');
        if (!\is_string($token) || !hash_equals($this->token($action, $subject), $token)) {
            throw new AccessDeniedHttpException('The form token is not valid.');
        }

        $site = $request->headers->get('Sec-Fetch-Site');
        if (null !== $site && !\in_array($site, ['same-origin', 'none'], true)) {
            throw new AccessDeniedHttpException('The form was not sent from the back office.');
        }

        $origin = $request->headers->get('Origin');
        if (null !== $origin && 'null' !== $origin && strtolower((string) parse_url($origin, \PHP_URL_HOST)) !== strtolower($request->getHost())) {
            throw new AccessDeniedHttpException('The form was not sent from the back office.');
        }
    }

    private function session(): string
    {
        $request = $this->requests?->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return '';
        }
        $session = $request->getSession();

        return $session->isStarted() ? $session->getId() : '';
    }
}
