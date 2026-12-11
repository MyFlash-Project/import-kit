# Contributing

Thanks for contributing to MyFlash Import Kit.

## Development setup

```bash
composer install
vendor/bin/phpunit
vendor/bin/pint
```

## Pull requests

- Add or update tests for every behavior change.
- Keep the package engine-only: no application-specific models, routes, or views.
- Run `vendor/bin/pint --test` and `vendor/bin/phpunit` before opening a pull request.
- Update `CHANGELOG.md` for user-visible changes.
