# Changelog

## Unreleased

- `larena:monitoring:rollup` runs every five minutes instead of every minute: one run builds every minute since the last, and the report reads the newest samples themselves, so nothing is lost or late.
- `Server-Timing` on the admin's answers only (Train, 1.7.56: two Root tests failed): `larena-monitoring.server_timing_paths` (`admin`, `admin/*`) says where the header goes. A site's page has its own Server-Timing with its parts, turned off by the site's own setting, and the site's read API answers every miss with the same headers; neither gets this one now. Test `test_only_the_admin_gets_the_header`; the other header tests run on an admin path.
- `Server-Timing` on every answer (speed plan 2026-12-06): `RequestTimingMiddleware` adds `db;dur=…;desc="N queries", total;dur=…` (`Runtime\ServerTiming`, one per request, fed by the database's query events), unless the answer carries its own header. `LARENA_SERVER_TIMING` / `larena-monitoring.server_timing`; unset, on outside production. Test `ServerTimingHeaderTest`.
