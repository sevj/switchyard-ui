<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Integration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Asset\AssetRoutes;
use Switchyard\Ui\SwitchyardUiBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Routing\RouteCollection;
use Twig\Environment;

final class BundleTest extends TestCase
{
    private ?UiKernel $kernel = null;

    private mixed $exceptionHandler = null;

    protected function setUp(): void
    {
        $this->exceptionHandler = self::currentExceptionHandler();
        $this->kernel = new UiKernel('test', false);
        $this->kernel->boot();
    }

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        for ($i = 0; $i < 5 && self::currentExceptionHandler() !== $this->exceptionHandler; ++$i) {
            restore_exception_handler();
        }
    }

    public static function tearDownAfterClass(): void
    {
        (new Filesystem())->remove(UiKernel::baseDir());
    }

    #[Test]
    public function theAssetRouteServesTheStylesheetWithLongCachingWhenVersioned(): void
    {
        $response = $this->kernel()->handle(Request::create('/ops/assets/ui/switchyard.css?v=1'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/css; charset=UTF-8', $response->headers->get('Content-Type'));
        self::assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
    }

    #[Test]
    public function theAssetRouteServesAProductPackageAndRefusesUnknownFiles(): void
    {
        self::assertSame(200, $this->kernel()->handle(Request::create('/ops/assets/demo/demo.css'))->getStatusCode());
        self::assertSame(404, $this->kernel()->handle(Request::create('/ops/assets/demo/missing.css'))->getStatusCode());
        self::assertSame(404, $this->kernel()->handle(Request::create('/ops/assets/nope/demo.css'))->getStatusCode());
    }

    #[Test]
    public function theTwigHelpersRenderAssetsIconsAndNumbers(): void
    {
        $container = $this->kernel()->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $html = $twig->createTemplate("{% include '@SwitchyardUi/_head.html.twig' %}{{ sy_icon('relaunch', 'sm') }}{{ 12480|sy_number }} {{ 0.0125|sy_percent }} {{ sy_asset('demo', 'demo.css') }}")->render();

        self::assertMatchesRegularExpression('#href="/ops/assets/ui/switchyard\.css\?v=[0-9a-f]{10}"#', $html);
        self::assertStringContainsString('src="/ops/assets/ui/switchyard.js?v=', $html);
        self::assertMatchesRegularExpression('#<svg class="sy-icon sm" aria-hidden="true"><use href="/ops/assets/ui/icons\.svg\?v=[0-9a-f]{10}\#relaunch"></use></svg>#', $html);
        self::assertStringContainsString("12\u{202F}480 1.25%", $html);
        self::assertStringContainsString('/ops/assets/demo/demo.css?v=', $html);
    }

    #[Test]
    public function aBackOfficePageGetsTheBrowserLanguage(): void
    {
        $request = Request::create('/ops/hello', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-FR,fr;q=0.9']);

        self::assertSame('fr', $this->kernel()->handle($request)->getContent());
    }

    private function kernel(): UiKernel
    {
        return $this->kernel ?? throw new \LogicException('The kernel is not booted.');
    }

    private static function currentExceptionHandler(): mixed
    {
        $handler = set_exception_handler(null);
        restore_exception_handler();

        return $handler;
    }
}

final class UiKernel extends Kernel
{
    use MicroKernelTrait {
        loadRoutes as private microKernelRoutes;
    }

    public static function baseDir(): string
    {
        return sys_get_temp_dir().'/switchyard-ui-test';
    }

    public function __construct(string $environment, bool $debug)
    {
        parent::__construct($environment, $debug);

        (new Filesystem())->dumpFile(self::baseDir().'/public/demo.css', 'body{}');
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new SwitchyardUiBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2);
    }

    public function getCacheDir(): string
    {
        return self::baseDir().'/cache';
    }

    public function getLogDir(): string
    {
        return self::baseDir().'/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true]);
        $container->extension('switchyard_ui', [
            'route_prefixes' => ['demo_'],
            'asset_packages' => ['demo' => self::baseDir().'/public'],
        ]);
        $container->services()->set(HelloController::class)->public()->tag('controller.service_arguments');
    }

    public function loadRoutes(LoaderInterface $loader): RouteCollection
    {
        $routes = $this->microKernelRoutes($loader);
        AssetRoutes::add($routes, '/ops');

        return $routes;
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('demo_hello', '/ops/hello')->controller(HelloController::class);
    }
}

final class HelloController
{
    public function __invoke(Request $request): Response
    {
        return new Response($request->getLocale());
    }
}
