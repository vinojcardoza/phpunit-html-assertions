# Contributing

Thanks for helping improve PHPUnit HTML Assertions. By taking part, you agree to follow the [Code of Conduct](CODE_OF_CONDUCT.md).

## Reporting bugs and suggesting features

Found a security problem? Don't open an issue; follow the [security policy](SECURITY.md) instead.

Open an [issue](https://github.com/vinojcardoza/phpunit-html-assertions/issues). For a bug, include:

- your PHP, PHPUnit and package versions
- the smallest HTML and selector that show the problem
- what you expected and what happened instead

For a larger change or a new assertion, please open an issue before writing the code, so the approach can be agreed first.

## Setting up

You need PHP 8.4+ and Composer. Fork and clone the repository, then run:

```bash
composer install
composer test
```

Node.js is optional. To run the linters each time you save a file in `src/`, run `npm install`, then `npx gulp`.

## Making a change

1. Create a branch from `main`.
2. Make the change, and add or update tests for it.
3. Update the README if the behaviour or the public API changes.
4. Run the checks below.
5. Open a pull request against `main` that explains what changed and why. Keep each pull request to one topic.

## Checks

All of these should pass before you open a pull request:

```bash
composer test        # PHPUnit
composer quality     # phpcs and PHPStan (level 8)
```

`composer lint:fix` fixes many coding standard problems automatically.

## Coding standards

The code follows PSR-12, plus the extra rules in `phpcs.xml.dist`, which include short array syntax, strict comparisons and no Yoda conditions. Also follow the existing code:

- start each file with `declare(strict_types=1);`
- document classes and methods with docblocks, including the exceptions they throw

## Adding an assertion

1. Create a final class in `src/Assertions/` that extends `AssertionsAbstract` and implements `assert()`.
2. Accept an optional custom failure message as the last argument, with a clear default message.
3. Add a method with the same name to `src/HtmlAssertions.php`.
4. Add a test class in `tests/Assertions/`, covering passing, failing, custom messages and invalid input.
5. Cover the new method in `tests/HtmlAssertionsTest.php`.
6. Add it to the list of available assertions in the README.

## License

By contributing, you agree that your contributions are released under the [MIT License](LICENSE).
