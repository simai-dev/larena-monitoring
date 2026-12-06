# Changelog

## Unreleased

- `Server-Timing` on every answer (speed plan 2026-12-06): `RequestTimingMiddleware` adds `db;dur=…;desc="N queries", total;dur=…` (`Runtime\ServerTiming`, one per request, fed by the database's query events), unless the answer carries its own header. `LARENA_SERVER_TIMING` / `larena-monitoring.server_timing`; unset, on outside production. Test `ServerTimingHeaderTest`.
