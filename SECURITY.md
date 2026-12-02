# Security Policy

## Supported versions

Security fixes are released for the latest 1.x version.

| Version | Supported |
| ------- | --------- |
| 1.x     | Yes       |
| < 1.0   | No        |

## Reporting a vulnerability

Please don't report security problems in public issues or pull requests.

Email <vinoj.cardoza@gmail.com> instead, and include:

- the affected package version, and your PHP and PHPUnit versions
- a description of the problem and its impact
- steps or a small example that reproduce it

Your report will be reviewed as soon as possible. If it is confirmed, a fix will be prepared and released before the details are made public. You will be credited unless you prefer not to be.

## Scope

This package is a development dependency, meant to run only in tests. Install it with `composer require --dev`, and leave it out of production with `composer install --no-dev`.

Report vulnerabilities in PHP, PHPUnit or Symfony CssSelector to those projects. If the way this package uses them causes the problem, report it here.
