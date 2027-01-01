---
id: decision-13
title: Keep a small browser smoke suite
date: '2026-12-31 18:00'
status: accepted
---
## Context

`decision-5` accepted v1.0 without browser tests and named the risk: layout and
JavaScript bugs can ship despite green feature tests. That happened. Inertia's
`<Deferred>` throws on a `null` fallback, so the redesigned dashboard rendered
nothing at all while every Pest and Vitest test passed. It was found by opening
the page.

## Decision

Keep a small Pest browser suite in `tests/Browser`, run as its own CI job. It
covers two things only: that the main staff pages render without a JavaScript
error, and the few flows the product cannot work without (log in, create a
dossier, narrow the dossier list, remind a client, and a client answering and
uploading through their link).

Permissions, validation and tenant isolation stay in Feature tests.

## Consequences

- Supersedes `decision-5`.
- One more CI job, which downloads Chromium on every run.
- Playwright is held at 1.65 until the Pest browser plugin supports 1.66. See
  `docs/testing.md`.
