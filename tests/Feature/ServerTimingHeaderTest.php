<?php

declare(strict_types=1);

namespace Larena\Monitoring\Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Larena\Monitoring\Http\RequestTimingMiddleware;
use Larena\Monitoring\Tests\TestCase;

/** Every answer tells its server time: database time with its queries, and the whole request (speed plan 2026-12-06). */
final class ServerTimingHeaderTest extends TestCase
{
    /** @param Application $app */
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $kernel = $app->make(Kernel::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $kernel->pushMiddleware(RequestTimingMiddleware::class);
    }

    /** @param Router $router */
    protected function defineRoutes($router): void
    {
        $router->get('/admin/three-queries', static function (): string {
            DB::select('select 1');
            DB::select('select 2');
            DB::select('select 3');

            return 'ok';
        })->name('demo.queries');
        $router->get('/site-page', static fn (): string => 'site page')->name('demo.site');
        $router->get('/admin/own-header', static fn () => response('site page')->header('Server-Timing', 'render;dur=1.0'))->name('demo.own');
    }

    public function test_the_answer_carries_database_time_queries_and_total(): void
    {
        $header = (string) $this->get('/admin/three-queries')->assertOk()->headers->get('Server-Timing');

        self::assertMatchesRegularExpression('/\Adb;dur=\d+\.\d;desc="(\d+) queries", total;dur=\d+\.\d\z/', $header);
        preg_match('/desc="(\d+) queries"/', $header, $count);
        // The route's three, and whatever monitoring itself asked: never fewer than the page's own.
        self::assertGreaterThanOrEqual(3, (int) $count[1]);
        self::assertStringNotContainsString('select', $header);
        self::assertStringNotContainsString('three-queries', $header);
    }

    public function test_each_request_counts_only_its_own_queries(): void
    {
        DB::select('select 0');
        $count = static fn (string $header): int => (int) (preg_match('/desc="(\d+) queries"/', $header, $m) === 1 ? $m[1] : -1);
        $first = $count((string) $this->get('/admin/three-queries')->headers->get('Server-Timing'));
        $second = $count((string) $this->get('/admin/three-queries')->headers->get('Server-Timing'));

        self::assertGreaterThanOrEqual(3, $second);
        // The second request is not the first one's queries plus its own.
        self::assertLessThanOrEqual($first, $second);
    }

    public function test_an_answer_with_its_own_header_keeps_it(): void
    {
        self::assertSame('render;dur=1.0', $this->get('/admin/own-header')->assertOk()->headers->get('Server-Timing'));
    }

    public function test_switched_off_there_is_no_header(): void
    {
        config()->set('larena-monitoring.server_timing', false);

        self::assertFalse($this->get('/admin/three-queries')->assertOk()->headers->has('Server-Timing'));
    }

    public function test_unset_it_is_off_in_production(): void
    {
        config()->set('larena-monitoring.server_timing', null);
        $this->app['env'] = 'production';

        self::assertFalse($this->get('/admin/three-queries')->assertOk()->headers->has('Server-Timing'));
    }

    public function test_only_the_admin_gets_the_header(): void
    {
        // A site's page has its own Server-Timing and its read API answers every miss alike (Train, 1.7.56).
        self::assertFalse($this->get('/site-page')->assertOk()->headers->has('Server-Timing'));
        self::assertFalse($this->get('/administrator')->headers->has('Server-Timing'), 'a path that only starts like the admin\'s');
        config()->set('larena-monitoring.server_timing_paths', ['site-page']);
        self::assertTrue($this->get('/site-page')->assertOk()->headers->has('Server-Timing'));
        self::assertFalse($this->get('/admin/three-queries')->assertOk()->headers->has('Server-Timing'));
    }
}
