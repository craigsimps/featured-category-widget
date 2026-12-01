# Featured Category Widget 1.0.2

Issue: https://github.com/craigsimps/featured-category-widget/issues/1

This is a final security and compatibility release. No features or automatic widget migration are included. WordPress 6.0 is the tested compatibility floor (the restored `sanitize_url()` API is available from 5.9); PHP 8.1 is the minimum. The core-block migration recipe needs WordPress 6.9+ and a block theme.

## Validation

Run `composer install` and `composer lint` for WordPress coding standards and PHP compatibility checks. The only standards exclusions preserve the existing single-file entry point (class filename and mixed functions/class layout). Security checks are enabled. Two inline output exemptions cover the assembled widget and its cache: theme wrappers and hook output remain trusted, while each plugin value is escaped in its own context.

Run `wp eval-file /absolute/path/to/tests/integration.php --path=/path/to/disposable/wordpress` against a disposable WordPress install with an administrator. The script creates uniquely named categories and temporary taxonomies and removes them in `finally`; it does not persist widget settings. It promotes runtime warnings to test failures. On the shared `formguardwp` site, acquire the project 23 Solo lock `formguardwp-test-site` for 1,200 seconds before any changes, renew as necessary, and release only after cleanup. Never alter other agents' symlinks or FormGuard.

GitHub Actions tests the WordPress 6.0 floor on PHP 8.1 and installs WordPress 7.1.5 to run the integration suite on PHP 8.1 and 8.4, syntax checks, PHPCS, and Plugin Check on a runtime-only package. `Tested up to: 7.1` follows successful tests on 7.1.5, the [current WordPress series](https://wordpress.org/download/releases/).

Plugin Check baseline: **35 errors / 8 warnings** on the original code. Release package: **0 errors / 1 warning**. The remaining warning discourages `load_plugin_textdomain()` for directory-hosted plugins. The plugin retains its bundled translations for manual installations, loads them at `init`, and now supplies the required plugin-relative path. This is intentional compatibility with the packaged language files and the issue's explicit textdomain-path requirement. Development files (`.github`, tests, Composer tooling and docs) are not shipped in SVN.

## Prepared SVN working copy

Public read-only checkout:

```sh
svn checkout https://plugins.svn.wordpress.org/featured-category-widget/ ~/Sites/wp-legacy-plugins/svn/featured-category-widget/
```

The runtime files (`featured-category-widget.php`, `readme.txt`, `README.md`, `assets/`, `languages/`) are copied into `trunk/`, then `svn cp trunk tags/1.0.2` schedules the release tag. Root directory artwork and previous history are retained. SVN status contains 13 modified trunk files and an added-with-history `tags/1.0.2` directory with the same 13 modified children. Four files contain substantive release changes; nine assets/translation source files differ only by line endings from the published checkout. No SVN commit has been made, and no credentials have been entered or stored.

Before publishing, Craig reviews/merges the PR himself, waits for CI, confirms the local SVN files still match the approved release, and runs:

```sh
cd ~/Sites/wp-legacy-plugins/svn/featured-category-widget
svn status
svn diff trunk
svn ci -m "Release Featured Category Widget 1.0.2: final security and compatibility fixes; retirement guidance"
```

Craig enters his own WordPress.org SVN credentials interactively. Do not put a password in the command, chat, repository, or documentation. The commit includes the modified trunk files and added `tags/1.0.2` copy.

After committing, record the SVN revision on issue #1, wait for directory propagation, inspect the stable ZIP, and test both fresh installation and updating an existing widget from 1.0.1. Confirm the new version, chooser, image/title/description/children and missing-term behavior. Follow [closure.md](closure.md) only after that release is live and update delivery has been verified. The PR must remain unmerged until Craig approves it; this task does not authorize publishing or closure.
