<?php

declare(strict_types=1);

namespace Switchyard\Ui\Asset;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @internal
 */
final readonly class AssetController
{
    private const array TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'woff2' => 'font/woff2',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
    ];

    public function __construct(
        private AssetPackages $packages,
    ) {
    }

    public function __invoke(Request $request, string $package, string $file): Response
    {
        $path = $this->packages->path($package, $file) ?? throw new NotFoundHttpException();

        $response = new BinaryFileResponse($path, headers: ['Content-Type' => self::TYPES[pathinfo($path, \PATHINFO_EXTENSION)] ?? 'application/octet-stream'], autoEtag: true);
        $response->setPublic();
        $response->setMaxAge($request->query->has('v') ? 31536000 : 300);
        if ($request->query->has('v')) {
            $response->headers->addCacheControlDirective('immutable');
        }
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->isNotModified($request);

        return $response;
    }
}
