<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Form\FormGuard;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class FormGuardTest extends TestCase
{
    #[Test]
    public function aTokenSignsItsActionAndSubject(): void
    {
        $guard = new FormGuard('secret');

        self::assertSame($guard->token('revoke', 'key-1'), $guard->token('revoke', 'key-1'));
        self::assertNotSame($guard->token('revoke', 'key-1'), $guard->token('revoke', 'key-2'));
        self::assertNotSame($guard->token('revoke', 'key-1'), (new FormGuard('other'))->token('revoke', 'key-1'));
    }

    #[Test]
    public function aFormWithItsTokenFromTheSameSitePasses(): void
    {
        $guard = new FormGuard('secret');
        $request = Request::create('https://ops.example.com/fluxx/runs/1/cancel', 'POST', ['_token' => $guard->token('cancel', '1')], server: ['HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_ORIGIN' => 'https://ops.example.com']);

        $guard->check($request, 'cancel', '1');

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function aWrongTokenIsRefused(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        (new FormGuard('secret'))->check(Request::create('/x', 'POST', ['_token' => 'forged']), 'cancel', '1');
    }

    #[Test]
    public function aFormPostedFromAnotherSiteIsRefused(): void
    {
        $guard = new FormGuard('secret');
        $request = Request::create('https://ops.example.com/x', 'POST', ['_token' => $guard->token('cancel', '1')], server: ['HTTP_ORIGIN' => 'https://evil.example.net']);

        $this->expectException(AccessDeniedHttpException::class);

        $guard->check($request, 'cancel', '1');
    }

    #[Test]
    public function aCrossSiteFetchIsRefused(): void
    {
        $guard = new FormGuard('secret');
        $request = Request::create('https://ops.example.com/x', 'POST', ['_token' => $guard->token('cancel', '1')], server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        $this->expectException(AccessDeniedHttpException::class);

        $guard->check($request, 'cancel', '1');
    }
}
