# Changelog

All notable changes to `@laravel-streams/api-client` are documented here.

## 3.1.0 — 2026-11-28

### Fixed — Bearer token leaked to the browser console

`AuthorizationMiddleware` logged the bearer token, and then the complete
`Authorization` header, with `console.log` on **every** authorized request. That
debug output was also compiled into the published `dist/` bundles, so any app using
this package printed its own API credentials into the browser console (and into
captured CI/server logs).

Both debug statements have been removed — not hidden behind a flag — and `dist/`
has been rebuilt from the clean source. No `console.*` call remains anywhere under
`src/` or in the built bundles.

A regression test now asserts that `AuthorizationMiddleware.request()` still sets
the `Authorization` header correctly **and** writes nothing at all to console
output, so this cannot silently come back.

### Also in this release (unreleased since 3.0.0)

- **Added:** `CsrfMiddleware` — sends the Laravel CSRF token on same-origin API
  calls. The default request mode is now `same-origin` (was `cors`).
- **Added:** custom endpoint registry — `register()` / `endpoint()`, with
  registered response types inferred by `endpoint()`.
- **Added:** retry, abort, timeout, idempotency and validation handling.
- **Added:** TypeScript types generated from `streams:schema`.
- **Tests:** the default request-options expectation was updated for the
  `same-origin` mode change.

### Packaging — what ships

The published artifact is now an allow-list (`files` in `package.json`): `dist/`,
`src/`, `types/`, `README.md`, `QUICKSTART.md`, `MIGRATION.md`, `CHANGELOG.md`,
`LICENSE.md`. It no longer ships the Parcel build cache, the `schemas/` fixture
Laravel app, `.github/workflows/`, or repo scratch files — 34 files instead of
133, and ~253 kB unpacked instead of ~2.5 MB.

## 3.0.0 and earlier

Earlier releases are tracked by git tags (`v3.0.0`, `2.0.x`, `1.x`) rather than in
this file; see the tag history and `MIGRATION.md` for the 2.x → 3.x changes.
