<?php

declare(strict_types=1);

namespace Switchyard\Ui;

use Switchyard\Ui\Asset\AssetController;
use Switchyard\Ui\Asset\AssetPackages;
use Switchyard\Ui\Asset\AssetRouteLoader;
use Switchyard\Ui\Form\FormGuard;
use Switchyard\Ui\Locale\LocaleListener;
use Switchyard\Ui\Locale\LocalePreferenceInterface;
use Switchyard\Ui\Twig\UiExtension;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\HttpKernel\KernelEvents;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

final class SwitchyardUiBundle extends AbstractBundle
{
    protected string $extensionAlias = 'switchyard_ui';

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('locale')
                    ->info('Language of the back office pages: en or fr. Null follows the browser among en and fr (English otherwise).')
                    ->defaultNull()
                    ->validate()
                        ->ifTrue(static fn (mixed $value): bool => null !== $value && !\in_array($value, LocaleListener::LOCALES, true))
                        ->thenInvalid('Unsupported locale %s: use en, fr or null.')
                    ->end()
                ->end()
                ->arrayNode('route_prefixes')
                    ->info('Route name prefixes of the back office pages that get the locale above. Each product adds its own.')
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('asset_packages')
                    ->info('Public directories served by the asset route, by package name. Each product adds its own.')
                    ->useAttributeAsKey('name')
                    ->scalarPrototype()->end()
                ->end()
            ->end();
    }

    /**
     * @param array{locale: ?string, route_prefixes: list<string>, asset_packages: array<string, string>} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->registerForAutoconfiguration(LocalePreferenceInterface::class)->addTag('switchyard_ui.locale_preference');

        $services = $container->services();

        $services->set(AssetPackages::class)
            ->args([['ui' => \dirname(__DIR__).'/public'] + $config['asset_packages']]);
        $services->set(AssetController::class)
            ->args([service(AssetPackages::class)])
            ->public()
            ->tag('controller.service_arguments');
        $services->set(AssetRouteLoader::class)
            ->tag('routing.loader');
        $services->set(FormGuard::class)
            ->args([param('kernel.secret'), service('request_stack')->nullOnInvalid()]);
        $services->set(UiExtension::class)
            ->args([service(AssetPackages::class), service('router'), service(FormGuard::class)])
            ->tag('twig.extension');
        $services->set(LocaleListener::class)
            ->args([$config['route_prefixes'], $config['locale'], tagged_iterator('switchyard_ui.locale_preference')])
            ->tag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'priority' => 20]);
    }
}
