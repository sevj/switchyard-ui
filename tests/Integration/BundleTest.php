<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Integration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Asset\AssetPackages;
use Switchyard\Ui\SwitchyardUiBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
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
    public function theAssetRouteKeepsItsCachingWhenTheFirewallUsedTheSession(): void
    {
        $request = Request::create('/ops/assets/ui/switchyard.css?v=1', server: ['HTTP_X_TOUCH_SESSION' => '1']);
        $response = $this->kernel()->handle($request);

        self::assertTrue($request->getSession()->get('touched'));
        self::assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('max-age=31536000', (string) $response->headers->get('Cache-Control'));
        self::assertFalse($response->headers->has(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER));
    }

    #[Test]
    public function theStylesheetLoadsTheFontsByTheVersionTheHeadPreloads(): void
    {
        $container = $this->kernel()->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $packages = $container->get(AssetPackages::class);
        self::assertInstanceOf(AssetPackages::class, $packages);
        $css = (string) file_get_contents(\dirname(__DIR__, 2).'/public/switchyard.css');

        foreach (['inter', 'jetbrains-mono'] as $font) {
            self::assertStringContainsString(\sprintf('url(fonts/%s.woff2?v=%s)', $font, $packages->version('ui', 'fonts/'.$font.'.woff2')), $css, 'Update the ?v= of the font in switchyard.css after changing the font file.');
        }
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
        self::assertMatchesRegularExpression('#<link rel="preload" href="/ops/assets/ui/fonts/inter\.woff2\?v=[0-9a-f]{10}" as="font" type="font/woff2" crossorigin>#', $html);
        self::assertMatchesRegularExpression('#<svg class="sy-icon sm" aria-hidden="true"><use href="/ops/assets/ui/icons\.svg\?v=[0-9a-f]{10}\#relaunch"></use></svg>#', $html);
        self::assertStringContainsString("12\u{202F}480 1.25%", $html);
        self::assertStringContainsString('/ops/assets/demo/demo.css?v=', $html);
    }

    #[Test]
    public function theLiveIndicatorSpeaksThePageLanguageAndTakesItsMode(): void
    {
        $container = $this->kernel()->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $stack = $container->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $stack);

        $english = $twig->createTemplate('{{ sy_live() }}')->render();
        $request = Request::create('/ops/runs');
        $request->setLocale('fr');
        $stack->push($request);
        $french = $twig->createTemplate("{{ sy_live('follow', {now: true, key: 'runs', text: {live: 'Suivi'}}) }}")->render();
        $stack->pop();

        self::assertStringContainsString('data-refresh="standard" data-refresh-every="5" data-refresh-zone="'.date_default_timezone_get().'" data-state="live"', $english);
        self::assertStringContainsString('<b data-refresh-label>Live</b>', $english);
        self::assertStringContainsString('aria-label="Pause live updates"', $english);
        self::assertStringContainsString('data-refresh="follow" data-refresh-every="1" data-refresh-zone="'.date_default_timezone_get().'" data-state="loading"', $french);
        self::assertStringContainsString('data-refresh-key="runs"', $french);
        self::assertStringContainsString(' data-refresh-now>', $french);
        self::assertStringContainsString('<b data-refresh-label>Chargement…</b>', $french);
        self::assertStringContainsString('&quot;live&quot;:&quot;Suivi&quot;', $french);
        self::assertStringContainsString('#pause"></use>', $french);

        $this->expectException(\Twig\Error\RuntimeError::class);
        $twig->createTemplate("{{ sy_live('fast') }}")->render();
    }

    #[Test]
    public function aBackOfficePageGetsTheBrowserLanguage(): void
    {
        $request = Request::create('/ops/hello', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-FR,fr;q=0.9']);

        self::assertSame('fr', $this->kernel()->handle($request)->getContent());
    }

    #[Test]
    public function aLocalePreferenceWinsOverTheBrowserAndUnknownLanguagesAreIgnored(): void
    {
        $chosen = Request::create('/ops/hello', server: ['HTTP_ACCEPT_LANGUAGE' => 'en', 'HTTP_X_LOCALE' => 'fr']);
        $unknown = Request::create('/ops/hello', server: ['HTTP_ACCEPT_LANGUAGE' => 'en', 'HTTP_X_LOCALE' => 'de']);

        self::assertSame('fr', $this->kernel()->handle($chosen)->getContent());
        self::assertSame('en', $this->kernel()->handle($unknown)->getContent());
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
    use MicroKernelTrait;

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
        $container->extension('framework', ['secret' => 'test', 'test' => true, 'session' => ['storage_factory_id' => 'session.storage.factory.mock_file']]);
        $container->extension('switchyard_ui', [
            'route_prefixes' => ['demo_'],
            'asset_packages' => ['demo' => self::baseDir().'/public'],
        ]);
        $container->services()->set(HelloController::class)->public()->tag('controller.service_arguments');
        $container->services()->set(HeaderLocale::class)->autoconfigure();
        $container->services()->set(SessionToucher::class)->tag('kernel.event_listener', ['event' => 'kernel.request', 'priority' => 8]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('demo_hello', '/ops/hello')->controller(HelloController::class);
        $routes->import('.', 'switchyard_ui')->prefix('/ops');
    }
}

final class HelloController
{
    public function __invoke(Request $request): Response
    {
        return new Response($request->getLocale());
    }
}

final class SessionToucher
{
    public function __invoke(RequestEvent $event): void
    {
        if ($event->getRequest()->headers->has('X-Touch-Session')) {
            $event->getRequest()->getSession()->set('touched', true);
        }
    }
}

final class HeaderLocale implements \Switchyard\Ui\Locale\LocalePreferenceInterface
{
    public function preferredLocale(Request $request): ?string
    {
        return $request->headers->get('X-Locale');
    }
}
