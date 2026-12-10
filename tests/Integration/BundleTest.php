<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Integration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Asset\AssetPackages;
use Switchyard\Ui\SwitchyardUiBundle;
use Switchyard\Ui\Tests\Fixtures\Tone;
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

        // The page's zone, which an application may set per user, not PHP's.
        $twig->getExtension(\Twig\Extension\CoreExtension::class)->setTimezone('Pacific/Kiritimati');
        self::assertStringContainsString('data-refresh-zone="Pacific/Kiritimati"', $twig->createTemplate('{{ sy_live() }}')->render());

        $this->expectException(\Twig\Error\RuntimeError::class);
        $twig->createTemplate("{{ sy_live('fast') }}")->render();
    }

    #[Test]
    public function thePulseDrawsTheDayHourByHour(): void
    {
        $container = $this->kernel()->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $stack = $container->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $stack);

        $pulse = new \Switchyard\Ui\Chart\DayPulse(new \DateTimeImmutable('2026-12-06 14:20'), [9 => 148, 10 => 100, 14 => 20], [10 => 4])->withPlanned([15 => 6]);
        $request = Request::create('/ops');
        $request->setLocale('fr');
        $stack->push($request);
        $html = $twig->createTemplate("{{ sy_pulse(pulse, {label: 'Runs par heure'}) }}")->render(['pulse' => $pulse]);
        $stack->pop();

        self::assertSame(24, substr_count($html, '<span') - substr_count($html, '<span>'), 'one bar per hour');
        self::assertStringContainsString('style="--max: 148; --h: 120px" role="img" aria-label="Runs par heure"', $html);
        self::assertStringContainsString('<span class="stack" style="--v: 100" title="10:00 · 100, 4 en échec"><i style="--p: 96"></i><i class="bad" style="--p: 4"></i></span>', $html);
        self::assertStringContainsString('<span class="now" style="--v: 20" title="14:00 · 20"></span>', $html);
        self::assertStringContainsString('<span class="later" style="--v: 6" title="15:00 · 6 prévus"></span>', $html);
        self::assertStringContainsString('<i class="now" style="--at: 14" data-label="maintenant"', $html);
    }

    #[Test]
    public function anObjectSectionIsDrawnWithTheSuiteComponents(): void
    {
        $container = $this->kernel()->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $section = [
            'title' => 'Partner calls',
            'cards' => [[
                'title' => 'hubspot',
                'subtitle' => 'api.hubapi.com',
                'facts' => [['label' => 'Calls', 'value' => '952'], ['label' => 'Held', 'value' => '12', 'tone' => Tone::Warning]],
                'series' => ['values' => [0, 20, 40], 'highlighted' => [0, 0, 10], 'from' => '10:02', 'to' => 'now'],
            ]],
            'table' => [
                'columns' => [['label' => 'Step'], ['label' => 'Calls', 'numeric' => true]],
                'rows' => [
                    ['cells' => [['text' => 'hubspot_company_write'], ['text' => '418', 'url' => '/sends?step=1']]],
                    ['cells' => [['text' => 'hubspot_marche_submit'], ['text' => '3', 'tone' => 'bad']], 'tone' => Tone::Bad],
                ],
            ],
            'url' => '/sends?work=1',
            'urlLabel' => 'All 1 166 sends',
        ];
        $html = $twig->createTemplate('{{ sy_section(section) }}')->render(['section' => $section]);

        self::assertStringContainsString('<div class="sy-ph"><h2>hubspot</h2><span class="sub">api.hubapi.com</span></div>', $html);
        self::assertStringContainsString('<div class="sy-stats flush" style="--n: 2">', $html);
        self::assertStringContainsString('<div class="v warning">12</div>', $html);
        self::assertStringContainsString('<div class="sy-bars" style="--max: 40" aria-hidden="true"><span class="neutral" style="--v: 0" title="0"></span><span class="neutral" style="--v: 20" title="20"></span><span class="stack" style="--v: 40" title="40"><i class="neutral" style="--p: 75"></i><i class="warning" style="--p: 25"></i></span></div>', $html);
        self::assertStringContainsString('<div class="sy-bars-axis"><span>10:02</span><span></span><span>now</span></div>', $html);
        self::assertStringContainsString('style="--cols: minmax(220px, 2fr) minmax(96px, auto); --min: 0"', $html);
        self::assertStringContainsString('<a href="/sends?step=1">418</a>', $html);
        self::assertStringContainsString('<div class="sy-tr bad" role="row">', $html);
        self::assertStringContainsString('<span class="sy-text-bad">3</span>', $html);
        self::assertStringContainsString('<a href="/sends?work=1">All 1 166 sends →</a>', $html);
        self::assertSame('', $twig->createTemplate('{{ sy_section(null) }}')->render());
    }

    #[Test]
    public function anEmailIsDrawnInTheDarkThemeWithInlineStyles(): void
    {
        $container = $this->kernel()->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $html = $twig->createTemplate(<<<'TWIG'
            {% extends '@SwitchyardUi/email/layout.html.twig' %}
            {% import '@SwitchyardUi/email/components.html.twig' as mail %}
            {% block title %}[CRITICAL] fluxx · Runs fail{% endblock %}
            {% block product %}Flagman{% endblock %}
            {% block tone %}{{ tone }}{% endblock %}
            {% block body %}
            {{ mail.heading('Runs fail', 'critical · alert opened', tone) }}
            {{ mail.text('3 failures & counting') }}
            {{ mail.facts({'Product': 'fluxx', 'Occurrences': 3}) }}
            {{ mail.buttons([{label: 'Acknowledge', url: '/ack', primary: true}, {label: 'Open', url: '/alert'}, {label: 'Skipped', url: null}]) }}
            {{ mail.section(section) }}
            {% endblock %}
            {% block footer %}{{ footer }}{% endblock %}
            TWIG)->render([
            'tone' => 'bad',
            'footer' => 'Sent by Flagman & co',
            'section' => [
                'title' => 'Runs',
                'tone' => Tone::Warning,
                'count' => 42,
                'facts' => [['label' => 'Failed', 'value' => '2', 'tone' => 'bad']],
                'table' => ['columns' => [['label' => 'Run'], ['label' => 'Steps', 'numeric' => true]], 'rows' => [
                    ['cells' => [['text' => '#1234', 'url' => '/runs/1234'], ['text' => '7']], 'tone' => 'bad'],
                ]],
                'url' => '/runs',
                'urlLabel' => 'All runs',
            ],
        ]);

        self::assertStringContainsString('<meta name="color-scheme" content="dark">', $html);
        self::assertStringContainsString('<title>[CRITICAL] fluxx · Runs fail</title>', $html);
        self::assertStringContainsString('background:#0D0E10', $html);
        self::assertStringContainsString('border-left:3px solid #FF8A7A', $html);
        self::assertMatchesRegularExpression('#background:\#F0B429;vertical-align:1px"></span>Flagman</td>#', $html);
        self::assertStringContainsString('text-transform:uppercase;color:#FF8A7A">critical · alert opened</p>', $html);
        self::assertStringContainsString('3 failures &amp; counting</p>', $html);
        self::assertStringContainsString('white-space:nowrap">Occurrences</td>', $html);
        self::assertStringContainsString('<a href="/ack" style="display:inline-block;padding:8px 14px;border:1px solid #F0B429;background:#F0B429;color:#0D0E10;', $html);
        self::assertStringNotContainsString('Skipped', $html);
        self::assertStringContainsString('<tr bgcolor="#2D1D1B"', $html);
        self::assertStringContainsString('background:#FFB36B;vertical-align:1px"></span><span', $html);
        self::assertStringContainsString('<a href="/runs/1234" style="color:#F0B429;text-decoration:none">#1234</a>', $html);
        self::assertStringContainsString('<a href="/runs" style="color:#F0B429;text-decoration:none">All runs →</a>', $html);
        self::assertStringContainsString('Sent by Flagman &amp; co</td>', $html);
        self::assertStringNotContainsString('&amp;amp;', $html);
        self::assertStringNotContainsString('class="sy-', $html);
    }

    #[Test]
    public function aToneBecomesItsClass(): void
    {
        self::assertSame('warning', \Switchyard\Ui\Twig\UiExtension::tone(Tone::Warning));
        self::assertSame('bad', \Switchyard\Ui\Twig\UiExtension::tone('bad'));
        self::assertSame('neutral', \Switchyard\Ui\Twig\UiExtension::tone(null));
        self::assertSame('neutral', \Switchyard\Ui\Twig\UiExtension::tone('" onmouseover="x'));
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
