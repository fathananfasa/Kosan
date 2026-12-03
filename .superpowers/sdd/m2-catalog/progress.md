# M2 Catalog — Progress

Plan: `docs/superpowers/plans/2026-12-02-m2-catalog.md`

## Status

- [x] Task 1 — catalog query scopes + tests
- [x] Task 2 — listing page + filters + public layout
- [x] Task 3 — detail page + grouping + map + WhatsApp
- [x] Task 4 — integration + verification + review

## Verification

- Catalog suite: 19/19 pass.
- Full suite: 111/111 pass, 388 assertions.
- Pint clean.

## Notes

- `/` is the catalog; `/kos/{slug}` is the detail page.
- Public layout is separate because the authenticated nav assumes `Auth::user()`.
- Scope tests cover per-room AND, filtered min price/count, full properties, sorting, pagination, and test #18.
