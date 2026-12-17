# Security Policy

## Supported versions

Security fixes are released for the latest minor of the current major version (3.x), on Laravel 12 and 13.

## Reporting a vulnerability

Please do **not** open a public issue for a security problem.

Report it privately through GitHub: **Security** tab of the repository, then **Report a vulnerability**
(https://github.com/pratik-dabhi/laravel-firewall/security/advisories/new).

Include the package version, Laravel and PHP versions, and steps to reproduce. You can expect an
acknowledgement within a few days. A fix is released as a patch version, and the reporter is credited
in the changelog unless they prefer not to be.

## Scope

This package filters requests inside a Laravel application. It is not a network firewall or DDoS
protection. Reports about the dashboard authorization, rule matching bypasses, or data exposure are in scope.
