# Contributing

This project follows `docs/09_CODING_STANDARDS.md` exactly. This file restates §7 (Git Workflow) for quick reference — the source of truth is the doc, not this file.

## Branch naming

`type/short-description` — e.g. `feature/booking-creation`, `fix/room-status-race-condition`, `chore/update-dependencies`.

## Commits

[Conventional Commits](https://www.conventionalcommits.org/): `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.

## Before opening a pull request

- [ ] Linked to the requirement/task it implements
- [ ] `vendor/bin/pint --test` (backend) and `npm run lint` (frontend) both pass
- [ ] New or changed business logic has test coverage per `09_CODING_STANDARDS.md` §8
- [ ] Migrations included if the schema changed, and match `05_DATABASE_DESIGN.md` exactly
- [ ] No secrets or credentials in the diff
- [ ] Self-reviewed the full diff before requesting review

## Code review

See `09_CODING_STANDARDS.md` §7.4 — checked against `05`–`09`'s architecture, not just "does this work."
