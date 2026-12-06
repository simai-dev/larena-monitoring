<?php

declare(strict_types=1);

return [
    // Kill switch: LARENA_MONITORING=false (or 0/off) records nothing.
    'enabled' => filter_var(env('LARENA_MONITORING', true), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true,

    // The Server-Timing header of every answer (database time and queries, whole request): LARENA_SERVER_TIMING=true or
    // false; unset (null), it is on outside production.
    'server_timing' => env('LARENA_SERVER_TIMING') === null ? null
        : filter_var(env('LARENA_SERVER_TIMING'), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),

    // Where the header is given: the admin's screens. A site's page has its own Server-Timing (its parts, turned on and
    // off by the site's own setting) and its read API answers every miss alike, so neither gets this one.
    'server_timing_paths' => ['admin', 'admin/*'],

    // Share (0..1) of ok timings and gauges kept; counters and errors are always kept.
    'sample_rate' => (float) env('LARENA_MONITORING_SAMPLE_RATE', 1.0),

    // Raw samples and minute rollups are kept this many days; hour and day rollups rollup_days.
    'raw_days' => 7,
    'rollup_days' => 90,

    // At most this many records are buffered per request, command or job.
    'buffer_limit' => 500,

    // Database connection for the monitoring tables; null is the default connection.
    'connection' => null,

    // Package metric declarations: package name => path to its monitoring.yaml.
    'catalogs' => [],
];
