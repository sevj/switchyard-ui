<?php

declare(strict_types=1);

namespace Switchyard\Ui\Asset;

use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Adds the asset route to a product's routes, under the product's back office path.
 */
final class AssetRoutes
{
    public const string NAME = 'switchyard_ui_asset';

    public static function add(RouteCollection $routes, string $prefix): void
    {
        $base = rtrim($prefix, '/');
        $routes->add(self::NAME, new Route(
            $base.'/assets/{package}/{file}',
            ['_controller' => AssetController::class],
            ['package' => '[a-z0-9_-]+', 'file' => '[A-Za-z0-9_-]+(/[A-Za-z0-9_.-]+)*\.(css|js|woff2|svg|png)'],
            methods: ['GET'],
        ));
    }
}
