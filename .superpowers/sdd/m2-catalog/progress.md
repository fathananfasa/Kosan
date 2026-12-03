# M2 Catalog — Progress

Plan: `docs/superpowers/plans/2026-12-02-m2-catalog.md`

## Status

- [x] Task 1 — catalog query scopes + tests
- [x] Task 2 — listing page + filters + public layout
- [x] Task 3 — detail page + grouping + map + WhatsApp
- [x] Task 4 — integration + verification + review

## Verification

- Catalog suite: 25/25 pass.
- Full suite: 117/117 pass, 405 assertions.
- Pint clean.
- PostgreSQL: price sorting with `NULLS LAST` verified against the dev DB; the old
  `ORDER BY alias IS NULL` expression is invalid on PostgreSQL and was fixed.

## Review outcome

Fresh-context review found one critical issue and four important issues; all fixed:

- Price sorting 500 on PostgreSQL → `catalog_min_price asc/desc nulls last`.
- Invalid filter input had no visible error → Indonesian error summary + old input.
- Grouping test could not distinguish price-only → same-price/different-facility test.
- `assertSee('5 kamar tersedia')` false positive → anchored count assertions.
- Dashboard integration assertion false positive → assert `Buka Katalog`.
- Deduplicated room filtering through `Room::scopeMatchingFilters`.
- WhatsApp CTA hidden when the normalized number is empty.

## Notes

- `/` is the catalog; `/kos/{slug}` is the detail page.
- Public layout is separate because the authenticated nav assumes `Auth::user()`.
- Scope tests cover per-room AND, filtered min price/count, full properties, sorting,
  pagination, and PRD test #18.
