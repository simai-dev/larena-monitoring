<?php

declare(strict_types=1);

namespace Larena\Monitoring\Runtime;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;

/**
 * The `Server-Timing` header of every answer (speed plan 2026-12-06, step «Server-Timing»): the database's own time
 * with the number of queries, and the whole request in the application — so a screen's time is read in the browser's
 * network panel, not guessed. Durations and a count only: no route, query, record or person.
 *
 * `larena-monitoring.server_timing` (LARENA_SERVER_TIMING) turns it on or off; unset, it is on outside production.
 * An answer that already carries its own header (a site page's SitePageTiming, with its parts) keeps it.
 * One per request (scoped), and started again when a request begins, so neither the boot nor another request in the
 * same worker is counted as this request's.
 */
final class ServerTiming
{
    private float $database = 0.0;

    private int $queries = 0;

    public static function enabled(Repository $config, Application $app): bool
    {
        $value = $config->get('larena-monitoring.server_timing');

        return is_bool($value) ? $value : !$app->environment('production');
    }

    /** Whether the request is one the header is given on: its path matches larena-monitoring.server_timing_paths. */
    public static function covers(Repository $config, \Illuminate\Http\Request $request): bool
    {
        $paths = $config->get('larena-monitoring.server_timing_paths', ['admin', 'admin/*']);
        $paths = is_array($paths) ? array_values(array_filter($paths, 'is_string')) : [];

        return $paths !== [] && $request->is(...$paths);
    }

    /** A request begins: what came before it (booting, another request in the same worker) is not its own. */
    public function start(): void
    {
        $this->database = 0.0;
        $this->queries = 0;
    }

    public function query(float $milliseconds): void
    {
        $this->database += max(0.0, $milliseconds);
        $this->queries++;
    }

    public function header(float $totalMilliseconds): string
    {
        return 'db;dur='.self::duration($this->database).';desc="'.$this->queries.' queries", total;dur='.self::duration($totalMilliseconds);
    }

    private static function duration(float $milliseconds): string
    {
        return number_format(max(0.0, $milliseconds), 1, '.', '');
    }
}
