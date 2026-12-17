# Contributing

Thanks for helping. Bug reports and pull requests are welcome.

## Setup

```bash
composer install
```

## Before opening a pull request

```bash
composer test       # PHPUnit
composer lint       # Laravel Pint, style check (composer format fixes it)
composer analyse    # Larastan, level 5
```

CI runs the same checks, plus the test suite on PHP 8.2 to 8.4 with Laravel 12 and 13.

## Guidelines

- Add or update tests for every change. New code should keep coverage of `src/` at 80 percent or more.
- Keep minor releases backward compatible: new migrations are additive and nullable, new config keys have safe defaults.
- Breaking changes (rule or GeoIP interfaces, event payloads, removed config keys) go into the next major.
- Update `CHANGELOG.md` and the README for anything a user can see.
- Security problems: see [SECURITY.md](SECURITY.md), do not open a public issue.

## Commit style

Conventional-style prefixes are used: `feat:`, `fix:`, `docs:`, `chore:`, `test:`, with `!` for breaking changes.
