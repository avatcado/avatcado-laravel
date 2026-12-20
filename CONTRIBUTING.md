# Contributing

Use Composer 2 and a supported PHP runtime with cURL, DOM, mbstring, XMLWriter and ZIP. Run from a clean checkout. Use synthetic data for every example and test. No test needs an API key.

Run `sh scripts/check.sh 13` to resolve the chosen framework series, run PHPUnit, check PHPStan at its highest level, enforce PSR-12 and verify an archived installation in an independent consumer.

Before the first SDK release, provide a verified SDK ZIP through `AVATCADO_PHP_ZIP` and its SHA-256 through `AVATCADO_PHP_SHA256`. For an available public SDK commit, `AVATCADO_PHP_REVISION` accepts a reviewed 40-character lowercase commit hash from the official PHP repository. Choose one source. A missing source uses the normal Composer package requirement. Branch names and arbitrary download URLs are rejected. The generated `composer.test.json` and lock file stay out of version control and release archives.

For a faster development cycle after installation run `vendor/bin/phpunit`, `vendor/bin/phpstan analyse` and `php examples/demo.php`. Write a failing test before changing a rule. Exercise malformed input, unsupported prefixes, completed negative results, upstream failures and secret handling separately. Test both supported defaults and custom client bindings.

`sh scripts/verify.sh` builds a ZIP, checks it against reviewed files, installs it in an empty Composer project from cached dependencies, runs the application and verifies that a damaged archive fails. It prints a temporary path and the SHA-256 digest. The public workflow has read-only access and no upload credentials. Promotion requires a separate protected check of the exact digest and intended staging revision. Verify the released package from Packagist before advancing dependent changes.

The first release establishes the compatibility baseline. Follow semantic versioning. Breaking changes require a minor release before 1.0 and a major release afterwards. Announce deprecations with replacements and migration steps at least one minor release before removal in the next breaking release. Urgent security changes may require an advisory and shorter transition.

See the [security policy](SECURITY.md) for private reporting.
