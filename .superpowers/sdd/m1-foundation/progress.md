# SDD ledger — plan: docs/superpowers/plans/2026-12-02-m1-foundation.md

Baseline commit: 24eacf2 (branch m1-foundation)
Pre-flight: tasks share schema/models — resolved by strict task order; no conflicting interface names.

Task 1: complete (tests: php artisan test -> 27/27 pass)
Task 2: complete (tests: 31/31 pass; migrate pgsql ok)
Task 3: complete (tests: 35/35 pass)
Task 4: complete (tests: 37/37 pass)
Task 5: complete (tests: 37/37 pass)
Task 6: complete (tests: 47/47 pass)
Task 7: complete (tests: 51/51 pass)
Task 8: complete (tests: 53/53 pass)
Task 9: complete (tests: 62/62 pass)
Task 10: complete (tests: 69/69 pass)
Task 11: complete (tests: 74/74 pass)
Task 12: complete (tests: 78/78 pass)
Task 13: complete (tests: 80/80 pass; db:seed ok)
Task 14: complete (tests: 83/83 pass; UI Indonesia; pint clean)

Final review (fresh context): 1 blocking (nested photo delete form), 5 important (demo owner unverified, Google-only account deletion, Google role button, .env.example/timezone, cascade history) — blocking + 4 important fixed in 13ad6c6; cascade-history accepted per PRD §6.4 (only pending/active bookings block room deletion).
Final suite: 87/87 pass, 299 assertions. Pint clean.

Bugfix (post-M1, root cause: cascadeOnDelete chain): deletion now blocked when financial history exists.
- Room: blocked if ANY booking exists (was only pending/active).
- Property: blocked if any room has bookings.
- Account: blocked if owner has property rooms with bookings, or tenant has bookings.
- Tests added for ended-booking history preservation and allowed deletions. Final suite: 92/92 pass.
