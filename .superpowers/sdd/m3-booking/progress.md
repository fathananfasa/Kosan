# M3 Booking — Progress

Plan: `docs/superpowers/plans/2026-12-03-m3-booking.md`

## Status

- [x] Task 1 — config + Midtrans service
- [x] Task 2 — booking create/store + invoice
- [x] Task 3 — pay page + policy + UI
- [x] Task 4 — webhook + status transitions
- [x] Task 5 — verification + review

## Verification

- `php artisan test --compact tests/Feature/Booking`: 30 passed, 120 assertions.
- `php artisan test --compact`: 147 passed, 525 assertions.
- `vendor/bin/pint --dirty --format agent`: clean.

## Review follow-ups

- Fixed owner booking access, gross-amount check, unique-race test, payment-failure rollback, payload type guard, dependency pin, production Snap URL, POST-only throttle.
- Accepted: Snap call inside the room-lock transaction for atomic rollback (documented in plan).
- Unrelated working-tree change: `resources/views/catalog/show.blade.php` also contains a pre-existing OSM tile-layer edit. It is intentionally left unstaged and not part of the M3 commit.
