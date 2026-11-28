<?php

declare(strict_types=1);

namespace Switchyard\Ui\Asset;

use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Routing\RouteCollection;

/**
 * Loads the asset route for a route import of type switchyard_ui, so a product written in YAML or PHP
 * config imports it without naming the controller: `resource: . type: switchyard_ui prefix: /switchyard/acme`.
 *
 * @internal
 */
final class AssetRouteLoader extends Loader
{
    public const string TYPE = 'switchyard_ui';

    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $routes = new RouteCollection();
        AssetRoutes::add($routes, '');

        return $routes;
    }

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return self::TYPE === $type;
    }
}
